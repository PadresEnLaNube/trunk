<?php
/**
 * Activity History (audit trail) for MailPN.
 *
 * Records the significant actions carried out through this plugin
 * (settings saves and created, updated, deleted or status-changed
 * items) in the plugin's own database table, mailpn_activity_history, and renders
 * the history viewer on the plugin settings page.
 *
 * The history only records while it is enabled in
 * Settings > System ("Enable activity history"). While the switch is
 * off, nothing is written.
 *
 * Part of the shared PN suite activity-history pattern that lives in
 * the BasePN seed (BASEPN_Activity_History); every suite plugin ships
 * its own copy with its own table, so each plugin also works alone.
 *
 * @link       padresenlanube.com/
 * @since      1.0.213
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube
 */

if (!defined('ABSPATH')) {
	exit;
}

if (!class_exists('MAILPN_Activity_History')) {

	class MAILPN_Activity_History {

		/** Schema version of the history table. */
		const DB_VERSION = '1.0';

		/** Post IDs whose status change was already logged in this request. */
		private static $status_logged = [];

		/** Whether the table has been ensured in this request. */
		private static $table_ready = false;

		/**
		 * Full name of this plugin's history table.
		 *
		 * @return string
		 */
		public static function table_name() {
			global $wpdb;
			return $wpdb->prefix . 'mailpn_activity_history';
		}

		/**
		 * Whether activity history recording is enabled
		 * (Settings > System). Nothing is written while this is off.
		 *
		 * @return bool
		 */
		public static function enabled() {
			$value = get_option('mailpn_activity_history_enabled', '');
			return in_array($value, ['on', '1', 'yes', 1, true], true);
		}

		/**
		 * Create or update the history table (dbDelta). Runs on
		 * activation and lazily the first time the history is used
		 * after an update, tracked by a stored schema version.
		 */
		public static function maybe_create_table() {
			if (get_option('mailpn_activity_history_db_version', '') === self::DB_VERSION) {
				self::$table_ready = true;
				return;
			}
			global $wpdb;
			$table           = self::table_name();
			$charset_collate = $wpdb->get_charset_collate();
			$sql             = "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				user_id BIGINT(20) UNSIGNED DEFAULT 0,
				user_name VARCHAR(255) DEFAULT '',
				action_type VARCHAR(50) NOT NULL,
				object_type VARCHAR(50) DEFAULT '',
				object_id BIGINT(20) UNSIGNED DEFAULT 0,
				object_title VARCHAR(255) DEFAULT '',
				description TEXT NOT NULL,
				ip_address VARCHAR(45) DEFAULT '',
				created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY action_type (action_type),
				KEY object_type (object_type),
				KEY user_id (user_id),
				KEY created_at (created_at)
			) {$charset_collate};";
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta($sql);
			update_option('mailpn_activity_history_db_version', self::DB_VERSION);
			self::$table_ready = true;
		}

		/** Ensure the table exists before reading or writing (lazy, once per request). */
		private static function ensure_table() {
			if (!self::$table_ready) {
				self::maybe_create_table();
			}
		}

		/**
		 * Record one history entry. No-op while the history is off.
		 *
		 * @param string $action_type  create|update|delete|settings|status_change|import|export or a plugin-specific key.
		 * @param string $object_type  Object kind (post type slug, 'setting', ...).
		 * @param int    $object_id    Object ID (0 when not applicable).
		 * @param string $object_title Human-readable object label.
		 * @param string $description  Short description of the change.
		 */
		public static function log($action_type, $object_type, $object_id, $object_title, $description) {
			if (!self::enabled()) {
				return;
			}
			self::ensure_table();
			global $wpdb;
			$user      = wp_get_current_user();
			$user_id   = $user ? $user->ID : 0;
			$user_name = ($user && $user->exists()) ? $user->display_name : __('System', 'mailpn');
			$ip        = '';
			if (!empty($_SERVER['REMOTE_ADDR'])) {
				$ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				self::table_name(),
				[
					'user_id'      => $user_id,
					'user_name'    => $user_name,
					'action_type'  => sanitize_key($action_type),
					'object_type'  => sanitize_key($object_type),
					'object_id'    => absint($object_id),
					'object_title' => sanitize_text_field($object_title),
					'description'  => sanitize_textarea_field($description),
					'ip_address'   => $ip,
					'created_at'   => current_time('mysql'),
				],
				['%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s']
			);
		}

		/**
		 * Retrieve history entries with filtering, search, sorting
		 * and pagination.
		 *
		 * @param array $args action_type, object_type, search, date_from,
		 *                    date_to, sort_column, sort_direction,
		 *                    per_page, page.
		 * @return array {items, total, pages, has_more}
		 */
		public static function get_logs($args = []) {
			global $wpdb;
			$args = wp_parse_args($args, [
				'action_type'    => '',
				'object_type'    => '',
				'search'         => '',
				'date_from'      => '',
				'date_to'        => '',
				'sort_column'    => 'created_at',
				'sort_direction' => 'desc',
				'per_page'       => 20,
				'page'           => 1,
			]);

			$table  = self::table_name();
			$where  = [];
			$values = [];

			if (!empty($args['action_type'])) {
				$where[]  = 'action_type = %s';
				$values[] = sanitize_key($args['action_type']);
			}
			if (!empty($args['object_type'])) {
				$where[]  = 'object_type = %s';
				$values[] = sanitize_key($args['object_type']);
			}
			if (!empty($args['search'])) {
				$like     = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
				$where[]  = '(object_title LIKE %s OR description LIKE %s OR user_name LIKE %s)';
				$values[] = $like;
				$values[] = $like;
				$values[] = $like;
			}
			if (!empty($args['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $args['date_from'])) {
				$where[]  = 'created_at >= %s';
				$values[] = $args['date_from'] . ' 00:00:00';
			}
			if (!empty($args['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $args['date_to'])) {
				$where[]  = 'created_at <= %s';
				$values[] = $args['date_to'] . ' 23:59:59';
			}

			$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

			$sort_columns = [
				'created_at'  => 'created_at',
				'user_name'   => 'user_name',
				'action_type' => 'action_type',
			];
			$sort_column    = isset($sort_columns[$args['sort_column']]) ? $sort_columns[$args['sort_column']] : 'created_at';
			$sort_direction = strtolower((string) $args['sort_direction']) === 'asc' ? 'ASC' : 'DESC';
			$per_page       = max(1, min(100, intval($args['per_page'])));
			$page           = max(1, intval($args['page']));
			$offset         = ($page - 1) * $per_page;

			if (!empty($values)) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
				$count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} {$where_sql}", $values));
			} else {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
			}

			$query        = "SELECT * FROM {$table} {$where_sql} ORDER BY {$sort_column} {$sort_direction}, id {$sort_direction} LIMIT %d OFFSET %d";
			$query_values = array_merge($values, [$per_page, $offset]);
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$items = $wpdb->get_results($wpdb->prepare($query, $query_values));

			$pages = (int) ceil($count / $per_page);
			return [
				'items'    => $items ? $items : [],
				'total'    => $count,
				'pages'    => $pages,
				'has_more' => $page < $pages,
			];
		}

		/** Total recorded entries (0 when the table does not exist yet). */
		public static function total_entries() {
			global $wpdb;
			$table = self::table_name();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
			if (!$exists) {
				return 0;
			}
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
		}

		/** Action type keys and labels used by this plugin's history. */
		public static function get_action_types() {
			return [
				'create'        => __('Created', 'mailpn'),
				'update'        => __('Updated', 'mailpn'),
				'delete'        => __('Deleted', 'mailpn'),
				'settings'      => __('Settings', 'mailpn'),
				'status_change' => __('Status change', 'mailpn'),
				'import'        => __('Import', 'mailpn'),
				'export'        => __('Export', 'mailpn'),
			];
		}

		/** Object type keys and labels: this plugin's own post types plus generic kinds. */
		public static function get_object_types() {
			$types = [];
			foreach (self::cpt_map() as $slug => $name) {
				$types[$slug] = $name;
			}
			$types['setting'] = __('Setting', 'mailpn');
			return $types;
		}

		/**
		 * Map of this plugin's post types (slug => label) whose saves
		 * are recorded. Read from the plugin's CPT registry constant.
		 *
		 * @return array
		 */
		public static function cpt_map() {
			$map = [];
			if (defined('MAILPN_CPTS')) {
				foreach (MAILPN_CPTS as $slug => $name) {
					$map[$slug] = $name;
				}
			}
			return $map;
		}

		/* ---------------------------------------------------------------- */
		/* Recording hooks                                                  */
		/* ---------------------------------------------------------------- */

		/** Register every recording hook. Called once while the plugin loads. */
		public static function boot() {
			add_action('init', [__CLASS__, 'maybe_schedule_prune']);
			add_action('mailpn_activity_history_prune_cron', [__CLASS__, 'cron_prune']);
			foreach (array_keys(self::cpt_map()) as $cpt) {
				add_action('save_post_' . $cpt, [__CLASS__, 'on_save_post'], 999, 3);
			}
			add_action('trashed_post', [__CLASS__, 'on_trash_post']);
			add_action('delete_post', [__CLASS__, 'on_delete_post']);
			add_action('transition_post_status', [__CLASS__, 'on_status_change'], 10, 3);
			add_action('mailpn_form_save', [__CLASS__, 'on_form_save'], 10, 5);
		}

		/** Schedule the daily pruning cron when it is not scheduled yet. */
		public static function maybe_schedule_prune() {
			if (!wp_next_scheduled('mailpn_activity_history_prune_cron')) {
				wp_schedule_event(time(), 'daily', 'mailpn_activity_history_prune_cron');
			}
		}

		/** Cron callback: delete entries older than the retention setting. */
		public static function cron_prune() {
			$days = (int) get_option('mailpn_activity_history_retention', 90);
			if ($days <= 0) {
				return;
			}
			self::ensure_table();
			global $wpdb;
			$table = self::table_name();
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE created_at < %s", gmdate('Y-m-d H:i:s', strtotime("-{$days} days"))));
		}

		/** Settings saves arrive through the plugin's shared form-save action. */
		public static function on_form_save($object_id, $data, $form_type, $form_subtype = '', $post_type = '') {
			if ($form_type !== 'option') {
				return;
			}
			self::log('settings', 'setting', 0, __('Settings', 'mailpn'), __('Settings updated', 'mailpn'));
		}

		/** Record creations and updates of this plugin's own post types. */
		public static function on_save_post($post_id, $post, $update) {
			if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
				return;
			}
			if (!$post || wp_is_post_revision($post_id)) {
				return;
			}
			$map = self::cpt_map();
			if (!isset($map[$post->post_type])) {
				return;
			}
			if (!in_array($post->post_status, ['publish', 'draft', 'private', 'pending', 'future'], true)) {
				return;
			}
			// A status change in the same request already tells the story.
			if ($update && !empty(self::$status_logged[$post_id])) {
				return;
			}
			$action = $update ? 'update' : 'create';
			$label  = $update ? __('Updated', 'mailpn') : __('Created', 'mailpn');
			self::log(
				$action,
				$post->post_type,
				$post_id,
				$post->post_title,
				sprintf('%s %s #%d', $label, $map[$post->post_type], $post_id)
			);
		}

		/** Record status changes of this plugin's own post types. */
		public static function on_status_change($new_status, $old_status, $post) {
			if (!$post || wp_is_post_revision($post->ID)) {
				return;
			}
			$map = self::cpt_map();
			if (!isset($map[$post->post_type])) {
				return;
			}
			if ($new_status === $old_status || in_array($old_status, ['new', 'auto-draft', 'inherit'], true)) {
				return;
			}
			self::$status_logged[$post->ID] = true;
			self::log(
				'status_change',
				$post->post_type,
				$post->ID,
				$post->post_title,
				sprintf(
					/* translators: 1: Object type name. 2: Object ID. 3: Old status. 4: New status. */
					__('%1$s #%2$d status changed from %3$s to %4$s', 'mailpn'),
					$map[$post->post_type],
					$post->ID,
					$old_status,
					$new_status
				)
			);
		}

		/** Record trashing of this plugin's own post types. */
		public static function on_trash_post($post_id) {
			$post = get_post($post_id);
			if (!$post) {
				return;
			}
			$map = self::cpt_map();
			if (!isset($map[$post->post_type])) {
				return;
			}
			self::$status_logged[$post_id] = true;
			self::log(
				'delete',
				$post->post_type,
				$post_id,
				$post->post_title,
				sprintf('%s %s #%d', __('Trashed', 'mailpn'), $map[$post->post_type], $post_id)
			);
		}

		/** Record permanent deletions of this plugin's own post types. */
		public static function on_delete_post($post_id) {
			$post = get_post($post_id);
			if (!$post) {
				return;
			}
			$map = self::cpt_map();
			if (!isset($map[$post->post_type])) {
				return;
			}
			self::log(
				'delete',
				$post->post_type,
				$post_id,
				$post->post_title,
				sprintf('%s %s #%d', __('Deleted', 'mailpn'), $map[$post->post_type], $post_id)
			);
		}

		/* ---------------------------------------------------------------- */
		/* Viewer                                                           */
		/* ---------------------------------------------------------------- */

		/** Make sure the shared BasePN tables component class is available. */
		private static function ensure_component() {
			if (class_exists('BASEPN_Tables')) {
				return true;
			}
			if (defined('MAILPN_DIR')) {
				require_once MAILPN_DIR . 'includes/class-mailpn-tables-fallback.php';
			}
			return class_exists('BASEPN_Tables');
		}

		/** Render one history row for the component table. */
		public static function render_row($item) {
			$action_types = self::get_action_types();
			$object_types = self::get_object_types();
			$action_label = isset($action_types[$item->action_type]) ? $action_types[$item->action_type] : ucfirst(str_replace('_', ' ', $item->action_type));
			$object_label = isset($object_types[$item->object_type]) ? $object_types[$item->object_type] : $item->object_type;
			ob_start();
			?>
			<tr>
				<td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($item->created_at))); ?></td>
				<td><?php echo esc_html($item->user_name); ?></td>
				<td><?php echo esc_html($action_label); ?></td>
				<td>
					<?php echo esc_html($object_label); ?>
					<?php if (!empty($item->object_title)) : ?>
						&mdash; <?php echo esc_html($item->object_title); ?>
					<?php endif; ?>
					<?php if (!empty($item->object_id)) : ?>
						(#<?php echo esc_html($item->object_id); ?>)
					<?php endif; ?>
				</td>
				<td>
					<?php echo esc_html($item->description); ?>
					<?php if (!empty($item->ip_address)) : ?>
						<br><small><?php echo esc_html($item->ip_address); ?></small>
					<?php endif; ?>
				</td>
			</tr>
			<?php
			return ob_get_clean();
		}

		/** Render a set of history rows (or the empty-state row). */
		public static function render_rows($items) {
			if (empty($items)) {
				return '<tr><td colspan="5">' . esc_html__('No activity found.', 'mailpn') . '</td></tr>';
			}
			$html = '';
			foreach ($items as $item) {
				$html .= self::render_row($item);
			}
			return $html;
		}

		/**
		 * Component-table endpoint: returns the payload the shared
		 * BasePN tables component expects. The plugin's AJAX
		 * dispatcher has already verified the nonce and capability.
		 *
		 * @return array
		 */
		public static function ajax_table() {
			if (!current_user_can('manage_options')) {
				return ['error_key' => 'mailpn_activity_history_unauthorized'];
			}
			self::ensure_table();
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified by the plugin AJAX dispatcher.
			$page           = isset($_POST['page']) ? max(1, absint(wp_unslash($_POST['page']))) : 1;
			$per_page       = isset($_POST['per_page']) ? max(1, min(100, absint(wp_unslash($_POST['per_page'])))) : 20;
			$search         = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
			$sort_column    = isset($_POST['sort_column']) ? sanitize_key(wp_unslash($_POST['sort_column'])) : 'created_at';
			$sort_direction = isset($_POST['sort_direction']) ? sanitize_key(wp_unslash($_POST['sort_direction'])) : 'desc';
			$action_type    = isset($_POST['filter_action_type']) ? sanitize_key(wp_unslash($_POST['filter_action_type'])) : '';
			$date_from      = isset($_POST['ah_date_from']) ? sanitize_text_field(wp_unslash($_POST['ah_date_from'])) : '';
			$date_to        = isset($_POST['ah_date_to']) ? sanitize_text_field(wp_unslash($_POST['ah_date_to'])) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Missing

			$result       = self::get_logs([
				'action_type'    => $action_type,
				'search'         => $search,
				'date_from'      => $date_from,
				'date_to'        => $date_to,
				'sort_column'    => $sort_column,
				'sort_direction' => $sort_direction,
				'per_page'       => $per_page,
				'page'           => $page,
			]);
			$total_pages  = max(1, $result['pages']);
			$page         = max(1, min($page, $total_pages));
			$pagination   = '';
			if (self::ensure_component()) {
				$pagination = BASEPN_Tables::render_pagination($page, $total_pages, $result['total'], $per_page);
			}
			return [
				'error_key'       => '',
				'html'            => self::render_rows($result['items']),
				'pagination_html' => $pagination,
				'total_items'     => $result['total'],
				'total_pages'     => $total_pages,
				'current_page'    => $page,
			];
		}

		/**
		 * The history viewer block printed on the plugin settings
		 * page: a date filter plus the shared tables component (or a
		 * plain server-rendered table when the component is not
		 * available in this plugin).
		 */
		public static function render_admin_block() {
			if (!current_user_can('manage_options')) {
				return;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only date filter on an admin screen.
			$date_from = isset($_GET['ah_date_from']) ? sanitize_text_field(wp_unslash($_GET['ah_date_from'])) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$date_to = isset($_GET['ah_date_to']) ? sanitize_text_field(wp_unslash($_GET['ah_date_to'])) : '';
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
				$date_from = '';
			}
			if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
				$date_to = '';
			}
			?>
			<section class="mailpn-activity-history" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin:0 0 30px;">
				<h2 style="margin:0 0 8px;">
					<?php esc_html_e('Activity history', 'mailpn'); ?>
					<?php if (self::enabled()) : ?>
						<span>(<?php echo esc_html(number_format_i18n(self::total_entries())); ?>)</span>
					<?php endif; ?>
				</h2>
				<?php if (!self::enabled()) : ?>
					<p><?php esc_html_e('The activity history is off. Turn on "Enable activity history" in the System section above to start recording the actions carried out through this plugin.', 'mailpn'); ?></p>
				<?php else : ?>
					<?php self::ensure_table(); ?>
					<form method="get" style="margin: 10px 0;">
						<?php
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Keeping the current admin page in the date filter form.
						if (isset($_GET['page'])) {
							// phpcs:ignore WordPress.Security.NonceVerification.Recommended
							echo '<input type="hidden" name="page" value="' . esc_attr(sanitize_text_field(wp_unslash($_GET['page']))) . '" />';
						}
						?>
						<label><?php esc_html_e('From', 'mailpn'); ?> <input type="date" name="ah_date_from" value="<?php echo esc_attr($date_from); ?>" /></label>
						<label><?php esc_html_e('To', 'mailpn'); ?> <input type="date" name="ah_date_to" value="<?php echo esc_attr($date_to); ?>" /></label>
						<button type="submit" class="mailpn-btn mailpn-btn-mini"><?php esc_html_e('Filter by date', 'mailpn'); ?></button>
						<?php if ($date_from !== '' || $date_to !== '') : ?>
							<a href="<?php echo esc_url(remove_query_arg(['ah_date_from', 'ah_date_to'])); ?>"><?php esc_html_e('Clear', 'mailpn'); ?></a>
						<?php endif; ?>
					</form>
					<?php
					$first = self::get_logs([
						'date_from'      => $date_from,
						'date_to'        => $date_to,
						'sort_column'    => 'created_at',
						'sort_direction' => 'desc',
						'per_page'       => 20,
						'page'           => 1,
					]);
					if (self::ensure_component()) {
						wp_enqueue_style('mailpn-basepn-tables', MAILPN_URL . 'assets/css/basepn-tables.css', [], (defined('MAILPN_DIR') && file_exists(MAILPN_DIR . 'assets/css/basepn-tables.css') ? filemtime(MAILPN_DIR . 'assets/css/basepn-tables.css') : MAILPN_VERSION), 'all');
						wp_enqueue_script('mailpn-basepn-tables', MAILPN_URL . 'assets/js/basepn-tables.js', ['jquery'], (defined('MAILPN_DIR') && file_exists(MAILPN_DIR . 'assets/js/basepn-tables.js') ? filemtime(MAILPN_DIR . 'assets/js/basepn-tables.js') : MAILPN_VERSION), true);
						$config = [
							'ajaxAction' => 'mailpn_ajax',
							'ajaxType'   => 'mailpn_activity_history_table',
							'typeParam'  => 'mailpn_ajax_type',
							'nonceParam' => 'mailpn_ajax_nonce',
							'nonce'      => wp_create_nonce('mailpn-admin-nonce'),
							'ajaxUrl'    => admin_url('admin-ajax.php'),
							'perPage'    => 20,
						];
						if ($date_from !== '' || $date_to !== '') {
							$config['extraParams'] = ['ah_date_from' => $date_from, 'ah_date_to' => $date_to];
						}
						wp_add_inline_script(
							'mailpn-basepn-tables',
							'jQuery(function(){ if (window.BASEPN_Tables) { BASEPN_Tables.init(' . wp_json_encode('mailpn_activity-history-table') . ', ' . wp_json_encode($config) . '); } });'
						);
						BASEPN_Tables::render_wrapper(
							'mailpn_activity-history-table',
							[
								'columns' => [
									['key' => 'created_at', 'label' => __('Date', 'mailpn'), 'sortable' => true],
									['key' => 'user_name', 'label' => __('User', 'mailpn'), 'sortable' => true],
									['key' => 'action_type', 'label' => __('Action', 'mailpn'), 'sortable' => true],
									['key' => 'object', 'label' => __('Object', 'mailpn'), 'sortable' => false],
									['key' => 'description', 'label' => __('Details', 'mailpn'), 'sortable' => false],
								],
								'filters' => [
									['key' => 'action_type', 'label' => __('Action', 'mailpn'), 'options' => array_merge(['' => __('All actions', 'mailpn')], self::get_action_types())],
								],
								'searchable'          => true,
								'search_placeholder'  => __('Search history…', 'mailpn'),
								'per_page'            => 20,
								'initial_sort_column' => 'created_at',
								'initial_sort_dir'    => 'desc',
							],
							'',
							self::render_rows($first['items']),
							$first['total'],
							max(1, $first['pages'])
						);
					} else {
						// The shared tables component is not available in
						// this plugin: fall back to a plain server-rendered
						// table with page links.
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination on an admin screen.
						$history_page = isset($_GET['ah_page']) ? max(1, absint(wp_unslash($_GET['ah_page']))) : 1;
						$paged        = self::get_logs([
							'date_from'      => $date_from,
							'date_to'        => $date_to,
							'sort_column'    => 'created_at',
							'sort_direction' => 'desc',
							'per_page'       => 20,
							'page'           => $history_page,
						]);
						?>
						<table class="widefat striped">
							<thead>
								<tr>
									<th><?php esc_html_e('Date', 'mailpn'); ?></th>
									<th><?php esc_html_e('User', 'mailpn'); ?></th>
									<th><?php esc_html_e('Action', 'mailpn'); ?></th>
									<th><?php esc_html_e('Object', 'mailpn'); ?></th>
									<th><?php esc_html_e('Details', 'mailpn'); ?></th>
								</tr>
							</thead>
							<tbody><?php echo self::render_rows($paged['items']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rows are escaped in render_row(). ?></tbody>
						</table>
						<?php if ($paged['pages'] > 1) : ?>
							<p>
								<?php for ($i = 1; $i <= $paged['pages']; $i++) : ?>
									<?php if ($i === $history_page) : ?>
										<strong><?php echo esc_html($i); ?></strong>
									<?php else : ?>
										<a href="<?php echo esc_url(add_query_arg('ah_page', $i)); ?>"><?php echo esc_html($i); ?></a>
									<?php endif; ?>
								<?php endfor; ?>
							</p>
						<?php endif; ?>
						<?php
					}
					?>
				<?php endif; ?>
			</section>
			<?php
		}
	}
}
