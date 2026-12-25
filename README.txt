=== MailPN – Newsletter & Email Marketing ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: newsletter, email marketing, smtp, woocommerce emails, abandoned cart
Requires at least: 5.3
Tested up to: 7.2
Stable tag: 1.0.198
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Newsletters and email marketing for WordPress with campaigns, automations, SMTP delivery, tracking and WooCommerce emails.

== Description ==

MailPN turns your WordPress site into a complete email marketing hub: newsletters, campaigns, automations and WooCommerce emails, sent through your own SMTP server or email service and managed from your dashboard. Schedule campaigns in advance, personalize content with dynamic fields, track opens, clicks, bounces and unsubscribes in real time, and design every email with a visual design system and live preview. It adds deliverability analysis (SPF, DKIM, DMARC and MX verification with a 0-100 score), a monitored sending queue with estimated completion times, branded wrapping for WooCommerce transactional emails, imports from ActiveCampaign, Mailchimp, MailPoet, Klaviyo and Brevo, and distribution lists with source tracking. Built for bloggers, small businesses and marketers who want the power of an email platform without sending their data to one.

= Core Features =

* **Email Template Management**: Create and manage unlimited email templates using WordPress's familiar post editor. Each template supports rich HTML content, custom styling, and dynamic shortcodes for personalized messaging.

* **SMTP Configuration**: Full SMTP support with authentication, allowing you to connect to any SMTP server (Gmail, Outlook, custom servers). Configure SMTP host, port, security (TLS/SSL), authentication credentials, and custom sender information. Includes Gmail-specific optimizations for better deliverability.

* **Email Queue System**: Intelligent email queue management that processes emails in controlled batches. Configure sending rates (emails per 10 minutes and daily limits) to prevent server overload and ensure optimal deliverability. Automatic queue pausing when daily limits are reached, with automatic reset after 24 hours.

* **Scheduled Email Delivery**: Schedule emails to be sent at specific times in the future. Perfect for welcome emails, follow-ups, and time-sensitive campaigns. Includes delayed welcome email functionality with configurable delays. Time window enforcement prevents emails from being sent outside their configured date range, with automatic queue expiration.

* **Email Tracking & Analytics**: Comprehensive tracking system including:
  - **Open Tracking**: Optional tracking of email opens using invisible tracking pixels. Monitor when recipients open your emails with timestamps. Can be disabled to prioritize deliverability over tracking.
  - **Click Tracking**: Track all link clicks in emails. See which links are clicked most, track unique clicks per user, and analyze click patterns.
  - **Detailed Statistics**: View click statistics by URL, total clicks, unique users who clicked, and detailed click history with timestamps and IP addresses.

* **Campaign Features** (MailPN > Campaign features):
  - **Automatic UTM Parameters**: utm_source, utm_medium and utm_campaign are added to campaign links when sending (to your own site or to all links, as configured). Existing utm_* values are kept, and unsubscribe and view-in-browser links are never decorated.
  - **WooCommerce Revenue Attribution**: a campaign click stores a signed first-party cookie (campaign id only, no personal data, last click wins, 30 days by default) and checkout copies the campaign to the order, with a Revenue by campaign report. If PN Cookies Manager is active, the cookie is only set after the visitor grants analytics or advertising consent.
  - **A/B Subject Testing**: per one-time campaign, set subject B, test sample percentage, winning metric (open or click rate) and wait window. The sample is sent first through the normal queue and the rest automatically receives the winning subject; a winner can also be decided manually from the campaign editor.

* **Segments, Preferences & Double Opt-in** (MailPN > Segments & preferences):
  - **Dynamic Segments**: multi-condition segments (distribution list, tag, role, opened/clicked within X days, WooCommerce purchases, MailPN or PN Cookies Manager consent) combined with AND/OR. Membership is recalculated at send time, with a live subscriber count in the editor, and a segment can be the campaign destination; suppressed, unsubscribed and pending addresses are always excluded.
  - **Preference Center**: every email footer carries a signed Manage email preferences link. Subscribers choose lists/topics and frequency (every campaign, at most weekly or monthly) without logging in; changes are audited on the user record and shown under Segments & preferences.
  - **Double Opt-in**: optional (off by default) for the [mailpn-subscribe] form, with configurable confirmation-link expiry. Pending subscribers receive no campaigns or welcome emails until they confirm; confirmation links are signed and scanner-safe.
  - **Automation Hooks**: pn_automation_trigger fires for mailpn.campaign_opened, mailpn.campaign_clicked and mailpn.subscriber_confirmed with IDs and timestamps only (no personal data), for the PN suite automation engine.

* **Multichannel Suite Notifications** (MailPN > Notification channels):
  - **One event, every channel**: PN suite plugins fire `pn_notification_event` and MailPN delivers by email (existing sender/template/SMTP flow), Telegram, WhatsApp or SMS according to each user's per-channel, per-event preferences as managed centrally in UsersPN (popup/settings in sync), with consent and unsubscribe checks before sending.
  - **Providers**: Telegram Bot API, WhatsApp Cloud API (approved template) and Twilio-compatible SMS. Credentials come from the UsersPN suite integrations and are encrypted at rest, masked in the admin and never exported.
  - **Queue, retries and test mode**: WP-Cron delivery queue with backoff, a privacy-light send log (hashed destinations, error codes only) and a test mode that records would-be sends without contacting any provider.

* **Email Deliverability Enhancements**: Built to reach the inbox - RFC 2369/8058 List-Unsubscribe headers with one-click unsubscribe (Gmail/Yahoo compliant), an optional tracking mode that disables JavaScript-based open tracking for better spam scores, and a 9-point deliverability checker (SPF, DKIM, DMARC and MX records, JavaScript detection, List-Unsubscribe validation, text/plain version, SMTP configuration and FROM address). Built to achieve 10/10 Mail-Tester scores when properly configured.

