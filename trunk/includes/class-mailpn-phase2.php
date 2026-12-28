<?php
/**
 * Phase 2: dynamic segments, preference center, double opt-in and
 * automation triggers.
 *
 * Additive by design, like the AI and campaign-features layers: this
 * file registers its own hooks. The guarded touch points in existing
 * code are: recipient resolution for the "segment" distribution,
 * pending/frequency gates when queueing and sending, a preferences
 * link in the email footer, open stamps from the tracking pixel and
 * view-in-browser, and the segment option in the campaign editor.
 *
 * Subscribers are WordPress users (the existing model): list
 * membership is the `mailpn_user_list` user meta (one row per list),
 * tags are `mailpn_user_tag` rows, newsletter consent is
 * `userspn_notifications` / `userspn_newsletter_active`. Phase 2 adds:
 * `mailpn_subscription_status` (pending|confirmed; absent = legacy
 * confirmed), `mailpn_frequency` (all|weekly|monthly),
 * `mailpn_last_open_at` / `mailpn_last_click_at` /
 * `mailpn_last_campaign_at` (unix stamps), `mailpn_cookie_consent`
 * (PN Cookies Manager categories last seen for a logged-in user) and
 * `mailpn_preferences_log` (audit trail, capped).
 *
 * Segments store only their definition (mailpn_segment posts); the
 * member set is recalculated every time it is resolved, in
 * particular at send time through MAILPN_Mailing::mailpn_get_users_to().
 * Suppressed addresses, pending double opt-in subscribers and users
 * who explicitly turned notifications off are never included.
 *
 * Public endpoints (no session, like the one-click unsubscribe):
 *   ?mailpn_action=subscription-preferences&user=ID&t=HMAC
 *   ?mailpn_action=subscription-confirm&user=ID&exp=TS&r=RAND&t=HMAC
 *   POST ?mailpn_action=subscription-subscribe (nonce + honeypot)
 * Tokens are HMACs verified with hash_equals(); every public endpoint
 * is rate limited per IP. Confirmation is scanner-safe: GET shows a
 * form, only POST confirms.
 *
 * Automation: do_action('pn_automation_trigger', $event, $payload)
 * with events mailpn.campaign_opened, mailpn.campaign_clicked and
 * mailpn.subscriber_confirmed. Payloads carry IDs and timestamps
 * only, never email addresses, names or IP addresses.
 *
 * @link       padresenlanube.com/
 * @since      1.0.130
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
if (!defined('ABSPATH')) {
  exit;
}
if (!class_exists('MAILPN_Phase2')) {
class MAILPN_Phase2 {

  const SYSTEM_TYPES = ['email_password_reset', 'email_verify_code'];
  const FREQUENCIES = ['all', 'weekly', 'monthly'];
  const COOKIE_CATEGORIES = ['functional', 'analytics', 'performance', 'advertising'];

  /** True while the subscribe handler creates a user (see user_register). */
  private static $creating_pending = false;

  public static function register() {
    add_action('init', [__CLASS__, 'register_segment_post_type']);
    add_action('init', [__CLASS__, 'handle_public_action'], 5);
    add_action('init', [__CLASS__, 'capture_cookie_consent'], 20);
    add_action('user_register', [__CLASS__, 'mark_pending_on_register'], 1);
    add_action('template_redirect', [__CLASS__, 'maybe_track_click'], 9);
    add_action('admin_init', [__CLASS__, 'maybe_backfill_activity']);

    add_shortcode('mailpn-subscribe', [__CLASS__, 'shortcode_subscribe']);
    add_shortcode('mailpn-preferences', [__CLASS__, 'shortcode_preferences']);

    // Since 1.0.224 the segments and subscription settings live in
    // the MailPN settings page ("Segments & preferences" section);
    // the standalone submenu page is retired and its URL redirects
    // to that section. The admin-post handlers are kept for stale
    // forms and now land on the section too.
    add_action('wp_admin_page_not_found', [__CLASS__, 'redirect_legacy_page']);
    add_action('admin_init', [__CLASS__, 'redirect_legacy_page']);
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);
    add_action('admin_post_mailpn_segment_save', [__CLASS__, 'handle_segment_save']);
    add_action('admin_post_mailpn_segment_delete', [__CLASS__, 'handle_segment_delete']);
    add_action('admin_post_mailpn_phase2_save_settings', [__CLASS__, 'handle_save_settings']);
    add_action('wp_ajax_mailpn_segment_count', [__CLASS__, 'ajax_segment_count']);
    add_action('wp_ajax_mailpn_segment_create', [__CLASS__, 'ajax_segment_create']);
    add_action('wp_ajax_mailpn_segment_get', [__CLASS__, 'ajax_segment_get']);
    add_action('wp_ajax_mailpn_segment_save', [__CLASS__, 'ajax_segment_save']);
    add_action('wp_ajax_mailpn_segment_delete', [__CLASS__, 'ajax_segment_delete']);
  }

  /* ──────────────────────────────────
     Settings and small helpers
     ────────────────────────────────── */

  public static function double_optin_enabled() {
    return (bool) apply_filters(
      'mailpn_double_optin_enabled',
      get_option('mailpn_double_optin_enabled', 'off') === 'on'
    );
  }

  public static function confirm_expiry_hours() {
    $hours = intval(get_option('mailpn_double_optin_expiry_hours', 48));
    return max(1, min(720, $hours > 0 ? $hours : 48));
  }

  private static function client_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
      ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
  }

  /**
   * Fixed-window rate limit in a transient. Returns true when the
   * caller is over the limit. The IP is hashed, never stored raw.
   */
  private static function rate_limited($action, $limit, $window) {
    $key = 'mailpn_rl_' . md5($action . '|' . self::client_ip());
    $count = intval(get_transient($key));
    if ($count >= $limit) {
      return true;
    }
    set_transient($key, $count + 1, $window);
    return false;
  }

  private static function audit($user_id, $event, $details = []) {
    $log = get_user_meta($user_id, 'mailpn_preferences_log', true);
    if (!is_array($log)) {
      $log = [];
    }
    $log[] = [
      'time' => time(),
      'event' => sanitize_key($event),
      'details' => is_array($details) ? $details : [],
      'ip_hash' => hash('sha256', self::client_ip() . wp_salt()),
    ];
    if (count($log) > 20) {
      $log = array_slice($log, -20);
    }
    update_user_meta($user_id, 'mailpn_preferences_log', $log);
  }

  /** Suppression reason for an address, or '' when not suppressed. */
  private static function suppression_reason($email) {
    if (!class_exists('MAILPN_Suppression')
      || get_option('mailpn_suppression_db_version') !== MAILPN_Suppression::DB_VERSION) {
      return '';
    }
    global $wpdb;
    $table = $wpdb->prefix . 'mailpn_suppression';
    $hash = hash('sha256', strtolower(trim(sanitize_email($email))));
    $row = $wpdb->get_row($wpdb->prepare(
      "SELECT reason, soft_bounce_count FROM {$table} WHERE email_hash = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from $wpdb prefix only.
      $hash
    ));
    if (!$row) {
      return '';
    }
    if ($row->reason === 'soft_bounce'
      && intval($row->soft_bounce_count) < MAILPN_Suppression::SOFT_BOUNCE_LIMIT) {
      return '';
    }
    return sanitize_key($row->reason);
  }

  /** All distribution lists (mailpn_list posts) as id => title. */
  public static function lists() {
    $lists = [];
    $posts = get_posts([
      'post_type' => 'mailpn_list',
      'post_status' => 'any',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC',
    ]);
    foreach ((array) $posts as $post) {
      $lists[intval($post->ID)] = get_the_title($post->ID);
    }
    return $lists;
  }

  /* ──────────────────────────────────
     Subscriber state and send gates
     ────────────────────────────────── */

  public static function is_pending($user_id) {
    return is_numeric($user_id)
      && get_user_meta(intval($user_id), 'mailpn_subscription_status', true) === 'pending';
  }

  public static function frequency($user_id) {
    $frequency = get_user_meta(intval($user_id), 'mailpn_frequency', true);
    return in_array($frequency, self::FREQUENCIES, true) ? $frequency : 'all';
  }

  /**
   * Gate used when queueing and again right before sending.
   * Pending double opt-in subscribers receive no campaign or welcome
   * email (password resets and verification codes still go through).
   * A weekly/monthly frequency preference holds back campaigns sent
   * too soon after the previous one; welcome and system mail are not
   * held back.
   */
  public static function can_send_to($mail_id, $user_id) {
    if (!is_numeric($user_id)) {
      return true; // Email-only recipient: suppression still applies upstream.
    }
    $user_id = intval($user_id);
    $type = $mail_id ? get_post_meta($mail_id, 'mailpn_type', true) : '';
    if (in_array($type, self::SYSTEM_TYPES, true)) {
      return true;
    }
    if (self::is_pending($user_id)) {
      return false;
    }
    if (in_array($type, ['email_welcome', 'newsletter_welcome'], true)) {
      return true;
    }
    // Explicit opt-out (unsubscribe link, preference center, profile)
    // blocks campaign mail even without UsersPN active. Legacy users
    // without the meta keep receiving, as before.
    if (metadata_exists('user', $user_id, 'userspn_notifications')
      && get_user_meta($user_id, 'userspn_notifications', true) !== 'on') {
      return false;
    }
    $frequency = self::frequency($user_id);
    if ($frequency !== 'all') {
      $last = intval(get_user_meta($user_id, 'mailpn_last_campaign_at', true));
      $gap = $frequency === 'weekly' ? 7 * DAY_IN_SECONDS : 30 * DAY_IN_SECONDS;
      if ($last > 0 && time() - $last < $gap) {
        return false;
      }
    }
    return true;
  }

  /** Stamp the last campaign send (drives the frequency preference). */
  public static function record_campaign_sent($mail_id, $user_id, $type) {
    if (!is_numeric($user_id) || in_array($type, self::SYSTEM_TYPES, true)
      || in_array($type, ['email_welcome', 'newsletter_welcome'], true)) {
      return;
    }
    update_user_meta(intval($user_id), 'mailpn_last_campaign_at', time());
  }

  /* ──────────────────────────────────
     1. Dynamic multi-condition segments
     ────────────────────────────────── */

  public static function register_segment_post_type() {
    register_post_type('mailpn_segment', [
      'public' => false,
      'show_ui' => false,
      'show_in_menu' => false,
      'supports' => ['title'],
      'capability_type' => 'post',
    ]);
  }

  public static function segments() {
    $segments = [];
    $posts = get_posts([
      'post_type' => 'mailpn_segment',
      'post_status' => 'any',
      'numberposts' => -1,
      'orderby' => 'title',
      'order' => 'ASC',
    ]);
    foreach ((array) $posts as $post) {
      $segments[intval($post->ID)] = get_the_title($post->ID);
    }
    return $segments;
  }

  public static function get_definition($segment_id) {
    $definition = get_post_meta(intval($segment_id), 'mailpn_segment_definition', true);
    return self::sanitize_definition(is_array($definition) ? $definition : []);
  }

  /**
   * Whitelist a segment definition coming from the admin form, the
   * count AJAX endpoint or stored meta. Unknown types are dropped.
   */
  public static function sanitize_definition($raw) {
    $definition = [
      'match' => (isset($raw['match']) && $raw['match'] === 'any') ? 'any' : 'all',
      'conditions' => [],
    ];
    $conditions = isset($raw['conditions']) && is_array($raw['conditions']) ? $raw['conditions'] : [];
    foreach (array_slice($conditions, 0, 20) as $condition) {
      if (!is_array($condition) || empty($condition['type'])) {
        continue;
      }
      $type = sanitize_key($condition['type']);
      if (!in_array($type, ['list', 'tag', 'role', 'activity', 'woocommerce', 'consent'], true)) {
        continue;
      }
      $clean = ['type' => $type];
      $operator = isset($condition['operator']) ? sanitize_key($condition['operator']) : '';
      $clean['operator'] = in_array($operator, ['not_in', 'not_within', 'not_has'], true)
        ? $operator : ($type === 'activity' ? 'within' : ($type === 'woocommerce' ? 'has' : 'in'));

      if ($type === 'list') {
        $ids = isset($condition['list_ids']) && is_array($condition['list_ids'])
          ? array_map('intval', $condition['list_ids']) : [];
        $clean['list_ids'] = array_values(array_filter(array_unique($ids)));
        if (empty($clean['list_ids'])) {
          continue;
        }
      } elseif ($type === 'tag') {
        $tags = isset($condition['tags']) ? $condition['tags'] : '';
        if (is_string($tags)) {
          $tags = explode(',', $tags);
        }
        $clean['tags'] = [];
        foreach ((array) $tags as $tag) {
          $tag = sanitize_text_field(is_string($tag) ? $tag : '');
          if ($tag !== '') {
            $clean['tags'][] = $tag;
          }
        }
        $clean['tags'] = array_values(array_unique(array_slice($clean['tags'], 0, 50)));
        if (empty($clean['tags'])) {
          continue;
        }
      } elseif ($type === 'role') {
        $roles = isset($condition['roles']) && is_array($condition['roles'])
          ? array_map('sanitize_key', $condition['roles']) : [];
        $clean['roles'] = array_values(array_filter(array_unique($roles)));
        if (empty($clean['roles'])) {
          continue;
        }
      } elseif ($type === 'activity') {
        $event = isset($condition['event']) ? sanitize_key($condition['event']) : 'opened';
        $clean['event'] = in_array($event, ['opened', 'clicked', 'any'], true) ? $event : 'opened';
        $days = isset($condition['days']) ? intval($condition['days']) : 90;
        $clean['days'] = max(1, min(3650, $days > 0 ? $days : 90));
      } elseif ($type === 'woocommerce') {
        $kind = isset($condition['woo_kind']) ? sanitize_key($condition['woo_kind']) : 'any_purchase';
        $clean['woo_kind'] = in_array($kind, ['any_purchase', 'product', 'category', 'min_total'], true)
          ? $kind : 'any_purchase';
        $clean['product_id'] = isset($condition['product_id']) ? intval($condition['product_id']) : 0;
        $clean['category_id'] = isset($condition['category_id']) ? intval($condition['category_id']) : 0;
        $clean['amount'] = isset($condition['amount']) ? max(0, floatval($condition['amount'])) : 0;
        $days = isset($condition['days']) ? intval($condition['days']) : 0;
        $clean['days'] = max(0, min(3650, $days));
        if (($clean['woo_kind'] === 'product' && !$clean['product_id'])
          || ($clean['woo_kind'] === 'category' && !$clean['category_id'])
          || ($clean['woo_kind'] === 'min_total' && $clean['amount'] <= 0)) {
          continue;
        }
      } elseif ($type === 'consent') {
        $source = isset($condition['consent_source']) ? sanitize_key($condition['consent_source']) : 'mailpn';
        $clean['consent_source'] = $source === 'cookies' ? 'cookies' : 'mailpn';
        $category = isset($condition['consent_category']) ? sanitize_key($condition['consent_category']) : 'advertising';
        $clean['consent_category'] = in_array($category, self::COOKIE_CATEGORIES, true)
          ? $category : 'advertising';
        $state = isset($condition['consent_state']) ? sanitize_key($condition['consent_state']) : 'granted';
        $clean['consent_state'] = $state === 'not_granted' ? 'not_granted' : 'granted';
      }
      $definition['conditions'][] = $clean;
    }
    return $definition;
  }

  /**
   * Users a segment may ever reach: everyone except pending double
   * opt-in subscribers, users who explicitly turned notifications
   * off (unsubscribe / preference center) and suppressed addresses.
   * Legacy users without notification meta stay reachable, exactly as
   * with the existing "everybody" distribution.
   *
   * @return array user_id => true
   */
  private static function eligible_users() {
    global $wpdb;
    $ids = $wpdb->get_col(
      "SELECT ID FROM {$wpdb->users} WHERE ID NOT IN (
         SELECT user_id FROM {$wpdb->usermeta}
         WHERE meta_key = 'userspn_notifications' AND meta_value <> 'on'
       ) AND ID NOT IN (
         SELECT user_id FROM {$wpdb->usermeta}
         WHERE meta_key = 'mailpn_subscription_status' AND meta_value = 'pending'
       )"
    );
    $eligible = [];
    foreach ((array) $ids as $id) {
      $eligible[intval($id)] = true;
    }
    if (empty($eligible)
      || !class_exists('MAILPN_Suppression')
      || get_option('mailpn_suppression_db_version') !== MAILPN_Suppression::DB_VERSION) {
      return $eligible;
    }
    // Drop suppressed addresses in batches, by email hash.
    $table = $wpdb->prefix . 'mailpn_suppression';
    $limit = MAILPN_Suppression::SOFT_BOUNCE_LIMIT;
    foreach (array_chunk(array_keys($eligible), 500) as $chunk) {
      $placeholders = implode(',', array_fill(0, count($chunk), '%d'));
      // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table/column names from $wpdb, values prepared.
      $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT ID, user_email FROM {$wpdb->users} WHERE ID IN ({$placeholders})",
        $chunk
      ));
      $hashes = [];
      $by_hash = [];
      foreach ((array) $rows as $row) {
        $hash = hash('sha256', strtolower(trim($row->user_email)));
        $hashes[] = $hash;
        $by_hash[$hash] = intval($row->ID);
      }
      if (empty($hashes)) {
        continue;
      }
      $hash_placeholders = implode(',', array_fill(0, count($hashes), '%s'));
      // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Validated suppression table name, values prepared.
      $suppressed = $wpdb->get_col($wpdb->prepare(
        "SELECT email_hash FROM {$table} WHERE email_hash IN ({$hash_placeholders})
         AND (reason <> 'soft_bounce' OR soft_bounce_count >= {$limit})",
        $hashes
      ));
      foreach ((array) $suppressed as $hash) {
        if (isset($by_hash[$hash])) {
          unset($eligible[$by_hash[$hash]]);
        }
      }
    }
    return $eligible;
  }

  /** Distinct user IDs having one of the given meta values. */
  private static function users_with_meta_values($meta_key, $values, $numeric) {
    global $wpdb;
    $values = array_values(array_unique($values));
    if (empty($values)) {
      return [];
    }
    $placeholders = implode(',', array_fill(0, count($values), $numeric ? '%d' : '%s'));
    $args = array_merge([$meta_key], $values);
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from $wpdb, values prepared.
    $ids = $wpdb->get_col($wpdb->prepare(
      "SELECT DISTINCT user_id FROM {$wpdb->usermeta}
       WHERE meta_key = %s AND meta_value IN ({$placeholders})",
      $args
    ));
    $set = [];
    foreach ((array) $ids as $id) {
      $set[intval($id)] = true;
    }
    return $set;
  }

  private static function activity_users($condition) {
    global $wpdb;
    $cutoff = time() - $condition['days'] * DAY_IN_SECONDS;
    $keys = $condition['event'] === 'clicked'
      ? ['mailpn_last_click_at']
      : ($condition['event'] === 'any'
        ? ['mailpn_last_open_at', 'mailpn_last_click_at']
        : ['mailpn_last_open_at']);
    $placeholders = implode(',', array_fill(0, count($keys), '%s'));
    $args = array_merge($keys, [$cutoff]);
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name from $wpdb, values prepared.
    $ids = $wpdb->get_col($wpdb->prepare(
      "SELECT DISTINCT user_id FROM {$wpdb->usermeta}
       WHERE meta_key IN ({$placeholders}) AND CAST(meta_value AS UNSIGNED) >= %d",
      $args
    ));
    $set = [];
    foreach ((array) $ids as $id) {
      $set[intval($id)] = true;
    }
    return $set;
  }

  private static function consent_users($condition) {
    global $wpdb;
    if ($condition['consent_source'] === 'mailpn') {
      // Granted = notifications on (explicit consent). Users without
      // the meta are legacy contacts: they count as not granted.
      $ids = $wpdb->get_col(
        "SELECT DISTINCT user_id FROM {$wpdb->usermeta}
         WHERE meta_key = 'userspn_notifications' AND meta_value = 'on'"
      );
    } else {
      // PN Cookies Manager consent last seen while logged in, stored
      // by capture_cookie_consent(). No record = not granted.
      $rows = $wpdb->get_results(
        "SELECT user_id, meta_value FROM {$wpdb->usermeta}
         WHERE meta_key = 'mailpn_cookie_consent'"
      );
      $ids = [];
      foreach ((array) $rows as $row) {
        $consent = maybe_unserialize($row->meta_value);
        if (is_array($consent) && !empty($consent[$condition['consent_category']])) {
          $ids[] = $row->user_id;
        }
      }
    }
    $set = [];
    foreach ((array) $ids as $id) {
      $set[intval($id)] = true;
    }
    return $set;
  }

  /**
   * WooCommerce buyers matching the condition. Inactive (empty set)
   * without WooCommerce. Orders are read through wc_get_orders(), so
   * HPOS and legacy storage both work; guest orders are matched to a
   * user account by billing email when one exists.
   */
  private static function woocommerce_users($condition) {
    $set = [];
    if (!class_exists('WooCommerce') || !function_exists('wc_get_orders')) {
      return $set;
    }
    $args = [
      'limit' => (int) apply_filters('mailpn_segment_woo_order_limit', 5000),
      'status' => ['processing', 'completed'],
      'orderby' => 'date',
      'order' => 'DESC',
      'return' => 'objects',
    ];
    if ($condition['days'] > 0) {
      $args['date_created'] = '>=' . gmdate('Y-m-d H:i:s', time() - $condition['days'] * DAY_IN_SECONDS);
    }
    $totals = [];
    $email_users = [];
    $product_categories = [];
    foreach ((array) wc_get_orders($args) as $order) {
      if (!is_object($order) || !method_exists($order, 'get_customer_id')) {
        continue;
      }
      $user_id = intval($order->get_customer_id());
      if (!$user_id && method_exists($order, 'get_billing_email')) {
        $email = strtolower(trim((string) $order->get_billing_email()));
        if ($email !== '') {
          if (!array_key_exists($email, $email_users)) {
            $user = get_user_by('email', $email);
            $email_users[$email] = $user ? intval($user->ID) : 0;
          }
          $user_id = $email_users[$email];
        }
      }
      if (!$user_id) {
        continue;
      }
      if ($condition['woo_kind'] === 'any_purchase') {
        $set[$user_id] = true;
        continue;
      }
      if ($condition['woo_kind'] === 'min_total') {
        $totals[$user_id] = (isset($totals[$user_id]) ? $totals[$user_id] : 0)
          + (float) $order->get_total();
        continue;
      }
      foreach ($order->get_items() as $item) {
        if (!is_object($item) || !method_exists($item, 'get_product_id')) {
          continue;
        }
        $product_id = intval($item->get_product_id());
        if ($condition['woo_kind'] === 'product') {
          if ($product_id === $condition['product_id']) {
            $set[$user_id] = true;
            break;
          }
          continue;
        }
        // Category: terms of the purchased product.
        if (!array_key_exists($product_id, $product_categories)) {
          $terms = get_the_terms($product_id, 'product_cat');
          $product_categories[$product_id] = is_array($terms)
            ? array_map('intval', wp_list_pluck($terms, 'term_id')) : [];
        }
        if (in_array($condition['category_id'], $product_categories[$product_id], true)) {
          $set[$user_id] = true;
          break;
        }
      }
    }
    if ($condition['woo_kind'] === 'min_total') {
      foreach ($totals as $user_id => $total) {
        if ($total >= $condition['amount']) {
          $set[$user_id] = true;
        }
      }
    }
    return $set;
  }

  private static function condition_users($condition, $eligible) {
    switch ($condition['type']) {
      case 'list':
        $set = self::users_with_meta_values('mailpn_user_list', $condition['list_ids'], true);
        break;
      case 'tag':
        $set = self::users_with_meta_values('mailpn_user_tag', $condition['tags'], false);
        break;
      case 'role':
        $set = [];
        foreach (get_users([
          'fields' => 'ids',
          'number' => -1,
          'role__in' => $condition['roles'],
        ]) as $user_id) {
          $set[intval($user_id)] = true;
        }
        break;
      case 'activity':
        $set = self::activity_users($condition);
        break;
      case 'woocommerce':
        $set = self::woocommerce_users($condition);
        break;
      case 'consent':
        $set = self::consent_users($condition);
        if ($condition['consent_state'] === 'not_granted') {
          return array_diff_key($eligible, $set);
        }
        return array_intersect_key($set, $eligible);
      default:
        return [];
    }
    $set = array_intersect_key($set, $eligible);
    if (in_array($condition['operator'], ['not_in', 'not_within', 'not_has'], true)) {
      return array_diff_key($eligible, $set);
    }
    return $set;
  }

  /**
   * Resolve a definition to sendable user IDs, recalculated now.
   * Nothing is cached: membership always reflects current data.
   */
  public static function resolve_definition($definition) {
    $definition = self::sanitize_definition(is_array($definition) ? $definition : []);
    $eligible = self::eligible_users();
    if (empty($definition['conditions'])) {
      $ids = array_keys($eligible);
      sort($ids, SORT_NUMERIC);
      return $ids;
    }
    $result = null;
    foreach ($definition['conditions'] as $condition) {
      $set = self::condition_users($condition, $eligible);
      if ($result === null) {
        $result = $set;
      } elseif ($definition['match'] === 'any') {
        $result = $result + $set;
      } else {
        $result = array_intersect_key($result, $set);
      }
      if ($definition['match'] === 'all' && empty($result)) {
        break;
      }
    }
    $ids = array_keys(is_array($result) ? $result : []);
    sort($ids, SORT_NUMERIC);
    return $ids;
  }

  public static function resolve_segment($segment_id) {
    if (get_post_type(intval($segment_id)) !== 'mailpn_segment') {
      return [];
    }
    return self::resolve_definition(self::get_definition($segment_id));
  }

  public static function segment_count($segment_id) {
    return count(self::resolve_segment($segment_id));
  }

  public static function user_in_segment($segment_id, $user_id) {
    return in_array(intval($user_id), self::resolve_segment($segment_id), true);
  }

  /* ──────────────────────────────────
     Activity stamps, cookie consent, automation triggers
     ────────────────────────────────── */

  private static function automation_trigger($event, $payload) {
    $payload = array_merge([
      'event' => $event,
      'source' => 'mailpn',
      'occurred_at' => time(),
    ], $payload);
    /**
     * Fired for the PN automation engine (CRM). Payloads contain IDs
     * and timestamps only: no email, name, IP or user agent.
     */
    do_action('pn_automation_trigger', $event, $payload);
  }

  /**
   * A verified campaign open (tracking pixel or view in browser).
   * Called from MAILPN_Mailing after its token check passed.
   */
  public static function on_open($user_id, $mail_id, $record_id = 0) {
    $user_id = intval($user_id);
    $mail_id = intval($mail_id);
    if (!$user_id || !$mail_id || get_post_type($mail_id) !== 'mailpn_mail') {
      return;
    }
    $first = !get_user_meta($user_id, 'mailpn_last_open_at', true);
    update_user_meta($user_id, 'mailpn_last_open_at', time());
    // One trigger per sending record: pixel reloads and view-in-browser
    // after a pixel open must not flood the automation engine.
    if ($record_id) {
      if (get_post_meta($record_id, '_mailpn_open_triggered', true)) {
        return;
      }
      update_post_meta($record_id, '_mailpn_open_triggered', '1');
    }
    self::automation_trigger('mailpn.campaign_opened', [
      'user_id' => $user_id,
      'campaign_id' => $mail_id,
      'record_id' => intval($record_id),
      'first_open' => $first,
    ]);
  }

  /**
   * Signed click-tracking redirect: stamp and trigger before the
   * existing handler (template_redirect, priority 10) records the
   * click and redirects. The HMAC is verified exactly as there.
   */
  public static function maybe_track_click() {
    if (!get_query_var('mailpn-track')) {
      return;
    }
    $mail_id = intval(get_query_var('mail_id'));
    $user_id = intval(get_query_var('user_id'));
    $url = urldecode((string) get_query_var('url'));
    $token = sanitize_text_field((string) get_query_var('token'));
    if (!$mail_id || !$user_id || $url === '' || $token === ''
      || !class_exists('MAILPN_Click_Tracking')
      || get_post_type($mail_id) !== 'mailpn_mail') {
      return;
    }
    $expected = MAILPN_Click_Tracking::generate_tracking_token($mail_id, $user_id, $url);
    if (!hash_equals($expected, $token)) {
      return;
    }
    $first = !get_user_meta($user_id, 'mailpn_last_click_at', true);
    update_user_meta($user_id, 'mailpn_last_click_at', time());
    self::automation_trigger('mailpn.campaign_clicked', [
      'user_id' => $user_id,
      'campaign_id' => $mail_id,
      'first_click' => $first,
      // Host and path only: query strings can carry personal data.
      'url_host' => (string) wp_parse_url($url, PHP_URL_HOST),
      'url_path' => (string) wp_parse_url($url, PHP_URL_PATH),
    ]);
  }

  /**
   * Remember the PN Cookies Manager consent of a logged-in visitor
   * so segments can use it. The consent log itself is anonymous by
   * design; this per-user copy only exists for identified users and
   * is rewritten only when the categories actually change.
   */
  public static function capture_cookie_consent() {
    if (!is_user_logged_in() || !isset($_COOKIE['pncm_consent'])
      || !is_string($_COOKIE['pncm_consent'])) {
      return;
    }
    $decoded = json_decode(
      urldecode(sanitize_text_field(wp_unslash($_COOKIE['pncm_consent']))),
      true
    );
    if (!is_array($decoded)) {
      return;
    }
    $consent = ['necessary' => true, 'updated_at' => time()];
    foreach (self::COOKIE_CATEGORIES as $category) {
      $consent[$category] = !empty($decoded[$category]);
    }
    $user_id = get_current_user_id();
    $stored = get_user_meta($user_id, 'mailpn_cookie_consent', true);
    if (is_array($stored)) {
      $same = true;
      foreach (self::COOKIE_CATEGORIES as $category) {
        if (empty($stored[$category]) !== empty($consent[$category])) {
          $same = false;
          break;
        }
      }
      if ($same) {
        return;
      }
    }
    update_user_meta($user_id, 'mailpn_cookie_consent', $consent);
  }

  /**
   * One-time backfill of last open/click stamps from existing
   * sending records, so activity segments work on day one. Runs on
   * admin load, capped, and never again once flagged.
   */
  public static function maybe_backfill_activity() {
    if (get_option('mailpn_activity_backfilled')) {
      return;
    }
    update_option('mailpn_activity_backfilled', time(), false);
    global $wpdb;
    // Opens: mailpn_rec_opened_at is a local mysql datetime.
    $rows = $wpdb->get_results(
      "SELECT rec_to.meta_value AS user_id, MAX(opened.meta_value) AS last_open
       FROM {$wpdb->postmeta} opened
       INNER JOIN {$wpdb->postmeta} rec_to
         ON rec_to.post_id = opened.post_id AND rec_to.meta_key = 'mailpn_rec_to'
       WHERE opened.meta_key = 'mailpn_rec_opened_at' AND opened.meta_value <> ''
       GROUP BY rec_to.meta_value LIMIT 20000"
    );
    foreach ((array) $rows as $row) {
      $user_id = intval($row->user_id);
      $timestamp = $row->last_open ? strtotime($row->last_open) : 0;
      if ($user_id && $timestamp
        && $timestamp > intval(get_user_meta($user_id, 'mailpn_last_open_at', true))) {
        update_user_meta($user_id, 'mailpn_last_open_at', $timestamp);
      }
    }
    // Clicks live in a serialized array on the record; scan the most
    // recent records that have clicks and keep each user's latest.
    $rows = $wpdb->get_results(
      "SELECT rec_to.meta_value AS user_id, clicks.meta_value AS clicks
       FROM {$wpdb->postmeta} clicks
       INNER JOIN {$wpdb->postmeta} rec_to
         ON rec_to.post_id = clicks.post_id AND rec_to.meta_key = 'mailpn_rec_to'
       WHERE clicks.meta_key = 'mailpn_rec_clicks'
       ORDER BY clicks.post_id DESC LIMIT 20000"
    );
    $latest = [];
    foreach ((array) $rows as $row) {
      $user_id = intval($row->user_id);
      $clicks = maybe_unserialize($row->clicks);
      if (!$user_id || !is_array($clicks)) {
        continue;
      }
      foreach ($clicks as $click) {
        if (is_array($click) && !empty($click['clicked_at'])) {
          $timestamp = strtotime($click['clicked_at']);
          if ($timestamp && (!isset($latest[$user_id]) || $timestamp > $latest[$user_id])) {
            $latest[$user_id] = $timestamp;
          }
        }
      }
    }
    foreach ($latest as $user_id => $timestamp) {
      if ($timestamp > intval(get_user_meta($user_id, 'mailpn_last_click_at', true))) {
        update_user_meta($user_id, 'mailpn_last_click_at', $timestamp);
      }
    }
  }

  /* ──────────────────────────────────
     2. Preference center
     ────────────────────────────────── */

  public static function preferences_token($user_id) {
    // Expiring token (1.0.185): "<expiry>.<hash of prefs2|user|expiry>".
    // The previous scheme (a bare wp_hash of the user ID, no expiry)
    // is no longer accepted anywhere: preference links sent before
    // this version stop working and recipients get a fresh link in
    // the next email they receive.
    $ttl = (int) apply_filters('mailpn_preferences_token_ttl', 180 * DAY_IN_SECONDS, intval($user_id));
    $expires = time() + max(DAY_IN_SECONDS, $ttl);
    return $expires . '.' . wp_hash('prefs2|' . intval($user_id) . '|' . $expires);
  }

  public static function preferences_url($user_id) {
    $args = [
      'user' => intval($user_id),
      't' => self::preferences_token($user_id),
    ];
    $page_id = intval(get_option('mailpn_preferences_page_id', 0));
    if ($page_id && get_post_status($page_id) === 'publish') {
      $permalink = get_permalink($page_id);
      if ($permalink) {
        // No mailpn_action here: the page shortcode renders the form,
        // and the endpoint handler must not intercept the page load.
        return add_query_arg($args, $permalink);
      }
    }
    $args['mailpn_action'] = 'subscription-preferences';
    return add_query_arg($args, home_url('/'));
  }

  private static function verify_preferences_token($user_id, $token) {
    if ($user_id <= 0 || !is_string($token) || $token === '' || !get_userdata($user_id)) {
      return false;
    }
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
      return false;
    }
    $expires = (int) $parts[0];
    if ($expires < time()) {
      return false;
    }
    $expected = wp_hash('prefs2|' . intval($user_id) . '|' . $expires);
    return hash_equals($expected, $parts[1]);
  }

  public static function shortcode_preferences($atts) {
    $user_id = isset($_GET['user']) ? absint(wp_unslash($_GET['user'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed token verified below.
    $token = isset($_GET['t']) && is_string($_GET['t']) ? sanitize_text_field(wp_unslash($_GET['t'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (!self::verify_preferences_token($user_id, $token)) {
      if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        $token = self::preferences_token($user_id);
      } else {
        return '<p>' . esc_html__('Use the personal preferences link from one of our emails to manage your subscription.', 'mailpn') . '</p>';
      }
    }
    $updated = isset($_GET['updated']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    return self::render_preferences_form($user_id, $token, $updated);
  }

  private static function render_preferences_form($user_id, $token, $updated = false) {
    $user = get_userdata($user_id);
    if (!$user) {
      return '<p>' . esc_html__('Invalid preferences link.', 'mailpn') . '</p>';
    }
    $lists = self::lists();
    $member_of = array_map('intval', (array) get_user_meta($user_id, 'mailpn_user_list'));
    $frequency = self::frequency($user_id);
    $newsletter_on = get_user_meta($user_id, 'userspn_notifications', true) === 'on'
      && !self::is_pending($user_id);
    $action = add_query_arg('mailpn_action', 'subscription-preferences', home_url('/'));
    ob_start();
    ?>
    <div class="mailpn-preferences">
      <?php if ($updated) : ?>
        <p class="mailpn-alert mailpn-alert-success"><?php esc_html_e('Your preferences have been saved.', 'mailpn'); ?></p>
      <?php endif; ?>
      <p><?php echo esc_html(sprintf(
        /* translators: %s: subscriber email address */
        __('Email preferences for %s', 'mailpn'),
        $user->user_email
      )); ?></p>
      <form method="post" action="<?php echo esc_url($action); ?>">
        <input type="hidden" name="user" value="<?php echo esc_attr($user_id); ?>" />
        <input type="hidden" name="t" value="<?php echo esc_attr($token); ?>" />
        <?php wp_nonce_field('mailpn_preferences_' . $user_id); ?>
        <p>
          <label>
            <input type="checkbox" name="mailpn_prefs_newsletter" value="on" <?php checked($newsletter_on); ?> />
            <?php esc_html_e('Send me the newsletter', 'mailpn'); ?>
          </label>
        </p>
        <?php if (!empty($lists)) : ?>
          <fieldset>
            <legend><?php esc_html_e('Lists and topics', 'mailpn'); ?></legend>
            <?php foreach ($lists as $list_id => $title) : ?>
              <p>
                <label>
                  <input type="checkbox" name="mailpn_prefs_lists[]" value="<?php echo esc_attr($list_id); ?>"
                    <?php checked(in_array($list_id, $member_of, true)); ?> />
                  <?php echo esc_html($title); ?>
                </label>
              </p>
            <?php endforeach; ?>
          </fieldset>
        <?php endif; ?>
        <fieldset>
          <legend><?php esc_html_e('How often', 'mailpn'); ?></legend>
          <?php
          $frequency_labels = [
            'all' => __('Every campaign', 'mailpn'),
            'weekly' => __('At most once a week', 'mailpn'),
            'monthly' => __('At most once a month', 'mailpn'),
          ];
          foreach ($frequency_labels as $value => $label) :
            ?>
            <p>
              <label>
                <input type="radio" name="mailpn_prefs_frequency" value="<?php echo esc_attr($value); ?>"
                  <?php checked($frequency, $value); ?> />
                <?php echo esc_html($label); ?>
              </label>
            </p>
          <?php endforeach; ?>
        </fieldset>
        <p>
          <button type="submit" name="mailpn_prefs_save" value="1"><?php esc_html_e('Save preferences', 'mailpn'); ?></button>
          <button type="submit" name="mailpn_prefs_unsubscribe" value="1"
            onclick="return confirm('<?php echo esc_js(__('Unsubscribe from all emails?', 'mailpn')); ?>');">
            <?php esc_html_e('Unsubscribe from all emails', 'mailpn'); ?>
          </button>
        </p>
      </form>
    </div>
    <?php
    return ob_get_clean();
  }

  private static function handle_preferences_request() {
    $is_post = isset($_SERVER['REQUEST_METHOD'])
      && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) === 'POST';
    $source = $is_post ? $_POST : $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Token/nonce verified below.
    $user_id = isset($source['user']) ? absint(wp_unslash($source['user'])) : 0;
    $token = isset($source['t']) && is_string($source['t'])
      ? sanitize_text_field(wp_unslash($source['t'])) : '';

    if (!self::verify_preferences_token($user_id, $token)) {
      if (self::rate_limited('prefs_invalid', 20, HOUR_IN_SECONDS)) {
        wp_die(esc_html__('Too many attempts. Please try again later.', 'mailpn'), '', ['response' => 429]);
      }
      wp_die(esc_html__('Invalid preferences link.', 'mailpn'), '', ['response' => 403]);
    }

    if (!$is_post) {
      // A configured preferences page hosts the form; the endpoint
      // itself renders it standalone otherwise.
      $page_id = intval(get_option('mailpn_preferences_page_id', 0));
      if ($page_id && get_post_status($page_id) === 'publish'
        && intval(get_queried_object_id()) !== $page_id) {
        wp_safe_redirect(self::preferences_url($user_id));
        exit;
      }
      $updated = isset($_GET['updated']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      wp_die(
        self::render_preferences_form($user_id, $token, $updated), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
        esc_html__('Email preferences', 'mailpn'),
        ['response' => 200]
      );
    }

    if (self::rate_limited('prefs_save', 20, HOUR_IN_SECONDS)) {
      wp_die(esc_html__('Too many attempts. Please try again later.', 'mailpn'), '', ['response' => 429]);
    }
    $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce'])
      ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_preferences_' . $user_id)) {
      wp_die(esc_html__('Security check failed.', 'mailpn'), '', ['response' => 403]);
    }

    $user = get_userdata($user_id);
    if (isset($_POST['mailpn_prefs_unsubscribe'])) {
      update_user_meta($user_id, 'userspn_notifications', '');
      if (class_exists('MAILPN_Suppression')) {
        MAILPN_Suppression::add($user->user_email, 'unsubscribe', 'preference-center');
      }
      self::audit($user_id, 'unsubscribed_all', ['source' => 'preference-center']);
      wp_die(
        '<p>' . esc_html__('You have been unsubscribed from all emails.', 'mailpn') . '</p>',
        esc_html__('Unsubscribed', 'mailpn'),
        ['response' => 200]
      );
    }

    $newsletter_on = isset($_POST['mailpn_prefs_newsletter']);
    $submitted_lists = isset($_POST['mailpn_prefs_lists']) && is_array($_POST['mailpn_prefs_lists'])
      ? array_map('intval', wp_unslash($_POST['mailpn_prefs_lists'])) : [];
    $valid_lists = array_keys(self::lists());
    $submitted_lists = array_values(array_intersect($submitted_lists, $valid_lists));
    $member_of = array_map('intval', (array) get_user_meta($user_id, 'mailpn_user_list'));
    $added = array_values(array_diff($submitted_lists, $member_of));
    $removed = array_values(array_diff(array_intersect($member_of, $valid_lists), $submitted_lists));
    foreach ($added as $list_id) {
      add_user_meta($user_id, 'mailpn_user_list', $list_id);
    }
    foreach ($removed as $list_id) {
      delete_user_meta($user_id, 'mailpn_user_list', $list_id);
    }

    $frequency = isset($_POST['mailpn_prefs_frequency']) && is_string($_POST['mailpn_prefs_frequency'])
      ? sanitize_key(wp_unslash($_POST['mailpn_prefs_frequency'])) : 'all';
    if (!in_array($frequency, self::FREQUENCIES, true)) {
      $frequency = 'all';
    }
    update_user_meta($user_id, 'mailpn_frequency', $frequency);

    if ($newsletter_on) {
      $was_pending = self::is_pending($user_id);
      update_user_meta($user_id, 'userspn_notifications', 'on');
      update_user_meta($user_id, 'userspn_newsletter_active', true);
      update_user_meta($user_id, 'mailpn_subscription_status', 'confirmed');
      // Re-enabling from the signed link is a fresh opt-in: lift an
      // unsubscribe suppression, never a bounce/complaint block.
      if (self::suppression_reason($user->user_email) === 'unsubscribe'
        && class_exists('MAILPN_Suppression')) {
        MAILPN_Suppression::remove($user->user_email);
      }
      if ($was_pending) {
        self::automation_trigger('mailpn.subscriber_confirmed', [
          'user_id' => $user_id,
          'method' => 'preference-center',
          'list_ids' => $submitted_lists,
        ]);
      }
    } else {
      update_user_meta($user_id, 'userspn_notifications', '');
    }

    self::audit($user_id, 'preferences_updated', [
      'newsletter' => $newsletter_on ? 'on' : 'off',
      'frequency' => $frequency,
      'lists_added' => $added,
      'lists_removed' => $removed,
    ]);
    do_action('mailpn_preferences_updated', $user_id, [
      'newsletter' => $newsletter_on,
      'frequency' => $frequency,
      'lists_added' => $added,
      'lists_removed' => $removed,
    ]);

    wp_safe_redirect(add_query_arg('updated', '1', self::preferences_url($user_id)));
    exit;
  }

  /* ──────────────────────────────────
     3. Subscribe form and double opt-in
     ────────────────────────────────── */

  public static function shortcode_subscribe($atts) {
    $atts = shortcode_atts([
      'list' => '',
      'name' => '0',
      'button' => __('Subscribe', 'mailpn'),
      'placeholder' => __('Your email address', 'mailpn'),
    ], $atts, 'mailpn-subscribe');
    $list_ids = array_filter(array_map('intval', explode(',', (string) $atts['list'])));
    $list_ids = array_values(array_intersect($list_ids, array_keys(self::lists())));

    $notice = isset($_GET['mailpn_subscribe']) && is_string($_GET['mailpn_subscribe']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only notice flag.
      ? sanitize_key(wp_unslash($_GET['mailpn_subscribe'])) : '';
    $messages = [
      'pending' => __('Almost done: check your inbox and confirm your subscription.', 'mailpn'),
      'done' => __('Thanks for subscribing.', 'mailpn'),
      'error' => __('We could not process that subscription. Please check the email address and try again.', 'mailpn'),
    ];
    ob_start();
    ?>
    <div class="mailpn-subscribe">
      <?php if (isset($messages[$notice])) : ?>
        <p class="mailpn-alert"><?php echo esc_html($messages[$notice]); ?></p>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url(add_query_arg('mailpn_action', 'subscription-subscribe', home_url('/'))); ?>">
        <?php wp_nonce_field('mailpn_subscribe'); ?>
        <?php foreach ($list_ids as $list_id) : ?>
          <input type="hidden" name="mailpn_subscribe_lists[]" value="<?php echo esc_attr($list_id); ?>" />
        <?php endforeach; ?>
        <?php if ($atts['name'] === '1') : ?>
          <p><input type="text" name="mailpn_subscribe_name" autocomplete="name" aria-label="<?php esc_attr_e( 'Your name', 'mailpn' ); ?>"
            placeholder="<?php esc_attr_e('Your name', 'mailpn'); ?>" /></p>
        <?php endif; ?>
        <p>
          <input type="email" name="mailpn_subscribe_email" required="required" autocomplete="email" aria-label="<?php esc_attr_e( 'Email address', 'mailpn' ); ?>"
            placeholder="<?php echo esc_attr($atts['placeholder']); ?>" />
        </p>
        <p style="display:none;" aria-hidden="true">
          <input type="text" name="mailpn_website" tabindex="-1" autocomplete="off" aria-hidden="true" />
        </p>
        <p><button type="submit"><?php echo esc_html($atts['button']); ?></button></p>
      </form>
    </div>
    <?php
    return ob_get_clean();
  }

  private static function subscribe_redirect($notice) {
    $referer = wp_get_referer();
    $target = $referer ? $referer : home_url('/');
    wp_safe_redirect(add_query_arg('mailpn_subscribe', $notice, $target));
    exit;
  }

  /** Runs before the settings user_register handler (priority 11). */
  public static function mark_pending_on_register($user_id) {
    if (self::$creating_pending) {
      update_user_meta($user_id, 'mailpn_subscription_status', 'pending');
      update_user_meta($user_id, 'userspn_notifications', '');
      update_user_meta($user_id, 'userspn_newsletter_active', false);
    }
  }

  private static function handle_subscribe_request() {
    $is_post = isset($_SERVER['REQUEST_METHOD'])
      && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) === 'POST';
    if (!$is_post) {
      wp_safe_redirect(home_url('/'));
      exit;
    }
    $nonce = isset($_POST['_wpnonce']) && is_string($_POST['_wpnonce'])
      ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_subscribe')
      || !empty($_POST['mailpn_website'])) { // Honeypot filled: bot.
      self::subscribe_redirect('error');
    }
    if (self::rate_limited('subscribe', 5, HOUR_IN_SECONDS)) {
      self::subscribe_redirect('error');
    }
    $email = isset($_POST['mailpn_subscribe_email']) && is_string($_POST['mailpn_subscribe_email'])
      ? sanitize_email(wp_unslash($_POST['mailpn_subscribe_email'])) : '';
    if (!is_email($email)) {
      self::subscribe_redirect('error');
    }
    $name = isset($_POST['mailpn_subscribe_name']) && is_string($_POST['mailpn_subscribe_name'])
      ? sanitize_text_field(wp_unslash($_POST['mailpn_subscribe_name'])) : '';
    $list_ids = isset($_POST['mailpn_subscribe_lists']) && is_array($_POST['mailpn_subscribe_lists'])
      ? array_map('intval', wp_unslash($_POST['mailpn_subscribe_lists'])) : [];
    $list_ids = array_values(array_intersect($list_ids, array_keys(self::lists())));

    $doi = self::double_optin_enabled();
    $notice = $doi ? 'pending' : 'done';

    // Hard bounce / complaint / manual blocks are never reactivated
    // from a public form. An unsubscribe suppression can be lifted
    // by a fresh confirmed opt-in.
    $reason = self::suppression_reason($email);
    if ($reason !== '' && $reason !== 'unsubscribe') {
      self::subscribe_redirect($notice); // Generic answer, no enumeration.
    }

    $user = get_user_by('email', $email);
    if ($user) {
      $user_id = intval($user->ID);
      $already = get_user_meta($user_id, 'userspn_notifications', true) === 'on'
        && !self::is_pending($user_id);
      if ($already) {
        self::subscribe_redirect($notice);
      }
      if (user_can($user_id, 'edit_posts')) {
        // Never park a staff account in pending; confirm directly.
        self::confirm_subscriber($user_id, $list_ids, 'subscribe-form', 'single_optin');
        self::subscribe_redirect('done');
      }
      if ($doi) {
        self::start_double_optin($user_id, $list_ids);
      } else {
        self::confirm_subscriber($user_id, $list_ids, 'subscribe-form', 'single_optin');
      }
      self::subscribe_redirect($notice);
    }

    // New subscriber account with a random password; the person can
    // set their own through the normal password reset flow.
    $role = wp_roles()->is_role('userspn_newsletter_subscriber')
      ? 'userspn_newsletter_subscriber' : 'subscriber';
    self::$creating_pending = $doi;
    $user_id = wp_insert_user([
      'user_login' => $email,
      'user_email' => $email,
      'user_pass' => wp_generate_password(32),
      'display_name' => $name !== '' ? $name : $email,
      'first_name' => $name,
      'role' => $role,
    ]);
    self::$creating_pending = false;
    if (is_wp_error($user_id)) {
      self::subscribe_redirect('error');
    }
    if ($doi) {
      // The settings register handler may have queued a welcome or
      // switched notifications on; pending state wins until confirm.
      update_user_meta($user_id, 'mailpn_subscription_status', 'pending');
      update_user_meta($user_id, 'userspn_notifications', '');
      update_user_meta($user_id, 'userspn_newsletter_active', false);
      self::purge_from_queue($user_id);
      self::start_double_optin($user_id, $list_ids);
    } else {
      self::confirm_subscriber($user_id, $list_ids, 'subscribe-form', 'single_optin');
    }
    self::subscribe_redirect($notice);
  }

  private static function purge_from_queue($user_id) {
    $queue = get_option('mailpn_queue');
    if (!is_array($queue)) {
      return;
    }
    $changed = false;
    foreach ($queue as $mail_id => $users) {
      if (!is_array($users)) {
        continue;
      }
      $filtered = array_values(array_filter($users, function ($queued) use ($user_id) {
        return intval($queued) !== intval($user_id);
      }));
      if ($filtered !== array_values($users)) {
        $changed = true;
        if (empty($filtered)) {
          unset($queue[$mail_id]);
        } else {
          $queue[$mail_id] = $filtered;
        }
      }
    }
    if ($changed) {
      update_option('mailpn_queue', $queue);
    }
  }

  private static function start_double_optin($user_id, $list_ids) {
    update_user_meta($user_id, 'mailpn_subscription_status', 'pending');
    update_user_meta($user_id, 'userspn_notifications', '');
    update_user_meta($user_id, 'userspn_newsletter_active', false);
    update_user_meta($user_id, 'mailpn_pending_lists', $list_ids);
    update_user_meta($user_id, 'mailpn_pending_since', time());

    $random = wp_generate_password(32, false);
    $expiry = time() + self::confirm_expiry_hours() * HOUR_IN_SECONDS;
    update_user_meta($user_id, 'mailpn_doi_token_hash', hash('sha256', $random));
    update_user_meta($user_id, 'mailpn_doi_expiry', $expiry);
    $confirm_url = add_query_arg([
      'mailpn_action' => 'subscription-confirm',
      'user' => $user_id,
      'exp' => $expiry,
      'r' => $random,
      't' => wp_hash('doi|' . $user_id . '|' . $expiry . '|' . $random),
    ], home_url('/'));

    $user = get_userdata($user_id);
    if (!$user) {
      return;
    }
    $site = get_bloginfo('name');
    $subject = sprintf(
      /* translators: %s: site name */
      __('Confirm your subscription to %s', 'mailpn'),
      $site
    );
    $body = '<p>' . esc_html__('Please confirm that you want to receive our emails.', 'mailpn') . '</p>'
      . '<p><a href="' . esc_url($confirm_url) . '">' . esc_html__('Confirm subscription', 'mailpn') . '</a></p>'
      . '<p>' . esc_html(sprintf(
        /* translators: %d: hours until the link expires */
        __('This link expires in %d hours. If you did not request this, ignore this email and nothing will happen.', 'mailpn'),
        self::confirm_expiry_hours()
      )) . '</p>';
    $headers = ['Content-Type: text/html; charset=UTF-8'];
    $from_email = get_option('mailpn_from_email');
    $from_name = get_option('mailpn_from_name');
    if (is_email($from_email)) {
      $headers[] = 'From: ' . ($from_name ? sanitize_text_field($from_name) . ' ' : '')
        . '<' . sanitize_email($from_email) . '>';
    }
    wp_mail($user->user_email, $subject, $body, $headers);
    self::audit($user_id, 'double_optin_requested', ['list_ids' => $list_ids]);
  }

  private static function verify_confirm_token($user_id, $expiry, $random, $token) {
    if (!$user_id || !$expiry || $random === '' || $token === '') {
      return false;
    }
    if (!hash_equals(wp_hash('doi|' . $user_id . '|' . $expiry . '|' . $random), $token)) {
      return false;
    }
    if ($expiry < time() || !self::is_pending($user_id)) {
      return false;
    }
    $stored_hash = get_user_meta($user_id, 'mailpn_doi_token_hash', true);
    $stored_expiry = intval(get_user_meta($user_id, 'mailpn_doi_expiry', true));
    return is_string($stored_hash)
      && hash_equals($stored_hash, hash('sha256', $random))
      && $stored_expiry === $expiry;
  }

  private static function handle_confirm_request() {
    $is_post = isset($_SERVER['REQUEST_METHOD'])
      && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) === 'POST';
    $source = $is_post ? $_POST : $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Signed token verified below.
    $user_id = isset($source['user']) ? absint(wp_unslash($source['user'])) : 0;
    $expiry = isset($source['exp']) ? absint(wp_unslash($source['exp'])) : 0;
    $random = isset($source['r']) && is_string($source['r'])
      ? sanitize_text_field(wp_unslash($source['r'])) : '';
    $token = isset($source['t']) && is_string($source['t'])
      ? sanitize_text_field(wp_unslash($source['t'])) : '';

    if (!self::verify_confirm_token($user_id, $expiry, $random, $token)) {
      if (self::rate_limited('confirm_invalid', 20, HOUR_IN_SECONDS)) {
        wp_die(esc_html__('Too many attempts. Please try again later.', 'mailpn'), '', ['response' => 429]);
      }
      wp_die(
        '<p>' . esc_html__('This confirmation link is invalid or has expired. Please subscribe again to get a new one.', 'mailpn') . '</p>',
        esc_html__('Confirm subscription', 'mailpn'),
        ['response' => 403]
      );
    }

    if (!$is_post) {
      // Scanner-safe: mail security scanners follow GET links, so
      // only the POST below actually confirms.
      $action = add_query_arg('mailpn_action', 'subscription-confirm', home_url('/'));
      $html = '<p>' . esc_html__('Confirm that you want to receive our emails.', 'mailpn') . '</p>'
        . '<form method="post" action="' . esc_url($action) . '">'
        . '<input type="hidden" name="user" value="' . esc_attr($user_id) . '" />'
        . '<input type="hidden" name="exp" value="' . esc_attr($expiry) . '" />'
        . '<input type="hidden" name="r" value="' . esc_attr($random) . '" />'
        . '<input type="hidden" name="t" value="' . esc_attr($token) . '" />'
        . '<p><button type="submit">' . esc_html__('Confirm subscription', 'mailpn') . '</button></p>'
        . '</form>';
      wp_die($html, esc_html__('Confirm subscription', 'mailpn'), ['response' => 200]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
    }

    if (self::rate_limited('confirm', 20, HOUR_IN_SECONDS)) {
      wp_die(esc_html__('Too many attempts. Please try again later.', 'mailpn'), '', ['response' => 429]);
    }
    $list_ids = get_user_meta($user_id, 'mailpn_pending_lists', true);
    self::confirm_subscriber(
      $user_id,
      is_array($list_ids) ? array_map('intval', $list_ids) : [],
      'subscribe-form',
      'double_optin'
    );
    $html = '<p>' . esc_html__('Thanks, your subscription is confirmed.', 'mailpn') . '</p>'
      . '<p><a href="' . esc_url(self::preferences_url($user_id)) . '">'
      . esc_html__('Manage your email preferences', 'mailpn') . '</a></p>';
    wp_die($html, esc_html__('Subscription confirmed', 'mailpn'), ['response' => 200]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts.
  }

  /**
   * Mark a subscriber confirmed: consent metas on, pending state and
   * token cleared, list membership applied, unsubscribe suppression
   * lifted, welcome emails triggered, automation hook fired.
   */
  public static function confirm_subscriber($user_id, $list_ids, $source, $method) {
    $user_id = intval($user_id);
    $user = get_userdata($user_id);
    if (!$user) {
      return false;
    }
    $list_ids = array_values(array_intersect(
      array_map('intval', (array) $list_ids),
      array_keys(self::lists())
    ));
    update_user_meta($user_id, 'mailpn_subscription_status', 'confirmed');
    update_user_meta($user_id, 'userspn_notifications', 'on');
    update_user_meta($user_id, 'userspn_newsletter_active', true);
    update_user_meta($user_id, 'mailpn_consent_at', current_time('mysql'));
    update_user_meta($user_id, 'mailpn_consent_source', sanitize_key($source));
    delete_user_meta($user_id, 'mailpn_doi_token_hash');
    delete_user_meta($user_id, 'mailpn_doi_expiry');
    delete_user_meta($user_id, 'mailpn_pending_lists');
    delete_user_meta($user_id, 'mailpn_pending_since');
    $member_of = array_map('intval', (array) get_user_meta($user_id, 'mailpn_user_list'));
    foreach ($list_ids as $list_id) {
      if (!in_array($list_id, $member_of, true)) {
        add_user_meta($user_id, 'mailpn_user_list', $list_id);
      }
    }
    if (self::suppression_reason($user->user_email) === 'unsubscribe'
      && class_exists('MAILPN_Suppression')) {
      MAILPN_Suppression::remove($user->user_email);
    }
    self::audit($user_id, 'subscriber_confirmed', [
      'method' => sanitize_key($method),
      'list_ids' => $list_ids,
    ]);
    self::automation_trigger('mailpn.subscriber_confirmed', [
      'user_id' => $user_id,
      'method' => sanitize_key($method),
      'list_ids' => $list_ids,
    ]);
    do_action('mailpn_subscriber_confirmed', $user_id, $method, $list_ids);
    if (class_exists('MAILPN_Settings')) {
      $settings = new MAILPN_Settings();
      if (method_exists($settings, 'mailpn_trigger_welcome_emails')) {
        $settings->mailpn_trigger_welcome_emails($user_id);
      }
    }
    return true;
  }

  /** Public endpoint dispatcher (init, before the settings handler). */
  public static function handle_public_action() {
    if (!isset($_GET['mailpn_action']) || !is_string($_GET['mailpn_action'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Each handler verifies its own token/nonce.
      return;
    }
    $action = sanitize_key(wp_unslash($_GET['mailpn_action'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ($action === 'subscription-preferences') {
      self::handle_preferences_request();
    } elseif ($action === 'subscription-confirm') {
      self::handle_confirm_request();
    } elseif ($action === 'subscription-subscribe') {
      self::handle_subscribe_request();
    }
  }

  /* ──────────────────────────────────
     Admin: segments CRUD, live count, settings
     ────────────────────────────────── */

  /**
   * URL of the "Segments & preferences" section of the MailPN
   * settings page. The section wrapper carries this id in the
   * settings page markup, so the fragment lands the admin on it.
   */
  public static function settings_url() {
    return admin_url('admin.php?page=mailpn_options') . '#mailpn_section_segments_start';
  }

  /**
   * Redirect shim for the retired standalone page: bookmarks and
   * old links to admin.php?page=mailpn_segments land on the
   * "Segments & preferences" section of the settings page instead
   * of an error screen. Runs on wp_admin_page_not_found (since
   * WP 7.2 the menu resolution dies with a 404 for unknown pages
   * before admin_init can run) and on admin_init as a fallback
   * for older WordPress versions. The page check makes it a
   * no-op for any other unknown admin page.
   */
  public static function redirect_legacy_page() {
    global $pagenow;
    if ($pagenow !== 'admin.php'
      || !isset($_GET['page']) || !is_string($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      || sanitize_key(wp_unslash($_GET['page'])) !== 'mailpn_segments') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      return;
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  /** Human-readable conditions summary of a stored segment. */
private static function condition_summary($definition) {
    $labels = [
      'list' => __('list', 'mailpn'),
      'tag' => __('tag', 'mailpn'),
      'role' => __('role', 'mailpn'),
      'activity' => __('activity', 'mailpn'),
      'woocommerce' => __('WooCommerce', 'mailpn'),
      'consent' => __('consent', 'mailpn'),
    ];
    $parts = [];
    foreach ($definition['conditions'] as $condition) {
      $parts[] = isset($labels[$condition['type']]) ? $labels[$condition['type']] : $condition['type'];
    }
    if (empty($parts)) {
      return __('No conditions (all reachable subscribers)', 'mailpn');
    }
    $joiner = $definition['match'] === 'any' ? ' OR ' : ' AND ';
    return implode($joiner, $parts);
  }

public static function render_condition_row($index, $condition) {
    $type = isset($condition['type']) ? $condition['type'] : 'list';
    $operator = isset($condition['operator']) ? $condition['operator'] : 'in';
    $prefix = 'definition[conditions][' . $index . ']';
    $lists = self::lists();
    $roles = function_exists('wp_roles') ? wp_roles()->roles : [];
    ?>
    <fieldset class="mailpn-segment-condition" style="border:1px solid #ccd0d4;padding:12px;margin-bottom:12px;">
      <p>
        <label>
          <strong><?php esc_html_e('Condition', 'mailpn'); ?></strong>
          <select name="<?php echo esc_attr($prefix); ?>[type]" class="mailpn-select mailpn-segment-type">
            <?php
            $types = [
              'list' => __('In distribution list', 'mailpn'),
              'tag' => __('Has tag', 'mailpn'),
              'role' => __('Has role', 'mailpn'),
              'activity' => __('Email activity', 'mailpn'),
              'woocommerce' => __('WooCommerce purchase', 'mailpn'),
              'consent' => __('Consent', 'mailpn'),
            ];
            foreach ($types as $value => $label) :
              ?>
              <option value="<?php echo esc_attr($value); ?>" <?php selected($type, $value); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-segment-remove"><?php esc_html_e('Remove', 'mailpn'); ?></button>
      </p>

      <div data-group="list tag role">
        <label>
          <?php esc_html_e('Operator', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[operator]" class="mailpn-select">
            <option value="in" <?php selected($operator, 'in'); ?>><?php esc_html_e('is in / has', 'mailpn'); ?></option>
            <option value="not_in" <?php selected($operator, 'not_in'); ?>><?php esc_html_e('is not in / has not', 'mailpn'); ?></option>
          </select>
        </label>
      </div>

      <div data-group="list">
        <label><?php esc_html_e('Lists', 'mailpn'); ?><br />
          <select name="<?php echo esc_attr($prefix); ?>[list_ids][]" multiple="multiple" size="4" class="mailpn-select">
            <?php foreach ($lists as $list_id => $title) : ?>
              <option value="<?php echo esc_attr($list_id); ?>"
                <?php selected(!empty($condition['list_ids']) && in_array($list_id, $condition['list_ids'], true)); ?>>
                <?php echo esc_html($title); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <?php if (empty($lists)) : ?>
          <span class="description"><?php esc_html_e('No distribution lists yet: create them under MailPN > Distribution Lists.', 'mailpn'); ?></span>
        <?php endif; ?>
      </div>

      <div data-group="tag">
        <label><?php esc_html_e('Tags (comma separated)', 'mailpn'); ?><br />
          <input type="text" class="mailpn-field mailpn-input" name="<?php echo esc_attr($prefix); ?>[tags]"
                 value="<?php echo esc_attr(!empty($condition['tags']) ? implode(', ', $condition['tags']) : ''); ?>" />
        </label>
      </div>

      <div data-group="role">
        <label><?php esc_html_e('Roles', 'mailpn'); ?><br />
          <select name="<?php echo esc_attr($prefix); ?>[roles][]" multiple="multiple" size="4" class="mailpn-select">
            <?php foreach ((array) $roles as $role_key => $role) : ?>
              <option value="<?php echo esc_attr($role_key); ?>"
                <?php selected(!empty($condition['roles']) && in_array($role_key, $condition['roles'], true)); ?>>
                <?php echo esc_html(isset($role['name']) ? $role['name'] : $role_key); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <div data-group="activity">
        <label><?php esc_html_e('Event', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[event]" class="mailpn-select">
            <option value="opened" <?php selected(isset($condition['event']) ? $condition['event'] : '', 'opened'); ?>><?php esc_html_e('Opened', 'mailpn'); ?></option>
            <option value="clicked" <?php selected(isset($condition['event']) ? $condition['event'] : '', 'clicked'); ?>><?php esc_html_e('Clicked', 'mailpn'); ?></option>
            <option value="any" <?php selected(isset($condition['event']) ? $condition['event'] : '', 'any'); ?>><?php esc_html_e('Opened or clicked', 'mailpn'); ?></option>
          </select>
        </label>
        <label><?php esc_html_e('When', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[operator]" class="mailpn-select">
            <option value="within" <?php selected($operator, 'within'); ?>><?php esc_html_e('within the last', 'mailpn'); ?></option>
            <option value="not_within" <?php selected($operator, 'not_within'); ?>><?php esc_html_e('not within the last', 'mailpn'); ?></option>
          </select>
        </label>
        <label>
          <input type="number" min="1" max="3650" name="<?php echo esc_attr($prefix); ?>[days]"
                 value="<?php echo esc_attr(isset($condition['days']) && $type === 'activity' ? $condition['days'] : 90); ?>" />
          <?php esc_html_e('days', 'mailpn'); ?>
        </label>
      </div>

      <div data-group="woocommerce">
        <?php if (!class_exists('WooCommerce')) : ?>
          <p class="description"><?php esc_html_e('WooCommerce is not active: this condition matches nobody until it is.', 'mailpn'); ?></p>
        <?php endif; ?>
        <label><?php esc_html_e('Purchase', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[woo_kind]" class="mailpn-select">
            <?php
            $kinds = [
              'any_purchase' => __('Has bought anything', 'mailpn'),
              'product' => __('Bought product', 'mailpn'),
              'category' => __('Bought from category', 'mailpn'),
              'min_total' => __('Total spent at least', 'mailpn'),
            ];
            foreach ($kinds as $value => $label) :
              ?>
              <option value="<?php echo esc_attr($value); ?>"
                <?php selected(isset($condition['woo_kind']) ? $condition['woo_kind'] : '', $value); ?>>
                <?php echo esc_html($label); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><?php esc_html_e('Operator', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[operator]" class="mailpn-select">
            <option value="has" <?php selected($operator, 'has'); ?>><?php esc_html_e('has', 'mailpn'); ?></option>
            <option value="not_has" <?php selected($operator, 'not_has'); ?>><?php esc_html_e('has not', 'mailpn'); ?></option>
          </select>
        </label>
        <p>
          <label><?php esc_html_e('Product ID', 'mailpn'); ?>
            <input type="number" min="0" name="<?php echo esc_attr($prefix); ?>[product_id]"
                   value="<?php echo esc_attr(isset($condition['product_id']) ? $condition['product_id'] : 0); ?>" />
          </label>
          <label><?php esc_html_e('Category', 'mailpn'); ?>
            <select name="<?php echo esc_attr($prefix); ?>[category_id]" class="mailpn-select">
              <option value="0"><?php esc_html_e('Select category', 'mailpn'); ?></option>
              <?php
              $terms = taxonomy_exists('product_cat')
                ? get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]) : [];
              foreach ((array) $terms as $term) :
                if (!is_object($term)) {
                  continue;
                }
                ?>
                <option value="<?php echo esc_attr($term->term_id); ?>"
                  <?php selected(isset($condition['category_id']) ? $condition['category_id'] : 0, $term->term_id); ?>>
                  <?php echo esc_html($term->name); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label><?php esc_html_e('Amount', 'mailpn'); ?>
            <input type="number" min="0" step="0.01" name="<?php echo esc_attr($prefix); ?>[amount]"
                   value="<?php echo esc_attr(isset($condition['amount']) ? $condition['amount'] : 0); ?>" />
          </label>
          <label><?php esc_html_e('Within days (0 = all time)', 'mailpn'); ?>
            <input type="number" min="0" max="3650" name="<?php echo esc_attr($prefix); ?>[days]"
                   value="<?php echo esc_attr(isset($condition['days']) && $type === 'woocommerce' ? $condition['days'] : 0); ?>" />
          </label>
        </p>
        <p class="description"><?php esc_html_e('Processing and completed orders. Product/category/amount fields only apply to the matching purchase type.', 'mailpn'); ?></p>
      </div>

      <div data-group="consent">
        <label><?php esc_html_e('Consent source', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[consent_source]" class="mailpn-select">
            <option value="mailpn" <?php selected(isset($condition['consent_source']) ? $condition['consent_source'] : '', 'mailpn'); ?>><?php esc_html_e('MailPN newsletter', 'mailpn'); ?></option>
            <option value="cookies" <?php selected(isset($condition['consent_source']) ? $condition['consent_source'] : '', 'cookies'); ?>><?php esc_html_e('PN Cookies Manager', 'mailpn'); ?></option>
          </select>
        </label>
        <label><?php esc_html_e('Cookie category', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[consent_category]" class="mailpn-select">
            <?php foreach (self::COOKIE_CATEGORIES as $category) : ?>
              <option value="<?php echo esc_attr($category); ?>"
                <?php selected(isset($condition['consent_category']) ? $condition['consent_category'] : '', $category); ?>>
                <?php echo esc_html(ucfirst($category)); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><?php esc_html_e('State', 'mailpn'); ?>
          <select name="<?php echo esc_attr($prefix); ?>[consent_state]" class="mailpn-select">
            <option value="granted" <?php selected(isset($condition['consent_state']) ? $condition['consent_state'] : '', 'granted'); ?>><?php esc_html_e('Granted', 'mailpn'); ?></option>
            <option value="not_granted" <?php selected(isset($condition['consent_state']) ? $condition['consent_state'] : '', 'not_granted'); ?>><?php esc_html_e('Not granted / unknown', 'mailpn'); ?></option>
          </select>
        </label>
        <p class="description"><?php esc_html_e('Cookie consent is recorded per user when a logged-in visitor has given it in the PN Cookies Manager banner; subscribers with no record count as not granted.', 'mailpn'); ?></p>
      </div>
    </fieldset>
    <?php
  }

private static function render_recent_audit() {
    $users = get_users([
      'fields' => 'ids',
      'number' => 200,
      'meta_key' => 'mailpn_preferences_log', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
      'meta_compare' => 'EXISTS',
    ]);
    $entries = [];
    foreach ((array) $users as $user_id) {
      $log = get_user_meta($user_id, 'mailpn_preferences_log', true);
      if (!is_array($log)) {
        continue;
      }
      foreach ($log as $entry) {
        if (is_array($entry) && !empty($entry['time'])) {
          $entries[] = [
            'time' => intval($entry['time']),
            'user_id' => intval($user_id),
            'event' => isset($entry['event']) ? $entry['event'] : '',
          ];
        }
      }
    }
    if (empty($entries)) {
      return;
    }
    usort($entries, function ($a, $b) {
      return $b['time'] <=> $a['time'];
    });
    $entries = array_slice($entries, 0, 20);
    ?>
    <h2><?php esc_html_e('Recent subscription changes (audit)', 'mailpn'); ?></h2>
    <table class="widefat striped">
      <thead><tr>
        <th><?php esc_html_e('When', 'mailpn'); ?></th>
        <th><?php esc_html_e('User', 'mailpn'); ?></th>
        <th><?php esc_html_e('Event', 'mailpn'); ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ($entries as $entry) : ?>
        <?php $user = get_userdata($entry['user_id']); ?>
        <tr>
          <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $entry['time'])); ?></td>
          <td><?php echo esc_html($user ? $user->user_email : ('#' . $entry['user_id'])); ?></td>
          <td><?php echo esc_html($entry['event']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php
  }

  public static function summary_for_segment($segment_id) {
    return self::condition_summary(self::get_definition($segment_id));
  }

  /**
   * "Segments & preferences" settings section (since 1.0.224 the
   * standalone page is retired): the segment list and editor, the
   * subscription/double opt-in settings and the recent audit,
   * rendered inside the MailPN settings page through the Forms
   * class. The block is not a form of its own (the settings page
   * already is one): segment writes go through the AJAX endpoints
   * below (assets/js/mailpn-settings-sections.js drives them),
   * and the subscription settings are regular fields of the
   * settings form, stored by handle_options_form_save().
   */
  public static function render_settings_section_fields() {
    $segments = self::segments();
    $definition = ['match' => 'all', 'conditions' => [['type' => 'list', 'operator' => 'in', 'list_ids' => []]]];
    ?>
    <div id="mailpn-settings-segment">
      <p><?php esc_html_e('Dynamic segments store only their conditions: membership is recalculated when a campaign is sent, so it always reflects current lists, tags, activity, purchases and consent. Suppressed addresses, pending double opt-in subscribers and users who turned notifications off are never included. Use a segment as a campaign destination with Email distribution = Dynamic segment in the campaign editor.', 'mailpn'); ?></p>

      <h3><?php esc_html_e('Segments', 'mailpn'); ?></h3>
      <?php if (empty($segments)) : ?>
        <p id="mailpn-settings-segment-empty"><?php esc_html_e('No segments yet. Create the first one below.', 'mailpn'); ?></p>
      <?php endif; ?>
      <table class="widefat striped" id="mailpn-settings-segment-table"<?php echo empty($segments) ? ' style="display:none"' : ''; ?>>
        <thead><tr>
          <th><?php esc_html_e('Name', 'mailpn'); ?></th>
          <th><?php esc_html_e('Conditions', 'mailpn'); ?></th>
          <th><?php esc_html_e('Subscribers now', 'mailpn'); ?></th>
          <th><?php esc_html_e('Actions', 'mailpn'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($segments as $segment_id => $title) : ?>
          <tr data-mailpn-segment-row="<?php echo esc_attr($segment_id); ?>">
            <td><strong data-mailpn-segment-title><?php echo esc_html($title); ?></strong></td>
            <td data-mailpn-segment-summary><?php echo esc_html(self::condition_summary(self::get_definition($segment_id))); ?></td>
            <td data-mailpn-segment-count><?php echo esc_html(number_format_i18n(self::segment_count($segment_id))); ?></td>
            <td>
              <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" data-mailpn-segment-edit="<?php echo esc_attr($segment_id); ?>"><?php esc_html_e('Edit', 'mailpn'); ?></button>
              |
              <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" data-mailpn-segment-delete="<?php echo esc_attr($segment_id); ?>"><?php esc_html_e('Delete', 'mailpn'); ?></button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <h3 id="mailpn-settings-segment-editor-title"><?php esc_html_e('New segment', 'mailpn'); ?></h3>
      <div id="mailpn-settings-segment-editor">
        <input type="hidden" id="mailpn-settings-segment-id" name="mailpn_settings_segment_id" value="0" />
        <p>
          <label for="mailpn-settings-segment-name"><strong><?php esc_html_e('Segment name', 'mailpn'); ?></strong></label><br />
          <input type="text" class="mailpn-field mailpn-input" id="mailpn-settings-segment-name" name="segment_title" />
        </p>
        <p>
          <label for="mailpn-settings-segment-match"><strong><?php esc_html_e('Match', 'mailpn'); ?></strong></label>
          <select id="mailpn-settings-segment-match" name="definition[match]" class="mailpn-select">
            <option value="all"><?php esc_html_e('All conditions (AND)', 'mailpn'); ?></option>
            <option value="any"><?php esc_html_e('Any condition (OR)', 'mailpn'); ?></option>
          </select>
        </p>
        <div id="mailpn-settings-segment-conditions">
          <?php foreach ($definition['conditions'] as $index => $condition) : ?>
            <?php self::render_condition_row($index, $condition); ?>
          <?php endforeach; ?>
        </div>
        <template id="mailpn-settings-segment-condition-template">
          <?php self::render_condition_row('__INDEX__', ['type' => 'list', 'operator' => 'in', 'list_ids' => []]); ?>
        </template>
        <p>
          <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-settings-segment-add-condition"><?php esc_html_e('Add condition', 'mailpn'); ?></button>
          <strong><?php esc_html_e('Subscribers now:', 'mailpn'); ?></strong>
          <span id="mailpn-settings-segment-live-count">…</span>
        </p>
        <p>
          <button type="button" class="mailpn-btn mailpn-btn-mini" id="mailpn-settings-segment-save"><?php esc_html_e('Create segment', 'mailpn'); ?></button>
          <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-settings-segment-new" style="display:none"><?php esc_html_e('Create a new segment instead', 'mailpn'); ?></button>
          <span id="mailpn-settings-segment-message" role="status"></span>
        </p>
      </div>

      <hr />
      <h3><?php esc_html_e('Subscription, double opt-in and preference center', 'mailpn'); ?></h3>
      <input type="hidden" name="mailpn_phase2_section_present" value="1" />
      <?php
      $mailpn_phase2_fields = [
        [
          'id' => 'mailpn_double_optin_enabled',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'label' => __('Double opt-in', 'mailpn'),
          'description' => __('Require email confirmation for new subscribers from the subscribe form. Pending subscribers receive no campaigns or welcome emails until they confirm. Confirmation links are signed, expire, and only confirm on POST so mail scanners cannot confirm by following the link.', 'mailpn'),
        ],
        [
          'id' => 'mailpn_double_optin_expiry_hours',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'number',
          'min' => '1',
          'max' => '720',
          'label' => __('Confirmation link expiry (hours)', 'mailpn'),
          'value' => self::confirm_expiry_hours(),
        ],
        [
          'id' => 'mailpn_preferences_page_id',
          'class' => 'mailpn-select mailpn-width-100-percent',
          'input' => 'select',
          'options' => self::preferences_page_options(),
          'label' => __('Preference center page', 'mailpn'),
          'description' => __('Optional. Put the [mailpn-preferences] shortcode on that page; signed links from emails will land there. Without a page, the signed link renders the form by itself. Subscribers choose lists/topics and frequency (every campaign, weekly or monthly) without logging in; every change is audited on their user record.', 'mailpn'),
        ],
      ];
      foreach ($mailpn_phase2_fields as $mailpn_phase2_field) {
        MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_phase2_field, 'option', 0, 0, 'half');
      }
      ?>
      <p>
        <?php esc_html_e('Subscribe form shortcode:', 'mailpn'); ?>
        <code>[mailpn-subscribe]</code>
        <?php esc_html_e('optionally with list IDs and a name field:', 'mailpn'); ?>
        <code>[mailpn-subscribe list="12,34" name="1"]</code>
      </p>
      <p class="description"><?php esc_html_e('Automation hooks for the PN suite: pn_automation_trigger fires with mailpn.campaign_opened, mailpn.campaign_clicked and mailpn.subscriber_confirmed (IDs and timestamps only, no personal data).', 'mailpn'); ?></p>

      <?php self::render_recent_audit(); ?>
    </div>
    <?php
  }

  /** Pages list for the preference center page select. */
  private static function preferences_page_options() {
    $options = [0 => __('No page: use the built-in signed link page', 'mailpn')];
    foreach ((array) get_pages(['post_status' => 'publish']) as $page) {
      $options[$page->ID] = get_the_title($page->ID);
    }
    return $options;
  }

  /**
   * Store the subscription/double opt-in settings from a values
   * map. Single write path since 1.0.224, shared by the legacy
   * admin-post handler and by the settings section
   * (mailpn_form_save), writing exactly the same options with the
   * same clamps the standalone page applied.
   *
   * @param array $values Field name => unslashed string value.
   */
  public static function store_settings_from_values(array $values) {
    update_option('mailpn_double_optin_enabled', !empty($values['mailpn_double_optin_enabled']) ? 'on' : 'off');
    $hours = isset($values['mailpn_double_optin_expiry_hours'])
      ? intval($values['mailpn_double_optin_expiry_hours']) : 48;
    update_option('mailpn_double_optin_expiry_hours', max(1, min(720, $hours > 0 ? $hours : 48)));
    $page_id = isset($values['mailpn_preferences_page_id'])
      ? absint($values['mailpn_preferences_page_id']) : 0;
    if ($page_id && get_post_type($page_id) !== 'page') {
      $page_id = 0;
    }
    update_option('mailpn_preferences_page_id', $page_id);
  }

  /**
   * Save path of the settings section: only act when the section
   * was part of the submitted options form (its hidden marker is
   * present).
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!current_user_can('manage_options')) {
      return;
    }
    if (!array_key_exists('mailpn_phase2_section_present', $key_value)) {
      return;
    }
    self::store_settings_from_values($key_value);
  }

  /**
   * Load one segment into the settings section editor: returns
   * its title, match mode and the condition rows rendered
   * server-side with the same markup as everywhere else, so the
   * editor edits exactly what the campaign builder edits.
   */
  public static function ajax_segment_get() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_segment_get')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $segment_id = isset($_POST['segment_id']) ? absint(wp_unslash($_POST['segment_id'])) : 0;
    if (!$segment_id || get_post_type($segment_id) !== 'mailpn_segment') {
      wp_send_json_error(['message' => 'not_found'], 404);
    }
    $definition = self::get_definition($segment_id);
    if (empty($definition['conditions'])) {
      $definition['conditions'] = [['type' => 'list', 'operator' => 'in', 'list_ids' => []]];
    }
    ob_start();
    foreach ($definition['conditions'] as $index => $condition) {
      self::render_condition_row($index, $condition);
    }
    $rows_html = ob_get_clean();
    wp_send_json_success([
      'id' => $segment_id,
      'title' => get_the_title($segment_id),
      'match' => isset($definition['match']) ? $definition['match'] : 'all',
      'rows_html' => $rows_html,
      'count' => self::segment_count($segment_id),
    ]);
  }

  /**
   * Create or update a segment from the settings section. Same
   * capability, nonce discipline and storage (store_segment) as
   * the campaign editor endpoint; the response carries everything
   * the section list needs to refresh the row in place.
   */
  public static function ajax_segment_save() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_segment_save')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $segment_id = isset($_POST['segment_id']) ? absint(wp_unslash($_POST['segment_id'])) : 0;
    $title = isset($_POST['segment_title']) && is_string($_POST['segment_title'])
      ? sanitize_text_field(wp_unslash($_POST['segment_title'])) : '';
    $definition = isset($_POST['definition']) && is_array($_POST['definition'])
      ? wp_unslash($_POST['definition']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelisted in sanitize_definition().
    $stored = self::store_segment($title, $definition, $segment_id);
    if ($stored['error'] === 'conditions') {
      wp_send_json_error(['message' => 'conditions', 'error_content' => esc_html__('The segment was not saved: add at least one complete condition (for example a selected list, tag or product).', 'mailpn')]);
    }
    if ($stored['error'] !== '' || !$stored['id']) {
      wp_send_json_error(['message' => 'save', 'error_content' => esc_html__('The segment could not be saved. Please try again.', 'mailpn')]);
    }
    wp_send_json_success([
      'id' => $stored['id'],
      'title' => get_the_title($stored['id']),
      'summary' => self::condition_summary(self::get_definition($stored['id'])),
      'count' => self::segment_count($stored['id']),
    ]);
  }

  public static function ajax_segment_count() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_segment_count')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $definition = isset($_POST['definition']) && is_array($_POST['definition'])
      ? wp_unslash($_POST['definition']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelisted in sanitize_definition().
    $definition = self::sanitize_definition($definition);
    wp_send_json_success([
      'count' => count(self::resolve_definition($definition)),
      'conditions' => count($definition['conditions']),
    ]);
  }

  /**
   * Store a segment (create or update) from a raw definition.
   *
   * Shared since 1.0.164 by the Segments page form handler and by
   * the campaign editor's inline builder AJAX endpoint, so both
   * paths save exactly the same post type, meta keys and sanitized
   * definition.
   *
   * @param string $title         Segment title (sanitized here).
   * @param array  $raw_definition Unsanitized definition array.
   * @param int    $segment_id    Existing segment to update, or 0.
   * @return array {id: int, error: string} error is '' on success,
   *               'conditions' when the definition has no usable
   *               condition, 'save' when the post could not be
   *               stored.
   */
  public static function store_segment($title, $raw_definition, $segment_id = 0) {
    $title = is_string($title) ? sanitize_text_field($title) : '';
    if ($title === '') {
      $title = __('Untitled segment', 'mailpn');
    }
    $definition = self::sanitize_definition(is_array($raw_definition) ? $raw_definition : []);
    if (empty($definition['conditions'])) {
      // An empty definition would reach every reachable subscriber:
      // refuse it instead of saving a segment that broad by accident.
      return ['id' => 0, 'error' => 'conditions'];
    }

    if ($segment_id && get_post_type($segment_id) === 'mailpn_segment') {
      wp_update_post(['ID' => $segment_id, 'post_title' => $title]);
    } else {
      $segment_id = wp_insert_post([
        'post_type' => 'mailpn_segment',
        'post_status' => 'publish',
        'post_title' => $title,
      ]);
    }
    if (!$segment_id || is_wp_error($segment_id)) {
      return ['id' => 0, 'error' => 'save'];
    }
    update_post_meta($segment_id, 'mailpn_segment_definition', $definition);
    update_post_meta($segment_id, 'mailpn_segment_updated', time());
    return ['id' => intval($segment_id), 'error' => ''];
  }

  public static function handle_segment_save() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_segment_save');
    $segment_id = isset($_POST['segment_id']) ? absint(wp_unslash($_POST['segment_id'])) : 0;
    $title = isset($_POST['segment_title']) && is_string($_POST['segment_title'])
      ? sanitize_text_field(wp_unslash($_POST['segment_title'])) : '';
    $definition = isset($_POST['definition']) && is_array($_POST['definition'])
      ? wp_unslash($_POST['definition']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelisted in sanitize_definition().
    $stored = self::store_segment($title, $definition, $segment_id);
    if ($stored['error'] === 'conditions') {
      wp_safe_redirect(add_query_arg('mailpn_segment_error', 'conditions', self::settings_url()));
      exit;
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  /**
   * Create a segment from the campaign editor without leaving it
   * (1.0.164). Same capability and storage as the Segments page:
   * the segment is a regular mailpn_segment post written by
   * store_segment(), and the response lets the editor add it to
   * the distribution select and select it in place.
   */
  public static function ajax_segment_create() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_segment_create')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $title = isset($_POST['segment_title']) && is_string($_POST['segment_title'])
      ? sanitize_text_field(wp_unslash($_POST['segment_title'])) : '';
    $definition = isset($_POST['definition']) && is_array($_POST['definition'])
      ? wp_unslash($_POST['definition']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Whitelisted in sanitize_definition().
    $stored = self::store_segment($title, $definition, 0);
    if ($stored['error'] === 'conditions') {
      wp_send_json_error(['message' => 'conditions', 'error_content' => esc_html__('The segment was not saved: add at least one complete condition (for example a selected list, tag or product).', 'mailpn')]);
    }
    if ($stored['error'] !== '' || !$stored['id']) {
      wp_send_json_error(['message' => 'save', 'error_content' => esc_html__('The segment could not be saved. Please try again.', 'mailpn')]);
    }
    wp_send_json_success([
      'id' => $stored['id'],
      'title' => get_the_title($stored['id']),
      'count' => self::segment_count($stored['id']),
    ]);
  }

  /**
   * Inline segment builder for the campaign editor (1.0.164).
   *
   * Printed by MAILPN_Post_Type_Mail::mailpn_meta_box_function()
   * inside the Campaign details box, wrapped in the same Forms
   * parent structure as every conditional field, so it is only
   * visible while the distribution is "segment". It reuses
   * render_condition_row() verbatim and the same field names as
   * the Segments page form, so the definition it posts to the
   * count and create endpoints is identical to the page's. It is
   * not a <form>: the campaign editor already is one, so the
   * script below serializes the block's fields by hand.
   *
   * Only rendered for users who can manage segments
   * (manage_options, the capability both endpoints require).
   */
  public static function render_inline_segment_builder() {
    if (!current_user_can('manage_options')) {
      return;
    }
    $definition = ['match' => 'all', 'conditions' => [['type' => 'list', 'operator' => 'in', 'list_ids' => []]]];
    ?>
    <div class="mailpn-input-wrapper">
      <div class="mailpn-field" data-mailpn-parent="mailpn_distribution" data-mailpn-parent-option="segment">
        <div id="mailpn-inline-segment">
          <p>
            <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-inline-segment-toggle" aria-expanded="false"><?php esc_html_e('Create new segment', 'mailpn'); ?></button>
          </p>
          <div id="mailpn-inline-segment-body" style="display:none">
            <p>
              <label for="mailpn-inline-segment-name"><strong><?php esc_html_e('Segment name', 'mailpn'); ?></strong></label><br />
              <input type="text" class="mailpn-input mailpn-width-100-percent" id="mailpn-inline-segment-name" name="segment_title" />
            </p>
            <p>
              <label for="mailpn-inline-segment-match"><strong><?php esc_html_e('Match', 'mailpn'); ?></strong></label>
              <select id="mailpn-inline-segment-match" name="definition[match]" class="mailpn-select">
                <option value="all"><?php esc_html_e('All conditions (AND)', 'mailpn'); ?></option>
                <option value="any"><?php esc_html_e('Any condition (OR)', 'mailpn'); ?></option>
              </select>
            </p>
            <div id="mailpn-inline-segment-conditions">
              <?php foreach ($definition['conditions'] as $index => $condition) : ?>
                <?php self::render_condition_row($index, $condition); ?>
              <?php endforeach; ?>
            </div>
            <template id="mailpn-inline-segment-condition-template">
              <?php self::render_condition_row('__INDEX__', ['type' => 'list', 'operator' => 'in', 'list_ids' => []]); ?>
            </template>
            <p>
              <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-inline-segment-add-condition"><?php esc_html_e('Add condition', 'mailpn'); ?></button>
              <strong><?php esc_html_e('Subscribers now:', 'mailpn'); ?></strong>
              <span id="mailpn-inline-segment-live-count">…</span>
            </p>
            <p>
              <button type="button" class="mailpn-btn mailpn-btn-mini" id="mailpn-inline-segment-create"><?php esc_html_e('Create segment', 'mailpn'); ?></button>
              <span id="mailpn-inline-segment-message" role="status"></span>
            </p>
          </div>
        </div>
      </div>
    </div>
    <?php self::render_inline_segment_script(); ?>
    <?php
  }

  /**
   * Script of the inline builder: the Segments page script adapted
   * to a block inside the campaign form (no own <form> element, so
   * fields are serialized manually; disabled fields of hidden
   * condition groups are skipped, exactly like FormData does).
   */
  private static function render_inline_segment_script() {
    $config = wp_json_encode([
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'countNonce' => wp_create_nonce('mailpn_segment_count'),
      'createNonce' => wp_create_nonce('mailpn_segment_create'),
      'createdText' => __('Segment created and selected.', 'mailpn'),
      'errorText' => __('The segment could not be created. Please review the conditions and try again.', 'mailpn'),
    ]);
    ?>
    <script>
    (function () {
      var cfg = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded above. ?>;
      var root = document.getElementById('mailpn-inline-segment');
      if (!root) { return; }
      var container = document.getElementById('mailpn-inline-segment-conditions');
      var template = document.getElementById('mailpn-inline-segment-condition-template');
      var countEl = document.getElementById('mailpn-inline-segment-live-count');
      var messageEl = document.getElementById('mailpn-inline-segment-message');
      var toggle = document.getElementById('mailpn-inline-segment-toggle');
      var body = document.getElementById('mailpn-inline-segment-body');
      if (!container || !template || !countEl) { return; }

      toggle.addEventListener('click', function () {
        var open = body.style.display !== 'none';
        body.style.display = open ? 'none' : '';
        toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        if (!open) { liveCount(); }
      });

      function rows() {
        return Array.prototype.slice.call(container.querySelectorAll('.mailpn-segment-condition'));
      }
      function refreshRow(row) {
        var type = row.querySelector('.mailpn-segment-type').value;
        Array.prototype.forEach.call(row.querySelectorAll('[data-group]'), function (group) {
          var show = group.getAttribute('data-group').split(' ').indexOf(type) !== -1;
          group.style.display = show ? '' : 'none';
          Array.prototype.forEach.call(group.querySelectorAll('input, select'), function (field) {
            field.disabled = !show;
          });
        });
      }
      function reindex() {
        rows().forEach(function (row, i) {
          Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (field) {
            field.name = field.name.replace(/\[conditions\]\[[^\]]+\]/, '[conditions][' + i + ']');
          });
          refreshRow(row);
        });
      }
      function serialize() {
        var data = new FormData();
        Array.prototype.forEach.call(root.querySelectorAll('input, select, textarea'), function (field) {
          if (!field.name || field.disabled) { return; }
          if (field.type === 'checkbox' || field.type === 'radio') {
            if (field.checked) { data.append(field.name, field.value); }
            return;
          }
          if (field.tagName === 'SELECT' && field.multiple) {
            Array.prototype.forEach.call(field.selectedOptions, function (option) {
              data.append(field.name, option.value);
            });
            return;
          }
          data.append(field.name, field.value);
        });
        return data;
      }
      var timer = null;
      function liveCount() {
        clearTimeout(timer);
        timer = setTimeout(function () {
          reindex();
          var data = serialize();
          data.append('action', 'mailpn_segment_count');
          data.append('nonce', cfg.countNonce);
          fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (r) { return r.json(); })
            .then(function (response) {
              if (response && response.success) {
                countEl.textContent = String(response.data.count);
              }
            })
            .catch(function () {});
        }, 400);
      }
      document.getElementById('mailpn-inline-segment-add-condition').addEventListener('click', function () {
        var node = template.content.firstElementChild.cloneNode(true);
        container.appendChild(node);
        reindex();
        liveCount();
      });
      container.addEventListener('click', function (event) {
        if (event.target.classList.contains('mailpn-segment-remove')) {
          var row = event.target.closest('.mailpn-segment-condition');
          if (row && rows().length > 1) {
            row.remove();
            reindex();
            liveCount();
          }
        }
      });
      root.addEventListener('change', liveCount);
      root.addEventListener('input', liveCount);
      document.getElementById('mailpn-inline-segment-create').addEventListener('click', function () {
        reindex();
        var data = serialize();
        data.append('action', 'mailpn_segment_create');
        data.append('nonce', cfg.createNonce);
        messageEl.textContent = '';
        fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
          .then(function (r) { return r.json(); })
          .then(function (response) {
            if (response && response.success) {
              var select = document.getElementById('mailpn_distribution_segment');
              if (select) {
                var option = document.createElement('option');
                option.value = String(response.data.id);
                option.textContent = response.data.title;
                select.appendChild(option);
                select.value = String(response.data.id);
                select.dispatchEvent(new Event('change', { bubbles: true }));
              }
              messageEl.textContent = cfg.createdText;
            } else {
              messageEl.textContent = (response && response.data && response.data.error_content) ? response.data.error_content : cfg.errorText;
            }
          })
          .catch(function () { messageEl.textContent = cfg.errorText; });
      });
      reindex();
    })();
    </script>
    <?php
  }

  /**
   * Delete a segment from the settings section (AJAX twin of
   * handle_segment_delete()): same capability, storage and
   * permanent delete; the section removes the row in place.
   */
  public static function ajax_segment_delete() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_segment_delete')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $segment_id = isset($_POST['segment_id']) ? absint(wp_unslash($_POST['segment_id'])) : 0;
    if (!$segment_id || get_post_type($segment_id) !== 'mailpn_segment') {
      wp_send_json_error(['message' => 'not_found'], 404);
    }
    wp_delete_post($segment_id, true);
    wp_send_json_success(['id' => $segment_id]);
  }

  public static function handle_segment_delete() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    $segment_id = isset($_GET['segment']) ? absint(wp_unslash($_GET['segment'])) : 0;
    check_admin_referer('mailpn_segment_delete_' . $segment_id);
    if ($segment_id && get_post_type($segment_id) === 'mailpn_segment') {
      wp_delete_post($segment_id, true);
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  public static function handle_save_settings() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_phase2_settings');
    $values = [];
    foreach ($_POST as $field => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() above.
      if (is_string($value)) {
        $values[$field] = wp_unslash($value); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized inside store_settings_from_values().
      }
    }
    self::store_settings_from_values($values);
    wp_safe_redirect(self::settings_url());
    exit;
  }
}
} // class_exists MAILPN_Phase2
