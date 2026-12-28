<?php
/**
 * Click tracking functionality.
 *
 * This class handles the click tracking functionality for email links.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */

class MAILPN_Click_Tracking {
    /**
     * Generate HMAC token for tracking URL verification.
     *
     * @param int    $mail_id The mail ID.
     * @param int    $user_id The user ID.
     * @param string $url     The original URL.
     * @return string HMAC token.
     */
    public static function generate_tracking_token($mail_id, $user_id, $url) {
        return wp_hash($mail_id . '|' . $user_id . '|' . $url);
    }

    /**
     * Track a click on a link
     *
     * @param int $mail_id The ID of the email
     * @param int $user_id The ID of the user who clicked
     * @param string $original_url The original URL that was clicked
     * @return bool Whether the click was successfully tracked
     */
    public static function track_click($mail_id, $user_id, $original_url) {
        // Find the mail record post
        $args = [
            'post_type' => 'mailpn_rec',
            'posts_per_page' => 1,
            'meta_query' => [
                'relation' => 'AND',
                [
                    'key' => 'mailpn_rec_mail_id',
                    'value' => $mail_id
                ],
                [
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id
                ]
            ],
            'orderby' => 'date',
            'order' => 'DESC'
        ];
        
        $query = new WP_Query($args);
        
        if (!$query->have_posts()) {
            return false;
        }
        
        $record_id = $query->posts[0]->ID;
        
        // Get existing clicks or initialize new array
        $clicks = get_post_meta($record_id, 'mailpn_rec_clicks', true);
        if (!is_array($clicks)) {
            $clicks = [];
        }
        
        // Add new click (sanitize all stored data)
        $click = [
            'url' => esc_url_raw($original_url),
            'clicked_at' => current_time('mysql'),
            'ip_address' => self::get_client_ip(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : ''
        ];
        $clicks[] = $click;

        // A click is proof the email was opened: nobody clicks a link in
        // an email they never opened. When the open pixel never fired --
        // open tracking off at send time, images blocked in the mail
        // client, or the pixel request lost -- the click must still carry
        // its open, otherwise the statistics show clicks with zero opens
        // (seen live on PN campaign 19449: 3 clicks, 0 opens, because the
        // sent HTML carried tracking links but no pixel). Mark the record
        // opened at the click time and fire the same open hook the pixel
        // path fires, so automations see the open exactly once.
        if (!get_post_meta($record_id, 'mailpn_rec_opened', true)) {
            update_post_meta($record_id, 'mailpn_rec_opened', true);
            if (!get_post_meta($record_id, 'mailpn_rec_opened_at', true)) {
                update_post_meta($record_id, 'mailpn_rec_opened_at', $click['clicked_at']);
            }
            update_post_meta($record_id, '_mailpn_opened_from_click', '1');
            if (class_exists('MAILPN_Phase2')) {
                MAILPN_Phase2::on_open(intval($user_id), intval($mail_id), $record_id);
            }
        }

        // Update meta
        $result = update_post_meta($record_id, 'mailpn_rec_clicks', $clicks);

        // Also write the click to the tracking table. The dashboard
        // reads its click statistics from this table, and no code path
        // populated it before 1.0.207, so the dashboard always showed
        // zero clicks even though clicks were recorded in post meta.
        self::record_click_row($mail_id, $user_id, $click);

        return $result;
    }

    /**
     * Create the click tracking table when it does not exist yet.
     *
     * The schema matches the table long present in production
     * (mail_id / user_id / original_url), which the dashboard
     * queries were aligned to in 1.0.207.
     */
    private static function ensure_click_table() {
        global $wpdb;
        static $ensured = false;
        if ($ensured) {
            return $wpdb->prefix . 'mailpn_click_tracking';
        }
        $ensured = true;
        $table = $wpdb->prefix . 'mailpn_click_tracking';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            $charset = $wpdb->get_charset_collate();
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta("CREATE TABLE {$table} (
                id bigint(20) NOT NULL AUTO_INCREMENT,
                mail_id bigint(20) NOT NULL,
                user_id bigint(20) NOT NULL,
                original_url text NOT NULL,
                clicked_at datetime NOT NULL,
                ip_address varchar(45) NOT NULL DEFAULT '',
                user_agent text,
                PRIMARY KEY (id),
                KEY mail_id (mail_id),
                KEY clicked_at (clicked_at)
            ) {$charset};");
        }
        return $table;
    }