* **Email Types & Automation**: Welcome emails with configurable delays, one-time emails (sent only once per recipient), automatic emails when new content is published, coded emails (for example verification codes), customizable password reset emails and new-user notifications.

* **WooCommerce Integration**: Purchase emails with configurable delays, abandoned cart detection and recovery emails with cart tracking, and optional wrapping of WooCommerce transactional emails with the MailPN template (header, footer, design settings, legal info).

* **Email Distribution Options**: Send to all users, to specific roles, to individual selected users, or to a custom user query.

* **Exception Management**: Exclude specific email domains or individual addresses from receiving emails - perfect for testing environments or excluding internal accounts.

* **Email Records & History**: Complete audit trail of every sent email - recipient, subject, content (HTML and plain text), attachments, timestamps, status (sent, queued, failed), error logging and server/IP data - with optional automatic deletion of records older than a configurable number of days.

* **Dashboard & Statistics**: Sent emails in the last 7 days, pending scheduled emails, queue status monitoring, and a detailed, filterable email history with visual statistics.

* **Email Templates & Branding**: Customizable header and footer images, configurable maximum email width, legal information footer (company name, address), custom footer messages, social media links and responsive design for mobile devices.

* **Email Design System**: Full design customization with live preview - typography (font family, desktop/mobile and heading sizes, line height), colors (background, text, buttons, header and footer), button styling and border radius. A real-time preview with desktop/mobile toggle shows sample content while you adjust, and the saved design is applied automatically to every email type, including native WordPress and WooCommerce emails and test sends.

* **Dynamic Content & Shortcodes**: Personalize emails with shortcodes such as `[user-name]`, `[post-name]` and `[new-contents]`, plus user data (first name, last name, email, nickname, ID), post-specific shortcodes and custom content filters.

* **Test Email Functionality**: Send test emails to verify templates before sending to all recipients. Test emails bypass queue system and restrictions for immediate delivery.

* **Error Handling & Logging**: Detailed error messages and SMTP reporting for failed sends, with per-email retry and bulk resend. Administrators can be emailed on failures with full diagnostics, and a global error log viewer (the log is also saved to `wp-content/mailpn-email-errors.log`) provides access, statistics and clearing. Each record shows its error detail, and validation skips are counted separately from real send failures.

* **Role-Based Permissions**: Fine-grained access control:
  - Custom capabilities for email management
  - Role-specific permissions for creating, editing, and sending emails
  - Taxonomy capabilities for email categories
  - Secure permission system following WordPress standards

* **Email Queue Management**: View and manage pending emails with pause/resume, progress tracking for bulk sends and automatic cleanup. A floating status button and a global queue popup show the pending count, per-template breakdown, next batch, estimated send times and daily-limit progress, and the queue auto-pauses after a configurable number of consecutive errors and notifies the admin.

* **Welcome Email Management**: Dedicated interface to view pending welcome email registrations, manage scheduled welcome emails and clean up old or stuck registrations.

* **Notifications System**: User notification preferences, subscription management and unsubscribe links in emails, integrated with UsersPN.

* **Multilingual Support**: Fully translation-ready:
  - Translation files included for Spanish (ES), Catalan (CA), Basque (EU), Galician (GL), Italian (IT), and Portuguese (PT)
  - Uses WordPress i18n standards
  - Easy to translate with Loco Translate or similar tools

* **Security Features**:
  - Nonce verification for all AJAX requests
  - Input sanitization and validation
  - KSES filtering for HTML content
  - Secure SMTP password storage
  - Permission checks throughout

* **Cron Job Management**: Email queue processing every 10 minutes, scheduled email and WooCommerce automation processing, daily cleanup of removed users and old logs, weekly maintenance, and optional auto-deletion of old mail records.

* **Onboarding Tutorial**: Interactive 5-step tutorial overlay for first-time users covering Email Contents, Email Design, SMTP Configuration, and key features. Includes progress bar, skip/back/next navigation, and section highlighting.

* **Deliverability Analysis Tools**: SPF, DKIM (5 common selectors), DMARC and MX record verification with a 0-100 score, an analyzer for pasted email headers (authentication results and spam flags), and a test sender for external services such as mail-tester.com.

* **Form Builder Integration**: Shared PN form builder with multiple input types (text, email, select, textarea, file uploads, images, video, audio), conditional fields, multi-field groups, password strength checker, range and star-rating inputs, and section labels with collapsible colored sections.

* **Public-Facing Features**: Email subscription management popups, unsubscribe functionality, click tracking redirects, open tracking endpoints and public shortcodes for notifications.

* **Plugin Email Scanner**: Scan all active plugins to discover every email sent through the MailPN system ([mailpn-sender] shortcodes and mailpn_queue_add() calls), with plugin, subject, source file and send method for each, plus a Send Test button per send point.

* **View in Browser**: Every sent email includes a "View in browser" link backed by a unique token; the link opens a public REST endpoint (/mailpn/v1/view/{token}) that serves the stored HTML and marks the email as opened.

* **Admin UI Design Customization**: Customize the plugin's admin interface colors (main, background, border, alternative, blue, green variants) via color pickers in the System > Design section. Colors are injected as CSS custom properties into :root. Add custom CSS rules for front-end plugin elements via a dedicated textarea.

* **Import from External Platforms**: Migrate contacts, campaigns, distribution lists and tags from ActiveCampaign, Mailchimp, MailPoet, Klaviyo and Brevo through a guided 4-step wizard, with connection testing, masked credentials, batch importing with progress, list-to-role mapping and import history.

* **Distribution Lists**: Organize subscribers into named lists tracked by source platform (Manual, ActiveCampaign, Mailchimp, MailPoet, Klaviyo or Brevo), managed from a dedicated admin page.

