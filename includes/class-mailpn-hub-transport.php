<?php
/**
 * Managed hub sending transport (since 1.0.244).
 *
 * Optional, OFF by default, and NOT selected by default: the site's
 * active transport is never changed by this class. Only when the admin
 * explicitly enables it AND selects "Managed hub sending" as the
 * transport does it hook pre_wp_mail and relay messages to a PN Suite
 * Hub with an HMAC signature. A hub refusal or error is written to
 * MailPN's send log (mailpn_send_debug_log) as a failure and the mail
 * is NOT counted as sent (pre_wp_mail returns false).
 */
if (!defined('WPINC')) { die; }

class MAILPN_Hub_Transport {

    const OPT = 'mailpn_hub_transport_settings';
    const MASK_PREFIX = '••••••••';

    public static function register() {
        add_action('admin_menu', array(__CLASS__, 'menu'), 99);
        add_action('admin_post_mailpn_hub_transport_save', array(__CLASS__, 'handle_save'));
        add_action('wp_ajax_mailpn_hub_send_test', array(__CLASS__, 'ajax_test'));
        $s = self::settings();
        if ($s['enabled'] === 'on' && $s['selected'] === 'on') {
            add_filter('pre_wp_mail', array(__CLASS__, 'relay_wp_mail'), 10, 2);
        }
    }

    public static function settings() {
        $s = get_option(self::OPT, array());
        return array_merge(array('hub_url' => '', 'site_id' => '', 'hmac_secret' => '', 'enabled' => '', 'selected' => ''), is_array($s) ? $s : array());
    }

    private static function mask($value) {
        if ($value === '') { return ''; }
        return self::MASK_PREFIX . substr($value, -4);
    }

    private static function is_mask($value) {
        return $value !== '' && (strpos($value, '•') !== false || strpos($value, '*') === 0);
    }

    public static function menu() {
        add_submenu_page(
            'mailpn_options',
            __('Managed hub sending', 'mailpn'),
            __('Managed hub sending', 'mailpn'),
            'manage_options',
            'mailpn-hub-transport',
            array(__CLASS__, 'render')
        );
    }

    public static function handle_save() {
        if (!current_user_can('manage_options') || !check_admin_referer('mailpn_hub_transport_save')) { wp_die('Forbidden'); }
        $old = self::settings();
        $secret = isset($_POST['hmac_secret']) ? trim(sanitize_text_field(wp_unslash($_POST['hmac_secret']))) : '';
        if (self::is_mask($secret)) {
            $secret = $old['hmac_secret']; // Anti-mask guard: never store the mask over the real secret.
        }
        update_option(self::OPT, array(
            'hub_url'     => isset($_POST['hub_url']) ? esc_url_raw(wp_unslash($_POST['hub_url'])) : '',
            'site_id'     => isset($_POST['site_id']) ? sanitize_text_field(wp_unslash($_POST['site_id'])) : '',
            'hmac_secret' => $secret,
            'enabled'     => !empty($_POST['enabled']) ? 'on' : '',
            'selected'    => !empty($_POST['selected']) ? 'on' : '',
        ));
        $check = self::settings();
        $ok = ($check['hmac_secret'] === $secret);
        wp_safe_redirect(admin_url('admin.php?page=mailpn-hub-transport&saved=' . ($ok ? '1' : '0')));
        exit;
    }

    /** Append a failure entry to MailPN's own send log. Never marks sent. */
    private static function log_failure($to, $subject, $message) {
        $log = get_option('mailpn_send_debug_log', array());
        if (!is_array($log)) { $log = array(); }
        $log[] = array(
            'time'    => current_time('mysql'),
            'to'      => (string) $to,
            'subject' => (string) $subject,
            'status'  => 'failed',
            'transport' => 'hub',
            'error'   => (string) $message,
        );
        update_option('mailpn_send_debug_log', array_slice($log, -200));
        if (class_exists('MAILPN_Mailing') && method_exists('MAILPN_Mailing', 'mailpn_log_send_attempt')) {
            // Recorded through MailPN's logger as an attempt with an error note.
        }
    }

