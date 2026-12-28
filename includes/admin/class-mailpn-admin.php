<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the admin-specific stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/admin
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Admin {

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
	public function __construct($plugin_name, $version) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_styles($hook_suffix = '') {
		if (!MAILPN_Common::mailpn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
			return;
		}
		wp_enqueue_style($this->plugin_name . '-admin', MAILPN_URL . 'assets/css/admin/mailpn-admin.css', [], ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/css/admin/mailpn-admin.css' ) ? filemtime( MAILPN_DIR . 'assets/css/admin/mailpn-admin.css' ) : ( $this->version ) ), 'all');

		// Load tutorial styles on settings page
		if (isset($_GET['page']) && is_string($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'mailpn_options') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing flag.
			MAILPN_Tutorial::enqueue_assets();
			MAILPN_Tutorial::enqueue_setup_hub();
		}

		// Load dashboard styles if on dashboard page
		if (isset($_GET['page']) && is_string($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'mailpn_dashboard') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing flag.
			wp_enqueue_style($this->plugin_name . '-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], $this->version, 'all');
			wp_enqueue_style($this->plugin_name . '-dashboard', MAILPN_URL . 'assets/css/admin/mailpn-dashboard.css', [], $this->version, 'all');
			// Shared BasePN table component styles (statistics popups).
			wp_enqueue_style($this->plugin_name . '-basepn-tables', MAILPN_URL . 'assets/css/basepn-tables.css', [], $this->version, 'all');
		}
		
		// Load statistics styles if on mail records page
		global $typenow;
		if ($typenow === 'mailpn_rec') {
			wp_enqueue_style($this->plugin_name . '-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], $this->version, 'all');
			wp_enqueue_style($this->plugin_name . '-statistics', MAILPN_URL . 'assets/css/mailpn-statistics.css', [], $this->version, 'all');
		}

		// Load popup styles on mail template listing page
		if ($typenow === 'mailpn_mail') {
			wp_enqueue_style($this->plugin_name . '-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], $this->version, 'all');
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_scripts($hook_suffix = '') {
		if (!MAILPN_Common::mailpn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
			return;
		}
		wp_enqueue_media();
		
		// Load admin script on admin pages
		wp_enqueue_script($this->plugin_name . '-admin', MAILPN_URL . 'assets/js/admin/mailpn-admin.js', ['jquery'], $this->version, true);
		
		// Localize script for AJAX functionality
		wp_localize_script($this->plugin_name . '-admin', 'mailpn_ajax', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'mailpn_ajax_nonce' => wp_create_nonce('mailpn-admin-nonce'),
		));
		
		// Load dashboard scripts if on dashboard page
		if (isset($_GET['page']) && is_string($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'mailpn_dashboard') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing flag.
			// Load Chart.js for dashboard charts
			wp_enqueue_script('chartjs', MAILPN_URL . 'assets/js/vendor/chart-4.min.js', [], '4.4.7', true);

			// Load popups script first (dependency)
			wp_enqueue_script($this->plugin_name . '-popups', MAILPN_URL . 'assets/js/mailpn-popups.js', ['jquery'], $this->version, true);

			// Shared BasePN table component script (statistics popups).
			wp_enqueue_script($this->plugin_name . '-basepn-tables', MAILPN_URL . 'assets/js/basepn-tables.js', ['jquery'], $this->version, true);

			// Load dashboard script (now depends on Chart.js too)
			wp_enqueue_script($this->plugin_name . '-dashboard', MAILPN_URL . 'assets/js/admin/mailpn-dashboard.js', ['jquery', $this->plugin_name . '-popups', 'chartjs', $this->plugin_name . '-basepn-tables'], $this->version, true);

			// Localize script for translations and data
			wp_localize_script($this->plugin_name . '-dashboard', 'mailpn_dashboard', array(
				'search_placeholder' => __('Search emails...', 'mailpn'),
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('mailpn_dashboard_nonce'),
			));

			// Localize MAILPN_Data for loader access
			wp_localize_script($this->plugin_name . '-dashboard', 'MAILPN_Data', array(
				'mailpn_loader' => MAILPN_Data::mailpn_loader(true),
			));

			// Localize stats data for Chart.js + period switching
			$period = isset($_GET['period']) ? sanitize_text_field(wp_unslash($_GET['period'])) : 'week';
			$dashboard_obj = new MAILPN_Dashboard();
			$widget_labels = [
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'sent'       => __('Emails sent (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'opened'     => __('Emails opened (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'clicked'    => __('Clicks (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'open_rate'  => __('Open rate (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'click_rate' => __('Click rate (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'bounce_rate'      => __('Bounce rate (%s)', 'mailpn'),
				/* translators: %s: Time period (e.g. "this week", "this month") */
				'unsubscribe_rate' => __('Unsubscribe rate (%s)', 'mailpn'),
			];

			// We need to call the private method via a quick reflection or duplicate the chart query.
			// Since get_charts_data is private static, we use the AJAX handler pattern: call a lightweight
			// helper that the class exposes for enqueue purposes.
			$charts_data = MAILPN_Dashboard::get_charts_data_for_enqueue($period);

			wp_localize_script($this->plugin_name . '-dashboard', 'mailpnDashboardStats', array(
				'ajaxUrl'      => admin_url('admin-ajax.php'),
				'nonce'        => wp_create_nonce('mailpn-admin-nonce'),
				'chartsData'   => $charts_data,
				'period'       => $period,
				'widgetLabels' => $widget_labels,
				'i18n'         => array(
					'sent'         => __('Sent', 'mailpn'),
					'opened'       => __('Opened', 'mailpn'),
					'clicked'      => __('Clicks', 'mailpn'),
					'bounced'      => __('Bounced', 'mailpn'),
					'unsubscribed' => __('Unsubscribed', 'mailpn'),
					'loading'      => __('Loading...', 'mailpn'),
				),
			));
		}
		
		// Load popup scripts on mail template listing page
		global $typenow;
		if ($typenow === 'mailpn_mail') {
			wp_enqueue_script($this->plugin_name . '-popups', MAILPN_URL . 'assets/js/mailpn-popups.js', ['jquery'], $this->version, true);

			$status_popup_js = "
				jQuery(document).ready(function($) {
					// Popup container
					if (!$('#mailpn-status-detail-popup').length) {
						$('body').append(
							'<div id=\"mailpn-status-detail-popup\" class=\"mailpn-popup mailpn-popup-size-medium\" style=\"display:none;\">' +
								'<div class=\"mailpn-popup-content mailpn-pt-0\">' +
									'<div class=\"mailpn-popup-body\" id=\"mailpn-status-detail-body\">' +
										'<p style=\"text-align:center;padding:30px;\"><i class=\"material-icons-outlined\" style=\"font-size:32px;animation:spin 1s linear infinite;\">autorenew</i></p>' +
									'</div>' +
								'</div>' +
							'</div>'
						);
					}

					$(document).on('click', '.mailpn-status-clickable', function(e) {
						e.preventDefault();
						var postId = $(this).data('post-id');
						if (!postId) return;

						$('#mailpn-status-detail-body').html('<p style=\"text-align:center;padding:30px;\"><i class=\"material-icons-outlined\" style=\"font-size:32px;\">hourglass_top</i></p>');
						MAILPN_Popups.open('mailpn-status-detail-popup');

						$.post(mailpn_ajax.ajax_url, {
							action: 'mailpn_ajax',
							mailpn_ajax_type: 'mailpn_status_details',
							mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
							post_id: postId
						}, function(raw) {
							var res = typeof raw === 'string' ? JSON.parse(raw) : raw;
							if (res.error_key === '') {
								$('#mailpn-status-detail-body').html(res.html);
							} else {
								$('#mailpn-status-detail-body').html('<p>' + (res.error_content || 'Error') + '</p>');
							}
						}).fail(function() {
							$('#mailpn-status-detail-body').html('<p>Connection error</p>');
						});
					});
				});
			";
			wp_add_inline_script($this->plugin_name . '-popups', $status_popup_js);
		}

		// Load statistics scripts if on mail records page
		if ($typenow === 'mailpn_rec') {
			// Load Chart.js for charts
			wp_enqueue_script('chartjs', MAILPN_URL . 'assets/js/vendor/chart-3.min.js', [], '3.9.1', true);
			
			// Load popups script first (dependency)
			wp_enqueue_script($this->plugin_name . '-popups', MAILPN_URL . 'assets/js/mailpn-popups.js', ['jquery'], $this->version, true);
			
			// Load statistics script
			wp_enqueue_script($this->plugin_name . '-statistics', MAILPN_URL . 'assets/js/mailpn-statistics.js', ['jquery', $this->plugin_name . '-popups', 'chartjs'], $this->version, true);
			
			// Localize script for translations and AJAX
			wp_localize_script($this->plugin_name . '-statistics', 'mailpn_statistics_ajax', array(
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('mailpn_statistics_nonce'),
				// Corporate colors configured in Settings > Design, so the
				// statistics cards and charts follow the plugin palette
				// instead of the default WordPress blue/green.
				'colors' => array(
					'main' => sanitize_hex_color(get_option('mailpn_color_main')) ?: '#86b3ac',
					'alt' => sanitize_hex_color(get_option('mailpn_color_main_alt')) ?: '#6a9a94',
					'blue' => sanitize_hex_color(get_option('mailpn_color_main_blue')) ?: '#86b3ac',
					'green' => sanitize_hex_color(get_option('mailpn_color_main_green')) ?: '#86b3ac',
				),
				'i18n' => array(
					'total_emails' => __('Total emails', 'mailpn'),
					'opened_emails' => __('Opened emails', 'mailpn'),
					'open_rate' => __('Open rate', 'mailpn'),
					'total_clicks' => __('Total clicks', 'mailpn'),
					'sent_vs_opened' => __('Sent vs Opened', 'mailpn'),
					'clicks_by_url' => __('Clicks by URL', 'mailpn'),
					'clicks_details' => __('Clicks Details', 'mailpn'),
					'url' => __('URL', 'mailpn'),
					'clicks' => __('Clicks', 'mailpn'),
					'sent_emails' => __('Sent emails', 'mailpn'),
				),
			));
		}
	}
}
