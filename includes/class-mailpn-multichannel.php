<?php
/**
 * Multichannel notifications for the PN suite (email, Telegram, WhatsApp, SMS).
 *
 * Suite contract (shared by every PN plugin):
 *
 * - Action `pn_notification_event( $plugin, $event, $user_id, $title, $body, $url = '' )`.
 *   Any PN plugin fires it for a transactional notification; MailPN is the
 *   listener that decides, per channel, whether and how it is delivered.
 * - Preferences in user meta `pn_notification_preferences`:
 *   `[ $plugin ][ $event ][ $channel ] = bool`, channel one of
 *   `email|telegram|whatsapp|sms`. `*` may be used as plugin and/or event
 *   wildcard. Defaults when nothing is stored: email on (transactional),
 *   telegram/whatsapp/sms off.
 * - Preferences are per channel AND per concrete event, and they are
 *   managed in one place only: the UsersPN profile popup / settings,
 *   which also owns destinations and consent. MailPN never duplicates
 *   that UI; it only reads the shared metas and, when UsersPN is active,
 *   defers to userspn_notification_allowed() so popup, settings and
 *   sending can never disagree. Event defaults come from the shared
 *   `pn_notification_catalog` filter (default_channels per event).
 * - Destinations in user meta `pn_notification_destinations` (UsersPN
 *   shape): `[ 'telegram_chat_id' => string, 'whatsapp_phone' => string,
 *   'sms_phone' => string, 'consent' => [ $channel => timestamp ] ]`.
 *   Email falls back to the account email; Telegram falls back to the
 *   configured default chat id.
 * - Consent / per-channel unsubscribe, checked at queue time and again right
 *   before sending:
 *   user meta `pn_notification_unsubscribed` `[ $channel ] = timestamp|bool`
 *   (`*` unsubscribes every channel) and `pn_notification_consent`
 *   `[ $channel ] = bool|[ 'granted' => bool, 'at' => timestamp ]`.
 *   An explicit unsubscribe or a recorded consent withdrawal always wins,
 *   as does the UsersPN master switch (`userspn_notifications` meta: only
 *   an explicit 'on' receives suite notifications once it exists).
 *   Telegram/WhatsApp/SMS additionally require the consent timestamp
 *   UsersPN records in `pn_notification_destinations['consent']`.
 *   `pn_notification_unsubscribe( $user_id, $channel )` and
 *   `pn_notification_subscribe( $user_id, $channel )` actions maintain both
 *   metas. The MailPN suppression list also blocks the email channel for
 *   hard bounces, complaints and manual entries; a newsletter unsubscribe
 *   alone does not block these transactional notifications (use the
 *   per-channel unsubscribe for that).
 *
 * Provider credentials, the per-channel switches and the per-plugin
 * matrix live in one place only since 1.0.228: the shared
 * `pn_suite_integrations` option (nested `telegram` / `whatsapp` /
 * `sms` / `notifications` / `plugins` keys), edited in the
 * "Notification channels" section of the MailPN settings page.
 * Before 1.0.228 they were managed in UsersPN settings
 * (`userspn_suite_*` secret options +
 * `userspn_suite_notification_integrations`); a one-time migration
 * (maybe_migrate_userspn_channel_config()) copies whatever was
 * configured there into the suite option, so no site loses its
 * tokens or switches. Per-user preferences, destinations and
 * consent stay in UsersPN (profile popup), unchanged. Tokens are
 * stored encrypted per field with the existing `enc:v1:` pattern
 * (MAILPN_Secrets), masked in the admin UI, and never included in
 * the MailPN settings export/import.
 *
 * Delivery goes through a queue table processed by WP-Cron with retries and
 * exponential backoff. The queue doubles as the send log: it stores the
 * destination only as a hash and provider errors only as codes, never
 * tokens, phone numbers or chat ids. Test mode
 * (`notifications.test_mode` in the suite option, mirrored to the
 * `mailpn_notifications_test_mode` option) records would-be sends as
 * `test` rows and never contacts a provider, email included.
 * Email itself goes through the MailPN dispatcher
 * (MAILPN_Mailing::mailpn_sender), so notification emails carry the
 * site template and are recorded in the Sendings log like every
 * other MailPN send.
 *
 * @link       padresenlanube.com/
 * @since      1.0.139
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
if (!defined('ABSPATH')) {
  exit;
}
class MAILPN_Multichannel {

  const OPTION_INTEGRATIONS = 'pn_suite_integrations';
  const OPTION_TEST_MODE = 'mailpn_notifications_test_mode';
  const OPTION_DB_VERSION = 'mailpn_notification_queue_db_version';
  const DB_VERSION = '1';
  const CRON_HOOK = 'mailpn_notification_queue_process';
  const CHANNELS = ['email', 'telegram', 'whatsapp', 'sms'];
  const MAX_ATTEMPTS = 5;

  public static function register() {
    add_action('pn_notification_event', [__CLASS__, 'handle_event'], 10, 6);
    add_action('pn_notification_unsubscribe', [__CLASS__, 'unsubscribe'], 10, 2);
    add_action('pn_notification_subscribe', [__CLASS__, 'subscribe'], 10, 2);

    add_filter('cron_schedules', [__CLASS__, 'add_cron_schedule']);
    add_action(self::CRON_HOOK, [__CLASS__, 'process_queue']);
    add_action('init', [__CLASS__, 'ensure_schedule']);
    add_action('admin_init', [__CLASS__, 'maybe_create_table']);
    add_action('mailpn_cron_daily', [__CLASS__, 'cleanup_log']);

    // Since 1.0.224 the standalone "Notification channels" page is
    // retired: everything lives in the "Notification channels"
    // section of the MailPN settings page and the old URL redirects
    // to it. The admin-post handlers are kept for stale forms and
    // now land on the section too.
    add_action('wp_admin_page_not_found', [__CLASS__, 'redirect_legacy_page']);
    add_action('admin_init', [__CLASS__, 'redirect_legacy_page']);
    add_action('admin_post_mailpn_notifications_save_settings', [__CLASS__, 'save_settings']);
    add_action('admin_post_mailpn_notifications_send_test', [__CLASS__, 'send_test']);
    add_action('wp_ajax_mailpn_notifications_send_test', [__CLASS__, 'ajax_send_test']);

    // Settings page section (1.0.164): the "Notification channels"
    // section of the MailPN settings page posts through the
    // generic options form; this handler stores its fields into
    // the shared suite option (see handle_options_form_save()).
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);

    // No preference/destination UI here: UsersPN (profile popup and
    // settings, kept in sync) is the single source for per-channel,
    // per-event preferences, destinations and consent.
  }

  /* ──────────────────────────────────
     Suite option (pn_suite_integrations)
     ────────────────────────────────── */

  private static function load_secrets() {
    if (!class_exists('MAILPN_Secrets') && defined('MAILPN_DIR')) {
      require_once MAILPN_DIR . 'includes/class-mailpn-secrets.php';
    }
  }

  private static function encrypt($value) {
    self::load_secrets();
    return class_exists('MAILPN_Secrets') ? MAILPN_Secrets::encrypt($value) : $value;
  }

  private static function decrypt($value) {
    self::load_secrets();
    return class_exists('MAILPN_Secrets') ? MAILPN_Secrets::decrypt($value) : $value;
  }

  /** Raw stored suite option, exactly as saved (secrets still encrypted). */
  public static function raw_integrations() {
    $raw = get_option(self::OPTION_INTEGRATIONS, []);
    return is_array($raw) ? $raw : [];
  }

  /**
   * Normalised integrations with secrets decrypted for use.
   * Accepts the canonical nested keys plus flat aliases other suite code
   * may have written (telegram_bot_token, whatsapp_token, sms_auth_token…).
   */
  public static function integrations() {
    self::maybe_migrate_userspn_channel_config();
    $raw = self::raw_integrations();
    $get = function ($section, $key, $aliases = []) use ($raw) {
      if (isset($raw[$section]) && is_array($raw[$section]) && isset($raw[$section][$key]) && is_scalar($raw[$section][$key])) {
        return (string) $raw[$section][$key];
      }
      foreach ($aliases as $alias) {
        if (isset($raw[$alias]) && is_scalar($raw[$alias])) {
          return (string) $raw[$alias];
        }
      }
      return '';
    };

    $notifications = (isset($raw['notifications']) && is_array($raw['notifications'])) ? $raw['notifications'] : [];
    $channels = (isset($notifications['channels']) && is_array($notifications['channels'])) ? $notifications['channels'] : [];
    $enabled = [];
    foreach (self::CHANNELS as $channel) {
      $enabled[$channel] = !isset($channels[$channel]) || self::to_bool($channels[$channel]);
    }

    $integrations = [
      'telegram' => [
        'bot_token' => self::decrypt($get('telegram', 'bot_token', ['telegram_bot_token', 'telegram_token'])),
        'bot_username' => $get('telegram', 'bot_username'),
        'default_chat_id' => $get('telegram', 'default_chat_id', ['telegram_chat_id', 'telegram_default_chat_id']),
      ],
      'whatsapp' => [
        'access_token' => self::decrypt($get('whatsapp', 'access_token', ['whatsapp_access_token', 'whatsapp_token'])),
        'phone_number_id' => $get('whatsapp', 'phone_number_id', ['whatsapp_phone_number_id']),
        'business_account_id' => $get('whatsapp', 'business_account_id'),
        'template_name' => $get('whatsapp', 'template_name', ['whatsapp_template_name', 'whatsapp_template']),
        'template_language' => $get('whatsapp', 'template_language', ['whatsapp_template_language']) ?: 'en_US',
        'template_parameters' => $get('whatsapp', 'template_parameters', ['whatsapp_template_parameters']) ?: '{title},{body}',
        'api_version' => $get('whatsapp', 'api_version', ['whatsapp_api_version']) ?: 'v21.0',
      ],
      'sms' => [
        'account_sid' => $get('sms', 'account_sid', ['sms_account_sid', 'twilio_account_sid']),
        'auth_token' => self::decrypt($get('sms', 'auth_token', ['sms_auth_token', 'twilio_auth_token'])),
        'from' => $get('sms', 'from', ['sms_from', 'twilio_from']),
        'endpoint' => $get('sms', 'endpoint', ['sms_endpoint', 'twilio_endpoint']),
      ],
      'notifications' => [
        'test_mode' => self::test_mode($notifications),
        'channels' => $enabled,
      ],
    ];

    return $integrations;
  }

  /** UsersPN suite integrations config, or null when never configured. */
  public static function userspn_suite_config() {
    $config = get_option('userspn_suite_notification_integrations', null);
    return is_array($config) ? $config : null;
  }

  /**
   * Whether $plugin may send on $channel right now, from the
   * MailPN-owned suite configuration only: the channel switch, the
   * per-plugin matrix and complete credentials. Email is always
   * available. Since 1.0.228 this is the single site-level gate;
   * UsersPN's channel_available() delegates here when MailPN is
   * active, so the profile popup shows the same state.
   */
  public static function channel_available_for($plugin, $channel, $integrations = null) {
    $channel = sanitize_key((string) $channel);
    if ($channel === 'email') {
      return true;
    }
    if (!in_array($channel, ['telegram', 'whatsapp', 'sms'], true)) {
      return false;
    }
    $integrations = $integrations === null ? self::integrations() : $integrations;
    if (empty($integrations['notifications']['channels'][$channel])) {
      return false;
    }
    $raw = self::raw_integrations();
    $plugin = sanitize_key((string) $plugin);
    if (isset($raw['plugins'][$plugin][$channel]) && empty($raw['plugins'][$plugin][$channel])) {
      return false;
    }
    return self::channel_configured($channel, $integrations);
  }

  /**
   * One-time migration (1.0.228): channel configuration used to be
   * managed in UsersPN settings (userspn_suite_notification_
   * integrations + userspn_suite_* secret options) and is now
   * edited only here. Whatever was configured there is copied into
   * the shared pn_suite_integrations option — only into fields
   * that are still empty here, so nothing already configured in
   * MailPN is ever overwritten — and the legacy store is left in
   * place, untouched, as a read-only fallback record. Secrets are
   * decrypted through UsersPN's own vault while it is available
   * and re-encrypted with MailPN's; without UsersPN, plain legacy
   * values still migrate and enc:v1: ones are skipped (they cannot
   * be decrypted here). Runs once per site (option flag), lazily,
   * the first time the configuration is read after the update.
   */
  public static function maybe_migrate_userspn_channel_config() {
    static $done = false;
    if ($done) {
      return;
    }
    $done = true;
    if (get_option('mailpn_channels_centralized_v1', '') === '1') {
      return;
    }
    $suite = self::userspn_suite_config();
    if ($suite === null) {
      update_option('mailpn_channels_centralized_v1', '1');
      return;
    }
    $secret = function ($key) {
      if (class_exists('USERSPN_Security') && method_exists('USERSPN_Security', 'get_secret_option')) {
        return (string) USERSPN_Security::get_secret_option($key);
      }
      $stored = get_option($key, '');
      return is_string($stored) && strpos($stored, 'enc:v1:') !== 0 ? $stored : '';
    };
    $raw = self::raw_integrations();
    foreach (['telegram', 'whatsapp', 'sms', 'notifications'] as $section) {
      if (!isset($raw[$section]) || !is_array($raw[$section])) {
        $raw[$section] = [];
      }
    }
    $changed = false;
    $fill = function (&$target, $value, $encrypt = false) use (&$changed) {
      if ($value !== '' && (!isset($target) || !is_scalar($target) || (string) $target === '')) {
        $target = $encrypt ? self::encrypt($value) : $value;
        $changed = true;
      }
    };
    $fill($raw['telegram']['bot_token'], $secret('userspn_suite_telegram_bot_token'), true);
    $fill($raw['telegram']['bot_username'], isset($suite['channels']['telegram']['bot_username']) ? (string) $suite['channels']['telegram']['bot_username'] : '');
    $fill($raw['whatsapp']['access_token'], $secret('userspn_suite_whatsapp_access_token'), true);
    $fill($raw['whatsapp']['phone_number_id'], isset($suite['channels']['whatsapp']['phone_number_id']) ? preg_replace('/\D+/', '', (string) $suite['channels']['whatsapp']['phone_number_id']) : '');
    $fill($raw['whatsapp']['business_account_id'], isset($suite['channels']['whatsapp']['business_account_id']) ? (string) $suite['channels']['whatsapp']['business_account_id'] : '');
    $fill($raw['sms']['account_sid'], $secret('userspn_suite_sms_twilio_account_sid'));
    $fill($raw['sms']['auth_token'], $secret('userspn_suite_sms_twilio_auth_token'), true);
    $fill($raw['sms']['from'], isset($suite['channels']['sms']['from_number']) ? (string) $suite['channels']['sms']['from_number'] : '');
    if (!isset($raw['notifications']['channels']) || !is_array($raw['notifications']['channels'])) {
      $raw['notifications']['channels'] = [];
    }
    foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
      if (!isset($raw['notifications']['channels'][$channel]) && isset($suite['channels'][$channel]['enabled'])) {
        $raw['notifications']['channels'][$channel] = !empty($suite['channels'][$channel]['enabled']);
        $changed = true;
      }
    }
    if ((empty($raw['plugins']) || !is_array($raw['plugins'])) && !empty($suite['plugins']) && is_array($suite['plugins'])) {
      $matrix = [];
      foreach ($suite['plugins'] as $plugin => $plugin_channels) {
        if (!is_array($plugin_channels)) {
          continue;
        }
        foreach (['telegram', 'whatsapp', 'sms'] as $channel) {
          if (isset($plugin_channels[$channel])) {
            $matrix[sanitize_key((string) $plugin)][$channel] = (bool) $plugin_channels[$channel];
          }
        }
      }
      if ($matrix) {
        $raw['plugins'] = $matrix;
        $changed = true;
      }
    }
    if ($changed) {
      update_option(self::OPTION_INTEGRATIONS, $raw);
    }
    update_option('mailpn_channels_centralized_v1', '1');
  }

  /** True when UsersPN is active and owns preferences/consent. */
  public static function userspn_is_authority() {
    return function_exists('userspn_notification_allowed')
      || (class_exists('USERSPN_Notifications') && method_exists('USERSPN_Notifications', 'is_allowed'));
  }

  public static function test_mode($notifications = null) {
    if ($notifications === null) {
      $raw = self::raw_integrations();
      $notifications = (isset($raw['notifications']) && is_array($raw['notifications'])) ? $raw['notifications'] : [];
    }
    if (isset($notifications['test_mode']) && self::to_bool($notifications['test_mode'])) {
      return true;
    }
    return get_option(self::OPTION_TEST_MODE, 'off') === 'on';
  }

  public static function channel_configured($channel, $integrations = null) {
    if ($channel === 'email') {
      return true;
    }
    $integrations = $integrations === null ? self::integrations() : $integrations;
    if ($channel === 'telegram') {
      return $integrations['telegram']['bot_token'] !== '';
    }
    if ($channel === 'whatsapp') {
      return $integrations['whatsapp']['access_token'] !== '' && $integrations['whatsapp']['phone_number_id'] !== '';
    }
    if ($channel === 'sms') {
      return $integrations['sms']['account_sid'] !== '' && $integrations['sms']['auth_token'] !== '' && $integrations['sms']['from'] !== '';
    }
    return false;
  }

  /**
   * WhatsApp channel status for display and for other PN plugins
   * (public API, since 1.0.243). Never returns credentials.
   *
   * @return array{configured: bool, enabled: bool, error: string}
   *   error is '' when the channel can send, otherwise a stable code:
   *   'whatsapp_not_configured' or 'whatsapp_channel_disabled'.
   */
  public static function whatsapp_status() {
    $integrations = self::integrations();
    $configured = self::channel_configured('whatsapp', $integrations);
    $enabled = !isset($integrations['notifications']['channels']['whatsapp'])
      || !empty($integrations['notifications']['channels']['whatsapp']);
    $error = '';
    if (!$configured) {
      $error = 'whatsapp_not_configured';
    } elseif (!$enabled) {
      $error = 'whatsapp_channel_disabled';
    }
    return ['configured' => $configured, 'enabled' => $enabled, 'error' => $error];
  }

  /**
   * Send one WhatsApp message through the WhatsApp Cloud API driver
   * (public API, since 1.0.243), e.g. for a CRM automation step.
   *
   * This is a direct, administrator-configured send: per-user
   * notification preferences and consent metas do NOT apply (they
   * govern pn_notification_event notifications, not automations the
   * site administrator built). The channel switch and the stored
   * credentials DO apply. In test mode no provider is contacted and
   * the result reports 'test' => true. Failures are always returned
   * as a stable error code — never a fake success: without stored
   * credentials the result is 'whatsapp_not_configured'.
   *
   * @param string $phone   Recipient phone (any format; digits only are sent).
   * @param string $message Message text. When an approved template is
   *                        configured it is sent as the template's
   *                        {body} parameter, as in notification sends.
   * @param int    $user_id Optional recipient user ID (template
   *                        {user_name} parameter only).
   * @return array{ok: bool, error: string, provider_id: string, test: bool}
   */
  public static function send_whatsapp_message($phone, $message, $user_id = 0) {
    $status = self::whatsapp_status();
    if ($status['error'] !== '') {
      return ['ok' => false, 'error' => $status['error'], 'provider_id' => '', 'test' => false];
    }
    $to = preg_replace('/\D+/', '', (string) $phone);
    if ($to === '') {
      return ['ok' => false, 'error' => 'whatsapp_no_recipient', 'provider_id' => '', 'test' => false];
    }
    if (trim((string) $message) === '') {
      return ['ok' => false, 'error' => 'whatsapp_empty_message', 'provider_id' => '', 'test' => false];
    }
    if (self::test_mode()) {
      return ['ok' => true, 'error' => '', 'provider_id' => 'test', 'test' => true];
    }
    $row = (object) [
      'user_id' => (int) $user_id,
      'title' => '',
      'body' => (string) $message,
      'url' => '',
      'plugin' => 'mailpn',
      'event' => 'automation_whatsapp',
    ];
    $integrations = self::integrations();
    $result = self::send_whatsapp($integrations['whatsapp'], $to, $row);
    if (!empty($result['ok'])) {
      return ['ok' => true, 'error' => '', 'provider_id' => isset($result['provider_id']) ? (string) $result['provider_id'] : '', 'test' => false];
    }
    return ['ok' => false, 'error' => isset($result['error']) ? (string) $result['error'] : 'whatsapp_send_failed', 'provider_id' => '', 'test' => false];
  }

  private static function to_bool($value) {
    if (is_bool($value)) {
      return $value;
    }
    if (is_array($value)) {
      foreach (['granted', 'consented', 'enabled', 'value'] as $key) {
        if (isset($value[$key])) {
          return self::to_bool($value[$key]);
        }
      }
      if (isset($value['status'])) {
        return in_array(strtolower((string) $value['status']), ['granted', 'subscribed', 'on', 'yes', 'true', '1'], true);
      }
      return !empty($value);
    }
    return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes'], true);
  }

  /* ──────────────────────────────────
     Preferences, consent, destinations
     ────────────────────────────────── */

  /** Stored preference for plugin/event/channel, or null when unset. */
  public static function stored_preference($plugin, $event, $user_id, $channel) {
    $prefs = get_user_meta($user_id, 'pn_notification_preferences', true);
    if (!is_array($prefs)) {
      return null;
    }
    foreach ([[$plugin, $event], [$plugin, '*'], ['*', $event], ['*', '*']] as $pair) {
      if (isset($prefs[$pair[0]][$pair[1]]) && is_array($prefs[$pair[0]][$pair[1]])
        && array_key_exists($channel, $prefs[$pair[0]][$pair[1]])) {
        return self::to_bool($prefs[$pair[0]][$pair[1]][$channel]);
      }
    }
    return null;
  }

  public static function preference_enabled($plugin, $event, $user_id, $channel) {
    $stored = self::stored_preference($plugin, $event, $user_id, $channel);
    if ($stored !== null) {
      return $stored;
    }
    // Per-event defaults from the shared catalog (the same source the
    // UsersPN popup renders); unknown events are transactional: email
    // on, every other channel off.
    $catalog = apply_filters('pn_notification_catalog', []);
    if (is_array($catalog) && isset($catalog[$plugin]['events'][$event]['default_channels'])
      && is_array($catalog[$plugin]['events'][$event]['default_channels'])) {
      $default = in_array($channel, $catalog[$plugin]['events'][$event]['default_channels'], true);
    } else {
      $default = ($channel === 'email');
    }
    return (bool) apply_filters('mailpn_notification_default_channel_enabled', $default, $plugin, $event, $user_id, $channel);
  }

  /** True when consent/baja meta blocks this channel for this user. */
  public static function consent_blocked($user_id, $channel) {
    $unsubscribed = get_user_meta($user_id, 'pn_notification_unsubscribed', true);
    if (is_array($unsubscribed)) {
      foreach ([$channel, '*'] as $key) {
        if (!empty($unsubscribed[$key])) {
          return true;
        }
      }
    } elseif (is_string($unsubscribed) && $unsubscribed !== ''
      && in_array($unsubscribed, [$channel, '*', 'all'], true)) {
      return true;
    }

    $consent = get_user_meta($user_id, 'pn_notification_consent', true);
    if (is_array($consent) && array_key_exists($channel, $consent) && !self::to_bool($consent[$channel])) {
      return true;
    }

    $destinations = get_user_meta($user_id, 'pn_notification_destinations', true);
    if (is_array($destinations) && isset($destinations[$channel]) && is_array($destinations[$channel])) {
      if (!empty($destinations[$channel]['unsubscribed'])) {
        return true;
      }
      if (array_key_exists('consent', $destinations[$channel]) && !self::to_bool($destinations[$channel]['consent'])) {
        return true;
      }
    }
    return false;
  }

  /** Recorded consent for a channel (UsersPN destinations shape). */
  public static function consent_granted($user_id, $channel) {
    if ($channel === 'email') {
      return !self::consent_blocked($user_id, $channel);
    }
    $destinations = get_user_meta($user_id, 'pn_notification_destinations', true);
    if (is_array($destinations) && !empty($destinations['consent'][$channel])) {
      return true;
    }
    $consent = get_user_meta($user_id, 'pn_notification_consent', true);
    return is_array($consent) && isset($consent[$channel]) && self::to_bool($consent[$channel]);
  }

  /** UsersPN master switch: once the meta exists, only 'on' receives. */
  public static function master_blocked($user_id) {
    return metadata_exists('user', $user_id, 'userspn_notifications')
      && get_user_meta($user_id, 'userspn_notifications', true) !== 'on';
  }

  public static function unsubscribe($user_id, $channel) {
    $user_id = intval($user_id);
    if (!$user_id || !in_array($channel, array_merge(self::CHANNELS, ['*']), true)) {
      return;
    }
    $unsubscribed = get_user_meta($user_id, 'pn_notification_unsubscribed', true);
    $unsubscribed = is_array($unsubscribed) ? $unsubscribed : [];
    $unsubscribed[$channel] = time();
    update_user_meta($user_id, 'pn_notification_unsubscribed', $unsubscribed);

    $consent = get_user_meta($user_id, 'pn_notification_consent', true);
    $consent = is_array($consent) ? $consent : [];
    if ($channel === '*') {
      foreach (self::CHANNELS as $each) {
        $consent[$each] = ['granted' => false, 'at' => time()];
      }
    } else {
      $consent[$channel] = ['granted' => false, 'at' => time()];
    }
    update_user_meta($user_id, 'pn_notification_consent', $consent);

    // Keep the UsersPN destinations/consent shape in sync.
    $destinations = get_user_meta($user_id, 'pn_notification_destinations', true);
    if (is_array($destinations) && isset($destinations['consent']) && is_array($destinations['consent'])) {
      if ($channel === '*') {
        $destinations['consent'] = [];
      } else {
        unset($destinations['consent'][$channel]);
      }
      update_user_meta($user_id, 'pn_notification_destinations', $destinations);
    }
  }

  public static function subscribe($user_id, $channel) {
    $user_id = intval($user_id);
    if (!$user_id || !in_array($channel, self::CHANNELS, true)) {
      return;
    }
    $unsubscribed = get_user_meta($user_id, 'pn_notification_unsubscribed', true);
    if (is_array($unsubscribed)) {
      unset($unsubscribed[$channel], $unsubscribed['*']);
      update_user_meta($user_id, 'pn_notification_unsubscribed', $unsubscribed);
    }
    $consent = get_user_meta($user_id, 'pn_notification_consent', true);
    $consent = is_array($consent) ? $consent : [];
    $consent[$channel] = ['granted' => true, 'at' => time()];
    update_user_meta($user_id, 'pn_notification_consent', $consent);

    $destinations = get_user_meta($user_id, 'pn_notification_destinations', true);
    $destinations = is_array($destinations) ? $destinations : [];
    if (!isset($destinations['consent']) || !is_array($destinations['consent'])) {
      $destinations['consent'] = [];
    }
    $destinations['consent'][$channel] = time();
    update_user_meta($user_id, 'pn_notification_destinations', $destinations);
  }

  /** Resolved destination string for a channel, or '' when none/invalid. */
  public static function destination($user_id, $channel, $integrations = null) {
    $destinations = get_user_meta($user_id, 'pn_notification_destinations', true);
    $destinations = is_array($destinations) ? $destinations : [];
    $value = '';
    if (isset($destinations[$channel])) {
      $entry = $destinations[$channel];
      if (is_array($entry)) {
        foreach (['chat_id', 'phone', 'number', 'email', 'value', 'id'] as $key) {
          if (!empty($entry[$key]) && is_scalar($entry[$key])) {
            $value = (string) $entry[$key];
            break;
          }
        }
      } elseif (is_scalar($entry)) {
        $value = (string) $entry;
      }
    }
    if ($value === '') {
      $aliases = [
        'telegram' => ['telegram_chat_id'],
        'whatsapp' => ['whatsapp_phone', 'phone', 'mobile'],
        'sms' => ['sms_phone', 'phone', 'mobile'],
        'email' => [],
      ];
      foreach ($aliases[$channel] as $alias) {
        if (!empty($destinations[$alias]) && is_scalar($destinations[$alias])) {
          $value = (string) $destinations[$alias];
          break;
        }
      }
    }

    if ($channel === 'email') {
      if ($value === '' || !is_email($value)) {
        $user = get_userdata($user_id);
        $value = $user ? $user->user_email : '';
      }
      return is_email($value) ? $value : '';
    }
    if ($channel === 'telegram') {
      if ($value === '') {
        $integrations = $integrations === null ? self::integrations() : $integrations;
        $value = $integrations['telegram']['default_chat_id'];
      }
      $value = trim($value);
      return preg_match('/^-?\d+$|^@[A-Za-z0-9_]{5,}$/', $value) ? $value : '';
    }
    // WhatsApp / SMS: normalise to E.164 digits.
    $digits = preg_replace('/\D+/', '', $value);
    if (strpos($digits, '00') === 0) {
      $digits = substr($digits, 2);
    }
    if (strlen($digits) < 7 || strlen($digits) > 15) {
      return '';
    }
    return '+' . $digits;
  }

  /**
   * Whether a channel may receive this event right now.
   * Returns [bool $allowed, string $reason_code].
   */
  public static function decision($plugin, $event, $user_id, $channel, $force = false) {
    $integrations = self::integrations();
    $test_mode = self::test_mode();

    if (!$force && self::userspn_is_authority()) {
      // Single source of truth: UsersPN popup/settings own the
      // per-channel, per-event preferences, destinations and consent.
      // Decompose its check only to report a reason; outside test mode
      // its is_allowed() is the final gate, so sending can never drift
      // from what the user sees in UsersPN.
      $catalog = class_exists('USERSPN_Notifications') ? USERSPN_Notifications::catalog() : [];
      if (!isset($catalog[$plugin]['events'][$event])
        || !in_array($channel, $catalog[$plugin]['events'][$event]['channels'], true)) {
        return [false, 'preference_off'];
      }
      if (self::master_blocked($user_id)
        || !USERSPN_Notifications::effective_preference($user_id, $plugin, $event, $channel, $catalog)) {
        return [false, 'preference_off'];
      }
      if (self::consent_blocked($user_id, $channel)) {
        return [false, 'unsubscribed'];
      }
      if ($channel !== 'email' && !USERSPN_Notifications::has_consent($user_id, $channel)) {
        return [false, 'no_consent'];
      }
      if ($test_mode) {
        return [true, 'test_mode'];
      }
      if (self::destination($user_id, $channel, $integrations) === '') {
        return [false, 'no_destination'];
      }
      if (!self::channel_available_for($plugin, $channel, $integrations)) {
        // Site-level gate (channel switch, per-plugin matrix and
        // credentials) is MailPN's own configuration since 1.0.228.
        return [false, empty($integrations['notifications']['channels'][$channel]) ? 'channel_disabled' : 'not_configured'];
      }
      if (!function_exists('userspn_notification_allowed')
        || !userspn_notification_allowed($user_id, $plugin, $event, $channel)) {
        // UsersPN says no on per-user grounds (preference, master
        // switch, destination or consent — all user data, checked
        // above as well); the site-level gate already passed.
        return [false, 'preference_off'];
      }
    } else {
      if (empty($integrations['notifications']['channels'][$channel])) {
        return [false, 'channel_disabled'];
      }
      // Per-plugin matrix and credentials from the suite option
      // (MailPN-owned since 1.0.228), respected even when UsersPN
      // itself is inactive.
      if (!self::channel_available_for($plugin, $channel, $integrations)) {
        return [false, 'not_configured'];
      }
      if (!$force && self::master_blocked($user_id)) {
        return [false, 'preference_off'];
      }
      if (!$force && !self::preference_enabled($plugin, $event, $user_id, $channel)) {
        return [false, 'preference_off'];
      }
      if (self::consent_blocked($user_id, $channel)) {
        return [false, 'unsubscribed'];
      }
      if ($channel !== 'email' && !self::consent_granted($user_id, $channel)) {
        return [false, 'no_consent'];
      }
      if ($test_mode) {
        // Test mode logs the would-be send; destination/provider setup
        // is not required to prove the routing.
        return [true, 'test_mode'];
      }
      if (self::destination($user_id, $channel, $integrations) === '') {
        return [false, 'no_destination'];
      }
      if (!self::channel_configured($channel, $integrations)) {
        return [false, 'not_configured'];
      }
    }

    if ($channel === 'email' && !$test_mode
      && !self::email_deliverable(self::destination($user_id, $channel, $integrations))) {
      return [false, 'suppressed'];
    }
    return [true, $test_mode ? 'test_mode' : ''];
  }

  private static function email_deliverable($email) {
    if (!apply_filters('mailpn_notification_respect_suppression', true, $email)) {
      return true;
    }
    if (!class_exists('MAILPN_Suppression') && defined('MAILPN_DIR')) {
      require_once MAILPN_DIR . 'includes/class-mailpn-suppression.php';
    }
    if (!class_exists('MAILPN_Suppression')) {
      return true;
    }
    if (method_exists('MAILPN_Suppression', 'reason_for')) {
      $reason = MAILPN_Suppression::reason_for($email);
      // A newsletter unsubscribe does not block transactional suite
      // notifications; bounces, complaints and manual entries do.
      return !in_array($reason, ['hard_bounce', 'complaint', 'manual', 'soft_bounce'], true);
    }
    return !MAILPN_Suppression::is_suppressed($email);
  }

  /* ──────────────────────────────────
     Event intake + queue
     ────────────────────────────────── */

  public static function handle_event($plugin, $event, $user_id, $title, $body, $url = '') {
    self::notify($plugin, $event, $user_id, $title, $body, $url);
  }

  /**
   * Queue a notification for every channel that may receive it.
   * Returns map channel => queue row id (0 when skipped/not queued).
   */
  public static function notify($plugin, $event, $user_id, $title, $body, $url = '', $force = false) {
    $plugin = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $plugin), 0, 64);
    $event = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $event), 0, 128);
    $user_id = intval($user_id);
    $title = substr(sanitize_text_field((string) $title), 0, 200);
    $body = substr(sanitize_textarea_field(wp_strip_all_tags((string) $body)), 0, 4000);
    $url = $url ? esc_url_raw((string) $url) : '';
    $result = [];
    if ($plugin === '' || $event === '' || !$user_id || !get_userdata($user_id) || ($title === '' && $body === '')) {
      return $result;
    }

    $channels = apply_filters('mailpn_notification_event_channels', self::CHANNELS, $plugin, $event, $user_id);
    foreach (self::CHANNELS as $channel) {
      if (!in_array($channel, (array) $channels, true)) {
        continue;
      }
      list($allowed, $reason) = self::decision($plugin, $event, $user_id, $channel, $force);
      if (!$allowed) {
        // Preference-off is the normal default for non-email channels and
        // is not logged; a channel the user opted into but that cannot
        // deliver (baja, no destination, not configured) is logged once.
        if ($reason !== 'preference_off' && $reason !== 'channel_disabled') {
          self::insert_row($plugin, $event, $user_id, $channel, $title, $body, $url, 'skipped', $reason, $force);
        }
        $result[$channel] = 0;
        continue;
      }
      $result[$channel] = self::insert_row($plugin, $event, $user_id, $channel, $title, $body, $url, 'pending', '', $force);
    }

    if (in_array(true, array_map(function ($id) { return $id > 0; }, $result), true)) {
      self::schedule_soon();
    }
    return $result;
  }

  public static function table_name() {
    global $wpdb;
    return $wpdb->prefix . 'mailpn_notification_queue';
  }

  public static function maybe_create_table() {
    if (get_option(self::OPTION_DB_VERSION) === self::DB_VERSION) {
      return;
    }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = self::table_name();
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
      id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      plugin varchar(64) NOT NULL DEFAULT '',
      event varchar(128) NOT NULL DEFAULT '',
      user_id bigint(20) unsigned NOT NULL DEFAULT 0,
      channel varchar(16) NOT NULL DEFAULT '',
      title varchar(200) NOT NULL DEFAULT '',
      body text NOT NULL,
      url varchar(2048) NOT NULL DEFAULT '',
      destination_hash char(64) NOT NULL DEFAULT '',
      status varchar(16) NOT NULL DEFAULT 'pending',
      attempts int(11) NOT NULL DEFAULT 0,
      force_send tinyint(1) NOT NULL DEFAULT 0,
      next_attempt_at datetime NOT NULL,
      last_error varchar(64) NOT NULL DEFAULT '',
      provider_id varchar(191) NOT NULL DEFAULT '',
      created_at datetime NOT NULL,
      updated_at datetime NOT NULL,
      sent_at datetime NULL DEFAULT NULL,
      PRIMARY KEY  (id),
      KEY status_due (status, next_attempt_at),
      KEY user_channel (user_id, channel)
    ) {$charset_collate};";
    dbDelta($sql);
    update_option(self::OPTION_DB_VERSION, self::DB_VERSION);
  }

  private static function insert_row($plugin, $event, $user_id, $channel, $title, $body, $url, $status, $reason, $force) {
    self::maybe_create_table();
    global $wpdb;
    $table = self::table_name();
    $now = current_time('mysql');

    if ($status === 'pending') {
      // Dedupe an identical still-pending row (same event fired twice).
      $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$table} WHERE plugin = %s AND event = %s AND user_id = %d AND channel = %s AND title = %s AND body = %s AND url = %s AND status = 'pending' LIMIT 1",
        $plugin, $event, $user_id, $channel, $title, $body, $url
      ));
      if ($existing) {
        return intval($existing);
      }
    }

    $destination = self::destination($user_id, $channel);
    if ($status !== 'pending') {
      // Log rows keep no message content, only routing metadata.
      $title = '';
      $body = '';
      $url = '';
    }
    $inserted = $wpdb->insert($table, [
      'plugin' => $plugin,
      'event' => $event,
      'user_id' => $user_id,
      'channel' => $channel,
      'title' => $title,
      'body' => $body,
      'url' => $url,
      'destination_hash' => $destination === '' ? '' : hash('sha256', $channel . '|' . strtolower($destination)),
      'status' => $status,
      'attempts' => 0,
      'force_send' => $force ? 1 : 0,
      'next_attempt_at' => $now,
      'last_error' => $reason,
      'created_at' => $now,
      'updated_at' => $now,
    ], ['%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s']);
    return $inserted ? intval($wpdb->insert_id) : 0;
  }

  public static function add_cron_schedule($schedules) {
    if (!isset($schedules['mailpn_five_minutes'])) {
      $schedules['mailpn_five_minutes'] = [
        'interval' => 5 * MINUTE_IN_SECONDS,
        'display' => __('Every 5 minutes (MailPN notifications)', 'mailpn'),
      ];
    }
    return $schedules;
  }

  public static function ensure_schedule() {
    if (!wp_next_scheduled(self::CRON_HOOK)) {
      wp_schedule_event(time() + MINUTE_IN_SECONDS, 'mailpn_five_minutes', self::CRON_HOOK);
    }
  }

  private static function schedule_soon() {
    // A one-off run right away; the 5-minute recurrence is the safety net
    // for retries and for sites where this spawn is missed.
    $next = wp_next_scheduled(self::CRON_HOOK);
    if (!$next || $next > time() + 30) {
      // Unique args: WordPress refuses a single event whose hook+args
      // match another event within 10 minutes, and the 5-minute
      // recurrence would always block this immediate run.
      wp_schedule_single_event(time(), self::CRON_HOOK, [wp_generate_uuid4()]);
    }
    if (function_exists('spawn_cron')) {
      spawn_cron();
    }
  }

  public static function process_queue() {
    self::maybe_create_table();
    if (get_transient('mailpn_notification_queue_lock')) {
      return;
    }
    set_transient('mailpn_notification_queue_lock', 1, 5 * MINUTE_IN_SECONDS);

    global $wpdb;
    $table = self::table_name();
    $now = current_time('mysql');

    // Recover rows stuck in "sending" (crashed request).
    $wpdb->query($wpdb->prepare(
      "UPDATE {$table} SET status = 'pending', next_attempt_at = %s, updated_at = %s WHERE status = 'sending' AND updated_at < %s",
      $now, $now, gmdate('Y-m-d H:i:s', strtotime($now) - 15 * MINUTE_IN_SECONDS)
    ));

    $batch = max(1, intval(apply_filters('mailpn_notification_queue_batch', 20)));
    $rows = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM {$table} WHERE status = 'pending' AND next_attempt_at <= %s ORDER BY id ASC LIMIT %d",
      $now, $batch
    ));

    foreach ((array) $rows as $row) {
      // Claim the row so a concurrent run cannot send it twice.
      $claimed = $wpdb->query($wpdb->prepare(
        "UPDATE {$table} SET status = 'sending', attempts = attempts + 1, updated_at = %s WHERE id = %d AND status = 'pending'",
        current_time('mysql'), $row->id
      ));
      if (!$claimed) {
        continue;
      }
      $row->attempts = intval($row->attempts) + 1;
      self::deliver($row);
    }

    delete_transient('mailpn_notification_queue_lock');

    $remaining = intval($wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$table} WHERE status = 'pending' AND next_attempt_at <= %s",
      current_time('mysql')
    )));
    if ($remaining > 0 && !wp_next_scheduled(self::CRON_HOOK)) {
      wp_schedule_single_event(time() + MINUTE_IN_SECONDS, self::CRON_HOOK, [wp_generate_uuid4()]);
    }
  }

  private static function deliver($row) {
    global $wpdb;
    $table = self::table_name();
    $finish = function ($status, $error = '', $provider_id = '', $next_attempt = null, $sent = false) use ($wpdb, $table, $row) {
      $data = [
        'status' => $status,
        'last_error' => substr((string) $error, 0, 64),
        'provider_id' => substr((string) $provider_id, 0, 191),
        'updated_at' => current_time('mysql'),
      ];
      if ($next_attempt !== null) {
        $data['next_attempt_at'] = $next_attempt;
      }
      if ($sent) {
        $data['sent_at'] = current_time('mysql');
      }
      if ($status !== 'pending') {
        // Final rows are a send log: drop the message content so no
        // personal data lingers in the queue table.
        $data['title'] = '';
        $data['body'] = '';
        $data['url'] = '';
      }
      $wpdb->update($table, $data, ['id' => intval($row->id)]);
    };

    if (!get_userdata(intval($row->user_id))) {
      $finish('skipped', 'user_deleted');
      return;
    }

    // Re-check preferences, consent/baja and configuration at send time:
    // an unsubscribe between queueing and sending must win.
    list($allowed, $reason) = self::decision($row->plugin, $row->event, intval($row->user_id), $row->channel, !empty($row->force_send));
    if (!$allowed) {
      $finish('skipped', $reason);
      return;
    }
    if (self::test_mode()) {
      $finish('test', 'test_mode');
      return;
    }

    $destination = self::destination(intval($row->user_id), $row->channel);
    $result = self::send_via($row->channel, $destination, $row);

    if (!empty($result['ok'])) {
      $finish('sent', '', isset($result['provider_id']) ? $result['provider_id'] : '', null, true);
      do_action('mailpn_notification_sent', $row->plugin, $row->event, intval($row->user_id), $row->channel);
      return;
    }

    $max_attempts = max(1, intval(apply_filters('mailpn_notification_max_attempts', self::MAX_ATTEMPTS, $row)));
    if (!empty($result['retryable']) && intval($row->attempts) < $max_attempts) {
      $delays = [MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, 15 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS];
      $delay = $delays[min(intval($row->attempts) - 1, count($delays) - 1)];
      if (!empty($result['retry_after'])) {
        $delay = max($delay, min(intval($result['retry_after']), HOUR_IN_SECONDS));
      }
      $next = gmdate('Y-m-d H:i:s', strtotime(current_time('mysql')) + $delay);
      $finish('pending', $result['error'], '', $next);
      return;
    }
    $finish('failed', $result['error']);
    do_action('mailpn_notification_failed', $row->plugin, $row->event, intval($row->user_id), $row->channel, $result['error']);
  }

  public static function cleanup_log() {
    if (get_option(self::OPTION_DB_VERSION) !== self::DB_VERSION) {
      return;
    }
    global $wpdb;
    $table = self::table_name();
    $days = max(1, intval(apply_filters('mailpn_notification_log_retention_days', 30)));
    $cutoff = gmdate('Y-m-d H:i:s', strtotime(current_time('mysql')) - $days * DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare(
      "DELETE FROM {$table} WHERE status IN ('sent','test','skipped') AND updated_at < %s",
      $cutoff
    ));
    $wpdb->query($wpdb->prepare(
      "DELETE FROM {$table} WHERE status = 'failed' AND updated_at < %s",
      gmdate('Y-m-d H:i:s', strtotime(current_time('mysql')) - max($days, 90) * DAY_IN_SECONDS)
    ));
  }

  /* ──────────────────────────────────
     Providers
     ────────────────────────────────── */

  /**
   * Decode HTML entities (&amp;, &euro;, &nbsp;, ...) before text
   * leaves WordPress: Telegram, WhatsApp and SMS are plain text and
   * would show the entity literally ("Reset &amp; Grow").
   * Guard: pn-external-channels-entity-decode-20261220.
   */
  private static function decode_entities($text) {
    return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
  }

  private static function plain_text($row, $max_length) {
    $parts = [];
    if ($row->title !== '') {
      $parts[] = self::decode_entities($row->title);
    }
    if ($row->body !== '') {
      $parts[] = self::decode_entities($row->body);
    }
    if ($row->url !== '') {
      $parts[] = $row->url;
    }
    $text = implode("\n\n", $parts);
    if (function_exists('mb_substr')) {
      return mb_substr($text, 0, $max_length);
    }
    return substr($text, 0, $max_length);
  }

  private static function http_result($response, $channel) {
    if (is_wp_error($response)) {
      // Error code only: messages can echo the request (and its token).
      return ['ok' => false, 'retryable' => true, 'error' => $channel . '_transport_' . sanitize_key($response->get_error_code())];
    }
    $code = intval(wp_remote_retrieve_response_code($response));
    $retry_after = intval(wp_remote_retrieve_header($response, 'retry-after'));
    return ['code' => $code, 'retry_after' => $retry_after, 'body' => wp_remote_retrieve_body($response)];
  }

  private static function send_via($channel, $destination, $row) {
    $integrations = self::integrations();
    switch ($channel) {
      case 'email':
        return self::send_email($destination, $row);
      case 'telegram':
        return self::send_telegram($integrations['telegram'], $destination, $row);
      case 'whatsapp':
        return self::send_whatsapp($integrations['whatsapp'], $destination, $row);
      case 'sms':
        return self::send_sms($integrations['sms'], $destination, $row);
    }
    return ['ok' => false, 'retryable' => false, 'error' => 'unknown_channel'];
  }

  private static function send_email($destination, $row) {
    // Route through the MailPN dispatcher (MAILPN_Mailing::mailpn_sender,
    // the same flow campaigns and every suite plugin use): the
    // notification email carries the site template and is recorded in
    // the Sendings log (mailpn_rec) with its origin plugin, instead of
    // leaving as a bare wp_mail that never appears there.
    $subject = self::decode_entities($row->title !== '' ? $row->title : get_bloginfo('name'));
    if (!class_exists('MAILPN_Mailing') || !method_exists('MAILPN_Mailing', 'mailpn_sender')) {
      // Dispatcher unavailable (partial install): keep the previous
      // plain wp_mail behaviour rather than dropping the alert.
      $message = $row->body;
      if ($row->url !== '') {
        $message .= ($message !== '' ? "\n\n" : '') . $row->url;
      }
      $headers = ['X-PN-Notification: ' . $row->plugin . '/' . $row->event];
      $sent = wp_mail($destination, $subject, $message, $headers);
      return $sent
        ? ['ok' => true, 'provider_id' => '']
        : ['ok' => false, 'retryable' => true, 'error' => 'wp_mail_failed'];
    }
    $html = '';
    if ($row->body !== '') {
      $html .= '<p>' . nl2br(esc_html($row->body)) . '</p>';
    }
    if ($row->url !== '') {
      $html .= '<p><a href="' . esc_url($row->url) . '">' . esc_html($row->url) . '</a></p>';
    }
    $user_id = intval($row->user_id);
    $mailpn = new MAILPN_Mailing();
    $result = $mailpn->mailpn_sender([
      'mailpn_user_to' => $user_id > 0 ? $user_id : $destination,
      'mailpn_subject' => $subject,
      'mailpn_type'    => 'notification_' . str_replace('-', '_', sanitize_key($row->plugin . '_' . $row->event)),
      'mailpn_source'  => $row->plugin,
    ], $html);
    if (true === $result) {
      return ['ok' => true, 'provider_id' => ''];
    }
    if ('skipped' === $result) {
      // MailPN refused the recipient (suppression, exception list or
      // the recipient's own mail gates): retrying cannot change that.
      return ['ok' => false, 'retryable' => false, 'error' => 'mailpn_skipped'];
    }
    return ['ok' => false, 'retryable' => true, 'error' => 'mailpn_send_failed'];
  }

  private static function send_telegram($config, $destination, $row) {
    $text = self::plain_text($row, 4096);
    $response = wp_remote_post('https://api.telegram.org/bot' . $config['bot_token'] . '/sendMessage', [
      'timeout' => 15,
      'headers' => ['Content-Type' => 'application/json'],
      'body' => wp_json_encode([
        'chat_id' => is_numeric($destination) ? intval($destination) : $destination,
        'text' => $text,
        'disable_web_page_preview' => false,
      ]),
    ]);
    $result = self::http_result($response, 'telegram');
    if (isset($result['ok'])) {
      return $result;
    }
    $data = json_decode($result['body'], true);
    if ($result['code'] >= 200 && $result['code'] < 300 && !empty($data['ok'])) {
      $provider_id = isset($data['result']['message_id']) ? (string) $data['result']['message_id'] : '';
      return ['ok' => true, 'provider_id' => $provider_id];
    }
    $api_code = isset($data['error_code']) ? intval($data['error_code']) : $result['code'];
    return [
      'ok' => false,
      'retryable' => $result['code'] === 429 || $result['code'] >= 500,
      'error' => 'telegram_api_' . $api_code,
      'retry_after' => isset($data['parameters']['retry_after']) ? intval($data['parameters']['retry_after']) : $result['retry_after'],
    ];
  }

  private static function send_whatsapp($config, $destination, $row) {
    $version = preg_match('/^v\d+\.\d+$/', $config['api_version']) ? $config['api_version'] : 'v21.0';
    $url = 'https://graph.facebook.com/' . $version . '/' . rawurlencode($config['phone_number_id']) . '/messages';
    $to = preg_replace('/\D+/', '', $destination);

    if ($config['template_name'] !== '') {
      // Approved template (required outside the 24-hour customer window).
      // Parameters are configurable placeholders: {title} {body} {url}
      // {site_name} {user_name}; the URL is appended to {body} when the
      // template does not take it as its own parameter.
      $user = get_userdata(intval($row->user_id));
      $body = $row->body;
      if ($row->url !== '' && strpos($config['template_parameters'], '{url}') === false) {
        $body .= ($body !== '' ? ' ' : '') . $row->url;
      }
      $values = [
        '{title}' => self::decode_entities($row->title),
        '{body}' => self::decode_entities($body),
        '{url}' => $row->url,
        '{site_name}' => self::decode_entities(get_bloginfo('name')),
        '{user_name}' => $user ? self::decode_entities($user->display_name) : '',
      ];
      $parameters = [];
      foreach (explode(',', $config['template_parameters']) as $placeholder) {
        $placeholder = trim($placeholder);
        if ($placeholder === '') {
          continue;
        }
        $text = isset($values[$placeholder]) ? $values[$placeholder] : $placeholder;
        // Template parameters cannot contain newlines or long runs of spaces.
        $text = trim(preg_replace('/\s+/', ' ', $text));
        $parameters[] = ['type' => 'text', 'text' => $text === '' ? '-' : (function_exists('mb_substr') ? mb_substr($text, 0, 1024) : substr($text, 0, 1024))];
      }
      $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $to,
        'type' => 'template',
        'template' => [
          'name' => $config['template_name'],
          'language' => ['code' => $config['template_language']],
        ],
      ];
      if ($parameters) {
        $payload['template']['components'] = [['type' => 'body', 'parameters' => $parameters]];
      }
    } else {
      // Free-form text: only delivered inside an open 24-hour window.
      $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $to,
        'type' => 'text',
        'text' => ['body' => self::plain_text($row, 4096)],
      ];
    }

    $response = wp_remote_post($url, [
      'timeout' => 15,
      'headers' => [
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer ' . $config['access_token'],
      ],
      'body' => wp_json_encode($payload),
    ]);
    $result = self::http_result($response, 'whatsapp');
    if (isset($result['ok'])) {
      return $result;
    }
    $data = json_decode($result['body'], true);
    if ($result['code'] >= 200 && $result['code'] < 300 && !empty($data['messages'][0]['id'])) {
      return ['ok' => true, 'provider_id' => (string) $data['messages'][0]['id']];
    }
    $api_code = isset($data['error']['code']) ? intval($data['error']['code']) : $result['code'];
    return [
      'ok' => false,
      'retryable' => $result['code'] === 429 || $result['code'] >= 500,
      'error' => 'whatsapp_api_' . $api_code,
      'retry_after' => $result['retry_after'],
    ];
  }

  private static function send_sms($config, $destination, $row) {
    $endpoint = $config['endpoint'] !== ''
      ? $config['endpoint']
      : 'https://api.twilio.com/2010-04-01/Accounts/{account_sid}/Messages.json';
    $endpoint = str_replace('{account_sid}', rawurlencode($config['account_sid']), $endpoint);

    $body = [
      'To' => $destination,
      'Body' => self::plain_text($row, max(160, intval(apply_filters('mailpn_notification_sms_max_length', 1000)))),
    ];
    if (strpos($config['from'], 'MG') === 0) {
      $body['MessagingServiceSid'] = $config['from'];
    } else {
      $body['From'] = $config['from'];
    }

    $response = wp_remote_post($endpoint, [
      'timeout' => 15,
      'headers' => [
        'Authorization' => 'Basic ' . base64_encode($config['account_sid'] . ':' . $config['auth_token']),
      ],
      'body' => $body,
    ]);
    $result = self::http_result($response, 'sms');
    if (isset($result['ok'])) {
      return $result;
    }
    $data = json_decode($result['body'], true);
    if ($result['code'] >= 200 && $result['code'] < 300 && !empty($data['sid'])) {
      return ['ok' => true, 'provider_id' => (string) $data['sid']];
    }
    $api_code = isset($data['code']) ? intval($data['code']) : $result['code'];
    return [
      'ok' => false,
      'retryable' => $result['code'] === 429 || $result['code'] >= 500,
      'error' => 'sms_api_' . $api_code,
      'retry_after' => $result['retry_after'],
    ];
  }

  /* ──────────────────────────────────
     Admin settings (the "Notification channels" section of the
     MailPN settings page; the standalone page is retired since
     1.0.224 and its URL redirects to the section)
     ────────────────────────────────── */

  /**
   * URL of the "Notification channels" section of the MailPN
   * settings page. The section wrapper carries this id in the
   * settings page markup, so the fragment lands the admin on it.
   */
  public static function settings_url() {
    return admin_url('admin.php?page=mailpn_options') . '#mailpn_section_notifications_start';
  }

  /**
   * Redirect shim for the retired standalone page: bookmarks and
   * old links to admin.php?page=mailpn_notification_channels land
   * on the "Notification channels" section of the settings page
   * instead of an error screen. Runs on
   * wp_admin_page_not_found (since WP 7.2 the menu resolution
   * dies with a 404 for unknown pages before admin_init can run)
   * and on admin_init as a fallback for older WordPress versions.
   * The page check makes it a no-op for any other unknown admin
   * page.
   */
  public static function redirect_legacy_page() {
    global $pagenow;
    if ($pagenow !== 'admin.php'
      || !isset($_GET['page']) || !is_string($_GET['page']) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      || sanitize_key(wp_unslash($_GET['page'])) !== 'mailpn_notification_channels') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
      return;
    }
    wp_safe_redirect(self::settings_url());
    exit;
  }

  private static function section_text_field($name, $label, $value, $description, $placeholder = '') {
    ?>
    <div class="mailpn-mb-20">
      <label for="<?php echo esc_attr($name); ?>" class="mailpn-mb-10 mailpn-display-block"><strong><?php echo esc_html($label); ?></strong></label>
      <input type="text" class="mailpn-input mailpn-width-100-percent" id="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>"
             value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" />
      <?php if ($description !== '') : ?>
        <p class="description"><?php echo esc_html($description); ?></p>
      <?php endif; ?>
    </div>
    <?php
  }

  private static function section_secret_field($name, $label, $is_set, $description) {
    ?>
    <div class="mailpn-mb-20">
      <label for="<?php echo esc_attr($name); ?>" class="mailpn-mb-10 mailpn-display-block"><strong><?php echo esc_html($label); ?></strong></label>
      <?php /* Eye-only show/hide toggle (Forms password pattern): no strength meter in admin settings. The stored value is never printed; the field submits empty to keep it, and a mask-only value is rejected on save (anti-mask guard in store_integrations_from_values()). */ ?>
      <div class="mailpn-password-input mailpn-position-relative">
        <input type="password" class="mailpn-input mailpn-width-100-percent" id="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>"
               value="" autocomplete="off"
               placeholder="<?php echo $is_set ? esc_attr__('•••••••• (saved, leave blank to keep)', 'mailpn') : esc_attr__('Enter the value', 'mailpn'); ?>" />
        <a href="#" class="mailpn-show-pass mailpn-cursor-pointer mailpn-tooltip" role="button" aria-pressed="false" title="<?php esc_attr_e('Show password', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Show password', 'mailpn'); ?>" data-mailpn-show-label="<?php esc_attr_e('Show password', 'mailpn'); ?>" data-mailpn-hide-label="<?php esc_attr_e('Hide password', 'mailpn'); ?>">
          <i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle" aria-hidden="true">visibility</i>
        </a>
      </div>
      <?php if ($is_set) : ?>
        <label class="mailpn-display-block mailpn-mt-10">
          <input type="checkbox" name="<?php echo esc_attr($name); ?>_clear" value="1" />
          <?php esc_html_e('Remove saved value', 'mailpn'); ?>
        </label>
      <?php endif; ?>
      <?php if ($description !== '') : ?>
        <p class="description"><?php echo esc_html($description); ?></p>
      <?php endif; ?>
    </div>
    <?php
  }

  private static function section_switch_field($name, $label, $checked, $description = '') {
    ?>
    <div class="mailpn-mb-20">
      <label class="mailpn-switch">
        <input type="checkbox" id="<?php echo esc_attr($name); ?>" name="<?php echo esc_attr($name); ?>" class="mailpn-checkbox mailpn-checkbox-switch" value="on" <?php checked($checked); ?> />
        <span class="mailpn-slider mailpn-round"></span>
      </label>
      <span class="mailpn-ml-10"><?php echo esc_html($label); ?></span>
      <?php if ($description !== '') : ?>
        <p class="description"><?php echo esc_html($description); ?></p>
      <?php endif; ?>
    </div>
    <?php
  }

  /**
   * Fields of the "Notification channels" section of the MailPN
   * settings page (1.0.164), rendered through the Forms class as
   * a custom field type.
   *
   * Same fields, names and rules as this class's own settings
   * page (render_settings_page()), writing to the same shared
   * option through store_integrations_from_values(): channel
   * switches and test mode, the MailPN sending extras (Telegram
   * default chat, WhatsApp template, SMS endpoint) and — only
   * while UsersPN does not manage the suite integrations — the
   * fallback credentials. Per-user preferences and destinations
   * are NOT duplicated here: they stay in UsersPN, and while
   * UsersPN manages the suite credentials this section only shows
   * their status, with a link to its settings.
   */
  public static function render_settings_section_fields() {
    $integrations = self::integrations();
    $channel_labels = [
      'email' => __('Email', 'mailpn'),
      'telegram' => __('Telegram', 'mailpn'),
      'whatsapp' => __('WhatsApp', 'mailpn'),
      'sms' => __('SMS', 'mailpn'),
    ];
    ?>
    <input type="hidden" name="mailpn_notifications_section_present" value="1" />
    <p><?php esc_html_e('PN suite plugins fire the pn_notification_event action for transactional notifications. Preferences are per channel and per event, and they live in one place only: the UsersPN profile popup and settings, kept in sync. MailPN respects that single source and only sends; preferences, consent and per-channel unsubscribes are checked when queueing and again before sending.', 'mailpn'); ?></p>
    <p><?php esc_html_e('Channel configuration for the whole suite lives here only since MailPN 1.0.228: credentials, channel switches and the per-plugin matrix below. Anything configured in the old UsersPN \u201cSuite integrations\u201d panel was copied here automatically; that panel no longer exists. Per-user preferences, destinations and consent stay in the UsersPN profile popup, which reads this same configuration.', 'mailpn'); ?></p>
    <div class="mailpn-mb-20">
      <?php foreach (self::CHANNELS as $channel) : ?>
        <p>
          <strong><?php echo esc_html($channel_labels[$channel]); ?>:</strong>
          <?php echo esc_html(!empty($integrations['notifications']['channels'][$channel]) ? __('Enabled', 'mailpn') : __('Disabled', 'mailpn')); ?>
          ·
          <?php echo esc_html(self::channel_configured($channel, $integrations) ? __('Configured', 'mailpn') : __('Not configured', 'mailpn')); ?>
        </p>
      <?php endforeach; ?>
    </div>

    <h3><?php esc_html_e('General', 'mailpn'); ?></h3>
    <?php
    self::section_switch_field(
      'mailpn_notifications_test_mode',
      __('Log notifications instead of sending them', 'mailpn'),
      !empty($integrations['notifications']['test_mode']),
      __('While test mode is on, no provider is contacted, email included. Every would-be send is recorded in the send log below with status "test".', 'mailpn')
    );
    ?>
    <?php // Channel switches (always editable here since 1.0.228). ?>
      <input type="hidden" name="mailpn_notifications_channels_present" value="1" />
      <p><strong><?php esc_html_e('Enabled channels', 'mailpn'); ?></strong></p>
      <?php
      foreach (self::CHANNELS as $channel) {
        self::section_switch_field(
          'mailpn_notifications_channel_' . $channel,
          $channel_labels[$channel],
          !empty($integrations['notifications']['channels'][$channel])
        );
      }
      ?>
      <p class="description"><?php esc_html_e('A disabled channel never sends, whatever the user preferences say. Email uses your existing MailPN sender, template and SMTP settings.', 'mailpn'); ?></p>

    <h3><?php esc_html_e('Telegram', 'mailpn'); ?></h3>
    <?php
    {
      self::section_secret_field(
        'mailpn_notifications_telegram_bot_token',
        __('Bot token', 'mailpn'),
        $integrations['telegram']['bot_token'] !== '',
        __('Create a bot with @BotFather and paste its token. Users must start a chat with the bot before it can message them.', 'mailpn')
      );
    }
    self::section_text_field(
      'mailpn_notifications_telegram_bot_username',
      __('Bot username (optional)', 'mailpn'),
      $integrations['telegram']['bot_username'],
      __('Shown to users so they know which bot to message first to get their chat ID, for example @MySiteBot.', 'mailpn')
    );
    self::section_text_field(
      'mailpn_notifications_telegram_default_chat_id',
      __('Default chat ID', 'mailpn'),
      $integrations['telegram']['default_chat_id'],
      __('Optional fallback chat (for example your admin chat or a group) used when a user has no Telegram destination of their own. A per-user chat ID always wins.', 'mailpn')
    );
    ?>

    <h3><?php esc_html_e('WhatsApp', 'mailpn'); ?></h3>
    <?php
    {
      self::section_secret_field(
        'mailpn_notifications_whatsapp_access_token',
        __('Access token', 'mailpn'),
        $integrations['whatsapp']['access_token'] !== '',
        __('Permanent token of your Meta app / WhatsApp Business account (WhatsApp Cloud API).', 'mailpn')
      );
      self::section_text_field(
        'mailpn_notifications_whatsapp_phone_number_id',
        __('Phone number ID', 'mailpn'),
        $integrations['whatsapp']['phone_number_id'],
        __('The phone number ID from Meta WhatsApp Manager (not the phone number itself).', 'mailpn')
      );
    }
    self::section_text_field(
      'mailpn_notifications_whatsapp_business_account_id',
      __('WhatsApp Business account ID (optional)', 'mailpn'),
      $integrations['whatsapp']['business_account_id'],
      __('From Meta for Developers, under WhatsApp &gt; API Setup. Digits only.', 'mailpn')
    );
    self::section_text_field(
      'mailpn_notifications_whatsapp_template_name',
      __('Approved template name', 'mailpn'),
      $integrations['whatsapp']['template_name'],
      __('Name of an approved message template. Required to start a conversation outside the 24-hour customer window; without it, free-form text is sent and only works inside that window.', 'mailpn')
    );
    self::section_text_field(
      'mailpn_notifications_whatsapp_template_language',
      __('Template language', 'mailpn'),
      $integrations['whatsapp']['template_language'],
      __('Language code of the approved template, for example en_US or es_ES.', 'mailpn'),
      'en_US'
    );
    self::section_text_field(
      'mailpn_notifications_whatsapp_template_parameters',
      __('Template parameters', 'mailpn'),
      $integrations['whatsapp']['template_parameters'],
      __('Comma-separated body parameters of the template, in order. Placeholders: {title}, {body}, {url}, {site_name}, {user_name}. Match them to the variables of your approved template.', 'mailpn'),
      '{title},{body}'
    );
    self::section_text_field(
      'mailpn_notifications_whatsapp_api_version',
      __('Graph API version', 'mailpn'),
      $integrations['whatsapp']['api_version'],
      __('Meta Graph API version used for the Cloud API endpoint.', 'mailpn'),
      'v21.0'
    );
    ?>

    <h3><?php esc_html_e('SMS', 'mailpn'); ?></h3>
    <?php
    {
      self::section_text_field(
        'mailpn_notifications_sms_account_sid',
        __('Account SID', 'mailpn'),
        $integrations['sms']['account_sid'],
        __('Twilio account SID (or the account id of your Twilio-compatible provider).', 'mailpn')
      );
      self::section_secret_field(
        'mailpn_notifications_sms_auth_token',
        __('Auth token', 'mailpn'),
        $integrations['sms']['auth_token'] !== '',
        __('Twilio auth token (or compatible provider token). Sent as HTTP Basic auth together with the account SID.', 'mailpn')
      );
      self::section_text_field(
        'mailpn_notifications_sms_from',
        __('From number or Messaging Service SID', 'mailpn'),
        $integrations['sms']['from'],
        __('Sender phone number in E.164 format, an alphanumeric sender ID where supported, or a Messaging Service SID starting with MG.', 'mailpn')
      );
    }
    self::section_text_field(
      'mailpn_notifications_sms_endpoint',
      __('Endpoint', 'mailpn'),
      $integrations['sms']['endpoint'],
      __('Leave blank for Twilio. For a Twilio-compatible provider, enter its Messages endpoint; {account_sid} is replaced with the configured account SID.', 'mailpn'),
      'https://api.twilio.com/2010-04-01/Accounts/{account_sid}/Messages.json'
    );
    ?>
    <h3><?php esc_html_e('Per-plugin access', 'mailpn'); ?></h3>
    <?php
    $matrix_raw = self::raw_integrations();
    $matrix = (isset($matrix_raw['plugins']) && is_array($matrix_raw['plugins'])) ? $matrix_raw['plugins'] : [];
    $matrix_catalog = (array) apply_filters('pn_notification_catalog', []);
    $matrix_plugins = array_keys($matrix_catalog);
    foreach (array_keys($matrix) as $matrix_slug) {
      if (!in_array($matrix_slug, $matrix_plugins, true)) {
        $matrix_plugins[] = $matrix_slug;
      }
    }
    if (!$matrix_plugins) {
      $matrix_plugins = ['pn-customers-manager', 'mailpn', 'pn-tasks-manager', 'pn-cookies-manager', 'pn-learning-manager', 'userspn', 'pn-suite-pro', 'pn-analytics'];
    }
    sort($matrix_plugins);
    ?>
    <p class="description"><?php esc_html_e('Which plugins may use each connected channel. Email is always available so transactional notices keep working; users still choose per event in their profile. Moved here from the retired UsersPN panel in 1.0.228.', 'mailpn'); ?></p>
    <input type="hidden" name="mailpn_notifications_matrix_present" value="1" />
    <input type="hidden" name="mailpn_notifications_matrix_plugins" value="<?php echo esc_attr(implode(',', $matrix_plugins)); ?>" />
    <table class="widefat striped">
      <thead>
        <tr>
          <th><?php esc_html_e('Plugin', 'mailpn'); ?></th>
          <th><?php esc_html_e('Telegram', 'mailpn'); ?></th>
          <th><?php esc_html_e('WhatsApp', 'mailpn'); ?></th>
          <th><?php esc_html_e('SMS', 'mailpn'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($matrix_plugins as $matrix_slug) : ?>
          <?php $matrix_label = isset($matrix_catalog[$matrix_slug]['label']) ? $matrix_catalog[$matrix_slug]['label'] : $matrix_slug; ?>
          <tr>
            <td><?php echo esc_html($matrix_label); ?></td>
            <?php foreach (['telegram', 'whatsapp', 'sms'] as $matrix_channel) : ?>
              <td>
                <input type="checkbox" name="mailpn_notifications_matrix[<?php echo esc_attr($matrix_slug); ?>][<?php echo esc_attr($matrix_channel); ?>]" value="1" <?php checked(!isset($matrix[$matrix_slug][$matrix_channel]) || !empty($matrix[$matrix_slug][$matrix_channel])); ?> aria-label="<?php echo esc_attr(sprintf(/* translators: 1: plugin name, 2: channel name. */ __('%1$s may use %2$s', 'mailpn'), $matrix_label, $channel_labels[$matrix_channel])); ?>" />
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h3><?php esc_html_e('Send a test to yourself', 'mailpn'); ?></h3>
    <p><?php esc_html_e('Queues a test notification for your own account on every enabled, configured channel, ignoring your per-event preferences but respecting consent, unsubscribes and test mode. Set your destinations and consent in the UsersPN profile popup first.', 'mailpn'); ?></p>
    <p>
      <button type="button" class="mailpn-btn mailpn-btn-mini" id="mailpn-notifications-send-test"><?php esc_html_e('Send test notification to me', 'mailpn'); ?></button>
      <span id="mailpn-notifications-send-test-result" role="status"></span>
    </p>
    <?php
    // The send log lived only on the retired standalone page
    // until 1.0.224; the section now renders it too (same table).
    self::render_log($channel_labels);
  }

  private static function render_log($channel_labels) {
    global $wpdb;
    $table = self::table_name();
    $counts = [];
    if (get_option(self::OPTION_DB_VERSION) === self::DB_VERSION) {
      $rows = $wpdb->get_results("SELECT status, COUNT(*) AS total FROM {$table} GROUP BY status"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name derived from $wpdb->prefix only.
      foreach ((array) $rows as $row) {
        $counts[$row->status] = intval($row->total);
      }
    }
    $status_labels = [
      'pending' => __('Pending', 'mailpn'),
      'sending' => __('Sending', 'mailpn'),
      'sent' => __('Sent', 'mailpn'),
      'failed' => __('Failed', 'mailpn'),
      'skipped' => __('Skipped', 'mailpn'),
      'test' => __('Test (not sent)', 'mailpn'),
    ];
    ?>
    <h2><?php esc_html_e('Send log', 'mailpn'); ?></h2>
    <p>
      <?php
      $summary = [];
      foreach ($status_labels as $status => $label) {
        $summary[] = $label . ': ' . (isset($counts[$status]) ? $counts[$status] : 0);
      }
      echo esc_html(implode(' · ', $summary));
      ?>
    </p>
    <p class="description"><?php esc_html_e('The log keeps no phone numbers, chat IDs or tokens: destinations are stored as hashes and provider errors as codes. Sent, skipped and test entries are deleted after 30 days.', 'mailpn'); ?></p>
    <?php
    $recent = [];
    if (get_option(self::OPTION_DB_VERSION) === self::DB_VERSION) {
      $recent = $wpdb->get_results("SELECT created_at, plugin, event, user_id, channel, status, attempts, last_error FROM {$table} ORDER BY id DESC LIMIT 20"); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name derived from $wpdb->prefix only.
    }
    if ($recent) :
      ?>
      <table class="widefat striped">
        <thead>
          <tr>
            <th><?php esc_html_e('Date', 'mailpn'); ?></th>
            <th><?php esc_html_e('Plugin / event', 'mailpn'); ?></th>
            <th><?php esc_html_e('User', 'mailpn'); ?></th>
            <th><?php esc_html_e('Channel', 'mailpn'); ?></th>
            <th><?php esc_html_e('Status', 'mailpn'); ?></th>
            <th><?php esc_html_e('Attempts', 'mailpn'); ?></th>
            <th><?php esc_html_e('Error code', 'mailpn'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $row) : ?>
            <tr>
              <td><?php echo esc_html($row->created_at); ?></td>
              <td><code><?php echo esc_html($row->plugin . ' / ' . $row->event); ?></code></td>
              <td><?php echo esc_html('#' . intval($row->user_id)); ?></td>
              <td><?php echo esc_html(isset($channel_labels[$row->channel]) ? $channel_labels[$row->channel] : $row->channel); ?></td>
              <td><?php echo esc_html(isset($status_labels[$row->status]) ? $status_labels[$row->status] : $row->status); ?></td>
              <td><?php echo esc_html(intval($row->attempts)); ?></td>
              <td><code><?php echo esc_html($row->last_error); ?></code></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php
    endif;
  }

  /**
   * Store the notification channel fields into the shared suite
   * option, from a values map with the mailpn_notifications_*
   * field names.
   *
   * Single write path since 1.0.164, shared by this class's own
   * settings page (admin_post, values from $_POST) and by the
   * "Notification channels" section of the MailPN settings page
   * (mailpn_form_save action, values from the options form), so
   * both screens write exactly the same data with the same rules:
   *
   * - A field absent from the map was not rendered (for example
   *   the fallback credentials while UsersPN manages them) and its
   *   stored value is preserved.
   * - Secrets (bot token, WhatsApp access token, SMS auth token)
   *   are kept verbatim (only trimmed), stored encrypted with
   *   MAILPN_Secrets, and an empty value keeps the saved one; the
   *   companion "<field>_clear" flag removes it.
   * - Checkboxes arrive as a non-empty value when on and as an
   *   empty value or not at all when off. The channel switches are
   *   only written when the mailpn_notifications_channels_present
   *   marker is in the map (it is only rendered when the switches
   *   are), and test mode is also mirrored to the
   *   mailpn_notifications_test_mode option.
   *
   * @param array $values Field name => unslashed string value.
   * @return string '' on success, 'sms_endpoint' when the SMS
   *                endpoint was rejected (the stored one is kept).
   */
  public static function store_integrations_from_values(array $values) {
    $raw = self::raw_integrations();
    foreach (['telegram', 'whatsapp', 'sms', 'notifications'] as $section) {
      if (!isset($raw[$section]) || !is_array($raw[$section])) {
        $raw[$section] = [];
      }
    }

    // Null when the field was not rendered (UsersPN manages it), so
    // saving never wipes the fallback values.
    $text = function ($field) use ($values) {
      return isset($values[$field]) && is_string($values[$field])
        ? sanitize_text_field($values[$field])
        : null;
    };
    $set_text = function (&$target, $field) use ($text) {
      $value = $text($field);
      if ($value !== null) {
        $target = $value;
      }
    };
    // Secrets are kept verbatim (only trimmed): text-field sanitisation
    // would silently alter some tokens. They are encrypted at rest below.
    $secret = function ($field) use ($values) {
      if (!empty($values[$field . '_clear'])) {
        return '';
      }
      $value = isset($values[$field]) && is_string($values[$field])
        ? trim($values[$field]) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Provider token kept verbatim, encrypted at rest, never logged or returned.
        : '';
      // Anti-mask guard (1.0.243): a value made only of mask glyphs
      // (bullets/asterisks, as a browser or password manager may submit
      // for a masked field) is not a credential — keep the stored one.
      if ($value !== '' && preg_match('/^[•*·.\s]+$/u', $value)) {
        return null;
      }
      return $value === '' ? null : $value;
    };

    $telegram_token = $secret('mailpn_notifications_telegram_bot_token');
    if ($telegram_token !== null) {
      $raw['telegram']['bot_token'] = $telegram_token === '' ? '' : self::encrypt($telegram_token);
    }
    $set_text($raw['telegram']['default_chat_id'], 'mailpn_notifications_telegram_default_chat_id');
    $set_text($raw['telegram']['bot_username'], 'mailpn_notifications_telegram_bot_username');

    $whatsapp_token = $secret('mailpn_notifications_whatsapp_access_token');
    if ($whatsapp_token !== null) {
      $raw['whatsapp']['access_token'] = $whatsapp_token === '' ? '' : self::encrypt($whatsapp_token);
    }
    $phone_number_id = $text('mailpn_notifications_whatsapp_phone_number_id');
    if ($phone_number_id !== null) {
      $raw['whatsapp']['phone_number_id'] = preg_replace('/\D+/', '', $phone_number_id);
    }
    $set_text($raw['whatsapp']['business_account_id'], 'mailpn_notifications_whatsapp_business_account_id');
    $set_text($raw['whatsapp']['template_name'], 'mailpn_notifications_whatsapp_template_name');
    $template_language = $text('mailpn_notifications_whatsapp_template_language');
    if ($template_language !== null) {
      $raw['whatsapp']['template_language'] = $template_language ?: 'en_US';
    }
    $template_parameters = $text('mailpn_notifications_whatsapp_template_parameters');
    if ($template_parameters !== null) {
      $raw['whatsapp']['template_parameters'] = $template_parameters ?: '{title},{body}';
    }
    $api_version = $text('mailpn_notifications_whatsapp_api_version');
    if ($api_version !== null) {
      $raw['whatsapp']['api_version'] = preg_match('/^v\d+\.\d+$/', $api_version) ? $api_version : 'v21.0';
    }

    $set_text($raw['sms']['account_sid'], 'mailpn_notifications_sms_account_sid');
    $sms_token = $secret('mailpn_notifications_sms_auth_token');
    if ($sms_token !== null) {
      $raw['sms']['auth_token'] = $sms_token === '' ? '' : self::encrypt($sms_token);
    }
    $set_text($raw['sms']['from'], 'mailpn_notifications_sms_from');

    $error = '';
    $endpoint = '';
    if (isset($values['mailpn_notifications_sms_endpoint']) && is_string($values['mailpn_notifications_sms_endpoint'])) {
      // Protect the {account_sid} placeholder from URL sanitisation.
      $endpoint = str_replace(
        'PN_ACCOUNT_SID_PLACEHOLDER',
        '{account_sid}',
        esc_url_raw(str_replace('{account_sid}', 'PN_ACCOUNT_SID_PLACEHOLDER', trim($values['mailpn_notifications_sms_endpoint'])))
      );
    }
    if ($endpoint !== '') {
      $scheme = wp_parse_url($endpoint, PHP_URL_SCHEME);
      $host = wp_parse_url($endpoint, PHP_URL_HOST);
      $is_local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
      if ($scheme !== 'https' && !($scheme === 'http' && $is_local)) {
        $endpoint = isset($raw['sms']['endpoint']) ? $raw['sms']['endpoint'] : '';
        $error = 'sms_endpoint';
      }
    }
    if (array_key_exists('mailpn_notifications_sms_endpoint', $values)) {
      $raw['sms']['endpoint'] = $endpoint;
    }

    // Per-plugin matrix (1.0.228): only the plugins rendered in the
    // section are rewritten, each channel explicitly on or off.
    if (isset($values['mailpn_notifications_matrix_present'])) {
      $matrix_slugs = array_filter(array_map('sanitize_key', explode(',', isset($values['mailpn_notifications_matrix_plugins']) && is_string($values['mailpn_notifications_matrix_plugins']) ? $values['mailpn_notifications_matrix_plugins'] : '')));
      $matrix_submitted = (isset($values['mailpn_notifications_matrix']) && is_array($values['mailpn_notifications_matrix'])) ? $values['mailpn_notifications_matrix'] : [];
      if (!isset($raw['plugins']) || !is_array($raw['plugins'])) {
        $raw['plugins'] = [];
      }
      foreach ($matrix_slugs as $matrix_slug) {
        foreach (['telegram', 'whatsapp', 'sms'] as $matrix_channel) {
          $raw['plugins'][$matrix_slug][$matrix_channel] = !empty($matrix_submitted[$matrix_slug][$matrix_channel]);
        }
      }
    }

    $test_mode = !empty($values['mailpn_notifications_test_mode']);
    $raw['notifications']['test_mode'] = $test_mode;
    if (array_key_exists('mailpn_notifications_channels_present', $values)) {
      $channels = [];
      foreach (self::CHANNELS as $channel) {
        $channels[$channel] = !empty($values['mailpn_notifications_channel_' . $channel]);
      }
      $raw['notifications']['channels'] = $channels;
    }

    update_option(self::OPTION_INTEGRATIONS, $raw);
    update_option(self::OPTION_TEST_MODE, $test_mode ? 'on' : 'off');

    return $error;
  }

  public static function save_settings() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_notifications_settings');

    $values = [];
    foreach ($_POST as $field => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_admin_referer() above.
      if (is_string($value)) {
        $values[$field] = wp_unslash($value); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized or kept verbatim (secrets) inside store_integrations_from_values().
      }
    }
    $error = self::store_integrations_from_values($values);

    $redirect = self::settings_url();
    if ($error !== '') {
      $redirect = add_query_arg('mailpn_notifications_error', $error, $redirect);
    }
    wp_safe_redirect($redirect);
    exit;
  }

  /**
   * Store the "Notification channels" section of the MailPN
   * settings page (1.0.164).
   *
   * The settings page saves through the generic options form
   * (mailpn_form_save with form type "option"), whose own loop
   * only writes allowlisted mailpn_* option keys: the
   * mailpn_notifications_* field names are not settings keys, so
   * they never become parallel options. This handler, fired by
   * the same action after that loop, feeds them to
   * store_integrations_from_values() when the section marker is
   * present, so the section writes the shared pn_suite_integrations
   * option with the exact same rules as this class's own page.
   * The endpoint validation error cannot be surfaced in the AJAX
   * response; as on the standalone page, an invalid endpoint is
   * rejected and the stored one is kept.
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!current_user_can('manage_options')) {
      return;
    }
    if (!array_key_exists('mailpn_notifications_section_present', $key_value)) {
      return;
    }
    self::store_integrations_from_values($key_value);
  }

  /**
   * Queue the "test notification to yourself" for the current
   * admin on every enabled, configured channel. Single code path
   * since 1.0.224, shared by the legacy admin-post handler and by
   * the settings section button (AJAX).
   *
   * @return int Number of channels the test was queued on.
   */
  public static function queue_test_notification() {
    $queued = self::notify(
      'mailpn',
      'test',
      get_current_user_id(),
      __('MailPN test notification', 'mailpn'),
      __('This is a test notification from MailPN. If you can read it, this channel is configured correctly.', 'mailpn'),
      self::settings_url(),
      true
    );
    $count = 0;
    foreach ((array) $queued as $id) {
      if ($id > 0) {
        $count++;
      }
    }
    return $count;
  }

  public static function send_test() {
    if (!current_user_can('manage_options')) {
      wp_die(esc_html__('You do not have permission to access this page.', 'mailpn'));
    }
    check_admin_referer('mailpn_notifications_test');
    $count = self::queue_test_notification();
    wp_safe_redirect(add_query_arg(
      ['mailpn_test_queued' => $count],
      self::settings_url()
    ));
    exit;
  }

  /** Settings section "Send a test to yourself" button (AJAX). */
  public static function ajax_send_test() {
    if (!current_user_can('manage_options')) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce'])
      ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_notifications_send_test')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }
    $count = self::queue_test_notification();
    wp_send_json_success([
      'count' => $count,
      'message' => sprintf(
        /* translators: %d: number of channels the test was queued on */
        __('Test notifications queued for %d channel(s). Check the send log below; in test mode nothing leaves this site.', 'mailpn'),
        $count
      ),
    ]);
  }
}