* **Bounce & Unsubscribe Tracking**: Dashboard widgets showing bounce rate and unsubscribe rate with time-series charts. Bounced emails are detected from error records; unsubscribes are tracked automatically when users opt out. Detail popup tables show individual bounced and unsubscribed records.

* **Settings Configuration Summary**: Collapsible summary blocks above the settings form showing current SMTP, Email Mechanics, and Email Contents configuration at a glance with active/inactive status indicators.

* **Developer-Friendly**:
  - Well-structured codebase following WordPress coding standards
  - Extensible with filters and hooks
  - Custom post types for emails and records
  - Custom taxonomies for organization
  - REST API endpoints for tracking

Perfect for bloggers, small businesses, e-commerce stores and marketers who need a complete email management solution without external services.


= AI & automation =

MailPN is part of the PN Suite AI layer, so AI search engines and user agents can discover, understand and safely operate it inside automated workflows. Everything is controlled from MailPN > AI integrations, and agents authenticate with WordPress Application Passwords (Users > Profile > Application Passwords) sent as HTTP Basic auth. No personal data is exposed to anonymous callers: the only public surfaces are the discovery index and OpenAPI document (schemas only) and /llms.txt.

* **WordPress Abilities** (WordPress 6.9+, category `pn-suite`): `pn/campaign-stats` (aggregate sending statistics, optionally for one campaign), `pn/subscriber-add` (administrator only; explicit consent is mandatory and suppressed addresses are refused, never reactivated) and `pn/suppression-check` (administrator only; whether an address is on the suppression list, and why).
* **REST + OpenAPI**: the same operations under the shared `pn/v1` namespace - `GET /wp-json/pn/v1/campaign-stats`, `POST /wp-json/pn/v1/subscriber-add`, `POST /wp-json/pn/v1/suppression-check` - plus a suite-wide discovery index at `GET /wp-json/pn/v1/abilities` and an OpenAPI 3.0 document at `GET /wp-json/pn/v1/openapi.json`.
* **Signed outgoing webhooks**: `subscriber.unsubscribed` and `email.bounced` events are POSTed as versioned JSON to the URL configured in MailPN > AI integrations, signed with HMAC SHA-256 in the `X-PN-Signature` header. The secret is stored encrypted and masked in the admin; unsigned deliveries are never sent.
* **AI search / GEO**: a virtual `/llms.txt` summarizes the site, key links and PN Suite capabilities for AI search engines; it can be disabled in MailPN > AI integrations, and AI crawlers are not blocked by default.
* **Master switch**: the "AI integrations" setting turns the whole layer on or off per plugin. Public read (discovery, OpenAPI, llms.txt) is on by default; write abilities always require an authenticated user with the right capability.

= PN Suite Pro (optional add-on) =

PN Suite Pro is a separate, optional add-on for the PN suite, available from https://padresenlanube.com/ (pricing placeholder). Across the suite it adds conditional CRM automations (conditions and trigger-wide gates), branded agency reports (printable HTML, Print to PDF), white-label branding, generic OIDC single sign-on and priority support. There is no MailPN-specific module in 1.0.1; MailPN keeps sending through your own provider. This free plugin is complete on its own: no feature is locked, time-limited or quota-limited, and Pro is installed by you, never by this plugin.

== Installation ==

1. Upload `mailpn.php` to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress

= Credits =
This plugin stands on the shoulders of giants

Owl Carousel v2.3.4
Licensed under: SEE LICENSE IN https://github.com/OwlCarousel2/OwlCarousel2/blob/master/LICENSE
Copyright 2013-2018 David Deutsch
https://owlcarousel2.github.io/OwlCarousel2/
https://github.com/OwlCarousel2/OwlCarousel2/blob/develop/dist/owl.carousel.js

Trumbowyg v2.27.3 - A lightweight WYSIWYG editor
alex-d.github.io/Trumbowyg/
License MIT - Author : Alexandre Demode (Alex-D)
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/ui/sass/trumbowyg.scss
https://github.com/Alex-D/Trumbowyg/blob/develop/src/trumbowyg.js

== Frequently Asked Questions ==

= How do I send my first newsletter with MailPN? =

Go to MailPN > Campaigns > Add new, design your campaign with the live preview, choose the recipients (all users, specific roles or a distribution list) and schedule or send it. Opens, clicks, bounces and unsubscribes are tracked under MailPN > Statistics and MailPN > Sendings.

= Does MailPN include SMTP delivery? =

Yes. Configure any SMTP server (Gmail, Outlook or your own) under MailPN > Settings, set sending rates and daily limits, and verify the setup with the built-in test email and deliverability checker (SPF, DKIM, DMARC and MX records with a 0-100 score).

= Can I import subscribers from Mailchimp or another platform? =

Yes. MailPN > Imports migrates contacts, campaigns, lists and tags from ActiveCampaign, Mailchimp, MailPoet, Klaviyo and Brevo with a guided wizard, and organizes subscribers into distribution lists.

= Does MailPN work with WooCommerce? =

Yes. It sends purchase and abandoned-cart recovery emails and can wrap all WooCommerce transactional emails in your branded MailPN template.

= How do unsubscribes work? =

Every campaign includes RFC 8058 one-click unsubscribe headers and a signed unsubscribe link. Unsubscribed, bounced and complaining addresses go to a suppression list that is checked before every send and is never reactivated by imports.

= Is MailPN translation-ready? =

Yes. MailPN ships with translations and a .pot file, so you can adapt every string with a translation plugin such as Loco Translate.

= How do I get support for MailPN? =

Use the support forum on WordPress.org or contact us at info@padresenlanube.com. Documentation is available at https://padresenlanube.com/plugins/mailpn/

= Developers =

