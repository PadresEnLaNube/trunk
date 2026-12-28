=== MailPN – Newsletter & Email Marketing ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: newsletter, email marketing, smtp, woocommerce emails, abandoned cart
Requires at least: 5.3
Tested up to: 7.2
Stable tag: 1.0.250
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

= 1.0.250 - 2026-12-28 =
* Settings shell fixes: the section description now stays at the top of the section body when its fields load on demand (it no longer drops below the fields).
* The configuration status blocks lose the colour legend line: each block's status dot now carries the explanation itself as a tooltip ("Configured and ready" / "Not configured yet").
* The "SMTP delivery" configuration block no longer deforms on mobile: its icon name did not exist in the shipped icon font and the raw text stretched the card; it now uses a valid icon, block titles shrink instead of pushing the expand arrow out, and the settings page keeps enough bottom space for the fixed save bar (including the phone safe-area inset).
* The password visibility eye now stays inside the field, aligned to the right: the generic tooltip rule no longer overrides its absolute positioning.
* Selectors: selects that arrive with lazily loaded sections, popups or cloned rows are now enhanced with the plugin selector component on arrival (before, only selects present at page load were).
* Segment editor and other settings/forms renderers: buttons and selects now use the suite button and selector classes everywhere (segment conditions, match selector, test buttons, preview toggles, statistics period selector).


= 1.0.249 - 2026-12-28 =
* Automatic Bounce Processing: the first run after configuring the mailbox now only fixes a counting baseline at the folder's current state (highest message UID) and processes nothing, so the delivery notifications already accumulated in the mailbox are never re-read — bounces applied by hand before turning the feature on cannot be double-counted (a soft bounce already recorded once will not jump to two strikes). Later runs process only notifications that arrive after that baseline, which the settings panel now shows with its date and UID. A change of the mailbox generation (UIDVALIDITY) fixes a fresh baseline instead of reprocessing the folder.

= 1.0.248 - 2026-12-28 =
* New: Automatic Bounce Processing (Settings → Email Security & Deliverability). MailPN now reads the mailbox that receives delivery notifications (DSN) over IMAP on a schedule (daily by default), classifies every notification — hard bounces (5.x.x) are suppressed at once, soft bounces (4.x.x) at the third strike — and feeds the suppression list with no manual mailbox work. Processed notifications are only marked as read, never deleted; normal mail is left untouched, and a persistent watermark guarantees no notification is ever processed twice.
* New: every processed bounce is kept in a persistent log with its recipient, status code, diagnostic text and date, attributed to its campaign whenever the sending record allows it (never invented when it does not). The bounce rate (hard/soft, % of sends) now shows in the campaign status popup and as its own check in the Email Audit, and the spam scan's 30-day rates pick the new hard/soft suppressions up automatically.
* The bounce mailbox password is a MailPN secret: encrypted at rest, with an anti-mask guard so an empty or masked field can never overwrite the stored value, and a byte-for-byte verification after each save. A "Test connection" button validates the IMAP login without processing anything, and "Process now" runs a pass on demand. Until the mailbox is configured, the scheduled processing stays inert and reports itself as "not configured" — it can never disturb the send queue or a running campaign.

