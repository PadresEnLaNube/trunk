<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin admin area. This file also includes all of the dependencies used by the plugin, registers the activation and deactivation functions, and defines a function that starts the plugin.
 *
 * @link              padresenlanube.com/
 * @since             1.0.0
 * @package           MAILPN
 *
 * @wordpress-plugin
 * Plugin Name:       MailPN – Newsletter & Email Marketing
 * Plugin URI:        https://padresenlanube.com/plugins/mailpn/
 * Description:       Newsletter and email marketing for WordPress: campaigns, automations, SMTP delivery and WooCommerce emails, all from your dashboard.
 * Version:           1.0.250
 * Requires at least: 5.3
 * Requires PHP:      7.2
 * Author:            Padres en la Nube
 * Author URI:        https://padresenlanube.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       mailpn
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define('MAILPN_VERSION', '1.0.250');
define('MAILPN_DIR', plugin_dir_path(__FILE__));
define('MAILPN_URL', plugin_dir_url(__FILE__));

define('MAILPN_CPTS', [
	'mailpn_mail' => 'Mail',
	'mailpn_rec' => 'Record',
]);

/**
 * Plugin role capabilities
 */
$mailpn_role_cpt_capabilities = [];

foreach (MAILPN_CPTS as $cpt_key => $cpt_value) {
	$mailpn_role_cpt_capabilities[$cpt_key] = [
		'edit_post' => 'edit_' . $cpt_key,
		'edit_posts' => 'edit_' . $cpt_key,
		'edit_private_posts' => 'edit_private_' . $cpt_key,
		'edit_published_posts' => 'edit_published_' . $cpt_key,
		'edit_others_posts' => 'edit_others_' . $cpt_key,
		'publish_posts' => 'publish_' . $cpt_key,

		// Post reading capabilities
		'read_post' => 'read_' . $cpt_key,
		'read_private_posts' => 'read_private_' . $cpt_key,

		// Post deletion capabilities
		'delete_post' => 'delete_' . $cpt_key,
		'delete_posts' => 'delete_' . $cpt_key,
		'delete_private_posts' => 'delete_private_' . $cpt_key,
		'delete_published_posts' => 'delete_published_' . $cpt_key,
		'delete_others_posts' => 'delete_others_' . $cpt_key,

		// Media capabilities
		'upload_files' => 'upload_files',

		// Taxonomy capabilities
		'manage_terms' => 'manage_' . $cpt_key . '_category',
		'edit_terms' => 'edit_' . $cpt_key . '_category',
		'delete_terms' => 'delete_' . $cpt_key . '_category',
		'assign_terms' => 'assign_' . $cpt_key . '_category',

		// Options capabilities
		'manage_options' => 'manage_' . $cpt_key . '_options'
	];

	define('MAILPN_ROLE_' . strtoupper($cpt_key) . '_CAPABILITIES', $mailpn_role_cpt_capabilities[$cpt_key]);
}

define('MAILPN_KSES', [
	'div' => [
		'id' => [],
		'class' => [],
		'data-mailpn-section-id' => [],
	],
	'span' => [
		'id' => [],
		'class' => [],
	],
	'p' => [
		'id' => [],
		'class' => [],
	],
	'ul' => [
		'id' => [],
		'class' => [],
	],
	'ol' => [
		'id' => [],
		'class' => [],
	],
	'li' => [
		'id' => [],
		'class' => [],
	],
	'small' => [
		'id' => [],
		'class' => [],
	],
	'a' => [
		'id' => [],
		'class' => [],
		'href' => [],
		'title' => [],
		'target' => [],
		'data-mailpn-post-id' => [],
		'data-mailpn-user-id' => [],
		'data-mailpn-copy-content' => [],
	],
	'form' => [
		'id' => [],
		'class' => [],
	],
	'input' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'checked' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-mailpn-parent' => [],
		'data-mailpn-parent-option' => [],
		'data-mailpn-type' => [],
		'data-mailpn-subtype' => [],
		'data-mailpn-user-id' => [],
		'data-mailpn-post-id' => [],
	],
	'select' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'checked' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-placeholder' => [],
		'data-mailpn-parent' => [],
		'data-mailpn-parent-option' => [],
	],
	'option' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'disabled' => [],
		'selected' => [],
		'value' => [],
		'placeholder' => [],
	],
	'textarea' => [
		'name' => [],
		'id' => [],
		'class' => [],
		'type' => [],
		'multiple' => [],
		'disabled' => [],
		'value' => [],
		'placeholder' => [],
		'data-mailpn-parent' => [],
		'data-mailpn-parent-option' => [],
	],
	'label' => [
		'id' => [],
		'class' => [],
		'for' => [],
	],
	'i' => [
		'id' => [],
		'class' => [],
		'title' => [],
	],
	'br' => [],
	'em' => [],
	'strong' => [],
	'h1' => [
		'id' => [],
		'class' => [],
	],
	'h2' => [
		'id' => [],
		'class' => [],
	],
	'h3' => [
		'id' => [],
		'class' => [],
	],
	'h4' => [
		'id' => [],
		'class' => [],
	],
	'h5' => [
		'id' => [],
		'class' => [],
	],
	'h6' => [
		'id' => [],
		'class' => [],
	],
	'img' => [
		'id' => [],
		'class' => [],
		'src' => [],
		'alt' => [],
		'title' => [],
	],
	'button' => [
		'id' => [],
		'class' => [],
		'type' => [],
		'disabled' => [],
		'data-mailpn-post-id' => [],
		'data-mailpn-user-id' => [],
	],
]);

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-mailpn-activator.php
 */
