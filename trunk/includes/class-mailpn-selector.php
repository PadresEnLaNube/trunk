<?php
/**
 * MAILPN Custom Selector.
 *
 * A custom select plugin with multiple selection and search capabilities.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

if (!defined('ABSPATH')) {
    exit;
}

class MAILPN_Selector {
    private static $instance = null;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    public function enqueue_scripts($hook_suffix = '') {
        // Admin: only on MailPN screens. Front end: follow the
        // conditional enqueue decision.
        if (is_admin()) {
            if (!class_exists('MAILPN_Common') || !MAILPN_Common::mailpn_is_own_admin_screen(is_string($hook_suffix) ? $hook_suffix : '')) {
                return;
            }
        } elseif (class_exists('MAILPN_Common') && !MAILPN_Common::mailpn_front_assets_needed()) {
            return;
        }
        wp_enqueue_style(
            'mailpn-selector',
            ( defined( 'MAILPN_URL' ) ? MAILPN_URL : plugin_dir_url( __FILE__ ) ) . 'assets/css/mailpn-selector.css',
            array(),
            ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/css/mailpn-selector.css' ) ? filemtime( MAILPN_DIR . 'assets/css/mailpn-selector.css' ) : ( '1.0.0' ) )
        );

        wp_enqueue_script(
            'mailpn-selector',
            ( defined( 'MAILPN_URL' ) ? MAILPN_URL : plugin_dir_url( __FILE__ ) ) . 'assets/js/mailpn-selector.js',
            array('jquery'),
            ( defined( 'MAILPN_DIR' ) && file_exists( MAILPN_DIR . 'assets/js/mailpn-selector.js' ) ? filemtime( MAILPN_DIR . 'assets/js/mailpn-selector.js' ) : ( '1.0.0' ) ),
            true
        );

        wp_localize_script('mailpn-selector', 'MAILPN_Selector', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mailpn-selector-nonce')
        ));
    }
}