=== MailPN – Newsletter & Email Marketing ===
Contributors: felixmartinez, hamlet237
Donate link: https://padresenlanube.com/
Tags: newsletter, email marketing, smtp, woocommerce emails, abandoned cart
Requires at least: 5.3
Tested up to: 7.2
Stable tag: 1.0.169
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Newsletter and email marketing for WordPress: campaigns, automations, SMTP delivery, WooCommerce emails, subscriber imports, dynamic segments, multichannel notifications and AI integrations, all from your dashboard.

== Description ==

Transform your WordPress site into a powerful email management hub with our intuitive plugin. Whether you're running newsletters, promotional campaigns, or customer outreach, this tool empowers you to Schedule Emails (plan campaigns in advance with an easy-to-use scheduler), Personalize Content (Create tailored messages with dynamic content fields), Track Performance (Monitor open rates, click-through rates, bounce rates, and unsubscribe rates in real time), Seamless Integration (Connect with popular email services or use your SMTP server), Automation Features (Set up automated responses and drip campaigns to save time and boost engagement), Email Design System (Customize typography, colors, buttons, and headers/footers with a live preview panel), Deliverability Analysis (SPF, DKIM, DMARC, and MX record verification with a 0-100 score), Queue Monitoring (Floating status button, global queue popup with estimated completion times, and consecutive errors auto-pause), WooCommerce Email Wrapping (Apply your branded template to all WooCommerce transactional emails), Error Diagnostics (Detailed error logging, per-email retry, and admin notifications), Plugin Email Scanner (Discover every email sent through the system across all active plugins with test send capability), View in Browser (Token-based REST endpoint for recipients to view emails in their browser), Import from External Platforms (Migrate contacts, campaigns, lists, and tags from ActiveCampaign, Mailchimp, MailPoet, Klaviyo, and Brevo with a guided 4-step wizard), Distribution Lists (Organize subscribers into lists with source tracking across all import platforms), and Admin UI Customization (Color pickers and custom CSS for the plugin interface). Perfect for bloggers, small businesses, and marketers, this plugin combines simplicity with robust functionality to ensure your emails get delivered and make an impact. Start growing your audience today!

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
  - **Automatic UTM Parameters**: utm_source, utm_medium and utm_campaign (campaign title slug, overridable per campaign) are added to campaign links when sending, to links to your own site or to all http(s) links. Existing utm_* values are kept, and unsubscribe/view-in-browser links are never decorated; with click tracking on, UTM parameters travel inside the signed destination URL.
  - **WooCommerce Revenue Attribution**: a campaign click stores a signed first-party cookie (mailpn_attr, campaign id only, no personal data, last click wins, 30 days by default) and checkout copies the campaign to the order, with a Revenue by campaign report (orders and revenue). If PN Cookies Manager is active, the cookie is only set after the visitor grants analytics or advertising consent (configurable; disclose the cookie in your cookie policy). Without WooCommerce the feature stays inactive.
  - **A/B Subject Testing**: per one-time campaign, set subject B, test sample percentage, winning metric (open or click rate) and wait window. The sample (split evenly between subject A, the campaign title, and subject B) is sent first through the normal queue, then the rest automatically receives the winning subject. Suppression, unsubscribe and sending limits apply as in a normal send, and a winner can also be decided manually from the campaign editor.

* **Segments, Preferences & Double Opt-in** (MailPN > Segments & preferences):
  - **Dynamic Segments**: multi-condition segments (distribution list, tag, role, opened/clicked within X days, WooCommerce purchase by product/category/total spent, MailPN or PN Cookies Manager consent) combined with AND/OR. Only the definition is stored; membership is recalculated at send time, with a live subscriber count in the editor. Pick a segment as the campaign destination (Email distribution = Dynamic segment); suppressed, unsubscribed and pending addresses are always excluded.
  - **Preference Center**: every email footer carries a signed Manage email preferences link. Subscribers choose lists/topics and frequency (every campaign, at most weekly or monthly) without logging in, on a page with the [mailpn-preferences] shortcode or the built-in signed page. Changes are audited on the user record and shown under Segments & preferences.
  - **Double Opt-in**: optional (off by default) for the [mailpn-subscribe] form shortcode, with configurable confirmation-link expiry. Pending subscribers receive no campaigns or welcome emails until they confirm; confirmation links are signed and scanner-safe (GET shows a form, POST confirms).
  - **Automation Hooks**: pn_automation_trigger fires for mailpn.campaign_opened, mailpn.campaign_clicked and mailpn.subscriber_confirmed with IDs and timestamps only (no personal data), for the PN suite automation engine.

* **Multichannel Suite Notifications** (MailPN > Notification channels):
  - **One event, every channel**: PN suite plugins fire `pn_notification_event` and MailPN delivers by email (existing sender/template/SMTP flow), Telegram, WhatsApp or SMS according to each user's per-channel, per-event preferences as managed centrally in UsersPN (popup/settings in sync), with consent and unsubscribe checks before sending.
  - **Providers**: Telegram Bot API, WhatsApp Cloud API with an approved template (configurable parameters) and Twilio-compatible SMS with a configurable endpoint. Credentials come from the existing UsersPN suite integrations; the pn_suite_integrations fallback tokens are encrypted at rest, masked in the admin and never exported.
  - **Queue, retries and test mode**: WP-Cron delivery queue with backoff, a privacy-light send log (hashed destinations, error codes only) and a test mode that records would-be sends without contacting any provider.

* **Email Deliverability Enhancements**: Advanced features to ensure your emails reach the inbox:
  - **Optional Open Tracking**: Disable JavaScript-based open tracking to improve spam scores and deliverability ratings
  - **List-Unsubscribe Headers**: RFC 2369/8058 compliant List-Unsubscribe headers for all emails (URL + mailto dual format)
  - **One-Click Unsubscribe**: Support for List-Unsubscribe-Post headers for Gmail/Yahoo compliance
  - **Deliverability Checker**: Comprehensive 9-point check system including:
    - SPF, DKIM, DMARC, and MX record verification
    - JavaScript detection in emails (affects spam score)
    - List-Unsubscribe header validation
    - Text/plain version recommendations
    - SMTP configuration validation
    - FROM address verification
  - **Mail-Tester Optimization**: Built to achieve 10/10 Mail-Tester scores when properly configured

* **Email Types & Automation**:
  - **Welcome Emails**: Automated welcome emails for new users with configurable delays
  - **One-Time Emails**: Send emails that are only sent once per recipient
  - **Published Content Emails**: Automatically send emails when new content is published. Configure to send notifications about new posts, pages, or custom post types
  - **Coded Emails**: Special emails with unique codes (e.g., verification codes)
  - **Password Reset Emails**: Customizable password reset emails with branded templates
  - **New User Notifications**: Automated emails sent when new users register

* **WooCommerce Integration**: Seamless integration with WooCommerce for e-commerce email automation:
  - **Purchase Emails**: Automatically send emails after purchase completion with configurable delays
  - **Abandoned Cart Emails**: Detect and send emails to users who abandon their shopping carts. Configurable delay periods (minutes, hours, or days)
  - **Cart Tracking**: Monitor cart activity and send targeted recovery emails
  - **WooCommerce Email Wrapping**: Optionally wrap WooCommerce transactional emails with the MailPN template (header, footer, design settings, legal info)

