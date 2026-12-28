<?php
/**
 * Campaign features (phase 1): automatic UTM parameters, WooCommerce
 * revenue attribution and A/B subject testing.
 *
 * Additive by design, like the AI layer: this file registers its own hooks
 * and the only touch points in existing code are three guarded calls in
 * MAILPN_Mailing::mailpn_sender_run() (subject variant, link decoration
 * before click tracking, variant stored on the sending record).
 *
 * UTM: links in the campaign body are decorated at send time, before the
 * HMAC click-tracking wrapper runs, so the UTM parameters live inside the
 * signed destination URL and tracking/unsubscribe links are untouched.
 * Template header/footer links (home, view in browser, unsubscribe) are
 * added after decoration and are never decorated.
 *
 * Attribution: when a campaign click lands on the site (signed
 * mailpn-track redirect, or a landing URL carrying mailpn_cid), a signed
 * first-party cookie `mailpn_attr` stores the campaign id for a
 * configurable window (default 30 days, last click wins). No personal
 * data is stored. Consent: if PN Cookies Manager is active (or its
 * pncm_consent cookie is present) the cookie is only set once the
 * visitor has granted the analytics or advertising category; a small
 * footer script retries after consent is given on the landing page.
 * Without PN Cookies Manager the cookie is set directly (first-party,
 * documented in the readme; disclose it in your cookie policy). The
 * behaviour can be forced with the "Consent mode" setting or the
 * `mailpn_attribution_consent` filter. On WooCommerce checkout the
 * campaign is copied to order meta (_mailpn_campaign_id etc.); without
 * WooCommerce nothing runs and nothing errors.
 *
 * A/B subject testing: when a campaign with an enabled test is queued,
 * the ten-minute cron (priority 5, before the queue processor) holds
 * back the non-sample recipients in the mailpn_ab_hold option and lets
 * only the sample (split evenly between subject A = campaign subject/title and
 * subject B) go through the normal queue, so suppression, unsubscribe
 * and rate limits apply exactly as in a normal send. After the wait
 * window a cron evaluation picks the winner by open or click rate and
 * re-queues the held recipients through mailpn_queue_add() with the
 * winning subject. Recipients who already have a record from this test
 * run are never re-queued (idempotent re-runs). One-time campaigns only.
 *
 * @link       padresenlanube.com/
 * @since      1.0.125
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
if (!defined('ABSPATH')) {
  exit;
}
if ( ! class_exists( 'MAILPN_Features' ) ) {
class MAILPN_Features {

  const COOKIE = 'mailpn_attr';
  const HOLD_OPTION = 'mailpn_ab_hold';
  const SYSTEM_TYPES = ['email_password_reset', 'email_verify_code'];

  public static function register() {
    // A/B: split the queue before the queue processor (default priority
    // 10 on the same cron action) and sweep for due evaluations.
    add_action('mailpn_cron_ten_minutes', [__CLASS__, 'cron_tick'], 5);
    add_action('mailpn_ab_evaluate', [__CLASS__, 'evaluate'], 10, 1);

    // Attribution landing points.
    add_action('init', [__CLASS__, 'maybe_claim_landing'], 20);
    add_action('template_redirect', [__CLASS__, 'maybe_claim_tracking_click'], 9);
    add_action('wp_footer', [__CLASS__, 'consent_retry_script']);
    add_action('wp_ajax_mailpn_attr_claim', [__CLASS__, 'ajax_claim']);
    add_action('wp_ajax_nopriv_mailpn_attr_claim', [__CLASS__, 'ajax_claim']);

    // WooCommerce hooks must wait until every plugin is loaded.
    add_action('plugins_loaded', [__CLASS__, 'register_woocommerce']);

    // Admin: since 1.0.166 the campaign features live in the
    // MailPN settings page as one more section (no standalone
    // page); the retired page URL redirects there. Per-campaign
    // meta box below. The redirect hangs on two hooks: on
    // WP >= 7.2 the menu is built (and unknown pages die with
    // a 404) before admin_init fires, so the shim also runs on
    // wp_admin_page_not_found; admin_init stays as the fallback
    // for older WordPress versions.
    add_action('admin_init', [__CLASS__, 'redirect_legacy_page']);
    add_action('wp_admin_page_not_found', [__CLASS__, 'redirect_legacy_page']);
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);
    add_action('admin_post_mailpn_features_save_settings', [__CLASS__, 'save_settings']);
    add_action('admin_post_mailpn_ab_action', [__CLASS__, 'handle_ab_action']);
    add_action('add_meta_boxes', [__CLASS__, 'add_meta_box']);
    add_action('save_post', [__CLASS__, 'save_meta_box'], 20, 2);
  }

  /* ──────────────────────────────────
     Settings helpers
     ────────────────────────────────── */

  public static function utm_enabled() {
    return get_option('mailpn_utm_enabled', 'on') === 'on';
  }

  public static function attribution_enabled() {
    return get_option('mailpn_attr_enabled', 'on') === 'on';
  }

  /** Attribution only runs with WooCommerce active; otherwise inactive. */
  public static function attribution_active() {
    return self::attribution_enabled() && class_exists('WooCommerce');
  }

  public static function attribution_days() {
    $days = intval(get_option('mailpn_attr_days', 30));
    return max(1, min(365, $days > 0 ? $days : 30));
  }

  private static function utm_value($value, $fallback) {
    $value = strtolower(trim((string) $value));
    $value = preg_replace('/[^a-z0-9._-]+/', '-', $value);
    $value = trim($value, '-');
    return $value !== '' ? $value : $fallback;
  }

  public static function campaign_slug($mail_id) {
    $override = get_post_meta($mail_id, 'mailpn_utm_campaign', true);
    if (is_string($override) && trim($override) !== '') {
      return self::utm_value($override, 'mail-' . intval($mail_id));
    }
    $slug = sanitize_title(get_the_title($mail_id));
    return $slug !== '' ? $slug : 'mail-' . intval($mail_id);
  }

  private static function is_campaign($mail_id) {
    if (empty($mail_id) || get_post_type($mail_id) !== 'mailpn_mail') {
      return false;
    }
    return !in_array(get_post_meta($mail_id, 'mailpn_type', true), self::SYSTEM_TYPES, true);
  }

  /* ──────────────────────────────────
     1. Automatic UTM parameters
     ────────────────────────────────── */

  /**
   * Decorate campaign body links at send time. Runs before click
   * tracking, so UTM parameters end up inside the signed destination.
   */
  public static function decorate_content($content, $mail_id) {
    if (!is_string($content) || $content === '' || !self::is_campaign($mail_id)) {
      return $content;
    }
    $utm = self::utm_enabled();
    $attr = self::attribution_active();
    if (!$utm && !$attr) {
      return $content;
    }
    $source = self::utm_value(get_option('mailpn_utm_source', 'mailpn'), 'mailpn');
    $medium = self::utm_value(get_option('mailpn_utm_medium', 'email'), 'email');
    $campaign = self::campaign_slug($mail_id);
    $scope_all = get_option('mailpn_utm_scope', 'site') === 'all';
    $home_host = self::normalize_host(wp_parse_url(home_url('/'), PHP_URL_HOST));

    return preg_replace_callback(
      '/<a\b([^>]*?)\shref=(["\'])(.*?)\2([^>]*)>/i',
      function ($m) use ($mail_id, $utm, $attr, $source, $medium, $campaign, $scope_all, $home_host) {
        $url = html_entity_decode(trim($m[3]), ENT_QUOTES, 'UTF-8');
        $decorated = self::decorate_url($url, $mail_id, $utm, $attr, $source, $medium, $campaign, $scope_all, $home_host);
        if ($decorated === $url) {
          return $m[0];
        }
        return '<a' . $m[1] . ' href=' . $m[2] . esc_url_raw($decorated) . $m[2] . $m[4] . '>';
      },
      $content
    );
  }

  private static function normalize_host($host) {
    $host = strtolower((string) $host);
    return strpos($host, 'www.') === 0 ? substr($host, 4) : $host;
  }

  private static function decorate_url($url, $mail_id, $utm, $attr, $source, $medium, $campaign, $scope_all, $home_host) {
    if ($url === '' || $url[0] === '#') {
      return $url;
    }
    // Never touch tracking, unsubscribe or view-in-browser links.
    if (strpos($url, 'mailpn-track') !== false
      || strpos($url, 'mailpn_action=subscription-unsubscribe') !== false
      || strpos($url, 'mailpn_action=subscription-preferences') !== false
      || strpos($url, 'mailpn_action=subscription-confirm') !== false
      || strpos($url, '/wp-json/mailpn/') !== false) {
      return $url;
    }
    $scheme = wp_parse_url($url, PHP_URL_SCHEME);
    $host = wp_parse_url($url, PHP_URL_HOST);
    $is_relative = ($scheme === null || $scheme === '') && ($host === null || $host === '');
    if (!$is_relative && !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
      return $url; // mailto:, tel:, javascript:, data:, ...
    }
    $own_site = $is_relative || self::normalize_host($host) === $home_host;
    if (!$own_site && !$scope_all) {
      return $url;
    }

    $fragment = wp_parse_url($url, PHP_URL_FRAGMENT);
    $base = $fragment !== null && $fragment !== ''
      ? substr($url, 0, -strlen($fragment) - 1)
      : $url;
    $query = wp_parse_url($base, PHP_URL_QUERY);
    $existing = [];
    if (is_string($query) && $query !== '') {
      parse_str($query, $existing);
    }

    $add = [];
    if ($utm) {
      // Add only the missing keys: a link that already carries some
      // utm_* parameters keeps its own values, never duplicated.
      if (!isset($existing['utm_source'])) {
        $add['utm_source'] = $source;
      }
      if (!isset($existing['utm_medium'])) {
        $add['utm_medium'] = $medium;
      }
      if (!isset($existing['utm_campaign'])) {
        $add['utm_campaign'] = $campaign;
      }
    }
    if ($attr && $own_site && !isset($existing['mailpn_cid'])) {
      $add['mailpn_cid'] = intval($mail_id);
    }
    if (empty($add)) {
      return $url;
    }
    $decorated = add_query_arg($add, $base);
    if ($fragment !== null && $fragment !== '') {
      $decorated .= '#' . $fragment;
    }
    return $decorated;
  }

  /* ──────────────────────────────────
     2. WooCommerce revenue attribution
     ────────────────────────────────── */

  /**
   * Whether the attribution cookie may be set for this visitor.
   * auto (default): require PN Cookies Manager analytics/advertising
   * consent when that plugin is active or its cookie is present,
   * otherwise set the first-party cookie directly.
   */
  public static function consent_ok() {
    $mode = get_option('mailpn_attr_consent_mode', 'auto');
    if ($mode === 'never') {
      $ok = true;
    } elseif ($mode === 'always') {
      $ok = self::pncm_consent_granted();
    } else {
      $pncm_present = class_exists('PN_COOKIES_MANAGER') || isset($_COOKIE['pncm_consent']);
      $ok = $pncm_present ? self::pncm_consent_granted() : true;
    }
    return (bool) apply_filters('mailpn_attribution_consent', $ok);
  }

  private static function pncm_consent_granted() {
    if (!isset($_COOKIE['pncm_consent']) || !is_string($_COOKIE['pncm_consent'])) {
      return false;
    }
    $decoded = json_decode(urldecode(sanitize_text_field(wp_unslash($_COOKIE['pncm_consent']))), true);
    return is_array($decoded) && (!empty($decoded['analytics']) || !empty($decoded['advertising']));
  }

  private static function set_attribution_cookie($mail_id) {
    if (headers_sent() || !self::attribution_active() || !self::consent_ok()) {
      return false;
    }
    $payload = wp_json_encode([
      'c' => intval($mail_id),
      't' => time(),
      'u' => self::campaign_slug($mail_id),
    ]);
    $encoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    $value = $encoded . '.' . wp_hash($encoded);
    $path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
    $domain = defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '';
    setcookie(self::COOKIE, $value, time() + self::attribution_days() * DAY_IN_SECONDS, $path, $domain, is_ssl(), true);
    $_COOKIE[self::COOKIE] = $value;
    return true;
  }

  /** Verified attribution from the cookie, or null. */
  public static function cookie_attribution() {
    if (!isset($_COOKIE[self::COOKIE]) || !is_string($_COOKIE[self::COOKIE])) {
      return null;
    }
    $parts = explode('.', sanitize_text_field(wp_unslash($_COOKIE[self::COOKIE])), 2);
    if (count($parts) !== 2 || !hash_equals(wp_hash($parts[0]), $parts[1])) {
      return null;
    }
    $json = base64_decode(strtr($parts[0], '-_', '+/'), true);
    $data = $json !== false ? json_decode($json, true) : null;
    if (!is_array($data) || empty($data['c']) || get_post_type(intval($data['c'])) !== 'mailpn_mail') {
      return null;
    }
    if (!empty($data['t']) && intval($data['t']) < time() - self::attribution_days() * DAY_IN_SECONDS) {
      return null;
    }
    return [
      'campaign_id' => intval($data['c']),
      'clicked_at' => isset($data['t']) ? intval($data['t']) : 0,
      'utm_campaign' => isset($data['u']) ? sanitize_text_field($data['u']) : '',
    ];
  }

  /** Landing URL carrying mailpn_cid (click tracking off or on). */
  public static function maybe_claim_landing() {
    if (is_admin() || !isset($_GET['mailpn_cid'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public landing parameter, sets only the visitor's own cookie.
      return;
    }
    $mail_id = intval(wp_unslash($_GET['mailpn_cid'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ($mail_id > 0 && self::is_campaign($mail_id)) {
      self::set_attribution_cookie($mail_id);
    }
  }

  /**
   * Signed click-tracking redirect: claim attribution before the
   * existing handler (template_redirect, priority 10) redirects.
   * The HMAC is verified exactly as the existing handler does.
   */
  public static function maybe_claim_tracking_click() {
    if (!get_query_var('mailpn-track')) {
      return;
    }
    $mail_id = intval(get_query_var('mail_id'));
    $user_id = intval(get_query_var('user_id'));
    $url = urldecode((string) get_query_var('url'));
    $token = sanitize_text_field((string) get_query_var('token'));
    if (!$mail_id || !$user_id || $url === '' || $token === '') {
      return;
    }
    if (!class_exists('MAILPN_Click_Tracking')) {
      return;
    }
    $expected = MAILPN_Click_Tracking::generate_tracking_token($mail_id, $user_id, $url);
    if (hash_equals($expected, $token) && self::is_campaign($mail_id)) {
      self::set_attribution_cookie($mail_id);
    }
  }

  /**
   * If consent was not granted yet on the landing page, retry once the
   * visitor accepts analytics/advertising in the PN Cookies banner.
   */
  public static function consent_retry_script() {
    if (is_admin() || !isset($_GET['mailpn_cid']) || !self::attribution_active() || self::consent_ok()) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      return;
    }
    if (!class_exists('PN_COOKIES_MANAGER') && !isset($_COOKIE['pncm_consent'])) {
      return;
    }
    $mail_id = intval(wp_unslash($_GET['mailpn_cid'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ($mail_id <= 0 || !self::is_campaign($mail_id)) {
      return;
    }
    $config = wp_json_encode([
      'cid' => $mail_id,
      'nonce' => wp_create_nonce('mailpn_attr_claim'),
      'url' => admin_url('admin-ajax.php'),
    ]);
    ?>
    <script>
    (function () {
      var cfg = <?php echo $config; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded above. ?>;
      var tries = 0;
      var timer = setInterval(function () {
        tries++;
        if (tries > 60) { clearInterval(timer); return; }
        var match = document.cookie.match(/(?:^|;\s*)pncm_consent=([^;]*)/);
        if (!match) { return; }
        var consent = null;
        try { consent = JSON.parse(decodeURIComponent(match[1])); } catch (e) { consent = null; }
        if (!consent || (!consent.analytics && !consent.advertising)) { return; }
        clearInterval(timer);
        var body = new URLSearchParams();
        body.append('action', 'mailpn_attr_claim');
        body.append('cid', String(cfg.cid));
        body.append('nonce', cfg.nonce);
        fetch(cfg.url, { method: 'POST', credentials: 'same-origin', body: body }).catch(function () {});
      }, 2000);
    })();
    </script>
    <?php
  }

  public static function ajax_claim() {
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_attr_claim')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $mail_id = isset($_POST['cid']) ? intval(wp_unslash($_POST['cid'])) : 0;
    if ($mail_id <= 0 || !self::is_campaign($mail_id)) {
      wp_send_json_error(['message' => 'invalid_campaign'], 400);
    }
    // Consent is re-checked server-side; this only ever sets the
    // caller's own cookie and returns no personal data.
    $set = self::set_attribution_cookie($mail_id);
    wp_send_json_success(['attributed' => $set]);
  }

  public static function register_woocommerce() {
    if (!class_exists('WooCommerce')) {
      return;
    }
    add_action('woocommerce_checkout_create_order', [__CLASS__, 'attribute_order'], 10, 1);
    add_action('woocommerce_store_api_checkout_update_order_meta', [__CLASS__, 'attribute_order'], 10, 1);
    add_action('woocommerce_order_status_completed', [__CLASS__, 'attribute_order_by_id'], 10, 1);
    add_action('woocommerce_admin_order_data_after_billing_address', [__CLASS__, 'order_admin_note'], 10, 1);
  }

  public static function attribute_order_by_id($order_id) {
    if (function_exists('wc_get_order')) {
      $order = wc_get_order($order_id);
      if ($order && self::attribute_order($order)) {
        $order->save();
      }
    }
  }

  /** Copy the cookie attribution onto the order (HPOS-safe). */
  public static function attribute_order($order) {
    if (!is_object($order) || !method_exists($order, 'get_meta') || !self::attribution_active()) {
      return false;
    }
    if ($order->get_meta('_mailpn_campaign_id')) {
      return false; // First attribution on the order wins.
    }
    $attr = self::cookie_attribution();
    if (!$attr) {
      return false;
    }
    $order->update_meta_data('_mailpn_campaign_id', $attr['campaign_id']);
    $order->update_meta_data('_mailpn_campaign_title', get_the_title($attr['campaign_id']));
    $order->update_meta_data('_mailpn_utm_campaign', $attr['utm_campaign']);
    $order->update_meta_data('_mailpn_attributed_at', $attr['clicked_at'] ? gmdate('Y-m-d H:i:s', $attr['clicked_at']) : '');
    return true;
  }

  public static function order_admin_note($order) {
    if (!is_object($order) || !method_exists($order, 'get_meta')) {
      return;
    }
    $campaign_id = intval($order->get_meta('_mailpn_campaign_id'));
    if (!$campaign_id) {
      return;
    }
    echo '<p><strong>' . esc_html__('MailPN campaign:', 'mailpn') . '</strong> '
      . esc_html(get_the_title($campaign_id) . ' (#' . $campaign_id . ')') . '</p>';
  }

  /** Orders and revenue grouped by campaign (processing + completed). */
  public static function revenue_report($limit = 1000) {
    $rows = [];
    if (!class_exists('WooCommerce') || !function_exists('wc_get_orders')) {
      return $rows;
    }
    $orders = wc_get_orders([
      'limit' => $limit,
      'status' => ['processing', 'completed'],
      'meta_query' => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
        ['key' => '_mailpn_campaign_id', 'compare' => 'EXISTS'],
      ],
      'orderby' => 'date',
      'order' => 'DESC',
    ]);
    foreach ((array) $orders as $order) {
      $campaign_id = intval($order->get_meta('_mailpn_campaign_id'));
      if (!$campaign_id) {
        continue;
      }
      if (!isset($rows[$campaign_id])) {
        $rows[$campaign_id] = [
          'campaign_id' => $campaign_id,
          'title' => get_the_title($campaign_id),
          'orders' => 0,
          'revenue' => 0.0,
          'currency' => method_exists($order, 'get_currency') ? $order->get_currency() : '',
        ];
      }
      $rows[$campaign_id]['orders']++;
      $rows[$campaign_id]['revenue'] += (float) $order->get_total();
    }
    uasort($rows, function ($a, $b) {
      return $b['revenue'] <=> $a['revenue'];
    });
    return $rows;
  }

  /* ──────────────────────────────────
     3. A/B subject testing
     ────────────────────────────────── */

  public static function ab_configured($mail_id) {
    if (get_post_meta($mail_id, 'mailpn_ab_enabled', true) !== 'on') {
      return false;
    }
    $subject_b = trim((string) get_post_meta($mail_id, 'mailpn_ab_subject_b', true));
    $subject_a = trim((string) get_post_meta($mail_id, 'mailpn_subject', true));
    if ($subject_a === '') {
      $subject_a = trim(get_the_title($mail_id));
    }
    if ($subject_b === '' || $subject_b === $subject_a) {
      return false;
    }
    // One-time campaigns only: recurring types re-queue on a schedule
    // and a single test/winner does not map onto them.
    return get_post_meta($mail_id, 'mailpn_type', true) === 'email_one_time';
  }

  /**
   * Subject for one recipient. $variant is set to 'A'/'B' when the
   * recipient belongs to a test (sample or decided remainder), '' when
   * no test applies. Called only when the caller did not pass an
   * explicit subject, so test sends and system mail are unaffected.
   */
  public static function subject_for($mail_id, $user_to, $default_subject, &$variant) {
    $variant = '';
    if (!self::ab_configured($mail_id)) {
      return $default_subject;
    }
    $assignments = get_post_meta($mail_id, 'mailpn_ab_assignments', true);
    if (is_array($assignments) && isset($assignments[$user_to])) {
      $variant = $assignments[$user_to] === 'B' ? 'B' : 'A';
    } else {
      $state = get_post_meta($mail_id, 'mailpn_ab_state', true);
      if (!in_array($state, ['decided', 'done'], true)) {
        return $default_subject;
      }
      $variant = get_post_meta($mail_id, 'mailpn_ab_winner', true) === 'B' ? 'B' : 'A';
    }
    if ($variant === 'B') {
      $subject_b = trim((string) get_post_meta($mail_id, 'mailpn_ab_subject_b', true));
      return $subject_b !== '' ? $subject_b : $default_subject;
    }
    return $default_subject;
  }

  public static function cron_tick() {
    $hold = get_option(self::HOLD_OPTION, []);
    if (is_array($hold) && !empty($hold)) {
      $clean = $hold;
      foreach (array_keys($hold) as $held_mail_id) {
        if (get_post_type(intval($held_mail_id)) !== 'mailpn_mail') {
          unset($clean[$held_mail_id]);
        }
      }
      if ($clean !== $hold) {
        update_option(self::HOLD_OPTION, $clean, false);
      }
    }
    self::maybe_start_tests();
    $testing = get_posts([
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'mailpn_mail',
      'post_status' => 'any',
      'meta_key' => 'mailpn_ab_state', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
      'meta_value' => 'testing',
    ]);
    foreach ((array) $testing as $mail_id) {
      self::evaluate(intval($mail_id));
    }
  }

  /**
   * First sight of a queued A/B campaign: hold back the non-sample
   * recipients before the queue processor sends anything.
   */
  private static function maybe_start_tests() {
    $queue = get_option('mailpn_queue');
    if (!is_array($queue) || empty($queue)) {
      return;
    }
    $hold = get_option(self::HOLD_OPTION, []);
    if (!is_array($hold)) {
      $hold = [];
    }
    $changed = false;

    foreach ($queue as $mail_id => $users) {
      $mail_id = intval($mail_id);
      if (!is_array($users) || empty($users) || isset($hold[$mail_id])) {
        continue;
      }
      if (get_post_meta($mail_id, 'mailpn_ab_state', true) !== '' || !self::ab_configured($mail_id)) {
        continue;
      }
      $users = array_values(array_unique($users));
      $total = count($users);
      $percent = intval(get_post_meta($mail_id, 'mailpn_ab_sample_percent', true));
      $percent = $percent > 0 ? max(5, min(50, $percent)) : 20;
      $sample_size = (int) round($total * $percent / 100);

      if ($total < 4 || $sample_size < 2 || $sample_size >= $total) {
        // Too few recipients for a meaningful split: send normally
        // with subject A and say so in the meta box.
        update_post_meta($mail_id, 'mailpn_ab_state', 'skipped');
        continue;
      }

      // Deterministic shuffle (queue order is user-ID order, which is
      // not a random sample), then alternate A/B for an even split.
      usort($users, function ($a, $b) use ($mail_id) {
        return strcmp(wp_hash($mail_id . '|' . $a), wp_hash($mail_id . '|' . $b));
      });
      $sample = array_slice($users, 0, $sample_size);
      $held = array_slice($users, $sample_size);
      $assignments = [];
      foreach ($sample as $i => $user_id) {
        $assignments[$user_id] = ($i % 2 === 0) ? 'A' : 'B';
      }

      $queue[$mail_id] = $sample;
      $hold[$mail_id] = $held;
      $changed = true;

      $wait_hours = intval(get_post_meta($mail_id, 'mailpn_ab_wait_hours', true));
      $wait_hours = $wait_hours > 0 ? max(1, min(72, $wait_hours)) : 4;
      update_post_meta($mail_id, 'mailpn_ab_assignments', $assignments);
      update_post_meta($mail_id, 'mailpn_ab_started_at', time());
      update_post_meta($mail_id, 'mailpn_ab_winner', '');
      update_post_meta($mail_id, 'mailpn_ab_state', 'testing');
      if (!wp_next_scheduled('mailpn_ab_evaluate', [$mail_id])) {
        wp_schedule_single_event(time() + $wait_hours * HOUR_IN_SECONDS, 'mailpn_ab_evaluate', [$mail_id]);
      }
    }

    if ($changed) {
      update_option(self::HOLD_OPTION, $hold, false);
      update_option('mailpn_queue', $queue);
    }
  }

  /** Sample statistics from sending records of this test run. */
  public static function ab_stats($mail_id) {
    $assignments = get_post_meta($mail_id, 'mailpn_ab_assignments', true);
    $started = intval(get_post_meta($mail_id, 'mailpn_ab_started_at', true));
    $stats = [
      'A' => ['sent' => 0, 'opened' => 0, 'clicked' => 0],
      'B' => ['sent' => 0, 'opened' => 0, 'clicked' => 0],
    ];
    if (!is_array($assignments) || empty($assignments)) {
      return $stats;
    }
    $rec_ids = get_posts([
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'mailpn_rec',
      'post_status' => 'publish',
      'meta_key' => 'mailpn_rec_mail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
      'meta_value' => $mail_id,
      'orderby' => 'ID',
      'order' => 'DESC',
    ]);
    $seen = [];
    foreach ((array) $rec_ids as $rec_id) {
      $user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);
      if (!isset($assignments[$user_id]) || isset($seen[$user_id])) {
        continue;
      }
      if ($started > 0 && get_post_timestamp($rec_id) < $started - 120) {
        continue; // Record from an earlier send of this campaign.
      }
      $seen[$user_id] = true;
      $variant = $assignments[$user_id] === 'B' ? 'B' : 'A';
      $stats[$variant]['sent']++;
      if (get_post_meta($rec_id, 'mailpn_rec_opened', true)) {
        $stats[$variant]['opened']++;
      }
      $clicks = get_post_meta($rec_id, 'mailpn_rec_clicks', true);
      if (is_array($clicks) && !empty($clicks)) {
        $stats[$variant]['clicked']++;
      }
    }
    return $stats;
  }

  /**
   * Pick the winner and re-queue the held recipients with it.
   * Idempotent: state is claimed before queueing, held recipients who
   * already have a record from this run are skipped, and
   * mailpn_queue_add() itself de-duplicates and re-checks suppression.
   */
  public static function evaluate($mail_id, $force = false) {
    $mail_id = intval($mail_id);
    if (get_post_meta($mail_id, 'mailpn_ab_state', true) !== 'testing') {
      return false;
    }
    $started = intval(get_post_meta($mail_id, 'mailpn_ab_started_at', true));
    $wait_hours = intval(get_post_meta($mail_id, 'mailpn_ab_wait_hours', true));
    $wait_hours = $wait_hours > 0 ? max(1, min(72, $wait_hours)) : 4;
    if (!$force && $started > 0 && time() < $started + $wait_hours * HOUR_IN_SECONDS) {
      return false;
    }

    $assignments = get_post_meta($mail_id, 'mailpn_ab_assignments', true);
    $queue = get_option('mailpn_queue');
    $still_queued = (is_array($queue) && isset($queue[$mail_id]) && is_array($queue[$mail_id]))
      ? array_map('strval', $queue[$mail_id]) : [];
    if (!$force && is_array($assignments)) {
      foreach (array_keys($assignments) as $user_id) {
        if (in_array((string) $user_id, $still_queued, true)) {
          return false; // Sample not fully sent yet (rate limit/pause).
        }
      }
    }

    $metric = get_post_meta($mail_id, 'mailpn_ab_metric', true) === 'clicks' ? 'clicked' : 'opened';
    $stats = self::ab_stats($mail_id);
    $rate = function ($variant) use ($stats, $metric) {
      return $stats[$variant]['sent'] > 0 ? $stats[$variant][$metric] / $stats[$variant]['sent'] : 0.0;
    };
    $winner = 'A'; // Ties (including no data) keep subject A.
    if ($stats['B']['sent'] > 0 && ($stats['A']['sent'] === 0 || $rate('B') > $rate('A'))) {
      $winner = 'B';
    }

    // Claim the decision before queueing so a concurrent run no-ops.
    update_post_meta($mail_id, 'mailpn_ab_winner', $winner);
    update_post_meta($mail_id, 'mailpn_ab_stats', $stats);
    update_post_meta($mail_id, 'mailpn_ab_decided_at', time());
    update_post_meta($mail_id, 'mailpn_ab_state', 'decided');

    $hold = get_option(self::HOLD_OPTION, []);
    $held = (is_array($hold) && isset($hold[$mail_id]) && is_array($hold[$mail_id])) ? $hold[$mail_id] : [];
    $already_sent = self::recipients_sent_since($mail_id, $started);

    $queued = 0;
    if (!empty($held) && class_exists('MAILPN_Mailing')) {
      $mailing = new MAILPN_Mailing();
      foreach ($held as $user_id) {
        if (isset($already_sent[(string) $user_id])) {
          continue;
        }
        if ($mailing->mailpn_queue_add($mail_id, $user_id)) {
          $queued++;
        }
      }
    }
    if (is_array($hold) && isset($hold[$mail_id])) {
      unset($hold[$mail_id]);
      update_option(self::HOLD_OPTION, $hold, false);
    }
    update_post_meta($mail_id, 'mailpn_ab_state', 'done');
    if ($queued > 0) {
      update_post_meta($mail_id, 'mailpn_status', 'queue');
    }
    return true;
  }

  private static function recipients_sent_since($mail_id, $started) {
    $sent = [];
    if ($started <= 0) {
      return $sent;
    }
    $rec_ids = get_posts([
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'mailpn_rec',
      'post_status' => 'publish',
      'meta_key' => 'mailpn_rec_mail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
      'meta_value' => $mail_id,
    ]);
    foreach ((array) $rec_ids as $rec_id) {
      // Only a successful send counts as already sent (1.0.217): a record
      // with a non-empty mailpn_rec_error is a failed attempt, so a held
      // recipient whose sample send was rejected still gets the winner.
      // A missing error meta means success (the insert helper skips empty
      // meta values), which empty() already covers here.
      if (!empty(get_post_meta($rec_id, 'mailpn_rec_error', true))) {
        continue;
      }
      if (get_post_timestamp($rec_id) >= $started - 120) {
        $sent[(string) get_post_meta($rec_id, 'mailpn_rec_to', true)] = true;
      }
    }
    return $sent;
  }

  public static function reset_test($mail_id) {
    $hold = get_option(self::HOLD_OPTION, []);
    if (is_array($hold) && isset($hold[$mail_id])) {
      unset($hold[$mail_id]);
      update_option(self::HOLD_OPTION, $hold, false);
    }
    foreach (['mailpn_ab_state', 'mailpn_ab_assignments', 'mailpn_ab_started_at', 'mailpn_ab_winner', 'mailpn_ab_stats', 'mailpn_ab_decided_at'] as $meta) {
      delete_post_meta($mail_id, $meta);
    }
    wp_clear_scheduled_hook('mailpn_ab_evaluate', [$mail_id]);
  }

  /* ──────────────────────────────────
     Admin: settings section (since 1.0.166 the campaign features
     live in the MailPN settings page as one more section; the
     standalone "Campaign features" page no longer exists)
     ────────────────────────────────── */

  /**
   * URL of the Campaign features section of the MailPN settings
   * page. The section wrapper carries this id in the settings
   * page markup, so the fragment lands the admin on the section.
   */
  public static function settings_url() {
    return admin_url('admin.php?page=mailpn_options') . '#mailpn_section_features_start';
  }

  /**
   * Redirect shim for the retired standalone page: bookmarks and
   * old links to admin.php?page=mailpn_campaign_features land on
   * the Campaign features section of the settings page instead
   * of an error screen. Runs on wp_admin_page_not_found (since
   * WP 7.2 the menu resolution dies with a 404 for unknown
   * pages before admin_init can run) and on admin_init as a
   * fallback for older WordPress versions. The page check makes
   * it a no-op for any other unknown admin page.
   */
  public static function redirect_legacy_page() {
    global $pagenow;
    if ($pagenow !== 'admin.php'
      || !isset($_GET['page']) || !is_string($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      || sanitize_key(wp_unslash($_GET['page'])) !== 'mailpn_campaign_features') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      return;
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  /**
   * Store the campaign feature settings from a values map with
   * the field names of the retired standalone page form.
   *
   * Single write path since 1.0.166, shared by the legacy
   * admin-post handler (values from $_POST) and by the "Campaign
   * features" section of the MailPN settings page
   * (mailpn_form_save action, values from the options form), so
   * both write exactly the same options with the same
   * normalisation the standalone page applied: UTM source and
   * medium slugified with their fallbacks, scope and consent
   * mode allowlisted, the attribution window clamped to 1-365
   * days and the two switches stored as 'on'/'off' strings.
   *
   * @param array $values Field name => unslashed string value.
   */
  public static function store_settings_from_values(array $values) {
    update_option('mailpn_utm_enabled', !empty($values['mailpn_utm_enabled']) ? 'on' : 'off');
    update_option('mailpn_attr_enabled', !empty($values['mailpn_attr_enabled']) ? 'on' : 'off');
    $source = isset($values['mailpn_utm_source']) && is_string($values['mailpn_utm_source'])
      ? sanitize_text_field($values['mailpn_utm_source']) : 'mailpn';
    $medium = isset($values['mailpn_utm_medium']) && is_string($values['mailpn_utm_medium'])
      ? sanitize_text_field($values['mailpn_utm_medium']) : 'email';
    update_option('mailpn_utm_source', self::utm_value($source, 'mailpn'));
    update_option('mailpn_utm_medium', self::utm_value($medium, 'email'));
    $scope = isset($values['mailpn_utm_scope']) && is_string($values['mailpn_utm_scope']) ? sanitize_key($values['mailpn_utm_scope']) : 'site';
    update_option('mailpn_utm_scope', $scope === 'all' ? 'all' : 'site');
    $days = isset($values['mailpn_attr_days']) ? intval($values['mailpn_attr_days']) : 30;
    update_option('mailpn_attr_days', max(1, min(365, $days > 0 ? $days : 30)));
    $mode = isset($values['mailpn_attr_consent_mode']) && is_string($values['mailpn_attr_consent_mode']) ? sanitize_key($values['mailpn_attr_consent_mode']) : 'auto';
    update_option('mailpn_attr_consent_mode', in_array($mode, ['auto', 'always', 'never'], true) ? $mode : 'auto');
  }

  public static function save_settings() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_features_settings');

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

  /**
   * Store the "Campaign features" section of the MailPN settings
   * page (1.0.166).
   *
   * The settings page saves through the generic options form
   * (mailpn_form_save with form type "option"), whose own loop
   * only writes allowlisted mailpn_* option keys: the campaign
   * feature field names are not settings keys, so they never
   * become parallel options. This handler, fired by the same
   * action after that loop, feeds them to
   * store_settings_from_values() when the section marker is
   * present, so the section writes the same options with the
   * exact same rules as the retired standalone page.
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!current_user_can('manage_options')) {
      return;
    }
    if (!array_key_exists('mailpn_features_section_present', $key_value)) {
      return;
    }
    self::store_settings_from_values($key_value);
  }

  /**
   * Fields and listings of the "Campaign features" section of
   * the MailPN settings page (1.0.166), rendered through the
   * Forms class as a custom field type.
   *
   * Same fields, names and storage as the retired standalone
   * page: the UTM and attribution settings (written by
   * store_settings_from_values() on save), plus its two
   * read-only listings — revenue by campaign and the A/B
   * subject tests — which stay visible here so nothing the old
   * page showed is lost.
   */
  public static function render_settings_section_fields() {
    $woo_active = class_exists('WooCommerce');
    ?>
    <input type="hidden" name="mailpn_features_section_present" value="1" />
    <h3><?php esc_html_e('UTM parameters', 'mailpn'); ?></h3>
    <?php
    $mailpn_utm_fields = [
      [
        'id' => 'mailpn_utm_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Automatic UTM', 'mailpn'),
        'value' => 'on',
        'description' => __('Add utm_source, utm_medium and utm_campaign to campaign links when sending', 'mailpn') . '. ' . __('Links that already carry a utm_* parameter keep their own value for that parameter. Unsubscribe, view-in-browser and tracking links are never decorated; with click tracking on, the UTM parameters travel inside the signed destination URL.', 'mailpn'),
      ],
      [
        'id' => 'mailpn_utm_source',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('utm_source', 'mailpn'),
        'value' => 'mailpn',
      ],
      [
        'id' => 'mailpn_utm_medium',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('utm_medium', 'mailpn'),
        'value' => 'email',
      ],
      [
        'id' => 'mailpn_utm_scope',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'options' => [
          'site' => __('Links to this site only', 'mailpn'),
          'all' => __('All http(s) links', 'mailpn'),
        ],
        'value' => 'site',
        'label' => __('Apply to', 'mailpn'),
        'description' => __('utm_campaign is the campaign title slug, overridable per campaign in the campaign editor.', 'mailpn'),
      ],
    ];
    foreach ($mailpn_utm_fields as $mailpn_utm_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_utm_field, 'option', 0, 0, 'half');
    }
    ?>
    <h3><?php esc_html_e('WooCommerce revenue attribution', 'mailpn'); ?></h3>
    <?php if (!$woo_active) : ?>
      <p class="description"><?php esc_html_e('WooCommerce is not active: attribution stays inactive and no order data is recorded. The settings below apply as soon as WooCommerce is activated.', 'mailpn'); ?></p>
    <?php endif; ?>
    <?php
    $mailpn_attr_fields = [
      [
        'id' => 'mailpn_attr_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Attribution', 'mailpn'),
        'value' => 'on',
        'description' => __('Attribute WooCommerce orders to the campaign that brought the buyer', 'mailpn') . '. ' . __('A campaign click stores a signed first-party cookie (mailpn_attr, campaign id only, no personal data; last click wins). Checkout copies the campaign to the order. Disclose this cookie in your cookie policy.', 'mailpn'),
      ],
      [
        'id' => 'mailpn_attr_days',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'number',
        'min' => '1',
        'max' => '365',
        'label' => __('Attribution window (days)', 'mailpn'),
        'value' => self::attribution_days(),
      ],
      [
        'id' => 'mailpn_attr_consent_mode',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'options' => [
          'auto' => __('Auto: require PN Cookies Manager analytics/advertising consent when available', 'mailpn'),
          'always' => __('Always require PN Cookies Manager consent', 'mailpn'),
          'never' => __('Never require consent (first-party cookie)', 'mailpn'),
        ],
        'value' => 'auto',
        'label' => __('Consent', 'mailpn'),
        'description' => __('With PN Cookies Manager active and consent not yet given, the cookie is set as soon as the visitor accepts analytics or advertising on the landing page. Developers can override with the mailpn_attribution_consent filter.', 'mailpn'),
      ],
    ];
    foreach ($mailpn_attr_fields as $mailpn_attr_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_attr_field, 'option', 0, 0, 'half');
    }
    self::render_revenue_listing($woo_active);
    self::render_ab_tests_listing();
  }

  private static function render_revenue_listing($woo_active) {
    ?>
  <h3><?php esc_html_e('Revenue by campaign', 'mailpn'); ?></h3>
  <?php if (!$woo_active) : ?>
    <p><?php esc_html_e('Activate WooCommerce to see orders and revenue attributed to campaigns.', 'mailpn'); ?></p>
  <?php else : ?>
    <?php $report = self::revenue_report(); ?>
    <?php if (empty($report)) : ?>
      <p><?php esc_html_e('No attributed orders yet. Orders placed within the attribution window after a campaign click will appear here.', 'mailpn'); ?> <a href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_mail')); ?>"><?php esc_html_e('View campaigns', 'mailpn'); ?></a></p>
    <?php else : ?>
      <table class="widefat striped">
        <thead><tr>
          <th><?php esc_html_e('Campaign', 'mailpn'); ?></th>
          <th><?php esc_html_e('Orders', 'mailpn'); ?></th>
          <th><?php esc_html_e('Revenue', 'mailpn'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($report as $row) : ?>
          <tr>
            <td><?php echo esc_html($row['title'] . ' (#' . $row['campaign_id'] . ')'); ?></td>
            <td><?php echo esc_html(number_format_i18n($row['orders'])); ?></td>
            <td><?php echo esc_html(function_exists('wc_price') ? wp_strip_all_tags(wc_price($row['revenue'], ['currency' => $row['currency']])) : number_format_i18n($row['revenue'], 2) . ' ' . $row['currency']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="description"><?php esc_html_e('Processing and completed orders, most recent 1000 attributed orders. Revenue is the order total at purchase time.', 'mailpn'); ?></p>
    <?php endif; ?>
  <?php endif; ?>
    <?php
  }

  private static function render_ab_tests_listing() {
  $tests = get_posts([
    'numberposts' => 50,
    'post_type' => 'mailpn_mail',
    'post_status' => 'any',
    'meta_key' => 'mailpn_ab_state', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
    'meta_compare' => 'EXISTS',
    'orderby' => 'modified',
    'order' => 'DESC',
  ]);
    ?>
    <h3><?php esc_html_e('A/B subject tests', 'mailpn'); ?></h3>
    <?php if (empty($tests)) : ?>
    <p><?php esc_html_e('No A/B tests yet. Enable one in a one-time campaign editor: subject B, sample percentage, winning metric and wait window. The sample is sent first and the rest automatically receives the winning subject.', 'mailpn'); ?></p>
  <?php else : ?>
    <table class="widefat striped">
      <thead><tr>
        <th><?php esc_html_e('Campaign', 'mailpn'); ?></th>
        <th><?php esc_html_e('State', 'mailpn'); ?></th>
        <th><?php esc_html_e('Subject A', 'mailpn'); ?></th>
        <th><?php esc_html_e('Subject B', 'mailpn'); ?></th>
        <th><?php esc_html_e('Winner', 'mailpn'); ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ($tests as $test) : ?>
        <tr>
          <td><a href="<?php echo esc_url((string) get_edit_post_link($test->ID)); ?>"><?php echo esc_html(get_the_title($test->ID)); ?></a></td>
          <td><?php echo esc_html(get_post_meta($test->ID, 'mailpn_ab_state', true)); ?></td>
          <td><?php echo esc_html(get_the_title($test->ID)); ?></td>
          <td><?php echo esc_html(get_post_meta($test->ID, 'mailpn_ab_subject_b', true)); ?></td>
          <td><?php echo esc_html(get_post_meta($test->ID, 'mailpn_ab_winner', true)); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
    <?php
  }

  /* ──────────────────────────────────
     Admin: per-campaign meta box
     ────────────────────────────────── */

  public static function add_meta_box() {
    add_meta_box(
      'mailpn_features_meta_box',
      esc_html__('Campaign features: UTM & A/B subject test', 'mailpn'),
      [__CLASS__, 'render_meta_box'],
      'mailpn_mail',
      'normal',
      'default',
      ['__block_editor_compatible_meta_box' => true]
    );
  }

  public static function render_meta_box($post) {
    $mail_id = $post->ID;
    $state = (string) get_post_meta($mail_id, 'mailpn_ab_state', true);
    wp_nonce_field('mailpn_features_meta_box', 'mailpn_features_nonce');

    // Rendered with the MailPN Forms class, like every other field
    // of the plugin (1.0.165); until 1.0.164 this box printed its
    // own HTML. Field names, ids, metas and the save handler
    // (save_meta_box(), which reads the same $_POST names) are
    // unchanged. The defaults the hand-written inputs applied (20%
    // sample, opens metric, 4 hours wait) live in the Forms 'value'
    // fallbacks, which the builder only uses while the stored meta
    // is empty.
    $mailpn_utm_fields = [
      [
        'id' => 'mailpn_utm_campaign',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'parent' => 'this',
        'label' => __('utm_campaign (optional)', 'mailpn'),
        'placeholder' => self::campaign_slug($mail_id),
        'description' => __('Leave empty to use the campaign title slug. Global UTM and attribution settings live in the Campaign features section of MailPN Settings.', 'mailpn'),
      ],
    ];
    foreach ($mailpn_utm_fields as $mailpn_utm_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_utm_field, 'post', $mail_id);
    }
    ?>
    <p>
      <a href="<?php echo esc_url(self::settings_url()); ?>"><?php esc_html_e('Global UTM and attribution settings', 'mailpn'); ?></a>
    </p>
    <?php
    $mailpn_ab_fields = [
      [
        'id' => 'mailpn_ab_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('A/B test the subject line', 'mailpn'),
        'description' => __('One-time campaigns only. Subject A is the campaign subject (or its title when no subject is set). A sample of recipients receives A or B first; after the wait window the rest automatically receives the winner. Suppression, unsubscribe and sending limits apply as in a normal send.', 'mailpn'),
      ],
      [
        'id' => 'mailpn_ab_subject_b',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'parent' => 'this',
        'label' => __('Subject B', 'mailpn'),
        'placeholder' => __('Subject B', 'mailpn'),
        'description' => __('Alternative subject for the A/B test. A sample of the recipients (the test sample percentage below) is split evenly between subject A — the campaign subject in Campaign details, or the campaign title when you leave it empty — and this subject B. After the wait, the subject with the better rate for the winning metric (opens or clicks) is automatically sent to the remaining recipients.', 'mailpn'),
      ],
      [
        'id' => 'mailpn_ab_sample_percent',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'number',
        'min' => '5',
        'max' => '50',
        'value' => '20',
        'parent' => 'this',
        'label' => __('Test sample (%)', 'mailpn'),
        'placeholder' => __('Test sample (%)', 'mailpn'),
      ],
      [
        'id' => 'mailpn_ab_metric',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'options' => ['opens' => __('Open rate', 'mailpn'), 'clicks' => __('Click rate', 'mailpn')],
        'value' => 'opens',
        'parent' => 'this',
        'label' => __('Winning metric', 'mailpn'),
        'placeholder' => __('Winning metric', 'mailpn'),
      ],
      [
        'id' => 'mailpn_ab_wait_hours',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'number',
        'min' => '1',
        'max' => '72',
        'value' => '4',
        'parent' => 'this',
        'label' => __('Wait (hours)', 'mailpn'),
        'placeholder' => __('Wait (hours)', 'mailpn'),
      ],
    ];
    foreach ($mailpn_ab_fields as $mailpn_ab_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_ab_field, 'post', $mail_id);
    }
    ?>
    <?php if ($state !== '') : ?>
      <?php $stats = self::ab_stats($mail_id); ?>
      <p>
        <strong><?php esc_html_e('Test state:', 'mailpn'); ?></strong> <?php echo esc_html($state); ?>
        <?php if ($state === 'skipped') : ?>
          — <?php esc_html_e('too few recipients for a split, sent with subject A.', 'mailpn'); ?>
        <?php endif; ?>
        <?php if (get_post_meta($mail_id, 'mailpn_ab_winner', true)) : ?>
          — <?php echo esc_html(sprintf(
            /* translators: %s: winning variant letter */
            __('winner: %s', 'mailpn'),
            get_post_meta($mail_id, 'mailpn_ab_winner', true)
          )); ?>
        <?php endif; ?>
        <br />
        <?php echo esc_html(sprintf(
          /* translators: 1: A sent, 2: A opens, 3: A clicks, 4: B sent, 5: B opens, 6: B clicks */
          __('A: %1$d sent, %2$d opens, %3$d clicks. B: %4$d sent, %5$d opens, %6$d clicks.', 'mailpn'),
          $stats['A']['sent'], $stats['A']['opened'], $stats['A']['clicked'],
          $stats['B']['sent'], $stats['B']['opened'], $stats['B']['clicked']
        )); ?>
      </p>
      <?php if ($state === 'testing' && current_user_can('manage_options')) : ?>
        <p><a class="mailpn-btn mailpn-btn-mini" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mailpn_ab_action&do=decide&mail_id=' . $mail_id), 'mailpn_ab_action_' . $mail_id)); ?>"><?php esc_html_e('Decide winner now and send the rest', 'mailpn'); ?></a></p>
      <?php elseif (in_array($state, ['done', 'skipped'], true) && current_user_can('manage_options')) : ?>
        <p><a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mailpn_ab_action&do=reset&mail_id=' . $mail_id), 'mailpn_ab_action_' . $mail_id)); ?>"><?php esc_html_e('Reset test (allow a new A/B test on next send)', 'mailpn'); ?></a></p>
      <?php endif; ?>
    <?php endif; ?>
    <?php
  }

  public static function save_meta_box($post_id, $post) {
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !is_object($post) || $post->post_type !== 'mailpn_mail') {
      return;
    }
    if (!isset($_POST['mailpn_features_nonce']) || !is_string($_POST['mailpn_features_nonce'])
      || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mailpn_features_nonce'])), 'mailpn_features_meta_box')) {
      return;
    }
    if (!current_user_can('edit_post', $post_id)) {
      return;
    }
    $utm_campaign = isset($_POST['mailpn_utm_campaign']) && is_string($_POST['mailpn_utm_campaign'])
      ? sanitize_text_field(wp_unslash($_POST['mailpn_utm_campaign'])) : '';
    update_post_meta($post_id, 'mailpn_utm_campaign', $utm_campaign === '' ? '' : self::utm_value($utm_campaign, ''));

    $old_subject_b = trim((string) get_post_meta($post_id, 'mailpn_ab_subject_b', true));
    $subject_b = isset($_POST['mailpn_ab_subject_b']) && is_string($_POST['mailpn_ab_subject_b'])
      ? sanitize_text_field(wp_unslash($_POST['mailpn_ab_subject_b'])) : '';
    update_post_meta($post_id, 'mailpn_ab_enabled', isset($_POST['mailpn_ab_enabled']) ? 'on' : '');
    update_post_meta($post_id, 'mailpn_ab_subject_b', $subject_b);
    $percent = isset($_POST['mailpn_ab_sample_percent']) ? intval(wp_unslash($_POST['mailpn_ab_sample_percent'])) : 20;
    update_post_meta($post_id, 'mailpn_ab_sample_percent', max(5, min(50, $percent > 0 ? $percent : 20)));
    $metric = isset($_POST['mailpn_ab_metric']) && is_string($_POST['mailpn_ab_metric']) ? sanitize_key(wp_unslash($_POST['mailpn_ab_metric'])) : 'opens';
    update_post_meta($post_id, 'mailpn_ab_metric', $metric === 'clicks' ? 'clicks' : 'opens');
    $wait = isset($_POST['mailpn_ab_wait_hours']) ? intval(wp_unslash($_POST['mailpn_ab_wait_hours'])) : 4;
    update_post_meta($post_id, 'mailpn_ab_wait_hours', max(1, min(72, $wait > 0 ? $wait : 4)));

    // A new subject B after a finished test starts a fresh test on the
    // next send. Never reset a running test from the editor.
    $state = get_post_meta($post_id, 'mailpn_ab_state', true);
    if ($subject_b !== $old_subject_b && in_array($state, ['done', 'skipped'], true)) {
      self::reset_test($post_id);
    }
  }

  public static function handle_ab_action() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    $mail_id = isset($_GET['mail_id']) ? intval(wp_unslash($_GET['mail_id'])) : 0;
    check_admin_referer('mailpn_ab_action_' . $mail_id);
    $do = isset($_GET['do']) && is_string($_GET['do']) ? sanitize_key(wp_unslash($_GET['do'])) : '';
    if ($mail_id > 0 && get_post_type($mail_id) === 'mailpn_mail') {
      if ($do === 'decide') {
        self::evaluate($mail_id, true);
      } elseif ($do === 'reset'
        && in_array(get_post_meta($mail_id, 'mailpn_ab_state', true), ['done', 'skipped'], true)) {
        self::reset_test($mail_id);
      }
    }
    $redirect = $mail_id > 0 ? get_edit_post_link($mail_id, 'raw') : '';
    wp_safe_redirect($redirect ? $redirect : self::settings_url());
    exit;
  }
}
} // class_exists MAILPN_Features
