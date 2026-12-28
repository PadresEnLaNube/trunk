<?php
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current version of the plugin.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

class MAILPN
{
	/**
	 * The loader that's responsible for maintaining and registering all hooks that power the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      MAILPN_Loader    $mailpn_loader    Maintains and registers all hooks for the plugin.
	 */
	protected $mailpn_loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $mailpn_plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $mailpn_plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $mailpn_version    The current version of the plugin.
	 */
	protected $mailpn_version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin. Load the dependencies, define the locale, and set the hooks for the admin area and the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct()
	{
		$this->mailpn_version = MAILPN_VERSION;

		$this->mailpn_plugin_name = 'mailpn';

		self::mailpn_load_dependencies();
		self::mailpn_load_i18n();
		self::mailpn_define_common_hooks();
		self::mailpn_define_admin_hooks();
		self::mailpn_define_public_hooks();
		self::mailpn_define_post_types();
		self::mailpn_define_taxonomies();
		self::mailpn_load_ajax();
		self::mailpn_load_ajax_nopriv();
		self::mailpn_load_data();
		self::mailpn_load_templates();
		self::mailpn_load_settings();
		self::mailpn_load_shortcodes();
		self::mailpn_load_cron();
		self::mailpn_load_notifications();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 * - MAILPN_Loader. Orchestrates the hooks of the plugin.
	 * - MAILPN_i18n. Defines internationalization functionality.
	 * - MAILPN_Common. Defines hooks used accross both, admin and public side.
	 * - MAILPN_Admin. Defines all hooks for the admin area.
	 * - MAILPN_Public. Defines all hooks for the public side of the site.
	 * - MAILPN_Post_Type_Mail. Defines Mail custom post type.
	 * - MAILPN_Taxonomies_Mail. Defines Mail taxonomies.
	 * - MAILPN_Templates. Load plugin templates.
	 * - MAILPN_Data. Load main usefull data.
	 * - MAILPN_Functions_Post. Posts management functions.
	 * - MAILPN_Functions_User. Users management functions.
	 * - MAILPN_Functions_Attachment. Attachments management functions.
	 * - MAILPN_Functions_Settings. Define settings.
	 * - MAILPN_Functions_Forms. Forms management functions.
	 * - MAILPN_Functions_Ajax. Ajax functions.
	 * - MAILPN_Functions_Ajax_Nopriv. Ajax No Private functions.
	 * - MAILPN_Functions_Shortcodes. Define all shortcodes for the platform.
	 * - MAILPN_Cron. Define all cron jobs for the platform.
	 * - MAILPN_Mailing. Define all mailing functions for the platform.
	 * - MAILPN_Notifications. Define all notifications for the platform.
	 * - MAILPN_Click_Tracking. Define click tracking functionality.
	 *
	 * Create an instance of the loader which will be used to register the hooks with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_dependencies()
	{
		/**
		 * The class responsible for orchestrating the actions and filters of the core plugin.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-loader.php';

		/**
		 * Suppression list and secrets handling (1.0.121).
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-suppression.php';
		require_once MAILPN_DIR . 'includes/class-mailpn-secrets.php';
		MAILPN_Secrets::register();

		/**
		 * The class responsible for defining internationalization functionality of the plugin.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-i18n.php';

		/**
		 * The class responsible for defining all actions that occur both in the admin area and in the public-facing side of the site.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-common.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once MAILPN_DIR . 'includes/admin/class-mailpn-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the public-facing side of the site.
		 */
		require_once MAILPN_DIR . 'includes/public/class-mailpn-public.php';

		/**
		 * The class responsible for create the Mail custom post type.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-post-type-mail.php';

		/**
		 * The class responsible for create the Mail Record custom post type.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-post-type-rec.php';

		/**
		 * The class responsible for create the Mail custom taxonomies.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-taxonomies-mail.php';

		/**
		 * The class responsible for create the Mail Record custom taxonomies.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-taxonomies-rec.php';

		/**
		 * The class responsible for plugin templates.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-templates.php';

		/**
		 * The class getting key data of the platform.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-data.php';

		/**
		 * The class defining posts management functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-functions-post.php';

		/**
		 * The class defining users management functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-functions-user.php';

		/**
		 * The class defining attahcments management functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-functions-attachment.php';

		/**
		 * The class defining settings.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-settings.php';

		/**
		 * The class defining form management.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-forms.php';

		/**
		 * The class defining ajax functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-ajax.php';

		/**
		 * The class defining no private ajax functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-ajax-nopriv.php';

		/**
		 * The class defining shortcodes.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-shortcodes.php';

		/**
		 * The class defining cron.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-cron.php';

		/**
		 * The class defining mailing functions.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-debug.php';
		require_once MAILPN_DIR . 'includes/class-mailpn-mailing.php';

		/**
		 * The class defining notifications.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-notifications.php';

		/**
		 * The class defining dashboard functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-dashboard.php';

		/**
		 * The class responsible for popups functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-popups.php';

		/**
		 * The class responsible for click tracking functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-click-tracking.php';

		/**
		 * The class responsible for WooCommerce integration.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-woocommerce.php';

		/**
		 * The class responsible for notifications management.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-notifications-manager.php';

		/**
		 * The class responsible for tutorial onboarding functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-tutorial.php';

		/**
		 * The class responsible for selector functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-selector.php';
		require_once MAILPN_DIR . 'includes/class-mailpn-seasonal.php';

		/**
		 * The class responsible for ActiveCampaign import functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-import-activecampaign.php';

		/**
		 * The class responsible for Mailchimp import functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-import-mailchimp.php';

		/**
		 * The class responsible for MailPoet import functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-import-mailpoet.php';

		/**
		 * The class responsible for Klaviyo import functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-import-klaviyo.php';

		/**
		 * The class responsible for Brevo import functionality.
		 */
		require_once MAILPN_DIR . 'includes/class-mailpn-import-brevo.php';

		$this->mailpn_loader = new MAILPN_Loader();
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the MAILPN_i18n class in order to set the domain and to register the hook with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_i18n()
	{
		// Load the text domain directly at boot: the bundled
		// translations must be registered explicitly or they never
		// load on sites without wordpress.org language packs.
		$plugin_i18n = new MAILPN_i18n();
		$plugin_i18n->mailpn_load_plugin_textdomain();

		// Initialize Polylang integration - use a single, consolidated approach
		if (class_exists('Polylang')) {
			// Try to integrate with Polylang at a late hook to ensure it's fully loaded
			$this->mailpn_loader->mailpn_add_action('wp_loaded', $this, 'mailpn_attempt_polylang_integration', 20);
		}
	}

	/**
	 * Attempt to integrate with Polylang using a consolidated approach.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_attempt_polylang_integration()
	{
		// First, try the standard approach using global functions
		if (function_exists('pll_get_post_types') && function_exists('pll_get_taxonomies')) {
			$plugin_i18n = new MAILPN_i18n();
			add_filter('pll_get_post_types', array($plugin_i18n, 'mailpn_pll_get_post_types'), 10, 2);
			add_filter('pll_get_taxonomies', array($plugin_i18n, 'mailpn_pll_get_taxonomies'), 10, 2);
			return;
		}

		// If standard functions are not available, try direct integration
		$this->mailpn_register_post_types_directly_internal();
	}

	/**
	 * Internal method to register post types directly with Polylang.
	 *
	 * @since    1.0.0
	 */
	private function mailpn_register_post_types_directly_internal()
	{
		// Try to access Polylang's internal model
		global $polylang;

		if (isset($polylang) && is_object($polylang)) {
			// Check if we can access the model property
			if (property_exists($polylang, 'model') && is_object($polylang->model)) {
				// Try to directly manipulate Polylang's internal options
				$options = get_option('polylang');
				if ($options && is_array($options)) {
					$needs_update = false;
					if (!isset($options['post_types'])) {
						$options['post_types'] = array();
					}
					if (!isset($options['post_types']['mailpn_mail'])) {
						$options['post_types']['mailpn_mail'] = 'mailpn_mail';
						$needs_update = true;
					}
					if (!isset($options['taxonomies'])) {
						$options['taxonomies'] = array();
					}
					if (!isset($options['taxonomies']['mailpn_mail_category'])) {
						$options['taxonomies']['mailpn_mail_category'] = 'mailpn_mail_category';
						$needs_update = true;
					}
					if ($needs_update) {
						update_option('polylang', $options);
					}
				}
			}
		}

		// Also try using PLL() function if available
		if (function_exists('PLL')) {
			try {
				$polylang_instance = PLL();
				if ($polylang_instance && property_exists($polylang_instance, 'model')) {
					// Similar direct manipulation approach
					$options = get_option('polylang');
					if ($options && is_array($options)) {
						$needs_update = false;
						if (!isset($options['post_types'])) {
							$options['post_types'] = array();
						}
						if (!isset($options['post_types']['mailpn_mail'])) {
							$options['post_types']['mailpn_mail'] = 'mailpn_mail';
							$needs_update = true;
						}
						if (!isset($options['taxonomies'])) {
							$options['taxonomies'] = array();
						}
						if (!isset($options['taxonomies']['mailpn_mail_category'])) {
							$options['taxonomies']['mailpn_mail_category'] = 'mailpn_mail_category';
							$needs_update = true;
						}
						if ($needs_update) {
							update_option('polylang', $options);
						}
					}
				}
			} catch (Exception $e) {
				// Silently fail if PLL() throws an exception
			}
		}
	}

	/**
	 * Register all of the hooks related to the main functionalities of the plugin, common to public and admin faces.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_define_common_hooks()
	{
		// Create the suppression table / encrypt stored secrets after update.
		add_action('admin_init', ['MAILPN_Suppression', 'maybe_create_table']);
		add_action('admin_init', ['MAILPN_Secrets', 'maybe_migrate']);

		$plugin_common = new MAILPN_Common(self::mailpn_get_plugin_name(), self::mailpn_get_version());
		$this->mailpn_loader->mailpn_add_action('wp_enqueue_scripts', $plugin_common, 'mailpn_enqueue_styles');
		$this->mailpn_loader->mailpn_add_action('wp_enqueue_scripts', $plugin_common, 'mailpn_enqueue_scripts');
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_common, 'mailpn_enqueue_styles');
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_common, 'mailpn_enqueue_scripts');
		// The floating queue button prints on every admin screen and
		// on the front end, so its assets top up after the main bundle
		// decision (priority 20) wherever the button will appear.
		$this->mailpn_loader->mailpn_add_action('wp_enqueue_scripts', $plugin_common, 'mailpn_enqueue_queue_float_assets', 20);
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_common, 'mailpn_enqueue_queue_float_assets', 20);
		$this->mailpn_loader->mailpn_add_filter('body_class', $plugin_common, 'mailpn_body_classes');

		$plugin_post_type_mail = new MAILPN_Post_Type_Mail();
		$this->mailpn_loader->mailpn_add_action('mailpn_form_save', $plugin_post_type_mail, 'mailpn_form_save', 4, 999);

		$plugin_post_type_rec = new MAILPN_Post_Type_Rec();
		$this->mailpn_loader->mailpn_add_action('mailpn_form_save', $plugin_post_type_rec, 'mailpn_form_save', 4, 999);

		// Add AJAX hooks for rec post type
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_get_statistics', $plugin_post_type_rec, 'mailpn_get_statistics_data');

		// Add statistics button for rec post type
		$this->mailpn_loader->mailpn_add_action('restrict_manage_posts', $plugin_post_type_rec, 'mailpn_add_statistics_button');

		// Add floating queue status button for admins
		$this->mailpn_loader->mailpn_add_action('admin_footer', 'MAILPN_Mailing', 'mailpn_queue_status_button');
		$this->mailpn_loader->mailpn_add_action('wp_footer', 'MAILPN_Mailing', 'mailpn_queue_status_button');

		// Add click tracking endpoint
		add_action('init', function () {
			add_rewrite_rule(
				'^mailpn-track/?$',
				'index.php?mailpn-track=1',
				'top'
			);
		});

		add_filter('query_vars', function ($vars) {
			$vars[] = 'mailpn-track';
			$vars[] = 'mail_id';
			$vars[] = 'user_id';
			$vars[] = 'url';
			$vars[] = 'token';
			return $vars;
		});

		add_action('template_redirect', function () {
			if (get_query_var('mailpn-track')) {
				$mail_id = intval(get_query_var('mail_id'));
				$user_id = intval(get_query_var('user_id'));
				// Signed tracking link (HMAC verified below): recipients have
				// no session in their mail client, so no nonce is possible.
				$url = urldecode((string) get_query_var('url'));

				if ($mail_id && $user_id && $url) {
					// Verify HMAC token to prevent click fraud and open redirect
					$token = sanitize_text_field((string) get_query_var('token'));
					$expected_token = MAILPN_Click_Tracking::generate_tracking_token($mail_id, $user_id, $url);

					if (empty($token) || !hash_equals($expected_token, $token)) {
						wp_die(esc_html__('Invalid tracking link.', 'mailpn'), '', array('response' => 403));
					}

					// The HMAC above already proves we generated this link, so
					// external destinations are legitimate. Only the scheme is
					// validated (wp_validate_redirect would send external
					// campaign links to the homepage).
					$scheme = wp_parse_url($url, PHP_URL_SCHEME);
					if (!in_array($scheme, ['http', 'https'], true)) {
						wp_die(esc_html__('Invalid tracking link.', 'mailpn'), '', array('response' => 403));
					}
					MAILPN_Click_Tracking::track_click($mail_id, $user_id, $url);
					wp_redirect($url); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Signed tracking link, external destination is intended.
					exit;
				}
			}
		});

		// Initialize WooCommerce integration
		if (class_exists('WooCommerce')) {
			new MAILPN_WooCommerce();
		}

		// Add filter for notifications before form
		$notifications_manager = new MAILPN_Notifications_Manager();
		$this->mailpn_loader->mailpn_add_filter('userspn_notifications_before_form', $notifications_manager, 'mailpn_render_notifications_before_form', 10, 2);
		$this->mailpn_loader->mailpn_add_filter('userspn_profile_content', $notifications_manager, 'add_notifications_icon_to_profile', 10, 2);
	}

	/**
	 * Register all of the hooks related to the admin area functionality of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_define_admin_hooks()
	{
		$plugin_admin = new MAILPN_Admin(self::mailpn_get_plugin_name(), self::mailpn_get_version());
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_admin, 'mailpn_enqueue_styles');
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_admin, 'mailpn_enqueue_scripts');
	}

	/**
	 * Register all of the hooks related to the public-facing functionality of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_define_public_hooks()
	{
		$plugin_public = new MAILPN_Public(self::mailpn_get_plugin_name(), self::mailpn_get_version());
		$this->mailpn_loader->mailpn_add_action('wp_enqueue_scripts', $plugin_public, 'mailpn_enqueue_styles');
		$this->mailpn_loader->mailpn_add_action('wp_enqueue_scripts', $plugin_public, 'mailpn_enqueue_scripts');

		$plugin_user = new MAILPN_Functions_User();
		$this->mailpn_loader->mailpn_add_action('wp_login', $plugin_user, 'mailpn_wp_login');
		// Register newsletter activation hook only if method exists to avoid invalid callback fatals
		if (method_exists($plugin_user, 'mailpn_newsletter_activation_hook')) {
			$this->mailpn_loader->mailpn_add_action('updated_user_meta', $plugin_user, 'mailpn_newsletter_activation_hook', 10, 4);
		}
	}

	/**
	 * Register all Post Types with meta boxes and templates.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_define_post_types()
	{
		$plugin_post_type_mail = new MAILPN_Post_Type_Mail();
		$this->mailpn_loader->mailpn_add_action('init', $plugin_post_type_mail, 'mailpn_register_post_type', 10);

		$plugin_post_type_rec = new MAILPN_Post_Type_Rec();
		$this->mailpn_loader->mailpn_add_action('init', $plugin_post_type_rec, 'mailpn_register_post_type', 10);

		// Add meta boxes and related hooks for mail post type
		$this->mailpn_loader->mailpn_add_action('add_meta_boxes', $plugin_post_type_mail, 'mailpn_add_meta_box');
		$this->mailpn_loader->mailpn_add_action('save_post', $plugin_post_type_mail, 'mailpn_save_post');
		$this->mailpn_loader->mailpn_add_action('manage_mailpn_mail_posts_columns', $plugin_post_type_mail, 'mailpn_mail_posts_columns');
		$this->mailpn_loader->mailpn_add_action('manage_mailpn_mail_posts_custom_column', $plugin_post_type_mail, 'mailpn_mail_posts_custom_column', 10, 2);

		// Pre-send review (1.0.164): summary endpoint, its script and
		// the "Send the email" wording of the publish action.
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_send_review', $plugin_post_type_mail, 'mailpn_ajax_send_review');
		$this->mailpn_loader->mailpn_add_action('admin_enqueue_scripts', $plugin_post_type_mail, 'mailpn_enqueue_send_review');
		$this->mailpn_loader->mailpn_add_filter('gettext', $plugin_post_type_mail, 'mailpn_filter_publish_button_text', 10, 3);
		// The classic editor's publish button label is a context
		// string, so it needs the context filter as well (1.0.165).
		$this->mailpn_loader->mailpn_add_filter('gettext_with_context', $plugin_post_type_mail, 'mailpn_filter_publish_button_text_with_context', 10, 4);

		// Add meta boxes and related hooks for rec post type
		$this->mailpn_loader->mailpn_add_action('add_meta_boxes', $plugin_post_type_rec, 'mailpn_add_meta_box');
		$this->mailpn_loader->mailpn_add_action('save_post', $plugin_post_type_rec, 'mailpn_save_post');
		$this->mailpn_loader->mailpn_add_action('manage_mailpn_rec_posts_columns', $plugin_post_type_rec, 'mailpn_rec_posts_columns');
		$this->mailpn_loader->mailpn_add_action('manage_mailpn_rec_posts_custom_column', $plugin_post_type_rec, 'mailpn_rec_posts_custom_column', 10, 2);

		// Add filter hooks for rec post type
		$this->mailpn_loader->mailpn_add_action('restrict_manage_posts', $plugin_post_type_rec, 'mailpn_rec_filter_dropdown');
		$this->mailpn_loader->mailpn_add_action('pre_get_posts', $plugin_post_type_rec, 'mailpn_rec_filter_query');
		// "View in browser" row action on the Sendings list and its
		// authenticated admin endpoint (1.0.225)
		$this->mailpn_loader->mailpn_add_filter('post_row_actions', $plugin_post_type_rec, 'mailpn_rec_row_actions', 10, 2);
		$this->mailpn_loader->mailpn_add_action('admin_action_mailpn_view_sending', $plugin_post_type_rec, 'mailpn_view_sending');
		// One-time source attribution for pre-1.0.189 records
		$this->mailpn_loader->mailpn_add_action('admin_init', $plugin_post_type_rec, 'mailpn_rec_source_backfill');

		// Register distribution list CPT
		add_action('init', function() {
			register_post_type('mailpn_list', [
				'public'       => false,
				'show_ui'      => false,
				'show_in_menu' => false,
				'supports'     => ['title'],
				'capability_type' => 'post',
			]);
		});
	}

	/**
	 * Register all of the hooks related to Taxonomies.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_define_taxonomies()
	{
		$plugin_taxonomies_mail = new MAILPN_Taxonomies_Mail();
		$this->mailpn_loader->mailpn_add_action('init', $plugin_taxonomies_mail, 'mailpn_register_taxonomies', 15);

		$plugin_taxonomies_rec = new MAILPN_Taxonomies_Rec();
		$this->mailpn_loader->mailpn_add_action('init', $plugin_taxonomies_rec, 'mailpn_register_taxonomies', 15);
	}

	/**
	 * Load most common data used on the platform.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_data()
	{
		$plugin_data = new MAILPN_Data();

		if (is_admin()) {
			$this->mailpn_loader->mailpn_add_action('init', $plugin_data, 'mailpn_load_plugin_data');
		} else {
			$this->mailpn_loader->mailpn_add_action('wp_head', $plugin_data, 'mailpn_load_plugin_data');
		}

		$this->mailpn_loader->mailpn_add_action('wp_footer', $plugin_data, 'mailpn_flush_rewrite_rules');
		$this->mailpn_loader->mailpn_add_action('admin_footer', $plugin_data, 'mailpn_flush_rewrite_rules');
	}

	/**
	 * Register templates.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_templates()
	{
		if (!defined('DOING_AJAX')) {
			$plugin_templates = new MAILPN_Templates();
			$this->mailpn_loader->mailpn_add_action('wp_footer', $plugin_templates, 'load_plugin_templates');
			$this->mailpn_loader->mailpn_add_action('admin_footer', $plugin_templates, 'load_plugin_templates');
		}
	}

	/**
	 * Cron hooks and functionalities.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_cron()
	{
		$plugin_cron = new MAILPN_Cron();

		$this->mailpn_loader->mailpn_add_action('wp', $plugin_cron, 'cron_schedule');
		$this->mailpn_loader->mailpn_add_action('mailpn_cron_daily', $plugin_cron, 'mailpn_cron_daily');
		$this->mailpn_loader->mailpn_add_action('mailpn_cron_ten_minutes', $plugin_cron, 'mailpn_cron_ten_minutes');
		$this->mailpn_loader->mailpn_add_action('mailpn_cron_weekly', $plugin_cron, 'mailpn_cron_weekly');
		$this->mailpn_loader->mailpn_add_filter('cron_schedules', $plugin_cron, 'cron_ten_minutes_schedule');
	}

	/**
	 * Load notifications.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_notifications()
	{
		$plugin_notifications = new MAILPN_Notifications();
		$this->mailpn_loader->mailpn_add_action('wp_body_open', $plugin_notifications, 'mailpn_wp_body_open');

		if (class_exists('MAILPN_Notifications')) {
			// Aviso en admin
			$this->mailpn_loader->mailpn_add_action('admin_notices', 'MAILPN_Notifications', 'mailpn_check_welcome_notice');
			// Aviso en front-end (solo administradores)
			$this->mailpn_loader->mailpn_add_action('wp_body_open', 'MAILPN_Notifications', 'mailpn_check_welcome_notice');
		}
	}


	/**
	 * Register settings.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_settings()
	{
		$plugin_settings = new MAILPN_Settings();
		$this->mailpn_loader->mailpn_add_action('admin_menu', $plugin_settings, 'mailpn_admin_menu');
		$this->mailpn_loader->mailpn_add_action('activated_plugin', $plugin_settings, 'mailpn_activated_plugin');
		$this->mailpn_loader->mailpn_add_action('admin_init', $plugin_settings, 'mailpn_admin_init');
		$this->mailpn_loader->mailpn_add_action('admin_notices', $plugin_settings, 'mailpn_admin_notices');
		$this->mailpn_loader->mailpn_add_action('user_register', $plugin_settings, 'mailpn_user_register', 11, 1);
		$this->mailpn_loader->mailpn_add_action('set_user_role', $plugin_settings, 'mailpn_process_pending_welcome_registrations', 20, 3);
		$this->mailpn_loader->mailpn_add_action('profile_update', $plugin_settings, 'mailpn_process_pending_welcome_registrations', 20, 2);
		$this->mailpn_loader->mailpn_add_action('init', $plugin_settings, 'mailpn_init_hook');
		$this->mailpn_loader->mailpn_add_action('pre_get_posts', $plugin_settings, 'mailpn_pre_get_posts');
		$this->mailpn_loader->mailpn_add_filter('wp_mail_from', $plugin_settings, 'mailpn_wp_mail_from', 999);
		$this->mailpn_loader->mailpn_add_filter('wp_mail_from_name', $plugin_settings, 'mailpn_wp_mail_from_name', 999);
		$this->mailpn_loader->mailpn_add_filter('plugin_action_links_mailpn/mailpn.php', $plugin_settings, 'mailpn_plugin_action_links');
	}

	/**
	 * Load ajax functions.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_ajax()
	{
		$plugin_ajax = new MAILPN_Ajax();
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_ajax', $plugin_ajax, 'mailpn_ajax_server');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_update_cart_timestamp', $plugin_ajax, 'mailpn_update_cart_timestamp');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_nopriv_mailpn_update_cart_timestamp', $plugin_ajax, 'mailpn_update_cart_timestamp');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_mark_notification_read', $plugin_ajax, 'mailpn_mark_notification_read');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_mark_notification_unread', $plugin_ajax, 'mailpn_mark_notification_unread');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_mark_all_notifications_read', $plugin_ajax, 'mailpn_mark_all_notifications_read');
	}

	/**
	 * Load no private ajax functions.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_ajax_nopriv()
	{
		$plugin_ajax_nopriv = new MAILPN_Ajax_Nopriv();
		$this->mailpn_loader->mailpn_add_action('wp_ajax_mailpn_ajax_nopriv', $plugin_ajax_nopriv, 'mailpn_ajax_nopriv_server');
		$this->mailpn_loader->mailpn_add_action('wp_ajax_nopriv_mailpn_ajax_nopriv', $plugin_ajax_nopriv, 'mailpn_ajax_nopriv_server');
	}

	/**
	 * Register shortcodes of the platform.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function mailpn_load_shortcodes()
	{
		$plugin_shortcodes = new MAILPN_Shortcodes();
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-mail', $plugin_shortcodes, 'mailpn_mail');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-call-to-action', $plugin_shortcodes, 'mailpn_call_to_action');
		// Debug shortcodes removed
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-test-cart-processing', $plugin_shortcodes, 'mailpn_test_cart_processing_shortcode');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-notifications', $plugin_shortcodes, 'mailpn_notifications');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-notifications-counter', $plugin_shortcodes, 'mailpn_notifications_counter');

		$plugin_mailing = new MAILPN_Mailing();
		// Every HTML email gets a generated plain-text part
		// (multipart/alternative) unless one is already defined.
		add_action('phpmailer_init', [$plugin_mailing, 'mailpn_add_plain_text_part'], 20);
		// Use SMTP for native WordPress emails (password recovery, new user, comments, etc.) when both options are enabled.
		if (get_option('mailpn_smtp_enabled') === 'on' && get_option('mailpn_smtp_wp_native_emails') === 'on') {
			add_action('phpmailer_init', [$plugin_mailing, 'mailpn_configure_smtp']);
		}
		if (get_option('mailpn_password_new') === 'on') {
			$this->mailpn_loader->mailpn_add_filter('wp_new_user_notification_email', $plugin_mailing, 'mailpn_wp_new_user_notification_email', 10, 3);
		}

		if (get_option('mailpn_password_retrieve') === 'on') {
			$this->mailpn_loader->mailpn_add_filter('retrieve_password_message', $plugin_mailing, 'mailpn_retrieve_password_message', 10, 4);
		}

		// Apply exception domain filtering to ALL wp_mail calls (native WP emails,
		// other plugins, etc.). Runs at priority 1 so it blocks before any wrapping.
		// Emails already sent through mailpn_sender_run have their own exception
		// check, so this filter skips them (detected by mailpn-table-main marker).
		$this->mailpn_loader->mailpn_add_filter('wp_mail', $plugin_mailing, 'mailpn_wp_mail_exception_filter', 1, 1);

		if (get_option('mailpn_wp_emails_wrapper') === 'on') {
			$this->mailpn_loader->mailpn_add_filter('wp_mail', $plugin_mailing, 'mailpn_wp_mail_wrapper', 99, 1);
			add_action('wp_mail_succeeded', [$plugin_mailing, 'mailpn_log_wrapped_email']);
		}

		// WooCommerce emails wrapper
		if (get_option('mailpn_wc_emails_wrapper') === 'on' && class_exists('WooCommerce')) {
			$this->mailpn_loader->mailpn_add_filter('wp_mail', $plugin_mailing, 'mailpn_wc_mail_wrapper', 98, 1);
			$this->mailpn_loader->mailpn_add_filter('woocommerce_email_styles', $plugin_mailing, 'mailpn_wc_email_styles', 999, 2);
		}

		$this->mailpn_loader->mailpn_add_shortcode('mailpn-sender', $plugin_mailing, 'mailpn_sender');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-text', $plugin_mailing, 'mailpn_text');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-contents', $plugin_mailing, 'mailpn_contents');
		$this->mailpn_loader->mailpn_add_shortcode('user-name', $plugin_mailing, 'mailpn_user_name');
		$this->mailpn_loader->mailpn_add_shortcode('post-name', $plugin_mailing, 'mailpn_post_name');
		$this->mailpn_loader->mailpn_add_shortcode('new-contents', $plugin_mailing, 'mailpn_new_contents');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-tools', $plugin_mailing, 'mailpn_tools');
		$this->mailpn_loader->mailpn_add_shortcode('mailpn-test-email-button', $plugin_mailing, 'mailpn_test_email_btn');

		// Register the tracking endpoint
		$this->mailpn_loader->mailpn_add_action('rest_api_init', $plugin_mailing, 'register_tracking_endpoint');
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress. Then it flushes the rewrite rules if needed.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_run()
	{
		$this->mailpn_loader->mailpn_run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function mailpn_get_plugin_name()
	{
		return $this->mailpn_plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    MAILPN_Loader    Orchestrates the hooks of the plugin.
	 */
	public function mailpn_get_loader()
	{
		return $this->mailpn_loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function mailpn_get_version()
	{
		return $this->mailpn_version;
	}
}