<?php
/**
 * AI layer: WordPress Abilities, REST discovery/OpenAPI, signed outgoing
 * webhooks and a virtual /llms.txt endpoint.
 *
 * Additive by design (PN Suite AI layer): this file only registers its own
 * hooks and never modifies existing handlers. The shared suite contracts are:
 *
 * - Filter `pn_ai_abilities`: associative array of ability definitions keyed
 *   by ability id (`pn/<verb-noun>`). Each definition carries label,
 *   description, category, plugin, input_schema, output_schema,
 *   execute_callback, permission_callback, rest_method, rest_route
 *   (e.g. `/pn/v1/campaign-stats`) and readonly/public flags. The first
 *   plugin to register a given id wins; later duplicates are ignored.
 * - `GET /wp-json/pn/v1/abilities` and `GET /wp-json/pn/v1/openapi.json` are
 *   registered idempotently: whichever PN plugin runs first registers them,
 *   and their callbacks build the response from `pn_ai_abilities` at request
 *   time, so every active PN plugin is listed exactly once.
 * - Filter `pn_ai_llms_txt_sections`: array of Markdown sections appended to
 *   the virtual /llms.txt document, so the suite shares one endpoint.
 * - Outgoing webhooks: HMAC SHA-256 over the raw JSON body in the
 *   `X-PN-Signature: sha256=<hex>` header, payload
 *   `{version:1, event, site, timestamp, data}`.
 *
 * Authentication for REST/abilities is WordPress Application Passwords; no
 * custom auth is introduced. No personal data is exposed to anonymous
 * callers: the only public surfaces are the discovery index (schemas only),
 * the OpenAPI document and /llms.txt.
 *
 * Webhook events: `subscriber.unsubscribed` is detected through the
 * `_mailpn_unsubscribed` record meta and the `userspn_notifications` user
 * meta written by the existing unsubscribe handler, without modifying it.
 * The email-only unsubscribe path for addresses without a WordPress user
 * writes only to the suppression table, which fires no hook, so that path
 * cannot emit yet; future code can fire
 * `do_action('mailpn_ai_subscriber_unsubscribed', $data)`.
 * There is currently no bounce ingestion in MailPN (the suppression list
 * knows hard/soft bounce reasons, but nothing records bounces), so
 * `email.bounced` has a ready emitter listening on
 * `do_action('mailpn_ai_email_bounced', $data)` for the future bounce
 * handler. Send failures recorded in `mailpn_rec_error` are deliberately
 * not relabelled as bounces.
 *
 * Settings live in `mailpn_ai_*` options owned by this class. They are not
 * part of `MAILPN_Settings::mailpn_get_options()`, so the existing settings
 * export/import never includes them (in particular not the webhook secret).
 * The secret is encrypted at rest with the existing `enc:v1:` pattern from
 * MAILPN_Secrets and masked in the admin UI.
 *
 * @link       padresenlanube.com/
 * @since      1.0.124
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
if (!defined('ABSPATH')) {
  exit;
}
class MAILPN_AI {

  const OPTION_ENABLED = 'mailpn_ai_enabled';
  const OPTION_LLMS_ENABLED = 'mailpn_ai_llms_enabled';
  const OPTION_WEBHOOK_URL = 'mailpn_ai_webhook_url';
  const OPTION_WEBHOOK_SECRET = 'mailpn_ai_webhook_secret';

  private static $abilities_registered = false;
  private static $category_registered = false;
  private static $webhooks_sent = [];

  public static function register() {
    // Encrypt the webhook secret at rest with the existing enc:v1: pattern.
    add_filter('pre_update_option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_encrypt_secret']);
    add_filter('pre_add_option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_encrypt_secret']);
    add_filter('option_' . self::OPTION_WEBHOOK_SECRET, [__CLASS__, 'filter_decrypt_secret']);

    // Shared PN Suite contracts.
    add_filter('pn_ai_abilities', [__CLASS__, 'add_abilities']);
    add_filter('pn_ai_llms_txt_sections', [__CLASS__, 'add_llms_section']);

    // WordPress Abilities API (6.9+). Registration must happen only on
    // the dedicated hooks: registering on 'init' runs before
    // wp_abilities_api_init and triggers "registered too early" notices
    // (which also dirty REST JSON responses). On WordPress versions
    // without the Abilities API these hooks never fire and the pn/v1
    // REST discovery/OpenAPI/llms.txt paths below keep working.
    add_action('wp_abilities_api_categories_init', [__CLASS__, 'register_ability_category']);
    add_action('wp_abilities_api_init', [__CLASS__, 'register_abilities']);

    // REST routes + idempotent discovery/OpenAPI.
    add_action('rest_api_init', [__CLASS__, 'register_rest_routes']);

    // Virtual /llms.txt (rewrite rule + template_redirect fallback).
    add_action('init', [__CLASS__, 'register_llms_rewrite']);
    add_filter('query_vars', [__CLASS__, 'add_llms_query_var']);
    add_action('template_redirect', [__CLASS__, 'serve_llms_txt'], 5);

    // Admin settings: since 1.0.224 the AI integrations live in the
    // MailPN settings page as the "AI Integrations" subsection of the
    // new "Integrations" section; the standalone submenu page is
    // retired and its URL redirects to that section.
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);
    add_action('wp_admin_page_not_found', [__CLASS__, 'redirect_legacy_page']);
    add_action('admin_init', [__CLASS__, 'redirect_legacy_page']);
    add_action('admin_post_mailpn_ai_save_settings', [__CLASS__, 'save_settings']);

    // Outgoing webhooks. Unsubscribe is observed through the meta the
    // existing handler already writes; nothing existing is modified.
    add_action('added_post_meta', [__CLASS__, 'on_record_meta'], 10, 4);
    add_action('updated_post_meta', [__CLASS__, 'on_record_meta'], 10, 4);
    add_action('updated_user_meta', [__CLASS__, 'on_user_meta'], 10, 4);
    add_action('mailpn_ai_subscriber_unsubscribed', [__CLASS__, 'on_unsubscribed_action']);
    add_action('mailpn_ai_email_bounced', [__CLASS__, 'on_bounced_action']);
  }

  public static function enabled() {
    return get_option(self::OPTION_ENABLED, 'on') === 'on';
  }

  public static function llms_enabled() {
    return self::enabled() && get_option(self::OPTION_LLMS_ENABLED, 'on') === 'on';
  }

  /* ──────────────────────────────────
     Ability definitions
     ────────────────────────────────── */

  public static function definitions() {
    $totals_schema = [
      'type' => 'object',
      'properties' => [
        'sent' => ['type' => 'integer', 'description' => 'Sending records created (attempted sends, including failures).'],
        'opened' => ['type' => 'integer', 'description' => 'Records marked as opened by the tracking pixel.'],
        'clicked_records' => ['type' => 'integer', 'description' => 'Records with at least one tracked link click.'],
        'bounced' => ['type' => 'integer', 'description' => 'Records with a send error (mailpn_rec_error), as shown as bounced in Statistics.'],
        'unsubscribed' => ['type' => 'integer', 'description' => 'Records marked as unsubscribed.'],
        'open_rate' => ['type' => 'number', 'description' => 'Opened / sent, percent, one decimal.'],
        'click_rate' => ['type' => 'number', 'description' => 'Clicked records / sent, percent, one decimal.'],
        'bounce_rate' => ['type' => 'number', 'description' => 'Bounced / sent, percent, one decimal.'],
        'unsubscribe_rate' => ['type' => 'number', 'description' => 'Unsubscribed / sent, percent, one decimal.'],
      ],
    ];

    return [
      'pn/campaign-stats' => [
        'id' => 'pn/campaign-stats',
        'label' => __('MailPN campaign statistics', 'mailpn'),
        'description' => 'Read aggregate MailPN sending statistics (sent, opened, clicked records, bounced/send errors, unsubscribed and rates). Use it to report campaign performance or to check overall sending health for a period. Pass campaign_id (a mailpn_mail post ID) for a single campaign, or omit it for period totals plus a per-campaign breakdown. Read-only; returns counts only, never recipient addresses. Requires an authenticated user who can manage options or edit MailPN mails.',
        'category' => 'pn-suite',
        'plugin' => 'mailpn',
        'readonly' => true,
        'public' => false,
        'rest_method' => 'GET',
        'rest_route' => '/pn/v1/campaign-stats',
        'input_schema' => [
          'type' => 'object',
          'properties' => [
            'campaign_id' => [
              'type' => 'integer',
              'minimum' => 1,
              'description' => 'Optional mailpn_mail post ID. When given, statistics are limited to that campaign.',
            ],
            'period' => [
              'type' => 'string',
              'enum' => ['day', 'week', 'month', 'year', 'all'],
              'default' => 'week',
              'description' => 'Look-back window over sending records: day = 24 hours, week = 7 days, month = 30 days, year = 365 days, all = all time.',
            ],
            'limit' => [
              'type' => 'integer',
              'minimum' => 1,
              'maximum' => 50,
              'default' => 10,
              'description' => 'Maximum campaigns in the breakdown when campaign_id is omitted.',
            ],
          ],
          'additionalProperties' => false,
        ],
        'output_schema' => [
          'type' => 'object',
          'properties' => [
            'scope' => ['type' => 'string', 'enum' => ['campaign', 'period']],
            'period' => ['type' => 'string', 'enum' => ['day', 'week', 'month', 'year', 'all']],
            'campaign_id' => ['type' => 'integer', 'description' => 'The requested campaign ID, or 0 for period scope.'],
            'campaign_title' => ['type' => 'string', 'description' => 'Campaign title, or empty string for period scope.'],
            'totals' => $totals_schema,
            'campaigns' => [
              'type' => 'array',
              'description' => 'Per-campaign breakdown ordered by sent descending (single entry in campaign scope).',
              'items' => [
                'type' => 'object',
                'properties' => array_merge(
                  [
                    'campaign_id' => ['type' => 'integer'],
                    'title' => ['type' => 'string'],
                  ],
                  $totals_schema['properties']
                ),
              ],
            ],
          ],
        ],
        'execute_callback' => [__CLASS__, 'execute_campaign_stats'],
        'permission_callback' => [__CLASS__, 'permission_campaign_stats'],
      ],
      'pn/subscriber-add' => [
        'id' => 'pn/subscriber-add',
        'label' => __('Add MailPN subscriber', 'mailpn'),
        'description' => 'Subscribe an email address to MailPN newsletters. Use it only when the person has explicitly consented: consent must be the boolean true and source must say where that consent was captured (for example "checkout-form" or "webinar-signup"); requests without either are rejected. Side effects: creates a WordPress user (newsletter subscriber role when available, otherwise subscriber) or reactivates notifications on the existing user, records consent time and source, and may trigger the configured welcome email. Addresses on the suppression list (unsubscribed, hard bounce, complaint) are refused with a 409 and are never reactivated by this ability. Idempotent: subscribing an already subscribed address returns already_subscribed. Requires an administrator (manage_options).',
        'category' => 'pn-suite',
        'plugin' => 'mailpn',
        'readonly' => false,
        'public' => false,
        'rest_method' => 'POST',
        'rest_route' => '/pn/v1/subscriber-add',
        'input_schema' => [
          'type' => 'object',
          'properties' => [
            'email' => [
              'type' => 'string',
              'format' => 'email',
              'description' => 'Email address to subscribe.',
            ],
            'consent' => [
              'type' => 'boolean',
              'enum' => [true],
              'description' => 'Must be boolean true: the person explicitly consented to receive newsletters.',
            ],
            'source' => [
              'type' => 'string',
              'minLength' => 1,
              'maxLength' => 100,
              'description' => 'Where consent was captured, e.g. "checkout-form". Stored with the consent record.',
            ],
            'first_name' => ['type' => 'string', 'maxLength' => 100],
            'last_name' => ['type' => 'string', 'maxLength' => 100],
          ],
          'required' => ['email', 'consent', 'source'],
          'additionalProperties' => false,
        ],
        'output_schema' => [
          'type' => 'object',
          'properties' => [
            'status' => ['type' => 'string', 'enum' => ['created', 'updated', 'already_subscribed']],
            'user_id' => ['type' => 'integer'],
            'email' => ['type' => 'string', 'format' => 'email'],
            'notifications_enabled' => ['type' => 'boolean'],
          ],
        ],
        'execute_callback' => [__CLASS__, 'execute_subscriber_add'],
        'permission_callback' => [__CLASS__, 'permission_admin'],
      ],
      'pn/suppression-check' => [
        'id' => 'pn/suppression-check',
        'label' => __('Check MailPN suppression list', 'mailpn'),
        'description' => 'Check whether an email address is on the MailPN suppression list (unsubscribe, hard bounce, complaint, manual entry, or soft bounces at the limit) and must not receive campaign email. Use it before importing or re-adding contacts, or to explain why an address receives nothing. Read-only; returns the suppression reason and source when present. Administrator only (manage_options), because it reveals subscription state for an address.',
        'category' => 'pn-suite',
        'plugin' => 'mailpn',
        'readonly' => true,
        'public' => false,
        'rest_method' => 'POST',
        'rest_route' => '/pn/v1/suppression-check',
        'input_schema' => [
          'type' => 'object',
          'properties' => [
            'email' => [
              'type' => 'string',
              'format' => 'email',
              'description' => 'Email address to check. Sent in the request body, never in the URL.',
            ],
          ],
          'required' => ['email'],
          'additionalProperties' => false,
        ],
        'output_schema' => [
          'type' => 'object',
          'properties' => [
            'email' => ['type' => 'string', 'format' => 'email'],
            'suppressed' => ['type' => 'boolean'],
            'reason' => ['type' => 'string', 'description' => 'hard_bounce, complaint, unsubscribe, manual, soft_bounce, or empty string when not listed.'],
            'source' => ['type' => 'string', 'description' => 'Origin recorded with the entry, or empty string.'],
            'soft_bounce_count' => ['type' => 'integer'],
            'suppressed_at' => ['type' => 'string', 'description' => 'Entry creation time (site timezone, Y-m-d H:i:s), or empty string.'],
            'checked_at' => ['type' => 'string', 'description' => 'Check time in UTC, ISO 8601.'],
          ],
        ],
        'execute_callback' => [__CLASS__, 'execute_suppression_check'],
        'permission_callback' => [__CLASS__, 'permission_admin'],
      ],
    ];
  }

  public static function add_abilities($abilities) {
    if (!is_array($abilities)) {
      $abilities = [];
    }
    if (!self::enabled()) {
      return $abilities;
    }
    foreach (self::definitions() as $id => $definition) {
      if (!isset($abilities[$id])) {
        $abilities[$id] = $definition;
      }
    }
    return $abilities;
  }

  /**
   * Register the shared pn-suite ability category. Runs only on
   * wp_abilities_api_categories_init; another PN plugin may have
   * registered it first, which is detected without notices.
   */
  public static function register_ability_category() {
    if (self::$category_registered || !self::enabled() || !function_exists('wp_register_ability_category')) {
      return;
    }
    if ((function_exists('wp_has_ability_category') && wp_has_ability_category('pn-suite'))) {
      self::$category_registered = true;
      return;
    }
    $result = wp_register_ability_category('pn-suite', [
      'label' => __('PN Suite', 'mailpn'),
      'description' => __('Abilities provided by the PN Suite plugins (MailPN, PN Customers Manager, UsersPN, PN Tasks Manager, PN Cookies Manager, PN Learning Manager).', 'mailpn'),
    ]);
    if (!is_wp_error($result)) {
      self::$category_registered = true;
    }
  }

  public static function register_abilities() {
    if (self::$abilities_registered || !self::enabled()) {
      return;
    }
    if (!function_exists('wp_register_ability')) {
      return;
    }

    $all_registered = true;
    foreach (self::definitions() as $id => $definition) {
      if ((function_exists('wp_has_ability') && wp_has_ability($id))) {
        continue;
      }
      $result = wp_register_ability($id, [
        'label' => $definition['label'],
        'description' => $definition['description'],
        'category' => $definition['category'],
        'input_schema' => $definition['input_schema'],
        'output_schema' => $definition['output_schema'],
        'execute_callback' => $definition['execute_callback'],
        'permission_callback' => $definition['permission_callback'],
        'meta' => [
          'show_in_rest' => true,
          'mcp' => ['public' => true, 'type' => 'tool'],
          'annotations' => [
            'readonly' => !empty($definition['readonly']),
            'destructive' => false,
            'idempotent' => true,
          ],
        ],
      ]);
      if (is_wp_error($result)) {
        $all_registered = false;
      }
    }
    // Only mark as registered when every ability actually registered,
    // so a WP_Error never blocks a later legitimate registration.
    self::$abilities_registered = $all_registered;
  }

  /* ──────────────────────────────────
     Permissions
     ────────────────────────────────── */

  public static function permission_campaign_stats($input = null) {
    return self::enabled() && (current_user_can('manage_options') || current_user_can('edit_mailpn_mail'));
  }

  public static function permission_admin($input = null) {
    return self::enabled() && current_user_can('manage_options');
  }

  /* ──────────────────────────────────
     Ability executors (shared by REST)
     ────────────────────────────────── */

  public static function execute_campaign_stats($input) {
    $input = is_array($input) ? $input : [];
    $period = isset($input['period']) && is_string($input['period']) ? sanitize_key($input['period']) : 'week';
    if (!in_array($period, ['day', 'week', 'month', 'year', 'all'], true)) {
      $period = 'week';
    }
    $campaign_id = isset($input['campaign_id']) ? absint($input['campaign_id']) : 0;
    $limit = isset($input['limit']) ? absint($input['limit']) : 10;
    $limit = max(1, min(50, $limit));

    // Short-lived transient cache (default 2 minutes): the totals
    // queries scan mailpn_rec posts/postmeta with several EXISTS
    // subqueries, and agents tend to poll this ability. Opens,
    // clicks and new sendings can land at any time (tracking pixel,
    // queue), so there is no reliable invalidation point; the short
    // TTL bounds staleness instead. Filter
    // mailpn_campaign_stats_cache_ttl (seconds, 0 disables).
    $cache_ttl = (int) apply_filters('mailpn_campaign_stats_cache_ttl', 2 * MINUTE_IN_SECONDS);
    $cache_key = 'mailpn_ai_campaign_stats_' . md5($period . '|' . $campaign_id . '|' . $limit);
    if ($cache_ttl > 0) {
      $cached = get_transient($cache_key);
      if (is_array($cached)) {
        return $cached;
      }
    }

    $campaign_title = '';
    if ($campaign_id) {
      $campaign = get_post($campaign_id);
      if (!$campaign || $campaign->post_type !== 'mailpn_mail') {
        return new WP_Error(
          'mailpn_ai_campaign_not_found',
          __('No MailPN campaign (mailpn_mail) exists with that ID.', 'mailpn'),
          ['status' => 404]
        );
      }
      $campaign_title = get_the_title($campaign);
    }

    global $wpdb;
    // Same threshold convention as MAILPN_Dashboard statistics. An empty
    // $since (period "all") and a 0 campaign id disable their filters in
    // the queries below, so each query is a single prepared statement:
    // %s/%d for every value. Table names are interpolated only from
    // $wpdb properties (never user input) instead of identifier
    // placeholders, which require WordPress 6.2; MailPN supports 5.3.
    // Opens are written as mailpn_rec_opened by the tracking pixel;
    // _mailpn_opened is counted too for records written by other paths.
    $thresholds = [
      'day' => '-24 hours',
      'week' => '-7 days',
      'month' => '-30 days',
      'year' => '-365 days',
    ];
    $since = $period === 'all' ? '' : gmdate('Y-m-d H:i:s', strtotime($thresholds[$period]));
    $totals = self::stats_row($wpdb->get_row($wpdb->prepare(
      "SELECT COUNT(*) AS sent,
        SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND ((pm.meta_key = %s AND pm.meta_value = %s) OR (pm.meta_key = %s AND pm.meta_value = %s))) THEN 1 ELSE 0 END) AS opened,
        SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value NOT IN (%s, %s)) THEN 1 ELSE 0 END) AS clicked_records,
        SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value <> %s) THEN 1 ELSE 0 END) AS bounced,
        SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value = %s) THEN 1 ELSE 0 END) AS unsubscribed
       FROM {$wpdb->posts} p
       WHERE p.post_type = %s AND p.post_status IN (%s, %s)
         AND (%s = '' OR p.post_date >= %s)
         AND (%d = 0 OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_c WHERE pm_c.post_id = p.ID AND pm_c.meta_key = %s AND pm_c.meta_value = %s))",
      'mailpn_rec_opened', '1', '_mailpn_opened', '1',
      'mailpn_rec_clicks', '', 'a:0:{}',
      'mailpn_rec_error', '',
      '_mailpn_unsubscribed', '1',
      'mailpn_rec', 'publish', 'private',
      $since, $since,
      $campaign_id, 'mailpn_rec_mail_id', (string) $campaign_id
    ), ARRAY_A));

    $campaigns = [];
    if ($campaign_id) {
      $campaigns[] = array_merge(
        ['campaign_id' => $campaign_id, 'title' => $campaign_title],
        $totals
      );
    } else {
      $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT pm_mail.meta_value AS campaign_id, COUNT(*) AS sent,
          SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND ((pm.meta_key = %s AND pm.meta_value = %s) OR (pm.meta_key = %s AND pm.meta_value = %s))) THEN 1 ELSE 0 END) AS opened,
          SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value NOT IN (%s, %s)) THEN 1 ELSE 0 END) AS clicked_records,
          SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value <> %s) THEN 1 ELSE 0 END) AS bounced,
          SUM(CASE WHEN EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = %s AND pm.meta_value = %s) THEN 1 ELSE 0 END) AS unsubscribed
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm_mail
           ON pm_mail.post_id = p.ID AND pm_mail.meta_key = %s
         WHERE p.post_type = %s AND p.post_status IN (%s, %s)
           AND (%s = '' OR p.post_date >= %s)
           AND (%d = 0 OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_c WHERE pm_c.post_id = p.ID AND pm_c.meta_key = %s AND pm_c.meta_value = %s))
           AND pm_mail.meta_value <> %s AND pm_mail.meta_value <> %s
         GROUP BY pm_mail.meta_value
         ORDER BY sent DESC
         LIMIT %d",
        'mailpn_rec_opened', '1', '_mailpn_opened', '1',
        'mailpn_rec_clicks', '', 'a:0:{}',
        'mailpn_rec_error', '',
        '_mailpn_unsubscribed', '1',
        'mailpn_rec_mail_id',
        'mailpn_rec', 'publish', 'private',
        $since, $since,
        $campaign_id, 'mailpn_rec_mail_id', (string) $campaign_id,
        '', '0',
        $limit
      ), ARRAY_A);
      foreach ((array) $rows as $row) {
        $row_campaign_id = absint($row['campaign_id']);
        $campaigns[] = array_merge(
          [
            'campaign_id' => $row_campaign_id,
            'title' => $row_campaign_id ? get_the_title($row_campaign_id) : '',
          ],
          self::stats_row($row)
        );
      }
    }

    $result = [
      'scope' => $campaign_id ? 'campaign' : 'period',
      'period' => $period,
      'campaign_id' => $campaign_id,
      'campaign_title' => $campaign_title,
      'totals' => $totals,
      'campaigns' => $campaigns,
    ];
    if ($cache_ttl > 0) {
      set_transient($cache_key, $result, min($cache_ttl, HOUR_IN_SECONDS));
    }
    return $result;
  }

  private static function stats_row($row) {
    $row = is_array($row) ? $row : [];
    $sent = isset($row['sent']) ? intval($row['sent']) : 0;
    $opened = isset($row['opened']) ? intval($row['opened']) : 0;
    $clicked = isset($row['clicked_records']) ? intval($row['clicked_records']) : 0;
    $bounced = isset($row['bounced']) ? intval($row['bounced']) : 0;
    $unsubscribed = isset($row['unsubscribed']) ? intval($row['unsubscribed']) : 0;
    $rate = function ($count) use ($sent) {
      return $sent > 0 ? round(($count / $sent) * 100, 1) : 0.0;
    };
    return [
      'sent' => $sent,
      'opened' => $opened,
      'clicked_records' => $clicked,
      'bounced' => $bounced,
      'unsubscribed' => $unsubscribed,
      'open_rate' => (float) $rate($opened),
      'click_rate' => (float) $rate($clicked),
      'bounce_rate' => (float) $rate($bounced),
      'unsubscribe_rate' => (float) $rate($unsubscribed),
    ];
  }

  public static function execute_subscriber_add($input) {
    $input = is_array($input) ? $input : [];
    $email = isset($input['email']) && is_string($input['email']) ? sanitize_email($input['email']) : '';
    if (!is_email($email)) {
      return new WP_Error('mailpn_ai_invalid_email', __('A valid email address is required.', 'mailpn'), ['status' => 400]);
    }
    if (!isset($input['consent']) || $input['consent'] !== true) {
      return new WP_Error(
        'mailpn_ai_consent_required',
        __('Explicit consent is required: pass consent as boolean true only when the person consented to receive newsletters.', 'mailpn'),
        ['status' => 400]
      );
    }
    $source = isset($input['source']) && is_string($input['source']) ? sanitize_text_field($input['source']) : '';
    if ($source === '') {
      return new WP_Error(
        'mailpn_ai_consent_source_required',
        __('A consent source is required (where consent was captured, e.g. "checkout-form").', 'mailpn'),
        ['status' => 400]
      );
    }
    $source = function_exists('mb_substr') ? mb_substr($source, 0, 100) : substr($source, 0, 100);
    $first_name = isset($input['first_name']) && is_string($input['first_name']) ? sanitize_text_field($input['first_name']) : '';
    $last_name = isset($input['last_name']) && is_string($input['last_name']) ? sanitize_text_field($input['last_name']) : '';

    self::load_suppression();
    if (class_exists('MAILPN_Suppression') && MAILPN_Suppression::is_suppressed($email)) {
      return new WP_Error(
        'mailpn_ai_suppressed',
        __('This address is on the suppression list and was not subscribed. Suppressed addresses are never reactivated through this ability.', 'mailpn'),
        ['status' => 409]
      );
    }

    $existing_user_id = email_exists($email);
    if ($existing_user_id) {
      $was_subscribed = get_user_meta($existing_user_id, 'userspn_notifications', true) === 'on'
        && (bool) get_user_meta($existing_user_id, 'userspn_newsletter_active', true);
      if ($first_name !== '' || $last_name !== '') {
        $update = ['ID' => $existing_user_id];
        if ($first_name !== '') {
          $update['first_name'] = $first_name;
        }
        if ($last_name !== '') {
          $update['last_name'] = $last_name;
        }
        wp_update_user($update);
      }
      self::mark_subscribed($existing_user_id, $source);
      return [
        'status' => $was_subscribed ? 'already_subscribed' : 'updated',
        'user_id' => intval($existing_user_id),
        'email' => $email,
        'notifications_enabled' => true,
      ];
    }

    $username = sanitize_user(strstr($email, '@', true), true);
    if ($username === '' || username_exists($username)) {
      $username = sanitize_user($email, true);
    }
    if (username_exists($username)) {
      $username = $username . '_' . wp_rand(100, 999);
    }

    // wp_create_user() fires user_register, so the configured MailPN
    // welcome-email flow applies, exactly as with the importers.
    $user_id = wp_create_user($username, wp_generate_password(24, true, true), $email);
    if (is_wp_error($user_id)) {
      $user_id->add_data(['status' => 400]);
      return $user_id;
    }

    $role = wp_roles()->is_role('userspn_newsletter_subscriber')
      ? 'userspn_newsletter_subscriber'
      : 'subscriber';
    wp_update_user([
      'ID' => $user_id,
      'first_name' => $first_name,
      'last_name' => $last_name,
      'role' => $role,
    ]);
    self::mark_subscribed($user_id, $source);

    return [
      'status' => 'created',
      'user_id' => intval($user_id),
      'email' => $email,
      'notifications_enabled' => true,
    ];
  }

  private static function mark_subscribed($user_id, $source) {
    update_user_meta($user_id, 'userspn_newsletter_active', true);
    update_user_meta($user_id, 'userspn_notifications', 'on');
    update_user_meta($user_id, 'mailpn_consent_at', current_time('mysql'));
    update_user_meta($user_id, 'mailpn_consent_source', $source);
    update_user_meta($user_id, 'mailpn_subscriber_added_via', 'pn-ability');
    // Explicit-consent ability: a pending double opt-in subscriber
    // added this way counts as confirmed.
    update_user_meta($user_id, 'mailpn_subscription_status', 'confirmed');
  }

  public static function execute_suppression_check($input) {
    $input = is_array($input) ? $input : [];
    $email = isset($input['email']) && is_string($input['email']) ? sanitize_email($input['email']) : '';
    if (!is_email($email)) {
      return new WP_Error('mailpn_ai_invalid_email', __('A valid email address is required.', 'mailpn'), ['status' => 400]);
    }

    self::load_suppression();
    $suppressed = class_exists('MAILPN_Suppression') && MAILPN_Suppression::is_suppressed($email);

    $reason = '';
    $source = '';
    $soft_bounce_count = 0;
    $suppressed_at = '';
    if (class_exists('MAILPN_Suppression')
      && get_option('mailpn_suppression_db_version') === MAILPN_Suppression::DB_VERSION) {
      global $wpdb;
      // Table name validated against the one expected suppression table
      // (never user input); interpolated instead of an identifier
      // placeholder for WordPress 5.3 compatibility (requires 6.2).
      $table = MAILPN_Suppression::table_name();
      if ($table !== $wpdb->prefix . 'mailpn_suppression') {
        $table = $wpdb->prefix . 'mailpn_suppression';
      }
      // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is validated above against the expected suppression table name.
      $row = $wpdb->get_row($wpdb->prepare(
        "SELECT reason, source, soft_bounce_count, created_at FROM {$table} WHERE email_hash = %s",
        hash('sha256', strtolower(trim($email)))
      ));
      if ($row) {
        $reason = sanitize_key($row->reason);
        $source = sanitize_text_field($row->source);
        $soft_bounce_count = intval($row->soft_bounce_count);
        $suppressed_at = $row->created_at;
      }
    }

    return [
      'email' => $email,
      'suppressed' => (bool) $suppressed,
      'reason' => $reason,
      'source' => $source,
      'soft_bounce_count' => $soft_bounce_count,
      'suppressed_at' => $suppressed_at,
      'checked_at' => gmdate('c'),
    ];
  }

  private static function load_suppression() {
    if (!class_exists('MAILPN_Suppression') && defined('MAILPN_DIR')) {
      require_once MAILPN_DIR . 'includes/class-mailpn-suppression.php';
    }
  }

  /* ──────────────────────────────────
     REST routes, discovery, OpenAPI
     ────────────────────────────────── */

  public static function register_rest_routes() {
    if (!self::enabled()) {
      return;
    }

    foreach (self::definitions() as $definition) {
      $route = preg_replace('#^/pn/v1#', '', $definition['rest_route']);
      register_rest_route('pn/v1', $route, [
        'methods' => $definition['rest_method'],
        'callback' => function ($request) use ($definition) {
          $input = $request->get_json_params();
          if (!is_array($input) || empty($input)) {
            $input = $request->get_params();
          }
          $result = call_user_func($definition['execute_callback'], is_array($input) ? $input : []);
          return is_wp_error($result) ? $result : rest_ensure_response($result);
        },
        'permission_callback' => $definition['permission_callback'],
        'args' => self::rest_args($definition['input_schema']),
      ]);
    }

    // Idempotent across PN plugins: only the first plugin to run registers
    // the shared discovery routes; callbacks aggregate via pn_ai_abilities.
    $routes = [];
    if (function_exists('rest_get_server')) {
      $server = rest_get_server();
      if ($server) {
        $routes = $server->get_routes();
      }
    }
    if (!isset($routes['/pn/v1/abilities'])) {
      register_rest_route('pn/v1', '/abilities', [
        'methods' => 'GET',
        'callback' => [__CLASS__, 'rest_abilities_index'],
        'permission_callback' => '__return_true',
      ]);
    }
    $openapi_registered = false;
    foreach (array_keys((array) $routes) as $existing_route) {
      if (preg_match('#^/pn/v1/openapi#', $existing_route)) {
        $openapi_registered = true;
        break;
      }
    }
    if (!$openapi_registered) {
      register_rest_route('pn/v1', '/openapi\.json', [
        'methods' => 'GET',
        'callback' => [__CLASS__, 'rest_openapi'],
        'permission_callback' => '__return_true',
      ]);
    }
  }

  private static function rest_args($input_schema) {
    $args = [];
    $required = isset($input_schema['required']) && is_array($input_schema['required'])
      ? $input_schema['required']
      : [];
    $properties = isset($input_schema['properties']) && is_array($input_schema['properties'])
      ? $input_schema['properties']
      : [];
    foreach ($properties as $name => $property) {
      $arg = [
        'required' => in_array($name, $required, true),
        'validate_callback' => 'rest_validate_request_arg',
      ];
      foreach (['type', 'description', 'enum', 'format', 'minimum', 'maximum', 'minLength', 'maxLength', 'default'] as $key) {
        if (isset($property[$key])) {
          $arg[$key] = $property[$key];
        }
      }
      if (isset($property['type']) && $property['type'] === 'integer') {
        $arg['sanitize_callback'] = 'absint';
      } elseif (isset($property['format']) && $property['format'] === 'email') {
        $arg['sanitize_callback'] = 'sanitize_email';
      } elseif (isset($property['type']) && $property['type'] === 'string') {
        $arg['sanitize_callback'] = 'sanitize_text_field';
      }
      // Booleans get no sanitize callback on purpose: consent must arrive
      // as a real JSON boolean true, not a truthy string.
      $args[$name] = $arg;
    }
    return $args;
  }


  /** Canonical ability route: /pn/v1/... regardless of how a plugin declared it. */
  private static function normalize_ability_route($route) {
    $route = '/' . ltrim((string) $route, '/');
    if (strpos($route, '/wp-json/') === 0) {
      $route = substr($route, strlen('/wp-json'));
    }
    if ($route !== '/pn/v1' && strpos($route, '/pn/v1/') !== 0) {
      $route = '/pn/v1' . $route;
    }
    return $route;
  }

  private static function public_abilities() {
    $abilities = apply_filters('pn_ai_abilities', []);
    if (!is_array($abilities)) {
      return [];
    }
    $public = [];
    foreach ($abilities as $id => $definition) {
      if (!is_array($definition)) {
        continue;
      }
      $ability_id = isset($definition['id']) ? $definition['id'] : $id;
      if (isset($public[$ability_id])) {
        continue;
      }
      $route = !empty($definition['rest_route']) ? self::normalize_ability_route($definition['rest_route']) : '';
      $public[$ability_id] = [
        'id' => $ability_id,
        'label' => isset($definition['label']) ? $definition['label'] : $ability_id,
        'description' => isset($definition['description']) ? $definition['description'] : '',
        'category' => isset($definition['category']) ? $definition['category'] : 'pn-suite',
        'plugin' => isset($definition['plugin']) ? $definition['plugin'] : '',
        'readonly' => !empty($definition['readonly']),
        'public' => !empty($definition['public']),
        'input_schema' => isset($definition['input_schema']) ? $definition['input_schema'] : ['type' => 'object'],
        'output_schema' => isset($definition['output_schema']) ? $definition['output_schema'] : ['type' => 'object'],
        'rest' => [
          'method' => isset($definition['rest_method']) ? $definition['rest_method'] : 'GET',
          'route' => $route,
          'url' => $route !== '' ? rest_url(ltrim($route, '/')) : '',
        ],
      ];
    }
    ksort($public);
    return array_values($public);
  }

  public static function rest_abilities_index() {
    $abilities = self::public_abilities();
    return rest_ensure_response([
      'abilities' => $abilities,
      'count' => count($abilities),
    ]);
  }

  public static function rest_openapi() {
    $paths = [];
    foreach (self::public_abilities() as $ability) {
      $route = $ability['rest']['route'];
      if ($route === '') {
        continue;
      }
      $method = strtolower($ability['rest']['method']);
      $operation = [
        'summary' => $ability['label'],
        'description' => $ability['description'],
        'operationId' => str_replace(['/', '-'], '_', $ability['id']),
        'tags' => [$ability['category']],
        'responses' => [
          '200' => [
            'description' => 'Success.',
            'content' => [
              'application/json' => ['schema' => $ability['output_schema']],
            ],
          ],
          '400' => ['description' => 'Invalid input.'],
          '401' => ['description' => 'Authentication required (WordPress Application Passwords).'],
          '403' => ['description' => 'The authenticated user lacks the required capability.'],
        ],
      ];
      if (empty($ability['public'])) {
        $operation['security'] = [['applicationPassword' => []]];
      }
      if ($method === 'get') {
        $parameters = [];
        $properties = isset($ability['input_schema']['properties'])
          ? $ability['input_schema']['properties']
          : [];
        $required = isset($ability['input_schema']['required'])
          ? $ability['input_schema']['required']
          : [];
        foreach ((array) $properties as $name => $property) {
          $parameters[] = [
            'name' => $name,
            'in' => 'query',
            'required' => in_array($name, (array) $required, true),
            'description' => isset($property['description']) ? $property['description'] : '',
            'schema' => $property,
          ];
        }
        if (!empty($parameters)) {
          $operation['parameters'] = $parameters;
        }
      } else {
        $operation['requestBody'] = [
          'required' => true,
          'content' => [
            'application/json' => ['schema' => $ability['input_schema']],
          ],
        ];
      }
      $paths[$route][$method] = $operation;
    }

    return rest_ensure_response([
      'openapi' => '3.0.0',
      'info' => [
        'title' => get_bloginfo('name') . ' — PN Suite API',
        'version' => '1.0.0',
        'description' => 'PN Suite abilities exposed over REST. Authenticate with WordPress Application Passwords (HTTP Basic). Discovery index: GET /wp-json/pn/v1/abilities.',
      ],
      'servers' => [
        ['url' => rtrim(rest_url(), '/')],
      ],
      'paths' => $paths,
      'components' => [
        'securitySchemes' => [
          'applicationPassword' => [
            'type' => 'http',
            'scheme' => 'basic',
            'description' => 'WordPress username + Application Password (Users > Profile > Application Passwords).',
          ],
        ],
      ],
    ]);
  }

  /* ──────────────────────────────────
     llms.txt
     ────────────────────────────────── */

  public static function register_llms_rewrite() {
    if (self::llms_enabled()) {
      add_rewrite_rule('^llms\.txt$', 'index.php?pn_llms_txt=1', 'top');
    }
  }

  public static function add_llms_query_var($vars) {
    $vars[] = 'pn_llms_txt';
    return $vars;
  }

  public static function add_llms_section($sections) {
    if (!is_array($sections)) {
      $sections = [];
    }
    if (!self::llms_enabled()) {
      return $sections;
    }
    $sections[] = "## MailPN (newsletter & email marketing)\n\n"
      . "MailPN sends campaigns and automations from WordPress, tracks opens, clicks, bounces and unsubscribes, "
      . "and keeps a suppression list of addresses that must not receive campaign email.\n\n"
      . "- Campaign statistics for agents: `pn/campaign-stats` ability, `GET " . rest_url('pn/v1/campaign-stats') . "` (authenticated).\n"
      . "- Add a subscriber with explicit consent: `pn/subscriber-add` ability, `POST " . rest_url('pn/v1/subscriber-add') . "` (administrator).\n"
      . "- Check the suppression list: `pn/suppression-check` ability, `POST " . rest_url('pn/v1/suppression-check') . "` (administrator).\n"
      . "- Signed outgoing webhooks: `subscriber.unsubscribed`, `email.bounced` (HMAC SHA-256, `X-PN-Signature` header).\n";
    return $sections;
  }

  public static function serve_llms_txt() {
    if (!self::llms_enabled()) {
      return;
    }
    $is_llms = (bool) get_query_var('pn_llms_txt');
    if (!$is_llms && isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])) {
      // Fallback for sites where rewrite rules have not been flushed yet.
      $request_path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
      $home_path = wp_parse_url(home_url('/'), PHP_URL_PATH);
      $expected = rtrim((string) $home_path, '/') . '/llms.txt';
      $is_llms = ($request_path === $expected);
    }
    if (!$is_llms) {
      return;
    }

    $site_name = wp_strip_all_tags(get_bloginfo('name'));
    $description = wp_strip_all_tags(get_bloginfo('description'));
    $lines = [];
    $lines[] = '# ' . $site_name;
    $lines[] = '';
    if ($description !== '') {
      $lines[] = '> ' . $description;
      $lines[] = '';
    }
    $lines[] = '## Key links';
    $lines[] = '';
    $lines[] = '- Home: ' . home_url('/');
    $lines[] = '- Sitemap: ' . home_url('/wp-sitemap.xml');
    $lines[] = '- PN Suite abilities index (JSON): ' . rest_url('pn/v1/abilities');
    $lines[] = '- PN Suite OpenAPI document: ' . rest_url('pn/v1/openapi.json');
    $lines[] = '';

    $sections = apply_filters('pn_ai_llms_txt_sections', []);
    foreach ((array) $sections as $section) {
      if (is_string($section) && trim($section) !== '') {
        $lines[] = rtrim($section);
        $lines[] = '';
      }
    }

    $abilities = self::public_abilities();
    if (!empty($abilities)) {
      $lines[] = '## Agent abilities (PN Suite)';
      $lines[] = '';
      $lines[] = 'Authenticate with WordPress Application Passwords. Write abilities and personal data always require an authenticated user with the right capability; nothing personal is available anonymously.';
      $lines[] = '';
      foreach ($abilities as $ability) {
        $lines[] = '- `' . $ability['id'] . '` (' . $ability['rest']['method'] . ' ' . $ability['rest']['url'] . '): ' . $ability['description'];
      }
      $lines[] = '';
    }

    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo implode("\n", $lines); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text llms.txt built from stripped site data and plugin sections.
    exit;
  }

  /* ──────────────────────────────────
     Outgoing webhooks
     ────────────────────────────────── */

  public static function on_record_meta($meta_id, $post_id, $meta_key, $meta_value) {
    if ($meta_key !== '_mailpn_unsubscribed' || !in_array($meta_value, ['1', 1, true], true)) {
      return;
    }
    if (get_post_type($post_id) !== 'mailpn_rec') {
      return;
    }
    $user_id = get_post_meta($post_id, 'mailpn_rec_to', true);
    $email = get_post_meta($post_id, 'mailpn_rec_to_email', true);
    if (!is_email($email) && is_numeric($user_id)) {
      $user = get_userdata(intval($user_id));
      $email = $user ? $user->user_email : '';
    }
    self::send_webhook('subscriber.unsubscribed', [
      'email' => is_email($email) ? sanitize_email($email) : '',
      'user_id' => is_numeric($user_id) ? intval($user_id) : 0,
      'record_id' => intval($post_id),
      'campaign_id' => absint(get_post_meta($post_id, 'mailpn_rec_mail_id', true)),
      'source' => 'unsubscribe-link',
    ]);
  }

  public static function on_user_meta($meta_id, $user_id, $meta_key, $meta_value) {
    if ($meta_key !== 'userspn_notifications' || $meta_value !== '') {
      return;
    }
    // Only the existing unsubscribe handler counts; an admin editing a
    // profile must not emit subscriber.unsubscribed.
    $is_unsubscribe_request = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
      && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) === 'POST'
      && isset($_GET['mailpn_action']) && is_string($_GET['mailpn_action'])
      && sanitize_key(wp_unslash($_GET['mailpn_action'])) === 'subscription-unsubscribe';
    if (!$is_unsubscribe_request) {
      return;
    }
    $user = get_userdata($user_id);
    if (!$user) {
      return;
    }
    self::send_webhook('subscriber.unsubscribed', [
      'email' => sanitize_email($user->user_email),
      'user_id' => intval($user_id),
      'record_id' => 0,
      'campaign_id' => 0,
      'source' => 'unsubscribe-link',
    ]);
  }

  public static function on_unsubscribed_action($data) {
    self::send_webhook('subscriber.unsubscribed', self::sanitize_webhook_data($data));
  }

  public static function on_bounced_action($data) {
    $data = self::sanitize_webhook_data($data);
    if (!isset($data['type']) || !in_array($data['type'], ['hard', 'soft'], true)) {
      $data['type'] = 'unknown';
    }
    self::send_webhook('email.bounced', $data);
  }

  private static function sanitize_webhook_data($data) {
    $data = is_array($data) ? $data : [];
    $clean = [];
    if (isset($data['email']) && is_string($data['email']) && is_email($data['email'])) {
      $clean['email'] = sanitize_email($data['email']);
    }
    foreach (['user_id', 'record_id', 'campaign_id'] as $key) {
      if (isset($data[$key])) {
        $clean[$key] = absint($data[$key]);
      }
    }
    foreach (['source', 'type'] as $key) {
      if (isset($data[$key]) && is_string($data[$key])) {
        $clean[$key] = sanitize_key($data[$key]);
      }
    }
    if (isset($data['reason']) && is_string($data['reason'])) {
      $reason = sanitize_text_field($data['reason']);
      $clean['reason'] = function_exists('mb_substr') ? mb_substr($reason, 0, 200) : substr($reason, 0, 200);
    }
    return $clean;
  }

  /**
   * Send a signed webhook. Both URL and secret must be configured; unsigned
   * deliveries are never sent. Delivery is non-blocking with no retry queue,
   * so unsubscribe requests are never slowed down by a slow receiver.
   *
   * @return bool Whether the delivery was dispatched.
   */
  public static function send_webhook($event, $data) {
    if (!self::enabled()) {
      return false;
    }
    $url = get_option(self::OPTION_WEBHOOK_URL, '');
    $secret = get_option(self::OPTION_WEBHOOK_SECRET, '');
    if (!is_string($url) || $url === '' || !is_string($secret) || $secret === '') {
      return false;
    }

    $dedupe_key = $event . '|' . (isset($data['email']) && is_string($data['email']) && $data['email'] !== ''
      ? strtolower($data['email'])
      : (isset($data['record_id']) ? intval($data['record_id']) : ''));
    if (isset(self::$webhooks_sent[$dedupe_key])) {
      return false;
    }
    self::$webhooks_sent[$dedupe_key] = true;

    $payload = [
      'version' => 1,
      'event' => $event,
      'site' => home_url('/'),
      'timestamp' => gmdate('c'),
      'data' => $data,
    ];
    $body = wp_json_encode($payload);
    if ($body === false) {
      return false;
    }

    wp_remote_post($url, [
      'timeout' => 5,
      'blocking' => false,
      'headers' => [
        'Content-Type' => 'application/json',
        'X-PN-Event' => $event,
        'X-PN-Delivery' => wp_generate_uuid4(),
        'X-PN-Signature' => 'sha256=' . hash_hmac('sha256', $body, $secret),
      ],
      'body' => $body,
      'user-agent' => 'MailPN/' . (defined('MAILPN_VERSION') ? MAILPN_VERSION : 'unknown') . '; ' . home_url('/'),
    ]);
    return true;
  }

  /* ──────────────────────────────────
     Webhook secret encryption (enc:v1:)
     ────────────────────────────────── */

  public static function filter_encrypt_secret($value) {
    self::load_secrets();
    return class_exists('MAILPN_Secrets') ? MAILPN_Secrets::encrypt($value) : $value;
  }

  public static function filter_decrypt_secret($value) {
    self::load_secrets();
    return class_exists('MAILPN_Secrets') ? MAILPN_Secrets::decrypt($value) : $value;
  }

  private static function load_secrets() {
    if (!class_exists('MAILPN_Secrets') && defined('MAILPN_DIR')) {
      require_once MAILPN_DIR . 'includes/class-mailpn-secrets.php';
    }
  }

  /* ──────────────────────────────────
     Admin settings (since 1.0.224 the AI integrations live in the
     MailPN settings page, "Integrations" section, "AI Integrations"
     subsection; the standalone page is retired and redirects there)
     ────────────────────────────────── */

  /**
   * URL of the AI Integrations subsection of the MailPN settings
   * page. The subsection wrapper carries this id in the settings
   * page markup, so the fragment lands the admin on it.
   */
  public static function settings_url() {
    return admin_url('admin.php?page=mailpn_options') . '#mailpn_section_integrations_start';
  }

  /**
   * Redirect shim for the retired standalone page: bookmarks and
   * old links to admin.php?page=mailpn_ai_integrations land on the
   * AI Integrations subsection of the settings page instead of an
   * error screen. Runs on wp_admin_page_not_found (since WP 7.2
   * the menu resolution dies with a 404 for unknown pages before
   * admin_init can run) and on admin_init as a fallback for older
   * WordPress versions. The page check makes it a no-op for any
   * other unknown admin page.
   */
  public static function redirect_legacy_page() {
    global $pagenow;
    if ($pagenow !== 'admin.php'
      || !isset($_GET['page']) || !is_string($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      || sanitize_key(wp_unslash($_GET['page'])) !== 'mailpn_ai_integrations') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      return;
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  /**
   * Fields of the "AI Integrations" subsection, rendered through
   * the MAILPN_Forms class inside the MailPN settings page. Field
   * names are the ones the retired standalone page used, and the
   * values live in the same options as before (the webhook secret
   * is never printed: it renders empty with a masked placeholder).
   * The generic options save ignores these names (they are not
   * settings keys of their own section entry) and
   * handle_options_form_save() stores them on mailpn_form_save.
   */
  public static function render_settings_section_fields() {
    $webhook_url = get_option(self::OPTION_WEBHOOK_URL, '');
    $webhook_url = is_string($webhook_url) ? $webhook_url : '';
    $secret_is_set = get_option(self::OPTION_WEBHOOK_SECRET, '') !== '';
    ?>
    <input type="hidden" name="mailpn_ai_section_present" value="1" />
    <p><?php esc_html_e('Let AI search engines and user agents discover and safely operate MailPN: WordPress Abilities, REST endpoints with OpenAPI discovery, signed outgoing webhooks and a virtual llms.txt. Authenticate agents with WordPress Application Passwords; write abilities always require an authenticated user with the right capability, and no personal data is exposed anonymously.', 'mailpn'); ?></p>
    <?php
    $mailpn_ai_fields = [
      [
        'id' => self::OPTION_ENABLED,
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('AI integrations', 'mailpn'),
        'value' => 'on',
        'description' => __('Enable abilities, REST endpoints, webhooks and llms.txt. Public read (discovery index, OpenAPI, llms.txt) is on by default and contains schemas only. Turning this off disables the whole AI layer for MailPN.', 'mailpn'),
      ],
      [
        'id' => self::OPTION_LLMS_ENABLED,
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('llms.txt', 'mailpn'),
        'value' => 'on',
        'description' => __('Serve a virtual /llms.txt for AI search engines. AI crawlers are not blocked by default; to opt out, block them in robots.txt, for example: User-agent: GPTBot, Disallow: /', 'mailpn'),
      ],
      [
        'id' => self::OPTION_WEBHOOK_URL,
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'url',
        'label' => __('Webhook URL', 'mailpn'),
        'placeholder' => 'https://example.com/hooks/mailpn',
        'description' => __('Receives subscriber.unsubscribed and email.bounced events as signed JSON POSTs. Both URL and secret are required; unsigned deliveries are never sent.', 'mailpn'),
      ],
    ];
    foreach ($mailpn_ai_fields as $mailpn_ai_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_ai_field, 'option', 0, 0, 'half');
    }
    ?>
    <div class="mailpn-field">
      <label for="mailpn_ai_webhook_secret"><?php esc_html_e('Webhook secret', 'mailpn'); ?></label>
      <input type="password" class="mailpn-input mailpn-width-100-percent" id="mailpn_ai_webhook_secret" name="mailpn_ai_webhook_secret"
             value="" autocomplete="new-password"
             placeholder="<?php echo $secret_is_set ? esc_attr__('•••••••• (saved, leave blank to keep)', 'mailpn') : esc_attr__('Enter a secret', 'mailpn'); ?>" />
      <?php if ($secret_is_set) : ?>
        <label>
          <input type="checkbox" name="mailpn_ai_webhook_secret_clear" value="1" />
          <?php esc_html_e('Remove saved secret', 'mailpn'); ?>
        </label>
      <?php endif; ?>
      <p class="description"><?php esc_html_e('Stored encrypted, masked here, and excluded from settings export/import. Deliveries carry an X-PN-Signature: sha256=<hex> header (HMAC SHA-256 of the raw JSON body).', 'mailpn'); ?></p>
    </div>
    <h3><?php esc_html_e('Abilities and endpoints', 'mailpn'); ?></h3>
    <table class="widefat striped">
      <thead>
        <tr>
          <th><?php esc_html_e('Ability', 'mailpn'); ?></th>
          <th><?php esc_html_e('REST endpoint', 'mailpn'); ?></th>
          <th><?php esc_html_e('Permission', 'mailpn'); ?></th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><code>pn/campaign-stats</code></td>
          <td><code>GET <?php echo esc_html(rest_url('pn/v1/campaign-stats')); ?></code></td>
          <td><?php esc_html_e('manage_options or edit_mailpn_mail', 'mailpn'); ?></td>
        </tr>
        <tr>
          <td><code>pn/subscriber-add</code></td>
          <td><code>POST <?php echo esc_html(rest_url('pn/v1/subscriber-add')); ?></code></td>
          <td><?php esc_html_e('manage_options, explicit consent required', 'mailpn'); ?></td>
        </tr>
        <tr>
          <td><code>pn/suppression-check</code></td>
          <td><code>POST <?php echo esc_html(rest_url('pn/v1/suppression-check')); ?></code></td>
          <td><?php esc_html_e('manage_options', 'mailpn'); ?></td>
        </tr>
        <tr>
          <td><?php esc_html_e('Discovery index (public, schemas only)', 'mailpn'); ?></td>
          <td><code>GET <?php echo esc_html(rest_url('pn/v1/abilities')); ?></code></td>
          <td><?php esc_html_e('Public', 'mailpn'); ?></td>
        </tr>
        <tr>
          <td><?php esc_html_e('OpenAPI document (public, schemas only)', 'mailpn'); ?></td>
          <td><code>GET <?php echo esc_html(rest_url('pn/v1/openapi.json')); ?></code></td>
          <td><?php esc_html_e('Public', 'mailpn'); ?></td>
        </tr>
        <tr>
          <td><?php esc_html_e('AI search summary', 'mailpn'); ?></td>
          <td><code>GET <?php echo esc_html(home_url('/llms.txt')); ?></code></td>
          <td><?php esc_html_e('Public, disableable above', 'mailpn'); ?></td>
        </tr>
      </tbody>
    </table>
    <p>
      <?php
      echo wp_kses(
        sprintf(
          /* translators: %s: link to the Application Passwords section of the profile screen */
          esc_html__('Create credentials for agents under %s and send them as HTTP Basic auth.', 'mailpn'),
          '<a href="' . esc_url(admin_url('profile.php#application-passwords')) . '">' . esc_html__('Users > Profile > Application Passwords', 'mailpn') . '</a>'
        ),
        ['a' => ['href' => []]]
      );
      ?>
    </p>
    <?php
  }

  /**
   * Store the AI integration settings from a values map with the
   * field names of the retired standalone page form.
   *
   * Single write path since 1.0.224, shared by the legacy
   * admin-post handler (values from $_POST) and by the "AI
   * Integrations" subsection of the MailPN settings page
   * (mailpn_form_save action, values from the options form), so
   * both write exactly the same options with the same validation
   * the standalone page applied. The webhook secret is only
   * replaced when a new one is typed and is stored encrypted
   * through the option filters above.
   *
   * @param array $values Field name => unslashed string value.
   * @return string '' on success, 'webhook_url' when the webhook
   *                URL was rejected (and therefore not saved).
   */
  public static function store_settings_from_values(array $values) {
    update_option(self::OPTION_ENABLED, !empty($values[self::OPTION_ENABLED]) ? 'on' : 'off');
    update_option(self::OPTION_LLMS_ENABLED, !empty($values[self::OPTION_LLMS_ENABLED]) ? 'on' : 'off');

    $error = '';
    $webhook_url = isset($values[self::OPTION_WEBHOOK_URL]) && is_string($values[self::OPTION_WEBHOOK_URL])
      ? esc_url_raw($values[self::OPTION_WEBHOOK_URL])
      : '';
    if ($webhook_url !== '') {
      $scheme = wp_parse_url($webhook_url, PHP_URL_SCHEME);
      if (!in_array($scheme, ['http', 'https'], true)) {
        $webhook_url = '';
        $error = 'webhook_url';
      }
    }
    update_option(self::OPTION_WEBHOOK_URL, $webhook_url);

    if (!empty($values['mailpn_ai_webhook_secret_clear'])) {
      delete_option(self::OPTION_WEBHOOK_SECRET);
    } elseif (isset($values['mailpn_ai_webhook_secret']) && is_string($values['mailpn_ai_webhook_secret'])) {
      // Keep the secret verbatim (only trimmed): it is an HMAC key, and
      // text-field sanitization would silently alter some secrets.
      $secret = trim($values['mailpn_ai_webhook_secret']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- HMAC secret kept verbatim, encrypted at rest, never logged or returned.
      if ($secret !== '') {
        // Encrypted at rest by the pre_update_option filter above.
        update_option(self::OPTION_WEBHOOK_SECRET, $secret);
      }
    }

    flush_rewrite_rules(false);

    return $error;
  }

  /**
   * Save path of the settings page section: the generic options
   * save delivers every submitted field of the options form in
   * $key_value; only act when this section was part of it (its
   * hidden marker is present).
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!current_user_can('manage_options')) {
      return;
    }
    if (!array_key_exists('mailpn_ai_section_present', $key_value)) {
      return;
    }
    self::store_settings_from_values($key_value);
  }

  /**
   * Legacy admin-post handler of the retired standalone page,
   * kept so any stale form still saves through the same write
   * path; it now lands on the settings section.
   */
  public static function save_settings() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_ai_settings');

    $values = [];
    foreach ($_POST as $field => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() above.
      if (is_string($value)) {
        $values[$field] = wp_unslash($value); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized inside store_settings_from_values().
      }
    }
    $error = self::store_settings_from_values($values);

    $redirect = self::settings_url();
    if ($error !== '') {
      $redirect = add_query_arg('mailpn_ai_error', $error, $redirect);
    }
    wp_safe_redirect($redirect);
    exit;
  }
}