* **Email Distribution Options**: Flexible recipient targeting:
  - Send to all users
  - Send to specific user roles
  - Send to individual selected users
  - Support for custom user queries

* **Exception Management**: Advanced email filtering system:
  - Exclude specific email domains from receiving emails
  - Exclude individual email addresses
  - Perfect for testing environments or excluding internal accounts

* **Email Records & History**: Complete audit trail of all sent emails:
  - Track every email sent with full details (recipient, subject, content, attachments, timestamps)
  - View email status (sent, queued, failed)
  - Detailed error logging for failed sends
  - Email content stored in both HTML and plain text formats
  - Server information and IP tracking
  - Optional automatic deletion of records older than a configurable number of days to prevent database bloat

* **Dashboard & Statistics**: Comprehensive dashboard providing:
  - Recent sent emails count (last 7 days)
  - Pending scheduled emails count
  - Detailed email history with filtering options
  - Visual statistics and progress tracking
  - Email queue status monitoring

* **Email Templates & Branding**: Professional email template system:
  - Customizable header images
  - Customizable footer images
  - Configurable maximum email width
  - Legal information footer (company name, address)
  - Custom footer messages
  - Social media links support
  - Responsive design for mobile devices

* **Email Design System**: Comprehensive design customization with live preview:
  - **Typography Settings**:
    - Font family selector with visual preview of each font option
    - Separate font sizes for desktop and mobile devices
    - Customizable heading sizes (H1, H2, H3)
    - Adjustable line height for better readability
  - **Color Customization**:
    - Background color control
    - Text color customization
    - Button background and text colors
    - Header and footer background colors
    - Footer text color settings
  - **Button Styling**:
    - Configurable border radius
    - Custom colors for background and text
  - **Live Preview System**:
    - Real-time preview of design changes
    - Desktop and mobile view toggle with device frame simulation (desktop traffic light dots, mobile notch)
    - Sample content with all formatting elements (headings, paragraphs, lists, buttons)
    - Instant visual feedback while adjusting settings
  - **Design Consistency**:
    - All design settings automatically applied to ALL email types
    - Native WordPress emails (password reset, new user notifications)
    - WooCommerce emails
    - Custom templates and mass mailings
    - Test emails with comprehensive formatting examples

* **Dynamic Content & Shortcodes**: Powerful shortcode system for personalization:
  - `[user-name]` - Display recipient's name
  - `[post-name]` - Display post titles with links
  - `[new-contents]` - Display recently published content
  - Support for user data (first name, last name, email, nickname, ID)
  - Post-specific shortcodes
  - Custom content filters

* **Test Email Functionality**: Send test emails to verify templates before sending to all recipients. Test emails bypass queue system and restrictions for immediate delivery.

* **Error Handling & Logging**: Robust error management:
  - Detailed error messages for failed sends
  - SMTP error reporting
  - Option to email admin on send failures with full diagnostics (SMTP config, server info, context)
  - Error retry functionality for individual emails and bulk resend
  - Comprehensive error logs with timestamps and details saved to `wp-content/mailpn-email-errors.log`
  - Global error log viewer with full log access, statistics, and clearing functionality
  - Error popup integration for quick troubleshooting
  - Improved message contrast for better readability of error and success notifications
  - Exact error count display with singular/plural formatting
  - Detailed error view per record: error message, recipient, subject, headers, server IP, user info
  - Distinction between validation skips and actual send failures for accurate error counting
  - Automatic mail send diagnostics reporting SMTP configuration, sendmail_path availability, and sender email issues

* **Role-Based Permissions**: Fine-grained access control:
  - Custom capabilities for email management
  - Role-specific permissions for creating, editing, and sending emails
  - Taxonomy capabilities for email categories
  - Secure permission system following WordPress standards

* **Email Queue Management**: Advanced queue control:
  - View and manage pending emails
  - Pause/resume queue functionality
  - Progress tracking for bulk sends
  - Automatic cleanup of processed items
  - Queue status indicators
  - Floating queue status button for administrators showing pending count and send/pause state
  - Global queue status popup with templates breakdown, next batch preview, estimated send times, and daily limit progress
  - Consecutive errors auto-pause: configurable limit that automatically pauses the queue after repeated failures and notifies the admin
  - Estimated completion time calculation for ongoing sends
  - Remove individual users from specific template queues

* **Welcome Email Management**: Dedicated interface for managing welcome emails:
  - View pending welcome email registrations
  - Manage scheduled welcome emails
  - Cleanup tools for old or stuck registrations
  - Unified management interface

* **Notifications System**: Built-in notification management:
  - User notification preferences
  - Subscription management links in emails
  - Unsubscribe functionality
  - Integration with USERSPN plugin for enhanced user management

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

* **Cron Job Management**: Automated background processing:
  - Daily cleanup tasks (removed users, old logs)
  - Every 10 minutes email queue processing
  - Weekly maintenance tasks
  - Scheduled email processing
  - WooCommerce automated email processing
  - Optional auto-deletion of old mail records to prevent database bloat

* **Onboarding Tutorial**: Interactive 5-step tutorial overlay for first-time users covering Email Contents, Email Design, SMTP Configuration, and key features. Includes progress bar, skip/back/next navigation, and section highlighting.

* **Deliverability Analysis Tools**: Built-in diagnostic suite:
  - SPF, DKIM (5 common selectors), DMARC, and MX record verification with a 0-100 score
  - Email header analysis for pasted headers (SPF/DKIM/DMARC results, spam flags)
  - External service test email sender for use with mail-tester.com
  - User notification management: search users, toggle notification status, view per-user sending statistics (sent, opened, clicked, detailed history)

* **Form Builder Integration**: Advanced form building capabilities:
  - Multiple input types (text, email, select, textarea, file uploads, images, videos, audio)
  - Native file upload input support with accept attribute
  - Conditional fields
  - Multi-field groups
  - Password strength checker
  - Range inputs with visual feedback
  - Star rating inputs
  - Section labels with customizable colors
  - Colored collapsible sections with CSS variable theming

* **Public-Facing Features**:
  - Email subscription management popups
  - Unsubscribe functionality
  - Click tracking redirects
  - Open tracking endpoints
  - Public shortcodes for notifications

* **Plugin Email Scanner**: Scan all active plugins to discover every email sent through the mailpn system ([mailpn-sender] shortcodes and mailpn_queue_add() calls). Results show plugin name with icon, subject, content type, source file, line number, send method, and expandable code context. Includes a Send Test button to trigger a test email from each detected send point.

* **View in Browser**: Every sent email includes a "View in browser" link in the footer. Each email gets a unique 32-character token stored in its record, and the link opens a public REST API endpoint (/mailpn/v1/view/{token}) that serves the stored HTML content and marks the email as opened.

* **Admin UI Design Customization**: Customize the plugin's admin interface colors (main, background, border, alternative, blue, green variants) via color pickers in the System > Design section. Colors are injected as CSS custom properties into :root. Add custom CSS rules for front-end plugin elements via a dedicated textarea.

