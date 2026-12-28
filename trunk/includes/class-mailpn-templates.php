<?php
/**
 * Load the plugin templates.
 *
 * Loads the plugin template files getting them from the templates folders inside common, public or admin, depending on access requirements.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Templates {
	/**
	 * Load the plugin templates.
	 *
	 * @since    1.0.0
	 */
	public function load_plugin_templates() {
		if (is_admin() && (!class_exists('MAILPN_Common') || !MAILPN_Common::mailpn_is_own_admin_screen(isset($GLOBALS['hook_suffix']) && is_string($GLOBALS['hook_suffix']) ? $GLOBALS['hook_suffix'] : ''))) {
			return;
		}
		require_once MAILPN_DIR . 'templates/mailpn-footer.php';
	}
}