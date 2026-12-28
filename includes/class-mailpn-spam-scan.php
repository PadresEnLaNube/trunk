<?php
/**
 * Scheduled spam & deliverability scan.
 *
 * Periodically checks the signals that make this site's outgoing email
 * land in spam: public DNS blocklists (sending IPs and the sender
 * domain), SPF / DKIM / DMARC authentication records, and MailPN's own
 * recent bounce and complaint rates from its sending records and the
 * suppression list.
 *
 * Settings live in Settings → Email Security & Deliverability:
 * mailpn_spam_scan_enabled ('on' by default) and
 * mailpn_spam_scan_frequency (daily / weekly / monthly / manual,
 * 'weekly' by default). The scan runs on WP-Cron and can also be
 * launched with the "Run now" button in the same section. Every run is
 * stored in the persistent review history (MAILPN_Review_History,
 * since 1.0.242) and the latest full result in
 * mailpn_spam_scan_last; the mailpn_spam_scan_history option still
 * receives the newest runs (capped at 12) for backward
 * compatibility.
 *
 * Alerts: when a run finds a NEW problem (blocklist listing, broken
 * authentication, anomalous rates) the site admin gets one email; a
 * problem that keeps failing is not re-alerted, and its resolution is
 * emailed once as well. Alert state lives in mailpn_spam_scan_alerted
 * (list of problem keys currently active).
 *
 * External checks are read-only DNS lookups. A DNS failure or a
 * blocklist refusing the query (Spamhaus answers 127.255.255.x through
 * public resolvers) is recorded as "not verified", never as a listing
 * and never as a fatal error.
 *
 * @link       padresenlanube.com/
 * @since      1.0.241
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Spam_Scan {

  const CRON_HOOK = 'mailpn_spam_scan_cron';

  const HISTORY_LIMIT = 12;

  /** Rates are only judged once this many sends exist in the window. */
  const RATES_MIN_SAMPLE = 50;

  /** Rates window in days. */
  const RATES_WINDOW_DAYS = 30;

  const BOUNCE_RATE_LIMIT = 5.0;

  const COMPLAINT_RATE_PROBLEM = 0.3;

  const COMPLAINT_RATE_WARNING = 0.1;

  /** IP blocklists (DNSBL zones queried with the reversed IPv4). */
  const IP_BLOCKLISTS = [
    'zen.spamhaus.org',
    'bl.spamcop.net',
    'b.barracudacentral.org',
    'dnsbl.sorbs.net',
    'psbl.surriel.com',
  ];

  /** Domain blocklists (DBL zones queried with the sender domain). */
  const DOMAIN_BLOCKLISTS = [
    'dbl.spamhaus.org',
    'multi.surbl.org',
  ];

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
    // Absent option = enabled: the feature is on by default.
    return get_option('mailpn_spam_scan_enabled', 'on') === 'on';
  }

  public static function frequency() {
    $frequency = (string) get_option('mailpn_spam_scan_frequency', 'weekly');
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
     Scheduling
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
   * (Re)program the WP-Cron event from the stored settings. Clears any
   * existing event first, so saving the settings never duplicates it.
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
   * Self-healing schedule check on init: after an update (no
   * activation hook fires on a file-copy deploy) the event appears on
   * its own, and a stale event left by changed settings is corrected.
   * Only runs where scheduling is meaningful (admin / cron requests).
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
   * After the settings form saves (the generic save has already stored
   * the new values), reprogram the scan to match them.
   */
  public static function handle_options_form_save($element_id, $key_value, $form_type, $form_subtype = '', $post_type = '') {
    if ($form_type !== 'option' || !is_array($key_value)) {
      return;
    }
    if (!array_key_exists('mailpn_spam_scan_enabled', $key_value) && !array_key_exists('mailpn_spam_scan_frequency', $key_value)) {
      return;
    }
    self::reschedule();
  }

  public static function next_scheduled() {
    $next = wp_next_scheduled(self::CRON_HOOK);
    return $next ? intval($next) : 0;
  }

  /* ──────────────────────────────────
     The scan
     ────────────────────────────────── */

  public static function run_scheduled() {
    if (!self::is_enabled()) {
      return;
    }
    self::run_scan('cron');
  }

  /**
   * Run every check, store the result in the history and the last-run
   * option, and send the new/resolved problem alerts.
   *
   * @param string $source 'cron' or 'manual'.
   * @return array The scan result.
   */
  public static function run_scan($source = 'cron') {
    $from_email = self::sender_email();
    $domain = '';
    if ($from_email !== '' && strpos($from_email, '@') !== false) {
      $domain = strtolower(substr($from_email, strpos($from_email, '@') + 1));
    }

    $checks = [];
    $problems = []; // key => ['severity' => 'problem'|'warning', 'message' => string]

    $dns_ok = $domain !== '' && self::dns_resolves($domain);

    $checks['spf'] = self::check_spf($domain, $dns_ok, $problems);
    $checks['dkim'] = self::check_dkim($domain, $dns_ok, $problems);
    $checks['dmarc'] = self::check_dmarc($domain, $dns_ok, $problems);
    $checks['blacklist_ip'] = self::check_ip_blocklists($dns_ok, $problems);
    $checks['blacklist_domain'] = self::check_domain_blocklists($domain, $dns_ok, $problems);
    $checks['rates'] = self::check_rates($problems);

    $has_problem = false;
    $has_warning = false;
    foreach ($problems as $problem) {
      if ($problem['severity'] === 'problem') {
        $has_problem = true;
      } else {
        $has_warning = true;
      }
    }

    $result = [
      'time'     => time(),
      'source'   => $source === 'manual' ? 'manual' : 'cron',
      'domain'   => $domain,
      'status'   => $has_problem ? 'issues' : ($has_warning ? 'warnings' : 'ok'),
      'checks'   => $checks,
      'problems' => $problems,
    ];

    update_option('mailpn_spam_scan_last', $result);

    $history = get_option('mailpn_spam_scan_history', []);
    if (!is_array($history)) {
      $history = [];
    }
    array_unshift($history, $result);
    $history = array_slice($history, 0, self::HISTORY_LIMIT);
    update_option('mailpn_spam_scan_history', $history);

    // Persistent history (1.0.242): migrate the legacy ring first so
    // the migrated scans keep lower record IDs than this run, then
    // store this run as a structured record.
    if (class_exists('MAILPN_Review_History')) {
      MAILPN_Review_History::migrate_legacy_spam_scan_history();
      MAILPN_Review_History::record(
        MAILPN_Review_History::TYPE_SPAM_SCAN,
        $result['source'],
        $result['status'],
        MAILPN_Review_History::spam_scan_summary($result),
        $result
      );
    }

    self::send_alerts($result);

    return $result;
  }

  /**
   * SPF / DKIM / DMARC checks for a sender domain, exposed for the
   * email audit (MAILPN_Mail_Audit) so both reviews always agree
   * about the records.
   *
   * @return array{checks: array, problems: array} Check results in
   *               the scan's own shape (status + message) and the
   *               problems they raised.
   */
  public static function authentication_checks($domain) {
    $problems = [];
    $dns_ok = $domain !== '' && self::dns_resolves($domain);
    $checks = [
      'spf'   => self::check_spf($domain, $dns_ok, $problems),
      'dkim'  => self::check_dkim($domain, $dns_ok, $problems),
      'dmarc' => self::check_dmarc($domain, $dns_ok, $problems),
    ];
    return ['checks' => $checks, 'problems' => $problems];
  }

  /**
   * The last-30-days sending rates snapshot (status, message and
   * the raw counters), exposed for the email audit.
   */
  public static function rates_snapshot() {
    $problems = [];
    $rates = self::check_rates($problems);
    $rates['problems'] = $problems;
    return $rates;
  }

  private static function sender_email() {
    $from_email = (string) get_option('mailpn_smtp_from_email', '');
    if ($from_email === '') {
      $from_email = (string) get_option('mailpn_from_email', '');
    }
    if ($from_email === '') {
      $from_email = (string) get_option('admin_email', '');
    }
    return $from_email;
  }

  /**
   * Whether DNS lookups work at all for the sender domain. When they
   * do not, DNS-based checks report "not verified" instead of failing.
   */
  private static function dns_resolves($domain) {
    $a = @dns_get_record($domain, DNS_A);
    if (is_array($a)) {
      return true;
    }
    $mx = @dns_get_record($domain, DNS_MX);
    return is_array($mx);
  }

  private static function txt_values($records) {
    $values = [];
    if (empty($records) || !is_array($records)) {
      return $values;
    }
    foreach ($records as $record) {
      $txt = isset($record['txt']) ? (string) $record['txt'] : '';
      if ($txt === '' && !empty($record['entries']) && is_array($record['entries'])) {
        $txt = implode('', $record['entries']);
      }
      if ($txt !== '') {
        $values[] = $txt;
      }
    }
    return $values;
  }

  private static function check_spf($domain, $dns_ok, &$problems) {
    if ($domain === '') {
      $problems['spf_missing'] = ['severity' => 'problem', 'message' => __('SPF: no sender email is configured, so no SPF record can be checked.', 'mailpn')];
      return ['status' => 'failed', 'message' => __('No sender email configured.', 'mailpn')];
    }
    if (!$dns_ok) {
      return ['status' => 'unknown', 'message' => __('Not verified: DNS lookups failed.', 'mailpn')];
    }
    $has_spf = false;
    foreach (self::txt_values(@dns_get_record($domain, DNS_TXT)) as $txt) {
      if (stripos($txt, 'v=spf1') !== false) {
        $has_spf = true;
        break;
      }
    }
    if (!$has_spf) {
      $problems['spf_missing'] = ['severity' => 'problem', 'message' => sprintf(/* translators: %s: sender domain */ __('SPF: no SPF record found for %s. Add a TXT record authorizing your sending server.', 'mailpn'), $domain)];
      return ['status' => 'failed', 'message' => __('SPF record not found.', 'mailpn')];
    }
    return ['status' => 'passed', 'message' => __('SPF record found.', 'mailpn')];
  }

  private static function check_dkim($domain, $dns_ok, &$problems) {
    if ($domain === '') {
      $problems['dkim_missing'] = ['severity' => 'problem', 'message' => __('DKIM: no sender email is configured, so no DKIM record can be checked.', 'mailpn')];
      return ['status' => 'failed', 'message' => __('No sender email configured.', 'mailpn')];
    }
    if (!$dns_ok) {
      return ['status' => 'unknown', 'message' => __('Not verified: DNS lookups failed.', 'mailpn')];
    }
    // Same selector set and delegated-DKIM (CNAME) handling as the
    // manual deliverability checker: providers such as Hostinger
    // publish the key behind a CNAME at <selector>._domainkey.
    $selectors = ['default', 'selector1', 'selector2', 'mail', 'k1', 'google', 'hostingermail-a', 'hostingermail-b', 'hostingermail-c'];
    $txt_has_key = function ($records) {
      foreach (self::txt_values($records) as $txt) {
        if (strpos($txt, 'v=DKIM1') !== false || strpos($txt, 'p=') !== false) {
          return true;
        }
      }
      return false;
    };
    $has_dkim = false;
    foreach ($selectors as $selector) {
      $dkim_domain = $selector . '._domainkey.' . $domain;
      if ($txt_has_key(@dns_get_record($dkim_domain, DNS_TXT))) {
        $has_dkim = true;
        break;
      }
      $cnames = @dns_get_record($dkim_domain, DNS_CNAME);
      if (!empty($cnames) && is_array($cnames)) {
        foreach ($cnames as $cname_record) {
          $target = isset($cname_record['target']) ? rtrim((string) $cname_record['target'], '.') : '';
          if ($target === '') {
            continue;
          }
          if ($txt_has_key(@dns_get_record($target, DNS_TXT)) || strpos($target, '.dkim.') !== false) {
            $has_dkim = true;
            break 2;
          }
        }
      }
    }
    if (!$has_dkim) {
      $problems['dkim_missing'] = ['severity' => 'problem', 'message' => sprintf(/* translators: %s: sender domain */ __('DKIM: no DKIM record found for %s under the usual selectors. Ask your email provider or hosting to enable DKIM signing.', 'mailpn'), $domain)];
      return ['status' => 'failed', 'message' => __('DKIM record not found.', 'mailpn')];
    }
    return ['status' => 'passed', 'message' => __('DKIM record found.', 'mailpn')];
  }

  private static function check_dmarc($domain, $dns_ok, &$problems) {
    if ($domain === '') {
      return ['status' => 'failed', 'message' => __('No sender email configured.', 'mailpn')];
    }
    if (!$dns_ok) {
      return ['status' => 'unknown', 'message' => __('Not verified: DNS lookups failed.', 'mailpn')];
    }
    $has_dmarc = false;
    foreach (self::txt_values(@dns_get_record('_dmarc.' . $domain, DNS_TXT)) as $txt) {
      if (stripos($txt, 'v=DMARC1') !== false) {
        $has_dmarc = true;
        break;
      }
    }
    if (!$has_dmarc) {
      $problems['dmarc_missing'] = ['severity' => 'warning', 'message' => sprintf(/* translators: %s: sender domain */ __('DMARC: no DMARC policy found for %s. Adding one improves deliverability and protects the domain.', 'mailpn'), $domain)];
      return ['status' => 'warning', 'message' => __('DMARC policy not configured.', 'mailpn')];
    }
    return ['status' => 'passed', 'message' => __('DMARC policy configured.', 'mailpn')];
  }

  /**
   * Query one DNSBL zone.
   *
   * @return string 'listed', 'clean' or 'unknown' (query refused or
   *                DNS failure). Spamhaus answers 127.255.255.x when a
   *                query arrives through a public resolver or is rate
   *                limited: that is a refusal, not a listing.
   */
  private static function dnsbl_query($query_host) {
    $records = @dns_get_record($query_host, DNS_A);
    if (!is_array($records)) {
      return 'unknown';
    }
    $refused = false;
    foreach ($records as $record) {
      $ip = isset($record['ip']) ? (string) $record['ip'] : '';
      if (strpos($ip, '127.255.255.') === 0) {
        $refused = true;
        continue;
      }
      if (strpos($ip, '127.') === 0) {
        return 'listed';
      }
    }
    return $refused ? 'unknown' : 'clean';
  }

  /**
   * Sending IP addresses worth checking, best evidence first: the
   * ones MailPN recorded on its recent sendings, the SMTP host's
   * addresses, this server's address, and finally the A records of
   * the site host and the sender domain (on this hosting the machine
   * serving the site is the one PHP mail() sends from). IPv4 and
   * IPv6 are both returned; the blocklist check queries each with
   * the zones that support its family.
   */
  private static function sending_ips() {
    $ips = [];
    $add = function ($ip) use (&$ips) {
      if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
        $ips[] = $ip;
      }
    };

    global $wpdb;
    if (isset($wpdb)) {
      $recorded_ips = $wpdb->get_col(
        "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'mailpn_rec_server_ip' AND pm.meta_value <> ''
         ORDER BY p.post_date DESC LIMIT 5"
      );
      if (is_array($recorded_ips)) {
        foreach ($recorded_ips as $recorded_ip) {
          $add($recorded_ip);
        }
      }
    }

    if (get_option('mailpn_smtp_enabled') === 'on') {
      $smtp_host = (string) get_option('mailpn_smtp_host', '');
      if ($smtp_host !== '') {
        $resolved = gethostbynamel($smtp_host);
        if (is_array($resolved)) {
          foreach ($resolved as $ip) {
            $add($ip);
          }
        }
      }
    }

    $server_addr = isset($_SERVER['SERVER_ADDR']) && is_string($_SERVER['SERVER_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_ADDR'])) : '';
    $add($server_addr);

    if (empty($ips)) {
      $hosts = [];
      $site_host = wp_parse_url(home_url(), PHP_URL_HOST);
      if (is_string($site_host) && $site_host !== '') {
        $hosts[] = $site_host;
      }
      $from_email = self::sender_email();
      if (strpos($from_email, '@') !== false) {
        $hosts[] = strtolower(substr($from_email, strpos($from_email, '@') + 1));
      }
      foreach (array_unique($hosts) as $host) {
        $resolved = gethostbynamel($host);
        if (is_array($resolved)) {
          foreach ($resolved as $ip) {
            $add($ip);
          }
        }
      }
    }

    return array_slice(array_values(array_unique($ips)), 0, 3);
  }

  /**
   * Build the DNSBL query host for an IP: reversed octets for IPv4,
   * reversed nibbles for IPv6.
   */
  private static function dnsbl_query_host($ip, $zone) {
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
      $packed = inet_pton($ip);
      if ($packed === false) {
        return '';
      }
      $nibbles = str_split(bin2hex($packed));
      return implode('.', array_reverse($nibbles)) . '.' . $zone;
    }
    return implode('.', array_reverse(explode('.', $ip))) . '.' . $zone;
  }

  private static function check_ip_blocklists($dns_ok, &$problems) {
    if (!$dns_ok) {
      return ['status' => 'unknown', 'message' => __('Not verified: DNS lookups failed.', 'mailpn'), 'ips' => [], 'listed' => []];
    }
    $ips = self::sending_ips();
    if (empty($ips)) {
      return ['status' => 'unknown', 'message' => __('Not verified: no sending IP address could be determined.', 'mailpn'), 'ips' => [], 'listed' => []];
    }
    $listed = [];
    $unknown = 0;
    foreach ($ips as $ip) {
      // Only Spamhaus and SORBS answer IPv6 queries; the other zones
      // are IPv4-only and would just waste lookups.
      $zones = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
        ? ['zen.spamhaus.org', 'dnsbl.sorbs.net']
        : self::IP_BLOCKLISTS;
      foreach ($zones as $zone) {
        $query_host = self::dnsbl_query_host($ip, $zone);
        if ($query_host === '') {
          continue;
        }
        $verdict = self::dnsbl_query($query_host);
        if ($verdict === 'listed') {
          $listed[] = ['ip' => $ip, 'zone' => $zone];
          $problems['blacklist_ip_' . $ip . '_' . $zone] = [
            'severity' => 'problem',
            /* translators: %1$s: IP address, %2$s: blocklist zone */
            'message' => sprintf(__('Blacklist: the sending IP %1$s is listed in %2$s. Email from this IP can be rejected or sent to spam; ask your hosting to delist it or move the sending to a clean IP.', 'mailpn'), $ip, $zone),
          ];
        } elseif ($verdict === 'unknown') {
          $unknown++;
        }
      }
    }
    if (!empty($listed)) {
      return ['status' => 'failed', 'message' => sprintf(/* translators: %d: number of blocklist listings */ __('Listed in %d blocklist entr(ies).', 'mailpn'), count($listed)), 'ips' => $ips, 'listed' => $listed];
    }
    if ($unknown > 0) {
      return ['status' => 'unknown', 'message' => __('Not verified: one or more blocklists refused the query.', 'mailpn'), 'ips' => $ips, 'listed' => []];
    }
    return ['status' => 'passed', 'message' => sprintf(/* translators: %s: comma separated IP addresses */ __('Not listed. Checked: %s.', 'mailpn'), implode(', ', $ips)), 'ips' => $ips, 'listed' => []];
  }

  private static function check_domain_blocklists($domain, $dns_ok, &$problems) {
    if ($domain === '') {
      return ['status' => 'failed', 'message' => __('No sender email configured.', 'mailpn'), 'listed' => []];
    }
    if (!$dns_ok) {
      return ['status' => 'unknown', 'message' => __('Not verified: DNS lookups failed.', 'mailpn'), 'listed' => []];
    }
    $listed = [];
    $unknown = 0;
    foreach (self::DOMAIN_BLOCKLISTS as $zone) {
      $verdict = self::dnsbl_query($domain . '.' . $zone);
      if ($verdict === 'listed') {
        $listed[] = ['domain' => $domain, 'zone' => $zone];
        $problems['blacklist_domain_' . $zone] = [
          'severity' => 'problem',
          /* translators: %1$s: sender domain, %2$s: blocklist zone */
          'message' => sprintf(__('Blacklist: the sender domain %1$s is listed in %2$s. Links and mail from this domain can be blocked; request delisting with the list operator.', 'mailpn'), $domain, $zone),
        ];
      } elseif ($verdict === 'unknown') {
        $unknown++;
      }
    }
    if (!empty($listed)) {
      return ['status' => 'failed', 'message' => sprintf(/* translators: %d: number of blocklist listings */ __('Domain listed in %d blocklist entr(ies).', 'mailpn'), count($listed)), 'listed' => $listed];
    }
    if ($unknown > 0) {
      return ['status' => 'unknown', 'message' => __('Not verified: one or more blocklists refused the query.', 'mailpn'), 'listed' => []];
    }
    return ['status' => 'passed', 'message' => __('Domain not listed.', 'mailpn'), 'listed' => []];
  }

  /**
   * MailPN's own signals over the last RATES_WINDOW_DAYS days: sends
   * and failures from the sending records, bounces and complaints from
   * the suppression list.
   */
  private static function check_rates(&$problems) {
    global $wpdb;

    // post_date is stored in site-local time.
    $since_mysql = date_i18n('Y-m-d H:i:s', time() - self::RATES_WINDOW_DAYS * DAY_IN_SECONDS);

    $sent = 0;
    $failed = 0;
    if (isset($wpdb)) {
      $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT pm.meta_value AS result, COUNT(*) AS total
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_mail_result'
         WHERE p.post_type = 'mailpn_rec' AND p.post_date >= %s
         GROUP BY pm.meta_value",
        $since_mysql
      ));
      if (is_array($rows)) {
        foreach ($rows as $row) {
          if ((string) $row->result === '1') {
            $sent += intval($row->total);
          } else {
            $failed += intval($row->total);
          }
        }
      }
    }

    $bounces = 0;
    $complaints = 0;
    $unsubscribes = 0;
    if (isset($wpdb) && class_exists('MAILPN_Suppression')) {
      $table = MAILPN_Suppression::table_name();
      $table_exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
      if ($table_exists === $table) {
        $since_local = date_i18n('Y-m-d H:i:s', time() - self::RATES_WINDOW_DAYS * DAY_IN_SECONDS);
        $rows = $wpdb->get_results($wpdb->prepare(
          "SELECT reason, COUNT(*) AS total FROM {$table} WHERE created_at >= %s GROUP BY reason", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from the Suppression class, not from user input.
          $since_local
        ));
        if (is_array($rows)) {
          foreach ($rows as $row) {
            if ($row->reason === 'hard_bounce' || $row->reason === 'soft_bounce') {
              $bounces += intval($row->total);
            } elseif ($row->reason === 'complaint') {
              $complaints += intval($row->total);
            } elseif ($row->reason === 'unsubscribe') {
              $unsubscribes += intval($row->total);
            }
          }
        }
      }
    }

    $data = [
      'sent'         => $sent,
      'failed'       => $failed,
      'bounces'      => $bounces,
      'complaints'   => $complaints,
      'unsubscribes' => $unsubscribes,
      'bounce_rate'  => null,
      'complaint_rate' => null,
      'window_days'  => self::RATES_WINDOW_DAYS,
    ];

    if ($sent < self::RATES_MIN_SAMPLE) {
      return array_merge(['status' => 'unknown', 'message' => sprintf(/* translators: %1$d: sends in the window, %2$d: minimum sample */ __('Not enough data yet: %1$d sends in the last %2$d days.', 'mailpn'), $sent, self::RATES_WINDOW_DAYS)], $data);
    }

    $bounce_rate = $sent > 0 ? round($bounces / $sent * 100, 2) : 0.0;
    $complaint_rate = $sent > 0 ? round($complaints / $sent * 100, 3) : 0.0;
    $data['bounce_rate'] = $bounce_rate;
    $data['complaint_rate'] = $complaint_rate;

    $status = 'passed';
    $message = sprintf(/* translators: %1$d: sends, %2$s: bounce rate, %3$s: complaint rate */ __('%1$d sends, bounce rate %2$s%%, complaint rate %3$s%%.', 'mailpn'), $sent, number_format_i18n($bounce_rate, 2), number_format_i18n($complaint_rate, 3));

    if ($bounce_rate > self::BOUNCE_RATE_LIMIT) {
      $status = 'failed';
      $problems['bounce_rate_high'] = [
        'severity' => 'problem',
        /* translators: %1$s: bounce rate, %2$s: limit */
        'message' => sprintf(__('Bounce rate is %1$s%% in the last 30 days, above the %2$s%% healthy limit. Clean the lists and check for invalid addresses.', 'mailpn'), number_format_i18n($bounce_rate, 2), number_format_i18n(self::BOUNCE_RATE_LIMIT, 0)),
      ];
    }
    if ($complaint_rate > self::COMPLAINT_RATE_PROBLEM) {
      $status = 'failed';
      $problems['complaint_rate_high'] = [
        'severity' => 'problem',
        /* translators: %1$s: complaint rate, %2$s: limit */
        'message' => sprintf(__('Spam complaint rate is %1$s%% in the last 30 days, above the %2$s%% limit providers tolerate. Review who receives your campaigns and how they subscribed.', 'mailpn'), number_format_i18n($complaint_rate, 3), number_format_i18n(self::COMPLAINT_RATE_PROBLEM, 1)),
      ];
    } elseif ($complaint_rate > self::COMPLAINT_RATE_WARNING) {
      if ($status === 'passed') {
        $status = 'warning';
      }
      $problems['complaint_rate_elevated'] = [
        'severity' => 'warning',
        /* translators: %s: complaint rate */
        'message' => sprintf(__('Spam complaint rate is %s%% in the last 30 days: elevated. Keep an eye on it before it reaches the 0.3%% problem limit.', 'mailpn'), number_format_i18n($complaint_rate, 3)),
      ];
    }

    return array_merge(['status' => $status, 'message' => $message], $data);
  }

  /* ──────────────────────────────────
     Alerts
     ────────────────────────────────── */

  /**
   * One email per run at most for new problems, one for resolutions.
   * A problem already alerted and still failing stays silent.
   */
  private static function send_alerts($result) {
    $current_problems = [];
    foreach ($result['problems'] as $key => $problem) {
      if ($problem['severity'] === 'problem') {
        $current_problems[] = $key;
      }
    }

    $alerted = get_option('mailpn_spam_scan_alerted', []);
    if (!is_array($alerted)) {
      $alerted = [];
    }

    $new_keys = array_values(array_diff($current_problems, $alerted));
    $resolved_keys = array_values(array_diff($alerted, $current_problems));

    $admin_email = (string) get_option('admin_email', '');
    $site_name = (string) get_bloginfo('name');

    if (!empty($new_keys) && is_email($admin_email)) {
      $lines = [];
      foreach ($new_keys as $key) {
        if (isset($result['problems'][$key])) {
          $lines[] = '- ' . $result['problems'][$key]['message'];
        }
      }
      /* translators: %s: site name */
      $subject = sprintf(__('[%s] MailPN spam scan: new problem detected', 'mailpn'), $site_name);
      $body = sprintf(
        /* translators: %s: site name */
        __('The scheduled spam & deliverability scan on %s found new problems:', 'mailpn'),
        $site_name
      ) . "\n\n" . implode("\n", $lines) . "\n\n" .
        __('Full detail: WordPress admin → MailPN → Settings → Email Security & Deliverability → Spam Scan (Scheduled).', 'mailpn') . "\n" .
        home_url('/') . "\n";
      wp_mail($admin_email, $subject, $body);
    }

    if (!empty($resolved_keys) && is_email($admin_email)) {
      $lines = [];
      foreach ($resolved_keys as $key) {
        $lines[] = '- ' . self::problem_key_label($key);
      }
      /* translators: %s: site name */
      $subject = sprintf(__('[%s] MailPN spam scan: problem resolved', 'mailpn'), $site_name);
      $body = sprintf(
        /* translators: %s: site name */
        __('Good news: problems previously reported by the spam & deliverability scan on %s are no longer detected:', 'mailpn'),
        $site_name
      ) . "\n\n" . implode("\n", $lines) . "\n";
      wp_mail($admin_email, $subject, $body);
    }

    if ($current_problems !== $alerted) {
      update_option('mailpn_spam_scan_alerted', $current_problems);
    }
  }

  private static function problem_key_label($key) {
    $labels = [
      'spf_missing' => __('SPF record missing', 'mailpn'),
      'dkim_missing' => __('DKIM record missing', 'mailpn'),
      'bounce_rate_high' => __('Bounce rate too high', 'mailpn'),
      'complaint_rate_high' => __('Spam complaint rate too high', 'mailpn'),
    ];
    if (isset($labels[$key])) {
      return $labels[$key];
    }
    if (strpos($key, 'blacklist_ip_') === 0) {
      /* translators: %s: blocklist entry (IP and zone) */
      return sprintf(__('IP blocklist listing (%s)', 'mailpn'), substr($key, strlen('blacklist_ip_')));
    }
    if (strpos($key, 'blacklist_domain_') === 0) {
      /* translators: %s: blocklist zone */
      return sprintf(__('Domain blocklist listing (%s)', 'mailpn'), substr($key, strlen('blacklist_domain_')));
    }
    return $key;
  }

  /* ──────────────────────────────────
     Settings panel (rendered by MAILPN_Forms, input type spam_scan)
     ────────────────────────────────── */

  public static function render_panel() {
    if (!current_user_can('manage_options')) {
      ?>
      <div class="mailpn-field"><p class="mailpn-color-error"><?php esc_html_e('You do not have permission.', 'mailpn'); ?></p></div>
      <?php
      return;
    }
    ?>
    <div class="mailpn-spam-scan-wrapper" id="mailpn-spam-scan">
      <div class="mailpn-mb-20">
        <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" id="mailpn-spam-scan-run-btn">
          <?php esc_html_e('Run now', 'mailpn'); ?>
        </button>
        <span class="mailpn-spam-scan-loading mailpn-display-none-soft mailpn-ml-10" id="mailpn-spam-scan-loading">
          <span class="mailpn-waiting mailpn-display-inline-block">
            <span class="mailpn-loader-circle-waiting"><span></span><span></span><span></span><span></span></span>
          </span>
          <span class="mailpn-ml-10"><?php esc_html_e('Scanning...', 'mailpn'); ?></span>
        </span>
      </div>
      <div id="mailpn-spam-scan-panel-body">
        <?php self::render_panel_body(); ?>
      </div>
    </div>
    <?php
  }

  /**
   * Status line + latest result + history. Replaced in place by the
   * Run now AJAX response. The history list is read from the
   * persistent review history (1.0.242); rendering the panel first
   * migrates the legacy option ring into it, so scans stored by
   * 1.0.241 are never lost.
   */
  public static function render_panel_body() {
    if (class_exists('MAILPN_Review_History')) {
      MAILPN_Review_History::migrate_legacy_spam_scan_history();
    }
    $last = get_option('mailpn_spam_scan_last', []);
    $next = self::next_scheduled();

    ?>
    <p class="mailpn-spam-scan-status">
      <?php if (!self::is_enabled()) : ?>
        <?php esc_html_e('The scheduled scan is disabled.', 'mailpn'); ?>
      <?php elseif (self::frequency() === 'manual') : ?>
        <?php esc_html_e('Frequency: manual only. The scan runs when you click "Run now".', 'mailpn'); ?>
      <?php elseif ($next) : ?>
        <?php
        printf(
          /* translators: %1$s: frequency label, %2$s: next scheduled date and time */
          esc_html__('Frequency: %1$s. Next scan: %2$s.', 'mailpn'),
          esc_html(self::frequency_label()),
          esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next))
        );
        ?>
      <?php else : ?>
        <?php esc_html_e('The scan is enabled and will be scheduled shortly.', 'mailpn'); ?>
      <?php endif; ?>
    </p>

    <?php if (!empty($last) && is_array($last)) : ?>
      <div class="mailpn-spam-scan-last">
        <p>
          <strong><?php esc_html_e('Last scan:', 'mailpn'); ?></strong>
          <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), intval($last['time']))); ?>
          —
          <?php self::render_status_summary($last); ?>
        </p>
        <?php self::render_result_detail($last); ?>
      </div>
    <?php else : ?>
      <p class="mailpn-color-gray"><?php esc_html_e('No scan has run yet. Click "Run now" to run the first one.', 'mailpn'); ?></p>
    <?php endif; ?>

    <?php
    if (class_exists('MAILPN_Review_History')) {
      MAILPN_Review_History::render_history_list(MAILPN_Review_History::TYPE_SPAM_SCAN, 20);
    }
  }

  private static function render_status_summary($run) {
    if ($run['status'] === 'ok') {
      ?><span class="mailpn-color-success"><?php esc_html_e('All checks passed.', 'mailpn'); ?></span><?php
    } elseif ($run['status'] === 'issues') {
      $count = 0;
      foreach ($run['problems'] as $problem) {
        if ($problem['severity'] === 'problem') {
          $count++;
        }
      }
      ?><span class="mailpn-color-error"><?php echo esc_html(sprintf(/* translators: %d: number of problems */ __('%d problem(s) found.', 'mailpn'), $count)); ?></span><?php
    } else {
      ?><span class="mailpn-color-warning"><?php esc_html_e('Passed with warnings.', 'mailpn'); ?></span><?php
    }
  }

  /**
   * Check list + problem list of one scan result. Public since
   * 1.0.242: the review history detail view renders stored scans
   * through it.
   */
  public static function render_result_detail($run) {
    $labels = [
      'spf' => __('SPF', 'mailpn'),
      'dkim' => __('DKIM', 'mailpn'),
      'dmarc' => __('DMARC', 'mailpn'),
      'blacklist_ip' => __('IP blocklists', 'mailpn'),
      'blacklist_domain' => __('Domain blocklists', 'mailpn'),
      'rates' => __('Bounce & complaint rates (30 days)', 'mailpn'),
    ];
    ?>
    <ul class="mailpn-spam-scan-checks">
      <?php foreach ($labels as $key => $label) : ?>
        <?php if (!isset($run['checks'][$key])) { continue; } ?>
        <?php $check = $run['checks'][$key]; ?>
        <li>
          <strong><?php echo esc_html($label); ?>:</strong>
          <?php if ($check['status'] === 'passed') : ?>
            <span class="mailpn-color-success"><?php echo esc_html($check['message']); ?></span>
          <?php elseif ($check['status'] === 'failed') : ?>
            <span class="mailpn-color-error"><?php echo esc_html($check['message']); ?></span>
          <?php elseif ($check['status'] === 'warning') : ?>
            <span class="mailpn-color-warning"><?php echo esc_html($check['message']); ?></span>
          <?php else : ?>
            <span class="mailpn-color-gray"><?php echo esc_html($check['message']); ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!empty($run['problems'])) : ?>
      <ul class="mailpn-spam-scan-problems">
        <?php foreach ($run['problems'] as $problem) : ?>
          <li class="<?php echo $problem['severity'] === 'problem' ? 'mailpn-color-error' : 'mailpn-color-warning'; ?>"><?php echo esc_html($problem['message']); ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php
  }
}