= 1.0.247 - 2026-12-28 =
* Accessibility (WCAG 2.4.7): removed the last `outline: none !important` focus suppression and extended the :focus-visible safety net to interactive elements inside MailPN containers and popups that do not carry a MailPN class themselves.
* Accessibility (WCAG 1.3.1 / 4.1.2): toggle switches no longer nest a second <label> around the checkbox; the switch is now a <span> and the visible label keeps its for/id association.
* Accessibility (WCAG 4.1.3): the global AJAX message bar (#mailpn-main-message) is now a live region (role="status", aria-live="polite"), so screen readers announce save results.
* Accessibility (WCAG 2.1.1): star rating fields are now a real radiogroup: each star is a radio with aria-checked, a managed tab stop and arrow-key navigation.
* Usability: AJAX form errors now show the server's own error message when one is returned instead of a generic text, including transport failures that carry a JSON error body.
* Usability: the fixed Save button on the settings screen sits on its own semi-opaque bar and the page keeps bottom padding so it never covers the last field.
* Responsive: horizontally scrollable tables on mobile show a subtle right-edge shadow hinting there is more content.
* Print: new minimal print rules hide popups, overlays, the message bar and the fixed settings bar, and return the Save button to the normal flow.
* Performance: admin scripts (admin, popups, statistics and Chart.js on the statistics screen) now load in the footer instead of blocking the <head>.
* Pre-send check: sending a campaign test email now warns how many images in the campaign content have no alternative text.
* Fix: typo in the password strength checklist ("Atleast 8 Character" -> "At least 8 characters").

= 1.0.246 - 2026-12-28 =
* Added translations for 12 new locales: Chinese (Simplified) (zh_CN), Hindi (hi_IN), Arabic (ar), Bengali (bn_BD), Russian (ru_RU), Urdu (ur), Indonesian (id_ID), German (de_DE), Japanese (ja), Turkish (tr_TR), Korean (ko_KR) and Vietnamese (vi).
= 1.0.245 =
* Fix: suite notification emails (the pn_notification_event channel) now go through the MailPN dispatcher (MAILPN_Mailing::mailpn_sender) instead of a bare wp_mail inside the notification centre. Notification alerts — for example PN Analytics traffic spikes and digests — now carry the site template, pass the standard MailPN gates and are recorded in the Sendings log (mailpn_rec) attributed to their origin plugin; before, they left as plain-text wp_mail with no template and no Sendings record, so they looked like mail that bypassed MailPN. If the dispatcher refuses a recipient the queue records a non-retryable mailpn_skipped instead of retrying.
* Fix: the settings rating feedback helper (here and in every PN suite plugin) called MAILPN_Mailing::mailpn_send(), a method that does not exist, so it silently fell back to plain wp_mail on every site and the feedback never appeared in MailPN. It now calls the real dispatcher and records the rating only when MailPN actually accepted the mail; wp_mail remains only as the reserve path for sites without MailPN.

= 1.0.244 =
* New: optional "Managed hub sending" transport provided by a PN Suite Hub (Mail Manager > Managed hub sending). OFF by default, never selected by default, and it never changes the site's configured transport on its own. When explicitly enabled and selected, sends are relayed to the hub with an HMAC signature; a hub refusal or error is written to the MailPN send log as a failure and is never counted as sent. This cloud service is not yet publicly available. The HMAC secret field is masked with an anti-mask guard on save.

= 1.0.243 =
* New: public WhatsApp send API for the PN suite: MAILPN_Multichannel::send_whatsapp_message( $phone, $message, $user_id = 0 ) sends one message through the existing WhatsApp Cloud API channel driver (credentials and channel switch from the "Notification channels" settings section apply; per-user notification preferences do not, since automations are administrator-built flows) and MAILPN_Multichannel::whatsapp_status() reports the channel state. Without stored credentials the send fails with the visible error code 'whatsapp_not_configured' — it never reports a fake success. In test mode no provider is contacted and the result is flagged as a test.
* Change: the channel secret fields (Telegram bot token, WhatsApp access token, SMS auth token) now render with the Forms eye-only show/hide toggle and autocomplete="off" (no strength meter, as in every PN admin settings screen), and saving rejects a mask-only value (bullets/asterisks) so a submitted mask can never overwrite the stored credential.

= 1.0.242 =
* New: persistent history for the email reviews in Settings → Email Security & Deliverability. Spam scans and email audits are now stored as structured records in the plugin's own table (date, scheduled or manual trigger, result summary and full findings), kept for at least a year and at least the last 200 runs of each type with automatic pruning. The scan history that 1.0.241 kept as a short list in an option is migrated into the new history without losing a single scan, and each history entry opens its full detail.
* New: Email Audit subsection in the same settings section. The audit reviews the whole email setup — sender identity and Reply-To, SMTP transport and authentication, SPF, DKIM and DMARC records, queue limits and pace, tracking defaults, and the sending health of the last 30 days — gives it a 0-100 score, and saves every run in the history. It runs from the "Run audit" button and can also be scheduled (daily, weekly or monthly; off by default). The panel compares the latest audit with the previous one: which findings are new, which were resolved and which persist.

= 1.0.241 =
* New: scheduled spam & deliverability scan in Settings → Email Security & Deliverability. On by default and weekly by default (daily, monthly or manual only can be chosen instead), it checks the public blocklists for the sending IPs and the sender domain, the SPF, DKIM and DMARC records, and MailPN's own bounce and complaint rates over the last 30 days. Every scan is saved in the section with its date and result, a "Run now" button runs one immediately, saving the settings re-schedules the scan, and turning it off unschedules it. When a scan finds a new problem the site administrator is emailed once (a problem that keeps failing is not re-alerted, and its resolution is emailed too). Blocklist queries refused by the list operator are reported as "not verified", never as a listing.

= 1.0.240 =
* Fix: the "View Statistics" button on the Sendings (mail records) list is visible again on phones and small tablets. WordPress core hides the list's top actions bar below 782px and the button is printed inside it, so it disappeared on mobile; the filter actions row is now restored on this screen only, with the button reachable at the end of the row and a 44px touch target. Desktop is unchanged.

= 1.0.239 =
* Change: the seasonal decorations engine now resolves period dates with the WordPress timezone API (wp_date()/wp_timezone()) instead of date()/mktime(). Periods keep their exact local dates (Christmas 1 Dec-6 Jan, Halloween 24 Oct-1 Nov); the only difference is that a period now starts at local midnight even while daylight saving time is in effect (before, the fixed GMT offset could delay the first day by one hour).

= 1.0.238 =
* New: a one-time star rating block at the bottom of the settings screen, replacing the old review invitation line. Five stars records the rating and opens the plugin's WordPress.org reviews page when it has one; fewer stars opens a private feedback box whose comment is emailed to the Padres en la Nube team. The rating is stored per administrator and the block never appears again once rated. A failed feedback email is reported and nothing is recorded.

= 1.0.237 =
* Change: password fields in wp-admin settings now show only the show/hide eye toggle: the password strength meter never renders in the admin, even when a field asks for it with 'password_strength' => 'true'. On the front end the meter stays available as that same opt-in.

= 1.0.236 =
* New: password fields now always show the show/hide eye toggle (Material visibility / visibility_off icon with tooltip), so you can check what you typed before saving. The eye works per field and never changes the stored value: saving with the field empty keeps the saved password, as before. The password strength meter is now opt-in per field ('password_strength' => 'true') and stays off by default.

= 1.0.235 =
* Fix: the "Configure" buttons of the configuration status blocks are always visible now: transparent text buttons in the plugin colour, aligned to the right, in every state. Before, the label inherited the filled button's white text over a transparent background, so it stayed invisible on the white card until hover painted the filled background.
* Fix: the Quick Setup card no longer appears on installs that were already configured by hand. It is now offered only while the plugin was never configured (fresh install, tutorial skipped, nothing saved yet); installs whose stored settings already differ from the factory state in substance count as configured, and any later settings save outside the onboarding or Auto-configure stamps the install as manually configured.

= 1.0.234 =
* Fix: the "Configure" buttons of the configuration status blocks now open their settings section for real: they link with ?section= and the settings page expands the section and loads its fields on arrival, the same as opening it by hand (before, the link landed on the page but the section stayed collapsed and empty).
* Improvement: the "Configure" buttons of the status blocks are transparent text buttons aligned to the right of the block, like the rest of the suite's actions.
* Fix: removed the box-shadow from all suite buttons in every state (a seasonal accent rule had added one).

= 1.0.233 =
* Fix: a manually paused sending queue no longer resumes on its own after 24 hours. The queue processor's one-day auto-expiry now only applies to automatic pauses (daily limit and error brake); a pause set by an administrator is flagged as manual and only an explicit resume lifts it. This defect let a paused reactivation campaign send 25 more emails on Padres en la Nube on 2026-12-27. The pre-send review now also reports a manual pause without inventing a resume date.

= 1.0.232 =
* Fix: the Configure button in each configuration status block now opens its settings section with the fields loaded, is aligned to the right of the block and uses the transparent text-button style.
* Fix: removed the box-shadow from all suite buttons in every state (a seasonal accent rule had added one).

= 1.0.231 =
* New: configuration status blocks at the top of the settings screen, showing the state of the key setup points (sender identity and SMTP delivery) with a link to configure each one.
* New: Quick Setup card with an Auto-configure button that applies the recommended sender defaults. The card only appears while the plugin is not configured yet and can be dismissed per administrator.

= 1.0.230 =
* Fixed: the "Manage subscription" link in email footers no longer answers 500 ("Security check failed: invalid nonce") when it is opened logged out or after the nonce minted at send time has expired. The link now carries a signed token that works without a session and does not expire, like the unsubscribe link; nonce links from emails already sent are still accepted while they verify, and a link that fails every check now redirects to the home page instead of dying with a 500.

= 1.0.228 =
* Improved: suite notification channels are now configured in one place only — this settings section. The channel switches, credentials, WhatsApp template extras and the per-plugin access matrix are always editable here (they no longer defer to UsersPN when it is active), and anything configured in the retired UsersPN "Suite integrations" panel is copied into the shared suite option automatically, once, without overwriting values already set here. Per-user preferences, destinations and consent stay in the UsersPN profile popup, which now reads channel availability from this configuration.
* Improved: on a fresh install, open tracking and click tracking now start enabled (seeded at activation when no MailPN email exists yet). Existing installs keep exactly the tracking choices they already had.

= 1.0.227 =
* Fixed: clicks without opens in the statistics. A recorded click now also marks its sending as opened (at the click time, flagged as opened-from-click and firing the same open hook as the pixel), because a click is proof the email was opened. Campaigns sent while open tracking was off -- their HTML carried tracking links but no open pixel -- no longer report real human clicks next to a 0% open rate.
* Fixed: the click details table and the Clicks by URL chart truncated long URLs with an ellipsis. The table now shows the full URL wrapped inside the panel, and the chart wraps the full URL across axis lines with the complete URL in its tooltip.
* Improved: the statistics cards and charts now use the corporate colors configured in Settings > Design (main, alternative, blue and green) instead of the default WordPress blue and green.

= 1.0.226 =
* Improved: the standalone "AI integrations" page is retired — its toggles, webhook URL and secret, and the abilities table now live in Settings as the "AI Integrations" subsection of a new "Integrations" section, saved with the settings form. The old URL redirects to the section and every option keeps its name and value.
* Improved: the standalone "Segments & preferences" page is retired — segments (list, editor with live subscriber count), the subscription and double opt-in settings, the preference center options and the recent audit now live as a "Segments & preferences" section in Settings. Segments are created, edited and deleted from the section by AJAX; the old URL redirects to the section.
* Improved: the standalone "Notification channels" page is retired — the settings section now also carries the two pieces that only existed on the page, the "Send a test to yourself" action and the send log, and the old URL redirects to the section. No channel configuration changes.

= 1.0.225 =
* Added: "View in browser" row action on the Sendings list. It opens the exact final HTML stored for that sending — header, footer, template and substitutions as they went out — in a new tab, so a sent email can be seen as it really looked without opening the record editor. The view is served by an authenticated admin endpoint (login, per-record nonce and edit capability), never marks the sending as opened, and works for every record, with or without a public view token.

= 1.0.223 =
* Improved: every HTML email now travels as multipart/alternative — a readable plain-text part is generated from the final HTML (links kept as "text (URL)", entities decoded, tracking pixel dropped) and attached as PHPMailer's AltBody, unless the template or another plugin already defines its own text part. The HTML part and its open/click tracking are untouched.
* Fixed: the deliverability audit's DKIM check now also detects delegated DKIM published behind a CNAME (for example Hostinger's hostingermail-a/b/c selectors), instead of only looking for a TXT record on a few selectors, and its text/plain check now reflects that emails are sent as multipart.

