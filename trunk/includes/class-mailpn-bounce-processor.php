<?php
/**
 * Automatic bounce processing.
 *
 * MailPN only sees the SMTP relay's answer at send time; the bounces
 * that matter for list hygiene arrive afterwards, as delivery status
 * notifications (DSN) in the mailbox that receives them. This feature
 * reads that mailbox over IMAP on a schedule, classifies every DSN
 * (hard 5.x.x / soft 4.x.x), feeds the suppression list with it
 * (MAILPN_Suppression::add() for hard bounces,
 * MAILPN_Suppression::record_soft_bounce() for soft ones, which
 * suppresses at the third strike) and keeps a persistent per-bounce
 * log (table mailpn_bounce_log) that powers the bounce rates shown
 * in the campaign status popup and in the Email Audit.
 *
 * Settings live in Settings → Email Security & Deliverability →
 * Bounce Processing (Automatic): mailpn_bounce_enabled ('on' by
 * default), mailpn_bounce_frequency (daily by default / weekly /
 * manual), mailpn_bounce_imap_host, mailpn_bounce_imap_port (993),
 * mailpn_bounce_imap_ssl (ssl / none), mailpn_bounce_imap_folder
 * (INBOX), mailpn_bounce_imap_username and
 * mailpn_bounce_imap_password. The password is a MailPN secret: it
 * is encrypted at rest by MAILPN_Secrets, and an anti-mask guard
 * (pre_update_option) makes sure an empty or masked submitted value
 * can never overwrite the stored one.
 *
 * Safety contract:
 * - Nothing here ever touches the send queue or a campaign. A failed
 *   run is logged and the next one retries; sending is unaffected.
 * - Only DSN messages are marked as read (\Seen). Normal mail in the
 *   mailbox is scanned past and left exactly as it was, and no
 *   message is ever deleted or moved.
 * - A persistent watermark (last processed IMAP UID, guarded by the
 *   mailbox UIDVALIDITY) makes sure a DSN is never processed twice;
 *   the log table also carries a unique key per (uidvalidity, uid,
 *   recipient) as a second line of defence.
 * - The first run against a mailbox generation never processes the
 *   backlog already sitting in the folder: it only fixes a counting
 *   baseline at the folder's current state (highest UID) and
 *   records a "baseline" run. Only DSNs arriving after that line
 *   are ever counted, so bounces applied by hand before the feature
 *   was configured cannot be double-counted. A UIDVALIDITY change
 *   fixes a fresh baseline the same way.
 * - When the mailbox is not configured, the scheduled run is inert:
 *   it records a "not configured" run and returns without errors.
 *
 * @link       padresenlanube.com/
 * @since      1.0.248
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Bounce_Processor {

  const CRON_HOOK = 'mailpn_bounce_process_cron';

  /** Schema version of the bounce log table. */
  const DB_VERSION = '1.0';

  /** Runs kept in the mailpn_bounce_runs option ring. */
  const RUNS_LIMIT = 12;

  /** Hard cap of messages handled per run, so a huge backlog drains
   *  over several runs instead of timing one out. */
  const MAX_MESSAGES_PER_RUN = 200;

  /** Soft time budget per run, in seconds. */
  const MAX_RUN_SECONDS = 50;

  /** Whether the log table has been ensured in this request. */
  private static $table_ready = false;

  /**
   * Register hooks. Called once from mailpn.php.
   */
  public static function register() {
    add_action(self::CRON_HOOK, [__CLASS__, 'run_scheduled']);
    add_filter('cron_schedules', [__CLASS__, 'cron_schedules']);
    add_action('init', [__CLASS__, 'maybe_schedule'], 30);
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);
    // Anti-mask guard for the mailbox password, at priority 5 so it
    // runs before MAILPN_Secrets encrypts the value (priority 10):
    // an empty or masked submission keeps the stored password.
    add_filter('pre_update_option_mailpn_bounce_imap_password', [__CLASS__, 'guard_password_value'], 5, 3);
  }

  /* ──────────────────────────────────
     Settings accessors
     ────────────────────────────────── */

  public static function is_enabled() {
    // Absent option = enabled: the feature is on by default, and
    // stays inert until the mailbox is configured.
    return get_option('mailpn_bounce_enabled', 'on') === 'on';
  }

  public static function frequency() {
    $frequency = (string) get_option('mailpn_bounce_frequency', 'daily');
    if (!in_array($frequency, ['daily', 'weekly', 'manual'], true)) {
      $frequency = 'daily';
    }
    return $frequency;
  }

  public static function frequency_label($frequency = null) {
    if ($frequency === null) {
      $frequency = self::frequency();
    }
    $labels = [
      'daily'  => __('Daily', 'mailpn'),
      'weekly' => __('Weekly', 'mailpn'),
      'manual' => __('Manual only', 'mailpn'),
    ];
    return isset($labels[$frequency]) ? $labels[$frequency] : $labels['daily'];
  }

  /**
   * The stored mailbox configuration. The password comes back
   * decrypted through the MAILPN_Secrets option filter.
   */
  public static function config() {
    $port = intval(get_option('mailpn_bounce_imap_port', 993));
    if ($port <= 0 || $port > 65535) {
      $port = 993;
    }
    $ssl = (string) get_option('mailpn_bounce_imap_ssl', 'ssl');
    if (!in_array($ssl, ['ssl', 'none'], true)) {
      $ssl = 'ssl';
    }
    $folder = trim((string) get_option('mailpn_bounce_imap_folder', 'INBOX'));
    if ($folder === '') {
      $folder = 'INBOX';
    }
    return [
      'host'     => trim((string) get_option('mailpn_bounce_imap_host', '')),
      'port'     => $port,
      'ssl'      => $ssl,
      'folder'   => $folder,
      'username' => trim((string) get_option('mailpn_bounce_imap_username', '')),
      'password' => (string) get_option('mailpn_bounce_imap_password', ''),
    ];
  }

  /** Configured = everything the IMAP login needs is present. */
  public static function is_configured() {
    $config = self::config();
    return $config['host'] !== '' && $config['username'] !== '' && $config['password'] !== '';
  }

  /**
   * The stored counting baseline: when it was fixed, at which UID
   * and for which mailbox generation (UIDVALIDITY). Null until the
   * first run after configuration fixes it. Bounces already in the
   * mailbox at that point are never processed; only later ones are.
   *
   * @since 1.0.249
   * @return array{time: int, uid: int, uidvalidity: int}|null
   */
  public static function baseline() {
    $baseline = get_option('mailpn_bounce_baseline', []);
    if (!is_array($baseline) || empty($baseline['time'])) {
      return null;
    }
    return [
      'time'        => intval($baseline['time']),
      'uid'         => isset($baseline['uid']) ? intval($baseline['uid']) : 0,
      'uidvalidity' => isset($baseline['uidvalidity']) ? intval($baseline['uidvalidity']) : 0,
    ];
  }

  /**
   * Anti-mask guard: an empty value or a run of mask bullets/stars
   * is a form artefact, not a new password — keep the stored one.
   * Runs as a pre_update_option filter before the encryption filter.
   *
   * @param mixed  $value     Submitted value.
   * @param mixed  $old_value Stored (encrypted) value.
   * @param string $option    Option name.
   * @return mixed
   */
  public static function guard_password_value($value, $old_value, $option) {
    if (!is_string($value)) {
      return $value;
    }
    if ($value === '' || preg_match('/^[•*.\s]+$/u', $value)) {
      return $old_value;
    }
    return $value;
  }

  /**
   * After the settings form saves: verify a freshly submitted
   * password round-trips byte for byte (stored value read back
   * through the decrypt filter must equal what was submitted), and
   * reprogram the schedule to the saved settings.
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    $touched = false;
    foreach (['mailpn_bounce_enabled', 'mailpn_bounce_frequency', 'mailpn_bounce_imap_host', 'mailpn_bounce_imap_port', 'mailpn_bounce_imap_ssl', 'mailpn_bounce_imap_folder', 'mailpn_bounce_imap_username'] as $key) {
      if (array_key_exists($key, $key_value)) {
        $touched = true;
        break;
      }
    }
    if (array_key_exists('mailpn_bounce_imap_password', $key_value)) {
      $touched = true;
      $submitted = $key_value['mailpn_bounce_imap_password'];
      if (is_string($submitted) && $submitted !== '' && !preg_match('/^[•*.\s]+$/u', $submitted)) {
        // Byte-for-byte proof that the secret was stored as typed.
        $stored = (string) get_option('mailpn_bounce_imap_password', '');
        update_option('mailpn_bounce_password_check', [
          'status' => ($stored === $submitted) ? 'ok' : 'mismatch',
          'time'   => time(),
        ]);
      }
    }
    if ($touched) {
      self::reschedule();
    }
  }

  /* ──────────────────────────────────
     Scheduling
     ────────────────────────────────── */

  public static function cron_schedules($schedules) {
    // 'daily' and 'weekly' are core recurrences; nothing to add.
    return $schedules;
  }

  private static function recurrence_for($frequency) {
    return $frequency === 'weekly' ? 'weekly' : 'daily';
  }

  private static function interval_seconds($frequency) {
    return $frequency === 'weekly' ? WEEK_IN_SECONDS : DAY_IN_SECONDS;
  }

  /**
   * (Re)program the WP-Cron event from the stored settings. Clears
   * any existing event first, so saving the settings never
   * duplicates it.
   */
  public static function reschedule() {
    wp_clear_scheduled_hook(self::CRON_HOOK);

    if (!self::is_enabled()) {
      return;
    }
    if (self::frequency() === 'manual') {
      return;
    }
    wp_schedule_event(time() + self::interval_seconds(self::frequency()), self::recurrence_for(self::frequency()), self::CRON_HOOK);
  }

  /**
   * Self-healing schedule check on init, same pattern as the spam
   * scan: after a file-copy deploy (no activation hook) the event
   * appears on its own, and a stale event is corrected.
   */
  public static function maybe_schedule() {
    if (!is_admin() && !wp_doing_cron()) {
      return;
    }

    $next = wp_next_scheduled(self::CRON_HOOK);

    if (!self::is_enabled() || self::frequency() === 'manual') {
      if ($next) {
        wp_clear_scheduled_hook(self::CRON_HOOK);
      }
      return;
    }

    if (!$next) {
      wp_schedule_event(time() + self::interval_seconds(self::frequency()), self::recurrence_for(self::frequency()), self::CRON_HOOK);
    }
  }

  public static function next_scheduled() {
    $next = wp_next_scheduled(self::CRON_HOOK);
    return $next ? intval($next) : 0;
  }

  /* ──────────────────────────────────
     Bounce log table
     ────────────────────────────────── */

  public static function table_name() {
    global $wpdb;
    return $wpdb->prefix . 'mailpn_bounce_log';
  }

  public static function maybe_create_table() {
    if (self::$table_ready) {
      return;
    }
    if (get_option('mailpn_bounce_log_db_version', '') === self::DB_VERSION) {
      self::$table_ready = true;
      return;
    }
    global $wpdb;
    $table = self::table_name();
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
      id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
      email VARCHAR(191) NOT NULL,
      email_hash CHAR(64) NOT NULL,
      campaign_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
      bounce_type VARCHAR(8) NOT NULL DEFAULT 'hard',
      status_code VARCHAR(16) NOT NULL DEFAULT '',
      diagnostic VARCHAR(255) NOT NULL DEFAULT '',
      imap_uid BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
      uidvalidity BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
      bounce_date DATETIME NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY  (id),
      UNIQUE KEY dsn_message (uidvalidity, imap_uid, email_hash),
      KEY campaign_id (campaign_id),
      KEY bounce_date (bounce_date),
      KEY bounce_type (bounce_type)
    ) {$charset_collate};";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    update_option('mailpn_bounce_log_db_version', self::DB_VERSION);
    self::$table_ready = true;
  }

  private static function ensure_table() {
    if (!self::$table_ready) {
      self::maybe_create_table();
    }
  }

  /**
   * Whether this exact DSN recipient was already logged (the
   * watermark normally prevents reaching this twice; the unique
   * key check is the second line of defence).
   */
  private static function already_logged($uidvalidity, $imap_uid, $email_hash) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $found = $wpdb->get_var($wpdb->prepare(
      'SELECT id FROM ' . self::table_name() . ' WHERE uidvalidity = %d AND imap_uid = %d AND email_hash = %s', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      intval($uidvalidity),
      intval($imap_uid),
      $email_hash
    ));
    return !empty($found);
  }

  /**
   * Store one bounce in the log. Returns the new row ID, or 0 when
   * the bounce was already logged (duplicate DSN) or invalid.
   */
  private static function log_bounce($email, $bounce_type, $status_code, $diagnostic, $campaign_id, $imap_uid, $uidvalidity, $bounce_ts) {
    $email = strtolower(trim(sanitize_email($email)));
    if (!is_email($email)) {
      return 0;
    }
    self::ensure_table();
    $email_hash = hash('sha256', $email);
    if (self::already_logged($uidvalidity, $imap_uid, $email_hash)) {
      return 0;
    }
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $inserted = $wpdb->insert(
      self::table_name(),
      [
        'email'       => $email,
        'email_hash'  => $email_hash,
        'campaign_id' => max(0, intval($campaign_id)),
        'bounce_type' => $bounce_type === 'soft' ? 'soft' : 'hard',
        'status_code' => mb_substr((string) $status_code, 0, 16),
        'diagnostic'  => mb_substr((string) $diagnostic, 0, 255),
        'imap_uid'    => max(0, intval($imap_uid)),
        'uidvalidity' => max(0, intval($uidvalidity)),
        'bounce_date' => date_i18n('Y-m-d H:i:s', intval($bounce_ts) > 0 ? intval($bounce_ts) : time()),
        'created_at'  => current_time('mysql'),
      ],
      ['%s', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s']
    );
    return $inserted ? intval($wpdb->insert_id) : 0;
  }

  /* ──────────────────────────────────
     Rates and recent bounces (display)
     ────────────────────────────────── */

  /**
   * Bounce rates over a window of days: sends accepted by the relay
   * (mailpn_rec records with a successful result, the same basis
   * the spam scan uses) versus the bounces in the log whose DSN
   * date falls in the window.
   *
   * @return array{sent: int, hard: int, soft: int, total: int,
   *               hard_rate: float, soft_rate: float,
   *               bounce_rate: float, window_days: int}
   */
  public static function rates($days = 30) {
    self::ensure_table();
    global $wpdb;
    $days = max(1, intval($days));
    $since = date_i18n('Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS);

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $sent = intval($wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->posts} p
       INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_mail_result'
       WHERE p.post_type = 'mailpn_rec' AND pm.meta_value = '1' AND p.post_date >= %s",
      $since
    )));

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rows = $wpdb->get_results($wpdb->prepare(
      'SELECT bounce_type, COUNT(*) AS total FROM ' . self::table_name() . ' WHERE bounce_date >= %s GROUP BY bounce_type', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $since
    ));
    $hard = 0;
    $soft = 0;
    if (is_array($rows)) {
      foreach ($rows as $row) {
        if ($row->bounce_type === 'soft') {
          $soft = intval($row->total);
        } else {
          $hard = intval($row->total);
        }
      }
    }

    $total = $hard + $soft;
    return [
      'sent'        => $sent,
      'hard'        => $hard,
      'soft'        => $soft,
      'total'       => $total,
      'hard_rate'   => $sent > 0 ? round($hard / $sent * 100, 2) : 0.0,
      'soft_rate'   => $sent > 0 ? round($soft / $sent * 100, 2) : 0.0,
      'bounce_rate' => $sent > 0 ? round($total / $sent * 100, 2) : 0.0,
      'window_days' => $days,
    ];
  }

  /**
   * Bounce figures for one campaign (mailpn_mail post ID): sends
   * are its mailpn_rec records, bounces are the log rows attributed
   * to it. Bounces that could not be attributed are not counted
   * here; they stay unattributed in the log.
   *
   * @return array{sent: int, hard: int, soft: int, total: int,
   *               bounce_rate: float}
   */
  public static function campaign_rates($mail_id) {
    self::ensure_table();
    global $wpdb;
    $mail_id = intval($mail_id);

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $sent = intval($wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->posts} p
       INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_mail_id'
       INNER JOIN {$wpdb->postmeta} pmr ON pmr.post_id = p.ID AND pmr.meta_key = 'mailpn_rec_mail_result'
       WHERE p.post_type = 'mailpn_rec' AND pm.meta_value = %s AND pmr.meta_value = '1'",
      (string) $mail_id
    )));

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rows = $wpdb->get_results($wpdb->prepare(
      'SELECT bounce_type, COUNT(*) AS total FROM ' . self::table_name() . ' WHERE campaign_id = %d GROUP BY bounce_type', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $mail_id
    ));
    $hard = 0;
    $soft = 0;
    if (is_array($rows)) {
      foreach ($rows as $row) {
        if ($row->bounce_type === 'soft') {
          $soft = intval($row->total);
        } else {
          $hard = intval($row->total);
        }
      }
    }
    $total = $hard + $soft;
    return [
      'sent'        => $sent,
      'hard'        => $hard,
      'soft'        => $soft,
      'total'       => $total,
      'bounce_rate' => $sent > 0 ? round($total / $sent * 100, 2) : 0.0,
    ];
  }

  /** Newest logged bounces, for the settings panel. */
  public static function recent_bounces($limit = 10) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rows = $wpdb->get_results($wpdb->prepare(
      'SELECT * FROM ' . self::table_name() . ' ORDER BY id DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      max(1, intval($limit))
    ));
    return is_array($rows) ? $rows : [];
  }

  /** Total bounces ever logged. */
  public static function count_logged() {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    return intval($wpdb->get_var('SELECT COUNT(*) FROM ' . self::table_name()));
  }

  /* ──────────────────────────────────
     IMAP transport
     ────────────────────────────────── */

  private static function mailbox_string($config) {
    $flags = $config['ssl'] === 'ssl' ? '/imap/ssl' : '/imap/notls';
    return '{' . $config['host'] . ':' . $config['port'] . $flags . '}' . $config['folder'];
  }

  /**
   * Open the configured mailbox. Returns the IMAP stream/connection
   * or null; the failure reason is written to $error (never includes
   * the password).
   */
  private static function connect(&$error) {
    $error = '';
    if (!function_exists('imap_open')) {
      $error = 'imap_extension_missing';
      return null;
    }
    $config = self::config();
    // Keep c-client warnings out of the output; they are read back
    // through imap_errors() instead.
    $stream = @imap_open(self::mailbox_string($config), $config['username'], $config['password'], 0, 1);
    if (!$stream) {
      $errors = imap_errors();
      $last = is_array($errors) && !empty($errors) ? (string) end($errors) : 'connection_failed';
      $error = mb_substr(trim($last), 0, 200);
      imap_alerts();
      return null;
    }
    return $stream;
  }

  /**
   * "Test connection" button: validates the login and the folder
   * without processing a single message.
   *
   * @return array{ok: bool, message: string, messages: int}
   */
  public static function test_connection() {
    if (!self::is_configured()) {
      return ['ok' => false, 'message' => __('The mailbox is not configured yet: server, mailbox address and password are all required.', 'mailpn'), 'messages' => 0];
    }
    $error = '';
    $stream = self::connect($error);
    if (!$stream) {
      if ($error === 'imap_extension_missing') {
        return ['ok' => false, 'message' => __('The PHP IMAP extension is not available on this server, so the bounce mailbox cannot be read.', 'mailpn'), 'messages' => 0];
      }
      return ['ok' => false, 'message' => sprintf(/* translators: %s: IMAP error message */ __('Connection failed: %s', 'mailpn'), $error), 'messages' => 0];
    }
    $check = imap_check($stream);
    $messages = $check ? intval($check->Nmsgs) : 0;
    imap_close($stream);
    return [
      'ok' => true,
      /* translators: %d: messages in the folder */
      'message' => sprintf(__('Connection OK. The folder holds %d message(s). Nothing was processed.', 'mailpn'), $messages),
      'messages' => $messages,
    ];
  }

  /* ──────────────────────────────────
     DSN parsing
     ────────────────────────────────── */

  /**
   * Whether a message looks like a delivery status notification:
   * a multipart/report structure, a delivery-status part, or the
   * classic daemon sender / subject lines.
   */
  private static function looks_like_dsn($headers_text, $structure) {
    if (self::find_delivery_status_part($structure) !== null) {
      return true;
    }
    if (preg_match('/^Content-Type:\s*multipart\/report;[^\n]*report-type="?delivery-status"?/mi', $headers_text)) {
      return true;
    }
    if (preg_match('/^(From|Sender):.*(mailer-daemon|postmaster|mail delivery|delivery subsystem)/mi', $headers_text)) {
      return true;
    }
    if (preg_match('/^Subject:.*(undeliver|delivery (status|failure|notification)|mail delivery failed|failure notice|returned to sender|delivery has failed|delivery incomplete)/mi', $headers_text)) {
      return true;
    }
    return false;
  }

  /**
   * Walk a MIME structure (imap_fetchstructure) and return the
   * section number of the message/delivery-status part, or null.
   */
  private static function find_delivery_status_part($structure, $prefix = '') {
    if (!is_object($structure)) {
      return null;
    }
    $subtype = isset($structure->subtype) ? strtoupper((string) $structure->subtype) : '';
    $type = isset($structure->type) ? intval($structure->type) : 0;
    // c-client type 2 is "message"; delivery-status parts also show
    // up as type 1 with the DELIVERY-STATUS subtype on some servers.
    if ($subtype === 'DELIVERY-STATUS' && ($type === 2 || $type === 1)) {
      return $prefix === '' ? '1' : $prefix;
    }
    if (!empty($structure->parts) && is_array($structure->parts)) {
      foreach ($structure->parts as $index => $part) {
        $section = ($prefix === '' ? '' : $prefix . '.') . ($index + 1);
        $found = self::find_delivery_status_part($part, $section);
        if ($found !== null) {
          return $found;
        }
      }
    }
    return null;
  }

  /** Decode one MIME part body according to its transfer encoding. */
  private static function decode_part($raw, $encoding) {
    switch (intval($encoding)) {
      case 3: // BASE64
        $decoded = imap_base64((string) $raw);
        return $decoded === false ? (string) $raw : $decoded;
      case 4: // QUOTED-PRINTABLE
        $decoded = imap_qprint((string) $raw);
        return $decoded === false ? (string) $raw : $decoded;
      default:
        return (string) $raw;
    }
  }

  /** Encoding of one MIME section, from the structure tree. */
  private static function part_encoding($structure, $section) {
    if (!is_object($structure) || $section === '') {
      return 0;
    }
    $node = $structure;
    foreach (explode('.', $section) as $step) {
      $index = intval($step) - 1;
      if (isset($node->parts) && is_array($node->parts) && isset($node->parts[$index])) {
        $node = $node->parts[$index];
      } elseif ($step !== '1') {
        return 0;
      }
    }
    return isset($node->encoding) ? intval($node->encoding) : 0;
  }

  /**
   * Parse delivery-status blocks out of a text: one entry per
   * failed recipient, as ['email' => ..., 'status' => '5.1.1',
   * 'diagnostic' => '...']. Blocks without a parseable recipient
   * or status are skipped.
   */
  public static function parse_delivery_status($text) {
    $results = [];
    $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
    // Unfold continuation lines (RFC 5322 folding).
    $text = preg_replace('/\n[ \t]+/', ' ', $text);

    $blocks = preg_split('/\n[ \t]*\n/', $text);
    if (!is_array($blocks)) {
      return $results;
    }
    foreach ($blocks as $block) {
      if (stripos($block, 'Recipient') === false && stripos($block, 'Status:') === false) {
        continue;
      }
      $email = '';
      if (preg_match('/Final-Recipient:\s*(?:rfc822|x-actual-recipient)?\s*;?\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i', $block, $m)) {
        $email = $m[1];
      } elseif (preg_match('/Original-Recipient:\s*(?:rfc822)?\s*;?\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i', $block, $m)) {
        $email = $m[1];
      }
      $status = '';
      if (preg_match('/^Status:\s*([245]\.\d{1,3}\.\d{1,3})/mi', $block, $m)) {
        $status = $m[1];
      }
      $diagnostic = '';
      if (preg_match('/^Diagnostic-Code:\s*(?:smtp\s*;\s*)?(.+)$/mi', $block, $m)) {
        $diagnostic = trim($m[1]);
        if ($status === '' && preg_match('/\b([245]\d{2})\b/', $diagnostic, $dm)) {
          $status = self::status_from_smtp_code($dm[1]);
        }
        if ($status === '' && preg_match('/\b([245]\.\d{1,3}\.\d{1,3})\b/', $diagnostic, $dm)) {
          $status = $dm[1];
        }
      }
      if ($email !== '' && $status !== '') {
        $results[] = ['email' => $email, 'status' => $status, 'diagnostic' => $diagnostic];
      }
    }
    return $results;
  }

  /**
   * Fallbacks for DSNs without a machine-readable delivery-status
   * part (plain-text daemon notices): well-known phrasings plus an
   * SMTP/enhanced code anywhere in the text.
   */
  public static function parse_plain_bounce($text, $original_to = '') {
    $text = (string) $text;
    $email = '';
    $patterns = [
      '/delivery to the following recipient failed permanently:\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i',
      '/the following address(?:es)? failed:\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i',
      '/could not be delivered to:\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i',
      '/delivery failed:\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/i',
    ];
    foreach ($patterns as $pattern) {
      if (preg_match($pattern, $text, $m)) {
        $email = $m[1];
        break;
      }
    }
    if ($email === '' && $original_to !== '' && is_email($original_to)) {
      // Many simple bounces quote the failed address only in the
      // attached original headers; the caller passes the address
      // found there as a last resort.
      $email = $original_to;
    }
    if ($email === '') {
      return [];
    }
    $status = '';
    if (preg_match('/\b([245]\.\d{1,3}\.\d{1,3})\b/', $text, $m)) {
      $status = $m[1];
    } elseif (preg_match('/\b(421|450|451|452|550|551|552|553|554)\b/', $text, $m)) {
      $status = self::status_from_smtp_code($m[1]);
    }
    if ($status === '') {
      return [];
    }
    $diagnostic = '';
    if (preg_match('/^Diagnostic-Code:\s*(?:smtp\s*;\s*)?(.+)$/mi', $text, $m)) {
      $diagnostic = trim($m[1]);
    }
    return [['email' => $email, 'status' => $status, 'diagnostic' => $diagnostic]];
  }

  /** Map a bare SMTP reply code to an enhanced status class. */
  private static function status_from_smtp_code($code) {
    $map = [
      '421' => '4.7.0', '450' => '4.0.0', '451' => '4.0.0', '452' => '4.2.2',
      '550' => '5.0.0', '551' => '5.1.1', '552' => '5.2.2', '553' => '5.1.3', '554' => '5.0.0',
    ];
    $code = (string) $code;
    return isset($map[$code]) ? $map[$code] : ($code[0] === '5' ? '5.0.0' : '4.0.0');
  }

  /**
   * Full parse of one message: try the delivery-status part first,
   * then the block parser over the whole body, then the plain-text
   * fallbacks. Returns the parse_delivery_status() shape.
   */
  public static function parse_message($headers_text, $structure, $body_text, $status_part_text) {
    $parsed = [];
    if ($status_part_text !== '') {
      $parsed = self::parse_delivery_status($status_part_text);
    }
    if (empty($parsed) && $body_text !== '') {
      $parsed = self::parse_delivery_status($body_text);
    }
    if (empty($parsed)) {
      // Last resort: an address in the embedded original headers
      // (To: of the message/rfc822 part) plus a code in the text.
      $original_to = '';
      if (preg_match('/^To:\s*<?([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})>?/mi', (string) $body_text, $m)) {
        $original_to = $m[1];
      }
      $parsed = self::parse_plain_bounce($body_text . "\n" . $headers_text, $original_to);
    }
    return is_array($parsed) ? $parsed : [];
  }

  /**
   * Attribute a bounce to a campaign: the most recent accepted
   * sending record for that address at or before the bounce. When
   * no record matches, the bounce stays unattributed (0) — the
   * attribution is never invented.
   */
  public static function find_campaign_id($email, $bounce_ts) {
    global $wpdb;
    $email = strtolower(trim(sanitize_email($email)));
    if (!is_email($email)) {
      return 0;
    }
    $until = date_i18n('Y-m-d H:i:s', intval($bounce_ts) + HOUR_IN_SECONDS);
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rec_id = $wpdb->get_var($wpdb->prepare(
      "SELECT p.ID FROM {$wpdb->posts} p
       INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_to_email'
       WHERE p.post_type = 'mailpn_rec' AND LOWER(pm.meta_value) = %s AND p.post_date <= %s
       ORDER BY p.post_date DESC, p.ID DESC LIMIT 1",
      $email,
      $until
    ));
    if (!$rec_id) {
      // Records whose recipient is stored as a user ID.
      // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
      $rec_id = $wpdb->get_var($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_to'
         INNER JOIN {$wpdb->users} u ON u.ID = CAST(pm.meta_value AS UNSIGNED)
         WHERE p.post_type = 'mailpn_rec' AND LOWER(u.user_email) = %s AND p.post_date <= %s
         ORDER BY p.post_date DESC, p.ID DESC LIMIT 1",
        $email,
        $until
      ));
    }
    if (!$rec_id) {
      return 0;
    }
    return intval(get_post_meta(intval($rec_id), 'mailpn_rec_mail_id', true));
  }

  /* ──────────────────────────────────
     Processing run
     ────────────────────────────────── */

  public static function run_scheduled() {
    if (!self::is_enabled()) {
      return;
    }
    self::run_process('cron');
  }

  /**
   * One processing pass over the bounce mailbox. Never throws and
   * never touches the send queue or any campaign: every failure is
   * captured in the returned (and stored) run result.
   *
   * @param string $source 'cron' or 'manual'.
   * @return array Run result with tallies.
   */
  public static function run_process($source = 'cron') {
    $started = microtime(true);
    $run = [
      'time'      => time(),
      'source'    => $source === 'manual' ? 'manual' : 'cron',
      'status'    => 'ok',
      'scanned'   => 0,
      'dsn'       => 0,
      'hard'      => 0,
      'soft'      => 0,
      'ignored'   => 0,
      'unparsed'  => 0,
      'remaining' => 0,
      'baseline_uid' => 0,
      'message'   => '',
    ];

    try {
      if (!self::is_configured()) {
        $run['status'] = 'not_configured';
        $run['message'] = __('Bounce mailbox not configured: the scheduled processing stays inert until the server, mailbox and password are saved in the settings.', 'mailpn');
        self::store_run($run);
        return $run;
      }

      $error = '';
      $stream = self::connect($error);
      if (!$stream) {
        $run['status'] = 'error';
        $run['message'] = $error === 'imap_extension_missing'
          ? __('The PHP IMAP extension is not available on this server.', 'mailpn')
          : sprintf(/* translators: %s: IMAP error message */ __('IMAP connection failed: %s', 'mailpn'), $error);
        self::store_run($run);
        return $run;
      }

      $config = self::config();
      $status = imap_status($stream, self::mailbox_string($config), SA_ALL);
      $uidvalidity = ($status && isset($status->uidvalidity)) ? intval($status->uidvalidity) : 0;
      $stored_validity = intval(get_option('mailpn_bounce_uidvalidity', 0));
      $watermark = intval(get_option('mailpn_bounce_last_uid', 0));
      if ($uidvalidity > 0 && $stored_validity !== $uidvalidity) {
        update_option('mailpn_bounce_uidvalidity', $uidvalidity);
      }

      $all_uids = imap_search($stream, 'ALL', SE_UID);
      if (!is_array($all_uids)) {
        $all_uids = [];
      }

      // Baseline (since 1.0.249): the first run against a mailbox
      // generation does not process the backlog already sitting in
      // the folder. It fixes the watermark at the folder's current
      // state (the highest UID present; UIDNEXT - 1 when the
      // folder is empty), stores the baseline and records a
      // "baseline" run; only DSNs arriving afterwards are ever
      // processed. A change of UIDVALIDITY (a new mailbox
      // generation) fixes a fresh baseline the same way, instead
      // of re-reading the folder.
      $baseline = self::baseline();
      if ($baseline === null || ($uidvalidity > 0 && $baseline['uidvalidity'] !== $uidvalidity)) {
        $highest = 0;
        foreach ($all_uids as $uid) {
          $highest = max($highest, intval($uid));
        }
        if ($highest === 0 && $status && isset($status->uidnext)) {
          $highest = max(0, intval($status->uidnext) - 1);
        }
        update_option('mailpn_bounce_baseline', [
          'time'        => time(),
          'uid'         => $highest,
          'uidvalidity' => $uidvalidity,
        ]);
        update_option('mailpn_bounce_last_uid', $highest);
        $run['status'] = 'baseline';
        $run['baseline_uid'] = $highest;
        $run['message'] = sprintf(
          /* translators: %d: message UID at which the counting baseline was fixed */
          __('Baseline fixed at message UID %d: nothing was processed. Only bounces arriving from now on will be counted.', 'mailpn'),
          $highest
        );
        imap_close($stream);
        self::store_run($run);
        return $run;
      }
      // The watermark can never sit below the baseline.
      $watermark = max($watermark, $baseline['uid']);

      $pending = [];
      foreach ($all_uids as $uid) {
        if (intval($uid) > $watermark) {
          $pending[] = intval($uid);
        }
      }
      sort($pending);
      $run['remaining'] = max(0, count($pending) - self::MAX_MESSAGES_PER_RUN);

      $processed_up_to = $watermark;
      foreach ($pending as $uid) {
        if ($run['scanned'] >= self::MAX_MESSAGES_PER_RUN) {
          break;
        }
        if ((microtime(true) - $started) > self::MAX_RUN_SECONDS) {
          $run['remaining'] = count($pending) - $run['scanned'];
          break;
        }
        $run['scanned']++;
        self::process_message($stream, $uid, $uidvalidity, $config, $run);
        // The message has been fully handled (DSN or not): the
        // watermark may advance past it. DSNs were marked \Seen
        // inside process_message(); normal mail is left untouched.
        $processed_up_to = $uid;
      }

      if ($processed_up_to !== $watermark) {
        update_option('mailpn_bounce_last_uid', $processed_up_to);
      }
      imap_close($stream);

      if ($run['status'] === 'ok' && $run['dsn'] === 0 && $run['scanned'] > 0) {
        $run['message'] = __('No new delivery notifications found.', 'mailpn');
      }
    } catch (Throwable $e) {
      $run['status'] = 'error';
      $run['message'] = mb_substr($e->getMessage(), 0, 200);
      if (isset($stream) && $stream) {
        @imap_close($stream);
      }
    }

    self::store_run($run);
    return $run;
  }

  /**
   * Handle one mailbox message inside a run: classify it, and for
   * DSNs parse, log, suppress and mark as read. Tallies accumulate
   * in $run. A failure on one message never aborts the run.
   */
  private static function process_message($stream, $uid, $uidvalidity, $config, &$run) {
    try {
      $headers_text = (string) imap_fetchheader($stream, $uid, FT_UID);
      $structure = imap_fetchstructure($stream, $uid, FT_UID);

      if (!self::looks_like_dsn($headers_text, $structure)) {
        return; // Normal mail: scanned past, left exactly as it was.
      }
      $run['dsn']++;

      $status_part_text = '';
      $section = self::find_delivery_status_part($structure);
      if ($section !== null) {
        $raw = imap_fetchbody($stream, $uid, $section, FT_UID);
        $status_part_text = self::decode_part($raw === false ? '' : $raw, self::part_encoding($structure, $section));
      }
      $body = imap_body($stream, $uid, FT_UID);
      $body_text = $body === false ? '' : (string) $body;

      $parsed = self::parse_message($headers_text, $structure, $body_text, $status_part_text);

      $overview = imap_fetch_overview($stream, (string) $uid, FT_UID);
      $bounce_ts = (!empty($overview) && isset($overview[0]->udate)) ? intval($overview[0]->udate) : time();

      if (empty($parsed)) {
        $run['unparsed']++;
      } else {
        foreach ($parsed as $entry) {
          $status = (string) $entry['status'];
          $class = $status !== '' ? $status[0] : '';
          if ($class === '2') {
            $run['ignored']++;
            continue;
          }
          if ($class !== '5' && $class !== '4') {
            $run['unparsed']++;
            continue;
          }
          $bounce_type = $class === '5' ? 'hard' : 'soft';
          $campaign_id = self::find_campaign_id($entry['email'], $bounce_ts);
          $logged = self::log_bounce($entry['email'], $bounce_type, $status, $entry['diagnostic'], $campaign_id, $uid, $uidvalidity, $bounce_ts);
          if ($logged > 0) {
            // Only feed the suppression list for bounces that were
            // actually recorded now: a duplicate DSN must not
            // count twice towards the soft-bounce limit either.
            if ($bounce_type === 'hard') {
              MAILPN_Suppression::add($entry['email'], 'hard_bounce', 'imap-bounce');
              $run['hard']++;
            } else {
              MAILPN_Suppression::record_soft_bounce($entry['email'], 'imap-bounce');
              $run['soft']++;
            }
          }
        }
      }

      // DSNs are marked as read once processed; they are never
      // deleted or moved.
      imap_setflag_full($stream, (string) $uid, '\\Seen', ST_UID);
    } catch (Throwable $e) {
      $run['unparsed']++;
    }
  }

  /** Keep the last run and a small ring of recent runs. */
  private static function store_run($run) {
    update_option('mailpn_bounce_last_run', $run);
    $runs = get_option('mailpn_bounce_runs', []);
    if (!is_array($runs)) {
      $runs = [];
    }
    array_unshift($runs, $run);
    update_option('mailpn_bounce_runs', array_slice($runs, 0, self::RUNS_LIMIT));
  }

  public static function last_run() {
    $run = get_option('mailpn_bounce_last_run', []);
    return is_array($run) && !empty($run) ? $run : null;
  }

  /* ──────────────────────────────────
     Settings panel (rendered by MAILPN_Forms,
     input type bounce_processing)
     ────────────────────────────────── */

  public static function render_panel() {
    if (!current_user_can('manage_options')) {
      ?>
      <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
      <?php
      return;
    }
    ?>
    <div class="mailpn-bounce-wrapper" id="mailpn-bounce-processing">
      <div class="mailpn-mb-20">
        <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-bounce-test-btn">
          <?php esc_html_e('Test connection', 'mailpn'); ?>
        </button>
        <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-bounce-run-btn">
          <?php esc_html_e('Process now', 'mailpn'); ?>
        </button>
        <span class="mailpn-bounce-loading mailpn-display-none-soft mailpn-ml-10" id="mailpn-bounce-loading">
          <span class="mailpn-waiting mailpn-display-inline-block">
            <span class="mailpn-loader-circle-waiting"><span></span><span></span><span></span><span></span></span>
          </span>
          <span class="mailpn-ml-10"><?php esc_html_e('Working...', 'mailpn'); ?></span>
        </span>
      </div>
      <div class="mailpn-bounce-test-result mailpn-display-none-soft mailpn-mb-20" id="mailpn-bounce-test-result"></div>
      <div id="mailpn-bounce-panel-body">
        <?php self::render_panel_body(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Status line + rates + last run + recent bounces. Replaced in
   * place by the Process now AJAX response.
   */
  public static function render_panel_body() {
    $next = self::next_scheduled();
    $last = self::last_run();
    $rates = self::rates(30);
    $password_check = get_option('mailpn_bounce_password_check', []);
    ?>
    <p class="mailpn-bounce-status">
      <?php if (!self::is_configured()) : ?>
        <span class="mailpn-color-warning"><?php esc_html_e('Not configured: save the IMAP server, the mailbox address and its password above. Until then the scheduled processing stays inert and sends nothing anywhere.', 'mailpn'); ?></span>
      <?php elseif (!self::is_enabled()) : ?>
        <?php esc_html_e('Automatic bounce processing is disabled. "Process now" still works.', 'mailpn'); ?>
      <?php elseif (self::frequency() === 'manual') : ?>
        <?php esc_html_e('Frequency: manual only. Processing runs when you click "Process now".', 'mailpn'); ?>
      <?php elseif ($next) : ?>
        <?php
        printf(
          /* translators: %1$s: frequency label, %2$s: next scheduled date and time */
          esc_html__('Frequency: %1$s. Next processing: %2$s.', 'mailpn'),
          esc_html(self::frequency_label()),
          esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next))
        );
        ?>
      <?php else : ?>
        <?php esc_html_e('Processing is enabled and will be scheduled shortly.', 'mailpn'); ?>
      <?php endif; ?>
    </p>

    <?php if (is_array($password_check) && !empty($password_check['status'])) : ?>
      <p>
        <?php if ($password_check['status'] === 'ok') : ?>
          <span class="mailpn-color-success"><?php esc_html_e('Mailbox password saved and verified byte for byte.', 'mailpn'); ?></span>
        <?php else : ?>
          <span class="mailpn-color-error"><?php esc_html_e('Warning: the stored mailbox password does not match what was submitted. Save it again.', 'mailpn'); ?></span>
        <?php endif; ?>
      </p>
    <?php endif; ?>

    <?php $baseline = self::baseline(); if ($baseline) : ?>
      <p>
        <strong><?php esc_html_e('Counting baseline:', 'mailpn'); ?></strong>
        <?php
        printf(
          /* translators: %1$s: date and time the baseline was fixed, %2$d: message UID of the baseline */
          esc_html__('Fixed on %1$s at message UID %2$d. Delivery notifications already in the mailbox at that point are not processed; only newer ones count.', 'mailpn'),
          esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $baseline['time'])),
          intval($baseline['uid'])
        );
        ?>
      </p>
    <?php endif; ?>

    <p>
      <strong><?php esc_html_e('Bounce rate (last 30 days):', 'mailpn'); ?></strong>
      <?php
      printf(
        /* translators: %1$s: bounce rate, %2$d: total bounces, %3$d: hard bounces, %4$d: soft bounces, %5$d: sends */
        esc_html__('%1$s%% — %2$d bounces (%3$d hard, %4$d soft) over %5$d sends.', 'mailpn'),
        esc_html(number_format_i18n($rates['bounce_rate'], 2)),
        intval($rates['total']),
        intval($rates['hard']),
        intval($rates['soft']),
        intval($rates['sent'])
      );
      ?>
    </p>

    <?php if ($last) : ?>
      <p>
        <strong><?php esc_html_e('Last processing:', 'mailpn'); ?></strong>
        <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), intval($last['time']))); ?>
        (<?php echo $last['source'] === 'manual' ? esc_html__('manual', 'mailpn') : esc_html__('scheduled', 'mailpn'); ?>)
        —
        <?php self::render_run_summary($last); ?>
      </p>
    <?php else : ?>
      <p class="mailpn-color-gray"><?php esc_html_e('No processing run yet. Click "Process now" after configuring the mailbox to run the first one.', 'mailpn'); ?></p>
    <?php endif; ?>

    <?php
    $recent = self::recent_bounces(10);
    if (!empty($recent)) :
      ?>
      <div class="mailpn-mt-20">
        <p><strong><?php esc_html_e('Most recent bounces', 'mailpn'); ?></strong></p>
        <ul class="mailpn-bounce-recent-list">
          <?php foreach ($recent as $row) : ?>
            <li>
              <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime((string) $row->bounce_date))); ?>
              —
              <?php echo esc_html($row->email); ?>
              —
              <?php if ($row->bounce_type === 'hard') : ?>
                <span class="mailpn-color-error"><?php esc_html_e('hard', 'mailpn'); ?></span>
              <?php else : ?>
                <span class="mailpn-color-warning"><?php esc_html_e('soft', 'mailpn'); ?></span>
              <?php endif; ?>
              <?php if ($row->status_code !== '') : ?>
                (<?php echo esc_html($row->status_code); ?>)
              <?php endif; ?>
              <?php if (intval($row->campaign_id) > 0) : ?>
                — <?php echo esc_html(get_the_title(intval($row->campaign_id))); ?>
              <?php else : ?>
                — <span class="mailpn-color-gray"><?php esc_html_e('not attributed to a campaign', 'mailpn'); ?></span>
              <?php endif; ?>
              <?php if ($row->diagnostic !== '') : ?>
                <br><span class="mailpn-color-gray"><?php echo esc_html($row->diagnostic); ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <?php
  }

  private static function render_run_summary($run) {
    if ($run['status'] === 'baseline') {
      ?><span class="mailpn-color-success"><?php
      printf(
        /* translators: %d: message UID at which the counting baseline was fixed */
        esc_html__('Baseline fixed at message UID %d: nothing was processed. Only bounces arriving from now on will be counted.', 'mailpn'),
        intval(isset($run['baseline_uid']) ? $run['baseline_uid'] : 0)
      );
      ?></span><?php
      return;
    }
    if ($run['status'] === 'not_configured') {
      ?><span class="mailpn-color-warning"><?php esc_html_e('Not configured: nothing was processed.', 'mailpn'); ?></span><?php
      return;
    }
    if ($run['status'] === 'error') {
      ?><span class="mailpn-color-error"><?php echo esc_html(isset($run['message']) ? (string) $run['message'] : __('Processing failed.', 'mailpn')); ?></span><?php
      return;
    }
    printf(
      /* translators: %1$d: messages scanned, %2$d: delivery notifications, %3$d: hard bounces, %4$d: soft bounces, %5$d: unparsed notifications */
      esc_html__('%1$d scanned, %2$d delivery notifications: %3$d hard bounces, %4$d soft bounces, %5$d not understood (left unrecorded).', 'mailpn'),
      intval($run['scanned']),
      intval($run['dsn']),
      intval($run['hard']),
      intval($run['soft']),
      intval($run['unparsed'])
    );
    if (!empty($run['remaining'])) {
      printf(
        /* translators: %d: messages left for the next run */
        esc_html__(' %d message(s) remain for the next run.', 'mailpn'),
        intval($run['remaining'])
      );
    }
  }
}
