<?php
/**
 * Suite onboarding engine (shared pattern, generated from the BasePN seed).
 *
 * One onboarding system for every PN suite plugin:
 *
 * - A short setup tour with the plugin's own essential steps
 *   (filterable with "mailpn_onboarding_steps").
 * - A final "Complete the suite" step listing every other PN suite
 *   plugin with its live status (active / installed / not installed)
 *   and one-click install + activate for the WordPress.org ones,
 *   without leaving the onboarding. Failures surface inline and never
 *   block the rest of the flow.
 * - Progress is stored per admin (user meta "mailpn_onboarding_state") as
 *   {status: pending|in_progress|completed|skipped, step: int}, so the
 *   tour can be left and resumed where it stopped. Skipping is final
 *   and penalty-free; the tour can be replayed any time from the
 *   settings footer link. No admin notices are ever printed.
 * - Everything degrades gracefully: a missing sibling plugin, an older
 *   BasePN copy in another plugin or a failed install never breaks
 *   this plugin's screens.
 *
 * @link       https://padresenlanube.com/
 * @package    MAILPN
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
	exit;
}

class MAILPN_Tutorial {

	/* ------------------------------------------------------------------ */
	/* Suite catalogue                                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * The PN suite plugins published on WordPress.org — only those
	 * are listed in the final onboarding step, with one-click install
	 * and activate for the ones a site does not have yet. Suite
	 * plugins that are not published on WordPress.org (internal or
	 * premium ones) are never offered here. Slugs are WordPress.org
	 * slugs and must NOT be renamed by the generator, so they are
	 * built from parts the placeholder replacement cannot match.
	 */
	public static function suite_catalogue() {
		$pn = 'pn';
		return [
			[
				'slug'        => $pn . '-customers-manager',
				'name'        => __('PN Customers Manager', 'mailpn'),
				'description' => __('CRM: customers, invoices and follow-up in WordPress.', 'mailpn'),
				'source'      => 'wporg',
				'url'         => '',
			],
			[
				'slug'        => 'mail' . $pn,
				'name'        => __('MailPN', 'mailpn'),
				'description' => __('Email marketing: campaigns, subscribers and automations.', 'mailpn'),
				'source'      => 'wporg',
				'url'         => '',
			],
			[
				'slug'        => 'users' . $pn,
				'name'        => __('UsersPN', 'mailpn'),
				'description' => __('User profiles, login, registration and account security.', 'mailpn'),
				'source'      => 'wporg',
				'url'         => '',
			],
			[
				'slug'        => $pn . '-tasks-manager',
				'name'        => __('PN Tasks Manager', 'mailpn'),
				'description' => __('Tasks, bookings and team planning.', 'mailpn'),
				'source'      => 'wporg',
				'url'         => '',
			],
			[
				'slug'        => $pn . '-cookies-manager',
				'name'        => __('PN Cookies Manager', 'mailpn'),
				'description' => __('Cookie consent banner and consent log, GDPR-ready.', 'mailpn'),
				'source'      => 'wporg',
				'url'         => '',
			],
		];
	}

	/** 'active', 'installed' or 'available' for a suite plugin slug. */
	public static function suite_plugin_status($slug) {
		if (!function_exists('is_plugin_active') && defined('ABSPATH')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$file = $slug . '/' . $slug . '.php';
		if (function_exists('is_plugin_active') && is_plugin_active($file)) {
			return 'active';
		}
		if (defined('WP_PLUGIN_DIR') && file_exists(WP_PLUGIN_DIR . '/' . $file)) {
			return 'installed';
		}
		return 'available';
	}

	/* ------------------------------------------------------------------ */
	/* Progress state (per admin, resumable)                               */
	/* ------------------------------------------------------------------ */

	/**
	 * Normalised onboarding state for the current admin. When no state
	 * was ever saved, it is derived from the legacy tutorial flags so
	 * existing admins are never asked to redo a tour they finished.
	 *
	 * @return array{status:string, step:int}
	 */
	public static function onboarding_state() {
		$state = get_user_meta(get_current_user_id(), 'mailpn_onboarding_state', true);
		if (is_array($state) && isset($state['status'])) {
			return [
				'status' => in_array($state['status'], ['pending', 'in_progress', 'completed', 'skipped'], true) ? $state['status'] : 'pending',
				'step'   => isset($state['step']) ? max(0, (int) $state['step']) : 0,
			];
		}
		$legacy = self::onboarding_legacy_status();
		return [
			'status' => $legacy !== '' ? $legacy : 'pending',
			'step'   => 0,
		];
	}

	/** Status implied by the pre-engine tutorial flags, or ''. */
	private static function onboarding_legacy_status() {
		$completed = get_option('mailpn_tutorial_completed', false);
		if ($completed === 'completed') {
			return 'completed';
		}
		if ($completed === 'skipped') {
			return 'skipped';
		}
		return '';
	}

	/**
	 * Persist progress. Finishing or skipping also updates the legacy
	 * flags so older copies of this plugin keep respecting the choice.
	 */
	public static function onboarding_save_state($status, $step = 0) {
		if (!in_array($status, ['pending', 'in_progress', 'completed', 'skipped'], true)) {
			$status = 'in_progress';
		}
		update_user_meta(get_current_user_id(), 'mailpn_onboarding_state', [
			'status'  => $status,
			'step'    => max(0, (int) $step),
			'updated' => time(),
		]);
		if ($status === 'completed' || $status === 'skipped') {
			self::onboarding_legacy_sync($status === 'completed');
		}
	}

	/** Mirror a finished/skipped state into the legacy tutorial flags. */
	private static function onboarding_legacy_sync($completed) {
		update_option('mailpn_tutorial_completed', $completed ? 'completed' : 'skipped');
		update_option('mailpn_show_tutorial', '');
	}

	/** AJAX: save onboarding progress (dispatcher verified the nonce). */
	public static function ajax_onboarding_state() {
		if (!current_user_can('manage_options')) {
			wp_send_json(['error_key' => 'permission_denied']);
		}
		$status = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : 'in_progress'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the dispatcher.
		$step   = isset($_POST['step']) ? absint(wp_unslash($_POST['step'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the dispatcher.
		self::onboarding_save_state($status, $step);
		wp_send_json(['error_key' => '', 'status' => $status, 'step' => $step]);
	}




	/* ------------------------------------------------------------------ */
	/* Step configuration fields                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Real settings the admin decides during the tour, per own-step
	 * index (the final suite step has none). Each field maps to one
	 * stored option, so what the tour saves is exactly what the
	 * settings screen reads. Types: text, email, url, number (with
	 * optional 'min'/'max'), select (with 'options'), toggle ('on'/''
	 * in storage) and password (an empty submission keeps the stored
	 * value, and the stored value is never printed).
	 */
	public static function onboarding_config_steps() {
		return [
			1 => [
				['key' => 'from_name', 'store' => 'mailpn_from_name', 'label' => __('Sender name', 'mailpn'), 'type' => 'text'],
				['key' => 'from_email', 'store' => 'mailpn_from_email', 'label' => __('Sender email', 'mailpn'), 'type' => 'email'],
			],
			3 => [
				['key' => 'smtp_enabled', 'store' => 'mailpn_smtp_enabled', 'label' => __('Enable SMTP', 'mailpn'), 'type' => 'toggle'],
				['key' => 'smtp_host', 'store' => 'mailpn_smtp_host', 'label' => __('SMTP host', 'mailpn'), 'type' => 'text'],
				['key' => 'smtp_port', 'store' => 'mailpn_smtp_port', 'label' => __('SMTP port', 'mailpn'), 'type' => 'number', 'min' => 1, 'max' => 65535],
				['key' => 'smtp_secure', 'store' => 'mailpn_smtp_secure', 'label' => __('Encryption', 'mailpn'), 'type' => 'select', 'options' => ['none' => __('None', 'mailpn'), 'ssl' => 'SSL', 'tls' => 'TLS']],
				['key' => 'smtp_auth', 'store' => 'mailpn_smtp_auth', 'label' => __('SMTP authentication', 'mailpn'), 'type' => 'toggle'],
				['key' => 'smtp_username', 'store' => 'mailpn_smtp_username', 'label' => __('SMTP username', 'mailpn'), 'type' => 'text'],
				['key' => 'smtp_password', 'store' => 'mailpn_smtp_password', 'label' => __('SMTP password', 'mailpn'), 'type' => 'password', 'hint' => __('Leave empty to keep the stored password.', 'mailpn')],
				['key' => 'smtp_wp_native', 'store' => 'mailpn_smtp_wp_native_emails', 'label' => __('Send WordPress emails through this SMTP', 'mailpn'), 'type' => 'toggle'],
			],
		];
	}

	/** Current value of one config field, normalised for its type. */
	private static function onboarding_field_value($field) {
		$value = get_option($field['store'], '');
		if ($field['type'] === 'toggle') {
			return ($value === 'on' || $value === '1' || $value === 1 || $value === true) ? 'on' : '';
		}
		if ($field['type'] === 'password') {
			// Never print a stored secret into the page.
			return '';
		}
		return is_scalar($value) ? (string) $value : '';
	}

	/** The config fields of one step, prefilled with the stored values. */
	private static function render_onboarding_fields($index) {
		$spec = self::onboarding_config_steps();
		if (empty($spec[$index])) {
			return;
		}
		?>
		<div class="mailpn-onboarding-fields" data-mailpn-ob-fields="<?php echo esc_attr($index); ?>">
			<?php foreach ($spec[$index] as $field) :
				$id    = 'mailpn-ob-field-' . $field['key'];
				$value = self::onboarding_field_value($field);
				?>
				<div class="mailpn-onboarding-field mailpn-onboarding-field-<?php echo esc_attr($field['type']); ?>">
					<?php if ($field['type'] === 'toggle') : ?>
						<label class="mailpn-onboarding-toggle" for="<?php echo esc_attr($id); ?>">
							<input type="checkbox" id="<?php echo esc_attr($id); ?>" data-mailpn-ob-field="<?php echo esc_attr($field['key']); ?>" data-mailpn-ob-field-type="toggle" <?php checked($value, 'on'); ?>>
							<span><?php echo esc_html($field['label']); ?></span>
						</label>
					<?php else : ?>
						<label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($field['label']); ?></label>
						<?php if ($field['type'] === 'select') : ?>
							<select id="<?php echo esc_attr($id); ?>" data-mailpn-ob-field="<?php echo esc_attr($field['key']); ?>" data-mailpn-ob-field-type="select">
								<?php foreach ($field['options'] as $opt_value => $opt_label) : ?>
									<option value="<?php echo esc_attr($opt_value); ?>" <?php selected($value, $opt_value); ?>><?php echo esc_html($opt_label); ?></option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<input type="<?php echo esc_attr($field['type']); ?>" id="<?php echo esc_attr($id); ?>" data-mailpn-ob-field="<?php echo esc_attr($field['key']); ?>" data-mailpn-ob-field-type="<?php echo esc_attr($field['type']); ?>" value="<?php echo esc_attr($value); ?>"<?php echo isset($field['min']) ? ' min="' . esc_attr($field['min']) . '"' : ''; ?><?php echo isset($field['max']) ? ' max="' . esc_attr($field['max']) . '"' : ''; ?> autocomplete="off">
						<?php endif; ?>
						<?php if (!empty($field['hint'])) : ?>
							<p class="mailpn-onboarding-hint"><?php echo esc_html($field['hint']); ?></p>
						<?php endif; ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<p class="mailpn-onboarding-error" data-mailpn-ob-config-error hidden></p>
		</div>
		<?php
	}

	/** AJAX: save one step's config fields (dispatcher verified the nonce). */
	public static function ajax_onboarding_config() {
		if (!current_user_can('manage_options')) {
			wp_send_json(['error_key' => 'permission_denied']);
		}
		$step = isset($_POST['step']) ? absint(wp_unslash($_POST['step'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the dispatcher.
		$spec = self::onboarding_config_steps();
		if (empty($spec[$step])) {
			wp_send_json(['error_key' => '', 'saved' => []]);
		}
		$values = isset($_POST['values']) && is_array($_POST['values']) ? wp_unslash($_POST['values']) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified by the dispatcher or wrapper; each value is sanitized by field type below before it is stored.
		$saved  = [];
		foreach ($spec[$step] as $field) {
			$key = $field['key'];
			if (!array_key_exists($key, $values)) {
				continue;
			}
			$raw = $values[$key];
			switch ($field['type']) {
				case 'toggle':
					$value = ($raw === 'on' || $raw === '1' || $raw === 1 || $raw === true) ? 'on' : '';
					break;
				case 'email':
					$value = sanitize_email($raw);
					break;
				case 'url':
					$value = esc_url_raw($raw);
					break;
				case 'number':
					$value = (string) absint($raw);
					break;
				case 'select':
					$value = sanitize_key($raw);
					if (!array_key_exists($value, $field['options'])) {
						continue 2;
					}
					break;
				case 'password':
					if (!is_string($raw) || $raw === '') {
						// An empty password field keeps the stored value.
						continue 2;
					}
					$value = $raw;
					break;
				default:
					$value = sanitize_text_field($raw);
			}
			update_option($field['store'], $value);
			$saved[] = $key;
		}
		wp_send_json(['error_key' => '', 'saved' => $saved]);
	}

	/* ------------------------------------------------------------------ */
	/* Steps                                                               */
	/* ------------------------------------------------------------------ */

	/** This plugin's own setup steps (without the suite step). */
	public static function onboarding_steps() {
		$steps = [
			[
				'title'  => __('Welcome to MailPN', 'mailpn'),
				'body'   => __('Let us guide you through the main features of this powerful email management plugin.', 'mailpn'),
				'points' => [__('Create and manage unlimited email templates', 'mailpn'), __('Schedule and queue email delivery', 'mailpn'), __('Track email opens and clicks', 'mailpn'), __('Full SMTP configuration and customization', 'mailpn')],
			],
			[
				'title'  => __('Configure Email Contents', 'mailpn'),
				'body'   => __('Set up your email sender information, header and footer images, and legal details.', 'mailpn'),
				'points' => [__('Configure sender name and email address', 'mailpn'), __('Upload header and footer images for branding', 'mailpn'), __('Add legal information and company details', 'mailpn')],
			],
			[
				'title'  => __('Customize Email Design', 'mailpn'),
				'body'   => __('Personalize the appearance of your emails with fonts, colors, and styles. See changes in real-time with the live preview.', 'mailpn'),
				'points' => [__('All design changes are reflected instantly in both desktop and mobile views.', 'mailpn')],
			],
			[
				'title'  => __('SMTP Configuration', 'mailpn'),
				'body'   => __('Configure SMTP settings to ensure reliable email delivery. Connect to Gmail, Outlook, or any custom SMTP server.', 'mailpn'),
				'points' => [__('Configure SMTP host, port, and security', 'mailpn'), __('Set authentication credentials', 'mailpn'), __('Control sending rates and daily limits', 'mailpn'), __('Use the test email feature to verify your SMTP configuration before sending to users.', 'mailpn')],
			],
		];
		/**
		 * Onboarding steps for this plugin.
		 *
		 * @param array $steps List of ['title' => ..., 'body' => ..., 'points' => [...]].
		 */
		return apply_filters('mailpn_onboarding_steps', $steps);
	}

	/** All steps including the final "Complete the suite" step. */
	public static function onboarding_all_steps() {
		$steps   = self::onboarding_steps();
		$steps[] = [
			'title'  => __('Keep a history of changes', 'mailpn'),
			'body'   => __('This plugin can keep its own activity history: who changed the settings and who created, edited, deleted or changed the status of its items, recorded in a dedicated database table. It stays off until you turn it on.', 'mailpn'),
			'points' => [__('Turn it on in Settings > System: \"Enable activity history\".', 'mailpn'), __('Review the recorded changes any time at the bottom of the settings page.', 'mailpn')],
		];
		$steps[] = [
			'type'  => 'suite',
			'title' => __('Complete the suite', 'mailpn'),
			'body'  => __('This plugin is part of the PN suite. The plugins below work together with one design and one settings style. Install or activate the ones you want — you can also do it later from the Plugins screen.', 'mailpn'),
		];
		return $steps;
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                           */
	/* ------------------------------------------------------------------ */

	/** The suite list used by the final onboarding step (and the suite popup where one exists). */
	public static function render_suite_list() {
		$labels = [
			'active'    => __('Active', 'mailpn'),
			'installed' => __('Installed', 'mailpn'),
			'available' => __('Not installed', 'mailpn'),
		];
		?>
		<div class="mailpn-onboarding-suite">
			<?php foreach (self::suite_catalogue() as $plugin) :
				$status  = self::suite_plugin_status($plugin['slug']);
				$is_self = $plugin['slug'] === 'mailpn';
				?>
				<div class="mailpn-onboarding-suite-item" data-mailpn-ob-row data-slug="<?php echo esc_attr($plugin['slug']); ?>" data-status="<?php echo esc_attr($status); ?>">
					<div class="mailpn-onboarding-suite-info">
						<strong><?php echo esc_html($plugin['name']); ?></strong>
						<?php if ($is_self) : ?>
							<span class="mailpn-onboarding-badge mailpn-onboarding-badge-self"><?php esc_html_e('This plugin', 'mailpn'); ?></span>
						<?php else : ?>
							<span class="mailpn-onboarding-badge mailpn-onboarding-badge-<?php echo esc_attr($status); ?>" data-mailpn-ob-badge><?php echo esc_html($labels[$status]); ?></span>
						<?php endif; ?>
						<p><?php echo esc_html($plugin['description']); ?></p>
						<p class="mailpn-onboarding-error" data-mailpn-ob-error hidden></p>
					</div>
					<div class="mailpn-onboarding-suite-action" data-mailpn-ob-action>
						<?php if (!$is_self && $status === 'active') : ?>
							<span class="mailpn-onboarding-done"><i class="material-icons-outlined">check_circle</i></span>
						<?php elseif (!$is_self && $plugin['source'] === 'wporg' && $status === 'installed') : ?>
							<button type="button" class="mailpn-btn mailpn-btn-mini" data-mailpn-ob-activate="<?php echo esc_attr($plugin['slug']); ?>"><?php esc_html_e('Activate', 'mailpn'); ?></button>
						<?php elseif (!$is_self && $plugin['source'] === 'wporg') : ?>
							<button type="button" class="mailpn-btn mailpn-btn-mini" data-mailpn-ob-install="<?php echo esc_attr($plugin['slug']); ?>"><?php esc_html_e('Install', 'mailpn'); ?></button>
						<?php elseif (!$is_self) : ?>
							<a class="mailpn-btn mailpn-btn-mini" href="<?php echo esc_url($plugin['url']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn more', 'mailpn'); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** Steps + navigation markup shared by every onboarding surface. */
	private static function render_onboarding_steps() {
		$steps = self::onboarding_all_steps();
		$total = count($steps);
		?>
		<div class="mailpn-onboarding-body">
			<div class="mailpn-onboarding-progressbar" role="progressbar" aria-label="<?php esc_attr_e('Onboarding progress', 'mailpn'); ?>" aria-valuemin="1" aria-valuemax="<?php echo esc_attr($total); ?>" aria-valuenow="1" data-mailpn-ob-progress>
				<div class="mailpn-onboarding-progressbar-fill" data-mailpn-ob-progress-fill style="width: <?php echo esc_attr(round(100 / max(1, $total), 2)); ?>%;"></div>
			</div>
			<?php foreach ($steps as $index => $step) : ?>
				<div class="mailpn-onboarding-step" data-mailpn-ob-step="<?php echo esc_attr($index); ?>" <?php echo $index === 0 ? '' : 'hidden'; ?>>
					<p class="mailpn-onboarding-progress">
						<?php
						/* translators: 1: Current step number. 2: Total number of steps. */
						echo esc_html(sprintf(__('Step %1$d of %2$d', 'mailpn'), $index + 1, $total));
						?>
					</p>
					<h2><?php echo esc_html($step['title']); ?></h2>
					<p><?php echo esc_html($step['body']); ?></p>
					<?php if (!empty($step['points'])) : ?>
						<ul class="mailpn-onboarding-points">
							<?php foreach ($step['points'] as $point) : ?>
								<li><i class="material-icons-outlined">check_circle</i> <?php echo esc_html($point); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if (isset($step['type']) && $step['type'] === 'suite') : ?>
						<?php self::render_suite_list(); ?>
					<?php else : ?>
						<?php self::render_onboarding_fields($index); ?>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<div class="mailpn-onboarding-actions">
				<button type="button" class="mailpn-onboarding-nav" data-mailpn-ob-skip data-mailpn-ob-tip="<?php esc_attr_e('Skip', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Skip', 'mailpn'); ?>"><i class="material-icons-outlined" aria-hidden="true">skip_next</i></button>
				<button type="button" class="mailpn-onboarding-nav" data-mailpn-ob-prev data-mailpn-ob-tip="<?php esc_attr_e('Back', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Back', 'mailpn'); ?>" hidden><i class="material-icons-outlined" aria-hidden="true">arrow_back</i></button>
				<button type="button" class="mailpn-onboarding-nav" data-mailpn-ob-next data-mailpn-ob-tip="<?php esc_attr_e('Next', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Next', 'mailpn'); ?>"><i class="material-icons-outlined" aria-hidden="true">arrow_forward</i></button>
				<button type="button" class="mailpn-onboarding-nav" data-mailpn-ob-done data-mailpn-ob-tip="<?php esc_attr_e('Finish', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Finish', 'mailpn'); ?>" hidden><i class="material-icons-outlined" aria-hidden="true">check</i></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Whether the onboarding assets/markup belong on this screen: the
	 * tour is unfinished, or it was explicitly replayed from the
	 * settings footer link.
	 */
	public static function onboarding_should_enqueue() {
		if (!current_user_can('manage_options')) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag on an admin settings page.
		if (!empty($_GET['mailpn_tutorial'])) {
			return true;
		}
		$state = self::onboarding_state();
		if ($state['status'] === 'in_progress') {
			return true;
		}
		if ($state['status'] === 'pending') {
			return self::onboarding_show_setting();
		}
		return false;
	}

	/** The plugin's "show tutorial" preference, kept from the old tutorial. */
	private static function onboarding_show_setting() {
		return get_option('mailpn_show_tutorial', 'on') === 'on';
	}

	/** Whether the tour should open by itself on this page load. */
	private static function onboarding_auto_open() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag on an admin settings page.
		if (!empty($_GET['mailpn_tutorial'])) {
			return true;
		}
		$state = self::onboarding_state();
		if ($state['status'] === 'in_progress') {
			return true;
		}
		return $state['status'] === 'pending' && self::onboarding_show_setting();
	}

	/**
	 * Backwards-compatible display check (previous tutorial semantics):
	 * true while the tour has not been finished or skipped.
	 */
	public static function should_display() {
		return self::onboarding_should_enqueue();
	}

	/** Enqueue onboarding assets on the plugin settings screen only. */
	public static function enqueue_assets() {
		if (!self::onboarding_should_enqueue()) {
			return;
		}

		wp_enqueue_style(
			'mailpn-tutorial',
			MAILPN_URL . 'assets/css/admin/mailpn-tutorial.css',
			[],
			MAILPN_VERSION
		);

		wp_enqueue_script(
			'mailpn-tutorial',
			MAILPN_URL . 'assets/js/admin/mailpn-tutorial.js',
			['jquery', 'mailpn-popups'],
			MAILPN_VERSION,
			true
		);

		$state = self::onboarding_state();
		wp_localize_script('mailpn-tutorial', 'mailpnTutorial', [
			'ajaxUrl'    => admin_url('admin-ajax.php'),
			'nonce'      => wp_create_nonce('mailpn-admin-nonce'),
			'onboarding' => self::onboarding_js_config($state),
		]);
	}

	/** Localised config for the onboarding engine (JS). */
	private static function onboarding_js_config($state) {
		return [
			'autoOpen'    => self::onboarding_auto_open(),
			'initialStep' => $state['status'] === 'in_progress' ? (int) $state['step'] : 0,
			'status'      => $state['status'],
			'action'      => 'mailpn_ajax',
			'typeKey'     => 'mailpn_ajax_type',
			'nonceKey'    => 'mailpn_ajax_nonce',
			'types'       => [
				'state'    => 'mailpn_onboarding_state',
				'config'   => 'mailpn_onboarding_config',
				'install'  => 'mailpn_install_plugin',
				'activate' => 'mailpn_activate_plugin',
			],
			'i18n'        => [
				'installing'   => __('Installing…', 'mailpn'),
				'activating'   => __('Activating…', 'mailpn'),
				'active'       => __('Active', 'mailpn'),
				'installed'    => __('Installed', 'mailpn'),
				'error'        => __('Something went wrong. You can try again, or use the Plugins screen.', 'mailpn'),
				'networkError' => __('The request did not complete. Check your connection and try again.', 'mailpn'),
				'savingError'  => __('Your changes could not be saved. Check your connection and try again.', 'mailpn'),
			],
		];
	}

	/** Render the onboarding popup on the settings screen. */
	public static function render() {
		if (!self::onboarding_should_enqueue()) {
			return;
		}
		?>
		<div id="mailpn-onboarding" class="mailpn-popup mailpn-popup-size-medium mailpn-display-none-soft" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Setup guide', 'mailpn'); ?>" data-mailpn-onboarding>
			<div class="mailpn-popup-content">
				<?php self::render_onboarding_steps(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Mark the tour finished (true) or skipped (false). Kept for the
	 * existing AJAX case and any external callers; now also records
	 * the per-admin onboarding state.
	 */
	public static function mark_completed($completed = true) {
		self::onboarding_save_state($completed ? 'completed' : 'skipped', 0);
	}

	/** Forget every completion flag so the tour can run again. */
	public static function reset() {
		delete_user_meta(get_current_user_id(), 'mailpn_onboarding_state');
		delete_option('mailpn_tutorial_completed');
	}







	/* ------------------------------------------------------------------ */
	/* Setup hub: configuration status blocks + Quick Setup                */
	/* ------------------------------------------------------------------ */

	/**
	 * The plugin's key configuration points: the same points the
	 * onboarding asks about. One shared definition drives the status
	 * blocks on the settings screen, the "all configured" test that
	 * hides the Quick Setup card, and the onboarding config steps.
	 * Each check reads one stored option: 'nonempty' (a real value is
	 * stored), 'on' (the toggle is on) or 'set' (the option exists).
	 * 'mode' is 'all' (default) or 'any' across a point's checks.
	 */
	public static function config_points() {
		$points = [
		[
			'id' => 'sender',
			'title' => __('Sender identity', 'mailpn'),
			'icon' => 'mail',
			'desc' => __('The name and address your emails are sent from.', 'mailpn'),
			'target' => admin_url('admin.php?page=mailpn_options&section=mailpn_section_contents_start'),
			'checks' => [['store' => 'mailpn_from_name', 'test' => 'nonempty'], ['store' => 'mailpn_from_email', 'test' => 'nonempty']],
			'mode' => 'all',
		],
		[
			'id' => 'smtp',
			'title' => __('SMTP delivery', 'mailpn'),
			'icon' => 'outbox',
			'desc' => __('Connect an SMTP server, or use the WordPress native mailer.', 'mailpn'),
			'target' => admin_url('admin.php?page=mailpn_options&section=mailpn_section_smtp_start'),
			'checks' => [['store' => 'mailpn_smtp_host', 'test' => 'nonempty'], ['store' => 'mailpn_smtp_wp_native', 'test' => 'on']],
			'mode' => 'any',
		],
		];
		return apply_filters('mailpn_config_points', $points);
	}

	/** Whether one configuration point counts as configured. */
	public static function point_configured($point) {
		$results = [];
		foreach ((array) ($point['checks'] ?? []) as $check) {
			$value = get_option($check['store'], false);
			switch ($check['test'] ?? 'nonempty') {
				case 'on':
					$results[] = ($value === 'on' || $value === '1' || $value === 1 || $value === true);
					break;
				case 'set':
					$results[] = $value !== false;
					break;
				default:
					$results[] = !($value === false || $value === '' || $value === [] || $value === null);
			}
		}
		if (!$results) {
			return false;
		}
		return (($point['mode'] ?? 'all') === 'any') ? in_array(true, $results, true) : !in_array(false, $results, true);
	}

	/** Map of point id => configured bool, for the settings blocks and AJAX. */
	public static function point_statuses() {
		$statuses = [];
		foreach (self::config_points() as $point) {
			$statuses[$point['id']] = self::point_configured($point);
		}
		return $statuses;
	}

	/** True when every key point is configured, however it was done. */
	public static function all_points_configured() {
		return !in_array(false, self::point_statuses(), true);
	}


	/**
	 * Option keys the setup pattern watches: the stores behind the
	 * configuration points. A write to any of them outside the setup
	 * flow means an administrator configured the plugin by hand.
	 *
	 * @return string[]
	 */
	public static function tracked_option_keys() {
		$keys = [];
		foreach (self::config_points() as $point) {
			foreach ((array) ($point['checks'] ?? []) as $check) {
				if (!empty($check['store'])) {
					$keys[] = $check['store'];
				}
			}
		}
		return array_values(array_unique($keys));
	}

	/**
	 * Whether one configuration check's stored value already passes
	 * its own test. The factory state is "nothing stored" (settings
	 * are read with code defaults and never written), so a passing
	 * stored value means the setting was changed from the factory
	 * state at some point.
	 */
	public static function check_differs_from_factory($check) {
		if (empty($check['store'])) {
			return false;
		}
		$stored = get_option($check['store'], false);
		if (false === $stored) {
			return false;
		}
		$value = $stored;
		if (!empty($check['path'])) {
			foreach (explode('.', (string) $check['path']) as $segment) {
				if (!is_array($value) || !array_key_exists($segment, $value)) {
					return false;
				}
				$value = $value[$segment];
			}
		}
		switch ($check['test'] ?? 'nonempty') {
			case 'on':
				return ($value === 'on' || $value === '1' || $value === 1 || $value === true);
			case 'set':
				return true;
			case 'nonempty':
				return !($value === '' || $value === [] || $value === null);
			default:
				return false;
		}
	}

	/**
	 * Whether this install was configured by hand: an option write
	 * outside the onboarding / auto-configure flow stamped the
	 * mailpn_manually_configured option, or — for installs that
	 * predate the stamp — at least two configuration checks already
	 * pass against stored values, which the factory state never
	 * does. Product rule: the Quick Setup card belongs only to
	 * installs that were never configured at all, even when a point
	 * (say, 2FA) is still pending.
	 */
	public static function manually_configured() {
		if (get_option('mailpn_manually_configured', false)) {
			return true;
		}
		$diffs = 0;
		foreach (self::config_points() as $point) {
			foreach ((array) ($point['checks'] ?? []) as $check) {
				if (self::check_differs_from_factory($check)) {
					$diffs++;
				}
			}
		}
		return $diffs >= 2;
	}

	/**
	 * Whether the current request belongs to the setup flow itself
	 * (onboarding state/config saves, auto-configure, Quick Setup
	 * dismiss): writes from those must not stamp the manual marker.
	 */
	public static function is_setup_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Routing check only; the request itself is verified by its own handler.
		$type = isset($_POST['mailpn_ajax_type']) ? sanitize_key(wp_unslash($_POST['mailpn_ajax_type'])) : '';
		if ('' === $type) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- Routing check only; the request itself is verified by its own handler.
			$type = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
		}
		return in_array($type, ['mailpn_onboarding_state', 'mailpn_onboarding_config', 'mailpn_auto_configure', 'mailpn_quick_setup_dismiss'], true);
	}

	/**
	 * Stamp the manual-configuration marker when an administrator
	 * saves one of the watched options outside the setup flow.
	 * Registered on added_option / updated_option at the bottom of
	 * this file, so it observes writes on every request, not only
	 * when the setup hub is loaded.
	 */
	public static function note_manual_option_write($option) {
		if (!current_user_can('manage_options') || self::is_setup_request()) {
			return;
		}
		if (!in_array($option, self::tracked_option_keys(), true)) {
			return;
		}
		if (!get_option('mailpn_manually_configured', false)) {
			update_option('mailpn_manually_configured', time());
		}
	}

	/**
	 * The Quick Setup card only belongs on the settings screen while
	 * the plugin is not configured yet: it disappears once the admin
	 * completes the onboarding, configures every key point by hand,
	 * runs Auto-configure, or dismisses the card (remembered per
	 * admin).
	 */
	public static function quick_setup_visible() {
		if (!current_user_can('manage_options')) {
			return false;
		}
		if (get_option('mailpn_auto_configured', false)) {
			return false;
		}
		if (self::manually_configured()) {
			return false;
		}
		$qs_own_state = get_user_meta(get_current_user_id(), 'mailpn_onboarding_state', true);
		if (is_array($qs_own_state) && ($qs_own_state['status'] ?? '') === 'completed') {
			return false;
		}
		if (self::all_points_configured()) {
			return false;
		}
		if (get_user_meta(get_current_user_id(), 'mailpn_quick_setup_dismissed', true)) {
			return false;
		}
		return true;
	}

	/** Status blocks for the key points, at the top of the settings screen. */
	public static function render_config_blocks() {
		if (!current_user_can('manage_options')) {
			return;
		}
		?>
		<div class="mailpn-config-blocks mailpn-mb-30">
			<?php foreach (self::config_points() as $point) :
				$configured = self::point_configured($point);
				?>
				<div class="mailpn-config-block mailpn-config-block-<?php echo $configured ? 'active' : 'inactive'; ?>" data-mailpn-config-point="<?php echo esc_attr($point['id']); ?>">
					<span class="mailpn-config-block-dot mailpn-config-block-dot-<?php echo $configured ? 'active' : 'inactive'; ?> mailpn-tooltip" role="img" aria-label="<?php echo $configured ? esc_attr__('Configured and ready', 'mailpn') : esc_attr__('Not configured yet', 'mailpn'); ?>" title="<?php echo $configured ? esc_attr__('Configured and ready', 'mailpn') : esc_attr__('Not configured yet', 'mailpn'); ?>"></span>
					<div class="mailpn-config-block-header mailpn-toggle">
						<h3 class="mailpn-config-block-title"><i class="material-icons-outlined"><?php echo esc_html($point['icon']); ?></i> <?php echo esc_html($point['title']); ?></h3>
						<i class="material-icons-outlined mailpn-config-block-arrow">add</i>
					</div>
					<div class="mailpn-config-block-body mailpn-toggle-content">
						<div class="mailpn-config-block-item">
							<span class="mailpn-config-block-label"><?php esc_html_e('Status:', 'mailpn'); ?></span>
							<span class="mailpn-config-block-value"><?php echo $configured ? esc_html__('Configured', 'mailpn') : '<span class="mailpn-config-block-value-muted">' . esc_html__('Not set', 'mailpn') . '</span>'; ?></span>
						</div>
						<?php if (!empty($point['desc'])) : ?>
							<p class="mailpn-config-block-desc"><?php echo esc_html($point['desc']); ?></p>
						<?php endif; ?>
						<?php if (!empty($point['target'])) : ?>
							<p class="mailpn-config-block-actions"><a class="mailpn-btn mailpn-btn-mini mailpn-config-block-configure" href="<?php echo esc_url($point['target']); ?>"><?php esc_html_e('Configure', 'mailpn'); ?></a></p>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/** The Quick Setup card, printed under the status blocks when visible. */
	public static function render_quick_setup_card() {
		if (!self::quick_setup_visible()) {
			return;
		}
		?>
		<div class="mailpn-quick-setup" data-mailpn-quick-setup>
			<button type="button" class="mailpn-quick-setup-close" data-mailpn-qs-dismiss aria-label="<?php esc_attr_e('Dismiss', 'mailpn'); ?>" title="<?php esc_attr_e('Dismiss', 'mailpn'); ?>"><i class="material-icons-outlined" aria-hidden="true">close</i></button>
			<div class="mailpn-quick-setup-icon"><span class="material-icons-outlined" aria-hidden="true">auto_fix_high</span></div>
			<div class="mailpn-quick-setup-info">
				<div class="mailpn-quick-setup-title"><?php esc_html_e('Quick Setup', 'mailpn'); ?></div>
				<div class="mailpn-quick-setup-desc"><?php echo esc_html__('Set the sender name to your site name and the sender address to the site admin email. You can connect your own SMTP server afterwards in the SMTP section of these settings.', 'mailpn'); ?></div>
				<div class="mailpn-quick-setup-notice" data-mailpn-qs-notice role="status" aria-live="polite" hidden></div>
			</div>
			<div class="mailpn-quick-setup-action">
				<button type="button" class="mailpn-btn mailpn-btn-mini" data-mailpn-qs-apply><?php esc_html_e('Auto-configure', 'mailpn'); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Apply this plugin's recommended defaults (the most common setup).
	 * Written per plugin; returning true marks the plugin
	 * auto-configured and hides the Quick Setup card.
	 */
	public static function apply_recommended_defaults() {
$changed = false;
if ((string) get_option('mailpn_from_name', '') === '') {
	update_option('mailpn_from_name', get_bloginfo('name'));
	$changed = true;
}
if ((string) get_option('mailpn_from_email', '') === '') {
	$mailpn_admin_email = get_option('admin_email');
	if (is_email($mailpn_admin_email)) {
		update_option('mailpn_from_email', $mailpn_admin_email);
		$changed = true;
	}
}
return $changed;
	}

	/** AJAX: run Auto-configure (dispatcher verified the nonce). */
	public static function ajax_auto_configure() {
		if (!current_user_can('manage_options')) {
			wp_send_json(['error_key' => 'permission_denied']);
		}
		if (!self::apply_recommended_defaults()) {
			wp_send_json(['error_key' => 'auto_configure_not_saved', 'error_content' => __('Auto-configure could not save the recommended settings. Please check that options can be written and try again.', 'mailpn')]);
		}
		update_option('mailpn_auto_configured', true);
		wp_send_json(['error_key' => '', 'statuses' => self::point_statuses()]);
	}

	/** AJAX: dismiss the Quick Setup card for this admin (dispatcher verified the nonce). */
	public static function ajax_quick_setup_dismiss() {
		if (!current_user_can('manage_options')) {
			wp_send_json(['error_key' => 'permission_denied']);
		}
		update_user_meta(get_current_user_id(), 'mailpn_quick_setup_dismissed', time());
		wp_send_json(['error_key' => '']);
	}

	/** Enqueue the setup-hub assets on the settings screen (blocks + Quick Setup card). */
	public static function enqueue_setup_hub() {
		if (!current_user_can('manage_options')) {
			return;
		}
		self::enqueue_assets();
		if (!wp_script_is('mailpn-tutorial', 'enqueued')) {
			wp_enqueue_style(
				'mailpn-tutorial',
				MAILPN_URL . 'assets/css/admin/mailpn-tutorial.css',
				[],
				MAILPN_VERSION
			);
			wp_enqueue_script(
				'mailpn-tutorial',
				MAILPN_URL . 'assets/js/admin/mailpn-tutorial.js',
				['jquery'],
				MAILPN_VERSION,
				true
			);
		}
		wp_localize_script('mailpn-tutorial', 'mailpnTutorialHub', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('mailpn-admin-nonce'),
			'hub'     => [
				'mode'     => 'dispatcher',
				'action'   => 'mailpn_ajax',
				'typeKey'  => 'mailpn_ajax_type',
				'nonceKey' => 'mailpn_ajax_nonce',
				'types'    => [
					'autoConfigure' => 'mailpn_auto_configure',
					'dismiss'       => 'mailpn_quick_setup_dismiss',
					'rating'        => 'mailpn_rating_submit',
				],
				'actions'  => [
					'autoConfigure' => 'mailpn_auto_configure',
					'dismiss'       => 'mailpn_quick_setup_dismiss',
					'rating'        => 'mailpn_rating_submit',
				],
				'i18n'     => [
					'applying' => __('Applying the recommended settings...', 'mailpn'),
					'done'     => __('Recommended settings applied. The page will now reload.', 'mailpn'),
					'error'    => __('The recommended settings could not be applied. Please try again.', 'mailpn'),
					'ratingSending' => __('Sending your feedback...', 'mailpn'),
					'ratingThanks'  => __('Thank you! Your rating has been recorded.', 'mailpn'),
					'ratingError'   => __('Something went wrong. Please try again.', 'mailpn'),
				],
			],
		]);
	}

	/* ------------------------------------------------------------------ */
	/* Rating block (bottom of the settings screen, once per admin)        */
	/* ------------------------------------------------------------------ */

	/** Where private rating feedback (under five stars) is emailed. */
	const RATING_FEEDBACK_EMAIL = 'info@padresenlanube.com';

	/** This plugin's public reviews page on WordPress.org, or '' when it has none yet. */
	public static function rating_reviews_url() {
		return 'https://wordpress.org/support/plugin/mailpn/reviews/';
	}

	/** The rating the current admin already left, or null when they have not rated yet. */
	public static function rating_state() {
		$state = get_user_meta(get_current_user_id(), 'mailpn_rating', true);
		if (is_array($state) && !empty($state['stars'])) {
			return [
				'stars' => max(1, min(5, (int) $state['stars'])),
				'via'   => isset($state['via']) ? (string) $state['via'] : '',
				'at'    => isset($state['at']) ? (int) $state['at'] : 0,
			];
		}
		return null;
	}

	/** The block only shows to admins who can manage the plugin and have not rated yet. */
	public static function rating_visible() {
		if (!current_user_can('manage_options')) {
			return false;
		}
		return null === self::rating_state();
	}

	/** Record the current admin's rating so the block never shows to them again. */
	private static function rating_record($stars, $via) {
		update_user_meta(get_current_user_id(), 'mailpn_rating', [
			'stars' => (int) $stars,
			'via'   => $via,
			'at'    => time(),
		]);
	}

	/** The rating block, printed at the bottom of the settings screen. */
	public static function render_rating_block() {
		if (!self::rating_visible()) {
			return;
		}
		?>
		<section class="mailpn-rating" data-mailpn-rating aria-labelledby="mailpn-rating-title">
			<div class="mailpn-rating-icon"><span class="material-icons-outlined" aria-hidden="true">star</span></div>
			<div class="mailpn-rating-main">
				<h3 class="mailpn-rating-title" id="mailpn-rating-title"><?php esc_html_e('Enjoying MailPN?', 'mailpn'); ?></h3>
				<p class="mailpn-rating-desc"><?php esc_html_e('Give it a star rating: five stars takes you to WordPress.org to leave a public review, and fewer stars opens a private feedback box that goes straight to the Padres en la Nube team. You can only rate once.', 'mailpn'); ?></p>
				<div class="mailpn-rating-stars" role="radiogroup" aria-label="<?php esc_attr_e('Your rating', 'mailpn'); ?>">
					<?php for ($mailpn_star = 1; $mailpn_star <= 5; $mailpn_star++) : ?>
						<button type="button" class="mailpn-rating-star" role="radio" aria-checked="false" tabindex="<?php echo $mailpn_star === 1 ? '0' : '-1'; ?>" data-rating-value="<?php echo esc_attr($mailpn_star); ?>" aria-label="<?php echo esc_attr(sprintf(/* translators: %d: Number of stars. */ _n('%d star', '%d stars', $mailpn_star, 'mailpn'), $mailpn_star)); ?>">
							<span class="material-icons-outlined" aria-hidden="true">star_border</span>
						</button>
					<?php endfor; ?>
				</div>
				<div class="mailpn-rating-feedback" data-mailpn-rating-feedback hidden>
					<label class="mailpn-rating-label" for="mailpn-rating-comment"><?php esc_html_e('Tell us what could be better and we will work on it:', 'mailpn'); ?></label>
					<textarea id="mailpn-rating-comment" class="mailpn-rating-textarea" rows="4" maxlength="5000"></textarea>
					<div class="mailpn-rating-actions">
						<button type="button" class="mailpn-btn mailpn-btn-mini" data-mailpn-rating-send><?php esc_html_e('Send feedback', 'mailpn'); ?></button>
					</div>
				</div>
				<p class="mailpn-rating-notice" data-mailpn-rating-notice role="status" aria-live="polite" hidden></p>
				<p class="mailpn-rating-error" data-mailpn-rating-error role="alert" hidden></p>
			</div>
		</section>
		<?php
	}

	/**
	 * Send one piece of private rating feedback to the Padres en la
	 * Nube team. When MailPN is active the mail goes through its
	 * dispatcher (MAILPN_Mailing::mailpn_sender), so it carries the
	 * site template and is recorded in MailPN's send log; wp_mail is
	 * only the reserve path for sites without MailPN. Returns true
	 * only when the mail was actually accepted, so a failed send is
	 * never recorded as a completed rating.
	 */
	private static function rating_send_feedback($stars, $comment) {
		$user = wp_get_current_user();
		/* translators: %s: Plugin name. */
		$subject = sprintf(__('[%s] Rating feedback', 'mailpn'), 'MailPN');
		$lines = [
			/* translators: %s: Plugin name. */
			sprintf(__('Plugin: %s', 'mailpn'), 'MailPN'),
			/* translators: %s: Plugin version. */
			sprintf(__('Version: %s', 'mailpn'), MAILPN_VERSION),
			/* translators: %d: Number of stars (1 to 4). */
			sprintf(__('Rating: %d of 5 stars', 'mailpn'), (int) $stars),
			/* translators: %s: Site URL. */
			sprintf(__('Site: %s', 'mailpn'), home_url()),
			/* translators: %s: Administrator display name. */
			sprintf(__('From: %s', 'mailpn'), $user ? $user->display_name : ''),
			'',
			__('Feedback:', 'mailpn'),
			$comment !== '' ? $comment : __('(No comment written.)', 'mailpn'),
		];
		$body = implode("\n", $lines);
		$to = apply_filters('mailpn_rating_feedback_email', self::RATING_FEEDBACK_EMAIL);
		if (!is_email($to)) {
			return false;
		}
		$headers = [];
		if ($user && is_email($user->user_email)) {
			$headers[] = 'Reply-To: ' . $user->display_name . ' <' . $user->user_email . '>';
		}
		if (class_exists('MAILPN_Mailing') && method_exists('MAILPN_Mailing', 'mailpn_sender')) {
			$mailpn = new MAILPN_Mailing();
			$result = $mailpn->mailpn_sender([
				'mailpn_user_to' => $to,
				'mailpn_subject' => $subject,
				'mailpn_type'    => 'mailpn_rating_feedback',
				'mailpn_source'  => 'mailpn',
			], nl2br(esc_html($body)));
			return true === $result;
		}
		return (bool) wp_mail($to, $subject, $body, $headers);
	}

	/** AJAX: record the current admin's one-time rating (dispatcher verified the nonce). */
	public static function ajax_rating_submit() {
		if (!current_user_can('manage_options')) {
			wp_send_json(['error_key' => 'permission_denied']);
		}
		if (null !== self::rating_state()) {
			wp_send_json(['error_key' => '', 'already' => true]);
		}
		$stars = isset($_POST['rating_stars']) ? absint(wp_unslash($_POST['rating_stars'])) : 0;
		if ($stars < 1 || $stars > 5) {
			wp_send_json(['error_key' => 'rating_invalid', 'error_content' => __('Please choose a star rating first.', 'mailpn')]);
		}
		if ($stars === 5) {
			$reviews_url = self::rating_reviews_url();
			self::rating_record(5, $reviews_url !== '' ? 'wporg' : 'thanks');
			wp_send_json(['error_key' => '', 'reviews_url' => $reviews_url]);
		}
		$comment = isset($_POST['rating_comment']) ? sanitize_textarea_field(wp_unslash($_POST['rating_comment'])) : '';
		if (!self::rating_send_feedback($stars, $comment)) {
			wp_send_json(['error_key' => 'rating_mail_failed', 'error_content' => __('Your feedback could not be sent. Please check the site email configuration and try again; nothing was recorded.', 'mailpn')]);
		}
		self::rating_record($stars, 'feedback');
		wp_send_json(['error_key' => '']);
	}

}

// Manual-configuration marker: observe writes to the options behind the
// configuration points on every request (settings saves never load the
// setup hub), so the listeners are registered here, at include time.
add_action('added_option', ['MAILPN_Tutorial', 'note_manual_option_write']);
add_action('updated_option', ['MAILPN_Tutorial', 'note_manual_option_write']);