= 1.0.222 =
* Fixed: the welcome tour popup now keeps the suite's content padding, so no text or control touches the popup edges.
* Improved: tour navigation is now icon buttons with tooltips (skip, back, next, finish) with a visible progress bar, and buttons that do not apply to the current step stay hidden.
* Improved: the tour now configures the plugin for real — sender name and email and the SMTP settings are editable inside the steps and saved by AJAX, so MailPN is ready to send when the tour ends.
* Improved: the final "Complete the suite" step only lists the PN suite plugins published on WordPress.org, each with its live status and one-click install and activate.

= 1.0.221 =
* Improved: the Activity history block on the settings page now renders in the same card format as the Suite Pro block — a bordered card with its title and content inside — instead of a loose heading above the text.

= 1.0.220 =
* Fixed: accessibility (WCAG 2.4.3 / 4.1.2) — the shared table component's side drawers (search, sort and filter) are now modal dialogs: they carry aria-modal, move focus inside when opened, trap Tab while open and return focus to the toolbar button that opened them when they close.

= 1.0.219 =
* Fixed: French wording in the SMTP setup instructions — «Définissez éventuellement» now reads «Définissez, le cas échéant», the natural French for "if needed".

= 1.0.218 =
* Improved: the queue status popup footer is now a compact transport player with three larger buttons: resume (play), pause and stop. The button matching the current queue state is shown faded and disabled, so the state reads at a glance. Stop is new: unlike pause, which keeps the queue intact, stop halts sending and cancels every pending email. Closing the popup lives in its header close control, as in the rest of the suite.
* Improved: "Load more" in the queue status popup is now a plain text link on the "Showing X of Y pending emails" line instead of a button.


