<?php
/**
 * The-global functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the-global stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Common
{

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version)
	{
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		self::$instance = $this;
		if (!is_admin()) {
			add_filter('do_shortcode_tag', [__CLASS__, 'mailpn_maybe_enqueue_on_shortcode'], 10, 2);
			add_filter('render_block', [__CLASS__, 'mailpn_maybe_enqueue_on_block'], 10, 2);
		}
	}

	/** Singleton used by the late (shortcode/block render) enqueue. */
	private static $instance = null;

	/** Cached front-end asset decision for this request (null = undecided). */
	private static $front_assets_needed = null;

	/**
	 * Whether this wp-admin screen belongs to MailPN.
	 *
	 * Since 1.0.135 the common/admin/selector assets load only here:
	 * MailPN menu pages, its post types (campaigns, sendings, lists,
	 * segments, incl. their taxonomy screens) and the widgets screen
	 * (MailPN blocks). Other wp-admin screens (dashboard, posts,
	 * plugins, users...) no longer pay for the bundle; admin notices
	 * use core notice markup and need no MailPN assets. Force the
	 * assets on another screen with the mailpn_force_admin_assets
	 * filter (receives the decision and the hook suffix).
	 *
	 * @param string $hook_suffix admin_enqueue_scripts hook suffix.
	 * @return bool
	 */
	public static function mailpn_is_own_admin_screen($hook_suffix = '')
	{
		$pages = ['mailpn_options', 'mailpn_dashboard', 'mailpn_imports', 'mailpn_distribution_lists'];
		$needed = false;
		if (is_string($hook_suffix) && '' !== $hook_suffix) {
			foreach ($pages as $page) {
				if (false !== strpos($hook_suffix, $page)) {
					$needed = true;
					break;
				}
			}
			if ('widgets.php' === $hook_suffix) {
				$needed = true;
			}
		}
		if (!$needed && isset($_GET['page']) && is_string($_GET['page']) && in_array(sanitize_key(wp_unslash($_GET['page'])), $pages, true)) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
			$needed = true;
		}
		if (!$needed) {
			$screen = function_exists('get_current_screen') ? get_current_screen() : null;
			$post_type = $screen && !empty($screen->post_type) ? $screen->post_type : '';
			if ('' === $post_type && isset($_GET['post_type']) && is_string($_GET['post_type'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing check.
				$post_type = sanitize_key(wp_unslash($_GET['post_type']));
			}
			$needed = 0 === strpos($post_type, 'mailpn_');
		}
		return (bool) apply_filters('mailpn_force_admin_assets', $needed, $hook_suffix);
	}

	/** Front-end shortcodes whose output needs the common assets. */
	private static function mailpn_front_shortcode_tags()
	{
		$tags = [
			'mailpn-mail',
			'mailpn-call-to-action',
			'mailpn-notifications',
			'mailpn-notifications-counter',
			'mailpn-subscribe',
			'mailpn-preferences',
			'mailpn-test-cart-processing',
		];
		// The UsersPN profile popup is printed on every page and renders
		// [userspn-profile] / [userspn-notifications] in the footer.
		// MailPN markup only appears inside the notifications tab, which
		// exists for logged-in users only; counting these tags for
		// anonymous visitors loaded the whole MailPN bundle site-wide.
		if (is_user_logged_in()) {
			$tags[] = 'userspn-notifications';
			$tags[] = 'userspn-profile';
		}
		return $tags;
	}

	/**
	 * Whether the common assets are needed on this front-end request.
	 *
	 * The common bundle (popups, selector, tooltips, Trumbowyg, Owl,
	 * forms/ajax and the main stylesheet) is an admin/form toolkit, so
	 * since 1.0.133 it is no longer enqueued for every visitor. On the
	 * front end it loads only when the page actually contains one of
	 * this plugin's shortcodes/blocks/forms (post content, loop posts,
	 * active widgets or page-builder data), when a plugin action/notice
	 * is present in the URL, in the Customizer preview, or when forced
	 * with the filter below. If a shortcode/block is rendered somewhere
	 * this check cannot see (theme template, FSE template part, another
	 * plugin), the assets are enqueued late at render time instead, so
	 * existing forms keep working (styles then print in the footer).
	 * In wp-admin they load only on MailPN screens (see
	 * mailpn_is_own_admin_screen()).
	 *
	 * Force the assets on every front-end page (e.g. a form hardcoded
	 * in the theme that must be styled in the head):
	 *
	 *     add_filter( 'mailpn_force_front_assets', '__return_true' );
	 *
	 * @since 1.0.133
	 * @return bool
	 */
	public static function mailpn_front_assets_needed()
	{
		if (is_admin()) {
			return true;
		}
		if (null !== self::$front_assets_needed) {
			return self::$front_assets_needed;
		}

		$needed = (bool) apply_filters('mailpn_force_front_assets', false);

		if (!$needed && function_exists('is_customize_preview') && is_customize_preview()) {
			$needed = true;
		}

		if (!$needed) {
			foreach (['mailpn_action', 'mailpn_notice', 'mailpn_popup', 'mailpn_subscribe', 'mailpn_btn_id', 'mailpn_tab'] as $param) {
				// Presence only; the value is sanitized where it is used.
				if (isset($_GET[$param])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$needed = true;
					break;
				}
			}
		}

		// Admin-only front-end UI: the floating queue button (shown
		// when mail is pending) and the welcome-email notice.
		if (!$needed && current_user_can('manage_options')) {
			$queue = get_option('mailpn_queue', []);
			if (is_array($queue)) {
				foreach ($queue as $users) {
					if (is_array($users) && !empty($users)) {
						$needed = true;
						break;
					}
				}
			}
			if (!$needed && get_option('userspn_newsletter_activation') === 'on') {
				$needed = true;
			}
		}

		if (!$needed) {
			$needed = self::mailpn_page_content_needs_assets();
		}

		self::$front_assets_needed = $needed;
		return $needed;
	}

	/** Scan queried/loop posts, builder data and active widgets. */
	private static function mailpn_page_content_needs_assets()
	{
		$contents = [];
		$post_ids = [];

		$queried = function_exists('get_queried_object') ? get_queried_object() : null;
		if ($queried instanceof WP_Post) {
			$contents[] = $queried->post_content;
			$post_ids[] = (int) $queried->ID;
		}

		global $wp_query;
		if (isset($wp_query->posts) && is_array($wp_query->posts)) {
			foreach ($wp_query->posts as $post) {
				if ($post instanceof WP_Post) {
					$contents[] = $post->post_content;
					$post_ids[] = (int) $post->ID;
				}
			}
		}

		foreach ($contents as $content) {
			if (self::mailpn_content_needs_assets($content)) {
				return true;
			}
		}

		// Page builders keep the form/shortcode outside post_content.
		$builder_keys = ['_elementor_data', '_fl_builder_data', '_bricks_page_content_2'];
		foreach (array_slice(array_unique($post_ids), 0, 20) as $post_id) {
			foreach ($builder_keys as $key) {
				$value = get_post_meta($post_id, $key, true);
				if (!empty($value) && self::mailpn_value_needs_assets($value)) {
					return true;
				}
			}
		}

		// Active widgets (text/block/custom HTML with a shortcode, etc.).
		$sidebars = get_option('sidebars_widgets', []);
		if (is_array($sidebars)) {
			$checked = [];
			foreach ($sidebars as $sidebar_id => $widgets) {
				if ('wp_inactive_widgets' === $sidebar_id || 'array_version' === $sidebar_id || !is_array($widgets)) {
					continue;
				}
				foreach ($widgets as $widget_id) {
					if (!is_string($widget_id)) {
						continue;
					}
					$base = preg_replace('/-\d+$/', '', $widget_id);
					if (isset($checked[$base])) {
						continue;
					}
					$checked[$base] = true;
					$value = get_option('widget_' . $base, []);
					if (!empty($value) && self::mailpn_value_needs_assets($value)) {
						return true;
					}
				}
			}
		}

		return false;
	}

	private static function mailpn_content_needs_assets($content)
	{
		if (!is_string($content) || '' === $content) {
			return false;
		}
		foreach (self::mailpn_front_shortcode_tags() as $tag) {
			if (function_exists('has_shortcode') && has_shortcode($content, $tag)) {
				return true;
			}
		}
		return self::mailpn_value_needs_assets($content);
	}

	/** Shortcode/block/class markers inside a string, array or object. */
	private static function mailpn_value_needs_assets($value)
	{
		if (is_array($value) || is_object($value)) {
			$value = function_exists('wp_json_encode') ? wp_json_encode($value) : '';
		}
		if (!is_string($value) || '' === $value) {
			return false;
		}
		foreach (self::mailpn_front_shortcode_tags() as $tag) {
			if (false !== strpos($value, '[' . $tag)) {
				return true;
			}
		}
		if (false !== strpos($value, '<!-- wp:mailpn/')) {
			return true;
		}
		return (bool) preg_match('/(mailpn-(subscribe|preferences|notifications|call-to-action|form|popup)[\s"\x27]|data-mailpn-)/', $value);
	}

	/**
	 * Enqueue the common assets at render time. Safety net for a
	 * shortcode/block the enqueue-time check could not see (theme or
	 * FSE template, another plugin's output): WordPress prints the
	 * late styles/scripts in the footer, so the form still works.
	 */
	public static function mailpn_enqueue_front_assets_late()
	{
		if (is_admin() || null === self::$instance) {
			return;
		}
		if (wp_style_is(self::$instance->plugin_name, 'enqueued') && wp_script_is(self::$instance->plugin_name, 'enqueued')) {
			return;
		}
		self::$front_assets_needed = true;
		self::$instance->mailpn_enqueue_styles(true);
		self::$instance->mailpn_enqueue_scripts(true);
	}

	/** do_shortcode_tag filter: late-enqueue for our shortcodes. */
	public static function mailpn_maybe_enqueue_on_shortcode($output, $tag)
	{
		if (!is_admin() && in_array($tag, self::mailpn_front_shortcode_tags(), true)) {
			self::mailpn_enqueue_front_assets_late();
		}
		return $output;
	}

	/** render_block filter: late-enqueue for our blocks. */
	public static function mailpn_maybe_enqueue_on_block($block_content, $block)
	{
		if (!is_admin() && isset($block['blockName']) && is_string($block['blockName']) && 0 === strpos($block['blockName'], 'mailpn/')) {
			self::mailpn_enqueue_front_assets_late();
		}
		return $block_content;
	}


	/**
	 * Register the stylesheets.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_styles($force = false)
	{
		// Front end: only when needed (see mailpn_front_assets_needed).
		// $force === true is the late render-time enqueue; in wp-admin
		// $force is the hook suffix and assets load only on MailPN
		// screens (mailpn_is_own_admin_screen()).
		if (true !== $force && ((is_admin() && !self::mailpn_is_own_admin_screen(is_string($force) ? $force : '')) || (!is_admin() && !self::mailpn_front_assets_needed()))) {
			return;
		}
		if (!wp_style_is('wph-material-icons-outlined', 'enqueued')) {
			wp_enqueue_style('wph-material-icons-outlined', MAILPN_URL . 'assets/css/material-icons-outlined.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name . '-selector', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-selector', MAILPN_URL . 'assets/css/mailpn-selector.css', [], ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/css/mailpn-selector.css' ) ? filemtime( MAILPN_DIR . 'assets/css/mailpn-selector.css' ) : ( $this->version ) ), 'all');
		}

		if (!wp_style_is('wph-trumbowyg', 'enqueued')) {
			wp_enqueue_style('wph-trumbowyg', MAILPN_URL . 'assets/css/trumbowyg.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], $this->version, 'all');
		}


		if (!wp_style_is('mailpn-tooltips', 'enqueued')) {
			wp_enqueue_style('mailpn-tooltips', MAILPN_URL . 'assets/css/mailpn-tooltips.css', [], $this->version, 'all');
		}

		if (!wp_style_is('wph-owl', 'enqueued')) {
			wp_enqueue_style('wph-owl', MAILPN_URL . 'assets/css/owl.min.css', [], $this->version, 'all');
		}

		wp_enqueue_style($this->plugin_name, MAILPN_URL . 'assets/css/mailpn.css', [], ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/css/mailpn.css' ) ? filemtime( MAILPN_DIR . 'assets/css/mailpn.css' ) : ( $this->version ) ), 'all');

		// Inject dynamic color variables from options into :root
		$colors_map = [
			'--mailpn-color-main' => get_option('mailpn_color_main'),
			'--mailpn-bg-color-main' => get_option('mailpn_bg_color_main'),
			'--mailpn-border-color-main' => get_option('mailpn_border_color_main'),
			'--mailpn-color-main-alt' => get_option('mailpn_color_main_alt'),
			'--mailpn-bg-color-main-alt' => get_option('mailpn_bg_color_main_alt'),
			'--mailpn-border-color-main-alt' => get_option('mailpn_border_color_main_alt'),
			'--mailpn-color-main-blue' => get_option('mailpn_color_main_blue'),
			'--mailpn-color-main-green' => get_option('mailpn_color_main_green'),
		];

		$vars = [];
		foreach ($colors_map as $var => $val) {
			if (!empty($val) && is_string($val)) {
				$clean = preg_replace('/[^a-zA-Z0-9#%(),.\- ]/', '', $val);
				$vars[] = esc_attr($var) . ':' . esc_attr($clean);
			}
		}
		if (!empty($vars)) {
			$inline_css = ':root{' . implode(';', $vars) . ';}';
			wp_add_inline_style($this->plugin_name, $inline_css);
		}

		// Inject custom CSS from settings
		$custom_css = get_option('mailpn_custom_css');
		if (!empty($custom_css)) {
			wp_add_inline_style($this->plugin_name, wp_strip_all_tags($custom_css));
		}
	}

	/**
	 * Register the JavaScript.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_scripts($force = false)
	{
		if (true !== $force && ((is_admin() && !self::mailpn_is_own_admin_screen(is_string($force) ? $force : '')) || (!is_admin() && !self::mailpn_front_assets_needed()))) {
			return;
		}
		if (!wp_script_is('jquery-ui-sortable', 'enqueued')) {
			wp_enqueue_script('jquery-ui-sortable');
		}

		if(!wp_script_is($this->plugin_name . '-selector', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-selector', MAILPN_URL . 'assets/js/mailpn-selector.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		if (!wp_script_is('wph-trumbowyg', 'enqueued')) {
			wp_enqueue_script('wph-trumbowyg', MAILPN_URL . 'assets/js/trumbowyg.min.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		if (!wp_script_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-popups', MAILPN_URL . 'assets/js/mailpn-popups.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		if (!wp_script_is('mailpn-tooltips', 'enqueued')) {
			wp_enqueue_script('mailpn-tooltips', MAILPN_URL . 'assets/js/mailpn-tooltips.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		if (!wp_script_is('wph-owl', 'enqueued')) {
			wp_enqueue_script('wph-owl', MAILPN_URL . 'assets/js/owl.min.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		wp_enqueue_script($this->plugin_name, MAILPN_URL . 'assets/js/mailpn.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		wp_enqueue_script($this->plugin_name . '-ajax', MAILPN_URL . 'assets/js/mailpn-ajax.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		wp_enqueue_script($this->plugin_name . '-aux', MAILPN_URL . 'assets/js/mailpn-aux.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		wp_enqueue_script($this->plugin_name . '-forms', MAILPN_URL . 'assets/js/mailpn-forms.js', ['jquery', 'jquery-ui-sortable'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);

		if (!wp_script_is($this->plugin_name . '-notifications', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-notifications', MAILPN_URL . 'assets/js/mailpn-notifications.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
			wp_localize_script($this->plugin_name . '-notifications', 'mailpn_notifications_ajax', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => is_user_logged_in() ? wp_create_nonce('mailpn_notification_nonce') : '',
				'mark_read_text' => __('Mark as read', 'mailpn'),
				'mark_unread_text' => __('Mark as unread', 'mailpn'),
				'read_text' => __('Read', 'mailpn'),
				'unread_text' => __('Unread', 'mailpn'),
				'see_more_text' => __('See more', 'mailpn'),
				'see_less_text' => __('See less', 'mailpn'),
				'processing_text' => __('Processing...', 'mailpn'),
			]);
		}

		// Nonces are split per surface (1.0.121): public forms, logged-in
		// user actions (cart) and the private admin dispatcher. The admin
		// nonce is only localized for users who may use the dispatcher, so
		// anonymous visitors no longer receive it in the page HTML.
		$mailpn_public_nonce = wp_create_nonce('mailpn-public-nonce');
		$mailpn_user_nonce = is_user_logged_in() ? wp_create_nonce('mailpn-user-nonce') : '';
		$mailpn_admin_nonce = (current_user_can('manage_options') || current_user_can('edit_mailpn_mail'))
			? wp_create_nonce('mailpn-admin-nonce')
			: '';

		wp_localize_script($this->plugin_name, 'mailpn_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			// Legacy field kept for existing JS: the strongest nonce this
			// visitor is entitled to (admin > user > public).
			'mailpn_ajax_nonce' => $mailpn_admin_nonce !== '' ? $mailpn_admin_nonce : ($mailpn_user_nonce !== '' ? $mailpn_user_nonce : $mailpn_public_nonce),
			'mailpn_public_nonce' => $mailpn_public_nonce,
			'mailpn_user_nonce' => $mailpn_user_nonce,
			'mailpn_admin_nonce' => $mailpn_admin_nonce,
			'nonce' => $mailpn_user_nonce,
		]);

		wp_localize_script($this->plugin_name, 'mailpn_path', [
			'main' => MAILPN_URL,
			'assets' => MAILPN_URL . 'assets/',
			'css' => MAILPN_URL . 'assets/css/',
			'js' => MAILPN_URL . 'assets/js/',
			'media' => MAILPN_URL . 'assets/media/',
		]);

		$mailpn_action = !empty($_GET['mailpn_action']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_GET['mailpn_action'])) : '';
		$mailpn_btn_id = !empty($_GET['mailpn_btn_id']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_GET['mailpn_btn_id'])) : '';
		$mailpn_popup = !empty($_GET['mailpn_popup']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_GET['mailpn_popup'])) : '';
		$mailpn_tab = !empty($_GET['mailpn_tab']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_GET['mailpn_tab'])) : '';

		wp_localize_script($this->plugin_name, 'mailpn_action', [
			'action' => $mailpn_action,
			'btn_id' => $mailpn_btn_id,
			'popup' => $mailpn_popup,
			'tab' => $mailpn_tab,
		]);

		$mailpn_notice = !empty($_GET['mailpn_notice']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_GET['mailpn_notice'])) : '';

		wp_localize_script($this->plugin_name, 'mailpn_notice', [
			'notice' => $mailpn_notice,
		]);

		wp_localize_script($this->plugin_name, 'mailpn_trumbowyg', [
			'path' => MAILPN_URL . 'assets/media/trumbowyg-icons.svg',
		]);

		wp_localize_script($this->plugin_name, 'mailpn_i18n', [
			'an_error_has_occurred' => esc_html(__('An error has occurred. Please try again in a few minutes.', 'mailpn')),
			'user_unlogged' => esc_html(__('Please create a new user or login to save the information.', 'mailpn')),
			'saved_successfully' => esc_html(__('Saved successfully', 'mailpn')),
			'edit_image' => esc_html(__('Edit image', 'mailpn')),
			'edit_images' => esc_html(__('Edit images', 'mailpn')),
			'select_image' => esc_html(__('Select image', 'mailpn')),
			'select_images' => esc_html(__('Select images', 'mailpn')),
			'edit_video' => esc_html(__('Edit video', 'mailpn')),
			'edit_videos' => esc_html(__('Edit videos', 'mailpn')),
			'select_video' => esc_html(__('Select video', 'mailpn')),
			'select_videos' => esc_html(__('Select videos', 'mailpn')),
			'edit_audio' => esc_html(__('Edit audio', 'mailpn')),
			'edit_audios' => esc_html(__('Edit audios', 'mailpn')),
			'select_audio' => esc_html(__('Select audio', 'mailpn')),
			'select_audios' => esc_html(__('Select audios', 'mailpn')),
			'edit_file' => esc_html(__('Edit file', 'mailpn')),
			'edit_files' => esc_html(__('Edit files', 'mailpn')),
			'select_file' => esc_html(__('Select file', 'mailpn')),
			'select_files' => esc_html(__('Select files', 'mailpn')),
			'upload_remove' => esc_html(__('Remove', 'mailpn')),
			'ordered_element' => esc_html(__('Ordered element', 'mailpn')),
			'resend_errors_title' => esc_html(__('Resend emails with errors', 'mailpn')),
			/* translators: %d: Number of emails with errors */
			'resend_errors_description' => esc_html(__('The following %d email(s) had errors during sending. Click "Accept" to retry sending to these recipients.', 'mailpn')),
			'confirm_resend' => esc_html(__('Accept and resend', 'mailpn')),
			'cancel' => esc_html(__('Cancel', 'mailpn')),
			'sending' => esc_html(__('Sending...', 'mailpn')),
			'showing_errors' => esc_html(__('Showing {showing} of {total} errors', 'mailpn')),
			'load_all_errors' => esc_html(__('Load all {count} errors', 'mailpn')),
			'queue_details_title' => esc_html(__('Queue Details', 'mailpn')),
			'queue_status' => esc_html(__('Queue Status', 'mailpn')),
			'error' => esc_html(__('Error', 'mailpn')),
			'retry' => esc_html(__('Retry', 'mailpn')),
			'error_loading_queue_status' => esc_html(__('Error loading queue status', 'mailpn')),
			'error_resuming_queue' => esc_html(__('Error resuming queue', 'mailpn')),
			'error_pausing_queue' => esc_html(__('Error pausing queue', 'mailpn')),
			'error_stopping_queue' => esc_html(__('Error stopping queue', 'mailpn')),
			'error_loading_more' => esc_html(__('Error loading more items', 'mailpn')),
			'error_removing_from_queue' => esc_html(__('Error removing from queue', 'mailpn')),
			'paused' => esc_html(__('Paused', 'mailpn')),
			'active' => esc_html(__('Active', 'mailpn')),
			'paused_by_errors_msg' => esc_html(__('Paused due to consecutive errors', 'mailpn')),
			'paused_daily_limit' => esc_html(__('Paused due to daily limit', 'mailpn')),
			'consecutive_errors' => esc_html(__('Consecutive errors', 'mailpn')),
			'sending_limits' => esc_html(__('Sending Limits', 'mailpn')),
			'daily_sent' => esc_html(__('Sent today', 'mailpn')),
			'rate_limit' => esc_html(__('Rate limit', 'mailpn')),
			'emails_per_10min' => esc_html(__('emails every 10 minutes', 'mailpn')),
			'pending_emails' => esc_html(__('Pending Emails', 'mailpn')),
			'showing_first_10' => esc_html(__('Showing first 10 of {count}', 'mailpn')),
			'showing_first_30' => esc_html(__('Showing first 30 of {count}', 'mailpn')),
			'no_pending_emails' => esc_html(__('No emails pending in queue', 'mailpn')),
			'close' => esc_html(__('Close', 'mailpn')),
			'confirm_resume_queue' => esc_html(__('Are you sure you want to resume the queue? Make sure you have fixed the issue that caused the errors.', 'mailpn')),
			'resuming' => esc_html(__('Resuming...', 'mailpn')),
			'resume_queue' => esc_html(__('Resume Queue', 'mailpn')),
			'queue_resumed' => esc_html(__('Queue resumed successfully', 'mailpn')),
			'pause_queue' => esc_html(__('Pause Queue', 'mailpn')),
			'confirm_pause_queue' => esc_html(__('Are you sure you want to pause the email sending queue?', 'mailpn')),
			'stop_queue' => esc_html(__('Stop Queue', 'mailpn')),
			'confirm_stop_queue' => esc_html(__('Are you sure you want to stop the queue? This cancels all pending emails and removes them from the queue. This action cannot be undone.', 'mailpn')),
			'processing_queue' => esc_html(__('Processing queue', 'mailpn')),
			'confirm_remove_from_queue' => esc_html(__('Are you sure you want to remove this email from the queue?', 'mailpn')),
			'remove_from_queue' => esc_html(__('Remove from queue', 'mailpn')),
			'load_more' => esc_html(__('Load more', 'mailpn')),
			'loading' => esc_html(__('Loading...', 'mailpn')),
			'showing' => esc_html(__('Showing', 'mailpn')),
			'of' => esc_html(__('of', 'mailpn')),
			'statistics' => esc_html(__('Statistics', 'mailpn')),
			'total_pending' => esc_html(__('Total pending', 'mailpn')),
			'sent_today' => esc_html(__('Sent today', 'mailpn')),
			'templates_in_queue' => esc_html(__('Templates in Queue', 'mailpn')),
			'next_batch' => esc_html(__('Next Batch', 'mailpn')),
			'sending_now' => esc_html(__('Sending now', 'mailpn')),
			'batch' => esc_html(__('Batch', 'mailpn')),
			'resume_at' => esc_html(__('Will resume at', 'mailpn')),
			'sending_tomorrow' => esc_html(__('Sending tomorrow', 'mailpn')),
			'scheduled_for' => esc_html(__('Scheduled for', 'mailpn')),
			'error_details' => esc_html(__('Error Details', 'mailpn')),
			'recipient' => esc_html(__('Recipient', 'mailpn')),
			'template' => esc_html(__('Template', 'mailpn')),
			'subject' => esc_html(__('Subject', 'mailpn')),
			'error_message' => esc_html(__('Error Message', 'mailpn')),
			'no_error_details' => esc_html(__('No error details available', 'mailpn')),
			'technical_details' => esc_html(__('Technical Details', 'mailpn')),
			'timestamp' => esc_html(__('Timestamp', 'mailpn')),
			'server_ip' => esc_html(__('Server IP', 'mailpn')),
			'headers' => esc_html(__('Headers', 'mailpn')),
			'record_id' => esc_html(__('Record ID', 'mailpn')),
			'loading_error_details' => esc_html(__('Loading error details...', 'mailpn')),
			'check_deliverability' => esc_html(__('Check Deliverability', 'mailpn')),
			'analyzing_config' => esc_html(__('Analyzing email configuration...', 'mailpn')),
			'deliverability_score' => esc_html(__('Deliverability Score', 'mailpn')),
			'dns_records' => esc_html(__('DNS Records', 'mailpn')),
			'blacklist_check' => esc_html(__('Blacklist Check', 'mailpn')),
			'smtp_config' => esc_html(__('SMTP Configuration', 'mailpn')),
			'passed' => esc_html(__('Passed', 'mailpn')),
			'warning' => esc_html(__('Warning', 'mailpn')),
			'failed' => esc_html(__('Failed', 'mailpn')),
			'not_found' => esc_html(__('Not found', 'mailpn')),
			'found' => esc_html(__('Found', 'mailpn')),
			'configured' => esc_html(__('Configured', 'mailpn')),
			'not_configured' => esc_html(__('Not configured', 'mailpn')),
			'recommended' => esc_html(__('Recommended', 'mailpn')),
			'suggestion' => esc_html(__('Suggestion', 'mailpn')),
			'advanced_header_analysis' => esc_html(__('Advanced Header Analysis', 'mailpn')),
			'paste_headers' => esc_html(__('Paste email headers', 'mailpn')),
			'analyze_headers' => esc_html(__('Analyze Headers', 'mailpn')),
			'external_test' => esc_html(__('External Service Test', 'mailpn')),
			'test_with_mailtester' => esc_html(__('Test with Mail-Tester', 'mailpn')),
			'send_test_email' => esc_html(__('Send Test Email', 'mailpn')),
			'check_mailtester_results' => esc_html(__('Go back to Mail-Tester and click "Then check your score" to see your deliverability report.', 'mailpn')),
			'global_error_log' => esc_html(__('Global Error Log', 'mailpn')),
			'global_error_log_desc' => esc_html(__('Recent errors from all email sending attempts', 'mailpn')),
			'loading' => esc_html(__('Loading', 'mailpn')),
			'view_full_log' => esc_html(__('View Full Log', 'mailpn')),
			'clear_log' => esc_html(__('Clear Log', 'mailpn')),
			'no_error_log' => esc_html(__('No errors in log', 'mailpn')),
			'total_errors' => esc_html(__('Total errors', 'mailpn')),
			'network_error' => esc_html(__('Network error', 'mailpn')),
			'confirm_clear_log' => esc_html(__('Are you sure you want to clear the error log?', 'mailpn')),
			'clearing' => esc_html(__('Clearing...', 'mailpn')),
			'log_cleared' => esc_html(__('Error log has been cleared', 'mailpn')),
		]);

		// Initialize popups
		MAILPN_Popups::instance();

		// Initialize selectors
		MAILPN_Selector::instance();
		// Seasonal is instantiated while the enqueue hook is already
		// running, so the callback it registers for that hook would
		// never fire in this request; enqueue its stylesheet
		// directly, the same way Common attaches the selector assets.
		MAILPN_Seasonal::instance()->enqueue_scripts(is_string($force) ? $force : '');
	}

	/**
	 * Enqueue exactly what the floating queue status button needs,
	 * wherever the button is printed.
	 *
	 * MAILPN_Mailing::mailpn_queue_status_button() prints the button
	 * in the footer of every wp-admin screen (and the front end for
	 * administrators) whenever mail is pending, but the main bundle
	 * above only loads on MailPN screens and on front pages that need
	 * it. On any other admin screen the button rendered without its
	 * stylesheet or its click handler. This runs after the main
	 * enqueue callbacks (priority 20) and tops up only the missing
	 * pieces: icon font, main stylesheet (button and queue popup
	 * styles), popups assets, the esc_html helper and the dedicated
	 * queue float script. When the main bundle is absent it also
	 * localizes the mailpn_ajax / mailpn_i18n globals the float
	 * script expects.
	 */
	public function mailpn_enqueue_queue_float_assets()
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		// Mirror the render condition of the button itself.
		$queue = get_option('mailpn_queue', []);
		$total_pending = 0;
		if (is_array($queue)) {
			foreach ($queue as $users) {
				if (is_array($users)) {
					$total_pending += count($users);
				}
			}
		}
		if ($total_pending === 0) {
			return;
		}

		if (!wp_style_is('wph-material-icons-outlined', 'enqueued')) {
			wp_enqueue_style('wph-material-icons-outlined', MAILPN_URL . 'assets/css/material-icons-outlined.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name, 'enqueued')) {
			wp_enqueue_style($this->plugin_name, MAILPN_URL . 'assets/css/mailpn.css', [], ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/css/mailpn.css' ) ? filemtime( MAILPN_DIR . 'assets/css/mailpn.css' ) : ( $this->version ) ), 'all');
		}

		if (!wp_style_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], $this->version, 'all');
		}

		if (!wp_script_is($this->plugin_name . '-popups', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-popups', MAILPN_URL . 'assets/js/mailpn-popups.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		// Suite tooltips for the status popup footer icon buttons.
		if (!wp_style_is('mailpn-tooltips', 'enqueued')) {
			wp_enqueue_style('mailpn-tooltips', MAILPN_URL . 'assets/css/mailpn-tooltips.css', [], $this->version, 'all');
		}

		if (!wp_script_is('mailpn-tooltips', 'enqueued')) {
			wp_enqueue_script('mailpn-tooltips', MAILPN_URL . 'assets/js/mailpn-tooltips.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		if (!wp_script_is($this->plugin_name . '-aux', 'enqueued')) {
			wp_enqueue_script($this->plugin_name . '-aux', MAILPN_URL . 'assets/js/mailpn-aux.js', ['jquery'], $this->version, false, ['in_footer' => true, 'strategy' => 'defer']);
		}

		wp_enqueue_script($this->plugin_name . '-queue-float', MAILPN_URL . 'assets/js/mailpn-queue-float.js', ['jquery', $this->plugin_name . '-aux', $this->plugin_name . '-popups'], ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/js/mailpn-queue-float.js' ) ? filemtime( MAILPN_DIR . 'assets/js/mailpn-queue-float.js' ) : ( $this->version ) ), false, ['in_footer' => true, 'strategy' => 'defer']);

		// The float script talks to the private dispatcher through its
		// OWN localized global, always attached to its own handle. The
		// shared mailpn_ajax global cannot be trusted for this: sibling
		// suite plugins publish their own mailpn_ajax compatibility
		// object (UsersPN ships one carrying the legacy 'mailpn-nonce',
		// for the old shared surface), and when their assignment prints
		// after MailPN's, the browser ends up sending the legacy nonce,
		// which the private dispatcher rejects.
		wp_localize_script($this->plugin_name . '-queue-float', 'mailpn_queue_float', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'mailpn_ajax_nonce' => wp_create_nonce('mailpn-admin-nonce'),
		]);

		// The main bundle localizes these globals on its own handle;
		// only provide them here when that bundle is not on the page.
		if (!wp_script_is($this->plugin_name, 'enqueued')) {
			wp_localize_script($this->plugin_name . '-queue-float', 'mailpn_ajax', [
				'ajax_url' => admin_url('admin-ajax.php'),
				'mailpn_ajax_nonce' => wp_create_nonce('mailpn-admin-nonce'),
			]);

			wp_localize_script($this->plugin_name . '-queue-float', 'mailpn_i18n', [
				'queue_status' => esc_html(__('Queue Status', 'mailpn')),
				'error' => esc_html(__('Error', 'mailpn')),
				'retry' => esc_html(__('Retry', 'mailpn')),
				'error_loading_queue_status' => esc_html(__('Error loading queue status', 'mailpn')),
				'error_resuming_queue' => esc_html(__('Error resuming queue', 'mailpn')),
				'error_pausing_queue' => esc_html(__('Error pausing queue', 'mailpn')),
				'error_stopping_queue' => esc_html(__('Error stopping queue', 'mailpn')),
				'error_loading_more' => esc_html(__('Error loading more items', 'mailpn')),
				'error_removing_from_queue' => esc_html(__('Error removing from queue', 'mailpn')),
				'network_error' => esc_html(__('Network error', 'mailpn')),
				'paused' => esc_html(__('Paused', 'mailpn')),
				'paused_by_errors_msg' => esc_html(__('Paused due to consecutive errors', 'mailpn')),
				'paused_daily_limit' => esc_html(__('Paused due to daily limit', 'mailpn')),
				'resume_at' => esc_html(__('Will resume at', 'mailpn')),
				'active' => esc_html(__('Active', 'mailpn')),
				'processing_queue' => esc_html(__('Processing queue', 'mailpn')),
				'statistics' => esc_html(__('Statistics', 'mailpn')),
				'total_pending' => esc_html(__('Total pending', 'mailpn')),
				'sent_today' => esc_html(__('Sent today', 'mailpn')),
				'rate_limit' => esc_html(__('Rate limit', 'mailpn')),
				'templates_in_queue' => esc_html(__('Templates in Queue', 'mailpn')),
				'pending' => esc_html(__('pending', 'mailpn')),
				'pending_emails' => esc_html(__('Pending Emails', 'mailpn')),
				'scheduled_for' => esc_html(__('Scheduled for', 'mailpn')),
				'close' => esc_html(__('Close', 'mailpn')),
				'resume_queue' => esc_html(__('Resume Queue', 'mailpn')),
				'confirm_resume_queue' => esc_html(__('Are you sure you want to resume the queue? Make sure you have fixed the issue that caused the errors.', 'mailpn')),
				'resuming' => esc_html(__('Resuming...', 'mailpn')),
				'queue_resumed' => esc_html(__('Queue resumed successfully', 'mailpn')),
				'pause_queue' => esc_html(__('Pause Queue', 'mailpn')),
				'confirm_pause_queue' => esc_html(__('Are you sure you want to pause the email sending queue?', 'mailpn')),
				'stop_queue' => esc_html(__('Stop Queue', 'mailpn')),
				'confirm_stop_queue' => esc_html(__('Are you sure you want to stop the queue? This cancels all pending emails and removes them from the queue. This action cannot be undone.', 'mailpn')),
				'pausing' => esc_html(__('Pausing...', 'mailpn')),
				'queue_paused' => esc_html(__('Queue paused', 'mailpn')),
				'loading' => esc_html(__('Loading...', 'mailpn')),
				'confirm_remove_from_queue' => esc_html(__('Are you sure you want to remove this email from the queue?', 'mailpn')),
				'load_more' => esc_html(__('Load more', 'mailpn')),
				'showing' => esc_html(__('Showing', 'mailpn')),
				'of' => esc_html(__('of', 'mailpn')),
				'next_batch' => esc_html(__('Next Batch', 'mailpn')),
				'sending_now' => esc_html(__('Sending now', 'mailpn')),
				'batch' => esc_html(__('Batch', 'mailpn')),
				'sending_tomorrow' => esc_html(__('Sending tomorrow', 'mailpn')),
			]);
		}
	}

	public function mailpn_body_classes($classes)
	{
		$classes[] = 'mailpn-body';

		if (!is_user_logged_in()) {
			$classes[] = 'mailpn-body-unlogged';
		} else {
			$classes[] = 'mailpn-body-logged-in';

			$user = new WP_User(get_current_user_id());
			foreach ($user->roles as $role) {
				$classes[] = 'mailpn-body-' . $role;
			}
		}

		return $classes;
	}
}