This section provides comprehensive documentation for developers who want to integrate or extend the MAILPN plugin functionality.

=== Plugin Structure ===

* **Main File**: `mailpn.php`
* **Version**: 1.0.111
* **Constants**: `MAILPN_VERSION`, `MAILPN_DIR`, `MAILPN_URL`, `MAILPN_CPTS`
* **Custom Post Types**: `mailpn_mail` (emails), `mailpn_rec` (records)

=== Sending Emails Programmatically ===

==== Using Shortcode (Recommended) ====

The primary method to send emails is through the `[mailpn-sender]` shortcode:

```
do_shortcode('[mailpn-sender 
    mailpn_type="email_welcome" 
    mailpn_user_to="1" 
    mailpn_subject="Email Subject"
    mailpn_id="123"
    mailpn_once="1"
]Email content here[/mailpn-sender]');
```

**Parameters:**
* `mailpn_user_to` (required): User ID or email address
* `mailpn_id` (optional): Post ID of type `mailpn_mail`
* `mailpn_type` (optional): Email type (`email_welcome`, `email_published_content`, `email_coded`, etc.)
* `mailpn_subject` (optional): Email subject line
* `mailpn_once` (optional): Set to `1` to send only once per user
* `post_id` (optional): Related post ID
* `post_parent_id` (optional): Parent post ID
* `mailpn_attachments_paths` (optional): File paths to attach. Accepts array, serialized string, or comma-separated paths. Each path is validated with `file_exists()` before attaching.

==== Using PHP Class Directly ====

```
$mailing = new MAILPN_Mailing();
$result = $mailing->mailpn_sender([
    'mailpn_user_to' => 1,
    'mailpn_id' => 123,
    'mailpn_type' => 'email_welcome',
    'mailpn_subject' => 'Welcome',
    'mailpn_once' => 1
], 'Email content');
```

=== Available Shortcodes ===

==== Content Shortcodes ====
* `[mailpn-text query="addressee_name" user_id="1"]` - Display user data (name, email, ID, nickname)
* `[user-name]` - Display recipient's name
* `[post-name]` - Display post title with link
* `[new-contents]` - Display recently published content
* `[mailpn-contents post_id="123"]` - Display content based on email type

==== Utility Shortcodes ====
* `[mailpn-mail]` - Render complete email
* `[mailpn-call-to-action]` - Call-to-action button
* `[mailpn-notifications]` - Notification system
* `[mailpn-notifications-counter]` - Notification counter

=== Configuration Options ===

Access plugin settings using WordPress `get_option()`:

==== SMTP Configuration ====
* `mailpn_smtp_enabled` - Enable/disable SMTP ('on'/'off')
* `mailpn_smtp_wp_native_emails` - Use SMTP for native WordPress emails ('on'/'off'). When on, password recovery, new user notification, comment notifications, admin notifications and any other wp_mail() call use SMTP.
* `mailpn_smtp_host` - SMTP host address
* `mailpn_smtp_port` - SMTP port number
* `mailpn_smtp_secure` - Security type ('tls', 'ssl', or 'none')
* `mailpn_smtp_username` - SMTP username
* `mailpn_smtp_password` - SMTP password

==== Sending Limits ====
* `mailpn_sent_every_ten_minutes` - Emails per 10 minutes (default: 5)
* `mailpn_sent_every_day` - Daily email limit (default: 500)

==== Sender Information ====
* `mailpn_from_name` - Sender name
* `mailpn_from_email` - Sender email address

==== Email Exceptions ====
* `mailpn_exception_emails` - Enable exception system ('on'/'off')
* `mailpn_exception_emails_domains` - Exclude email domains
* `mailpn_exception_emails_addresses` - Exclude specific email addresses

==== Tracking & Deliverability ====
* `mailpn_click_tracking` - Enable click tracking ('on'/'off')
* `mailpn_open_tracking` - Enable open tracking ('on'/'off'). Warning: May affect spam score. Disable for better deliverability.

==== Error Handling ====
* `mailpn_errors_to_admin` - Send error notifications to admin ('on'/'off')
* `mailpn_consecutive_errors_limit` - Max consecutive send failures before auto-pausing the queue (default: 10)

