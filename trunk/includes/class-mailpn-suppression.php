<?php
/**
 * Suppression list.
 *
 * Addresses that must not receive campaign email again: hard bounces,
 * complaints, unsubscribes and manual entries. Checked when queueing and
 * again right before sending (system emails such as password resets bypass
 * the check in the sender, see MAILPN_Mailing::mailpn_sender_run()).
 *
 * @link       padresenlanube.com/
 * @since      1.0.121
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Suppression {

  const DB_VERSION = '1';

  /**
   * Reasons that suppress immediately. Soft bounces only suppress once the
   * counter reaches SOFT_BOUNCE_LIMIT.
   */
  const REASONS = ['hard_bounce', 'complaint', 'unsubscribe', 'manual', 'soft_bounce'];

  const SOFT_BOUNCE_LIMIT = 3;

  public static function table_name() {
    global $wpdb;
    return $wpdb->prefix . 'mailpn_suppression';
  }

  /**
   * Create the table if needed. Safe to call on every admin load: it exits
   * early once the stored DB version matches.
   */
  public static function maybe_create_table() {
    if (get_option('mailpn_suppression_db_version') === self::DB_VERSION) {
      return;
    }

    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table = self::table_name();
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table} (
      id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      email_hash char(64) NOT NULL,
      email varchar(191) NOT NULL,
      reason varchar(32) NOT NULL DEFAULT 'manual',
      source varchar(64) NOT NULL DEFAULT '',
      soft_bounce_count int(11) NOT NULL DEFAULT 0,
      created_at datetime NOT NULL,
      updated_at datetime NOT NULL,
      PRIMARY KEY  (id),
      UNIQUE KEY email_hash (email_hash)
    ) {$charset_collate};";

    dbDelta($sql);
    update_option('mailpn_suppression_db_version', self::DB_VERSION);

    // Emails sent before 1.0.121 carry an unsigned open-tracking pixel.
    // Accept those for 30 days from the first admin load after updating.
    if (!get_option('mailpn_open_tracking_unsigned_until')) {
      update_option('mailpn_open_tracking_unsigned_until', time() + 30 * DAY_IN_SECONDS);
    }
  }

  private static function normalize_email($email) {
    return strtolower(trim(sanitize_email($email)));
  }

  private static function email_hash($email) {
    return hash('sha256', self::normalize_email($email));
  }

  /**
   * Add (or update) a suppressed address.
   *
   * @param string $email  Email address.
   * @param string $reason One of self::REASONS.
   * @param string $source Origin, e.g. 'unsubscribe-link', 'brevo-webhook'.
   * @return bool
   */
  public static function add($email, $reason = 'manual', $source = '') {
    $email = self::normalize_email($email);
    if (!is_email($email)) {
      return false;
    }
    if (!in_array($reason, self::REASONS, true)) {
      $reason = 'manual';
    }

    self::maybe_create_table();

    global $wpdb;
    $table = self::table_name();
    $hash = self::email_hash($email);
    $now = current_time('mysql');

    $existing_id = $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM {$table} WHERE email_hash = %s",
      $hash
    ));

    if ($existing_id) {
      return false !== $wpdb->update(
        $table,
        [
          'email'      => $email,
          'reason'     => $reason,
          'source'     => sanitize_text_field($source),
          'updated_at' => $now,
        ],
        ['id' => intval($existing_id)],
        ['%s', '%s', '%s', '%s'],
        ['%d']
      );
    }

    return false !== $wpdb->insert(
      $table,
      [
        'email_hash'        => $hash,
        'email'             => $email,
        'reason'            => $reason,
        'source'            => sanitize_text_field($source),
        'soft_bounce_count' => 0,
        'created_at'        => $now,
        'updated_at'        => $now,
      ],
      ['%s', '%s', '%s', '%s', '%d', '%s', '%s']
    );
  }

  /**
   * Record a soft bounce; the address becomes suppressed at the limit.
   *
   * @return bool Whether the address is suppressed after this bounce.
   */
  public static function record_soft_bounce($email, $source = '') {
    $email = self::normalize_email($email);
    if (!is_email($email)) {
      return false;
    }

    self::maybe_create_table();

    global $wpdb;
    $table = self::table_name();
    $hash = self::email_hash($email);
    $now = current_time('mysql');

    $row = $wpdb->get_row($wpdb->prepare(
      "SELECT id, reason, soft_bounce_count FROM {$table} WHERE email_hash = %s",
      $hash
    ));

    if (!$row) {
      $wpdb->insert(
        $table,
        [
          'email_hash'        => $hash,
          'email'             => $email,
          'reason'            => 'soft_bounce',
          'source'            => sanitize_text_field($source),
          'soft_bounce_count' => 1,
          'created_at'        => $now,
          'updated_at'        => $now,
        ],
        ['%s', '%s', '%s', '%s', '%d', '%s', '%s']
      );
      return self::SOFT_BOUNCE_LIMIT <= 1;
    }

    $count = intval($row->soft_bounce_count) + 1;
    $wpdb->update(
      $table,
      [
        'soft_bounce_count' => $count,
        'source'            => sanitize_text_field($source),
        'updated_at'        => $now,
      ],
      ['id' => intval($row->id)],
      ['%d', '%s', '%s'],
      ['%d']
    );

    return $row->reason !== 'soft_bounce' || $count >= self::SOFT_BOUNCE_LIMIT;
  }

  public static function is_suppressed($email) {
    $email = self::normalize_email($email);
    if (!is_email($email)) {
      return false;
    }
    // Table not created yet (fresh update, no admin load): nothing can be
    // suppressed, and we avoid a query against a missing table.
    if (get_option('mailpn_suppression_db_version') !== self::DB_VERSION) {
      return false;
    }

    global $wpdb;
    $table = self::table_name();
    $row = $wpdb->get_row($wpdb->prepare(
      "SELECT reason, soft_bounce_count FROM {$table} WHERE email_hash = %s",
      self::email_hash($email)
    ));

    if (!$row) {
      return false;
    }

    return $row->reason !== 'soft_bounce' || intval($row->soft_bounce_count) >= self::SOFT_BOUNCE_LIMIT;
  }

  /**
   * Suppression reason for an address, or '' when not suppressed.
   * Soft bounces only count once they reach SOFT_BOUNCE_LIMIT.
   * @since 1.0.139
   */
  public static function reason_for($email) {
    $email = self::normalize_email($email);
    if (!is_email($email) || get_option('mailpn_suppression_db_version') !== self::DB_VERSION) {
      return '';
    }
    global $wpdb;
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The email value uses a %s placeholder; only the internal table name (self::table_name()) is concatenated, and the %i identifier placeholder needs WP 6.2+ while MailPN supports WP 5.3+.
    $row = $wpdb->get_row($wpdb->prepare(
      // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- See the note above: value uses %s, only the internal table name is concatenated.
      "SELECT reason, soft_bounce_count FROM " . self::table_name() . " WHERE email_hash = %s",
      self::email_hash($email)
    ));
    if (!$row) {
      return '';
    }
    if ($row->reason === 'soft_bounce' && intval($row->soft_bounce_count) < self::SOFT_BOUNCE_LIMIT) {
      return '';
    }
    return $row->reason;
  }

  public static function remove($email) {
    if (get_option('mailpn_suppression_db_version') !== self::DB_VERSION) {
      return false;
    }

    global $wpdb;
    return false !== $wpdb->delete(
      self::table_name(),
      ['email_hash' => self::email_hash($email)],
      ['%s']
    );
  }

  public static function count_suppressed() {
    if (get_option('mailpn_suppression_db_version') !== self::DB_VERSION) {
      return 0;
    }

    global $wpdb;
    $table = self::table_name();
    $limit = self::SOFT_BOUNCE_LIMIT;
    return intval($wpdb->get_var(
      "SELECT COUNT(*) FROM {$table} WHERE reason <> 'soft_bounce' OR soft_bounce_count >= {$limit}"
    ));
  }
}
