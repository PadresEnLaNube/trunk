<?php
/**
 * Email audit.
 *
 * A structured review of this site's whole email setup, runnable
 * from Settings → Email Security & Deliverability with the "Run
 * audit" button and, optionally, on a schedule. It checks what used
 * to be audited by hand: the sender identity (From name and email,
 * and the Reply-To they produce), the transport (SMTP configuration
 * and authentication, or the PHP mail() fallback), the SPF, DKIM
 * and DMARC records (shared with the spam scan), the sending queue
 * limits and pace, the tracking defaults, and the sending health of
 * the last 30 days (volume, failures, bounces, complaints and
 * unsubscribes, shared with the spam scan).
 *
 * Every audit — scheduled or manual — is stored in the persistent
 * review history (MAILPN_Review_History) with its full detail and a
 * 0-100 score, and the panel compares the latest audit with the
 * previous one: which findings are new, which were resolved and
 * which persist.
 *
 * Settings: mailpn_mail_audit_enabled ('on' to schedule it; off by
 * default, unlike the spam scan, because an audit is a review the
 * administrator opts into) and mailpn_mail_audit_frequency (daily /
 * weekly / monthly / manual, 'weekly' by default). Manual runs from
 * the button always work, scheduled or not.
 *
 * The audit is read-only: it never sends mail, never connects to
 * the SMTP server and never changes a setting.
 *
 * @link       padresenlanube.com/
 * @since      1.0.242
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Mail_Audit {

  const CRON_HOOK = 'mailpn_mail_audit_cron';

  /**
   * Register hooks. Called once from mailpn.php.
   */
  public static function register() {
    add_action(self::CRON_HOOK, [__CLASS__, 'run_scheduled']);
    add_filter('cron_schedules', [__CLASS__, 'cron_schedules']);
    add_action('init', [__CLASS__, 'maybe_schedule'], 30);
    add_action('mailpn_form_save', [__CLASS__, 'handle_options_form_save'], 20, 5);
  }

  /* ──────────────────────────────────
     Settings accessors
     ────────────────────────────────── */

  public static function is_enabled() {
    // Absent option = disabled: scheduling the audit is opt-in.
    return get_option('mailpn_mail_audit_enabled', '') === 'on';
  }

  public static function frequency() {
    $frequency = (string) get_option('mailpn_mail_audit_frequency', 'weekly');
    if (!in_array($frequency, ['daily', 'weekly', 'monthly', 'manual'], true)) {
      $frequency = 'weekly';
    }
    return $frequency;
  }

  public static function frequency_label($frequency = null) {
    if ($frequency === null) {
      $frequency = self::frequency();
    }
    $labels = [
      'daily'   => __('Daily', 'mailpn'),
      'weekly'  => __('Weekly', 'mailpn'),
      'monthly' => __('Monthly', 'mailpn'),
      'manual'  => __('Manual only', 'mailpn'),
    ];
    return isset($labels[$frequency]) ? $labels[$frequency] : $labels['weekly'];
  }

  /* ──────────────────────────────────
     Scheduling (same pattern as the spam scan)
     ────────────────────────────────── */

  public static function cron_schedules($schedules) {
    if (!isset($schedules['mailpn_monthly'])) {
      $schedules['mailpn_monthly'] = [
        'interval' => 30 * DAY_IN_SECONDS,
        'display'  => __('Every 30 days (MailPN)', 'mailpn'),
      ];
    }
    return $schedules;
  }

  private static function recurrence_for($frequency) {
    switch ($frequency) {
      case 'daily':
        return 'daily';
      case 'monthly':
        return 'mailpn_monthly';
      case 'weekly':
      default:
        return 'weekly';
    }
  }

  private static function interval_seconds($frequency) {
    switch ($frequency) {
      case 'daily':
        return DAY_IN_SECONDS;
      case 'monthly':
        return 30 * DAY_IN_SECONDS;
      case 'weekly':
      default:
        return WEEK_IN_SECONDS;
    }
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

    $frequency = self::frequency();
    if ($frequency === 'manual') {
      return;
    }

    wp_schedule_event(time() + self::interval_seconds($frequency), self::recurrence_for($frequency), self::CRON_HOOK);
  }

  /**
   * Self-healing schedule check on init, mirroring the spam scan:
   * after a file-copy update the event appears on its own, and a
   * stale event left by changed settings is corrected.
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

  /**
   * After the settings form saves (the generic save has already
   * stored the new values), reprogram the audit to match them.
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!array_key_exists('mailpn_mail_audit_enabled', $key_value) && !array_key_exists('mailpn_mail_audit_frequency', $key_value)) {
      return;
    }
    self::reschedule();
  }

  public static function next_scheduled() {
    $next = wp_next_scheduled(self::CRON_HOOK);
    return $next ? intval($next) : 0;
  }

  /* ──────────────────────────────────
     The audit
     ────────────────────────────────── */

  public static function run_scheduled() {
    if (!self::is_enabled()) {
      return;
    }
    self::run_audit('cron');
  }

  /**
   * Run every check, store the audit in the review history and
   * return the result.
   *
   * @param string $source 'cron' or 'manual'.
   * @return array The audit result (same shape as the stored findings).
   */
  public static function run_audit($source = 'cron') {
    $checks = [];

    $from_email = self::effective_from_email();
    $from_name = self::effective_from_name($from_email);
    $domain = '';
    if ($from_email !== '' && strpos($from_email, '@') !== false) {
      $domain = strtolower(substr($from_email, strpos($from_email, '@') + 1));
    }

    $checks['from_identity'] = self::check_from_identity($from_email, $from_name);
    $checks['reply_to'] = self::check_reply_to($from_email);
    $checks['smtp_transport'] = self::check_smtp_transport();
    foreach (self::authentication_checks($domain) as $key => $check) {
      $checks[$key] = $check;
    }
    $checks['queue_pace'] = self::check_queue_pace();
    $checks['tracking_defaults'] = self::check_tracking_defaults();
    $rates = class_exists('MAILPN_Spam_Scan') ? MAILPN_Spam_Scan::rates_snapshot() : null;
    $checks['sending_health'] = self::check_sending_health($rates);
    if (class_exists('MAILPN_Bounce_Processor')) {
      $checks['bounce_processing'] = self::check_bounce_processing();
    }

    $score = 100;
    $problems = [];
    $has_problem = false;
    $has_warning = false;
    foreach ($checks as $key => $check) {
      if ($check['status'] === 'failed') {
        $score -= 15;
        $has_problem = true;
        $problems[$key] = ['severity' => 'problem', 'message' => $check['message']];
      } elseif ($check['status'] === 'warning') {
        $score -= 5;
        $has_warning = true;
        $problems[$key] = ['severity' => 'warning', 'message' => $check['message']];
      } elseif ($check['status'] === 'unknown') {
        $score -= 2;
      }
    }
    $score = max(0, $score);
    $status = $has_problem ? 'issues' : ($has_warning ? 'warnings' : 'ok');

    $result = [
      'time'    => time(),
      'source'  => $source === 'manual' ? 'manual' : 'cron',
      'domain'  => $domain,
      'status'  => $status,
      'score'   => $score,
      'checks'  => $checks,
      'problems' => $problems,
      'config'  => self::config_snapshot($from_email, $from_name),
      'rates'   => $rates,
    ];

    if (class_exists('MAILPN_Review_History')) {
      MAILPN_Review_History::record(
        MAILPN_Review_History::TYPE_MAIL_AUDIT,
        $result['source'],
        $status,
        self::audit_summary($result),
        $result,
        $score
      );
    }

    return $result;
  }

  /**
   * One-line summary stored with the history record.
   */
  public static function audit_summary($result) {
    $problems = 0;
    $warnings = 0;
    foreach ($result['problems'] as $problem) {
      if ($problem['severity'] === 'problem') {
        $problems++;
      } else {
        $warnings++;
      }
    }
    if ($problems > 0) {
      /* translators: %1$d: audit score, %2$d: number of problems */
      return sprintf(__('Email audit: score %1$d/100, %2$d problem(s) found.', 'mailpn'), $result['score'], $problems);
    }
    if ($warnings > 0) {
      /* translators: %d: audit score */
      return sprintf(__('Email audit: score %d/100, passed with warnings.', 'mailpn'), $result['score']);
    }
    /* translators: %d: audit score */
    return sprintf(__('Email audit: score %d/100, all checks passed.', 'mailpn'), $result['score']);
  }

  /* ──────────────────────────────────
     Individual checks
     ────────────────────────────────── */

  private static function effective_from_email() {
    $from_email = (string) get_option('mailpn_smtp_from_email', '');
    if ($from_email === '') {
      $from_email = (string) get_option('mailpn_from_email', '');
    }
    if ($from_email === '') {
      $from_email = (string) get_option('admin_email', '');
    }
    // A stored sender can carry a "Name <address>" value; the
    // effective address is the bare address.
    if (preg_match('/<([^<>]+)>/', $from_email, $matches)) {
      $from_email = trim($matches[1]);
    }
    return sanitize_email($from_email);
  }

  private static function effective_from_name($from_email) {
    $from_name = (string) get_option('mailpn_smtp_from_name', '');
    if ($from_name === '') {
      $from_name = (string) get_option('mailpn_from_name', '');
    }
    if ($from_name === '') {
      $from_name = (string) get_bloginfo('name');
    }
    return $from_name;
  }

  private static function check_from_identity($from_email, $from_name) {
    if ($from_email === '' || !is_email($from_email)) {
      return [
        'name' => __('Sender identity', 'mailpn'),
        'status' => 'failed',
        'message' => __('No valid sender email is configured.', 'mailpn'),
        'suggestion' => __('Configure a valid "From Email" in Settings → Email contents (or the SMTP From Email).', 'mailpn'),
      ];
    }
    if ($from_name === '') {
      return [
        'name' => __('Sender identity', 'mailpn'),
        'status' => 'warning',
        /* translators: %s: sender email address */
        'message' => sprintf(__('Sender email is %s, but no sender name is configured; recipients see the bare address.', 'mailpn'), $from_email),
        'suggestion' => __('Set a "From Name" so recipients recognize the sender.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Sender identity', 'mailpn'),
      'status' => 'passed',
      /* translators: %1$s: sender name, %2$s: sender email address */
      'message' => sprintf(__('Emails are sent as %1$s <%2$s>.', 'mailpn'), $from_name, $from_email),
      'suggestion' => '',
    ];
  }

  private static function check_reply_to($from_email) {
    if ($from_email === '' || !is_email($from_email)) {
      return [
        'name' => __('Reply-To', 'mailpn'),
        'status' => 'failed',
        'message' => __('No Reply-To can be derived because no valid sender email is configured.', 'mailpn'),
        'suggestion' => __('Configure a valid sender email first; MailPN uses it as the Reply-To address.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Reply-To', 'mailpn'),
      'status' => 'passed',
      /* translators: %s: Reply-To email address */
      'message' => sprintf(__('Replies go to the sender address: %s. MailPN has no separate Reply-To setting, so answers always land in the sender inbox.', 'mailpn'), $from_email),
      'suggestion' => '',
    ];
  }

  private static function check_smtp_transport() {
    $smtp_enabled = get_option('mailpn_smtp_enabled', '') === 'on';
    if (!$smtp_enabled) {
      return [
        'name' => __('Transport (SMTP)', 'mailpn'),
        'status' => 'warning',
        'message' => __('SMTP is disabled: email leaves through PHP mail(), which most hosts deliver with lower reputation.', 'mailpn'),
        'suggestion' => __('Enable SMTP in Settings → SMTP Configuration with your mail provider or hosting account.', 'mailpn'),
      ];
    }
    $host = (string) get_option('mailpn_smtp_host', '');
    $port = (string) get_option('mailpn_smtp_port', '');
    $secure = (string) get_option('mailpn_smtp_secure', '');
    if ($host === '' || $port === '') {
      return [
        'name' => __('Transport (SMTP)', 'mailpn'),
        'status' => 'failed',
        'message' => __('SMTP is enabled but the host or port is missing, so sending falls back or fails.', 'mailpn'),
        'suggestion' => __('Complete the SMTP host and port in Settings → SMTP Configuration.', 'mailpn'),
      ];
    }
    if (get_option('mailpn_smtp_auth', '') === 'on') {
      $username = (string) get_option('mailpn_smtp_username', '');
      $password = (string) get_option('mailpn_smtp_password', '');
      if ($username === '' || $password === '') {
        return [
          'name' => __('Transport (SMTP)', 'mailpn'),
          'status' => 'failed',
          /* translators: %1$s: SMTP host, %2$s: SMTP port */
          'message' => sprintf(__('SMTP authentication is on for %1$s:%2$s but the username or password is empty; the server will refuse the login.', 'mailpn'), $host, $port),
          'suggestion' => __('Complete the SMTP username and password in Settings → SMTP Configuration.', 'mailpn'),
        ];
      }
    }
    if ($secure === '' || $secure === 'none') {
      return [
        'name' => __('Transport (SMTP)', 'mailpn'),
        'status' => 'warning',
        /* translators: %1$s: SMTP host, %2$s: SMTP port */
        'message' => sprintf(__('SMTP is configured (%1$s:%2$s) without encryption; credentials and content travel in plain text.', 'mailpn'), $host, $port),
        'suggestion' => __('Use TLS or SSL encryption for the SMTP connection.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Transport (SMTP)', 'mailpn'),
      'status' => 'passed',
      /* translators: %1$s: SMTP host, %2$s: SMTP port, %3$s: encryption type */
      'message' => sprintf(__('SMTP enabled (%1$s:%2$s with %3$s), authentication configured.', 'mailpn'), $host, $port, $secure),
      'suggestion' => '',
    ];
  }

  /**
   * SPF / DKIM / DMARC, shared with the spam scan so both reviews
   * always agree about the records.
   */
  private static function authentication_checks($domain) {
    if (!class_exists('MAILPN_Spam_Scan')) {
      $unknown = ['status' => 'unknown', 'message' => __('Not verified: the authentication checker is unavailable.', 'mailpn'), 'suggestion' => ''];
      return [
        'spf'   => array_merge(['name' => __('SPF record', 'mailpn')], $unknown),
        'dkim'  => array_merge(['name' => __('DKIM record', 'mailpn')], $unknown),
        'dmarc' => array_merge(['name' => __('DMARC policy', 'mailpn')], $unknown),
      ];
    }
    $auth = MAILPN_Spam_Scan::authentication_checks($domain);
    $names = [
      'spf'   => __('SPF record', 'mailpn'),
      'dkim'  => __('DKIM record', 'mailpn'),
      'dmarc' => __('DMARC policy', 'mailpn'),
    ];
    $suggestions = [
      'spf'   => __('Add a TXT record authorizing your sending server.', 'mailpn'),
      'dkim'  => __('Ask your email provider or hosting to enable DKIM signing.', 'mailpn'),
      'dmarc' => __('Add a TXT record at "_dmarc" of the sender domain with a DMARC policy.', 'mailpn'),
    ];
    $checks = [];
    foreach ($names as $key => $name) {
      $check = isset($auth['checks'][$key]) ? $auth['checks'][$key] : ['status' => 'unknown', 'message' => __('Not verified.', 'mailpn')];
      $checks[$key] = [
        'name' => $name,
        'status' => $check['status'],
        'message' => $check['message'],
        'suggestion' => ($check['status'] === 'failed' || $check['status'] === 'warning') ? $suggestions[$key] : '',
      ];
    }
    return $checks;
  }

  private static function check_queue_pace() {
    $per_ten_minutes = intval(get_option('mailpn_sent_every_ten_minutes', 0));
    $per_day = intval(get_option('mailpn_sent_every_day', 0));
    $paused = !empty(get_option('mailpn_queue_paused'));
    $paused_manual = !empty(get_option('mailpn_queue_paused_manual'));
    $paused_by_errors = !empty(get_option('mailpn_queue_paused_by_errors'));

    if ($per_ten_minutes <= 0 || $per_day <= 0) {
      return [
        'name' => __('Queue limits & pace', 'mailpn'),
        'status' => 'failed',
        'message' => __('The sending pace or the daily limit is not set (0 or empty), so the queue cannot send at a controlled rate.', 'mailpn'),
        'suggestion' => __('Set "Emails sent every ten minutes" and "Maximum emails sent per day" in Settings → Email mechanics.', 'mailpn'),
      ];
    }
    if ($paused || $paused_manual || $paused_by_errors) {
      $reason = $paused_manual
        ? __('paused manually', 'mailpn')
        : ($paused_by_errors ? __('paused after too many consecutive errors', 'mailpn') : __('paused', 'mailpn'));
      return [
        'name' => __('Queue limits & pace', 'mailpn'),
        'status' => 'warning',
        /* translators: %1$d: emails per 10 minutes, %2$d: daily limit, %3$s: pause state */
        'message' => sprintf(__('Pace is %1$d emails every 10 minutes with a daily limit of %2$d, but the queue is currently %3$s: nothing is sending.', 'mailpn'), $per_ten_minutes, $per_day, $reason),
        'suggestion' => __('If the pause is not intended, resume the queue from the MailPN dashboard.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Queue limits & pace', 'mailpn'),
      'status' => 'passed',
      /* translators: %1$d: emails per 10 minutes, %2$d: daily limit */
      'message' => sprintf(__('Pace is %1$d emails every 10 minutes with a daily limit of %2$d, and the queue is not paused.', 'mailpn'), $per_ten_minutes, $per_day),
      'suggestion' => '',
    ];
  }

  private static function check_tracking_defaults() {
    $open = get_option('mailpn_open_tracking', '') === 'on';
    $click = get_option('mailpn_click_tracking', '') === 'on';
    if ($open) {
      return [
        'name' => __('Tracking defaults', 'mailpn'),
        'status' => 'warning',
        /* translators: %s: click tracking state (on/off) */
        'message' => sprintf(__('Open tracking is on by default (click tracking: %s). Open tracking can affect the spam score of every email.', 'mailpn'), $click ? __('on', 'mailpn') : __('off', 'mailpn')),
        'suggestion' => __('If deliverability matters more than open statistics, turn "Enable open tracking" off in Settings → Email mechanics.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Tracking defaults', 'mailpn'),
      'status' => 'passed',
      /* translators: %s: click tracking state */
      'message' => sprintf(__('Open tracking is off by default (better for deliverability); click tracking: %s.', 'mailpn'), $click ? __('on', 'mailpn') : __('off', 'mailpn')),
      'suggestion' => '',
    ];
  }

  private static function check_sending_health($rates) {
    if (!is_array($rates) || !isset($rates['sent'])) {
      return [
        'name' => __('Sending health (30 days)', 'mailpn'),
        'status' => 'unknown',
        'message' => __('Not verified: the sending records could not be read.', 'mailpn'),
        'suggestion' => '',
      ];
    }
    $sent = intval($rates['sent']);
    $failed = intval($rates['failed']);
    if (isset($rates['status']) && $rates['status'] === 'unknown') {
      return [
        'name' => __('Sending health (30 days)', 'mailpn'),
        'status' => 'unknown',
        /* translators: %d: sends in the last 30 days */
        'message' => sprintf(__('Not enough data yet: %d sends in the last 30 days.', 'mailpn'), $sent),
        'suggestion' => '',
      ];
    }
    $message = isset($rates['message']) ? (string) $rates['message'] : '';
    if (isset($rates['status']) && $rates['status'] === 'failed') {
      return [
        'name' => __('Sending health (30 days)', 'mailpn'),
        'status' => 'failed',
        'message' => $message,
        'suggestion' => __('Clean the lists and review the suppression list before the next campaign.', 'mailpn'),
      ];
    }
    $total = $sent + $failed;
    $failure_rate = $total > 0 ? round($failed / $total * 100, 2) : 0.0;
    if ($failure_rate > 10) {
      return [
        'name' => __('Sending health (30 days)', 'mailpn'),
        'status' => 'warning',
        /* translators: %1$s: failure rate, %2$d: failed sends */
        'message' => sprintf(__('Send failures are %1$s%% of the volume in the last 30 days (%2$d failed sends).', 'mailpn'), number_format_i18n($failure_rate, 2), $failed),
        'suggestion' => __('Review the sending errors in the Sendings list to find the failing addresses or the failing server responses.', 'mailpn'),
      ];
    }
    if (isset($rates['status']) && $rates['status'] === 'warning') {
      return [
        'name' => __('Sending health (30 days)', 'mailpn'),
        'status' => 'warning',
        'message' => $message,
        'suggestion' => '',
      ];
    }
    return [
      'name' => __('Sending health (30 days)', 'mailpn'),
      'status' => 'passed',
      'message' => $message,
      'suggestion' => '',
    ];
  }

  /**
   * Automatic bounce processing (1.0.248): configuration state and
   * the bounce rate of the last 30 days from the processor's own
   * log, so the audit shows the post-acceptance bounces that the
   * send-time records cannot see.
   */
  private static function check_bounce_processing() {
    if (!MAILPN_Bounce_Processor::is_configured()) {
      return [
        'name' => __('Bounce processing (30 days)', 'mailpn'),
        'status' => 'unknown',
        'message' => __('Not verified: automatic bounce processing is not configured, so the delivery notifications (DSN) that receiving servers send back after accepting an email are never read, and post-acceptance bounces stay invisible.', 'mailpn'),
        'suggestion' => __('Configure the bounce mailbox in Settings → Email Security & Deliverability → Bounce Processing (Automatic) so hard and soft bounces feed the suppression list on their own.', 'mailpn'),
      ];
    }
    $rates = MAILPN_Bounce_Processor::rates(30);
    $last = MAILPN_Bounce_Processor::last_run();
    $last_text = '';
    if ($last) {
      /* translators: %s: date and time of the last processing run */
      $last_text = ' ' . sprintf(__('Last processing: %s.', 'mailpn'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), intval($last['time'])));
    }
    /* translators: %1$s: bounce rate, %2$d: hard bounces, %3$d: soft bounces, %4$d: sends in the last 30 days */
    $message = sprintf(__('Bounce rate %1$s%% in the last 30 days: %2$d hard and %3$d soft bounces over %4$d sends.', 'mailpn'), number_format_i18n($rates['bounce_rate'], 2), intval($rates['hard']), intval($rates['soft']), intval($rates['sent'])) . $last_text;
    if ($rates['bounce_rate'] > 5) {
      return [
        'name' => __('Bounce processing (30 days)', 'mailpn'),
        'status' => 'failed',
        'message' => $message,
        'suggestion' => __('The bounce rate is above the 5% healthy limit. Review the most recent bounces in the Bounce Processing panel and clean the lists before the next campaign.', 'mailpn'),
      ];
    }
    if ($last && isset($last['status']) && $last['status'] === 'error') {
      return [
        'name' => __('Bounce processing (30 days)', 'mailpn'),
        'status' => 'warning',
        'message' => $message,
        'suggestion' => __('The last processing run failed; check the error in the Bounce Processing panel and test the connection again.', 'mailpn'),
      ];
    }
    return [
      'name' => __('Bounce processing (30 days)', 'mailpn'),
      'status' => 'passed',
      'message' => $message,
      'suggestion' => '',
    ];
  }

  /**
   * The audited configuration values, stored with the audit so its
   * detail shows exactly what was in place. Never stores secrets:
   * the SMTP password appears only as a "set or not" flag.
   */
  private static function config_snapshot($from_email, $from_name) {
    return [
      'from_email' => $from_email,
      'from_name' => $from_name,
      'smtp_enabled' => get_option('mailpn_smtp_enabled', '') === 'on',
      'smtp_host' => (string) get_option('mailpn_smtp_host', ''),
      'smtp_port' => (string) get_option('mailpn_smtp_port', ''),
      'smtp_secure' => (string) get_option('mailpn_smtp_secure', ''),
      'smtp_auth' => get_option('mailpn_smtp_auth', '') === 'on',
      'smtp_password_set' => (string) get_option('mailpn_smtp_password', '') !== '',
      'sent_every_ten_minutes' => intval(get_option('mailpn_sent_every_ten_minutes', 0)),
      'sent_every_day' => intval(get_option('mailpn_sent_every_day', 0)),
      'open_tracking' => get_option('mailpn_open_tracking', '') === 'on',
      'click_tracking' => get_option('mailpn_click_tracking', '') === 'on',
    ];
  }

  /* ──────────────────────────────────
     Settings panel (rendered by MAILPN_Forms, input type mail_audit)
     ────────────────────────────────── */

  public static function render_panel() {
    if (!current_user_can('manage_options')) {
      ?>
      <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
      <?php
      return;
    }
    ?>
    <div class="mailpn-mail-audit-wrapper" id="mailpn-mail-audit">
      <div class="mailpn-mb-20">
        <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-mail-audit-run-btn">
          <?php esc_html_e('Run audit', 'mailpn'); ?>
        </button>
        <span class="mailpn-mail-audit-loading mailpn-display-none-soft mailpn-ml-10" id="mailpn-mail-audit-loading">
          <span class="mailpn-waiting mailpn-display-inline-block">
            <span class="mailpn-loader-circle-waiting"><span></span><span></span><span></span><span></span></span>
          </span>
          <span class="mailpn-ml-10"><?php esc_html_e('Auditing...', 'mailpn'); ?></span>
        </span>
      </div>
      <div id="mailpn-mail-audit-panel-body">
        <?php self::render_panel_body(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Status line + latest audit + comparison with the previous one +
   * history. Replaced in place by the Run audit AJAX response.
   */
  public static function render_panel_body() {
    $next = self::next_scheduled();

    ?>
    <p class="mailpn-mail-audit-status">
      <?php if (!self::is_enabled()) : ?>
        <?php esc_html_e('Scheduled audits are disabled. "Run audit" works at any time.', 'mailpn'); ?>
      <?php elseif (self::frequency() === 'manual') : ?>
        <?php esc_html_e('Frequency: manual only. The audit runs when you click "Run audit".', 'mailpn'); ?>
      <?php elseif ($next) : ?>
        <?php
        printf(
          /* translators: %1$s: frequency label, %2$s: next scheduled date and time */
          esc_html__('Frequency: %1$s. Next audit: %2$s.', 'mailpn'),
          esc_html(self::frequency_label()),
          esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next))
        );
        ?>
      <?php else : ?>
        <?php esc_html_e('Scheduled audits are enabled and will be scheduled shortly.', 'mailpn'); ?>
      <?php endif; ?>
    </p>

    <?php
    if (!class_exists('MAILPN_Review_History')) {
      return;
    }
    $latest = MAILPN_Review_History::latest(MAILPN_Review_History::TYPE_MAIL_AUDIT);
    if (!$latest) :
      ?>
      <p class="mailpn-color-gray"><?php esc_html_e('No audit has run yet. Click "Run audit" to run the first one.', 'mailpn'); ?></p>
      <?php
    else :
      ?>
      <div class="mailpn-mail-audit-last">
        <p>
          <strong><?php esc_html_e('Last audit:', 'mailpn'); ?></strong>
          <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $latest['time'])); ?>
          —
          <?php echo esc_html($latest['summary']); ?>
        </p>
        <?php self::render_audit_detail($latest['findings']); ?>
      </div>
      <?php
      $previous = MAILPN_Review_History::previous(MAILPN_Review_History::TYPE_MAIL_AUDIT, $latest['id']);
      if ($previous) {
        self::render_comparison($latest, $previous);
      }
      MAILPN_Review_History::render_history_list(MAILPN_Review_History::TYPE_MAIL_AUDIT, 20);
    endif;
  }

  /**
   * Full check list of one audit. Also used by the review history
   * detail view.
   */
  public static function render_audit_detail($findings) {
    if (empty($findings) || !is_array($findings) || empty($findings['checks'])) {
      return;
    }
    ?>
    <ul class="mailpn-spam-scan-checks">
      <?php foreach ($findings['checks'] as $check) : ?>
        <li>
          <strong><?php echo esc_html($check['name']); ?>:</strong>
          <?php if ($check['status'] === 'passed') : ?>
            <span class="mailpn-color-success"><?php echo esc_html($check['message']); ?></span>
          <?php elseif ($check['status'] === 'failed') : ?>
            <span class="mailpn-color-error"><?php echo esc_html($check['message']); ?></span>
          <?php elseif ($check['status'] === 'warning') : ?>
            <span class="mailpn-color-warning"><?php echo esc_html($check['message']); ?></span>
          <?php else : ?>
            <span class="mailpn-color-gray"><?php echo esc_html($check['message']); ?></span>
          <?php endif; ?>
          <?php if (!empty($check['suggestion']) && ($check['status'] === 'failed' || $check['status'] === 'warning')) : ?>
            <br><span class="mailpn-color-gray"><?php echo esc_html($check['suggestion']); ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
  }

  /**
   * What changed between the latest audit and the previous one:
   * new, resolved and persistent findings, by check name.
   */
  private static function render_comparison($latest, $previous) {
    $comparison = MAILPN_Review_History::compare_problems($latest['findings'], $previous['findings']);
    $label_for = function ($key) use ($latest, $previous) {
      if (isset($latest['findings']['checks'][$key]['name'])) {
        return $latest['findings']['checks'][$key]['name'];
      }
      if (isset($previous['findings']['checks'][$key]['name'])) {
        return $previous['findings']['checks'][$key]['name'];
      }
      return $key;
    };
    ?>
    <div class="mailpn-mail-audit-comparison mailpn-mt-20">
      <p>
        <strong><?php esc_html_e('Compared with the previous audit', 'mailpn'); ?></strong>
        (<?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $previous['time'])); ?>):
      </p>
      <?php if (empty($comparison['new']) && empty($comparison['resolved']) && empty($comparison['persistent'])) : ?>
        <p class="mailpn-color-success"><?php esc_html_e('No findings in either audit: nothing changed.', 'mailpn'); ?></p>
      <?php else : ?>
        <ul class="mailpn-spam-scan-checks">
          <?php foreach ($comparison['new'] as $key) : ?>
            <li><strong><?php esc_html_e('New:', 'mailpn'); ?></strong> <span class="mailpn-color-error"><?php echo esc_html($label_for($key)); ?></span></li>
          <?php endforeach; ?>
          <?php foreach ($comparison['resolved'] as $key) : ?>
            <li><strong><?php esc_html_e('Resolved:', 'mailpn'); ?></strong> <span class="mailpn-color-success"><?php echo esc_html($label_for($key)); ?></span></li>
          <?php endforeach; ?>
          <?php foreach ($comparison['persistent'] as $key) : ?>
            <li><strong><?php esc_html_e('Still present:', 'mailpn'); ?></strong> <span class="mailpn-color-warning"><?php echo esc_html($label_for($key)); ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php
  }
}