* **Import from External Platforms**: Migrate your contacts, campaigns, distribution lists, and tags from five major email marketing platforms through a guided 4-step wizard:
  - **ActiveCampaign**: Import contacts and campaigns via API URL + API key, with list and tag assignment
  - **Mailchimp**: Import members deduplicated across audiences, campaigns with HTML content, and per-subscriber tags
  - **MailPoet**: Import subscribers and newsletters directly from the local MailPoet PHP API (no credentials needed)
  - **Klaviyo**: Import profiles and campaigns with cursor-based pagination, list membership lookup, and tag fetching
  - **Brevo**: Import contacts with list IDs and campaigns with HTML content via API key
  - Each platform includes connection testing, masked credentials display, batch importing with progress UI, list-to-role mapping, notification opt-in toggle, and import history with counts and dates

* **Distribution Lists**: Organize subscribers into named lists tracked by source platform. Create, view members, and manage lists from a dedicated admin page. Source badges identify where each list originated (Manual, ActiveCampaign, Mailchimp, MailPoet, Klaviyo, or Brevo).

* **Bounce & Unsubscribe Tracking**: Dashboard widgets showing bounce rate and unsubscribe rate with time-series charts. Bounced emails are detected from error records; unsubscribes are tracked automatically when users opt out. Detail popup tables show individual bounced and unsubscribed records.

* **Settings Configuration Summary**: Collapsible summary blocks above the settings form showing current SMTP, Email Mechanics, and Email Contents configuration at a glance with active/inactive status indicators.

* **Pre-Send Review**: Before any campaign is sent, a review popup shows the full recipient list, subject line, from address, reply-to, distribution type, email type and schedule. Nothing is sent until confirmed. A "Simulate send" button lets you preview the same summary without sending.

* **Suppression List**: A dedicated database table tracks hard bounces, complaints, unsubscribes and manual entries. Every address is checked at both queue time and send time. Soft bounces are suppressed after 3 occurrences. Suppressed addresses are never reactivated by imports.

* **Lazy-Loading Settings**: Settings sections load on demand via AJAX, reducing initial page weight.

* **Developer-Friendly**:
  - Well-structured codebase following WordPress coding standards
  - Extensible with filters and hooks
  - Custom post types for emails and records
  - Custom taxonomies for organization
  - REST API endpoints for tracking

Perfect for bloggers, small businesses, e-commerce stores, and marketers who need a comprehensive email management solution without the complexity of external services. The plugin integrates seamlessly with WordPress and provides all the tools you need to create, send, track, and manage your email campaigns effectively.


= AI & automation =

MailPN is part of the PN Suite AI layer, so AI search engines and user agents can discover, understand and safely operate it inside automated workflows. Everything is controlled from MailPN > AI integrations, and agents authenticate with WordPress Application Passwords (Users > Profile > Application Passwords) sent as HTTP Basic auth. No personal data is exposed to anonymous callers: the only public surfaces are the discovery index and OpenAPI document (schemas only) and /llms.txt.

* **WordPress Abilities** (WordPress 6.9+, category `pn-suite`): `pn/campaign-stats` (read aggregate sending statistics, optionally for one campaign; requires manage_options or edit_mailpn_mail), `pn/subscriber-add` (administrator only; explicit consent is mandatory - `consent` must be boolean true and `source` must say where consent was captured - and suppressed addresses are refused, never reactivated) and `pn/suppression-check` (administrator only; check whether an address is on the suppression list and why).
* **REST + OpenAPI**: the same operations under the shared `pn/v1` namespace - `GET /wp-json/pn/v1/campaign-stats`, `POST /wp-json/pn/v1/subscriber-add`, `POST /wp-json/pn/v1/suppression-check` - plus a suite-wide discovery index at `GET /wp-json/pn/v1/abilities` and an OpenAPI 3.0 document at `GET /wp-json/pn/v1/openapi.json`. When several PN plugins are active, the discovery endpoints list every plugin's abilities exactly once.
* **Signed outgoing webhooks**: `subscriber.unsubscribed` and `email.bounced` events are POSTed as versioned JSON (`{version, event, site, timestamp, data}`) to the URL configured in MailPN > AI integrations, signed with HMAC SHA-256 in the `X-PN-Signature: sha256=<hex>` header. The secret is stored encrypted, masked in the admin, and excluded from settings export/import. Both URL and secret are required; unsigned deliveries are never sent.
* **AI search / GEO**: a virtual `/llms.txt` summarizes the site, key links and PN Suite capabilities for AI search engines. It can be disabled in MailPN > AI integrations. AI crawlers are not blocked by default; to opt out, block them in robots.txt (for example `User-agent: GPTBot` / `Disallow: /`).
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

// Create or update a dynamic segment programmatically
MAILPN_Phase2::store_segment($segment_id, $name, $match, $conditions); // returns post_id

// Render a single segment condition row
MAILPN_Phase2::render_condition_row($index, $condition); // outputs HTML

// Render one settings section by ID for lazy AJAX loading
MAILPN_Forms::mailpn_render_settings_section($section_id); // outputs HTML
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
* `includes/class-mailpn-ai.php` - AI integrations layer
* `includes/class-mailpn-features.php` - Campaign features (UTM, attribution, A/B)
* `includes/class-mailpn-phase2.php` - Segments, preferences, double opt-in
* `includes/class-mailpn-multichannel.php` - Multichannel notifications
* `includes/class-mailpn-suppression.php` - Suppression list
* `includes/class-mailpn-secrets.php` - Encrypted secrets storage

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

= 1.0.169 =
* Fix: the "Distribution" row of the pre-send review now shows decoded characters (for example an en dash) in the product, category or segment name, instead of the literal HTML entity (such as "&#8211;").

= 1.0.168 =
* Fix: in the block editor, the pre-send review popup (and the "Simulate send" view) now opens above its overlay and centred, instead of dimmed underneath it over the meta boxes. The popup markup is printed inside the "Send" meta box, whose container trapped the fixed-position popup in a stacking context; the popup is now moved to the page body when the review opens, as the success and error popups already do.
* Enhancement: the review summary is easier to read — the recipients list sits in a soft box with its own scroll, the detail rows are separated with aligned labels, and the loading row (spinner and text) is centred horizontally.

= 1.0.167 =
* Fix: the redirect from the retired "Campaign features" page URL to its section in MailPN Settings now also runs on the wp_admin_page_not_found action, so it works on WordPress 7.2 and later, where unknown admin pages die with a 404 before admin_init fires.

= 1.0.166 =
* Enhancement: "Campaign features" is now a section of MailPN Settings instead of a standalone dashboard page. It keeps the same content and storage: the global UTM and WooCommerce attribution settings (same options, same validation, now saved with the settings form), plus the revenue-by-campaign report and the A/B subject tests list as read-only listings in the same section. The retired page URL (admin.php?page=mailpn_campaign_features) redirects to the new section, and the "Global UTM and attribution settings" link in the campaign editor points to it.