    /**
     * Insert one click row into the tracking table.
     *
     * @param int   $mail_id The ID of the email.
     * @param int   $user_id The ID of the user who clicked.
     * @param array $click   Click data (url, clicked_at, ip_address, user_agent).
     */
    private static function record_click_row($mail_id, $user_id, $click) {
        global $wpdb;
        $table = self::ensure_click_table();
        $wpdb->insert($table, [
            'mail_id' => intval($mail_id),
            'user_id' => intval($user_id),
            'original_url' => $click['url'],
            'clicked_at' => $click['clicked_at'],
            'ip_address' => $click['ip_address'],
            'user_agent' => $click['user_agent'],
        ]);
    }

    /**
     * Get click statistics for an email
     *
     * @param int $mail_id The ID of the email
     * @return array Statistics about clicks for this email
     */
    public static function get_click_stats($mail_id) {
        $args = [
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'mailpn_rec_mail_id',
                    'value' => $mail_id
                ]
            ]
        ];
        
        $query = new WP_Query($args);
        $total_clicks = 0;
        $unique_users = [];
        $clicks_by_url = [];
        
        if ($query->have_posts()) {
            foreach ($query->posts as $record) {
                $clicks = get_post_meta($record->ID, 'mailpn_rec_clicks', true);
                if (!is_array($clicks)) {
                    continue;
                }
                
                $user_id = get_post_meta($record->ID, 'mailpn_rec_to', true);
                $unique_users[$user_id] = true;
                
                foreach ($clicks as $click) {
                    $total_clicks++;
                    
                    if (!isset($clicks_by_url[$click['url']])) {
                        $clicks_by_url[$click['url']] = 0;
                    }
                    $clicks_by_url[$click['url']]++;
                }
            }
        }
        
        // Convert clicks_by_url to objects for consistency
        $clicks_by_url_objects = [];
        foreach ($clicks_by_url as $url => $count) {
            $clicks_by_url_objects[] = (object)[
                'original_url' => $url,
                'click_count' => $count
            ];
        }
        
        // Sort by click count descending
        usort($clicks_by_url_objects, function($a, $b) {
            return $b->click_count - $a->click_count;
        });
        
        return [
            'total_clicks' => $total_clicks,
            'unique_clicks' => count($unique_users),
            'clicks_by_url' => $clicks_by_url_objects
        ];
    }

    /**
     * Replace links in email content with tracking links
     *
     * @param string $content The email content
     * @param int $mail_id The ID of the email
     * @param int $user_id The ID of the recipient
     * @return string Modified content with tracking links
     */
    public static function replace_links($content, $mail_id, $user_id) {
        $pattern = '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i';
        
        return preg_replace_callback($pattern, function($matches) use ($mail_id, $user_id) {
            $original_url = $matches[1];
            
            // Skip if it's already a tracking link or a mailto: link
            if (strpos($original_url, 'mailpn-track') !== false || strpos($original_url, 'mailto:') === 0) {
                return $matches[0];
            }

            // Create tracking URL with HMAC token
            $token = self::generate_tracking_token($mail_id, $user_id, $original_url);
            $tracking_url = add_query_arg([
                'mailpn-track' => 1,
                'mail_id' => $mail_id,
                'user_id' => $user_id,
                'url' => urlencode($original_url),
                'token' => $token
            ], home_url('/'));

            // Replace the original URL with the tracking URL
            return str_replace($original_url, $tracking_url, $matches[0]);
        }, $content);
    }

    /**
     * Get client IP address
     *
     * @return string Client IP address
     */
    private static function get_client_ip() {
        $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
    }
} 