<?php

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to enqueue the public-facing stylesheet and JavaScript.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/public
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Public {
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

	/** Singleton used by the late (shortcode/block render) enqueue. */
	private static $instance = null;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct($plugin_name, $version) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		self::$instance = $this;
		if (!is_admin()) {
			// Registered after MAILPN_Common's filters, so the common
			// bundle (Owl etc.) is enqueued before this public script.
			add_filter('do_shortcode_tag', [__CLASS__, 'mailpn_maybe_enqueue_on_shortcode'], 10, 2);
			add_filter('render_block', [__CLASS__, 'mailpn_maybe_enqueue_on_block'], 10, 2);
		}
	}

	/**
	 * Late-enqueue the public assets when a MailPN shortcode/block is
	 * rendered somewhere the enqueue-time check could not see. The
	 * tag/block lists mirror MAILPN_Common::mailpn_front_assets_needed().
	 *
	 * @since 1.0.133
	 */
	public static function mailpn_maybe_enqueue_on_shortcode($output, $tag) {
		$tags = ['mailpn-mail', 'mailpn-call-to-action', 'mailpn-notifications', 'mailpn-notifications-counter', 'mailpn-subscribe', 'mailpn-preferences', 'mailpn-test-cart-processing'];
		// See MAILPN_Common::mailpn_front_shortcode_tags(): the UsersPN
		// footer popup only contains MailPN markup for logged-in users.
		if (is_user_logged_in()) {
			$tags[] = 'userspn-notifications';
			$tags[] = 'userspn-profile';
		}
		if (!is_admin() && null !== self::$instance && in_array($tag, $tags, true)) {
			self::$instance->mailpn_enqueue_styles(true);
			self::$instance->mailpn_enqueue_scripts(true);
		}
		return $output;
	}

	public static function mailpn_maybe_enqueue_on_block($block_content, $block) {
		if (!is_admin() && null !== self::$instance && isset($block['blockName']) && is_string($block['blockName']) && 0 === strpos($block['blockName'], 'mailpn/')) {
			self::$instance->mailpn_enqueue_styles(true);
			self::$instance->mailpn_enqueue_scripts(true);
		}
		return $block_content;
	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_styles($force = false) {
		// Front end only with a MailPN shortcode/block/form on the
		// page (or the mailpn_force_front_assets filter); see
		// MAILPN_Common::mailpn_front_assets_needed().
		if (true !== $force && class_exists('MAILPN_Common') && !MAILPN_Common::mailpn_front_assets_needed()) {
			return;
		}
		wp_enqueue_style($this->plugin_name . '-public', MAILPN_URL . 'assets/css/public/mailpn-public.css', [], $this->version, 'all');
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_enqueue_scripts($force = false) {
		if (true !== $force && class_exists('MAILPN_Common') && !MAILPN_Common::mailpn_front_assets_needed()) {
			return;
		}
		wp_enqueue_script($this->plugin_name . '-public', MAILPN_URL . 'assets/js/public/mailpn-public.js', ['jquery'], $this->version, false);
	}
}