= 1.0.165 =
* Fix: campaigns saved with the retired "WooCommerce product buyers" type (up to 1.0.163) now open in the editor with a valid type and their audience presented in the new form (distribution "Users who bought a product" with the stored product preselected), instead of an invalid type and an empty distribution that a save could have lost. Stored data is not rewritten by opening the editor, and sending keeps resolving the buyers exactly as before.
* Fix: the "Send the email" rename of the publish action now also reaches the block editor (its publish button is rendered in JavaScript and is relabelled there) and the classic editor's context-translated button label.
* Fix: the pre-send review popup prints the Reply-To as the bare sender address, without a possible stray angle bracket.
* Enhancement: the "Campaign features: UTM & A/B subject test" box in the campaign editor is rendered with the MailPN Forms class like the rest of the plugin (same fields, metas and saving), with a short explanation of the A/B subject test next to Subject B and a direct link to the global UTM and attribution settings.
* Enhancement: new "Simulate send" button next to "Send the email" in the Send box. It opens the same pre-send review with the current (unsaved) form values in simulation mode: no confirm button and a clear note that nothing will be sent, so the audience, timing and details can be checked at any time.
* Fix: legacy "WooCommerce product buyers" campaigns showed the status and testing block of Campaign details twice. The type had been added to the first status block's list but not to the fallback block's exclusion list, so both rendered; the fallback no longer renders for that type.

= 1.0.164 =
* Enhancement: WooCommerce buyers are now a recipient (distribution) choice, not an email type. The campaign editor offers "Users who bought a product" and "Users who bought from a category" distributions while WooCommerce is active, resolved with the dynamic segment engine and the usual suppression rules. Only registered users are reached (guest checkouts without an account are not included). The "WooCommerce product buyers" email type is retired: it is no longer offered, and campaigns that still store it keep sending exactly as before through a legacy resolution branch.
* Enhancement: segments can now be created without leaving the campaign editor. With the "Dynamic segment" distribution, a collapsible "Create new segment" block reuses the Segments page builder (name, match all/any, conditions, live subscriber count) and saves through a new AJAX endpoint with the same capability; the new segment is added to the dropdown and selected in place.
* Enhancement: pre-send review. Publishing a campaign (or the new "Send the email" button at the end of the editor) first shows a summary popup with the recipients (count and list, first 100), the effective send moment for the campaign type and settings, and the send details (subject, from, reply to, type, distribution, channel, template). Nothing is sent until you confirm, and confirming runs the normal save + publish + send flow. In the classic editor the publish button itself is renamed to "Send the email" for campaigns.
* Enhancement: new "Notification channels" section in MailPN Settings. It edits the same data the suite multichannel sender reads (the shared pn_suite_integrations option and the test-mode mirror): channel switches, test mode, the MailPN sending extras (Telegram default chat, WhatsApp template, SMS endpoint) and, while UsersPN is not active, the fallback credentials (encrypted, masked, never exported). While UsersPN manages the suite integrations, the section shows their status with a link instead of a second editor. Per-user preferences and destinations stay in UsersPN.

= 1.0.163 =
* Fix: the "Content shortcodes" box in the campaign editor rendered empty. The help block kept its own collapsed design inside the box, and its "Shortcodes" toggle link was not reliably clickable there, so the list stayed hidden even though it was in the page. The box now prints the expanded variant of the block (mailpn_shortcodes_help_html() accepts an $expanded parameter): the three shortcodes and their copy buttons are always visible, with no own toggle, and the WordPress meta box handle does the collapsing. Other uses of the block without arguments keep the collapsed design.

= 1.0.162 =
* Enhancement: new "WooCommerce product buyers" email type (only offered while WooCommerce is active). A product selector appears in the campaign editor while the type is chosen, and the campaign is sent once to everyone who bought that product: registered customers and guest checkouts, deduplicated by email, always excluding unsubscribed and suppressed addresses.
* Enhancement: the content shortcodes help ([user-name], [post-name], [new-contents]) no longer sits inside the Campaign details settings box. Those shortcodes are only replaced inside the campaign content, so the help now has its own "Content shortcodes" box next to the content editor.

= 1.0.161 =
* Enhancement: the MailPN abilities now declare MCP metadata (meta.mcp.public, type tool), so the official WordPress MCP Adapter exposes them on its default server when AI integrations are enabled. Execution still requires the same capabilities as before.

= 1.0.157 =
* Fix: the settings page died with a critical error (memory exhausted) on sites with tens of thousands of users. The User Roles selector loaded every full user object, with all its meta, just to print names and emails and to filter by role in PHP. It now resolves role membership with an IDs-only query filtered by role, and loads users with only the columns it prints (ID, display name, email). The rendered selector is identical.

= 1.0.156 =
* Fix: on phone-width screens the settings switches rendered squashed (a 4px line with the knob sticking out). The mobile rule that gives switches a 44px tap area added 10px of vertical padding while the switch height stayed 24px with border-box sizing, so the slider track collapsed to 4px. The switch is now 44px tall in that rule, so the track stays 24px and centred, with the knob centred on it.

= 1.0.155 =
* Fix: Plugin Check fixes: the pagination counters of the fallback table are now passed through absint() before printing, as the checker requires for unescaped output. The printed text is identical.

= 1.0.154 =
* Improvement: the suite button classes (.mailpn-btn, .mailpn-btn-mini, .mailpn-btn-transparent) now pin their essential properties (background, color, font, padding, border, radius, height) with !important in the plugin stylesheet, so themes can no longer restyle them, and they never render a text shadow (text-shadow: none !important).

= 1.0.153 =
* Fix: the plugin text domain is now actually loaded, so the plugin interface is translated again.


= 1.0.152 =
* Improvement: Tutorial navigation buttons (Get Started, Next, Finish Tutorial) are now text-only, with no icons. Icon-only buttons with tooltips are unchanged.
= 1.0.151 =
* Improvement: all loading states now use the official MAILPN_Data::mailpn_loader() loader. The custom table spinner, the import wizard's CSS spinner, the QR scanner spinner, the spinning refresh icon in the statistics popup and every visible "Loading..." text (admin error log, import placeholders, busy buttons) were replaced with the official loader (mini loader on busy buttons); the orphaned spinner CSS was removed.

= 1.0.150 =
* Improvement: all popups are now generated only with the plugin popup class (mailpn-popup + shared mailpn-popup-overlay + MAILPN_Popups API). The Distribution Lists create/edit dialog no longer uses its own custom modal (mailpn-dl-modal overlay/content CSS and JS handlers removed) and opens through MAILPN_Popups like every other MailPN popup; the QR code script no longer builds its own error overlay or references the removed QR modal markup, and the duplicate custom positioning CSS of the resend errors popup was removed (it already used the popup class).

= 1.0.148 =
* Fix: the AI abilities existence check no longer calls wp_get_ability()/wp_get_ability_category() (they trigger a WP_Abilities_Registry::get_registered "Ability not found" _doing_it_wrong notice for abilities that are not registered yet). Only the notice-free wp_has_ability()/wp_has_ability_category() checks are used now.


= 1.0.147 =
* Fix: switch slider knobs are now vertically centred on the track in every variant and switches no longer shrink in flex rows; settings footer icons no longer show a link underline.

= 1.0.146 =
* Fix: notifications sent to Telegram, WhatsApp and SMS no longer show HTML entities literally (for example "&amp;" in the site name or "&euro;" in a price); entities are decoded before the message leaves WordPress.