= 1.0.217 =
* Fixed: a failed send attempt no longer counts as "already sent" for once-only and one-time emails. When the mail relay rejected a send (for example a rate-limit reply), the error record blocked every later retry to that recipient; the once-only rule now only counts successful sends, so queued retries go through once the relay accepts mail again. The same fix applies to A/B subject tests: a held recipient whose sample send failed is no longer skipped when the winning subject is sent.


= 1.0.216 =
* Fixed: the activity history viewer now returns a single valid response when filtering, searching or paging the history table.


= 1.0.215 =
* Fix: the floating queue status button sent the wrong security nonce on wp-admin screens outside MailPN, so WordPress rejected the request and the status popup never opened. A sibling plugin publishes its own mailpn_ajax compatibility object with the legacy nonce, and its assignment is the one the browser kept. The button now uses its own localized configuration on its own script handle, so no other plugin can overwrite it.
* Improved: the queue status popup now uses the suite popup structure with a fixed header and footer and a scrolling body. Its footer actions are icon buttons with tooltips (pause or resume the queue, and close), like the standard suite bottom bar.
* Improved: queue errors are shown in a suite popup with styled buttons (including Retry after a failed load) instead of native browser alerts.

= 1.0.214 =
* Fix: the consecutive errors circuit breaker could stay disabled forever when the limit setting had been saved empty, because the stored value then read as 0, which the breaker treats as "no limit". An empty or invalid stored limit now falls back to the default of 10, so the queue pauses as documented when sends keep failing.
* Fix: temporary SMTP rejections (relay rate limiting, SMTP 450/451/452 replies, a refused MAIL FROM command) now pause the queue immediately and keep the current recipient queued for a later retry, instead of dropping recipients one by one while the relay refuses everything.
* Fix: the floating queue status button is now truly centred on the page (its pulse animation overrode the centring transform) and its background uses the site's configured MailPN colour.

