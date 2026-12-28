<?php
/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    mailpn
 * @subpackage mailpn/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Activator {
	/**
   * Plugin activation functions
   *
   * Functions to be loaded on plugin activation. This actions creates roles, options and post information attached to the plugin.
	 *
	 * @since    1.0.0
	 */
	public static function mailpn_activate() {
		MAILPN_Activity_History::maybe_create_table();
		if (class_exists('MAILPN_Review_History')) {
			MAILPN_Review_History::maybe_create_table();
		}
    require_once MAILPN_DIR . 'includes/class-mailpn-suppression.php';
    MAILPN_Suppression::maybe_create_table();

    require_once MAILPN_DIR . 'includes/class-mailpn-functions-post.php';
    require_once MAILPN_DIR . 'includes/class-mailpn-functions-attachment.php';

    $post_functions = new MAILPN_Functions_Post();
    $attachment_functions = new MAILPN_Functions_Attachment();

    add_role('mailpn_role_manager', esc_html(__('MailPN', 'mailpn')));

    $mailpn_role_admin = get_role('administrator');
    $mailpn_role_manager = get_role('mailpn_role_manager');

    $mailpn_role_manager->add_cap('upload_files'); 
    $mailpn_role_manager->add_cap('read'); 

    foreach (MAILPN_CPTS as $cpt_key => $cpt_name) { 
      $mailpn_role_admin->add_cap('manage_' . $cpt_key . '_options');
      $mailpn_role_manager->add_cap('manage_' . $cpt_key . '_options');
    }

    if (empty(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_mail', 'post_status' => 'any', ]))) {
      // Fresh install (no MailPN emails exist yet): open and click
      // tracking start enabled, so statistics work from the first
      // campaign. add_option() never overwrites, and existing
      // installs — which already have emails — never enter this
      // block, so their saved (or deliberately absent) tracking
      // choices are untouched by the default.
      add_option('mailpn_open_tracking', 'on');
      add_option('mailpn_click_tracking', 'on');

      $mailpn_title = __('Test email', 'mailpn');
      $mailpn_post_content = __('Test email content', 'mailpn');
      $mailpn_id = $post_functions->mailpn_insert_post(esc_html($mailpn_title), $mailpn_post_content, '', sanitize_title(esc_html($mailpn_title)), 'mailpn_mail', 'publish', 1);

      update_post_meta($mailpn_id, 'mailpn_type', 'email_one_time');
      update_post_meta($mailpn_id, 'mailpn_distribution', 'private_user');
      update_post_meta($mailpn_id, 'mailpn_distribution_user', [get_current_user_id()]);
    }

    update_option('mailpn_options_changed', true);
    
    // Set transient for redirect (expires in 30 seconds)
    set_transient('mailpn_activation_redirect', true, 30);
  }
}