= 1.0.145 =
* Fix: the welcome tutorial popup now scrolls internally: the step body scrolls inside the box while the header and footer stay fixed (sticky), so the last options and the Finish button are always reachable, also on mobile.

= 1.0.144 =
* Buttons carry text only (no decorative icons); the booking configuration popup is titled Configuration with a plain Save button.


= 1.0.142 =
* Fix: buttons can no longer stretch to giant heights in flex column layouts (landscape phones).

= 1.0.141 =
* Full i18n review (7 languages): fixed plural/context translation lookups, false friends, untranslated strings and informal address forms; regenerated .po/.mo/.l10n.php.

= 1.0.140 =
* Mobile/tablet usability (360/768/1024px, desktop unchanged): tab bars scroll horizontally instead of squeezing tabs, dropdown menus stay inside the viewport, buttons/icon buttons (were 32px), popup close, banner and settings-footer controls reach 44px touch targets, form fields use 16px on phones so iOS Safari does not auto-zoom, email/history/stats tables scroll inside their containers instead of pushing the page sideways, popups keep a tablet margin and go full-screen with dynamic viewport height and safe-area padding on phones, the fixed 800px popup player and 50px recipe padding no longer overflow small screens, muted table text and the outline button variant meet contrast on small screens, and keyboard focus is visible on tabs/buttons. No new strings, no JS or markup changes.

= 1.0.139 =
* New: multichannel suite notifications (MailPN > Notification channels). PN plugins fire the shared pn_notification_event action and MailPN delivers per user preference. Preferences are per channel and per concrete event and are managed in one place only, the UsersPN profile popup/settings (pn_notification_preferences, event defaults from the pn_notification_catalog filter, destinations and consent timestamps in pn_notification_destinations, master switch userspn_notifications); MailPN respects that single source, defers to userspn_notification_allowed() when UsersPN is active and never duplicates its UI. Consent and per-channel unsubscribes are checked again before sending. Channels: email through the existing MailPN sender/template/SMTP flow, Telegram Bot API (bot token + optional default chat ID, per-user chat ID wins), WhatsApp Cloud API (access token, phone number ID, approved template with configurable language and {title}/{body}/{url}/{site_name}/{user_name} parameters, free-form text fallback inside the 24-hour window) and Twilio-compatible SMS (account SID, auth token, from number or Messaging Service SID, configurable endpoint). Provider credentials are read from the existing suite integrations managed in UsersPN settings (userspn_suite_* options, including its channel switches and per-plugin matrix) and are not duplicated in MailPN; the shared pn_suite_integrations option is only the fallback without UsersPN (tokens encrypted enc:v1:, masked, never exported or imported) plus MailPN sending extras (WhatsApp template, SMS endpoint, Telegram default chat, test mode). Delivery uses a WP-Cron queue with up to 5 attempts and backoff (1m/5m/15m/1h, Retry-After honoured); the send log stores destinations only as hashes and provider errors only as codes, and message content is dropped once a row reaches a final status. Test mode logs would-be sends without contacting any provider, email included. Users manage destinations and per-channel consent in the UsersPN profile popup.

= 1.0.138 =
* Performance: the UsersPN profile popup shortcodes only trigger the MailPN front-end bundle for logged-in users (the notifications tab that contains MailPN markup does not exist for anonymous visitors), so anonymous pages no longer download the MailPN CSS/JS.

= 1.0.137 =
* Security: unsigned open-tracking pixels are no longer accepted when no compatibility window is configured (fail closed). Signed pixels and the 30-day window for pre-1.0.121 emails are unchanged.

= 1.0.136 =
* Fix: WordPress Abilities API registration now happens only on the dedicated wp_abilities_api_categories_init / wp_abilities_api_init hooks. The previous 'init' fallback ran before wp_abilities_api_init and triggered "registered too early" notices that could dirty REST JSON responses and, in some setups, prevent the abilities from registering at all. The shared pn-suite category is registered only on wp_abilities_api_categories_init (deduplicated across PN plugins), and registration flags are only set after successful registration. The pn/v1 REST discovery, OpenAPI and llms.txt endpoints are unchanged and keep working without the Abilities API.

= 1.0.135 =
* Performance: MailPN assets (common bundle, admin styles/scripts including wp_enqueue_media, and the selector) now load in wp-admin only on MailPN screens (menu pages, campaign/sending/list/segment post types and the widgets screen) instead of every wp-admin screen. Sites that need them elsewhere can force loading with the mailpn_force_admin_assets filter. The pn/campaign-stats ability/REST response is cached in a transient for 2 minutes by default (filter mailpn_campaign_stats_cache_ttl, 0 disables), so repeated agent polls no longer rerun the totals queries; opens/clicks/sendings can be up to that TTL behind.
* Accessibility/UX: visible keyboard focus on MailPN admin screens, aria-labels on icon-only buttons/links (queue status, copy-shortcode, remove element, popup close, notification mark read/unread), and call-to-action links on the empty Segments and Revenue by campaign states.

= 1.0.134 =
* Translations: complete Italian (it_IT), Portuguese (pt_PT), Catalan (ca), Galician (gl_ES), Asturian (ast) and Basque (eu) translations added, in friendly informal address throughout. Machine-assisted from the Spanish translation; human review recommended, especially for Asturian and Basque.

= 1.0.133 =
* Performance: the common admin/form assets (popups, selector, tooltips, Trumbowyg, Owl Carousel, forms/ajax scripts and the main stylesheet) and the public assets no longer load for every front-end visitor. They now load only on pages containing a MailPN shortcode, block or form (including widgets and page-builder content), on plugin action/notice URLs, and in the Customizer preview; a shortcode/block rendered from a theme or FSE template enqueues them late at render time so existing forms keep working. wp-admin is unchanged. Sites that hardcode a MailPN form in the theme and need the assets in the head can force them with add_filter( 'mailpn_force_front_assets', '__return_true' )

= 1.0.132 =
* Admin menu title harmonised with the PN suite (no PN prefix in the sidebar).
* Spanish (es_ES) translation revised to informal "tú" address throughout.


= 1.0.131 =
- New: "Suite Pro" section at the bottom of the Settings screen (administrators only) describing the optional PN Suite Pro add-on and linking to padresenlanube.com (pricing placeholder); it shows "Pro active" instead when PN Suite Pro is detected. No locked features, no tracking, and this plugin never installs or updates Pro

= 1.0.130 =
- New: dynamic multi-condition segments (MailPN > Segments & preferences) - list/tag/role, opened or clicked within X days, WooCommerce purchase (any/product/category/total spent, optional day window) and MailPN/PN Cookies Manager consent, combined AND/OR with a live subscriber count; only the definition is stored and membership is recalculated at send time; usable as campaign destination via Email distribution = Dynamic segment, always excluding suppressed, unsubscribed and pending addresses; last open/click stamps are backfilled once from existing sending records
- New: preference center - signed Manage email preferences link in every email footer (no login needed, like the one-click unsubscribe), [mailpn-preferences] shortcode or built-in page, optional configured page; subscribers pick lists/topics and frequency (every campaign/weekly/monthly, enforced when queueing), unsubscribe from everything, and every change is audited on the user record with a recent-changes view in admin
- New: double opt-in (off by default, configurable link expiry) for the new [mailpn-subscribe] form shortcode (optional list IDs and name field, nonce + honeypot + rate limits); pending subscribers receive no campaigns or welcome emails, confirmation tokens are signed and expiring and only confirm on POST, and a fresh confirmed opt-in lifts an unsubscribe suppression (never bounce/complaint blocks)
- New: pn_automation_trigger action for mailpn.campaign_opened, mailpn.campaign_clicked and mailpn.subscriber_confirmed (IDs/timestamps only, click URL host+path without query string) for the PN automation engine

