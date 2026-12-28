<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

// Only clean up if the user opted in
if (get_option('mailpn_options_remove') !== 'on') {
	return;
}

// Remove custom post types and their meta
$post_types = array('mailpn_mail', 'mailpn_rec', 'mailpn_segment', 'mailpn_list');
foreach ($post_types as $post_type) {
	$posts = get_posts(array(
		'post_type'   => $post_type,
		'numberposts' => -1,
		'post_status' => 'any',
		'fields'      => 'ids',
	));
	foreach ($posts as $post_id) {
		wp_delete_post($post_id, true);
	}
}

// Remove plugin options
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'mailpn\_%'");

// Remove user meta
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'mailpn\_%'");

// Remove custom capabilities from roles
$roles = wp_roles();
foreach ($roles->role_objects as $role) {
	foreach (array_keys($role->capabilities) as $cap) {
		if (strpos($cap, 'mailpn_') === 0) {
			$role->remove_cap($cap);
		}
	}
}

// Clear scheduled cron events
wp_clear_scheduled_hook('mailpn_spam_scan_cron');
wp_clear_scheduled_hook('mailpn_bounce_process_cron');
wp_clear_scheduled_hook('mailpn_cron_daily');
wp_clear_scheduled_hook('mailpn_cron_ten_minutes');
wp_clear_scheduled_hook('mailpn_cron_weekly');
wp_clear_scheduled_hook('mailpn_ab_evaluate');
wp_clear_scheduled_hook('mailpn_notification_queue_process');

// Remove log files
$upload_dir = wp_upload_dir();
$log_dir = $upload_dir['basedir'] . '/mailpn-logs';
if (is_dir($log_dir)) {
	array_map('wp_delete_file', glob($log_dir . '/*'));
	global $wp_filesystem;
	if (empty($wp_filesystem)) {
		require_once ABSPATH . '/wp-admin/includes/file.php';
		WP_Filesystem();
	}
	$wp_filesystem->rmdir($log_dir);
}
$old_logs = array('mailpn-debug.log', 'mailpn-email-errors.log');
foreach ($old_logs as $log) {
	$path = $upload_dir['basedir'] . '/' . $log;
	if (file_exists($path)) {
		wp_delete_file($path);
	}
}

// Drop custom tables
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mailpn_click_tracking");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mailpn_suppression");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mailpn_notification_queue");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mailpn_bounce_log");

// Flush rewrite rules
flush_rewrite_rules();