function mailpn_activate()
{
	require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-activator.php';
	MAILPN_Activator::mailpn_activate();
}
register_activation_hook(__FILE__, 'mailpn_activate');

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-mailpn-deactivator.php
 */
function mailpn_deactivate()
{
	require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-deactivator.php';
	MAILPN_Deactivator::mailpn_deactivate();
}
register_deactivation_hook(__FILE__, 'mailpn_deactivate');

/**
 * The core plugin class that is used to define internationalization, admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path(__FILE__) . 'includes/class-mailpn.php';
	require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-activity-history.php';
	MAILPN_Activity_History::boot();

/**
 * AI layer (abilities, REST discovery/OpenAPI, signed webhooks, llms.txt).
 * Additive: registers its own hooks, does not modify existing handlers.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-ai.php';
MAILPN_AI::register();

/**
 * Campaign features (automatic UTM, WooCommerce revenue attribution,
 * A/B subject testing). Additive: registers its own hooks.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-features.php';
MAILPN_Features::register();

/**
 * Phase 2 (dynamic segments, preference center, double opt-in,
 * automation triggers). Additive: registers its own hooks.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-phase2.php';
MAILPN_Phase2::register();

/**
 * Multichannel suite notifications (email, Telegram, WhatsApp, SMS):
 * listens to the shared pn_notification_event action, queues per channel
 * with WP-Cron retries and respects per-user preferences and consent.
 * Additive: registers its own hooks.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-multichannel.php';
MAILPN_Multichannel::register();

/**
 * Scheduled spam & deliverability scan (Settings → Email Security &
 * Deliverability): blocklists, SPF/DKIM/DMARC and bounce/complaint
 * rates on WP-Cron, weekly by default, with admin email alerts for
 * new or resolved problems. Additive: registers its own hooks.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-spam-scan.php';
MAILPN_Spam_Scan::register();

/**
 * Persistent review history (spam scans and email audits) and the
 * email audit itself (Settings → Email Security & Deliverability):
 * every review run is stored as a structured record in the plugin's
 * own table, the audit reviews the whole email setup on demand or
 * on a schedule, and each audit is compared with the previous one.
 * Additive: registers its own hooks.
 */
// Managed hub sending transport (1.0.244): optional PN Suite Hub service,
// OFF by default and never selected by default.
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-hub-transport.php';
MAILPN_Hub_Transport::register();

require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-review-history.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-mail-audit.php';
MAILPN_Mail_Audit::register();

/**
 * Automatic bounce processing (Settings → Email Security &
 * Deliverability): reads the mailbox that receives delivery status
 * notifications over IMAP on a schedule, classifies hard and soft
 * bounces, feeds the suppression list and logs every bounce for the
 * bounce rates shown in the campaign analytics and the email audit.
 * Inert until the mailbox is configured. Additive: registers its
 * own hooks.
 */
require_once plugin_dir_path(__FILE__) . 'includes/class-mailpn-bounce-processor.php';
MAILPN_Bounce_Processor::register();

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks, then kicking off the plugin from this point in the file does not affect the page life cycle.
 *
 * @since    1.0.0
 */
function mailpn_run()
{
	$plugin = new MAILPN();
	$plugin->mailpn_run();
}

// Initialize the plugin on init hook
add_action('init', 'mailpn_run', 0);