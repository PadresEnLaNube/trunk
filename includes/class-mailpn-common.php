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
	}

	/**
	 * Register the stylesheets.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_styles()
	{
		if (!wp_style_is('wph-material-icons-outlined', 'enqueued')) {
			wp_enqueue_style('wph-material-icons-outlined', MAILPN_URL . 'assets/css/material-icons-outlined.min.css', [], $this->version, 'all');
		}

		if (!wp_style_is($this->plugin_name . '-selector', 'enqueued')) {
			wp_enqueue_style($this->plugin_name . '-selector', MAILPN_URL . 'assets/css/mailpn-selector.css', [], $this->version, 'all');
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

		wp_enqueue_style($this->plugin_name, MAILPN_URL . 'assets/css/mailpn.css', [], $this->version, 'all');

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
	public function mailpn_enqueue_scripts()
	{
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
				'nonce' => wp_create_nonce('mailpn_notification_nonce'),
				'mark_read_text' => __('Mark as read', 'mailpn'),
				'mark_unread_text' => __('Mark as unread', 'mailpn'),
				'processing_text' => __('Processing...', 'mailpn'),
			]);
		}

		wp_localize_script($this->plugin_name, 'mailpn_ajax', [
			'ajax_url' => admin_url('admin-ajax.php'),
			'mailpn_ajax_nonce' => wp_create_nonce('mailpn-nonce'),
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