= 1.0.129 =
- Compatibility: AI campaign statistics and suppression queries no longer use %i identifier placeholders (WordPress 6.2+); table names come only from $wpdb properties or the validated suppression table name, keeping WordPress 5.3 support with all values still prepared

= 1.0.128 =
- Fix: Distribution Lists no longer fatals with "Class BASEPN_Tables not found" on standalone installs without BasePN; a compatible fallback table component is loaded lazily only when the real BasePN class is missing
- Plugin Check: direct file access guard added to the campaign features (and AI) layer; AI campaign statistics and suppression queries are single prepared statements (%i table names, %s/%d values, nothing interpolated) and the AI settings footer link is escaped with wp_kses
- UX: new Email subject field in the campaign editor (empty keeps using the campaign title); the Campaigns list Subject column shows that real subject (plus subject B when an A/B test is configured), the sender and A/B subject A use it, and Brevo/Mailchimp/MailPoet imports keep the imported subject
- UX: admin naming unified as Campaigns (MailPN > Campaigns, campaign list/editor labels) for mailpn_mail and Sendings for the per-recipient records (mailpn_rec), matching Campaign features and campaign statistics; post type and menu slugs are unchanged

= 1.0.127 =
- PN suite menu block: the plugin menu now sits at position 80.2 so all PN plugins stay consecutive in wp-admin (80.1 Customers Manager, 80.2 MailPN, 80.3 UsersPN, 80.4 Tasks Manager, 80.5 Cookies Manager, 80.6 Learning Manager)
- No external font request: the Material Symbols Outlined icon font is bundled locally (assets/fonts/, Apache License 2.0) instead of loaded from Google Fonts

= 1.0.126 =

- Security / Plugin Check: public form dispatcher no longer starts a PHP session (Site Health) and never stores, logs or returns the submitted user password; password is only unslashed and passed to user creation, and password fields are excluded from the generic form-values map
- Security / Plugin Check: request input is consistently unslashed before sanitization (admin AJAX, public AJAX, record filters/statistics, settings actions, campaign features and AI settings), server variables are sanitized, and form-key descriptors are validated before use
- Security / Plugin Check: debug error_log output is only written when WP_DEBUG is enabled; the development-only devtools loader is removed from the package (.distignore) and the manual load_plugin_textdomain call is dropped in favour of WordPress translation loading
- UX: Subject column added to the Sendings list (record subject, falling back to the record title) and to the Templates list (template title, which is used as the subject, plus subject B when an A/B test is configured); the unused Comments support is removed from mail templates

= 1.0.125 =

- New: automatic UTM parameters on campaign links (MailPN > Campaign features) - configurable utm_source/utm_medium, utm_campaign from the campaign title slug with per-campaign override, own-site links only or all http(s) links, existing utm_* values preserved, unsubscribe/view-in-browser links untouched and UTM inside the signed click-tracking destination
- New: WooCommerce revenue attribution - campaign clicks set a signed first-party mailpn_attr cookie (campaign id only, last click wins, configurable window, 30 days by default), checkout stores the campaign on the order (HPOS-safe, classic and block checkout), Revenue by campaign report and campaign note on the order screen; respects PN Cookies Manager analytics/advertising consent when available (auto/always/never setting plus mailpn_attribution_consent filter) and stays inactive without WooCommerce
- New: A/B subject testing for one-time campaigns - subject B, sample percentage, open/click winning metric and wait window in the campaign editor; the sample is split evenly and sent through the normal queue (suppression, unsubscribe and rate limits unchanged), then cron sends the rest with the winning subject, with manual decide/reset and per-variant stats in the editor and a test overview under MailPN > Campaign features

= 1.0.124 =

- New: AI layer (MailPN > AI integrations) - WordPress Abilities pn/campaign-stats, pn/subscriber-add (explicit consent required, suppressed addresses never reactivated) and pn/suppression-check, registered when the Abilities API is available
- New: REST endpoints under the shared pn/v1 namespace reusing the ability callbacks, with suite-wide discovery at /wp-json/pn/v1/abilities and an OpenAPI 3.0 document at /wp-json/pn/v1/openapi.json; authenticate agents with WordPress Application Passwords
- New: signed outgoing webhooks (subscriber.unsubscribed, email.bounced) with HMAC SHA-256 X-PN-Signature header and versioned payload; webhook secret stored encrypted, masked in admin and excluded from settings export/import
- New: virtual /llms.txt for AI search engines (disableable), master "AI integrations" switch, and readme "AI & automation" section

= 1.0.123 =

- Fix: the "Create Distribution List" modal no longer opens by itself when the Distribution Lists page loads and no longer blocks the members "View" button; it can now be closed with Cancel, the new close (X) button, the Escape key or a click on the overlay

= 1.0.122 =

- Rebrand: plugin renamed to "MailPN – Newsletter & Email Marketing" (same slug), admin menu unified in English as MailPN (Settings, Templates, Sendings, Statistics, Imports, Distribution Lists)
- Onboarding: "Replay tutorial" button in the settings footer, labeled footer buttons (Recommended plugins, Import, Export), final tutorial step links to creating your first campaign plus documentation and support, and the tour highlight now stays in sync with the section each step describes (including SMTP)
- Recommended plugins modal now lists the full PN suite (MailPN, PN Customers Manager, UsersPN, PN Tasks Manager, PN Cookies Manager and PN Learning Manager) with correct install/activate/active state
- Empty states now include a call to action (create your first campaign / create a distribution list)
- Sender identity: From name and From email are pre-filled from your site name and admin email when left empty
- Removed the duplicated summary cards above the settings accordion
- Fixed leftover Spanish strings in the design preview and notifications; rewrote the FAQ (it still talked about recipes)
- WordPress.org listing: new title, tags and short description, tested up to WordPress 7.2, screenshot captions added

= 1.0.121 =

- Security: separate nonces per surface (public, user, admin); the legacy shared nonce is only accepted on the public form dispatcher during this transition release
- Security: capability gate on the private AJAX dispatcher (deny by default, manage_options unless an action maps to a narrower capability); capability checks added to the tutorial completion and statistics endpoints
- Security: signed open-tracking pixel; unsigned or wrongly signed pixels no longer mark emails as opened (30-day compatibility window for emails sent before the update)
- Security: view-in-browser links expire 90 days after sending
- Deliverability: RFC 8058 one-click unsubscribe with signed tokens that work logged out; GET shows a confirmation page, POST unsubscribes immediately
- Deliverability: suppression list (hard bounce, complaint, unsubscribe, manual) checked when queueing and before sending; imports no longer reactivate suppressed addresses
- Security: API keys and the SMTP password are excluded from settings export, ignored on import, and encrypted at rest
- Security: ActiveCampaign API URL host is validated before the API key is sent
- Fix: click tracking no longer redirects external campaign links to the homepage