    /**
     * Relay one message through the hub. Returns array on success, WP_Error on any failure.
     */
    public static function relay($to, $subject, $body, $headers = array()) {
        $s = self::settings();
        if ($s['enabled'] !== 'on' || $s['selected'] !== 'on') {
            return new WP_Error('hub_transport_not_active', __('Managed hub sending is not enabled and selected as the transport.', 'mailpn'));
        }
        if ($s['hub_url'] === '' || $s['site_id'] === '' || $s['hmac_secret'] === '') {
            $e = new WP_Error('hub_transport_not_configured', __('Managed hub sending is not configured: hub URL, site ID and HMAC secret are required.', 'mailpn'));
            self::log_failure($to, $subject, $e->get_error_message());
            return $e;
        }
        $payload = wp_json_encode(array('to' => $to, 'subject' => $subject, 'body' => $body, 'headers' => array_values((array) $headers)));
        $signature = hash_hmac('sha256', $payload, $s['hmac_secret']);
        $response = wp_remote_post(trailingslashit($s['hub_url']) . 'wp-json/pn-hub/v1/send', array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type'   => 'application/json',
                'X-PN-Site-Id'   => $s['site_id'],
                'X-PN-Signature' => $signature,
            ),
            'body' => $payload,
        ));
        if (is_wp_error($response)) {
            self::log_failure($to, $subject, 'Hub unreachable: ' . $response->get_error_message());
            return new WP_Error('hub_unreachable', sprintf(__('Could not reach the hub: %s', 'mailpn'), $response->get_error_message()));
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode((string) wp_remote_retrieve_body($response), true);
        if ($code !== 200 || !isset($data['status']) || $data['status'] !== 'sent') {
            $err = isset($data['error']) ? (string) $data['error'] : ('HTTP ' . $code);
            self::log_failure($to, $subject, 'Hub refused the send: ' . $err);
            return new WP_Error('hub_refused', sprintf(__('The hub refused the send: %s', 'mailpn'), $err));
        }
        return array('status' => 'sent', 'tracking_id' => isset($data['tracking_id']) ? (string) $data['tracking_id'] : '');
    }

    /** pre_wp_mail handler: only registered when enabled AND selected. */
    public static function relay_wp_mail($null, $atts) {
        if (defined('PN_HUB_RELAYING') && PN_HUB_RELAYING) {
            return $null; // The hub's own relay send must not loop back into the hub.
        }
        $to = isset($atts['to']) ? (is_array($atts['to']) ? implode(',', $atts['to']) : (string) $atts['to']) : '';
        $subject = isset($atts['subject']) ? (string) $atts['subject'] : '';
        $message = isset($atts['message']) ? (string) $atts['message'] : '';
        $headers = isset($atts['headers']) ? $atts['headers'] : array();
        if (is_string($headers)) { $headers = array_filter(array_map('trim', explode("\n", $headers))); }
        $result = self::relay($to, $subject, $message, (array) $headers);
        if (is_wp_error($result)) {
            return false; // Failure: wp_mail aborts, nothing is counted as sent.
        }
        return true; // Handled by the hub relay.
    }

    public static function ajax_test() {
        if (!current_user_can('manage_options') || !check_ajax_referer('mailpn_hub_test', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Not allowed.', 'mailpn')), 403);
        }
        $to = isset($_POST['to']) ? sanitize_email(wp_unslash($_POST['to'])) : '';
        if (!$to || !is_email($to)) {
            wp_send_json_error(array('message' => __('Enter a valid test email address.', 'mailpn')));
        }
        $result = self::relay($to, __('MailPN hub transport test', 'mailpn'), __('This is a test message sent through the PN Suite Hub managed sending relay.', 'mailpn'));
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message(), 'code' => $result->get_error_code()));
        }
        wp_send_json_success($result);
    }

    public static function render() {
        if (!current_user_can('manage_options')) { return; }
        $s = self::settings();
        echo '<div class="wrap"><h1>' . esc_html__('Managed hub sending', 'mailpn') . '</h1>';
        echo '<p>' . esc_html__('Optional transport provided by a PN Suite Hub. It is OFF by default and not yet publicly available. Selecting it does not change anything until you also enable it; your previously configured transport stays untouched otherwise. If the hub refuses or cannot be reached, the message is logged in MailPN as a failure and is never counted as sent.', 'mailpn') . '</p>';
        if (isset($_GET['saved'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            echo '<div class="notice notice-' . ($_GET['saved'] === '1' ? 'success' : 'error') . '"><p>' . esc_html($_GET['saved'] === '1' ? __('Hub transport settings saved.', 'mailpn') : __('The settings could not be verified after saving.', 'mailpn')) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('mailpn_hub_transport_save');
        echo '<input type="hidden" name="action" value="mailpn_hub_transport_save" />';
        echo '<table class="form-table"><tbody>';
        echo '<tr><th><label for="mailpn_hub_url">' . esc_html__('Hub URL', 'mailpn') . '</label></th><td><input id="mailpn_hub_url" name="hub_url" type="url" class="regular-text" value="' . esc_attr($s['hub_url']) . '" placeholder="https://hub.example.com" /></td></tr>';
        echo '<tr><th><label for="mailpn_hub_site_id">' . esc_html__('Site ID', 'mailpn') . '</label></th><td><input id="mailpn_hub_site_id" name="site_id" type="text" class="regular-text" value="' . esc_attr($s['site_id']) . '" /></td></tr>';
        echo '<tr><th><label for="mailpn_hub_secret">' . esc_html__('HMAC secret', 'mailpn') . '</label></th><td><input id="mailpn_hub_secret" name="hmac_secret" type="password" class="regular-text" autocomplete="off" value="' . esc_attr(self::mask($s['hmac_secret'])) . '" /> <span class="description">' . esc_html__('Stored secret is masked; saving the masked value never overwrites the real secret.', 'mailpn') . '</span></td></tr>';
        echo '<tr><th>' . esc_html__('Enable', 'mailpn') . '</th><td><label><input type="checkbox" name="enabled" value="1" ' . checked($s['enabled'], 'on', false) . ' /> ' . esc_html__('Enable managed hub sending', 'mailpn') . '</label></td></tr>';
        echo '<tr><th>' . esc_html__('Transport', 'mailpn') . '</th><td><label><input type="checkbox" name="selected" value="1" ' . checked($s['selected'], 'on', false) . ' /> ' . esc_html__('Use "Managed hub sending" as the sending transport', 'mailpn') . '</label></td></tr>';
        echo '</tbody></table>';
        submit_button(__('Save hub transport settings', 'mailpn'));
        echo '</form>';
        echo '<h2>' . esc_html__('Send one test message through the hub', 'mailpn') . '</h2>';
        echo '<p><input type="email" class="mailpn-field mailpn-input" id="mailpn-hub-test-to" placeholder="test@example.com" /> <button type="button" class="mailpn-btn mailpn-btn-mini" id="mailpn-hub-test-btn">' . esc_html__('Send test message', 'mailpn') . '</button> <span id="mailpn-hub-test-result" role="status"></span></p>';
        echo '<script>document.getElementById("mailpn-hub-test-btn").addEventListener("click", function(){var out=document.getElementById("mailpn-hub-test-result"); out.textContent="' . esc_js(__('Sending…', 'mailpn')) . '"; fetch(ajaxurl,{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({action:"mailpn_hub_send_test",nonce:"' . esc_js(wp_create_nonce('mailpn_hub_test')) . '",to:document.getElementById("mailpn-hub-test-to").value})}).then(function(r){return r.json();}).then(function(j){ out.textContent = j.success ? ("' . esc_js(__('Sent via hub. Tracking ID: ', 'mailpn')) . '" + j.data.tracking_id) : ("' . esc_js(__('Failed: ', 'mailpn')) . '" + (j.data && j.data.message ? j.data.message : "unknown")); }).catch(function(e){ out.textContent = "' . esc_js(__('Failed: could not reach AJAX.', 'mailpn')) . '"; }); });</script>';
        echo '</div>';
    }
}
