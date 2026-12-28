<?php
/**
 * Persistent history for MailPN's email reviews.
 *
 * Both review features of Settings → Email Security & Deliverability
 * — the scheduled spam scan (MAILPN_Spam_Scan) and the email audit
 * (MAILPN_Mail_Audit) — store every run here, in the plugin's own
 * table mailpn_review_history, as a structured record: date, trigger
 * (scheduled or manual), overall status, a one-line summary and the
 * full findings of the run. The settings panels read their history
 * lists from this table, and each run's detail can be opened from
 * the list.
 *
 * Retention is generous and pruned automatically after every new
 * record: a run is only deleted when there are more than
 * RETENTION_PER_TYPE newer runs of the same type AND the run is
 * older than a year, so the history always keeps at least the last
 * year and at least the last 200 runs of each type.
 *
 * The spam scan history that 1.0.241 kept as a 12-entry ring in the
 * mailpn_spam_scan_history option is migrated into this table on
 * first use (see migrate_legacy_spam_scan_history()), without losing
 * a single stored scan.
 *
 * @link       padresenlanube.com/
 * @since      1.0.242
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Review_History {

  /** Schema version of the history table. */
  const DB_VERSION = '1.0';

  /** Runs of each type that are always kept, however old they are. */
  const RETENTION_PER_TYPE = 200;

  /** Runs younger than this are always kept, however many exist. */
  const RETENTION_MIN_AGE = YEAR_IN_SECONDS;

  const TYPE_SPAM_SCAN = 'spam_scan';

  const TYPE_MAIL_AUDIT = 'mail_audit';

  /** Whether the table has been ensured in this request. */
  private static $table_ready = false;

  /**
   * Full name of this plugin's review history table.
   *
   * @return string
   */
  public static function table_name() {
    global $wpdb;
    return $wpdb->prefix . 'mailpn_review_history';
  }

  /**
   * Create or update the history table (dbDelta). Runs on
   * activation and lazily the first time the history is used after
   * an update, tracked by a stored schema version.
   */
  public static function maybe_create_table() {
    if (self::$table_ready) {
      return;
    }
    if (get_option('mailpn_review_history_db_version', '') === self::DB_VERSION) {
      self::$table_ready = true;
      return;
    }
    global $wpdb;
    $table = self::table_name();
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
      id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
      review_type VARCHAR(20) NOT NULL,
      trigger_type VARCHAR(20) NOT NULL DEFAULT 'manual',
      status VARCHAR(20) NOT NULL DEFAULT 'ok',
      summary VARCHAR(255) NOT NULL DEFAULT '',
      score SMALLINT DEFAULT NULL,
      findings LONGTEXT NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY  (id),
      KEY review_type (review_type),
      KEY created_at (created_at),
      KEY type_created (review_type, created_at)
    ) {$charset_collate};";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    update_option('mailpn_review_history_db_version', self::DB_VERSION);
    self::$table_ready = true;
  }

  /** Ensure the table exists before reading or writing (lazy, once per request). */
  private static function ensure_table() {
    if (!self::$table_ready) {
      self::maybe_create_table();
    }
  }

  /* ──────────────────────────────────
     Recording
     ────────────────────────────────── */

  /**
   * Store one review run and prune the history to the retention
   * policy.
   *
   * @param string   $type    self::TYPE_SPAM_SCAN or self::TYPE_MAIL_AUDIT.
   * @param string   $trigger 'cron' (scheduled) or 'manual'.
   * @param string   $status  'ok', 'warnings' or 'issues'.
   * @param string   $summary One-line human summary of the run.
   * @param array    $findings Full structured findings of the run.
   *                           Must carry a 'problems' map
   *                           (key => ['severity' => 'problem'|'warning',
   *                           'message' => string]) so runs can be
   *                           compared with each other.
   * @param int|null $score   Optional 0-100 score (email audit).
   * @return int The new record ID, or 0 when the insert failed.
   */
  public static function record($type, $trigger, $status, $summary, $findings, $score = null) {
    self::ensure_table();
    global $wpdb;

    $types = [self::TYPE_SPAM_SCAN, self::TYPE_MAIL_AUDIT];
    if (!in_array($type, $types, true)) {
      return 0;
    }
    if (!in_array($status, ['ok', 'warnings', 'issues'], true)) {
      $status = 'ok';
    }

    $data = [
      'review_type'  => $type,
      'trigger_type' => $trigger === 'cron' ? 'cron' : 'manual',
      'status'       => $status,
      'summary'      => mb_substr((string) $summary, 0, 255),
      'findings'     => wp_json_encode(is_array($findings) ? $findings : []),
      'created_at'   => current_time('mysql'),
    ];
    $formats = ['%s', '%s', '%s', '%s', '%s', '%s'];
    if ($score !== null) {
      // Only written when a score exists, so score-less runs keep
      // the column's NULL instead of a formatted 0.
      $data['score'] = max(0, min(100, intval($score)));
      $formats[] = '%d';
    }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
    $inserted = $wpdb->insert(self::table_name(), $data, $formats);
    if (!$inserted) {
      return 0;
    }
    $id = intval($wpdb->insert_id);

    self::prune($type);

    return $id;
  }

  /**
   * Automatic pruning, per the retention policy in the class header:
   * a run is deleted only when it is beyond the newest
   * RETENTION_PER_TYPE runs of its type AND older than
   * RETENTION_MIN_AGE.
   */
  private static function prune($type) {
    global $wpdb;
    $table = self::table_name();

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $boundary_id = $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM {$table} WHERE review_type = %s ORDER BY id DESC LIMIT 1 OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $type,
      self::RETENTION_PER_TYPE - 1
    ));
    if (!$boundary_id) {
      return;
    }

    $cutoff = date_i18n('Y-m-d H:i:s', time() - self::RETENTION_MIN_AGE);
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $wpdb->query($wpdb->prepare(
      "DELETE FROM {$table} WHERE review_type = %s AND id <= %d AND created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $type,
      intval($boundary_id),
      $cutoff
    ));
  }

  /* ──────────────────────────────────
     Reading
     ────────────────────────────────── */

  /**
   * Decode one raw table row into the shape the panels use.
   */
  private static function decode_row($row, $with_findings = true) {
    if (!$row) {
      return null;
    }
    $findings = json_decode((string) $row->findings, true);
    return [
      'id'           => intval($row->id),
      'review_type'  => (string) $row->review_type,
      'trigger_type' => (string) $row->trigger_type,
      'status'       => (string) $row->status,
      'summary'      => (string) $row->summary,
      'score'        => $row->score === null ? null : intval($row->score),
      'findings'     => $with_findings ? (is_array($findings) ? $findings : []) : [],
      'time'         => strtotime((string) $row->created_at),
      'created_at'   => (string) $row->created_at,
    ];
  }

  /**
   * Newest runs of one type.
   *
   * @return array[] List of decoded runs (see decode_row()).
   */
  public static function get_runs($type, $limit = 20, $offset = 0, $with_findings = false) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $rows = $wpdb->get_results($wpdb->prepare(
      "SELECT * FROM " . self::table_name() . " WHERE review_type = %s ORDER BY id DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $type,
      max(1, intval($limit)),
      max(0, intval($offset))
    ));
    $runs = [];
    if (is_array($rows)) {
      foreach ($rows as $row) {
        $runs[] = self::decode_row($row, $with_findings);
      }
    }
    return $runs;
  }

  /** One run by ID, or null. */
  public static function get_run($id, $with_findings = true) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $row = $wpdb->get_row($wpdb->prepare(
      'SELECT * FROM ' . self::table_name() . ' WHERE id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      intval($id)
    ));
    return self::decode_row($row, $with_findings);
  }

  /** The newest run of a type, or null when none exists. */
  public static function latest($type) {
    $runs = self::get_runs($type, 1, 0, true);
    return !empty($runs) ? $runs[0] : null;
  }

  /** The run of a type immediately older than the given run ID, or null. */
  public static function previous($type, $before_id) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    $row = $wpdb->get_row($wpdb->prepare(
      'SELECT * FROM ' . self::table_name() . ' WHERE review_type = %s AND id < %d ORDER BY id DESC LIMIT 1', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $type,
      intval($before_id)
    ));
    return self::decode_row($row, true);
  }

  /** Total stored runs of a type. */
  public static function count_runs($type) {
    self::ensure_table();
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
    return intval($wpdb->get_var($wpdb->prepare(
      'SELECT COUNT(*) FROM ' . self::table_name() . ' WHERE review_type = %s', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name comes from this class, not from user input.
      $type
    )));
  }

  /* ──────────────────────────────────
     Comparison between two runs
     ────────────────────────────────── */

  /**
   * Compare the problem sets of two runs (current vs previous) by
   * finding key: 'new' keys are problems now that were not problems
   * in the previous run, 'resolved' the opposite, 'persistent' keys
   * are problems in both. Only entries of the findings 'problems'
   * map take part.
   *
   * @param array $current_findings  Findings of the newer run.
   * @param array $previous_findings Findings of the older run.
   * @return array{new: string[], resolved: string[], persistent: string[]}
   */
  public static function compare_problems($current_findings, $previous_findings) {
    $current = isset($current_findings['problems']) && is_array($current_findings['problems']) ? array_keys($current_findings['problems']) : [];
    $previous = isset($previous_findings['problems']) && is_array($previous_findings['problems']) ? array_keys($previous_findings['problems']) : [];
    return [
      'new'        => array_values(array_diff($current, $previous)),
      'resolved'   => array_values(array_diff($previous, $current)),
      'persistent' => array_values(array_intersect($current, $previous)),
    ];
  }

  /* ──────────────────────────────────
     Legacy migration (spam scan history ring from 1.0.241)
     ────────────────────────────────── */

  /**
   * Import the scans that 1.0.241 stored in the
   * mailpn_spam_scan_history option (a 12-entry ring, newest first)
   * into this table, oldest first so the record IDs keep the
   * chronological order. Runs once, guarded by the
   * mailpn_review_history_migrated option; the legacy option itself
   * is left untouched.
   *
   * @return int Number of imported scans.
   */
  public static function migrate_legacy_spam_scan_history() {
    if (get_option('mailpn_review_history_migrated', '') === '1') {
      return 0;
    }
    self::ensure_table();

    $legacy = get_option('mailpn_spam_scan_history', []);
    $imported = 0;
    if (is_array($legacy) && !empty($legacy)) {
      global $wpdb;
      foreach (array_reverse($legacy) as $entry) {
        if (!is_array($entry) || empty($entry['time'])) {
          continue;
        }
        $status = isset($entry['status']) && in_array($entry['status'], ['ok', 'warnings', 'issues'], true) ? $entry['status'] : 'ok';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert(
          self::table_name(),
          [
            'review_type'  => self::TYPE_SPAM_SCAN,
            'trigger_type' => (isset($entry['source']) && $entry['source'] === 'manual') ? 'manual' : 'cron',
            'status'       => $status,
            'summary'      => self::spam_scan_summary($entry),
            'findings'     => wp_json_encode($entry),
            'created_at'   => date_i18n('Y-m-d H:i:s', intval($entry['time'])),
          ],
          ['%s', '%s', '%s', '%s', '%s', '%s']
        );
        if ($inserted) {
          $imported++;
        }
      }
    }

    update_option('mailpn_review_history_migrated', '1');
    return $imported;
  }

  /**
   * One-line summary for a spam scan result array, used by the
   * migration and by MAILPN_Spam_Scan when recording new runs.
   */
  public static function spam_scan_summary($result) {
    $problems = 0;
    $warnings = 0;
    if (!empty($result['problems']) && is_array($result['problems'])) {
      foreach ($result['problems'] as $problem) {
        if (isset($problem['severity']) && $problem['severity'] === 'problem') {
          $problems++;
        } else {
          $warnings++;
        }
      }
    }
    if ($problems > 0) {
      /* translators: %d: number of problems */
      return sprintf(__('Spam scan: %d problem(s) found.', 'mailpn'), $problems);
    }
    if ($warnings > 0) {
      return __('Spam scan: passed with warnings.', 'mailpn');
    }
    return __('Spam scan: all checks passed.', 'mailpn');
  }

  /* ──────────────────────────────────
     Shared rendering for the settings panels
     ────────────────────────────────── */

  /**
   * History list shared by both review panels: one row per run
   * (date, trigger, summary) with a "Details" button that loads the
   * run's full detail through the mailpn_review_history_detail AJAX
   * case into the container below the row.
   *
   * @param string $type  Review type.
   * @param int    $limit How many runs to list.
   */
  public static function render_history_list($type, $limit = 20) {
    $runs = self::get_runs($type, $limit, 0, false);
    $total = self::count_runs($type);
    if (empty($runs)) {
      return;
    }
    ?>
    <div class="mailpn-review-history mailpn-mt-20">
      <p>
        <strong><?php esc_html_e('History', 'mailpn'); ?></strong>
        <?php
        printf(
          /* translators: %s: total number of stored runs */
          esc_html__('(%s stored)', 'mailpn'),
          esc_html(number_format_i18n($total))
        );
        ?>
      </p>
      <ul class="mailpn-review-history-list">
        <?php foreach ($runs as $run) : ?>
          <li class="mailpn-review-history-item">
            <span class="mailpn-review-history-when">
              <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $run['time'])); ?>
              (<?php echo $run['trigger_type'] === 'manual' ? esc_html__('manual', 'mailpn') : esc_html__('scheduled', 'mailpn'); ?>)
            </span>
            —
            <span class="mailpn-review-history-summary"><?php echo esc_html($run['summary']); ?></span>
            <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-review-history-detail-btn" data-run-id="<?php echo esc_attr($run['id']); ?>">
              <?php esc_html_e('Details', 'mailpn'); ?>
            </button>
            <div class="mailpn-review-history-detail mailpn-display-none-soft" id="mailpn-review-history-detail-<?php echo esc_attr($run['id']); ?>"></div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($total > count($runs)) : ?>
        <p class="mailpn-color-gray">
          <?php
          printf(
            /* translators: %1$d: runs listed, %2$d: total stored runs */
            esc_html__('Showing the %1$d most recent runs of %2$d stored.', 'mailpn'),
            count($runs),
            $total
          );
          ?>
        </p>
      <?php endif; ?>
    </div>
    <?php
  }

  /**
   * Full detail HTML for one stored run, used by the
   * mailpn_review_history_detail AJAX case. Dispatches to the
   * renderer of the feature that produced the run.
   */
  public static function render_run_detail($run) {
    if (!$run) {
      ?><p class="mailpn-color-error"><?php esc_html_e('That history entry could not be found.', 'mailpn'); ?></p><?php
      return;
    }
    if ($run['review_type'] === self::TYPE_SPAM_SCAN && class_exists('MAILPN_Spam_Scan')) {
      $scan = is_array($run['findings']) ? $run['findings'] : [];
      $scan['time'] = $run['time'];
      $scan['status'] = $run['status'];
      MAILPN_Spam_Scan::render_result_detail($scan);
      return;
    }
    if ($run['review_type'] === self::TYPE_MAIL_AUDIT && class_exists('MAILPN_Mail_Audit')) {
      MAILPN_Mail_Audit::render_audit_detail(is_array($run['findings']) ? $run['findings'] : []);
      return;
    }
    ?><p class="mailpn-color-error"><?php esc_html_e('That history entry could not be displayed.', 'mailpn'); ?></p><?php
  }
}