= 1.0.100 =

- Add "View in browser" link in email footer with a unique 32-character token per email, served via REST API endpoint (/mailpn/v1/view/{token}) that renders the stored HTML content and marks the email as opened
- Store view token (mailpn_rec_view_token) in email records for all email types including new user notifications and WooCommerce wrapped emails
- Add Plugin Email Scanner under Mechanics: scans all active plugins for [mailpn-sender] shortcode and mailpn_queue_add() calls, showing plugin name with icon, subject, content type, source file, line number, send type, and expandable code context
- Add Send Test button in scanner results to trigger a test email from each detected send point, resolving subjects and content from source code context when possible
- Add System section grouping show_banner, options_remove, CPT Slugs, Design, and User Roles subsections
- Add Design subsection under System with 8 color pickers (main, background, border, alternative variants, blue, green) and a custom CSS textarea
- Inject design color variables from plugin options into :root CSS custom properties via wp_add_inline_style
- Inject custom CSS from settings via wp_add_inline_style
- Add show_banner setting with close button on the settings page banner image, persisted via AJAX with confirmation dialog, loader overlay, and fade-out animation
- Fix form builder option value retrieval: change loose comparison ($option != '') to strict ($option !== false) so empty-string values from unchecked checkboxes are preserved instead of reverting to the default
- Fix popup background from transparent to white (#ffffff) for proper content visibility
- Remove max-height: 100% from mobile popup content to prevent layout clipping
- Rename MILLA_Popups references to MAILPN_Popups in front-end AJAX handler
- Change user role management buttons from solid style to transparent style (mailpn-btn-transparent)

= 1.0.90 =

- Replace hardcoded CSS values in the email template with token placeholders for reliable design setting injection
- Inject email template CSS into a style tag in the HTML head instead of using wp_add_inline_style
- Add time window enforcement for email templates: skip sending before start date or after end date
- Enforce time window in queue processing: hold templates until their start date, expire and remove templates past their end date
- Show scheduled start time in the queue status popup for templates with a future time window, with a separate Scheduled section
- Add mailpn_build_mail_diagnostic() with detailed send failure diagnostics: SMTP config, sendmail_path, and sender email checks
- Replace generic SMTP error messages with dynamic diagnostic output in test email and send handlers
- Store skip reasons when an email is not sent, for AJAX handler access
- Reorder send condition to validate recipient email address before checking USERSPN notification status
- Add auto-delete old mail records: daily cron removes mailpn_rec posts older than configurable days (min 30, default 365), up to 500 per run
- Add mailpn_auto_delete_records and mailpn_auto_delete_records_days settings under Mechanics
- Remove all mailpn_cron_debug_log get_option/update_option calls, eliminating unbounded option growth and excessive database writes
- Add device frame to design live preview: desktop frame with traffic light dots, mobile frame with notch bar, animated transitions between modes
- Move preview mode buttons above the preview panel
- Move mailpn_max_width and mailpn_links_color settings from general to design section, add description and placeholder to mailpn_max_width
- Update default design values: mobile font size 16 to 14, H1 26 to 22, H2 22 to 18, H3 20 to 16, line height 1.6 to 1.4, button background #ffffff to #2271b1
- Fall back to links color for button background when empty or white, preventing invisible buttons
- Lower minimum values for font size and heading size range inputs
- Fix Gutenberg button color extraction using negative lookbehind regex to avoid matching color inside background-color
- Merge custom Gutenberg button styles by replacing matching properties instead of appending
- Add responsive improvements to email template: img max-width, td word-wrap, !important on media queries, header/footer image max-width, viewport initial-scale, content cell padding
- Remove hardcoded width attribute from main email table, use CSS max-width only
- Remove decorative borders from email header and footer
- Add link color rule to email template CSS
- Add scheduled_for i18n string
- Remove CSS rule hiding #header/#footer in .mailpn-body context

= 1.0.85 =

- Add complete email design customization system with live preview: font family (8 web-safe fonts), desktop and mobile font sizes, heading sizes (H1/H2/H3), line height, background color, text color, button colors, button border radius, header and footer colors
- Add desktop and mobile toggle in the email design live preview panel
- Apply all design settings as inline styles to every email type including WordPress native emails, WooCommerce emails, and custom templates
- Add email subtitle meta field (mailpn_subtitle) rendered as an H2 below the subject line in email templates
- Convert WordPress Gutenberg button blocks (wp-block-button, wp-element-button) to inline-styled email-safe buttons preserving custom colors
- Add optional WooCommerce email wrapping with the MailPN template (mailpn_wc_emails_wrapper setting), detecting WC emails by X-Mailer header and body markers
- Inject custom link color and max-width into WooCommerce email CSS via woocommerce_email_styles filter
- Add wp_mail exception filter that applies domain and address exclusion rules to ALL WordPress emails, not just MailPN-sent ones, supporting multiple recipients and Name <email> format
- Centralize exception checking into a single static method MAILPN_Mailing::mailpn_is_email_address_excepted() with case-insensitive matching
- Add consecutive errors auto-pause system with configurable limit (mailpn_consecutive_errors_limit, default 10), automatic queue pause, and admin notification email with template name and error count
- Distinguish between 'skipped' emails (validation issues like unpublished templates, domain exceptions) and actual send failures so skipped emails do not increment the consecutive errors counter
- Add queue status floating button visible to administrators when emails are pending, showing send/pause icon and pending email count
- Add global queue status popup with active/paused status and reason, templates in queue with pending counts, next batch preview with estimated send times per user, daily limit progress with remaining quota, and rollover detection for next day
- Add AJAX endpoint to remove a specific user from a specific template queue
- Add AJAX endpoints to pause and resume the email queue manually
- Add estimated completion time calculation for queue processing showing cycles needed, minutes remaining, and human-readable time format
- Add error list AJAX endpoint returning both validation errors and actual send failures with pagination support
- Add error details AJAX endpoint with full error information: error message, recipient email, subject, sent datetime, headers, server IP, user info, and template info
- Add single email retry AJAX endpoint that re-queues the user at front of queue and deletes the error record
- Display exact error count with singular/plural formatting (e.g. "3 errors occurred during sending") instead of generic messages
- Add "View Details" and "Retry" action links to error records in the records list
- Refactor resend errors to collect users from both mailpn_error option and rec error records, deduplicate, skip users who already received the email successfully, delete error records, clear counters, and resume the queue if error-paused
- Add deliverability analysis tool checking SPF, DKIM (5 common selectors), DMARC, MX records, SMTP config, From email, open tracking, List-Unsubscribe, and text/plain version, returning a 0-100 deliverability score with per-check status and fix suggestions
- Add email header analysis tool that parses pasted email headers for SPF, DKIM, and DMARC results and spam flags
- Add external service test email sender for use with mail-tester.com including site info, SMTP status, and date
- Add user notification management section in settings: search users by login, email, or display name, toggle notification status, view per-user sending statistics with total sent, opened, clicked, last sent and opened dates, and detailed per-record history
- Add 5-step interactive tutorial onboarding system shown on first settings visit (Welcome, Email Contents, Email Design, SMTP Configuration, Finish) with progress bar, skip/back/next navigation, animated spotlight effect, and section highlighting
- Store tutorial completion as 'completed' or 'skipped' string instead of boolean for better state tracking
- Add email error logging to wp-content/mailpn-email-errors.log with timestamp, recipient, type, subject, error message, SMTP config, and server info
- Add error log viewer AJAX endpoint returning last N lines plus error statistics, and clear log functionality
- Add email error stats method (MAILPN_Debug::get_email_error_stats) returning file existence, total error count, file size, and last error timestamp
- Send detailed error diagnostics to admin via email when mailpn_errors_to_admin is enabled, including SMTP config, PHP version, WordPress version, and server info
- Add open tracking toggle setting (mailpn_open_tracking) with spam score warning; tracking pixel only rendered when enabled
- Remove inline JavaScript (onload/onerror attributes) from tracking pixel to improve spam scores
- Conditionally show the "Opened" column in records list only when open or click tracking is enabled
- Add generic List-Unsubscribe header (URL + mailto dual format) for direct email addresses without requiring UsersPN
- Add daily rate counter reset in cron job tracking last reset date, also auto-reset at start of queue processing if day boundary crossed
- Add daily rate calculation display below the rate limit setting showing theoretical maximum emails per day (rate * 6 hours * 24)
- Prevent sending of draft (non-published) email templates in mailpn_sender_run, mailpn_queue_add, and mailpn_get_users_for_mail with debug logging
- Fix HTML email detection in wp_mail wrapper: only skip emails already wrapped by MailPN (mailpn-table-main marker), detect HTML content via Content-Type header, document structure tags, and common block-level HTML tags
- Skip htmlspecialchars() escaping for content that is already HTML, preserving tags from third-party plugins (e.g. Master Study LMS)
- Extract only the body content from full HTML documents before wrapping with the MailPN template, stripping head section
- Remove SMTP auth credential empty check that silently disabled SMTP, now lets PHPMailer report the actual authentication error
- Fix popup wrapper from width 100% to width fit-content so it matches the content box instead of spanning the full viewport
- Add max-width 90vw to popup wrapper preventing overflow on small screens
- Remove background-color from popup wrapper so the dark overlay behind it is visible
- Add default max-width 750px to popup content for popups without a size class
- Split popup size class rules so the popup wrapper gets an explicit width and popup content keeps its max-width separately (small 300px, medium 750px, large 1400px, full 100%)
- Fix close button detection checking both mailpn-popup-close and mailpn-popup-close-wrapper preventing duplicate close buttons
- Move dynamically created close button inside mailpn-popup-content for correct positioning relative to the visible content box
- Increase popup z-index to 1000000/1000011 and enhance box shadow for better visibility
- Add recipient column to dashboard emails table showing user ID with edit link, full name, and email with mailto link
- Change open tracking meta key from _mailpn_opened to mailpn_rec_opened with opened-at date display
- Add mobile-scrollable wrapper to dashboard table for responsive overflow handling
- Expand test email content to comprehensive design verification with H1, H2, H3 headings, bold and italic text, links, feature list, styled CTA button, and small text
- Add pre-send SMTP configuration validation in test emails checking host, port, auth credentials, or sendmail/mail availability
- Capture PHPMailer errors via custom error handler with multi-layered error diagnosis and proper error handler restoration
- Add welcome email scheduled sends display showing users with pending emails, scheduled date, human-readable time remaining, and pending registrations filtered by distribution rules
- Add full status cards for event-triggered email types with active/draft indicator, send count, last sent date, history link, and test email button
- Enhance queue pause display with structured card showing pause reason (consecutive errors or daily limit), diagnostic message, and action buttons (View Queue Details, Resume Queue)
- Move hundreds of inline style attributes to CSS classes across all PHP templates for cleaner markup and easier maintenance
- Add file upload input support in forms with native HTML file input element and accept attribute
- Add section label type (section: 'label') rendering a colored banner with customizable section_color (default purple #7c3aed)
- Add colored collapsible section headers with CSS variable --mailpn-section-color for themed sections
- Fix button input width to use full width layout like submit inputs instead of the 40/60 label/field split
- Add consistent bottom margin (mailpn-mb-10) to all form input wrappers
- Add accept attribute support on default input elements for file type restrictions
- Fix file inputs not outputting invalid value attribute (not allowed on file inputs per HTML spec)
- Rename admin submenu labels: "Email Templates" to "Templates" and "Emails sent" to "Sendings"
- Expand MAILPN_KSES allowed HTML to include button element with id, class, type, disabled, and data-mailpn attributes
- Add approximately 88 new localized strings covering queue management, error display, deliverability checks, statistics, header analysis, and error log viewer
- Apply corporate color (mailpn_links_color) to the click count link in the email records list
- Add mailpn_attachments_paths attribute to the mailpn-sender shortcode allowing external plugins to pass file attachments as array, serialized string, or comma-separated paths
- Fix SMTP credential fields autocomplete to use autocomplete="off" preventing browser autofill
- Fix typo "10 mimutes" corrected to "10 minutes" in settings description
- Add mailpn-popup-size-medium class to the global queue status popup for consistent sizing
- Add mailpn_content_filters and mailpn_mail_types filters for external plugin integration

= 1.0.32 =

**Email Deliverability Enhancements:**
* Added optional "Enable open tracking" setting with JavaScript warning for better spam score control
* Removed all inline JavaScript from tracking pixels to improve Mail-Tester scores
* Enhanced List-Unsubscribe header implementation to work with ALL emails (not just UsersPN users)
* Implemented dual-format List-Unsubscribe headers (URL + mailto) for maximum email client compatibility
* Added List-Unsubscribe-Post header support for one-click unsubscribe (Gmail/Yahoo compliance)
* Expanded deliverability checker from 6 to 9 comprehensive checks
* New check: Email JavaScript detection (warns when open tracking is enabled, -10 points)
* New check: List-Unsubscribe header validation (confirms proper configuration)
* New check: Text/plain version recommendation (warns about missing plain text alternative, -5 points)
* Mail-Tester optimization - achieve 10/10 scores when open tracking is disabled and proper DNS records are configured
* Improved dashboard with deliverability status indicators and recommendations
* Enhanced localization with Spanish translations for all new deliverability features

= 1.0.1 =

Update version to 1.0.1 and reflect changes in README
Update plugin requirements and refactor function names for consistency
Add test email functionality and refactor sanitization methods
Update README and enhance AJAX handling in mailpn
Add popup functionality and related styles
Remove fancyBox assets and enhance AJAX nonce verification
Refactor AJAX handling and improve plugin initialization
Refactor post insertion methods for consistency
Refactor post insertion methods for consistency
Enhance email tracking and popup functionality
Update version and enhance plugin structure
Enhance security and improve code readability
Revert version number to 1.0.0 and remove outdated screenshots
Remove mailpn.zip and enhance email exception handling
Refactor post handling and enhance email exception logic
Enhance popup styling and functionality
Refactor email handling and enhance SMTP configuration
Implement delayed welcome email functionality and enhance email processing
Remove deprecated debug scripts and cron status check files
Refactor role capabilities and enhance post type registration


= 1.0.0 =

Hello mailing world!