= 1.0.213 =
* * New: activity history. The plugin can now record the actions carried out through it (settings changes and created, edited, deleted or status-changed items) in its own database table, with a viewer on the settings page. Enable it in Settings > System; the setup guide suggests it too.


= 1.0.212 =
* Fix: the floating queue status button printed on every wp-admin screen without its stylesheet or script, so it rendered unstyled and did not respond outside MailPN screens. Its assets now load wherever the button appears, and its behaviour lives in a dedicated script (mailpn-queue-float.js) instead of the main front-end bundle.

= 1.0.211 =
* New: shared suite onboarding. The setup guide now saves your progress so you can leave and resume, and its final "Complete the suite" step lists the other PN plugins with one-click install and activation.


= 1.0.210 =
* Fixed: the WordPress media selector now opens in front of the plugin popups instead of behind them, so image fields inside popups work on mobile; media frames are created once and reused instead of stacking a new modal on each click, so selecting an image closes the selector with a single close.

= 1.0.209 =
* Fix: the send path itself now applies the same notification-preference rule as the audience and queue gates (1.0.208): a missing preference means the legacy default (the user receives); only an explicitly saved off preference blocks the send. Without this, queued legacy recipients were dequeued unsent at send time.

= 1.0.208 =
* Fix: campaign audience and queue gates now treat a missing notification preference as the legacy default (the user receives), exactly as the Phase 2 policy already stated; only an explicitly saved off preference, an opt-out, a pending double opt-in or a suppressed address blocks a campaign send.

