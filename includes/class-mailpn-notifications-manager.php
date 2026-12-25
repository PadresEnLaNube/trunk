<?php
/**
 * Notifications Manager.
 *
 * This class handles email notifications functionality for users.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Notifications_Manager {

    /**
     * Display email notifications for the current user
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since    1.0.0
     */
    public function display_notifications($atts = array()) {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            return '<p>' . __('You must be logged in to view notifications.', 'mailpn') . '</p>';
        }

        $current_user_id = get_current_user_id();
        
        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'limit' => 10,
            'show_read' => 'true',
            'show_unread' => 'true',
            'class' => '',
        ), $atts);

        $limit = intval($atts['limit']);
        $show_read = $atts['show_read'] === 'true';
        $show_unread = $atts['show_unread'] === 'true';

        // Build query arguments
        $args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => $limit,
            'meta_query' => array(
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $current_user_id,
                    'compare' => '='
                )
            ),
            'orderby' => 'date',
            'order' => 'DESC'
        );

        // Add read status filter if needed
        if (!$show_read || !$show_unread) {
            $read_status_query = array();
            
            if ($show_read) {
                $read_status_query[] = array(
                    'key' => 'mailpn_rec_read',
                    'value' => '1',
                    'compare' => '='
                );
            }
            
            if ($show_unread) {
                $read_status_query[] = array(
                    'relation' => 'OR',
                    array(
                        'key' => 'mailpn_rec_read',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => 'mailpn_rec_read',
                        'value' => '0',
                        'compare' => '='
                    )
                );
            }
            
            if (!empty($read_status_query)) {
                $args['meta_query'][] = array(
                    'relation' => 'OR',
                    $read_status_query
                );
            }
        }

        $query = new WP_Query($args);
        
        if (!$query->have_posts()) {
            return '<div class="mailpn-notifications-empty ' . esc_attr($atts['class']) . '">
                <p>' . __('No notifications found.', 'mailpn') . '</p>
            </div>';
        }

        ob_start();
        ?>
        <div class="mailpn-notifications-container <?php echo esc_attr($atts['class']); ?>">             
            <div class="mailpn-notifications-list">
                <?php while ($query->have_posts()) : $query->the_post(); ?>
                    <?php
                    $post_id = get_the_ID();
                    $is_read = get_post_meta($post_id, 'mailpn_rec_read', true);
                    $mail_type = get_post_meta($post_id, 'mailpn_rec_type', true);
                    $mail_subject = get_post_meta($post_id, 'mailpn_rec_subject', true);
                    $sent_datetime = get_post_meta($post_id, 'mailpn_rec_sent_datetime', true);
                    $mail_result = get_post_meta($post_id, 'mailpn_rec_mail_result', true);
                    $opened = get_post_meta($post_id, 'mailpn_rec_opened', true);
                    
                    // If the recipient already opened this email, MailPN
                    // open tracking recorded it on this same record
                    // (mailpn_rec_opened): the notification counts as
                    // read. Persist it so the state survives and every
                    // view (list, counter) agrees.
                    if (!$is_read && !empty($opened) && $this->mark_notification_read($post_id, $current_user_id)) {
                        $is_read = '1';
                    }
                    $notification_class = 'mailpn-notification';
                    if ($is_read) {
                        $notification_class .= ' mailpn-notification-read';
                    } else {
                        $notification_class .= ' mailpn-notification-unread';
                    }
                    ?>
                    
                    <div class="<?php echo esc_attr($notification_class); ?>" data-notification-id="<?php echo esc_attr($post_id); ?>">
                        <div class="mailpn-notification-content">
                            <div class="mailpn-notification-header">
                                <div class="mailpn-notification-title">
                                    <h4 class="mailpn-notification-subject expandable-title mailpn-cursor-pointer mailpn-m-0" data-notification-id="<?php echo esc_attr($post_id); ?>">
                                        <?php echo esc_html($mail_subject ?: get_the_title()); ?>
                                    </h4>
                                </div>
                                
                                <div class="mailpn-notification-actions">
                                    <div class="mailpn-tooltip">
                                        <button type="button" class="mailpn-notification-icon-btn expand-content" data-notification-id="<?php echo esc_attr($post_id); ?>" title="<?php echo esc_attr__('View content', 'mailpn'); ?>">
                                            <i class="material-icons-outlined">expand_more</i>
                                        </button>
                                        <span class="mailpn-tooltiptext"><?php esc_html_e('View content', 'mailpn'); ?></span>
                                    </div>
                                    
                                    <?php if (!$is_read): ?>
                                        <div class="mailpn-tooltip">
                                            <button type="button" class="mailpn-notification-icon-btn mark-read" data-notification-id="<?php echo esc_attr($post_id); ?>" title="<?php echo esc_attr__('Mark as read', 'mailpn'); ?>">
                                                <i class="material-icons-outlined">mark_email_read</i>
                                            </button>
                                            <span class="mailpn-tooltiptext"><?php esc_html_e('Mark as read', 'mailpn'); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="mailpn-tooltip">
                                            <button type="button" class="mailpn-notification-icon-btn mark-unread" data-notification-id="<?php echo esc_attr($post_id); ?>" title="<?php echo esc_attr__('Mark as unread', 'mailpn'); ?>">
                                                <i class="material-icons-outlined">mark_email_unread</i>
                                            </button>
                                            <span class="mailpn-tooltiptext"><?php esc_html_e('Mark as unread', 'mailpn'); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="mailpn-notification-body">
                                <div class="mailpn-notification-meta">
                                    <span class="mailpn-notification-date">
                                        <i class="material-icons-outlined">schedule</i>
                                        <?php echo esc_html($this->format_notification_date($sent_datetime ?: get_the_date())); ?>
                                    </span>
                                    
                                    <span class="mailpn-notification-status">
                                        <?php if ($mail_result): ?>
                                            <i class="material-icons-outlined mailpn-color-green">check_circle</i>
                                            <?php esc_html_e('Sent successfully', 'mailpn'); ?>
                                        <?php else: ?>
                                            <i class="material-icons-outlined mailpn-color-red">error</i>
                                            <?php esc_html_e('Failed to send', 'mailpn'); ?>
                                        <?php endif; ?>
                                    </span>
                                    
                                    <?php if ($opened): ?>
                                        <span class="mailpn-notification-opened">
                                            <i class="material-icons-outlined mailpn-color-blue">visibility</i>
                                            <?php esc_html_e('Opened', 'mailpn'); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="mailpn-notification-expanded-content" id="expanded-content-<?php echo esc_attr($post_id); ?>">
                                <div class="mailpn-notification-content-preview mailpn-notification-content-text">
                                    <?php
                                    // Only the message that was sent, as plain
                                    // text: no template header, footer, images
                                    // or buttons (see mailpn_notification_body_text()).
                                    $mail_body_text = $this->mailpn_notification_body_text($post_id);
                                    if ($mail_body_text !== '') {
                                        echo esc_html($mail_body_text);
                                    } else {
                                        echo '<em>' . esc_html__('No content available', 'mailpn') . '</em>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <?php
        
        wp_reset_postdata();
        return ob_get_clean();
    }

    /**
     * Plain-text body of a sent email, for the notifications list.
     *
     * What is stored on a mailpn_rec record (mailpn_rec_content_html,
     * mailpn_rec_content) is the complete email as sent: the MailPN
     * template with its header image, subject heading, social row,
     * legal footer and buttons wrapped around the actual message.
     * Showing that inside the profile popup duplicates the whole email
     * chrome and takes a lot of room, so the list shows only the
     * message itself, as plain text.
     *
     * The message lives in the template's content cell
     * (<td class="mailpn-content"> in MAILPN_Mailing::mailpn_template());
     * that cell is extracted and converted to text with paragraph
     * breaks preserved. Records that do not carry the MailPN template
     * fall back to converting the whole stored HTML to plain text.
     *
     * @param int $post_id mailpn_rec record ID.
     * @return string Plain-text message ('' when nothing is stored).
     * @since    1.0.189
     */
    public function mailpn_notification_body_text($post_id) {
        $mail_content = get_post_meta($post_id, 'mailpn_rec_content_html', true);
        if (empty($mail_content)) {
            $mail_content = get_post_meta($post_id, 'mailpn_rec_content', true);
        }
        if (empty($mail_content)) {
            $record = get_post($post_id);
            $mail_content = $record ? $record->post_content : '';
        }
        if (!is_string($mail_content) || trim($mail_content) === '') {
            return '';
        }
        if (strpos($mail_content, '<') === false) {
            return trim($mail_content);
        }
        $content_html = $this->mailpn_extract_template_content($mail_content);
        if ($content_html === null) {
            $content_html = $mail_content;
        }
        return $this->mailpn_html_to_plain_text($content_html);
    }

    /**
     * Extract the inner HTML of the MailPN template's content cell
     * (<td class="mailpn-content">) from a complete stored email.
     * Nested tables inside the message are balanced by counting
     * <td>/</td> pairs, so a message that contains its own table is
     * not cut short. Returns null when the marker cell is not found.
     *
     * @param string $html Complete stored email HTML.
     * @return string|null Content-cell HTML, or null when not found.
     * @since    1.0.189
     */
    private function mailpn_extract_template_content($html) {
        if (!preg_match('/<td\b[^>]*\bclass\s*=\s*(["\'])[^"\']*\bmailpn-content\b[^"\']*\1[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $start = $matches[0][1] + strlen($matches[0][0]);
        $depth = 1;
        $pos = $start;
        $length = strlen($html);
        while ($pos < $length && preg_match('/<\/?td\b[^>]*>/i', $html, $tag_match, PREG_OFFSET_CAPTURE, $pos)) {
            $tag = $tag_match[0][0];
            $tag_pos = $tag_match[0][1];
            if (preg_match('/^<\/td/i', $tag)) {
                $depth--;
                if ($depth === 0) {
                    return substr($html, $start, $tag_pos - $start);
                }
            } elseif (substr($tag, -2) !== '/>') {
                $depth++;
            }
            $pos = $tag_pos + strlen($tag);
        }
        return null;
    }

    /**
     * Convert HTML to plain text keeping paragraph breaks: block
     * elements become blank lines, <br> and list/table row ends become
     * single line breaks, table cells are space separated, images
     * contribute their alt text, and everything else is stripped.
     *
     * @param string $html HTML fragment or document.
     * @return string Plain text.
     * @since    1.0.189
     */
    private function mailpn_html_to_plain_text($html) {
        $text = (string) $html;
        // Parts that are never message content.
        $text = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1>/is', '', $text);
        // Images keep their alt text, if any; the tag itself goes.
        $text = preg_replace('/<img\b[^>]*\balt\s*=\s*"([^"]*)"[^>]*>/i', ' $1 ', $text);
        $text = preg_replace("/<img\b[^>]*\balt\s*=\s*'([^']*)'[^>]*>/i", ' $1 ', $text);
        $text = preg_replace('/<img\b[^>]*>/i', '', $text);
        // Breaks from the block structure.
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<li\b[^>]*>/i', "\n- ", $text);
        $text = preg_replace('/<\/(p|div|h[1-6]|blockquote|ul|ol|table|section|article)>/i', "\n\n", $text);
        $text = preg_replace('/<\/(li|tr)>/i', "\n", $text);
        $text = preg_replace('/<\/(td|th)>/i', ' ', $text);
        $text = wp_strip_all_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/^[ \t]+|[ \t]+$/m', '', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);
    }

    /**
     * Mark as read every notification of $user_id whose email MailPN
     * open tracking has already recorded as opened.
     *
     * The notification list and the send log are the same mailpn_rec
     * records, and opens are recorded on the record itself
     * (mailpn_rec_opened, set by the tracking pixel and by the
     * "view in browser" endpoint), so the notification-to-send link is
     * the record's own ID: no address or subject matching is involved
     * and the reconciliation cannot pair a notification with the wrong
     * email. Records whose open was logged against a different record
     * (for example a duplicate send of the same campaign, where the
     * pixel updates the latest one) are not guessed: they keep their
     * manual read state.
     *
     * @param int $user_id User ID.
     * @return int Number of notifications marked as read.
     * @since    1.0.189
     */
    public function mailpn_reconcile_read_with_opens($user_id) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return 0;
        }
        $query = new WP_Query(array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                ),
                array(
                    'key' => 'mailpn_rec_opened',
                    'compare' => 'EXISTS'
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key' => 'mailpn_rec_read',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => 'mailpn_rec_read',
                        'value' => '1',
                        'compare' => '!='
                    )
                )
            )
        ));
        $reconciled = 0;
        foreach ($query->posts as $post_id) {
            if (!empty(get_post_meta($post_id, 'mailpn_rec_opened', true))
                && $this->mark_notification_read($post_id, $user_id)) {
                $reconciled++;
            }
        }
        return $reconciled;
    }

    /**
     * Display unread notifications counter
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     * @since    1.0.0
     */
    public function display_notifications_counter($atts = array()) {
        // Counter display disabled - return empty string
        // Notifications are only visible inside the popup
        return '';
    }

    /**
     * Get unread notifications count for a user
     *
     * @param int $user_id User ID
     * @return int Unread count
     * @since    1.0.0
     */
    public function get_unread_notifications_count($user_id) {
        $args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key' => 'mailpn_rec_read',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => 'mailpn_rec_read',
                        'value' => '0',
                        'compare' => '='
                    )
                )
            )
        );

        $query = new WP_Query($args);
        
        // Debug logging removed
        
        return $query->found_posts;
    }

    /**
     * Get total records count for a user (for debugging)
     *
     * @param int $user_id User ID
     * @return int Total count
     * @since    1.0.0
     */
    public function get_total_records_count($user_id) {
        $args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                )
            )
        );

        $query = new WP_Query($args);
        return $query->found_posts;
    }

    /**
     * Get all notifications for a user
     *
     * @param int $user_id User ID
     * @param array $args Query arguments
     * @return WP_Query Query object
     * @since    1.0.0
     */
    public function get_user_notifications($user_id, $args = array()) {
        $default_args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => 10,
            'meta_query' => array(
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                )
            ),
            'orderby' => 'date',
            'order' => 'DESC'
        );

        $args = wp_parse_args($args, $default_args);
        return new WP_Query($args);
    }

    /**
     * Mark notification as read
     *
     * @param int $notification_id Notification ID
     * @param int $user_id User ID (optional, defaults to current user)
     * @return bool Success status
     * @since    1.0.0
     */
    public function mark_notification_read($notification_id, $user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        // Verify the notification belongs to the user
        $notification_user_id = get_post_meta($notification_id, 'mailpn_rec_to', true);
        if ((int) $notification_user_id !== (int) $user_id) {
            return false;
        }

        // Mark as read
        update_post_meta($notification_id, 'mailpn_rec_read', '1');
        update_post_meta($notification_id, 'mailpn_rec_read_at', current_time('mysql'));

        return true;
    }

    /**
     * Mark notification as unread
     *
     * @param int $notification_id Notification ID
     * @param int $user_id User ID (optional, defaults to current user)
     * @return bool Success status
     * @since    1.0.0
     */
    public function mark_notification_unread($notification_id, $user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        // Verify the notification belongs to the user
        $notification_user_id = get_post_meta($notification_id, 'mailpn_rec_to', true);
        if ((int) $notification_user_id !== (int) $user_id) {
            return false;
        }

        // Mark as unread
        update_post_meta($notification_id, 'mailpn_rec_read', '0');
        delete_post_meta($notification_id, 'mailpn_rec_read_at');

        return true;
    }

    /**
     * Mark all notifications as read for a user
     *
     * @param int $user_id User ID
     * @return int Number of notifications marked as read
     * @since    1.0.0
     */
    public function mark_all_notifications_read($user_id) {
        // Get all unread notifications for the user
        $args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key' => 'mailpn_rec_read',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => 'mailpn_rec_read',
                        'value' => '0',
                        'compare' => '='
                    )
                )
            )
        );

        $query = new WP_Query($args);
        $marked_count = 0;

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();
                update_post_meta($post_id, 'mailpn_rec_read', '1');
                update_post_meta($post_id, 'mailpn_rec_read_at', current_time('mysql'));
                $marked_count++;
            }
            wp_reset_postdata();
        }

        return $marked_count;
    }

    /**
     * Get mail type icon
     *
     * @param string $mail_type Mail type
     * @return string Icon name
     * @since    1.0.0
     */
    private function get_mail_type_icon($mail_type) {
        $icons = array(
            'welcome' => 'waving_hand',
            'newsletter' => 'campaign',
            'password_reset' => 'lock_reset',
            'order_confirmation' => 'shopping_cart',
            'order_complete' => 'check_circle',
            'abandoned_cart' => 'shopping_cart_checkout',
            'custom' => 'email',
        );
        
        return isset($icons[$mail_type]) ? $icons[$mail_type] : 'email';
    }

    /**
     * Get mail type label
     *
     * @param string $mail_type Mail type
     * @return string Label
     * @since    1.0.0
     */
    private function get_mail_type_label($mail_type) {
        $labels = array(
            'welcome' => __('Welcome Email', 'mailpn'),
            'newsletter' => __('Newsletter', 'mailpn'),
            'password_reset' => __('Password Reset', 'mailpn'),
            'order_confirmation' => __('Order Confirmation', 'mailpn'),
            'order_complete' => __('Order Complete', 'mailpn'),
            'abandoned_cart' => __('Abandoned Cart', 'mailpn'),
            'custom' => __('Custom Email', 'mailpn'),
        );
        
        return isset($labels[$mail_type]) ? $labels[$mail_type] : ucfirst($mail_type);
    }

    /**
     * Format notification date
     *
     * @param string $date Date string
     * @return string Formatted date
     * @since    1.0.0
     */
    private function format_notification_date($date) {
        $timestamp = strtotime($date);
        $now = time();
        $diff = $now - $timestamp;
        
        if ($diff < 3600) { // Less than 1 hour
            $minutes = floor($diff / 60);
            if ($minutes < 1) {
                return __('Just now', 'mailpn');
            }
            /* translators: %d: Number of minutes */
            return sprintf(_n('%d minute ago', '%d minutes ago', $minutes, 'mailpn'), $minutes);
        } elseif ($diff < 86400) { // Less than 24 hours
            $hours = floor($diff / 3600);
            /* translators: %d: Number of hours */
            return sprintf(_n('%d hour ago', '%d hours ago', $hours, 'mailpn'), $hours);
        } elseif ($diff < 604800) { // Less than 1 week
            $days = floor($diff / 86400);
            /* translators: %d: Number of days */
            return sprintf(_n('%d day ago', '%d days ago', $days, 'mailpn'), $days);
        } else {
            return date_i18n(get_option('date_format'), $timestamp);
        }
    }

    /**
     * Get notification statistics for a user
     *
     * @param int $user_id User ID
     * @return array Statistics
     * @since    1.0.0
     */
    public function get_user_notification_stats($user_id) {
        $total_args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => array(
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                )
            )
        );

        $unread_args = array(
            'post_type' => 'mailpn_rec',
            'posts_per_page' => -1,
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => 'mailpn_rec_to',
                    'value' => $user_id,
                    'compare' => '='
                ),
                array(
                    'relation' => 'OR',
                    array(
                        'key' => 'mailpn_rec_read',
                        'compare' => 'NOT EXISTS'
                    ),
                    array(
                        'key' => 'mailpn_rec_read',
                        'value' => '0',
                        'compare' => '='
                    )
                )
            )
        );

        $total_query = new WP_Query($total_args);
        $unread_query = new WP_Query($unread_args);

        return array(
            'total' => $total_query->found_posts,
            'unread' => $unread_query->found_posts,
            'read' => $total_query->found_posts - $unread_query->found_posts
        );
    }

    /**
     * Render notifications before form filter
     *
     * @param string $content Current content
     * @param array $args Additional arguments
     * @return string Modified content with notifications
     * @since    1.0.0
     */
    public function mailpn_render_notifications_before_form($content, $args = array()) {
        // Check if user is logged in
        if (!is_user_logged_in()) {
            return $content;
        }

        // Get current user ID
        $current_user_id = get_current_user_id();
        
        // Notifications whose email the recipient already opened (per
        // MailPN open tracking, recorded on the send record itself)
        // count as read: reconcile before counting and listing so the
        // summary and the list agree.
        $this->mailpn_reconcile_read_with_opens($current_user_id);

        // Get unread count
        $unread_count = $this->get_unread_notifications_count($current_user_id);
        
        if ($unread_count == 0) {
            $no_notifications = '<div class="mailpn-no-notifications">';
            $no_notifications .= '<p>' . esc_html__('No unread email notifications.', 'mailpn') . '</p>';
            $no_notifications .= '</div>';
            return $content . $no_notifications;
        }

        // Render notifications section
        ob_start();
        ?>
        <div class="mailpn-notifications-after-form">
            <div class="mailpn-notifications-summary">
                <div class="mailpn-notifications-summary-header">
                    <h4><?php esc_html_e('Email Notifications', 'mailpn'); ?></h4>
                    <div class="mailpn-notifications-actions">
                        <div class="mailpn-tooltip">
                            <button type="button" class="mailpn-notification-icon-btn mark-all-read" data-user-id="<?php echo esc_attr($current_user_id); ?>" title="<?php echo esc_attr__('Mark all as read', 'mailpn'); ?>">
                                <i class="material-icons-outlined">mark_email_read</i>
                            </button>
                            <span class="mailpn-tooltiptext"><?php esc_html_e('Mark all as read', 'mailpn'); ?></span>
                        </div>
                    </div>
                </div>
                <?php /* translators: %d: Number of unread notifications */ ?>
                <p class="mailpn-notifications-summary-text"><?php printf(esc_html(_n('You have %d unread email notification', 'You have %d unread email notifications', $unread_count, 'mailpn')), intval($unread_count)); ?></p>
                <div class="mailpn-notifications-list">
                    <?php echo do_shortcode('[mailpn-notifications limit="5" show_read="false"]'); ?>
                </div>
            </div>
        </div>
        <?php
        $notifications_content = ob_get_clean();

        // Append notifications to the original content
        return $content . $notifications_content;
    }

    /**
     * Add notifications icon to user profile
     *
     * @param string $content Current profile content
     * @param array $args Additional arguments
     * @return string Modified content with notifications icon
     * @since    1.0.0
     */
    public function add_notifications_icon_to_profile($content, $args = array()) {
        // Icon and badge display disabled - return original content
        // Notifications are only visible inside the popup
        return $content;
    }
}