==== Email Design ====
* `mailpn_font_family` - Email font family
* `mailpn_font_size_desktop` - Desktop font size (px)
* `mailpn_font_size_mobile` - Mobile font size (px)
* `mailpn_heading_size_h1` / `h2` / `h3` - Heading sizes (px)
* `mailpn_line_height` - Line height
* `mailpn_background_color` - Email background color
* `mailpn_text_color` - Email text color
* `mailpn_links_color` - Link color in emails (default: #2271b1)
* `mailpn_button_bg_color` - Button background color (falls back to links color when empty or white)
* `mailpn_button_text_color` - Button text color
* `mailpn_button_border_radius` - Button border radius (px)
* `mailpn_header_bg_color` - Header background color
* `mailpn_footer_bg_color` - Footer background color
* `mailpn_footer_text_color` - Footer text color

==== Record Management ====
* `mailpn_auto_delete_records` - Enable auto-deletion of old mail records ('on'/'off')
* `mailpn_auto_delete_records_days` - Days to keep mail records before auto-deletion (default: 365, minimum: 30)

==== WooCommerce ====
* `mailpn_wc_emails_wrapper` - Wrap WooCommerce emails with MailPN template ('on'/'off')

=== Email Queue Management ===

==== Queue System ====
```
// Get current queue
$queue = get_option('mailpn_queue'); // Array: [mail_id => [user_ids]]

// Process queue manually
$mailing = new MAILPN_Mailing();
$mailing->mailpn_queue_process();

// Check queue status
$paused = get_option('mailpn_queue_paused'); // 'on' if paused
```

==== Adding Emails to Queue ====
```
$mail_id = 123;
$users = get_users(['fields' => 'ids']);
$queue = get_option('mailpn_queue', []);

foreach ($users as $user_id) {
    $queue[$mail_id][] = $user_id;
}

update_option('mailpn_queue', $queue);
// Queue is processed automatically via cron every 10 minutes
```

=== Tracking and Analytics ===

==== Click Tracking ====
```
// Automatically replace links with tracking (built-in)
// Or manually:
$content = MAILPN_Click_Tracking::replace_links($content, $mail_id, $user_id);

// Track click manually
MAILPN_Click_Tracking::track_click($mail_id, $user_id, $url);
```

==== Open Tracking ====
Open tracking is automatic via tracking pixel. Data is stored in `mailpn_rec` custom post type.

==== Statistics ====
Access statistics via AJAX action: `wp_ajax_mailpn_get_statistics` (requires proper permissions)

=== Hooks and Filters ===

==== Actions ====
* `mailpn_form_save` - Fired when forms are saved (params: $entity_id, $form_data, $form_type, $form_subtype, $post_type)
* `mailpn_cron_daily` - Daily cron task
* `mailpn_cron_ten_minutes` - Every 10 minutes cron task
* `mailpn_cron_weekly` - Weekly cron task

==== Filters ====
* `wp_mail_from` - Customize sender email
* `wp_mail_from_name` - Customize sender name
* `retrieve_password_message` - Customize password reset email
* `wp_new_user_notification_email` - Customize new user email
* `mailpn_content_filters` - Modify placeholder replacements before email processing (params: $filters_array, $post_id, $post_parent_id, $mail_id)
* `mailpn_mail_types` - Register custom email types beyond built-in ones

=== Public Helper Methods ===

Methods available for external plugin integration:

```
// Check if an email address is in the exception list
MAILPN_Mailing::mailpn_is_email_address_excepted('user@example.com'); // returns bool

// Get list of user IDs eligible to receive an email template
MAILPN_Mailing::mailpn_get_users_to($mail_id); // returns array of user IDs

// Check if a specific user matches the distribution rules for an email
MAILPN_Mailing::mailpn_user_matches_distribution($mail_id, $user_id); // returns bool

// Log a send attempt for debugging
MAILPN_Mailing::mailpn_log_send_attempt($mail_id, $user_id, 'custom_source');

// Get email error statistics
MAILPN_Debug::get_email_error_stats(); // returns array: exists, total_errors, file_size, last_error

// Get email error log contents
MAILPN_Debug::get_email_error_log($lines); // returns last N lines from error log

// Check/reset tutorial status
MAILPN_Tutorial::should_display(); // returns bool
MAILPN_Tutorial::mark_completed($completed); // stores 'completed' or 'skipped'
MAILPN_Tutorial::reset(); // re-enables the tutorial

// Import from external platforms (ActiveCampaign example; same pattern for Mailchimp, MailPoet, Klaviyo, Brevo)
MAILPN_Import_ActiveCampaign::test_connection($api_url, $api_key); // returns true|WP_Error
MAILPN_Import_ActiveCampaign::fetch_contacts($api_url, $api_key, $offset, $limit); // returns array|WP_Error
MAILPN_Import_ActiveCampaign::fetch_campaigns($api_url, $api_key, $offset, $limit); // returns array|WP_Error
MAILPN_Import_ActiveCampaign::fetch_lists($api_url, $api_key); // returns array|WP_Error
MAILPN_Import_ActiveCampaign::fetch_tags($api_url, $api_key); // returns array|WP_Error
MAILPN_Import_ActiveCampaign::import_contact($contact, $list_mapping, $tag_mapping, $enable_notifications, $ac_lists, $ac_tags); // returns array with user_id and status
MAILPN_Import_ActiveCampaign::import_campaign_as_template($campaign, $html); // returns post_id

// Dashboard statistics
MAILPN_Dashboard::get_charts_data_for_enqueue($period); // returns array with sent, opened, clicked, bounced time-series data

// Ensure protected log directory exists
MAILPN_Debug::ensure_log_directory(); // creates /mailpn-logs/ with .htaccess protection
```

=== WooCommerce Integration ===

The plugin automatically integrates with WooCommerce if active:
* Purchase completion emails
* Abandoned cart emails
* Cart activity tracking
* WooCommerce email wrapping with MailPN template (optional, via `mailpn_wc_emails_wrapper` setting)

=== Example Usage ===

==== Send Welcome Email ====
```
$user_id = 1;
$subject = 'Welcome to our site';
$content = '<h1>Welcome!</h1><p>Thanks for registering.</p>';

do_shortcode('[mailpn-sender 
    mailpn_type="email_welcome" 
    mailpn_user_to="' . $user_id . '" 
    mailpn_subject="' . esc_attr($subject) . '"
    mailpn_once="1"
]' . $content . '[/mailpn-sender]');
```

==== Send Personalized Email ====
```
$user_id = 1;
$mail_id = 123;

do_shortcode('[mailpn-sender 
    mailpn_user_to="' . $user_id . '" 
    mailpn_id="' . $mail_id . '"
    mailpn_subject="Important Notification"
]Hello [user-name], this is a personalized email.[/mailpn-sender]');
```

=== Security Considerations ===

* All AJAX requests require nonce verification
* Input sanitization via `MAILPN_Forms::mailpn_sanitizer()`
* KSES filtering for HTML content
* User permission checks throughout
* Secure SMTP password storage

=== Key Developer Files ===

* `includes/class-mailpn.php` - Main plugin class
* `includes/class-mailpn-mailing.php` - Email sending functionality
* `includes/class-mailpn-settings.php` - Settings management
* `includes/class-mailpn-ajax.php` - AJAX handlers
* `includes/class-mailpn-cron.php` - Scheduled tasks
* `includes/class-mailpn-click-tracking.php` - Click tracking
* `includes/class-mailpn-tutorial.php` - Onboarding tutorial system
* `includes/class-mailpn-debug.php` - Error logging and debugging utilities
* `includes/class-mailpn-dashboard.php` - Dashboard statistics and charts
* `includes/class-mailpn-import-activecampaign.php` - ActiveCampaign import
* `includes/class-mailpn-import-mailchimp.php` - Mailchimp import
* `includes/class-mailpn-import-mailpoet.php` - MailPoet import
* `includes/class-mailpn-import-klaviyo.php` - Klaviyo import
* `includes/class-mailpn-import-brevo.php` - Brevo import

=== Requirements ===

* WordPress 3.0 or higher
* PHP 7.2 or higher
* WordPress cron must be functional for queue processing

=== Support ===

For developer support, visit the plugin's support forum or contact: info@padresenlanube.com


== Screenshots ==

1. Design and send newsletters without leaving WordPress.
2. Track opens, clicks, bounces and unsubscribes for every campaign.
3. Organize subscribers into distribution lists with source tracking.
4. Recover abandoned WooCommerce carts with automated emails.
5. Configure SMTP delivery and verify it with a test email.

== Changelog ==

= 1.0.198 =
* Seasonal decorations: the Santa stocking on the Christmas popups is now half the size and hangs fully visible inside the top-left corner of the popup, and the stocking artwork has been cleaned so its red body is smooth and even.

= 1.0.197 =
* Seasonal decorations: at Christmas the plugin's popups now hang a Santa stocking on their left edge, half outside the frame so it never covers content, and smaller on small screens; the Halloween ornament is unchanged.

= 1.0.196 =
* Seasonal decorations: the top edge of the plugin's popups now wears the same thin, irregular strip of snow as the buttons and section headers (one of six silhouettes of plain white snow, dealt at random by the shared script, the bare third included) instead of the old scalloped band, and buttons hosted inside popups are dealt their snow like any other button.

= 1.0.195 =
* Plugin Check fixes: added the missing translators comment for the file field remove label and justified phpcs:ignore annotations for the upload item markup echoed by the Forms class and for the Data class loader markup echoed in file fields (both built internally from escaped values).


= 1.0.194 =
* Accessibility fix: the uploaded-file icon in Forms file fields now renders in a darkened variant of the main colour (55% main colour mixed with black), so it meets the WCAG 1.4.11 non-text contrast minimum of 3:1 against its light chip background in every colour scheme (the default cyan of PN Learning Manager goes from 1.27:1 to 4.02:1, and site-customised main colours are darkened the same way).


= 1.0.193 =
* Minimalist close buttons: the close control in popups and side panels is now just the close icon on a transparent background (no coloured disc behind it), with a subtle neutral hover/focus shade, hardened so theme and page-builder button styles cannot paint it.
* Seasonal decorations: the Christmas snow on buttons, floating tabs and section headers is now a thin strip of snow running the whole width of the top edge - six different irregular silhouettes of plain white snow with only a whisper of neutral grey shading at the bottom and a soft neutral shadow underneath, the blue tint gone - dealt at random by the seasonal script with a random mirror, while about a third of the elements stay bare, so neighbouring buttons no longer wear the same snow.

= 1.0.192 =
* Seasonal decorations: the Christmas snow piles on buttons, floating tabs and section headers are now natural drifts of accumulated snow - an irregular, stroke-free silhouette, white with a very soft cool shading at the base and a soft shadow underneath - resting on the top edge from behind, with the bulk above the edge and only a thin tongue over the face. Each pile also lands at a random spot now: the seasonal script gives every decorated element its own side, mirror and offset along the edge, so no two buttons wear their snow in the same place.

= 1.0.191 =
* Seasonal decorations: the snow piles on buttons, floating tabs and section headers are now bigger comic-style mounds with a darker outline and a soft shadow, clearly visible on light backgrounds too, and the Christmas gifts picture now has a transparent background instead of the white box.


= 1.0.190 =
* Forms: the file, image, video and audio upload fields now use an intuitive drop zone (click to choose or drag and drop) with a per-file row showing a type icon, name and size, and minimalist Material icon actions to replace or remove each file. Dropped files upload right away with the shared Data loader while they are sent. Field names, stored values and field configuration are unchanged.
* Rename plugin from "Mailing Manager - PN" to "MailPN - Newsletter & Email Marketing" and update short description
* Rename admin labels: "Mail templates" to "Campaigns" and "Mail records" to "Sendings" throughout the UI
* Add explicit "Email subject" meta field (mailpn_subject) to campaigns, falling back to campaign title when empty
* Add Subject column to Campaigns and Sendings list tables
* Add AI layer (class-mailpn-ai.php): WordPress Abilities pn/campaign-stats, pn/subscriber-add and pn/suppression-check, REST endpoints under pn/v1 namespace, suite-wide discovery at /wp-json/pn/v1/abilities, OpenAPI 3.0 document at /wp-json/pn/v1/openapi.json, signed outgoing webhooks (subscriber.unsubscribed, email.bounced) with HMAC SHA-256, virtual /llms.txt for AI search engines, and master on/off switch
* Add campaign features (class-mailpn-features.php): automatic UTM parameters on campaign links, WooCommerce revenue attribution with signed first-party cookie and Revenue by campaign report, and A/B subject testing with sample split, winning metric selection and cron-based evaluation
* Move Campaign features from standalone submenu page into a section inside the MailPN settings page, with redirect shim for the retired page URL
* Add dynamic segments, preference center, double opt-in and automation triggers (class-mailpn-phase2.php): multi-condition segments (list/tag/role/engagement/WooCommerce/consent) recalculated at send time, signed Manage email preferences link with [mailpn-preferences] shortcode, optional double opt-in for [mailpn-subscribe] form with configurable link expiry, and pn_automation_trigger action for campaign events
* Add inline segment builder inside the campaign editor: create a new segment without leaving the campaign screen, with live subscriber count and automatic selection in the distribution dropdown
* Add multichannel suite notifications (class-mailpn-multichannel.php): deliver via email, Telegram Bot API, WhatsApp Cloud API and Twilio-compatible SMS from the shared pn_notification_event action, with per-user per-channel preferences, WP-Cron queue with backoff retries, privacy-light send log and test mode
* Move Notification channels settings from standalone page into a section inside the MailPN settings page
* Add decode_entities() to multichannel providers: HTML entities are decoded before Telegram, WhatsApp and SMS send
* Add suppression list (class-mailpn-suppression.php): database table for hard bounces, complaints, unsubscribes and manual entries checked at queue time and send time, soft bounces suppressed after 3 occurrences
* Add encrypted at-rest storage for API keys and SMTP password (class-mailpn-secrets.php) using sodium_crypto_secretbox with safe plaintext fallback
* Add BasePN tables fallback (class-mailpn-tables-fallback.php) loaded lazily when BasePN is not installed
* Add pre-send review popup in campaign editor: summary of recipients, subject, from address, distribution, type and schedule before confirming the send
* Add "Simulate send" button in campaign editor: displays the same review summary in read-only mode without actually sending
* Rename the classic editor publish button to "Send the email" for campaigns
* Add "Content shortcodes" meta box in campaign editor with copy buttons
* Add WooCommerce product buyers and product category buyers as campaign distribution options
* Add lazy-loading settings sections: collapsible sections render headers with loaders on initial page load; fields are fetched via AJAX on first open
* Add import system with 4-step wizard (select data, configure list-to-role mapping, batch progress with real-time counters, summary) for ActiveCampaign, Mailchimp, MailPoet, Klaviyo, and Brevo
* Add Imports settings section with enable checkbox, API credentials, and import page link per platform
* Add MAILPN_Import_ActiveCampaign class with API request, test connection, fetch contacts/campaigns/lists/tags, import contact, import campaign as draft template, assign lists and tags
* Add MAILPN_Import_Mailchimp class with datacenter extraction, Basic Auth, deduplicated members across audiences, campaign HTML content, contact-specific tags
* Add MAILPN_Import_MailPoet class using local PHP API for subscribers and direct wpdb query for newsletters with recursive JSON body parsing
* Add MAILPN_Import_Klaviyo class with cursor-based pagination, campaign HTML via campaign-messages-to-template chain, profile list membership lookup
* Add MAILPN_Import_Brevo class with offset-based pagination, contacts with listIds, campaigns with htmlContent, contact attributes fetch
* Add 25 AJAX handlers for import operations (5 per platform) all enforcing manage_options capability
* Register mailpn_list custom post type for distribution lists
* Add distribution lists management UI with create, view members, delete, and remove member functionality
* Add source badge CSS classes per import platform (manual, ActiveCampaign, Mailchimp, MailPoet, Klaviyo, Brevo)
* Add bounce rate and unsubscribe rate dashboard widgets with time-series charts, popup detail tables, and percentage calculations
* Track unsubscribes in the subscription handler with _mailpn_unsubscribed and _mailpn_unsubscribed_at post meta
* Add bounced bar chart canvas and bounced dataset to the combined dashboard line chart
* Add config summary blocks (SMTP, Email Mechanics, Email Contents) above the settings form with collapsible toggle and active/inactive indicators
* Add mailpn_show_tutorial checkbox setting under System to control tutorial display
* Add "Replay tutorial" button in settings footer
* Pre-fill From name and From email from site name and admin email when left empty
* Add empty states with call to action for Distribution Lists and campaign dashboard
* Add recommended plugins modal listing the full PN suite with install/activate/active state
* Add dashboard quick navigation links with draft count highlight
* Add time window date display (Scheduled/Expires) in the mail list status column
* Rebrand tutorial title to "Welcome to MailPN" with updated feature list
* Fix open redirect vulnerability in click tracking: add HMAC token verification via wp_hash() and validate redirect URL scheme
* Fix IP spoofing in click tracking: only use REMOTE_ADDR, remove spoofable headers, validate with filter_var
* Add signed open-tracking pixel with HMAC tokens and 30-day compatibility window for pre-update emails
* Add 90-day expiration and constant-time token validation for view-in-browser links
* Split single nonce into three context-specific nonces (public, user, admin) with legacy nonce accepted during transition
* Add capability checks to four previously unprotected admin AJAX handlers
* Add capability gate on the private AJAX dispatcher with manage_options default
* Add user meta allowlist in AJAX nopriv handler restricting update_user_meta() to six permitted keys
* Add path traversal prevention in scanner file reader validating resolved path stays within WP_PLUGIN_DIR
* Add nonce verification to update_cart_timestamp() and ajax_dashboard_stats_period()
* Exclude API keys and SMTP password from settings export and ignore them on import
* Validate ActiveCampaign API URL host before sending the API key
* Remove all PHP variable variables (${$key}) across AJAX handlers, replacing with safe array access
* Add type checking (is_string()) before sanitize_text_field() calls and sanitize $_GET parameters with sanitize_key()
* Replace extract(shortcode_atts()) with direct $atts array access in four shortcode functions
* Replace unserialize() with maybe_unserialize() for attachment paths in mailing
* Remove Gmail-specific SSL verification disable block from SMTP configuration
* Add RFC 8058 one-click unsubscribe with signed tokens that work without login
* Add List-Unsubscribe header using signed HMAC tokens supporting both user-based and email-based recipients
* Move update_option('mailpn_queue') out of the per-user foreach loop in queue processing, saving once after all users
* Prioritize non-timed emails over timed emails in queue processing order
* Replace double get_option() calls with single calls using default parameter across four rate-limit settings
* Eliminate duplicate get_post_meta(), get_user_meta(), and get_option() calls in forms builder and select input builder
* Replace current_time('timestamp') calls with time() across cron, user functions and notifications manager
* Add while loop iteration limit (50) to welcome email cron processing to prevent infinite loops
* Add null checks for get_user_by() and get_userdata() return values before accessing ->ID
* Add role validation with wp_roles()->is_role() before add_role() in user insertion
* Replace hardcoded $new_post_author = 1 with get_current_user_id() ?: 1 in post duplication
* Sanitize $_REQUEST['post'] with absint() and $_GET['post_type'] with sanitize_key()
* Change loose comparisons (==) to strict (===) for get_option() checks and notification ownership checks
* Make Polylang update_option('polylang') conditional: only write when post types or taxonomies are not already registered
* Remove duplicate body_class filter registration
* Strip HTML tags from mailpn_rec post content using wp_strip_all_tags() while preserving full HTML in mailpn_rec_content meta
* Unwrap outer wp-block-buttons container div after Gutenberg button processing to prevent layout inheritance in email clients
* Replace div-based button wrapper with table-based layout for better email client compatibility in Gutenberg button processing
* Add inline styles (font-family, font-size, color, line-height) to all p and li tags in email content for consistent rendering
* Validate $group_format against an allow-list of MySQL DATE_FORMAT strings before SQL interpolation in dashboard chart queries
* Add conditional front-end asset loading: CSS/JS only load on pages containing a MailPN shortcode, block or form
* Add conditional admin asset loading: scripts only load on MailPN-specific screens
* Add loading spinner next to Save button during AJAX save request with button disabled state
* Move log files into protected /mailpn-logs/ subdirectory with .htaccess and index.php protection
* Move log file paths from WP_CONTENT_DIR to wp_upload_dir()['basedir']
* Change current_user_can('administrator') to current_user_can('manage_options') in three debug shortcodes
* Remove action and method from KSES form tag allowlist
* Add mailpn_esc_html() and mailpn_esc_attr() global JavaScript utility functions for XSS prevention
* Escape all server-returned data in admin error list popup, deliverability check results, test email results, scanner results, media library handlers, queue popup HTML, and success/error popups
* Fix broken error handler in "mark all read" AJAX call
* Escape output in notifications manager: replace _e() with esc_html_e(), wrap _n() output in esc_html()
* Escape $mailpn_template_css with wp_strip_all_tags() inside email style tag
* Wrap dashboard popup HTML content in wp_kses_post()
* Replace string concatenation inside __() with sprintf() and positional placeholders across all translation strings
* Add translators comments before all translation function calls containing format placeholders (~90 instances across 13 files)
* Rewrite uninstall.php with complete cleanup: remove custom posts, options, user meta, capabilities, cron schedules, log files, custom tables, and flush rewrite rules
* Replace rmdir() with $wp_filesystem->rmdir() in uninstall.php
* Bundle Chart.js v4.4.7 and v3.9.1 locally replacing CDN enqueue URLs
* Bundle Material Icons Outlined icon font locally replacing Google Fonts CDN
* Add ABSPATH direct access protection to admin and public display templates
* Replace all PHP date() calls with gmdate()
* Replace unlink() with wp_delete_file() in debug log clearing functions
* Replace hardcoded padresenlanube.com URL with MAILPN_URL constant for menu icon SVG
* Remove Comments support from campaign post type
* Remove devtools/loader.php from distribution
* Remove .gitignore and nul files from the plugin distribution
* Add file_exists() guard for Phase2 and Multichannel require_once calls
* Mobile/tablet usability improvements (360/768/1024px): horizontal scrolling tabs, 44px touch targets, 16px form fields on phones, scrollable tables, full-screen popups on phones with safe-area padding, contrast fixes
* Add visible keyboard focus and aria-labels on icon-only buttons for accessibility
* Cache pn/campaign-stats REST response in a 2-minute transient
* PN suite menu position 80.2 for consistent sidebar ordering
* Add Suite Pro section at the bottom of Settings screen
* Remove Visual Flow editor and its AJAX handlers
* Add pre-send review popup with mailpn-send-review.js
* Add lazy-loading settings with mailpn-settings-lazy.js
* Add mailpn_attachments_paths attribute for external plugin attachments on [mailpn-sender]
* Fix popup display: change wrapper from width:100% to fit-content, fix dark overlay, fix duplicate close buttons
* Fix HTML email wrapping: detect Content-Type text/html to skip escaping, extract body content from full HTML documents
* Add "View in browser" link in email footer with unique token per email, served via REST API endpoint
* Add Plugin Email Scanner under Mechanics: scans all active plugins for [mailpn-sender] and mailpn_queue_add() calls
* Add Design subsection under System with 8 color pickers and custom CSS textarea
* Add device frame to design live preview: desktop frame with traffic light dots, mobile frame with notch bar
* Add auto-delete old mail records: daily cron removes mailpn_rec posts older than configurable days
* Add mailpn_build_mail_diagnostic() with detailed send failure diagnostics
* Add time window enforcement for email templates: skip sending before start date or after end date
* Replace hardcoded CSS values in email template with token placeholders for reliable design setting injection
* Add responsive improvements to email template: img max-width, td word-wrap, viewport initial-scale
* Fix Gutenberg button color extraction using negative lookbehind regex to avoid matching color inside background-color
* Merge custom Gutenberg button styles by replacing matching properties instead of appending
* Fall back to links color for button background when empty or white, preventing invisible buttons
* Updated translations for Asturian, Catalan, Spanish, Basque, Galician, Italian, and Portuguese
* Fix memory exhaustion on settings page role manager: replace full WP_User loading with IDs-only role query