= 1.0.207 =
* Fix: email click tracking now writes every click to the tracking table the dashboard reads (it only wrote post meta before, so click statistics always showed zero), and the dashboard click queries were aligned to the table's real columns.

= 1.0.206 =
* Settings screen: a discreet invitation to rate the plugin on WordPress.org now closes the Suite Pro section at the bottom of the settings screen. No popups, no notices and no reminders: just a link, there when you want it.


= 1.0.205 =
* Statistics dashboard: the tables in the statistics popups (emails sent, opened, clicked, bounced and unsubscribed, plus the pending scheduled emails popup) now use the shared suite table component, with server-side sorting, search and pagination at 20 rows per page instead of a fixed list of the latest 50. Columns, texts, the View action and permissions are unchanged, and the tables follow the period selected on the dashboard.

= 1.0.204 =
* The shared table component fallback now renders the suite's minimalist table pattern (the one the CRM's Clients and Organizations screens use): an icon-only toolbar where Search, Sort and Filter each open their own side drawer, with a clear-all action in the Filter drawer and sorting also available from the column titles.

= 1.0.203 =
* The Suite Pro section at the bottom of the settings screen now shows the licence state stored on this site: status, plan, sites in use and, when the licence has an expiry date, a days-remaining counter with the expiry date. A lifetime licence says so, and a site where no licence has been activated yet says that instead of showing an invented date.


= 1.0.202 =
* Seasonal decorations: about a third of the snow-capped buttons now grow a small tongue of snow hanging below the strip, icon-only buttons and text-only links stay bare, and the falling snow layer also falls in the administration on the suite's own screens, under the same seasonal settings.

= 1.0.201 =
* The Unread pill in the profile popup's email notifications no longer has a filled background: it is transparent, with its icon and text in the main colour and the subject still bold, so the read state stays clear at a glance without shouting. The Read pill is transparent too, in muted grey, to match. The mark as read/unread icon buttons are now exact squares, so their hover background is a perfect circle instead of a vertical ellipse on touch screens.

= 1.0.200 =
* Seasonal decorations: the Santa stocking artwork on the Christmas popups has been cleaned of every trace of its source watermark across the whole drawing (hat, cuff, body, toe and heel), keeping its colours, polka dots, shading and transparency.

= 1.0.199 =
* Simpler email notifications in the profile popup: the list is now flat and full width, with no expand step, no nested boxes and no indent guides. The send date and the delivery status are gone; each notification shows only its read state (a filled Unread pill in the main colour, a muted Read pill once read, following the existing rule that an opened email counts as read), its subject and the message itself in plain text right under the subject. Only a long message is shortened, with a single See more toggle that reveals the rest inline.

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
