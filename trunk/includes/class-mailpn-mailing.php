<?php
/**
 * The Mailing functionalities of the plugin.
 *
 * Defines the behaviour of the plugin on Mailing functions.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Mailing {
  private $wrapped_email_data = null;

  /**
   * Internal mail context mark (MP-5/MP-6 design).
   *
   * The sending engine opens this mark around its own composition
   * and sending work. Two surfaces key off it:
   *
   * - The personalisation shortcodes ([mailpn-text], [user-name])
   *   only disclose a user's name/email while an email is being
   *   composed (or to that same user, or to a user manager
   *   previewing). Rendered in ordinary page content they disclose
   *   nothing.
   * - The [mailpn-sender] shortcode only fires from code (the
   *   documented do_shortcode() use, any request context: AJAX,
   *   cron, checkout hooks, REST) or inside this mark. Rendered
   *   from stored content it additionally requires an author who
   *   could send mail themselves (edit_others_posts), so an author
   *   who can merely contribute content can no longer trigger
   *   sends by publishing a post.
   *
   * The mark is deliberately NOT a request-context check (cron vs
   * AJAX vs front-end): legitimate sends are triggered from all of
   * those, and a context allowlist silently loses transactional
   * mail. Trusted code in other plugins may open the mark around
   * its own do_shortcode() sends via these public helpers.
   */
  private static $mailpn_mail_context_depth = 0;

  public static function mailpn_begin_mail_context() {
    self::$mailpn_mail_context_depth++;
  }

  public static function mailpn_end_mail_context() {
    if (self::$mailpn_mail_context_depth > 0) {
      self::$mailpn_mail_context_depth--;
    }
  }

  public static function mailpn_in_mail_context() {
    return self::$mailpn_mail_context_depth > 0;
  }

  /**
   * Whether personal data of $user_id may be disclosed to the
   * current viewer outside an email composition.
   */
  private static function mailpn_may_disclose_user($user_id) {
    if (self::mailpn_in_mail_context()) {
      return true;
    }
    if (is_numeric($user_id) && (int) $user_id > 0 && (int) $user_id === get_current_user_id()) {
      return true;
    }
    return current_user_can('edit_users');
  }

  public function mailpn_text($atts) {
    /* echo do_shortcode('[mailpn-text query="addressee_name"]'); */
    $atts = shortcode_atts([
      'user_id' => 'addressee_user_id',
      'query' => 'addressee_name',
    ], $atts);
    
    $user_id = $atts['user_id'];
    $query = $atts['query'];

    // MP-6: names and email addresses are personalisation data for
    // email composition, not page content. Outside the internal
    // mail context (and outside the self / user-manager cases) this
    // shortcode discloses nothing.
    if (!self::mailpn_may_disclose_user($user_id)) {
      return '';
    }

    $user_info = is_numeric($user_id) ? get_userdata(intval($user_id)) : false;

    if (empty($user_info) || !is_object($user_info)) {
      return '';
    }

    switch ($query) {
      case 'addressee_name':
        return $user_info->first_name . ' ' . $user_info->last_name;
      case 'addressee_first_name':
        return $user_info->first_name;
      case 'addressee_last_name':
        return $user_info->last_name;
      case 'addressee_email':
        return $user_info->user_email;
      case 'addressee_id':
        return $user_info->ID;
      case 'addressee_nickname':
        return $user_info->nickname;
    }
  }

  public function mailpn_contents($atts) {
    /* echo do_shortcode('[mailpn-test mailpn_user_id="1"]'); */
    $atts = shortcode_atts([
      'post_id' => 0,
    ], $atts);
    
    $post_id = $atts['post_id'];
    /* echo do_shortcode('[mailpn-contents]'); */

    $mail_type = get_post_meta($post_id, 'mailpn_type', true);

    if ($mail_type == 'email_published_content') {
      $mail_content = get_post_meta($post_id, 'mailpn_updated_content', true);
      $mail_cpt = get_post_meta($post_id, 'mailpn_updated_content_cpt', true);
      $mail_amount = get_post_meta($post_id, 'mailpn_updated_content_new_amount', true);

      ob_start();
      
      switch ($mail_content) {
        case 'email_published_content_new':
          $mail_posts = get_posts(['fields' => 'ids', 'numberposts' => $mail_amount, 'post_type' => $mail_cpt, 'post_status' => ['any'], 'orderby' => 'publish_date', 'order' => 'DESC', ]);

          if (!empty($mail_posts)) {
            foreach ($mail_posts as $mail_post_id) {
              ?>
                <div class="mailpn-post">
                  <h3><a href="<?php echo esc_url(get_permalink($mail_post_id)); ?>"><?php echo esc_html(get_the_title($mail_post_id)); ?></a></h3>
                </div>
              <?php
            }
          }
          break;
        case 'email_published_content_period':
          // code...
          break;
        case 'email_published_content_date':
          // code...
          break;
      }

      $mailpn_return_string = ob_get_contents(); 
      ob_end_clean(); 
      return $mailpn_return_string;
    }

    return false;
  }

  public function mailpn_sender($atts, $mailpn_content = null) {
    /* echo do_shortcode('[mailpn-sender mailpn_type="email_welcome" mailpn_user_to="1" mailpn_subject="Mail Subject"]<h2 class="mailpn_h2_styles">Title</h2><p class="mailpn_p_styles">Paragraph</p>[/mailpn-sender]'); */

    // MP-5: sending is a code-level operation, not a content
    // feature. The documented use is do_shortcode() from PHP (any
    // request context), which is what every legitimate caller in
    // the suite does. When the shortcode is instead being rendered
    // from stored content (a post, excerpt, widget or comment
    // being displayed), the content's author must be someone who
    // could send mail themselves (edit_others_posts); a
    // contributing author can no longer trigger sends by
    // publishing content. Inside the internal mail context the
    // send is always allowed (nested composition).
    if (!self::mailpn_in_mail_context()
        && (doing_filter('the_content') || doing_filter('the_excerpt') || doing_filter('widget_text_content') || doing_filter('comment_text'))) {
      global $post;
      $mailpn_author_id = (isset($post) && $post instanceof WP_Post) ? (int) $post->post_author : 0;
      if (!$mailpn_author_id || !user_can($mailpn_author_id, 'edit_others_posts')) {
        do_action('mailpn_sender_blocked', $atts);
        return false;
      }
    }

    // Recursion guard: prevent nested [mailpn-sender] shortcodes embedded
    // inside email content from firing during do_shortcode() processing.
    // Without this, an inner shortcode without mailpn_id/mailpn_type would
    // generate a ghost record with a random hex type at line ~141.
    static $mailpn_sender_processing = false;
    if ($mailpn_sender_processing) {
      return false;
    }
    $mailpn_sender_processing = true;

    try {
      return $this->mailpn_sender_run($atts, $mailpn_content);
    } finally {
      $mailpn_sender_processing = false;
    }
  }

  private function mailpn_sender_run($atts, $mailpn_content = null) {
    // The whole send runs inside the internal mail context, so the
    // personalisation shortcodes composed along the way disclose
    // the recipient's data to the email being built — and only
    // there (MP-6).
    self::mailpn_begin_mail_context();
    try {
      return $this->mailpn_sender_run_context($atts, $mailpn_content);
    } finally {
      self::mailpn_end_mail_context();
    }
  }

  private function mailpn_sender_run_context($atts, $mailpn_content = null) {
    // Repair attributes potentially broken by square brackets in values
    // WordPress shortcode parser uses ] to close tags, so values like
    // mailpn_subject="New guest - [Sea Suite Spain]" break parsing
    $atts = self::repair_shortcode_atts( $atts, $mailpn_content );

    $atts = shortcode_atts([
      'mailpn_user_to' => 1,
      'mailpn_id' => 0,
      'post_id' => 0,
      'post_parent_id' => 0,
      'mailpn_once' => 0,
      'mailpn_type' => '',
      'mailpn_subject' => '',
      'mailpn_attachments_paths' => '',
      'mailpn_source' => '',
    ], $atts);
    
    // Configure PHPMailer for SMTP if enabled
    if (get_option('mailpn_smtp_enabled') === 'on') {
      try {
        add_action('phpmailer_init', [$this, 'mailpn_configure_smtp']);
      } catch (Exception $e) {
        // Continue with default mail settings silently
      }
    }

    // Every HTML email also gets a generated plain-text part
    // (multipart/alternative) when PHPMailer is ready to send.
    add_action('phpmailer_init', [$this, 'mailpn_add_plain_text_part'], 20);

    $mailpn_user_to = $atts['mailpn_user_to'];
    $mailpn_id = $atts['mailpn_id'];
    $post_id = $atts['post_id'];
    $post_parent_id = $atts['post_parent_id'];
    $mailpn_once = $atts['mailpn_once'];
    $mailpn_type = $atts['mailpn_type'];
    $mailpn_subject = $atts['mailpn_subject'];

    $mailpn_result = 0;
    $user_data = get_userdata($mailpn_user_to);
    $user_email = !empty($user_data) && is_object($user_data) ? $user_data->user_email : '';

    // If mailpn_user_to is a direct email address, use it for exception checks
    if (empty($user_email) && filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL)) {
      $user_email = $mailpn_user_to;
    }

    // Resolve type early so system emails can bypass restrictions
    $mailpn_type = !empty($mailpn_type) ? $mailpn_type : (!empty($mailpn_id) ? get_post_meta($mailpn_id, 'mailpn_type', true) : bin2hex(openssl_random_pseudo_bytes(6)));

    // System email types that must always be delivered regardless of restrictions
    $mailpn_system_types = ['email_password_reset', 'email_verify_code', 'email_welcome'];
    $is_system_email = in_array($mailpn_type, $mailpn_system_types, true);

    // Exception domains and emails check (skip for system emails)
    if (!$is_system_email && get_option('mailpn_exception_emails') == 'on' && self::mailpn_is_email_address_excepted($user_email)) {
      return 'skipped'; // Validation issue, not a sending error
    }

    // Suppression list check (skip for system emails: password resets and
    // verification codes must still be delivered to unsubscribed users)
    if (!$is_system_email && !empty($user_email) && MAILPN_Suppression::is_suppressed($user_email)) {
      return 'skipped';
    }

    // Phase 2 gate (1.0.130): pending double opt-in subscribers and
    // explicit opt-outs receive no campaign/welcome mail, and the
    // weekly/monthly frequency preference holds back campaigns.
    if (!$is_system_email && class_exists('MAILPN_Phase2')
      && !MAILPN_Phase2::can_send_to($mailpn_id, $mailpn_user_to)) {
      return 'skipped';
    }

    // Check if mail template is published - don't send drafts or other unpublished states
    if (!empty($mailpn_id)) {
      $mail_post_status = get_post_status($mailpn_id);
      if ($mail_post_status !== 'publish') {
        // Log for debugging if needed
        if (defined('WP_DEBUG') && WP_DEBUG) {
          error_log(sprintf('MAILPN: Attempted to send email with template ID %d but status is "%s" (not published)', $mailpn_id, $mail_post_status)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        }
        // Return 'skipped' string to indicate this is a validation issue, not a sending error
        return 'skipped';
      }
    }

    // Time window check (skip for system emails)
    if (!$is_system_email && !empty($mailpn_id) && get_post_meta($mailpn_id, 'mailpn_time', true) === 'on') {
      $mailpn_now = time();

      $date_start = get_post_meta($mailpn_id, 'mailpn_date_start', true);
      $time_start = get_post_meta($mailpn_id, 'mailpn_time_start', true);
      $date_end   = get_post_meta($mailpn_id, 'mailpn_date_end', true);
      $time_end   = get_post_meta($mailpn_id, 'mailpn_time_end', true);

      // Check start threshold: if a start date is set, don't send before it
      if (!empty($date_start)) {
        $start_string = $date_start . (!empty($time_start) ? ' ' . $time_start : ' 00:00');
        $start_timestamp = strtotime($start_string);
        if ($start_timestamp && $mailpn_now < $start_timestamp) {
          if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('MAILPN: Email template ID %d skipped - before time window start (%s)', $mailpn_id, $start_string)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
          }
          return 'skipped';
        }
      }

      // Check end threshold: if an end date is set, don't send after it
      // If no end date is set, emails are sent indefinitely after the start
      if (!empty($date_end)) {
        $end_string = $date_end . (!empty($time_end) ? ' ' . $time_end : ' 23:59');
        $end_timestamp = strtotime($end_string);
        if ($end_timestamp && $mailpn_now > $end_timestamp) {
          if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log(sprintf('MAILPN: Email template ID %d skipped - after time window end (%s)', $mailpn_id, $end_string)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
          }
          return 'skipped';
        }
      }
    }

    // Explicit subject passed by the caller wins; otherwise the
    // campaign's Email subject field, falling back to its title.
    if (empty($mailpn_subject) && !empty($mailpn_id)) {
      $mailpn_subject = trim((string) get_post_meta($mailpn_id, 'mailpn_subject', true));
    }
    $mailpn_subject = !empty($mailpn_subject) ? $mailpn_subject : (!empty($mailpn_id) ? esc_html(get_the_title($mailpn_id)) : esc_html(__('Mail subject', 'mailpn')));

    // A/B subject test (1.0.125): only when no explicit subject was
    // passed, so test/system sends keep their subject.
    $mailpn_ab_variant = '';
    if (!empty($mailpn_id) && empty($atts['mailpn_subject']) && class_exists('MAILPN_Features')) {
      $mailpn_subject = MAILPN_Features::subject_for($mailpn_id, $mailpn_user_to, $mailpn_subject, $mailpn_ab_variant);
    }

    $mailpn_content = !empty($mailpn_id) ? get_post($mailpn_id)->post_content : $mailpn_content;

    $mailpn_subtitle = !empty($mailpn_id) ? esc_html(get_post_meta($mailpn_id, 'mailpn_subtitle', true)) : '';

    if (!empty($mailpn_content)) {
      $content_filters = apply_filters('mailpn_content_filters', [
        '[user-name]' => '[user-name user_id="' . $mailpn_user_to . '"]',
        '[post-name]' => '[post-name post_id="' . $post_id . '"]',
        '[new-contents]' => '[new-contents post_id="' . $post_id . '" mail_id="' . $mailpn_id . '"]',
      ], $post_id, $post_parent_id, $mailpn_id);

      foreach ($content_filters as $filter_base => $filter_final) {
        if (strpos($mailpn_content, $filter_base) !== false) {
          $mailpn_content = str_replace($filter_base, $filter_final, $mailpn_content);
        }
      }
    }

    $mailpn_content = do_shortcode($mailpn_content);

    // Automatic UTM + attribution ref (1.0.125), before click tracking
    // so parameters travel inside the signed destination URL.
    if (!empty($mailpn_id) && class_exists('MAILPN_Features')) {
      $mailpn_content = MAILPN_Features::decorate_content($mailpn_content, $mailpn_id);
    }
    
    // Replace links with tracking links if click tracking is enabled
    if (!empty($mailpn_id) && !empty($mailpn_user_to) && get_option('mailpn_click_tracking') === 'on') {
        $mailpn_content = MAILPN_Click_Tracking::replace_links($mailpn_content, $mailpn_id, $mailpn_user_to);
    }

    // Validation: Don't send email if content is empty or subject is default
    if (empty(trim($mailpn_content)) || $mailpn_subject === esc_html(__('Mail subject', 'mailpn'))) {
        return 'skipped'; // Validation issue, not a sending error
    }

    $mailpn_attachments = [];
    $attachments = !empty($mailpn_id) ? get_post_meta($mailpn_id, 'mailpn_attachments', true) : [];

    if (!empty($attachments)) {
      foreach ($attachments as $attachment_id) {
        $mailpn_attachments[] = get_attached_file($attachment_id);
      }
    }

    // Allow external plugins to pass attachment file paths directly.
    // Paths are restricted to files inside the WordPress uploads
    // directory, so a shortcode attribute cannot attach arbitrary
    // server-readable files (e.g. wp-config.php). Serialized values are
    // no longer accepted here: pass an array or a comma-separated list.
    if (!empty($atts['mailpn_attachments_paths'])) {
      $external_paths = is_array($atts['mailpn_attachments_paths'])
        ? $atts['mailpn_attachments_paths']
        : explode(',', $atts['mailpn_attachments_paths']);

      $upload_dir = wp_get_upload_dir();
      $allowed_base = !empty($upload_dir['basedir']) ? realpath($upload_dir['basedir']) : false;

      if ($allowed_base) {
        foreach ($external_paths as $path) {
          if (!is_string($path)) {
            continue;
          }
          $path = trim($path);
          if (empty($path)) {
            continue;
          }
          $real = realpath($path);
          if ($real === false) {
            continue;
          }
          if (strpos($real, $allowed_base . DIRECTORY_SEPARATOR) === 0 && file_exists($real)) {
            $mailpn_attachments[] = $real;
          }
        }
      }
    }

    $mailpn_socials = [
      // 'Facebook' => ['img_src' => esc_url(home_url()) . '/wp-content/uploads/2019/08/pn-facebook.png', 'url' => ''],
    ];

    $mailpn_legal_name = get_option('mailpn_legal_name');
    $mailpn_legal_address = get_option('mailpn_legal_address');

    $headers[] = 'Content-Type: text/html; charset=UTF-8';

    // List-Unsubscribe header (required by Gmail/Outlook to avoid spam).
    // Signed token with no short expiry: the recipient can unsubscribe
    // logged out, including one-click POST (RFC 8058), weeks later.
    $mailpn_unsub_args = ['mailpn_action' => 'subscription-unsubscribe'];
    if (!empty($mailpn_user_to) && !filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL)) {
      $mailpn_unsub_args['user'] = $mailpn_user_to;
      $mailpn_unsub_args['list'] = 0;
      $mailpn_unsub_args['t'] = wp_hash('unsub|' . $mailpn_user_to . '|0');
    } elseif (filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL)) {
      // Email-only recipient: the token signs the address itself.
      $mailpn_unsub_args['email'] = strtolower($mailpn_user_to);
      $mailpn_unsub_args['t'] = wp_hash('unsub|' . strtolower($mailpn_user_to));
    }

    if (isset($mailpn_unsub_args['t'])) {
      $unsubscribe_url = add_query_arg($mailpn_unsub_args, home_url('/'));
      $headers[] = 'List-Unsubscribe: <' . esc_url_raw($unsubscribe_url) . '>';
      $headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
    } else {
      // No identifiable recipient (e.g. wrapped system email): mailto only.
      $from_email = get_option('mailpn_from_email');
      if (empty($from_email)) {
        $from_email = get_option('admin_email');
      }
      $headers[] = 'List-Unsubscribe: <mailto:' . esc_attr($from_email) . '?subject=Unsubscribe>';
    }

    $mailpn_view_token = wp_generate_password(32, false);
    $mailpn_message = self::mailpn_template($mailpn_subject, $mailpn_content, $mailpn_socials, $mailpn_legal_name, $mailpn_legal_address, $mailpn_user_to, $mailpn_id, $mailpn_subtitle, $mailpn_view_token);

    if (filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL)) {
      $mailpn_result = wp_mail($mailpn_user_to, $mailpn_subject, $mailpn_message, $headers, $mailpn_attachments);
    }elseif (!empty($user_email) && !(self::mailpn_once_mailed($mailpn_id, $mailpn_user_to, $mailpn_once, $mailpn_type)) && (!class_exists('USERSPN') || !metadata_exists('user', $mailpn_user_to, 'userspn_notifications') || get_user_meta($mailpn_user_to, 'userspn_notifications', true) == 'on' || in_array($mailpn_type, ['email_verify_code']))) {
      $mailpn_result = wp_mail($user_email, $mailpn_subject, $mailpn_message, $headers, $mailpn_attachments);
    }else{
      // Build a diagnostic reason for why the email was not sent
      $skip_reasons = [];
      if (empty($user_email)) {
        $skip_reasons[] = 'No email address found for user ID ' . $mailpn_user_to;
      }
      if (class_exists('USERSPN') && metadata_exists('user', $mailpn_user_to, 'userspn_notifications') && get_user_meta($mailpn_user_to, 'userspn_notifications', true) != 'on' && !in_array($mailpn_type, ['email_verify_code'])) {
        $skip_reasons[] = 'User has email notifications disabled';
      }
      if (!empty($mailpn_id) && self::mailpn_once_mailed($mailpn_id, $mailpn_user_to, $mailpn_once, $mailpn_type)) {
        $skip_reasons[] = 'Email already sent to this user (once-only rule)';
      }

      $wph_meta_value = [
        'mailpn_user_to' => $mailpn_user_to,
        'user_email' => $user_email,
        'mailpn_type' => $mailpn_type,
        'mailpn_subject' => $mailpn_subject,
        'notifications' => get_user_meta($mailpn_user_to, 'userspn_notifications', true),
        'once' => !(self::mailpn_once_mailed($mailpn_id, $mailpn_user_to, $mailpn_once, $mailpn_type)),
        'skip_reasons' => $skip_reasons,
      ];

      // Store error details in global for AJAX handlers
      $GLOBALS['mailpn_last_error'] = [
        'message' => !empty($skip_reasons) ? implode('. ', $skip_reasons) : 'Email could not be sent: recipient validation failed',
        'details' => $skip_reasons,
        'timestamp' => current_time('mysql'),
      ];

      $unique_id = strtotime('now') . '-' . $mailpn_user_to;

      if(!empty($unique_id)) {
        if(empty(get_option('mailpn_error'))) {
          update_option('mailpn_error', [$mailpn_id => [$unique_id => $wph_meta_value]]);
        }else{
          $wph_option_new = get_option('mailpn_error', true);
          $wph_option_new[$mailpn_id][$unique_id] = $wph_meta_value;
          update_option('mailpn_error', $wph_option_new);
        }
      }

      return false;
    }
    
    // Origin plugin of this send (1.0.189), recorded on the sending
    // record so the Sendings list can be filtered by it. Empty when
    // no origin can be established; the record then stays
    // unattributed (the insert helper skips empty meta values).
    $mailpn_source = MAILPN_Data::mailpn_detect_source($atts, $mailpn_type, $headers);

    $post_functions = new MAILPN_Functions_Post();

    if ($mailpn_result) {
      $post_functions->mailpn_insert_post($mailpn_subject, wp_strip_all_tags($mailpn_message), '', esc_url($mailpn_subject), 'mailpn_rec', 'publish', 1, 0, [], [], [
        'mailpn_rec_content' => $mailpn_message,
        'mailpn_rec_type' => $mailpn_type,
        'mailpn_rec_source' => $mailpn_source,
        'mailpn_rec_to' => $mailpn_user_to,
        'mailpn_rec_to_email' => $user_email,
        'mailpn_rec_attachments' => $mailpn_attachments,
        'mailpn_rec_mail_id' => $mailpn_id,
        'mailpn_rec_mail_result' => $mailpn_result,
        'mailpn_rec_post_id' => $post_id,
        'mailpn_rec_headers' => implode("\n", $headers),
        'mailpn_rec_error' => '',
        'mailpn_rec_server_ip' => isset($_SERVER['SERVER_ADDR']) && is_string($_SERVER['SERVER_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_ADDR'])) : '',
        'mailpn_rec_sent_datetime' => current_time('mysql'),
        'mailpn_rec_subject' => $mailpn_subject,
        'mailpn_rec_content_html' => $mailpn_message,
        'mailpn_rec_content_text' => wp_strip_all_tags($mailpn_message),
        'mailpn_rec_view_token' => $mailpn_view_token,
        'mailpn_rec_ab_variant' => $mailpn_ab_variant,
      ], false);

      if (class_exists('MAILPN_Phase2')) {
        MAILPN_Phase2::record_campaign_sent($mailpn_id, $mailpn_user_to, $mailpn_type);
      }

      return true;
    }else{
      // Enhanced error handling
      $error_message = '';
      $error_details = [];
      
      // Check PHPMailer error
      if (isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer'])) {
        $error_message = $GLOBALS['phpmailer']->ErrorInfo;
        
        // Get additional error details
        $error_details[] = 'PHPMailer Error: ' . $error_message;
        
        // Get SMTP settings for error reporting
        $error_details[] = 'SMTP Settings:';
        $error_details[] = '- SMTP Enabled: ' . (get_option('mailpn_smtp_enabled') === 'on' ? 'Yes' : 'No');
        $error_details[] = '- SMTP Host: ' . get_option('mailpn_smtp_host');
        $error_details[] = '- SMTP Port: ' . get_option('mailpn_smtp_port');
        $error_details[] = '- SMTP Secure: ' . get_option('mailpn_smtp_secure');
        $error_details[] = '- SMTP Auth: ' . (get_option('mailpn_smtp_auth') === 'on' ? 'Enabled' : 'Disabled');
        
        // Check WordPress mail settings
        $error_details[] = 'WordPress Mail Settings:';
        $error_details[] = '- wp_mail() function exists: ' . (function_exists('wp_mail') ? 'Yes' : 'No');
        $error_details[] = '- Default mail server: ' . (ini_get('sendmail_path') ? ini_get('sendmail_path') : 'Not configured');
        
        // Add server information
        $error_details[] = 'Server Information:';
        $error_details[] = '- PHP Version: ' . PHP_VERSION;
        $error_details[] = '- WordPress Version: ' . get_bloginfo('version');
        $error_details[] = '- Server Software: ' . (isset($_SERVER['SERVER_SOFTWARE']) && is_string($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : 'Unknown');
      } else {
        $error_message = 'PHPMailer object not available';
        $error_details[] = 'PHPMailer Error: ' . $error_message;
      }
      
      // Store detailed error information for AJAX responses
      $GLOBALS['mailpn_last_error'] = [
        'message' => $error_message,
        'details' => $error_details,
        'timestamp' => current_time('mysql'),
        'phpmailer_error' => isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer']) ? $GLOBALS['phpmailer']->ErrorInfo : '',
        'smtp_enabled' => get_option('mailpn_smtp_enabled'),
        'smtp_host' => get_option('mailpn_smtp_host'),
        'smtp_port' => get_option('mailpn_smtp_port')
      ];

      // Log to custom error file for debugging
      $upload_dir = wp_upload_dir();
      $log_dir = $upload_dir['basedir'] . '/mailpn-logs';
      $log_file = $log_dir . '/mailpn-email-errors.log';
      $log_message = sprintf(
        "[%s] Email Send Failed\nRecipient: %s\nType: %s\nSubject: %s\nError: %s\n\n",
        current_time('mysql'),
        $user_email,
        $mailpn_type,
        $mailpn_subject,
        $error_message
      );
      MAILPN_Debug::ensure_log_directory_public($log_dir);
      file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);

      $post_functions->mailpn_insert_post($mailpn_subject, wp_strip_all_tags($mailpn_message), '', esc_url($mailpn_subject), 'mailpn_rec', 'publish', 1, 0, [], [], [
        'mailpn_rec_content' => $mailpn_message,
        'mailpn_rec_type' => $mailpn_type,
        'mailpn_rec_source' => $mailpn_source,
        'mailpn_rec_to' => $mailpn_user_to,
        'mailpn_rec_to_email' => $user_email,
        'mailpn_rec_attachments' => $mailpn_attachments,
        'mailpn_rec_mail_id' => $mailpn_id,
        'mailpn_rec_mail_result' => $mailpn_result,
        'mailpn_rec_post_id' => $post_id,
        'mailpn_rec_headers' => implode("\n", $headers),
        'mailpn_rec_error' => implode("\n", $error_details),
        'mailpn_rec_server_ip' => isset($_SERVER['SERVER_ADDR']) && is_string($_SERVER['SERVER_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_ADDR'])) : '',
        'mailpn_rec_sent_datetime' => current_time('mysql'),
        'mailpn_rec_subject' => $mailpn_subject,
        'mailpn_rec_content_html' => $mailpn_message,
        'mailpn_rec_content_text' => wp_strip_all_tags($mailpn_message),
        'mailpn_rec_view_token' => $mailpn_view_token,
        'mailpn_rec_ab_variant' => $mailpn_ab_variant,
      ], false);

      if (get_option('mailpn_errors_to_admin') == 'on') {
        $admin_error_message = 'Error sending mail - ' . get_bloginfo('name') . "\n\n";
        $admin_error_message .= "Recipient: {$user_email}\n";
        $admin_error_message .= "Type: {$mailpn_type}\n";
        $admin_error_message .= "Subject: {$mailpn_subject}\n";
        $admin_error_message .= "Attachments: " . implode(', ', $mailpn_attachments) . "\n\n";
        $admin_error_message .= "Error Details:\n" . implode("\n", $error_details);
        
        $error_email = wp_mail(
          get_bloginfo('admin_email'), 
          'Error sending mail - ' . get_bloginfo('name'),
          $admin_error_message,
          ['Content-Type: text/plain; charset=UTF-8'],
          $mailpn_attachments
        );
      }

      return false;
    }
  }

  /**
   * Repair shortcode attributes broken by square brackets in values.
   *
   * WordPress shortcode parser uses ] to close tags. If attribute values
   * contain square brackets (e.g., site names like "[Sea Suite Spain]"),
   * the parser breaks: attributes become numeric-indexed orphans and
   * remaining attribute text spills into $content.
   *
   * This method detects breakage and recovers attributes from both the
   * orphaned array entries and the spilled content.
   *
   * @param array|string $raw_atts Raw attributes from shortcode parser.
   * @param string|null  $content  Shortcode content (passed by reference, cleaned of spillover).
   * @return array Repaired attributes array.
   */
  private static function repair_shortcode_atts( $raw_atts, &$content ) {
    if ( ! is_array( $raw_atts ) ) {
      return $raw_atts;
    }

    // Detect broken parsing: numeric-indexed values indicate shortcode_parse_atts
    // could not parse them as key="value" pairs
    $has_numeric_keys = false;
    foreach ( $raw_atts as $key => $value ) {
      if ( is_int( $key ) ) {
        $has_numeric_keys = true;
        break;
      }
    }

    if ( ! $has_numeric_keys ) {
      // No breakage detected — just strip stray brackets from existing values as safety net
      foreach ( $raw_atts as $key => $value ) {
        if ( is_string( $value ) ) {
          $raw_atts[ $key ] = str_replace( [ '[', ']' ], '', $value );
        }
      }
      return $raw_atts;
    }

    // Broken parsing detected — try to recover attributes from content
    $known_attrs = [
      'mailpn_type', 'mailpn_subject', 'mailpn_user_to',
      'mailpn_id', 'post_id', 'post_parent_id', 'mailpn_once',
    ];

    if ( ! empty( $content ) ) {
      foreach ( $known_attrs as $attr_name ) {
        if ( preg_match( '/' . preg_quote( $attr_name, '/' ) . '=["\']([^"\']*)["\']/', $content, $match ) ) {
          $raw_atts[ $attr_name ] = str_replace( [ '[', ']' ], '', $match[1] );
          $content = str_replace( $match[0], '', $content );
        }
      }

      // Clean spillover characters: leading ], ", [, whitespace
      $content = preg_replace( '/^[\s"\]\[]+/', '', $content );
      $content = preg_replace( '/[\]\[\s"]+$/', '', $content );
    }

    // Remove numeric-indexed orphan entries (broken fragments)
    foreach ( $raw_atts as $key => $value ) {
      if ( is_int( $key ) ) {
        unset( $raw_atts[ $key ] );
      }
    }

    // Strip brackets from all remaining attribute values
    foreach ( $raw_atts as $key => $value ) {
      if ( is_string( $value ) ) {
        $raw_atts[ $key ] = str_replace( [ '[', ']' ], '', $value );
      }
    }

    return $raw_atts;
  }

  /**
   * Configure PHPMailer to use SMTP
   *
   * @param PHPMailer $phpmailer The PHPMailer instance
   */
  public function mailpn_configure_smtp($phpmailer) {
    try {
      // Get SMTP settings
      $smtp_host = get_option('mailpn_smtp_host');
      $smtp_port = get_option('mailpn_smtp_port');
      $smtp_secure = get_option('mailpn_smtp_secure');
      $smtp_auth = get_option('mailpn_smtp_auth');
      $smtp_username = get_option('mailpn_smtp_username');
      $smtp_password = get_option('mailpn_smtp_password');
      $smtp_from_email = get_option('mailpn_smtp_from_email');
      $smtp_from_name = get_option('mailpn_smtp_from_name');

      // Validate required settings - if not configured, don't configure SMTP and let WordPress use default mail
      if (empty($smtp_host)) {
        // SMTP is enabled but not configured - remove SMTP configuration and use default mail
        return;
      }
      if (empty($smtp_port)) {
        // SMTP port is not configured - remove SMTP configuration and use default mail
        return;
      }

      // Enable SMTP only if configuration is valid
      $phpmailer->isSMTP();

      // Configure SMTP settings
      $phpmailer->Host = $smtp_host;
      $phpmailer->Port = $smtp_port;
      
      // Set security type
      if (!empty($smtp_secure) && $smtp_secure !== 'none') {
        $phpmailer->SMTPSecure = $smtp_secure;
      }

      // Set authentication if enabled
      if ($smtp_auth === 'on') {
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $smtp_username;
        $phpmailer->Password = $smtp_password;
        
        // Gmail-specific SSL verification override removed for security.
        // If needed, configure SSL settings at the server level instead.
      }

      // Set sender information if configured
      if (!empty($smtp_from_email)) {
        $phpmailer->From = $smtp_from_email;
      }
      if (!empty($smtp_from_name)) {
        $phpmailer->FromName = $smtp_from_name;
      }

      // Enable debug output if WP_DEBUG is enabled
      // SMTP verbose debug output removed

      // Set timeout
      $phpmailer->Timeout = 30; // 30 seconds timeout

    } catch (Exception $e) {
      throw $e; // Re-throw to be caught by the calling function
    }
  }

  /**
   * Give every HTML email a plain-text part (multipart/alternative).
   *
   * Runs on phpmailer_init, after the SMTP configuration. When the
   * message is HTML and no plain part exists yet — a template or
   * another plugin may define its own, which is always respected —
   * the text part is generated from the final HTML body, so campaigns,
   * automatic emails and wrapped HTML notifications all travel as
   * multipart. The HTML part is never touched, so open and click
   * tracking keep working exactly as before.
   *
   * @param PHPMailer $phpmailer The PHPMailer instance
   * @since 1.0.223
   */
  public function mailpn_add_plain_text_part($phpmailer) {
    try {
      if (!is_object($phpmailer) || empty($phpmailer->Body)) {
        return;
      }
      // A plain part defined by the template or another plugin wins.
      if (isset($phpmailer->AltBody) && trim((string) $phpmailer->AltBody) !== '') {
        return;
      }
      $content_type = isset($phpmailer->ContentType) ? strtolower((string) $phpmailer->ContentType) : '';
      if (strpos($content_type, 'text/plain') !== false) {
        return;
      }
      $is_html = strpos($content_type, 'text/html') !== false
        || preg_match('/<(html|body|table|div|p|br|a|img)\b/i', (string) $phpmailer->Body) === 1;
      if (!$is_html) {
        return;
      }
      $plain = self::mailpn_html_to_plain_text($phpmailer->Body);
      if ($plain !== '') {
        $phpmailer->AltBody = $plain;
      }
    } catch (Throwable $e) {
      // A failure here must never break sending: the HTML part still goes out.
    }
  }

  /**
   * Build a readable plain-text version of an HTML email body.
   *
   * Links keep their destination as "text (URL)" so nothing is lost
   * when the HTML part is not rendered, images keep their alt text
   * (tracking pixels and spacer images are dropped), block elements
   * become line breaks, list items get a dash, entities are decoded
   * and long lines are wrapped without cutting words, so URLs and the
   * signed tracking links inside them stay whole.
   *
   * @param string $html HTML fragment or document.
   * @return string Plain text.
   * @since 1.0.223
   */
  public static function mailpn_html_to_plain_text($html) {
    $text = (string) $html;
    if (trim($text) === '') {
      return '';
    }
    // Parts that are never message content.
    $text = preg_replace('/<(head|style|script)\b[^>]*>.*?<\/\1>/is', '', $text);
    // Tracking pixels and spacer images carry no content: drop them
    // before the alt-text pass so they leave no trace in the text part.
    $text = preg_replace('/<img\b[^>]*\b(?:width|height)\s*=\s*["\']?1["\']?(?=[\s\/>])[^>]*>/i', '', $text);
    // Links: keep the destination readable next to the link text.
    $text = preg_replace_callback(
      '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is',
      function ($matches) {
        $href = html_entity_decode(trim($matches[2]), ENT_QUOTES, 'UTF-8');
        $label = trim(preg_replace('/\s+/', ' ', html_entity_decode(wp_strip_all_tags($matches[3]), ENT_QUOTES, 'UTF-8')));
        if ($href === '' || $href === '#' || stripos($href, 'javascript:') === 0) {
          return $label;
        }
        if (stripos($href, 'mailto:') === 0) {
          $address = substr($href, 7);
          return ($label === '' || strcasecmp($label, $address) === 0) ? $address : $label . ' (' . $address . ')';
        }
        if ($label === '') {
          return $href;
        }
        if (strcasecmp($label, $href) === 0) {
          return $href;
        }
        return $label . ' (' . $href . ')';
      },
      $text
    );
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
    $text = str_replace("\xC2\xA0", ' ', $text);
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/^[ \t]+|[ \t]+$/m', '', $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    $text = trim($text);
    // Wrap long lines without cutting words, so URLs stay whole.
    if ($text !== '') {
      $lines = explode("\n", $text);
      foreach ($lines as $i => $line) {
        if (strlen($line) > 75) {
          $lines[$i] = wordwrap($line, 75, "\n", false);
        }
      }
      $text = implode("\n", $lines);
    }
    return $text;
  }

  /**
   * Process HTML content to add inline styles for WordPress buttons
   *
   * @param string $content HTML content
   * @return string Processed HTML content with inline button styles
   */
  private function mailpn_process_buttons_for_email($content) {
    if (empty($content)) {
      return $content;
    }

    // Get button settings
    $main_color = get_option('mailpn_links_color', '#2271b1');
    $button_bg = get_option('mailpn_button_bg_color');
    // Fall back to main color when button bg is empty or default white (invisible on white background)
    if (empty($button_bg) || $button_bg === '#ffffff') {
      $button_bg = $main_color;
    }
    $button_text = get_option('mailpn_button_text_color', '#ffffff');
    $button_radius = get_option('mailpn_button_border_radius', '4');

    // WordPress button styles - compatible with most email clients
    $button_styles = 'display:inline-block;padding:12px 24px;margin:10px 5px;background-color:' . esc_attr($button_bg) . ';color:' . esc_attr($button_text) . ' !important;text-decoration:none;border-radius:' . esc_attr($button_radius) . 'px;font-weight:600;font-size:16px;line-height:1.5;text-align:center;border:none;';

    // Process wp-block-button (Gutenberg button block)
    $content = preg_replace_callback(
      '/<div[^>]*class="[^"]*wp-block-button[^"]*"[^>]*>(.*?)<\/div>/is',
      function($matches) use ($button_styles) {
        $inner = $matches[1];
        // Extract the link
        if (preg_match('/<a([^>]*)>(.*?)<\/a>/is', $inner, $link_matches)) {
          $link_attrs = $link_matches[1];
          $link_text = $link_matches[2];

          // Extract href
          $href = '';
          if (preg_match('/href=["\']([^"\']*)["\']/', $link_attrs, $href_matches)) {
            $href = $href_matches[1];
          }

          // Extract style attribute for reliable color detection
          $style_value = '';
          if (preg_match('/style=["\']([^"\']*)["\']/', $link_attrs, $style_matches)) {
            $style_value = $style_matches[1];
          }

          // Check for custom background color in style
          $custom_bg = '';
          if (preg_match('/background-color:\s*([^;"]+)/i', $style_value, $bg_matches)) {
            $custom_bg = 'background-color:' . trim($bg_matches[1]) . ';';
          }

          // Check for custom text color in style (negative lookbehind avoids matching inside background-color)
          $custom_color = '';
          if (preg_match('/(?:^|;)\s*color:\s*([^;"]+)/i', $style_value, $color_matches)) {
            $custom_color = 'color:' . trim($color_matches[1]) . ' !important;';
          }

          // Merge custom styles with default
          $final_styles = $button_styles;
          if ($custom_bg) {
            $final_styles = preg_replace('/background-color:[^;]+;/', $custom_bg, $final_styles);
          }
          if ($custom_color) {
            $final_styles = preg_replace('/(?<![a-z-])color:[^;]+;/', $custom_color, $final_styles);
          }

          return '<table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin:20px 0;"><tr><td align="center" style="text-align:center;"><a href="' . esc_url($href) . '" style="' . $final_styles . '">' . $link_text . '</a></td></tr></table>';
        }
        return $matches[0];
      },
      $content
    );

    // Process wp-element-button class (alternative button markup)
    $content = preg_replace_callback(
      '/<a[^>]*class="[^"]*wp-element-button[^"]*"[^>]*>(.*?)<\/a>/is',
      function($matches) use ($button_styles) {
        $full_tag = $matches[0];
        $text = $matches[1];

        // Extract href
        $href = '';
        if (preg_match('/href=["\']([^"\']*)["\']/', $full_tag, $href_matches)) {
          $href = $href_matches[1];
        }

        // Extract style attribute and merge custom colors with defaults
        $final_styles = $button_styles;
        if (preg_match('/style=["\']([^"\']*)["\']/', $full_tag, $style_matches)) {
          $style_value = $style_matches[1];
          // Override background-color if custom
          if (preg_match('/background-color:\s*([^;"]+)/i', $style_value, $bg_matches)) {
            $final_styles = preg_replace('/background-color:[^;]+;/', 'background-color:' . trim($bg_matches[1]) . ';', $final_styles);
          }
          // Override text color if custom (avoid matching inside background-color)
          if (preg_match('/(?:^|;)\s*color:\s*([^;"]+)/i', $style_value, $color_matches)) {
            $final_styles = preg_replace('/(?<![a-z-])color:[^;]+;/', 'color:' . trim($color_matches[1]) . ' !important;', $final_styles);
          }
        }

        return '<a href="' . esc_url($href) . '" style="' . $final_styles . '">' . $text . '</a>';
      },
      $content
    );

    // Unwrap outer wp-block-buttons container (plural) that Gutenberg adds around button groups.
    // After button processing above, inner divs are now tables, so this regex safely matches.
    // This div has no email-compatible styling and breaks layout inheritance in email clients.
    $content = preg_replace(
      '/<div[^>]*class="[^"]*wp-block-buttons[^"]*"[^>]*>(.*?)<\/div>/is',
      '$1',
      $content
    );

    // Add inline styles to <p> tags so they survive table nesting in email clients.
    // Email clients (Gmail, Outlook) stop inheriting parent <td> styles after a nested <table>,
    // so each paragraph needs its own font-family, font-size, color and line-height.
    $font_family = get_option('mailpn_font_family', 'Arial, sans-serif');
    $font_size   = get_option('mailpn_font_size_desktop', '14');
    $text_color  = get_option('mailpn_text_color', '#333333');
    $line_height = get_option('mailpn_line_height', '1.4');

    $p_inline = 'font-family:' . esc_attr($font_family) . ';font-size:' . esc_attr($font_size) . 'px;color:' . esc_attr($text_color) . ';line-height:' . esc_attr($line_height) . ';';

    $content = preg_replace_callback(
      '/<p(\s[^>]*)?>/',
      function($matches) use ($p_inline) {
        $attrs = isset($matches[1]) ? $matches[1] : '';
        // Merge with existing style attribute if present
        if (preg_match('/style=["\']([^"\']*)["\']/', $attrs, $style_matches)) {
          $existing = rtrim($style_matches[1], '; ');
          $merged = $existing . ';' . $p_inline;
          $attrs = str_replace($style_matches[0], 'style="' . $merged . '"', $attrs);
        } else {
          $attrs .= ' style="' . $p_inline . '"';
        }
        return '<p' . $attrs . '>';
      },
      $content
    );

    // Also apply inline styles to <li> elements
    $content = preg_replace_callback(
      '/<li(\s[^>]*)?>/',
      function($matches) use ($p_inline) {
        $attrs = isset($matches[1]) ? $matches[1] : '';
        if (preg_match('/style=["\']([^"\']*)["\']/', $attrs, $style_matches)) {
          $existing = rtrim($style_matches[1], '; ');
          $merged = $existing . ';' . $p_inline;
          $attrs = str_replace($style_matches[0], 'style="' . $merged . '"', $attrs);
        } else {
          $attrs .= ' style="' . $p_inline . '"';
        }
        return '<li' . $attrs . '>';
      },
      $content
    );

    return $content;
  }

  public function mailpn_template($mailpn_subject, $mailpn_content, $mailpn_socials, $mailpn_legal_name, $mailpn_legal_address, $mailpn_user_to, $mailpn_id = 0, $mailpn_subtitle = '', $mailpn_view_token = '') {
    $mailpn_template_css = file_get_contents(MAILPN_DIR . 'assets/css/mail-template.css');

    // Get design settings
    $main_color = get_option('mailpn_links_color', '#2271b1');
    $font_family = get_option('mailpn_font_family', 'Arial, sans-serif');
    $font_size_desktop = get_option('mailpn_font_size_desktop', '14');
    $font_size_mobile = get_option('mailpn_font_size_mobile', '14');
    $heading_h1 = get_option('mailpn_heading_size_h1', '22');
    $heading_h2 = get_option('mailpn_heading_size_h2', '18');
    $heading_h3 = get_option('mailpn_heading_size_h3', '16');
    $line_height = get_option('mailpn_line_height', '1.4');
    $bg_color = get_option('mailpn_background_color', '#ffffff');
    $text_color = get_option('mailpn_text_color', '#333333');
    $button_bg = get_option('mailpn_button_bg_color');
    // Fall back to main color when button bg is empty or default white
    if (empty($button_bg) || $button_bg === '#ffffff') {
      $button_bg = $main_color;
    }
    $button_text = get_option('mailpn_button_text_color', '#ffffff');
    $button_radius = get_option('mailpn_button_border_radius', '4');
    $header_bg = get_option('mailpn_header_bg_color', '#ffffff');
    $footer_bg = get_option('mailpn_footer_bg_color', '#ffffff');
    $footer_text = get_option('mailpn_footer_text_color', '#6c757d');

    // Replace CSS template tokens with actual values
    $mailpn_template_css = str_replace(
      ['{{FONT_FAMILY}}', '{{BG_COLOR}}', '{{MAIN_COLOR}}', '{{BUTTON_BG}}', '{{BUTTON_TEXT}}', '{{BUTTON_RADIUS}}', '{{HEADER_BG}}', '{{FOOTER_BG}}', '{{FOOTER_TEXT}}', '{{FONT_SIZE_MOBILE}}', '{{HEADING_H1}}', '{{HEADING_H2}}', '{{HEADING_H3}}', '{{LINE_HEIGHT}}'],
      [$font_family, $bg_color, $main_color, $button_bg, $button_text, $button_radius . 'px', $header_bg, $footer_bg, $footer_text, $font_size_mobile, $heading_h1, $heading_h2, $heading_h3, $line_height],
      $mailpn_template_css
    );

    $mailpn_max_width = get_option('mailpn_max_width');
    $mailpn_max_width_val = (!empty($mailpn_max_width) && is_numeric($mailpn_max_width)) ? intval($mailpn_max_width) : 700;

    // Process content to add inline styles to WordPress buttons
    $mailpn_content = $this->mailpn_process_buttons_for_email($mailpn_content);

    ob_start();
    ?>
      <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
      <html xmlns="http://www.w3.org/1999/xhtml">
        <head>
          <meta name="viewport" content="width=device-width, initial-scale=1.0" />
          <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
          <title><?php echo esc_html($mailpn_subject); ?></title>
          <style type="text/css">
            <?php echo wp_strip_all_tags($mailpn_template_css); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS output inside style tag ?>
          </style>
        </head>

        <body class="mailpn-content" style="margin:0;padding:0;font-family:<?php echo esc_attr($font_family); ?>;font-size:<?php echo esc_attr($font_size_desktop); ?>px;color:<?php echo esc_attr($text_color); ?>;line-height:<?php echo esc_attr($line_height); ?>;background-color:<?php echo esc_attr($bg_color); ?>;">
          <table class="mailpn-table-main" cellpadding="0" cellspacing="0" border="0" align="center" style="width:100%;max-width:<?php echo esc_attr($mailpn_max_width_val); ?>px;margin:0 auto;font-family:<?php echo esc_attr($font_family); ?>;background-color:<?php echo esc_attr($bg_color); ?>;">
            <tbody>
              <?php if (!empty(get_option('mailpn_image_header'))): ?>
                <tr style="text-align:center;background-color:<?php echo esc_attr($header_bg); ?>;">
                  <td class="text-align-center mailpn-mb-30" align="center" style="background-color:<?php echo esc_attr($header_bg); ?>;">
                    <a target="_blank" href="<?php echo esc_url(home_url()); ?>" class="mailpn-header-image" style="color:<?php echo esc_attr($main_color); ?>;text-decoration:none;"><img src="<?php echo esc_url(wp_get_attachment_image_src(get_option('mailpn_image_header'), 'full')[0]); ?>" border="0" alt="<?php echo esc_attr($mailpn_legal_name); ?>" style="max-height:150px;max-width:100%;width:auto;margin-right:5px;margin-left:5px;margin-bottom:30px;"></a>
                  </td>
                </tr>
              <?php endif ?>

              <?php if (!empty($mailpn_subject) || !empty($mailpn_subtitle)): ?>
                <tr style="text-align:center;">
                  <td style="padding:20px 20px 10px 20px;">
                    <?php if (!empty($mailpn_subject)): ?>
                      <h1 style="margin:0 0 10px 0;font-size:28px;font-weight:600;color:<?php echo esc_attr($text_color); ?>;line-height:1.3;font-family:<?php echo esc_attr($font_family); ?>;"><?php echo esc_html($mailpn_subject); ?></h1>
                    <?php endif; ?>
                    <?php if (!empty($mailpn_subtitle)): ?>
                      <h2 style="margin:0;font-size:18px;font-weight:400;color:<?php echo esc_attr($text_color); ?>;line-height:1.5;font-family:<?php echo esc_attr($font_family); ?>;"><?php echo esc_html($mailpn_subtitle); ?></h2>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endif; ?>

              <tr style="text-align:left;">
                <td class="mailpn-content" style="font-family:<?php echo esc_attr($font_family); ?>;font-size:<?php echo esc_attr($font_size_desktop); ?>px;color:<?php echo esc_attr($text_color); ?>;line-height:<?php echo esc_attr($line_height); ?>;padding:20px;">
                  <?php self::mailpn_begin_mail_context(); echo do_shortcode($mailpn_content); self::mailpn_end_mail_context(); ?>
                </td>
              </tr>

              <?php if (!empty($mailpn_socials)): ?>
                <tr>
                  <td>
                    <p><?php esc_html_e('Follow us to keep in touch.', 'mailpn'); ?></p>
                  </td>
                </tr>

                <tr>
                  <table class="mailpn-table-social" align="center">
                    <tr>
                      <?php foreach ($mailpn_socials as $mailpn_social_name => $mailpn_social_data): ?>
                        <td class="mailpn-td-social">
                          <div align="center">
                            <a target="_blank" href="<?php echo esc_url($mailpn_social_data['url']); ?>" class="<?php echo esc_attr($mailpn_social_name); ?>"><img src="<?php echo esc_url($mailpn_social_data['img_src']); ?>" alt="<?php echo esc_attr($mailpn_social_name); ?>" class="mailpn-social-img"></a>
                          </div>
                        </td>
                      <?php endforeach ?>
                    </tr>
                  </table>
                </tr>
              <?php endif ?>

              <?php if (!empty(get_option('mailpn_image_footer'))): ?>
                <tr style="background-color:<?php echo esc_attr($footer_bg); ?>;">
                  <td class="text-align-center" align="center" style="background-color:<?php echo esc_attr($footer_bg); ?>;">
                    <a target="_blank" href="<?php echo esc_url(home_url()); ?>" class="mailpn-header-image"><img src="<?php echo esc_url(wp_get_attachment_image_src(get_option('mailpn_image_footer'), 'full')[0]); ?>" border="0" alt="<?php echo esc_attr($mailpn_legal_name); ?>" style="height:50px;max-width:100%;width:auto;margin-right:5px;margin-left:5px;"></a>
                  </td>
                </tr>
              <?php endif ?>

              <tr style="background-color:<?php echo esc_attr($footer_bg); ?>;">
                <td width="100%" valign="top" align="center" style="background-color:<?php echo esc_attr($footer_bg); ?>;">
                  <div style="padding:20px;font-family:<?php echo esc_attr($font_family); ?>;color:<?php echo esc_attr($footer_text); ?>;" class="mailpn-td-footer text-align-center">
                    <small class="text-align-center" style="color:<?php echo esc_attr($footer_text); ?>;">
                      <p>© <?php echo esc_html($mailpn_legal_name); ?> <?php echo esc_html(gmdate('Y')); ?>.<br><?php esc_html_e('All rights reserved', 'mailpn'); ?>.</p>
                      <p><?php 
                        $footer_reason = get_option('mailpn_footer_reason');
                        echo !empty($footer_reason) 
                          ? esc_html($footer_reason) 
                          : esc_html__('You receive this email for your relationship with the project.', 'mailpn');
                      ?></p>

                      <?php if (class_exists('USERSPN') && !empty($mailpn_user_to)): ?>
                        <table align="center">
                          <tr>
                            <td align="center">
                              <?php // Signed token, not a nonce: this link is opened logged out, long after any nonce has expired; the popup_open handler verifies the token. ?>
                              <a href="<?php echo esc_url(add_query_arg(['mailpn_action' => 'popup_open', 'mailpn_popup' => 'userspn-profile-popup', 'mailpn_tab' => 'notifications', 'user_id' => $mailpn_user_to, 't' => wp_hash('popup|' . $mailpn_user_to)], home_url())); ?>"><small><?php esc_html_e('Manage subscription', 'mailpn'); ?></small></a>
                            </td>
                            
                            <td></td>

                            <td align="center">
                              <?php if (!filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL)): ?>
                                <?php echo wp_kses_post(self::mailpn_subscription_unsubscribe_btn($mailpn_user_to)); ?>
                              <?php endif ?>
                            </td>
                          </tr>
                        </table>
                      <?php endif ?>

                      <?php if (!empty($mailpn_user_to) && !filter_var($mailpn_user_to, FILTER_VALIDATE_EMAIL) && class_exists('MAILPN_Phase2')): ?>
                        <p>
                          <a href="<?php echo esc_url(MAILPN_Phase2::preferences_url($mailpn_user_to)); ?>">
                            <small><?php esc_html_e('Manage email preferences', 'mailpn'); ?></small>
                          </a>
                        </p>
                      <?php endif ?>

                      <?php if (!empty($mailpn_view_token)): ?>
                        <p>
                          <a href="<?php echo esc_url(home_url('wp-json/mailpn/v1/view/' . $mailpn_view_token)); ?>"
                             style="color:<?php echo esc_attr($main_color); ?>;">
                            <?php esc_html_e('View in browser', 'mailpn'); ?>
                          </a>
                        </p>
                      <?php endif ?>

                      <p><?php echo esc_html($mailpn_legal_address); ?></p>
                    </small>
                  </div>
                </td>
                <?php if (get_option('mailpn_open_tracking') == 'on'): ?>
                <td>
                  <img src="<?php echo esc_url(home_url('wp-json/mailpn/v1/track/' . $mailpn_user_to . '/' . $mailpn_id . '?t=' . wp_hash('open|' . $mailpn_user_to . '|' . $mailpn_id))); ?>" width="1" height="1" alt="" style="display:none;" />
                </td>
                <?php endif; ?>
              </tr>
            </tbody>
          </table>
        </body>
      </html> 
    <?php
    $mailpn_return_string = ob_get_contents(); 
    ob_end_clean(); 
    return $mailpn_return_string;
  }

  /**
   * Register the tracking pixel endpoint
   */
  public function register_tracking_endpoint() {
    // Public by design: email clients have no WordPress session, so no
    // nonce is possible. Both routes are authenticated by signed,
    // unguessable tokens instead (open-pixel HMAC / view token).
    register_rest_route('mailpn/v1', '/track/(?P<user_id>\d+)/(?P<mail_id>\d+)', [
      'methods' => 'GET',
      'callback' => [$this, 'handle_tracking_pixel'],
      'permission_callback' => '__return_true'
    ]);

    register_rest_route('mailpn/v1', '/view/(?P<token>[a-zA-Z0-9]{32})', [
      'methods' => 'GET',
      'callback' => [$this, 'handle_view_in_browser'],
      'permission_callback' => '__return_true',
    ]);
  }

  /**
   * Handle the tracking pixel request
   */
  public function handle_tracking_pixel($request) {
    $user_id = absint($request->get_param('user_id'));
    $mail_id = absint($request->get_param('mail_id'));

    // Signed pixel (1.0.121): a present-but-invalid token never marks an
    // open. A missing token is only accepted during the 30-day
    // compatibility window for emails sent before the update, and those
    // opens are flagged separately on the record.
    $mailpn_pixel_token = $request->get_param('t');
    $mailpn_pixel_unsigned = false;
    if (is_string($mailpn_pixel_token) && $mailpn_pixel_token !== '') {
      $mailpn_pixel_valid = hash_equals(wp_hash('open|' . $user_id . '|' . $mail_id), $mailpn_pixel_token);
    } else {
      $mailpn_unsigned_until = intval(get_option('mailpn_open_tracking_unsigned_until', 0));
      // Fail closed: no window configured (0) means unsigned pixels are
      // not accepted; the window is set on first admin load after update.
      $mailpn_pixel_valid = ($mailpn_unsigned_until > 0 && time() <= $mailpn_unsigned_until);
      $mailpn_pixel_unsigned = $mailpn_pixel_valid;
    }

    // Build meta query based on whether we have a specific mail_id
    $meta_query = [
      [
        'key' => 'mailpn_rec_to',
        'value' => $user_id
      ]
    ];

    // If we have a specific mail_id, add it to the query
    if (!empty($mail_id)) {
      $meta_query[] = [
        'key' => 'mailpn_rec_mail_id',
        'value' => $mail_id
      ];
    }
    
    // Get the email record
    $args = [
      'post_type' => 'mailpn_rec',
      'posts_per_page' => 1,
      'meta_query' => $meta_query,
      'orderby' => 'date',
      'order' => 'DESC'
    ];
    
    $query = new WP_Query($args);
    
    if ($mailpn_pixel_valid && $query->have_posts()) {
      $post = $query->posts[0];

      // Update the email open status
      update_post_meta($post->ID, 'mailpn_rec_opened', true);
      update_post_meta($post->ID, 'mailpn_rec_opened_at', current_time('mysql'));
      if (class_exists('MAILPN_Phase2')) {
        MAILPN_Phase2::on_open($user_id, $mail_id, $post->ID);
      }
      if ($mailpn_pixel_unsigned) {
        update_post_meta($post->ID, '_mailpn_opened_unsigned', '1');
      }
    }
    
    // Return a 1x1 transparent pixel
    header('Content-Type: image/gif');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Use a predefined constant for the 1x1 transparent GIF
    echo "\x47\x49\x46\x38\x39\x61\x01\x00\x01\x00\x80\x00\x00\xff\xff\xff\x00\x00\x00\x21\xf9\x04\x01\x00\x00\x00\x00\x2c\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02\x44\x01\x00\x3b";
    exit;
  }

  public function handle_view_in_browser($request) {
    $token = sanitize_text_field((string) $request->get_param('token'));

    if (empty($token) || !preg_match('/^[a-zA-Z0-9]{32}$/', $token)) {
      return new WP_Error('invalid_token', __('Invalid token.', 'mailpn'), ['status' => 400]);
    }

    $args = [
      'post_type' => 'mailpn_rec',
      'posts_per_page' => 1,
      'post_status' => 'publish',
      'meta_query' => [
        [
          'key' => 'mailpn_rec_view_token',
          'value' => $token,
        ],
      ],
    ];

    $query = new WP_Query($args);

    if (!$query->have_posts()) {
      return new WP_Error('not_found', __('Email not found.', 'mailpn'), ['status' => 404]);
    }

    $post = $query->posts[0];

    // Constant-time comparison against the stored token.
    $stored_token = get_post_meta($post->ID, 'mailpn_rec_view_token', true);
    if (!is_string($stored_token) || !hash_equals($stored_token, $token)) {
      return new WP_Error('not_found', __('Email not found.', 'mailpn'), ['status' => 404]);
    }

    // View links expire 90 days after sending.
    $sent_datetime = get_post_meta($post->ID, 'mailpn_rec_sent_datetime', true);
    if (!empty($sent_datetime)) {
      $expired = strtotime($sent_datetime) + 90 * DAY_IN_SECONDS < current_time('timestamp');
    } else {
      $expired = get_post_time('U', true, $post) + 90 * DAY_IN_SECONDS < time();
    }
    if ($expired) {
      return new WP_Error('expired', __('This email view link has expired.', 'mailpn'), ['status' => 410]);
    }

    // Mark as opened
    update_post_meta($post->ID, 'mailpn_rec_opened', true);
    if (class_exists('MAILPN_Phase2')) {
      MAILPN_Phase2::on_open(
        intval(get_post_meta($post->ID, 'mailpn_rec_to', true)),
        intval(get_post_meta($post->ID, 'mailpn_rec_mail_id', true)),
        $post->ID
      );
    }
    if (empty(get_post_meta($post->ID, 'mailpn_rec_opened_at', true))) {
      update_post_meta($post->ID, 'mailpn_rec_opened_at', current_time('mysql'));
    }

    $html = get_post_meta($post->ID, 'mailpn_rec_content_html', true);

    if (empty($html)) {
      return new WP_Error('no_content', __('Email content not available.', 'mailpn'), ['status' => 404]);
    }

    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    // The stored email HTML is served from the site origin: keep it
    // rendering (inline styles, remote images and fonts) but block
    // scripts, forms, plugins and any navigation it may carry.
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src https: http: data:; media-src https: http:; style-src 'unsafe-inline' https: http:; font-src https: http: data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Full HTML email template
    exit;
  }

  public function mailpn_user_name($atts) {
    $atts = shortcode_atts([
      'user_id' => 0,
    ], $atts);
    $user_id = $atts['user_id'];

    // MP-6: same disclosure rule as mailpn_text() — this fallback
    // chain ends in the user's email address, so it is personal
    // data outside an email composition.
    if (!self::mailpn_may_disclose_user($user_id)) {
      return '';
    }

    if (!empty($user_id)) {
      $user_info = get_userdata($user_id);

      if (!empty($user_info->first_name)) {
        return $user_info->first_name;
      }else if (!empty($user_info->last_name)) {
        return $user_info->last_name;
      }else if (!empty($user_info->user_nicename)){
        return $user_info->user_nicename;
      }else{
        return $user_info->user_email;
      }
    }
  }

  public function mailpn_post_name($atts) {
    $atts = shortcode_atts([
      'post_id' => 0,
    ], $atts);
    $post_id = $atts['post_id'];

    if (!empty($post_id)) {
      ob_start();
      ?>
        <a href="<?php echo esc_url(get_permalink($post_id)); ?>"><strong><?php echo esc_html(get_the_title($post_id)); ?></strong></a>
      <?php
      $wph_return_string = ob_get_contents(); 
      ob_end_clean(); 
      return $wph_return_string;
    }
  }

  public function mailpn_new_contents($atts) {
    $atts = shortcode_atts([
      'post_id' => 0,
      'mail_id' => 0,
    ], $atts);

    $post_id = $atts['post_id'];
    $mail_id = intval($atts['mail_id']);

    // Read CPT and period from the mail template (mail_id) or fallback to post_id.
    $source_id = $mail_id ? $mail_id : $post_id;

    if (empty($source_id)) {
      return '';
    }

    $post_type = get_post_meta($source_id, 'mailpn_updated_content_cpt', true);
    if (empty($post_type)) {
      $post_type = 'post';
    }

    $posts_atts = [
      'fields' => 'ids',
      'numberposts' => 20,
      'post_type' => $post_type,
      'post_status' => 'publish',
      'orderby' => 'publish_date',
      'order' => 'DESC',
    ];

    // Apply date filter based on the mail template's period configuration.
    if ($mail_id) {
      $days = self::mailpn_get_period_days($mail_id);
      if ($days > 0) {
        $posts_atts['date_query'] = [['after' => $days . ' days ago']];
      }
    }

    if (class_exists('Polylang')) {
      $posts_atts['lang'] = pll_current_language('slug');
    }

    $posts = get_posts($posts_atts);

    if (empty($posts)) {
      return '';
    }

    ob_start();
    foreach ($posts as $mail_post_id) {
      ?>
        <div class="mailpn-email-list-item">
          <a href="<?php echo esc_url(get_permalink($mail_post_id)); ?>" class="mailpn-email-link"><?php echo esc_html(get_the_title($mail_post_id)); ?></a>
        </div>
      <?php
    }
    return ob_get_clean();
  }

  /**
   * Calculate how many days back to query based on a mail template's period config.
   *
   * @param int $mail_id The mail template post ID.
   * @return int Number of days (0 means no filter).
   */
  public static function mailpn_get_period_days($mail_id) {
    $mail_type = get_post_meta($mail_id, 'mailpn_type', true);

    // Periodic emails: mailpn_periodic_period.
    if ($mail_type === 'email_periodic') {
      $period = get_post_meta($mail_id, 'mailpn_periodic_period', true);
      return self::mailpn_period_to_days($period);
    }

    // Published content emails: mailpn_updated_content_period.
    if ($mail_type === 'email_published_content') {
      $when = get_post_meta($mail_id, 'mailpn_updated_content', true);

      if ($when === 'email_published_content_period') {
        $period = get_post_meta($mail_id, 'mailpn_updated_content_period', true);
        return self::mailpn_period_to_days($period);
      }

      // "Each new content" → no date filter (just the latest).
      return 0;
    }

    // Welcome / delay-based: value + unit.
    $delay_prefixes = [
      'email_welcome'                    => 'mailpn_welcome_delay',
      'email_woocommerce_purchase'       => 'mailpn_woocommerce_purchase_delay',
      'email_woocommerce_abandoned_cart'  => 'mailpn_woocommerce_abandoned_cart_delay',
    ];

    if (isset($delay_prefixes[$mail_type])) {
      $prefix = $delay_prefixes[$mail_type];
      $value  = intval(get_post_meta($mail_id, $prefix . '_value', true));
      $unit   = get_post_meta($mail_id, $prefix . '_unit', true);
      if ($value > 0 && $unit) {
        return self::mailpn_delay_to_days($value, $unit);
      }
    }

    return 7; // Default: weekly.
  }

  /**
   * Convert a period keyword (hourly/daily/weekly/monthly/yearly) to days.
   */
  private static function mailpn_period_to_days($period) {
    switch ($period) {
      case 'hourly':  return 1;
      case 'daily':   return 1;
      case 'weekly':  return 7;
      case 'monthly': return 30;
      case 'yearly':  return 365;
      default:        return 7;
    }
  }

  /**
   * Convert a delay value + unit to days.
   */
  private static function mailpn_delay_to_days($value, $unit) {
    switch ($unit) {
      case 'minutes': return 1;
      case 'hours':   return max(1, intval($value / 24));
      case 'days':    return $value;
      case 'weeks':   return $value * 7;
      case 'months':  return $value * 30;
      case 'years':   return $value * 365;
      default:        return 7;
    }
  }

  public function mailpn_tools($atts) {
    /* echo do_shortcode('[mailpn-tools post_id="1"]'); */
    $atts = shortcode_atts([
      'post_id' => 0,
    ], $atts);
    $post_id = $atts['post_id'];

    if (empty($post_id)) {
      return false;
    }

    $mailpn_type = get_post_meta($post_id, 'mailpn_type', true);

    ob_start();
    ?>
      <?php if (in_array($mailpn_type, ['email_one_time', 'email_published_content', 'email_coded', 'email_periodic', 'woo_product_buyers'])): ?>
        <?php $mailpn_status = get_post_meta($post_id, 'mailpn_status', true); ?>
        
        <?php if ($mailpn_status == 'sent'): ?>
          <?php
            $mailpn_timestamps = get_post_meta($post_id, 'mailpn_timestamp_sent', true);
            $last_sent = !empty($mailpn_timestamps) && is_array($mailpn_timestamps) ? end($mailpn_timestamps) : '';
            $emails_sent_count = count(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => ['any'], 'meta_key' => 'mailpn_rec_mail_id', 'meta_value' => $post_id, 'orderby' => 'ID', 'order' => 'ASC']));

            // Check for errors in both mailpn_error option and mailpn_rec records
            $mailpn_errors = get_option('mailpn_error');
            $has_validation_errors = !empty($mailpn_errors[$post_id]);

            // Count actual send failures (excluding users who already have successful sends)
            $error_recs = get_posts([
              'fields'      => 'ids',
              'numberposts' => -1,
              'post_type'   => 'mailpn_rec',
              'post_status' => 'publish',
              'meta_query'  => [
                'relation' => 'AND',
                ['key' => 'mailpn_rec_mail_id', 'value' => $post_id],
                ['key' => 'mailpn_rec_error', 'value' => '', 'compare' => '!='],
              ],
            ]);

            $send_failure_count = 0;
            $failed_user_ids = [];

            if (!empty($error_recs)) {
              foreach ($error_recs as $rec_id) {
                $user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);

                // Skip if we already counted this user
                if (in_array($user_id, $failed_user_ids)) {
                  continue;
                }

                // Get ALL records for this user and mail_id
                $all_user_recs = get_posts([
                  'fields'      => 'ids',
                  'numberposts' => -1,
                  'post_type'   => 'mailpn_rec',
                  'post_status' => 'publish',
                  'meta_query'  => [
                    'relation' => 'AND',
                    ['key' => 'mailpn_rec_mail_id', 'value' => $post_id],
                    ['key' => 'mailpn_rec_to', 'value' => $user_id],
                  ],
                ]);

                // Check if any record has no error
                $has_successful = false;
                foreach ($all_user_recs as $user_rec_id) {
                  $rec_error = get_post_meta($user_rec_id, 'mailpn_rec_error', true);
                  if (empty($rec_error)) {
                    $has_successful = true;
                    break;
                  }
                }

                if (!$has_successful) {
                  $failed_user_ids[] = $user_id;
                  $send_failure_count++;
                }
              }
            }

            $has_errors = $has_validation_errors || $send_failure_count > 0;
            $total_errors = ($has_validation_errors ? count($mailpn_errors[$post_id]) : 0) + $send_failure_count;
          ?>
          <div class="mailpn-status-card mailpn-status-sent">
            <div class="mailpn-status-header">
              <i class="material-icons-outlined">check_circle</i>
              <span class="mailpn-status-label"><?php esc_html_e('Sent', 'mailpn'); ?></span>
            </div>
            <div class="mailpn-status-body">
              <div class="mailpn-status-stats">
                <?php if (!empty($last_sent)): ?>
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">schedule</i> <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $last_sent)); ?></span>
                <?php endif; ?>
                <span class="mailpn-status-stat"><i class="material-icons-outlined">mail</i> <?php echo esc_html($emails_sent_count); ?> <?php esc_html_e('emails sent', 'mailpn'); ?></span>
                <?php if ($mailpn_type === 'email_periodic' && !empty($last_sent)): ?>
                  <?php
                    $periodic_period = get_post_meta($post_id, 'mailpn_periodic_period', true);
                    $periodic_interval = MAILPN_Cron::mailpn_periodic_interval_seconds_static($periodic_period);
                    $next_send = $last_sent + $periodic_interval;
                    $period_labels = [
                      'hourly'  => __('Hourly', 'mailpn'),
                      'daily'   => __('Daily', 'mailpn'),
                      'weekly'  => __('Weekly', 'mailpn'),
                      'monthly' => __('Monthly', 'mailpn'),
                      'yearly'  => __('Yearly', 'mailpn'),
                    ];
                    $period_label = isset($period_labels[$periodic_period]) ? $period_labels[$periodic_period] : $period_labels['weekly'];
                  ?>
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">update</i> <?php esc_html_e('Next send:', 'mailpn'); ?> <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_send)); ?></span>
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">repeat</i> <?php echo esc_html($period_label); ?></span>
                <?php endif; ?>
              </div>

              <?php if ($has_errors): ?>
                <div class="mailpn-status-errors">
                  <p class="mailpn-status-error-msg">
                    <i class="material-icons-outlined">warning</i>
                    <?php
                      printf(
                        /* translators: %d: number of errors that occurred */
                        esc_html(_n('%d error occurred during sending.', '%d errors occurred during sending.', $total_errors, 'mailpn')),
                        intval($total_errors)
                      );
                    ?>
                  </p>
                  <p class="mailpn-status-error-hint">
                    <?php esc_html_e('Click "Resend errors" button below to retry sending to all failed recipients.', 'mailpn'); ?>
                  </p>
                </div>
              <?php endif; ?>
            </div>
            <div class="mailpn-status-actions">
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('History', 'mailpn'); ?></span>
                <a href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_rec&mailpn_type_filter=' . $mailpn_type)); ?>" target="_blank" class="mailpn-action-link">
                  
                  <?php esc_html_e('View submissions', 'mailpn'); ?>
                </a>
              </div>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('Send', 'mailpn'); ?></span>
                <?php if ($mailpn_type === 'email_periodic'): ?>
                  <a href="#" data-mailpn-post-id="<?php echo esc_attr($post_id); ?>" class="mailpn-action-link mailpn-btn-force-send-periodic">
                    
                    <?php esc_html_e('Force send now', 'mailpn'); ?>
                  </a>
                <?php endif; ?>
                <a href="#" data-mailpn-post-id="<?php echo esc_attr($post_id); ?>" class="mailpn-action-link mailpn-btn-resend-all">
                  
                  <?php esc_html_e('Resend to all', 'mailpn'); ?>
                </a>
                <?php if ($has_errors): ?>
                  <a href="#" data-mailpn-post-id="<?php echo esc_attr($post_id); ?>" class="mailpn-action-link mailpn-btn-error-resend">
                    
                    <?php esc_html_e('Resend errors', 'mailpn'); ?>
                  </a>
                <?php endif; ?>
              </div>
              <?php if (is_user_logged_in()): $current_user = wp_get_current_user(); ?>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('Testing', 'mailpn'); ?></span>
                <a href="#" class="mailpn-action-link mailpn-btn-test-email"
                  data-mailpn-post-id="<?php echo esc_attr($post_id); ?>"
                  data-mailpn-user-id="<?php echo esc_attr($current_user->ID); ?>">
                  
                  <?php esc_html_e('Send test email', 'mailpn'); ?>
                </a>
                <span class="mailpn-action-link-desc"><?php esc_html_e('Sends to your email, bypassing queue', 'mailpn'); ?></span>
              </div>
              <?php endif; ?>
              <?php esc_html(MAILPN_Data::mailpn_loader()); ?>
            </div>
          </div>

        <?php elseif ($mailpn_status == 'queue'): ?>
          <?php
            $mailpn_queue_data = get_option('mailpn_queue');
            $emails_pending = !empty($mailpn_queue_data[$post_id]) ? count($mailpn_queue_data[$post_id]) : 0;
            $emails_sent = count(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => ['any'], 'meta_key' => 'mailpn_rec_mail_id', 'meta_value' => $post_id, 'orderby' => 'ID', 'order' => 'ASC']));
            $emails_total = $emails_pending + $emails_sent;
            $progress_pct = $emails_total > 0 ? round(($emails_sent * 100) / $emails_total, 1) : 0;
            $mails_sent_every_ten_minutes = (!empty(get_option('mailpn_sent_every_ten_minutes'))) ? get_option('mailpn_sent_every_ten_minutes') : 5;
          ?>
          <div class="mailpn-status-card mailpn-status-queue">
            <div class="mailpn-status-header">
              <i class="material-icons-outlined">send</i>
              <span class="mailpn-status-label"><?php esc_html_e('Sending...', 'mailpn'); ?></span>
            </div>
            <div class="mailpn-status-body">
              <div class="mailpn-queue-progress-track">
                <div class="mailpn-queue-progress-fill" style="width:<?php echo esc_attr($progress_pct); ?>%"></div>
              </div>
              <div class="mailpn-status-stats">
                <span class="mailpn-status-stat"><strong><?php echo esc_html($emails_sent); ?></strong> <?php esc_html_e('of', 'mailpn'); ?> <strong><?php echo esc_html($emails_total); ?></strong> <?php esc_html_e('emails sent', 'mailpn'); ?> (<?php echo esc_html($progress_pct); ?>%)</span>
                <span class="mailpn-status-stat mailpn-status-rate"><i class="material-icons-outlined">speed</i> <?php echo esc_html($mails_sent_every_ten_minutes); ?> <?php esc_html_e('emails every ten minutes', 'mailpn'); ?></span>
                <?php if ($emails_pending > 0 && $mails_sent_every_ten_minutes > 0): ?>
                  <?php
                    // Calculate estimated completion time
                    $cycles_needed = ceil($emails_pending / $mails_sent_every_ten_minutes);
                    $minutes_needed = $cycles_needed * 10;
                    $completion_time = time() + ($minutes_needed * 60);
                    $completion_date = wp_date(get_option('date_format') . ' ' . get_option('time_format'), $completion_time);

                    // Calculate time remaining in a human-readable format
                    $hours = floor($minutes_needed / 60);
                    $mins = $minutes_needed % 60;
                    if ($hours > 0) {
                      /* translators: %s: number of hours */
                      $time_remaining = sprintf(_n('%s hour', '%s hours', $hours, 'mailpn'), $hours);
                      if ($mins > 0) {
                        /* translators: %s: number of minutes */
                        $time_remaining .= ' ' . sprintf(_n('%s minute', '%s minutes', $mins, 'mailpn'), $mins);
                      }
                    } else {
                      /* translators: %s: number of minutes */
                      $time_remaining = sprintf(_n('%s minute', '%s minutes', $mins, 'mailpn'), $mins);
                    }
                  ?>
                  <span class="mailpn-status-stat mailpn-status-eta"><i class="material-icons-outlined">schedule</i> <?php /* translators: %1$s: estimated completion date, %2$s: time remaining */ printf(esc_html__('Estimated completion: %1$s (%2$s)', 'mailpn'), '<strong>' . esc_html($completion_date) . '</strong>', esc_html($time_remaining)); ?></span>
                <?php endif; ?>
                <?php if ($mailpn_type === 'email_periodic'): ?>
                  <?php
                    $periodic_period_q = get_post_meta($post_id, 'mailpn_periodic_period', true);
                    $periodic_interval_q = MAILPN_Cron::mailpn_periodic_interval_seconds_static($periodic_period_q);
                    $next_send_q = time() + $periodic_interval_q;
                    $period_labels_q = [
                      'hourly'  => __('Hourly', 'mailpn'),
                      'daily'   => __('Daily', 'mailpn'),
                      'weekly'  => __('Weekly', 'mailpn'),
                      'monthly' => __('Monthly', 'mailpn'),
                      'yearly'  => __('Yearly', 'mailpn'),
                    ];
                    $period_label_q = isset($period_labels_q[$periodic_period_q]) ? $period_labels_q[$periodic_period_q] : $period_labels_q['weekly'];
                  ?>
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">repeat</i> <?php echo esc_html($period_label_q); ?></span>
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">update</i> <?php esc_html_e('Next send:', 'mailpn'); ?> <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_send_q)); ?></span>
                <?php endif; ?>
              </div>
            </div>
            <?php if (!empty(get_option('mailpn_queue_paused'))): ?>
              <?php
                $pause_timestamp = get_option('mailpn_queue_paused');
                $paused_by_errors = get_option('mailpn_queue_paused_by_errors');
                $consecutive_errors = get_option('mailpn_consecutive_errors_count', 0);
                $consecutive_limit = intval(get_option('mailpn_consecutive_errors_limit', 10));
                if ($consecutive_limit <= 0) {
                  $consecutive_limit = 10;
                }
              ?>
              <div class="mailpn-status-paused">
                <div class="mailpn-status-paused-header">
                  <i class="material-icons-outlined">pause_circle</i>
                  <strong><?php esc_html_e('Queue Paused', 'mailpn'); ?></strong>
                </div>
                <div class="mailpn-status-paused-body">
                  <?php if ($paused_by_errors): ?>
                    <p><?php
                      printf(
                      /* translators: %1$d: number of consecutive errors, %2$d: maximum error limit */
                      esc_html__('Sending stopped automatically due to %1$d consecutive errors (limit: %2$d).', 'mailpn'),
                      intval($consecutive_errors),
                      intval($consecutive_limit)
                    ); ?></p>
                    <p><?php esc_html_e('This usually indicates a server capacity issue or SMTP configuration problem.', 'mailpn'); ?></p>
                  <?php else: ?>
                    <p><?php esc_html_e('The mail queue is paused. This may be due to reaching the daily sending limit.', 'mailpn'); ?></p>
                  <?php endif; ?>
                  <div class="mailpn-status-paused-actions">
                    <a href="#" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-queue-details" data-mail-id="<?php echo esc_attr($post_id); ?>">
                      <?php esc_html_e('View Queue Details', 'mailpn'); ?>
                    </a>
                    <?php if ($paused_by_errors): ?>
                      <a href="#" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-btn-resume-queue" data-mail-id="<?php echo esc_attr($post_id); ?>">
                        <?php esc_html_e('Resume Queue', 'mailpn'); ?>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>
            <div class="mailpn-status-actions">
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('History', 'mailpn'); ?></span>
                <a href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_rec&mailpn_type_filter=' . $mailpn_type)); ?>" target="_blank" class="mailpn-action-link">
                  
                  <?php esc_html_e('View submissions', 'mailpn'); ?>
                </a>
              </div>
              <?php if ($mailpn_type === 'email_periodic'): ?>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('Send', 'mailpn'); ?></span>
                <a href="#" data-mailpn-post-id="<?php echo esc_attr($post_id); ?>" class="mailpn-action-link mailpn-btn-force-send-periodic">
                  
                  <?php esc_html_e('Force send now', 'mailpn'); ?>
                </a>
              </div>
              <?php endif; ?>
              <?php if (is_user_logged_in()): $current_user = wp_get_current_user(); ?>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('Testing', 'mailpn'); ?></span>
                <a href="#" class="mailpn-action-link mailpn-btn-test-email"
                  data-mailpn-post-id="<?php echo esc_attr($post_id); ?>"
                  data-mailpn-user-id="<?php echo esc_attr($current_user->ID); ?>">
                  
                  <?php esc_html_e('Send test email', 'mailpn'); ?>
                </a>
                <span class="mailpn-action-link-desc"><?php esc_html_e('Sends to your email, bypassing queue', 'mailpn'); ?></span>
              </div>
              <?php endif; ?>
              <?php esc_html(MAILPN_Data::mailpn_loader()); ?>
            </div>
          </div>

        <?php else: ?>
          <div class="mailpn-status-card mailpn-status-draft">
            <div class="mailpn-status-header">
              <i class="material-icons-outlined">drafts</i>
              <?php if ($mailpn_type === 'email_periodic' && get_post_status($post_id) === 'publish'): ?>
                <span class="mailpn-status-label"><?php esc_html_e('Scheduled — will be sent on the next cron cycle.', 'mailpn'); ?></span>
              <?php else: ?>
                <span class="mailpn-status-label"><?php esc_html_e('Publish or update to begin sending.', 'mailpn'); ?></span>
              <?php endif; ?>
            </div>
            <?php if ($mailpn_type === 'email_periodic' && get_post_status($post_id) === 'publish'): ?>
              <?php
                $periodic_period = get_post_meta($post_id, 'mailpn_periodic_period', true);
                $period_labels = [
                  'hourly'  => __('Hourly', 'mailpn'),
                  'daily'   => __('Daily', 'mailpn'),
                  'weekly'  => __('Weekly', 'mailpn'),
                  'monthly' => __('Monthly', 'mailpn'),
                  'yearly'  => __('Yearly', 'mailpn'),
                ];
                $period_label = isset($period_labels[$periodic_period]) ? $period_labels[$periodic_period] : $period_labels['weekly'];
              ?>
              <div class="mailpn-status-body">
                <div class="mailpn-status-stats">
                  <span class="mailpn-status-stat"><i class="material-icons-outlined">repeat</i> <?php echo esc_html($period_label); ?></span>
                </div>
              </div>
            <?php endif; ?>
            <?php if (is_user_logged_in()): $current_user = wp_get_current_user(); ?>
              <div class="mailpn-status-actions mailpn-mt-8">
                <?php if ($mailpn_type === 'email_periodic' && get_post_status($post_id) === 'publish'): ?>
                <div class="mailpn-actions-group">
                  <span class="mailpn-actions-group-label"><?php esc_html_e('Send', 'mailpn'); ?></span>
                  <a href="#" data-mailpn-post-id="<?php echo esc_attr($post_id); ?>" class="mailpn-action-link mailpn-btn-force-send-periodic">
                    
                    <?php esc_html_e('Force send now', 'mailpn'); ?>
                  </a>
                </div>
                <?php endif; ?>
                <div class="mailpn-actions-group">
                  <span class="mailpn-actions-group-label"><?php esc_html_e('Testing', 'mailpn'); ?></span>
                  <a href="#" class="mailpn-action-link mailpn-btn-test-email"
                    data-mailpn-post-id="<?php echo esc_attr($post_id); ?>"
                    data-mailpn-user-id="<?php echo esc_attr($current_user->ID); ?>">
                    
                    <?php esc_html_e('Send test email', 'mailpn'); ?>
                  </a>
                  <span class="mailpn-action-link-desc"><?php esc_html_e('Sends to your email, bypassing queue', 'mailpn'); ?></span>
                </div>
                <?php esc_html(MAILPN_Data::mailpn_loader()); ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (in_array($mailpn_type, ['email_published_content'])): ?>
          <?php
            $post_type = !empty(get_post_meta($post_id, 'mailpn_updated_content_cpt', true)) ? get_post_meta($post_id, 'mailpn_updated_content_cpt', true) : 'post';

            $posts_atts = [
              'fields' => 'ids',
              'numberposts' => -1,
              'post_type' => $post_type,
              'post_status' => 'future',
              'orderby' => 'publish_date',
              'order' => 'ASC',
            ];
            
            if (class_exists('Polylang')) {
              $posts_atts['lang'] = pll_current_language('slug');
            }
            
            $posts = get_posts($posts_atts);
          ?>
            <h3><?php esc_html_e('Any content you publish in the post type selected will be sent.', 'mailpn'); ?></h3>
            
            <?php if (!empty($posts)): ?>
              <h3><?php esc_html_e('Also there are new contents to be published in the future and sent by email.', 'mailpn'); ?></h3>

              <ul class="mailpn-ml-20">
                <?php foreach ($posts as $post_id): ?>
                  <li>
                    <span><i class="material-icons-outlined mailpn-font-size-20 mailpn-vertical-align-middle">calendar_today</i> <?php echo esc_html(gmdate(get_option('date_format') . ' ' . get_option('time_format'), strtotime(get_post($post_id)->post_date))); ?></span>
                    <a href="<?php echo esc_url(get_permalink($post_id)); ?>" target="_blank"><?php echo esc_html(get_the_title($post_id)); ?></a>  
                  </li>
                <?php endforeach ?>
              </ul>
              
            <?php endif ?>
        <?php endif ?>
      <?php endif ?>

      <?php // The legacy 'woo_product_buyers' type belongs to the
      // first block above (1.0.165): it was added to that block's
      // list in 1.0.162 but never to this exclusion list, so legacy
      // campaigns rendered both status cards — the "Publish or
      // update" header and the Testing group twice. Excluding it
      // here leaves the first block as its only render.
      if (!in_array($mailpn_type, ['email_one_time', 'email_published_content', 'email_coded', 'email_periodic', 'woo_product_buyers'])): ?>
        <?php
          $fallback_status = get_post_meta($post_id, 'mailpn_status', true);
          $fallback_sent_count = count(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => ['any'], 'meta_key' => 'mailpn_rec_mail_id', 'meta_value' => $post_id]));
          $fallback_timestamps = get_post_meta($post_id, 'mailpn_timestamp_sent', true);
          $fallback_last_sent = !empty($fallback_timestamps) && is_array($fallback_timestamps) ? end($fallback_timestamps) : '';
          $fallback_wp_status = get_post_status($post_id);
        ?>
        <div class="mailpn-status-card <?php echo $fallback_wp_status === 'publish' ? 'mailpn-status-sent' : 'mailpn-status-draft'; ?>">
          <div class="mailpn-status-header">
            <?php if ($fallback_wp_status === 'publish'): ?>
              <i class="material-icons-outlined">bolt</i>
              <span class="mailpn-status-label"><?php esc_html_e('Active — triggered automatically by events.', 'mailpn'); ?></span>
            <?php else: ?>
              <i class="material-icons-outlined">drafts</i>
              <span class="mailpn-status-label"><?php esc_html_e('Publish or update to begin sending.', 'mailpn'); ?></span>
            <?php endif; ?>
          </div>
          <?php if ($fallback_sent_count > 0 || !empty($fallback_last_sent)): ?>
          <div class="mailpn-status-body">
            <div class="mailpn-status-stats">
              <?php if ($fallback_sent_count > 0): ?>
                <span class="mailpn-status-stat"><i class="material-icons-outlined">mail</i> <?php echo esc_html($fallback_sent_count); ?> <?php esc_html_e('emails sent', 'mailpn'); ?></span>
              <?php endif; ?>
              <?php if (!empty($fallback_last_sent)): ?>
                <span class="mailpn-status-stat"><i class="material-icons-outlined">schedule</i> <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $fallback_last_sent)); ?></span>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <?php
          // Scheduled welcome emails for this template
          if (in_array($mailpn_type, ['email_welcome', 'newsletter_welcome'])) {
            $scheduled_welcome = get_option('mailpn_scheduled_welcome_emails', []);
            if (!is_array($scheduled_welcome)) {
              $scheduled_welcome = [];
            }
            $pending_for_tpl = [];
            foreach ($scheduled_welcome as $entry) {
              if (!empty($entry['email_id']) && intval($entry['email_id']) === intval($post_id)) {
                $pending_for_tpl[] = $entry;
              }
            }
            usort($pending_for_tpl, function($a, $b) {
              return ($a['scheduled_time'] ?? 0) - ($b['scheduled_time'] ?? 0);
            });

            if (!empty($pending_for_tpl)) {
              $now_ts = time();
              ?>
              <div class="mailpn-status-body mailpn-section-body">
                <h4 class="mailpn-section-header-mini">
                  <i class="material-icons-outlined mailpn-icon-size-18">schedule_send</i>
                  <?php /* translators: %d: number of scheduled sends */ echo esc_html(sprintf(__('Scheduled sends (%d)', 'mailpn'), count($pending_for_tpl))); ?>
                </h4>
                <table class="mailpn-emails-table mailpn-emails-table-compact">
                  <thead>
                    <tr>
                      <th class="mailpn-table-header-muted"><?php esc_html_e('User', 'mailpn'); ?></th>
                      <th class="mailpn-table-header-muted"><?php esc_html_e('Scheduled date', 'mailpn'); ?></th>
                      <th class="mailpn-table-header-muted"><?php esc_html_e('Time remaining', 'mailpn'); ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach (array_slice($pending_for_tpl, 0, 10) as $sched_entry):
                      $sched_user = get_userdata($sched_entry['user_id']);
                      $sched_time = $sched_entry['scheduled_time'];
                      $sched_diff = $sched_time - $now_ts;
                      if ($sched_diff <= 0) {
                        $sched_remaining = __('Imminent', 'mailpn');
                      } elseif ($sched_diff < HOUR_IN_SECONDS) {
                        /* translators: %d: number of minutes remaining */
                        $sched_remaining = sprintf(__('%d min', 'mailpn'), max(1, intval($sched_diff / 60)));
                      } elseif ($sched_diff < DAY_IN_SECONDS) {
                        /* translators: %d: number of hours remaining */
                        $sched_remaining = sprintf(__('%d hours', 'mailpn'), intval($sched_diff / HOUR_IN_SECONDS));
                      } else {
                        /* translators: %d: number of days remaining */
                        $sched_remaining = sprintf(__('%d days', 'mailpn'), intval($sched_diff / DAY_IN_SECONDS));
                      }
                    ?>
                    <tr>
                      <td class="mailpn-table-cell-normal">
                        <?php if ($sched_user): ?>
                          <i class="material-icons-outlined mailpn-icon-size-14 mailpn-vertical-align-middle mailpn-icon-gray">person</i>
                          <?php echo esc_html($sched_user->display_name); ?>
                          <span class="mailpn-user-email-small">(<?php echo esc_html($sched_user->user_email); ?>)</span>
                        <?php else: ?>
                          <?php /* translators: %d: user ID of the deleted user */ ?>
                          <span class="mailpn-user-email-small"><?php echo esc_html(sprintf(__('User #%d (deleted)', 'mailpn'), $sched_entry['user_id'])); ?></span>
                        <?php endif; ?>
                      </td>
                      <td class="mailpn-table-cell-normal">
                        <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $sched_time)); ?>
                      </td>
                      <td class="mailpn-table-cell-normal mailpn-icon-gray">
                        <?php echo esc_html($sched_remaining); ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($pending_for_tpl) > 10): ?>
                    <tr>
                      <td colspan="3" class="mailpn-table-cell-empty">
                        <?php /* translators: %d: number of additional scheduled sends not shown */ echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($pending_for_tpl) - 10)); ?>
                      </td>
                    </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
              <?php
            }

            // Pending registrations
            $pending_regs = get_option('mailpn_pending_welcome_registrations', []);
            if (!is_array($pending_regs)) {
              $pending_regs = [];
            }
            $unprocessed_regs = [];
            foreach ($pending_regs as $reg) {
              if (empty($reg['processed'])) {
                $reg_u = get_userdata($reg['user_id']);
                if ($reg_u && MAILPN_Mailing::mailpn_user_matches_distribution($post_id, $reg['user_id'])) {
                  $unprocessed_regs[] = $reg;
                }
              }
            }
            if (!empty($unprocessed_regs)) {
              ?>
              <div class="mailpn-status-body mailpn-mt-12">
                <h4 class="mailpn-section-header-mini">
                  <i class="material-icons-outlined mailpn-font-size-18">pending</i>
                  <?php /* translators: %d: number of pending registrations */ echo esc_html(sprintf(__('Pending registrations (%d)', 'mailpn'), count($unprocessed_regs))); ?>
                </h4>
                <table class="mailpn-emails-table mailpn-emails-table-compact">
                  <tbody>
                    <?php foreach (array_slice($unprocessed_regs, 0, 10) as $preg):
                      $preg_user = get_userdata($preg['user_id']);
                    ?>
                    <tr>
                      <td class="mailpn-table-td-default mailpn-font-size-13">
                        <i class="material-icons-outlined mailpn-icon-size-14 mailpn-vertical-align-middle mailpn-icon-warning">person</i>
                        <?php echo esc_html($preg_user->display_name); ?>
                        <span class="mailpn-table-td-pending-email">(<?php echo esc_html($preg_user->user_email); ?>)</span>
                      </td>
                      <td class="mailpn-table-td-default mailpn-font-size-13 mailpn-color-muted">
                        <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $preg['registration_time'])); ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (count($unprocessed_regs) > 10): ?>
                    <tr>
                      <td colspan="2" class="mailpn-table-cell-empty">
                        <?php /* translators: %d: number of additional pending registrations not shown */ echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($unprocessed_regs) - 10)); ?>
                      </td>
                    </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
              <?php
            }
          }
          ?>

          <?php if (is_user_logged_in()): $current_user = wp_get_current_user(); ?>
            <div class="mailpn-status-actions">
              <?php if ($fallback_sent_count > 0): ?>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('History', 'mailpn'); ?></span>
                <a href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_rec&mailpn_type_filter=' . $mailpn_type)); ?>" target="_blank" class="mailpn-action-link">
                  
                  <?php esc_html_e('View submissions', 'mailpn'); ?>
                </a>
              </div>
              <?php endif; ?>
              <div class="mailpn-actions-group">
                <span class="mailpn-actions-group-label"><?php esc_html_e('Testing', 'mailpn'); ?></span>
                <a href="#" class="mailpn-action-link mailpn-btn-test-email"
                  data-mailpn-post-id="<?php echo esc_attr($post_id); ?>"
                  data-mailpn-user-id="<?php echo esc_attr($current_user->ID); ?>">
                  
                  <?php esc_html_e('Send test email', 'mailpn'); ?>
                </a>
                <span class="mailpn-action-link-desc"><?php esc_html_e('Sends to your email, bypassing queue', 'mailpn'); ?></span>
              </div>
              <?php esc_html(MAILPN_Data::mailpn_loader()); ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php
    $mailpn_return_string = ob_get_contents();
    ob_end_clean();
    return $mailpn_return_string;
  }

  public function mailpn_resend_errors($post_id) {
    $users_to_retry = [];

    // 1. Get errors from mailpn_error option (pre-send validation errors)
    $mailpn_error = get_option('mailpn_error');
    $mailpn_error_data = $mailpn_error[$post_id];

    if (!empty($mailpn_error_data)) {
      foreach ($mailpn_error_data as $unique_id => $mailpn_error_data) {
        $user_id = $mailpn_error_data['mailpn_user_to'];
        if (!in_array($user_id, $users_to_retry)) {
          $users_to_retry[] = $user_id;
        }
      }
    }

    // 2. Get errors from mailpn_rec (actual send failures)
    $error_recs = get_posts([
      'fields'      => 'ids',
      'numberposts' => -1,
      'post_type'   => 'mailpn_rec',
      'post_status' => 'publish',
      'meta_query'  => [
        'relation' => 'AND',
        ['key' => 'mailpn_rec_mail_id', 'value' => $post_id],
        ['key' => 'mailpn_rec_error', 'value' => '', 'compare' => '!='],
      ],
    ]);

    if (!empty($error_recs)) {
      foreach ($error_recs as $rec_id) {
        $user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);

        // Get ALL records for this user and mail_id
        $all_user_recs = get_posts([
          'fields'      => 'ids',
          'numberposts' => -1,
          'post_type'   => 'mailpn_rec',
          'post_status' => 'publish',
          'meta_query'  => [
            'relation' => 'AND',
            ['key' => 'mailpn_rec_mail_id', 'value' => $post_id],
            ['key' => 'mailpn_rec_to', 'value' => $user_id],
          ],
        ]);

        // Check if any record has no error (successful send)
        $has_successful = false;
        foreach ($all_user_recs as $user_rec_id) {
          $rec_error = get_post_meta($user_rec_id, 'mailpn_rec_error', true);
          if (empty($rec_error)) {
            $has_successful = true;
            break;
          }
        }

        // Only add to retry list if user doesn't have a successful send
        if (!$has_successful && !empty($user_id) && !in_array($user_id, $users_to_retry)) {
          $users_to_retry[] = $user_id;
        }

        // Delete the error record in any case to clean up
        wp_delete_post($rec_id, true);
      }
    }

    // 3. Add all users with errors back to the queue
    foreach ($users_to_retry as $user_id) {
      self::mailpn_queue_add($post_id, $user_id);
    }

    // 4. Reset consecutive errors counter
    delete_option('mailpn_consecutive_errors_count');

    // 5. Resume queue if it was paused by errors
    if (get_option('mailpn_queue_paused_by_errors')) {
      delete_option('mailpn_queue_paused');
      delete_option('mailpn_queue_paused_by_errors');
      delete_option('mailpn_queue_paused_manual');
    }

    // 6. Clear mailpn_error option for this mail
    $mailpn_error[$post_id] = [];
    update_option('mailpn_error', $mailpn_error);
  }

  public function mailpn_resend_all($post_id) {
    $users_to = self::mailpn_get_users_to($post_id);

    if (!empty($users_to)) {
      // Delete existing mailpn_rec records for this mail so mailpn_once_mailed does not block
      $existing_recs = get_posts([
        'fields'      => 'ids',
        'numberposts' => -1,
        'post_type'   => 'mailpn_rec',
        'post_status' => ['any'],
        'meta_key'    => 'mailpn_rec_mail_id',
        'meta_value'  => $post_id,
        'orderby'     => 'ID',
        'order'       => 'ASC',
      ]);

      if (!empty($existing_recs)) {
        foreach ($existing_recs as $rec_id) {
          wp_delete_post($rec_id, true);
        }
      }

      // Re-enqueue each user
      foreach ($users_to as $user_id) {
        self::mailpn_queue_add($post_id, $user_id);
      }
    }
  }

  /**
   * Display floating queue status button for admins
   */
  public static function mailpn_queue_status_button() {
    // Only show for administrators
    if (!current_user_can('manage_options')) {
      return;
    }

    // Check if there's an active queue
    $queue_data = get_option('mailpn_queue', []);
    if (empty($queue_data)) {
      return;
    }

    $queue_paused = get_option('mailpn_queue_paused');
    $total_pending = 0;
    foreach ($queue_data as $mail_id => $users) {
      if (!empty($users)) {
        $total_pending += count($users);
      }
    }

    if ($total_pending === 0) {
      return;
    }

    $status_class = empty($queue_paused) ? 'mailpn-queue-btn-active' : 'mailpn-queue-btn-paused';
    $status_icon = empty($queue_paused) ? 'send' : 'pause_circle';

    // Corporate colour: the site's configured MailPN colour, exposed
    // as a CSS variable so the button follows each site's branding.
    $mailpn_float_color = sanitize_hex_color((string) get_option('mailpn_links_color'));
    $mailpn_float_style = '';
    if (!empty($mailpn_float_color)) {
      $mailpn_float_style = ' style="--mailpn-float-bg: ' . esc_attr($mailpn_float_color) . '"';
    }
    ?>
    <div id="mailpn-queue-status-float" class="mailpn-queue-float-button <?php echo esc_attr($status_class); ?>"<?php echo $mailpn_float_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attribute built from a sanitized hex colour only. ?>>
      <button type="button" class="mailpn-queue-float-btn" id="mailpn-open-queue-status" aria-label="<?php echo esc_attr(sprintf(/* translators: %d: number of pending emails. */ __('Open email queue status, %d pending', 'mailpn'), (int) $total_pending)); ?>">
        <i class="material-icons-outlined" aria-hidden="true"><?php echo esc_html($status_icon); ?></i>
        <span class="mailpn-queue-count"><?php echo esc_html($total_pending); ?></span>
      </button>
    </div>
    <?php
  }

  public function mailpn_subscription_unsubscribe_btn($user_id){
    ob_start();

    $url = add_query_arg([
        'mailpn_action' => 'subscription-unsubscribe',
        'user' => $user_id,
        'list' => 0,
        't' => wp_hash('unsub|' . $user_id . '|0'),
      ],
      home_url('/')
    );
    ?>
      <a href="<?php echo esc_url($url); ?>"><small><?php esc_html_e('Unsubscribe', 'mailpn'); ?></small></a>
    <?php
    $mailpn_return_string = ob_get_contents(); 
    ob_end_clean(); 
    return $mailpn_return_string;
  }

  /**
   * Whether a PHPMailer error is a temporary SMTP rejection (relay
   * throttling, rate limiting or a refused MAIL FROM), as opposed to
   * a permanent failure for that recipient. Temporary rejections hit
   * every recipient equally, so the queue pauses and retries later
   * instead of dropping recipients one by one.
   *
   * @param string $error_message PHPMailer ErrorInfo text.
   * @return bool
   */
  public static function mailpn_is_temporary_smtp_error($error_message) {
    if (!is_string($error_message) || $error_message === '') {
      return false;
    }

    // SMTP 45x replies are temporary by definition (rate limiting
    // replies such as 450/451 4.7.1 included).
    if (preg_match('/\b45[0-2]\b/', $error_message)) {
      return true;
    }

    $temporary_needles = [
      'ratelimit',
      'rate limit',
      'too many messages',
      'try again later',
      'temporarily deferred',
      'mail from command failed',
    ];
    foreach ($temporary_needles as $needle) {
      if (stripos($error_message, $needle) !== false) {
        return true;
      }
    }

    return false;
  }

  public function mailpn_queue_process() {
    $mailpn_queue = get_option('mailpn_queue');
    $mailpn_queue_paused = get_option('mailpn_queue_paused');
    $mailing_counter = 0;

    // Check if we need to reset the daily counter
    $last_reset_date = get_option('mailpn_mails_sent_today_last_reset');
    $current_date = gmdate('Y-m-d');
    if ($last_reset_date !== $current_date) {
      delete_option('mailpn_mails_sent_today');
      update_option('mailpn_mails_sent_today_last_reset', $current_date);
    }

    $mailpn_mails_sent_today = get_option('mailpn_mails_sent_today', 0);
    $mails_sent_every_ten_minutes = get_option('mailpn_sent_every_ten_minutes', 5);
    $mails_sent_every_day = get_option('mailpn_sent_every_day', 500);

    // Get consecutive errors counter and limit. The stored limit can
    // be an empty string when the settings field was saved blank;
    // intval('') is 0 and the "limit > 0" check below would then
    // disable the circuit breaker entirely, so an empty or invalid
    // stored value falls back to the documented default of 10.
    $consecutive_errors_count = get_option('mailpn_consecutive_errors_count', 0);
    $consecutive_errors_limit = intval(get_option('mailpn_consecutive_errors_limit', 10));
    if ($consecutive_errors_limit <= 0) {
      $consecutive_errors_limit = 10;
    }

    if (!empty($mailpn_queue)) {
      if (empty($mailpn_queue_paused)) {
        // Prioritize non-timed emails: process immediate emails first, timed emails after
        $immediate_queue = [];
        $timed_queue = [];
        foreach ($mailpn_queue as $mail_id => $mail_users) {
          if (get_post_meta($mail_id, 'mailpn_time', true) === 'on') {
            $timed_queue[$mail_id] = $mail_users;
          } else {
            $immediate_queue[$mail_id] = $mail_users;
          }
        }
        $sorted_queue = $immediate_queue + $timed_queue;

        foreach ($sorted_queue as $mail_id => $mail_users) {
          if (!empty($mail_users)) {
            // Time window check: skip this template if outside its time window
            if (get_post_meta($mail_id, 'mailpn_time', true) === 'on') {
              $mailpn_now = time();
              $date_start = get_post_meta($mail_id, 'mailpn_date_start', true);
              $time_start = get_post_meta($mail_id, 'mailpn_time_start', true);
              $date_end   = get_post_meta($mail_id, 'mailpn_date_end', true);
              $time_end   = get_post_meta($mail_id, 'mailpn_time_end', true);

              // Before start: keep emails in queue, skip to next template
              if (!empty($date_start)) {
                $start_string = $date_start . (!empty($time_start) ? ' ' . $time_start : ' 00:00');
                $start_timestamp = strtotime($start_string);
                if ($start_timestamp && $mailpn_now < $start_timestamp) {
                  continue;
                }
              }

              // After end: remove all users from queue and mark as expired
              if (!empty($date_end)) {
                $end_string = $date_end . (!empty($time_end) ? ' ' . $time_end : ' 23:59');
                $end_timestamp = strtotime($end_string);
                if ($end_timestamp && $mailpn_now > $end_timestamp) {
                  unset($mailpn_queue[$mail_id]);
                  update_option('mailpn_queue', $mailpn_queue);
                  update_post_meta($mail_id, 'mailpn_status', 'expired');
                  if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log(sprintf('MAILPN: Email template ID %d expired - time window ended (%s)', $mail_id, $end_string)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
                  }
                  continue;
                }
              }
            }

            foreach ($mail_users as $user_id) {
              // Log debug info before sending
              self::mailpn_log_send_attempt($mail_id, $user_id, 'queue_process');

              $mail_result = do_shortcode('[mailpn-sender mailpn_user_to="' . $user_id . '" mailpn_id="' . $mail_id . '"]');

              // Track consecutive errors - distinguish between real errors and validation skips
              if ($mail_result && $mail_result !== 'skipped') {
                // Success: reset consecutive errors counter
                $consecutive_errors_count = 0;
                update_option('mailpn_consecutive_errors_count', 0);
              } elseif ($mail_result === 'skipped') {
                // Skipped due to validation (not published, empty content, etc.)
                // Don't count as error, just remove from queue
                if (defined('WP_DEBUG') && WP_DEBUG) {
                  error_log(sprintf('MAILPN: Email skipped (validation issue) - Mail ID: %d, User ID: %d', $mail_id, $user_id)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
                }
                // Don't increment error counter for validation issues
                // The email will be removed from queue below (continues processing)
              } else {
                // A temporary SMTP rejection (relay throttling such as
                // a 450/451 rate limit, or a refused MAIL FROM) is not
                // this recipient's fault: pause the queue at once and
                // keep the recipient queued for a later retry instead
                // of dropping them and burning through the whole queue
                // against a relay that is refusing everything.
                $mailpn_last_smtp_error = '';
                if (isset($GLOBALS['mailpn_last_error']) && is_array($GLOBALS['mailpn_last_error']) && isset($GLOBALS['mailpn_last_error']['phpmailer_error'])) {
                  $mailpn_last_smtp_error = (string) $GLOBALS['mailpn_last_error']['phpmailer_error'];
                }
                if ($mailpn_last_smtp_error !== '' && self::mailpn_is_temporary_smtp_error($mailpn_last_smtp_error)) {
                  update_option('mailpn_queue_paused', time());
                  update_option('mailpn_queue_paused_by_errors', time());
                  // Automatic pause: it keeps the 24-hour auto-expiry,
                  // so any stale manual-pause flag must not apply.
                  delete_option('mailpn_queue_paused_manual');
                  update_option('mailpn_queue', $mailpn_queue);
                  return false;
                }

                // Real sending error: increment consecutive errors counter
                $consecutive_errors_count++;
                update_option('mailpn_consecutive_errors_count', $consecutive_errors_count);

                // Check if we've reached the limit (only for real errors)
                if ($consecutive_errors_limit > 0 && $consecutive_errors_count >= $consecutive_errors_limit) {
                  // Pause the queue
                  update_option('mailpn_queue_paused', time());
                  update_option('mailpn_queue_paused_by_errors', time());
                  // Automatic pause: keeps the 24-hour auto-expiry.
                  delete_option('mailpn_queue_paused_manual');

                  // Send email to admin
                  $admin_email = get_option('admin_email');
                  $site_name = get_bloginfo('name');
                  /* translators: %s: site name */
                  $subject = sprintf(__('[%s] Email sending stopped due to consecutive errors', 'mailpn'), $site_name);

                  $message = sprintf(
                    /* translators: %1$d: number of consecutive errors, %2$s: template ID, %3$s: template name, %4$s: site URL */
                    __( 'The email sending process has been automatically paused due to %1$d consecutive errors.

This usually indicates a server capacity issue or SMTP configuration problem.

Please check your email server settings and use the Resend errors button to resume sending when the issue is resolved.

Template ID: %2$s
Template: %3$s

Site: %4$s', 'mailpn' ),
                    $consecutive_errors_count,
                    $mail_id,
                    get_the_title($mail_id),
                    home_url()
                  );

                  wp_mail($admin_email, $subject, $message);

                  // Update queue and exit
                  update_option('mailpn_queue', $mailpn_queue);
                  return false;
                }
              }

              // Remove this user from the queue
              $user_key = array_search($user_id, $mailpn_queue[$mail_id]);
              if ($user_key !== false) {
                unset($mailpn_queue[$mail_id][$user_key]);
              }

              // If the queue for this mail_id is now empty, mark the mail as sent
              // and update the timestamp. This is the correct place to do it
              // (after unset) because the previous "$index == count - 1" check
              // was broken: foreach $index is the array KEY, not position, so
              // after unsets keys become sparse and the check never matched.
              if (empty($mailpn_queue[$mail_id])) {
                unset($mailpn_queue[$mail_id]);

                update_post_meta($mail_id, 'mailpn_status', 'sent');

                $mailpn_meta_value = time();
                $existing_timestamps = get_post_meta($mail_id, 'mailpn_timestamp_sent', true);
                if (empty($existing_timestamps) || !is_array($existing_timestamps)) {
                  update_post_meta($mail_id, 'mailpn_timestamp_sent', [$mailpn_meta_value]);
                } else {
                  $existing_timestamps[] = $mailpn_meta_value;
                  update_post_meta($mail_id, 'mailpn_timestamp_sent', $existing_timestamps);
                }
              }

              if ($mail_result) {
                $mailing_counter++;
              }

              if ($mailing_counter >= $mails_sent_every_ten_minutes) {
                $mailpn_mails_sent_today = $mailpn_mails_sent_today + $mailing_counter;
                update_option('mailpn_mails_sent_today', $mailpn_mails_sent_today);
                update_option('mailpn_queue', $mailpn_queue);

                if ($mailpn_mails_sent_today >= ($mails_sent_every_day - $mails_sent_every_ten_minutes)) {
                  update_option('mailpn_queue_paused', strtotime('now'));
                  // Automatic daily-limit pause: it is expected to
                  // clear the next day, so it is not a manual pause.
                  delete_option('mailpn_queue_paused_manual');
                }

                return true;
              }
            }

            update_option('mailpn_queue', $mailpn_queue);
          }else{
            // Empty queue entry for this mail_id: clean it up and mark as sent
            // if the status was still 'queue' (meaning it was in progress).
            // Do NOT append a new timestamp if one was already added in the
            // same processing cycle (prevents duplicate timestamps that
            // otherwise would cause periodic emails to re-fire immediately).
            unset($mailpn_queue[$mail_id]);
            update_option('mailpn_queue', $mailpn_queue);

            $current_status = get_post_meta($mail_id, 'mailpn_status', true);
            if ($current_status === 'queue') {
              update_post_meta($mail_id, 'mailpn_status', 'sent');

              $existing_timestamps = get_post_meta($mail_id, 'mailpn_timestamp_sent', true);
              $last_ts = (!empty($existing_timestamps) && is_array($existing_timestamps)) ? end($existing_timestamps) : 0;
              // Only append a timestamp if none exists or the last one is older than 1 hour
              if (empty($last_ts) || (time() - $last_ts) > HOUR_IN_SECONDS) {
                $mailpn_meta_value = time();
                if (empty($existing_timestamps) || !is_array($existing_timestamps)) {
                  update_post_meta($mail_id, 'mailpn_timestamp_sent', [$mailpn_meta_value]);
                } else {
                  $existing_timestamps[] = $mailpn_meta_value;
                  update_post_meta($mail_id, 'mailpn_timestamp_sent', $existing_timestamps);
                }
              }
            }
          }
        }
      }else{
        // A manual pause (an admin pressed Pause) never expires on
        // its own: only an explicit resume lifts it. The 24-hour
        // auto-expiry below exists for the automatic pauses (daily
        // limit / error brake), which are expected to clear the
        // next day. Applying it to every pause silently resumed a
        // queue an admin had ordered to stay paused (campaign
        // 19449 on padresenlanube.com, 2026-12-27: the error-brake
        // pause of 2026-12-26 11:38 CET expired after 24 hours and
        // the ten-minute cron sent 25 more emails).
        if (!get_option('mailpn_queue_paused_manual') && ($mailpn_queue_paused + DAY_IN_SECONDS) < time()) {
          delete_option('mailpn_queue_paused');
          delete_option('mailpn_queue_paused_by_errors');
          delete_option('mailpn_mails_sent_today');
        }
      }
    }else{
      return false;
    }
  }

  /**
   * Log a send attempt for debugging purposes.
   *
   * Stores a rolling log entry with: why/source of send, timestamp, template
   * info, recipient info and history of previous sends of the same template
   * to the same user. Used to diagnose duplicate or unexpected sends.
   *
   * @param int|string $mail_id Mail template ID (0 for direct sends)
   * @param int|string $user_id Recipient user ID or raw email address
   * @param string     $source  Context describing why the send happened
   * @since 1.0.0
   */
  public static function mailpn_log_send_attempt($mail_id, $user_id, $source = 'unknown') {
    $log = get_option('mailpn_send_debug_log', []);

    if (!is_array($log)) {
      $log = [];
    }

    $user         = is_numeric($user_id) ? get_userdata(intval($user_id)) : null;
    $user_email   = $user ? $user->user_email : (filter_var($user_id, FILTER_VALIDATE_EMAIL) ? $user_id : 'unknown');
    $mail_type    = !empty($mail_id) ? get_post_meta($mail_id, 'mailpn_type', true) : 'direct';
    $mail_title   = !empty($mail_id) ? get_the_title($mail_id) : '';
    $mail_post_status = !empty($mail_id) ? get_post_status($mail_id) : '';

    // Look up previous successful sends of this mail_id to this user
    $previous_count = 0;
    $previous_dates = [];
    if (!empty($mail_id) && is_numeric($user_id)) {
      $previous_recs = get_posts([
        'fields'      => 'ids',
        'numberposts' => -1,
        'post_type'   => 'mailpn_rec',
        'post_status' => 'publish',
        'meta_query'  => [
          'relation' => 'AND',
          ['key' => 'mailpn_rec_mail_id', 'value' => $mail_id],
          ['key' => 'mailpn_rec_to',      'value' => $user_id],
        ],
        'orderby' => 'ID',
        'order'   => 'DESC',
      ]);

      $previous_count = count($previous_recs);

      // Capture up to 5 most recent send datetimes for context
      $slice = array_slice($previous_recs, 0, 5);
      foreach ($slice as $rec_id) {
        $dt = get_post_meta($rec_id, 'mailpn_rec_sent_datetime', true);
        if (!empty($dt)) {
          $previous_dates[] = $dt;
        }
      }
    }

    $log[] = [
      'timestamp'        => time(),
      'date'             => current_time('Y-m-d H:i:s'),
      'source'           => $source,
      'mail_id'          => $mail_id,
      'mail_type'        => $mail_type,
      'mail_title'       => $mail_title,
      'mail_post_status' => $mail_post_status,
      'user_id'          => $user_id,
      'user_email'       => $user_email,
      'previous_count'   => $previous_count,
      'previous_dates'   => $previous_dates,
    ];

    // Keep only the last 1000 entries to avoid unbounded growth
    if (count($log) > 1000) {
      $log = array_slice($log, -1000);
    }

    update_option('mailpn_send_debug_log', $log);
  }

  public function mailpn_queue_add($mail_id, $user_id) {
    $mailpn_queue = get_option('mailpn_queue');

    if (!empty($mail_id) && !empty($user_id)) {
      // Check if mail template is published - don't queue drafts
      $mail_post_status = get_post_status($mail_id);
      if ($mail_post_status !== 'publish') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
          error_log(sprintf('MAILPN: Attempted to queue email with template ID %d but status is "%s" (not published)', $mail_id, $mail_post_status)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        }
        return false;
      }

      // Phase 2 gate (1.0.130): pending double opt-in subscribers,
      // explicit opt-outs and frequency preferences are not queued.
      if (class_exists('MAILPN_Phase2') && !MAILPN_Phase2::can_send_to($mail_id, $user_id)) {
        return false;
      }

      // Suppression list: do not queue suppressed addresses (system
      // templates bypass, mirroring the send-time check)
      $mailpn_queue_type = get_post_meta($mail_id, 'mailpn_type', true);
      if (!in_array($mailpn_queue_type, ['email_password_reset', 'email_verify_code', 'email_welcome'], true)) {
        $mailpn_queue_email = '';
        if (filter_var($user_id, FILTER_VALIDATE_EMAIL)) {
          $mailpn_queue_email = $user_id;
        } elseif (is_numeric($user_id)) {
          $mailpn_queue_user = get_userdata($user_id);
          $mailpn_queue_email = $mailpn_queue_user ? $mailpn_queue_user->user_email : '';
        }
        if (!empty($mailpn_queue_email) && MAILPN_Suppression::is_suppressed($mailpn_queue_email)) {
          return false;
        }
      }

      // Check if user is blocked before adding to queue
      if (is_numeric($user_id)) {
        // Check notification status
        if (class_exists('USERSPN') && metadata_exists('user', $user_id, 'userspn_notifications') && get_user_meta($user_id, 'userspn_notifications', true) != 'on') {
          $mailpn_type = get_post_meta($mail_id, 'mailpn_type', true);
          $mailpn_system_types = ['email_password_reset', 'email_verify_code', 'email_welcome'];
          if (!in_array($mailpn_type, $mailpn_system_types, true)) {
            return false;
          }
        }

        // Check exception email lists
        $settings_plugin = new MAILPN_Settings();
        $mailpn_type = !empty($mailpn_type) ? $mailpn_type : get_post_meta($mail_id, 'mailpn_type', true);
        $mailpn_system_types = !empty($mailpn_system_types) ? $mailpn_system_types : ['email_password_reset', 'email_verify_code', 'email_welcome'];
        if (!in_array($mailpn_type, $mailpn_system_types, true) && $settings_plugin->mailpn_is_email_excepted($user_id)) {
          return false;
        }
      }
      if (empty($mailpn_queue)) {
        update_option('mailpn_queue', [$mail_id => [$user_id]]);
      }else{
        if (!array_key_exists($mail_id, $mailpn_queue) || (array_key_exists($mail_id, $mailpn_queue) && !in_array($user_id, $mailpn_queue[$mail_id]))) {
          if (!array_key_exists($mail_id, $mailpn_queue)) {
            $mailpn_queue[$mail_id] = [];
          }

          $mailpn_queue[$mail_id][] = $user_id;
          update_option('mailpn_queue', $mailpn_queue);
        }
      }

      return true;
    }

    return false;
  }

  public function mailpn_once_mailed($mail_id, $user_id, $mailpn_once, $mailpn_type) {
    if (!empty($user_id)) {
      if ($mailpn_type != 'email_verify_code') {
        // Only a successful send counts for the once-only rule (1.0.217).
        // A record left by a failed attempt (for example a relay rate-limit
        // rejection) carries a non-empty mailpn_rec_error and must not block
        // a later retry. The insert helper skips empty meta values, so a
        // successful record may have no mailpn_rec_error row at all: success
        // is therefore "error is empty OR the meta does not exist", the same
        // definition the resend-errors paths use via empty( get_post_meta() ).
        $mailpn_success_clause = [
          'relation' => 'OR',
          ['key' => 'mailpn_rec_error', 'value' => '', 'compare' => '='],
          ['key' => 'mailpn_rec_error', 'compare' => 'NOT EXISTS'],
        ];
        if ($mailpn_once) {
          if (!empty($mailpn_type) && !empty(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => 'publish', 'meta_query' => ['relation'  => 'AND', ['key' => 'mailpn_rec_type', 'value' => $mailpn_type, ], ['key' => 'mailpn_rec_to', 'value' => $user_id, ], $mailpn_success_clause, ], 'orderby' => 'ID', 'order' => 'ASC', ]))) {
            return true;
          }
        }else{
          if (((!empty($mail_id) && in_array(get_post_meta($mail_id, 'mailpn_type', true), ['email_one_time', 'email_welcome', 'newsletter_welcome', 'woo_product_buyers'])) || (in_array(get_post_meta($mail_id, 'mailpn_type', true), ['email_coded']) && get_post_meta($mail_id, 'mailpn_email_coded_once', true) == 'on')) && get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => 'publish', 'meta_query' => ['relation'  => 'AND', ['key' => 'mailpn_rec_mail_id', 'value' => $mail_id, ], ['key' => 'mailpn_rec_to', 'value' => $user_id, ], $mailpn_success_clause, ], 'orderby' => 'ID', 'order' => 'ASC', ])) {
            return true;
          }
        }
      }else{
        return false;
      }
    }

    return false;
  }

  /**
   * Read a campaign value, preferring an unsaved override.
   *
   * Used by mailpn_get_users_to() so the pre-send review (1.0.164)
   * can resolve the audience of the campaign exactly as it is
   * about to be sent, including form changes that are not saved
   * yet. With no override for the key, the stored post meta is
   * returned and behavior is unchanged.
   */
  private static function mailpn_meta_value($mail_id, $key, $overrides = []) {
    if (is_array($overrides) && array_key_exists($key, $overrides)) {
      return $overrides[$key];
    }
    return get_post_meta($mail_id, $key, true);
  }

  public static function mailpn_get_users_to($mail_id, $overrides = []) {
    if (get_post_type($mail_id) != 'mailpn_mail') {
      return false;
    }

    // Only get users for published mail templates. The pre-send
    // review passes overrides: it resolves the campaign as it will
    // be once published by the confirmed send, so the published
    // check does not apply to it.
    if (empty($overrides) && get_post_status($mail_id) !== 'publish') {
      if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf('MAILPN: Attempted to get users for template ID %d but status is "%s" (not published)', $mail_id, get_post_status($mail_id))); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
      }
      return false;
    }

    // Legacy branch (kept in 1.0.164): until 1.0.163 WooCommerce
    // product buyers were a mail TYPE whose audience came from the
    // mailpn_woo_product field, not from the distribution fields.
    // The type is no longer offered or editable, but a campaign
    // that still stores it keeps resolving exactly as before,
    // guest checkouts included. New campaigns pick buyers as a
    // distribution (woo_product / woo_category) below.
    if (self::mailpn_meta_value($mail_id, 'mailpn_type', $overrides) === 'woo_product_buyers') {
      $legacy_product_id = intval(self::mailpn_meta_value($mail_id, 'mailpn_woo_product', $overrides));
      return self::mailpn_get_woo_product_buyers($mail_id, $legacy_product_id);
    }

    $mail_distribution = self::mailpn_meta_value($mail_id, 'mailpn_distribution', $overrides);

    if ($mail_distribution == 'segment') {
      // Dynamic segment (1.0.130): membership is recalculated now,
      // at send/queue time, never stored as a static list.
      $segment_id = intval(self::mailpn_meta_value($mail_id, 'mailpn_distribution_segment', $overrides));
      $user_ids = ($segment_id && class_exists('MAILPN_Phase2'))
        ? MAILPN_Phase2::resolve_segment($segment_id) : [];
      return self::mailpn_filter_blocked_users($user_ids, $mail_id);
    }elseif ($mail_distribution == 'woo_product' || $mail_distribution == 'woo_category') {
      // WooCommerce buyers as recipients (1.0.164): resolved with
      // the segment engine, see mailpn_resolve_woo_distribution().
      $woo_target_id = intval(self::mailpn_meta_value($mail_id, $mail_distribution == 'woo_product' ? 'mailpn_distribution_woo_product' : 'mailpn_distribution_woo_category', $overrides));
      return self::mailpn_resolve_woo_distribution($mail_id, $mail_distribution == 'woo_product' ? 'product' : 'category', $woo_target_id);
    }elseif ($mail_distribution == 'private_role') {
      $user_ids = [];
      $mailpn_distribution_role = self::mailpn_meta_value($mail_id, 'mailpn_distribution_role', $overrides);

      if (!empty($mailpn_distribution_role)) {
        foreach ($mailpn_distribution_role as $role) {
          $users_role = get_users(['fields' => 'ids', 'number' => -1, 'role' => $role, 'orderby' => 'ID', 'order' => 'ASC']);

          if (!empty($users_role)) {
            foreach ($users_role as $user_id) {
              $user_ids[] = $user_id;
            }
          }
        }
      }

      // Sort all user IDs by ID to ensure consistent order
      sort($user_ids, SORT_NUMERIC);
      return self::mailpn_filter_blocked_users($user_ids, $mail_id);
    }elseif ($mail_distribution == 'private_user') {
      $user_ids = self::mailpn_meta_value($mail_id, 'mailpn_distribution_user', $overrides);

      // Sort user IDs if it's an array
      if (is_array($user_ids)) {
        sort($user_ids, SORT_NUMERIC);
      }

      return self::mailpn_filter_blocked_users($user_ids, $mail_id);
    }else{
      $user_ids = get_users(['fields' => 'ids', 'number' => -1, 'orderby' => 'ID', 'order' => 'ASC']);
      return self::mailpn_filter_blocked_users($user_ids, $mail_id);
    }
  }

  /**
   * Resolve a WooCommerce buyer distribution (1.0.164): users who
   * bought a product, or any product from a category.
   *
   * The distribution is translated into the equivalent dynamic
   * segment definition (one WooCommerce condition) and resolved
   * with MAILPN_Phase2::resolve_definition(), so order matching
   * lives in exactly one place (the segment engine) and is never
   * duplicated here. As with every segment, only registered users
   * can match: guest checkouts without an account are NOT reached
   * by this distribution (the retired 1.0.162 mail type did reach
   * them; see mailpn_get_woo_product_buyers()). The result passes
   * through the same blocked-users filter as the other
   * distributions.
   *
   * An empty or invalid target resolves to nobody on purpose:
   * resolve_definition() with no conditions would return every
   * eligible user, so the definition is never built without a
   * valid product/category ID.
   *
   * @param int    $mail_id   The mail template post ID.
   * @param string $kind      'product' or 'category'.
   * @param int    $target_id Product ID or product_cat term ID.
   * @return array User IDs.
   */
  private static function mailpn_resolve_woo_distribution($mail_id, $kind, $target_id) {
    if ($target_id <= 0 || !class_exists('MAILPN_Phase2')) {
      return [];
    }

    $condition = [
      'type' => 'woocommerce',
      'operator' => 'has',
      'woo_kind' => $kind === 'category' ? 'category' : 'product',
      'product_id' => $kind === 'product' ? $target_id : 0,
      'category_id' => $kind === 'category' ? $target_id : 0,
    ];
    $definition = MAILPN_Phase2::sanitize_definition(['match' => 'all', 'conditions' => [$condition]]);

    if (empty($definition['conditions'])) {
      return [];
    }

    $user_ids = MAILPN_Phase2::resolve_definition($definition);
    $filtered = self::mailpn_filter_blocked_users($user_ids, $mail_id);
    return is_array($filtered) ? $filtered : [];
  }

  /**
   * Resolve the audience of a "WooCommerce product buyers" campaign
   * (1.0.162): everyone who bought the product selected in the
   * campaign's mailpn_woo_product field.
   *
   * Orders are matched through the WooCommerce order items tables
   * (shared by the legacy and HPOS order storage) and each order is
   * then loaded with wc_get_order(), so only orders in a status
   * MailPN already treats as a real purchase count: the statuses
   * MAILPN_WooCommerce hooks its purchase automation on (completed,
   * processing) plus on-hold, which its user_order_still_exists()
   * accepts as a still valid purchase. The list is filterable with
   * mailpn_woo_product_buyers_order_statuses.
   *
   * Registered buyers are returned as user IDs (a guest checkout
   * whose billing email matches an account is resolved to that
   * account) and pass through the same blocked-users filter as
   * every other campaign type: Phase 2 opt-in/opt-out, UsersPN
   * notification preferences and the exception lists. Guest buyers
   * without an account are returned as email addresses, which the
   * queue and the sender already support, and are dropped here when
   * their address is on the suppression list (the queue and the
   * sender check suppression again before sending).
   *
   * @param int $mail_id    The mail template post ID.
   * @param int $product_id Optional product ID override (pre-send
   *                        review of an unsaved campaign); 0 reads
   *                        the stored mailpn_woo_product meta.
   * @return array User IDs (int) and guest email addresses (string),
   *               deduplicated by email address.
   */
  private static function mailpn_get_woo_product_buyers($mail_id, $product_id = 0) {
    if (!class_exists('WooCommerce')) {
      return [];
    }

    $product_id = $product_id > 0 ? $product_id : intval(get_post_meta($mail_id, 'mailpn_woo_product', true));

    if ($product_id <= 0) {
      return [];
    }

    $mailpn_order_statuses = apply_filters('mailpn_woo_product_buyers_order_statuses', ['completed', 'processing', 'on-hold']);

    if (!is_array($mailpn_order_statuses) || empty($mailpn_order_statuses)) {
      return [];
    }

    global $wpdb;

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Order items are the only index of orders by product; read-only lookup, result is consumed immediately.
    $mailpn_order_ids = $wpdb->get_col($wpdb->prepare(
      "SELECT DISTINCT items.order_id
       FROM {$wpdb->prefix}woocommerce_order_items AS items
       INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS itemmeta ON items.order_item_id = itemmeta.order_item_id
       WHERE items.order_item_type = 'line_item'
       AND itemmeta.meta_key IN ('_product_id', '_variation_id')
       AND itemmeta.meta_value = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names come from $wpdb->prefix; the product ID is prepared with %d.
      $product_id
    ));

    if (empty($mailpn_order_ids)) {
      return [];
    }

    $mailpn_buyers_by_email = [];

    foreach ($mailpn_order_ids as $mailpn_order_id) {
      $mailpn_order = wc_get_order(intval($mailpn_order_id));

      if (!$mailpn_order || !in_array($mailpn_order->get_status(), $mailpn_order_statuses, true)) {
        continue;
      }

      $mailpn_email = strtolower(trim($mailpn_order->get_billing_email()));

      if (empty($mailpn_email) || !is_email($mailpn_email) || isset($mailpn_buyers_by_email[$mailpn_email])) {
        continue;
      }

      // Registered customer attached to the order, or a registered
      // account matching the billing email (guest checkout with an
      // existing account): send as that user so personalisation and
      // preferences apply.
      $mailpn_user_id = intval($mailpn_order->get_customer_id());

      if ($mailpn_user_id <= 0) {
        $mailpn_user = get_user_by('email', $mailpn_email);
        $mailpn_user_id = $mailpn_user ? intval($mailpn_user->ID) : 0;
      }

      $mailpn_buyers_by_email[$mailpn_email] = $mailpn_user_id > 0 ? $mailpn_user_id : $mailpn_email;
    }

    $mailpn_user_ids = [];
    $mailpn_guest_emails = [];

    foreach ($mailpn_buyers_by_email as $mailpn_recipient) {
      if (is_int($mailpn_recipient)) {
        $mailpn_user_ids[] = $mailpn_recipient;
      } else {
        $mailpn_guest_emails[] = $mailpn_recipient;
      }
    }

    // Registered buyers: the same blocking rules as every other
    // campaign type (Phase 2 opt-out, UsersPN preferences, lists).
    sort($mailpn_user_ids, SORT_NUMERIC);
    $mailpn_user_ids = self::mailpn_filter_blocked_users($mailpn_user_ids, $mail_id);

    if (!is_array($mailpn_user_ids)) {
      $mailpn_user_ids = [];
    }

    // Guest buyers: suppression is the gate, as for every send.
    $mailpn_guest_emails = array_filter($mailpn_guest_emails, function ($mailpn_email) {
      return !MAILPN_Suppression::is_suppressed($mailpn_email);
    });

    return array_merge($mailpn_user_ids, array_values($mailpn_guest_emails));
  }

  /**
   * Filter out users that are blocked from receiving emails
   * Checks notification status and exception email lists
   */
  private static function mailpn_filter_blocked_users($user_ids, $mail_id) {
    if (empty($user_ids) || !is_array($user_ids)) {
      return $user_ids;
    }

    $mailpn_type = get_post_meta($mail_id, 'mailpn_type', true);
    $mailpn_system_types = ['email_password_reset', 'email_verify_code', 'email_welcome'];
    $is_system_email = in_array($mailpn_type, $mailpn_system_types, true);

    // System emails bypass all blocking
    if ($is_system_email) {
      return $user_ids;
    }

    $settings_plugin = new MAILPN_Settings();
    $filtered_ids = [];

    foreach ($user_ids as $user_id) {
      // Phase 2 (1.0.130): pending double opt-in / explicit opt-out.
      if (class_exists('MAILPN_Phase2') && !MAILPN_Phase2::can_send_to($mail_id, $user_id)) {
        continue;
      }

      // Check notification status
      if (class_exists('USERSPN') && metadata_exists('user', $user_id, 'userspn_notifications') && get_user_meta($user_id, 'userspn_notifications', true) != 'on') {
        continue;
      }

      // Check exception email lists
      if ($settings_plugin->mailpn_is_email_excepted($user_id)) {
        continue;
      }

      $filtered_ids[] = $user_id;
    }

    return $filtered_ids;
  }

  /**
   * Check if a user matches the distribution settings of a mail template
   *
   * @param int $email_id The mail template post ID
   * @param int $user_id The user ID
   * @return bool True if the user should receive this email
   */
  public static function mailpn_user_matches_distribution($email_id, $user_id) {
    $distribution = get_post_meta($email_id, 'mailpn_distribution', true);
    $user = get_userdata($user_id);

    if (empty($user)) {
      return false;
    }

    switch ($distribution) {
      case 'public':
        return true;
      case 'private_role':
        $template_roles = get_post_meta($email_id, 'mailpn_distribution_role', true);
        if (!empty($template_roles) && is_array($template_roles)) {
          foreach ($template_roles as $role) {
            if (in_array($role, $user->roles)) {
              return true;
            }
          }
        }
        return false;
      case 'private_user':
        $user_list = get_post_meta($email_id, 'mailpn_distribution_user', true);
        return !empty($user_list) && is_array($user_list) && in_array($user_id, $user_list);
      case 'segment':
        $segment_id = intval(get_post_meta($email_id, 'mailpn_distribution_segment', true));
        return $segment_id && class_exists('MAILPN_Phase2')
          && MAILPN_Phase2::user_in_segment($segment_id, $user_id);
      case 'woo_product':
      case 'woo_category':
        // Buyer distributions (1.0.164): the user matches when the
        // segment engine resolves them for the equivalent
        // WooCommerce condition, same as mailpn_get_users_to().
        $woo_target_id = intval(get_post_meta($email_id, $distribution === 'woo_product' ? 'mailpn_distribution_woo_product' : 'mailpn_distribution_woo_category', true));
        if ($woo_target_id <= 0 || !class_exists('MAILPN_Phase2')) {
          return false;
        }
        $woo_definition = MAILPN_Phase2::sanitize_definition(['match' => 'all', 'conditions' => [[
          'type' => 'woocommerce',
          'operator' => 'has',
          'woo_kind' => $distribution === 'woo_product' ? 'product' : 'category',
          'product_id' => $distribution === 'woo_product' ? $woo_target_id : 0,
          'category_id' => $distribution === 'woo_category' ? $woo_target_id : 0,
        ]]]);
        if (empty($woo_definition['conditions'])) {
          return false;
        }
        return in_array($user_id, MAILPN_Phase2::resolve_definition($woo_definition), true);
      default:
        return false;
    }
  }

  public function mailpn_transition_post_status($new_status, $old_status, $post) {
    if (!($new_status !== 'publish' || $old_status === 'publish')) {
      $post_id = $post->ID;

      $emails_new_content_atts = ['fields' => 'ids',
        'numberposts' => -1,
        'post_type' => 'mailpn_mail',
        'post_status' => 'any', 
        'meta_key' => 'mailpn_type', 
        'meta_value' => 'email_published_content',
      ];

      if (class_exists('Polylang')) {
        $emails_new_content_atts['lang'] = pll_current_language('slug');
      }

      $emails_new_content = get_posts($emails_new_content_atts);

      if (!empty($emails_new_content)) {
        foreach ($emails_new_content as $mail_id) {
          update_post_meta($mail_id, 'mailpn_status', '');

          $mailpn_updated_content_cpt = get_post_meta($mail_id, 'mailpn_updated_content_cpt', true);
          
          if (!empty($mailpn_updated_content_cpt) && $mailpn_updated_content_cpt == $post->post_type) {
            $users_to = self::mailpn_get_users_to($mail_id);

            if (!empty($users_to)) {
              foreach ($users_to as $index => $user_id) {
                self::mailpn_queue_add($mail_id, $user_id);
                
                if ($index == (count($users_to) - 1)) {
                  update_post_meta($mail_id, 'mailpn_status', 'queue');
                }
              }
            }
          }
        }
      }
    }
  }

  public function mailpn_retrieve_password_message($message, $key, $user_login, $user_data) {
    ob_start();
    ?>
      <?php if (!empty(get_option('mailpn_password_retrieve_before'))): ?>
        <?php echo wp_kses_post(get_option('mailpn_password_retrieve_before')); ?>
      <?php else: ?>
        <p><?php esc_html_e('Hello', 'mailpn'); ?> [user-name].</p>

        <p><?php esc_html_e('We have received a request to reset the password for your account. If you made this request, click the link below to change your password:', 'mailpn'); ?></p>
      <?php endif ?>

      <div class="mailpn-text-align-center mailpn-mt-30 mailpn-mb-50">
        <a href="<?php echo esc_url(home_url('wp-login.php?action=rp&key=' . $key . '&login=') . rawurlencode($user_login)); ?>" class="mailpn-btn"><?php esc_html_e('Reset your password', 'mailpn'); ?></a>
      </div>

      <?php if (!empty(get_option('mailpn_password_retrieve_after'))): ?>
        <?php echo wp_kses_post(get_option('mailpn_password_retrieve_after')); ?>
      <?php else: ?>
        <p><?php esc_html_e('If you didn\'t make this request, ignore this email or', 'mailpn'); ?> <a href="mailto:<?php echo esc_html(get_option('admin_email')); ?>"><?php esc_html_e('please report it', 'mailpn'); ?></a>.</p>

        <p><?php esc_html_e('Thank you!', 'mailpn'); ?></p>
      <?php endif ?>
    <?php
    $mail_content = ob_get_contents(); 
    ob_end_clean(); 

    do_shortcode('[mailpn-sender mailpn_type="email_password_reset" mailpn_user_to="' . $user_data->ID . '" mailpn_subject="' . esc_html(__('Password reset', 'mailpn')) . ' ' . get_bloginfo('name') . '"]' . $mail_content . '[/mailpn-sender]');

    return '';
  }

  public function mailpn_wp_new_user_notification_email($wp_new_user_notification_email, $user, $blogname) {
    $user_login = stripslashes($user->user_login);
    $user_email = stripslashes($user->user_email);
    $login_url  = wp_login_url();

    ob_start();
    ?>
      <?php if (!empty(get_option('mailpn_password_new_before'))): ?>
        <?php echo wp_kses_post(get_option('mailpn_password_new_before')); ?>
      <?php else: ?>
        <p><?php esc_html_e('Hello', 'mailpn'); ?>.</p>

        <p><?php esc_html_e('You have a new user created on our platform. Please create a strong password to login.', 'mailpn'); ?></p>
        <p><?php esc_html_e('First of all, access the url below and use any of these credentials:', 'mailpn'); ?></p>
      <?php endif ?>

      <ul>
        <li><?php esc_html_e('Username', 'mailpn'); ?>: <?php echo esc_html($user_login); ?></li>
        <li><?php esc_html_e('Email', 'mailpn'); ?>: <?php echo esc_html($user_email); ?></li>
      </ul>

      <div class="mailpn-text-align-center mailpn-mt-30 mailpn-mb-50">
        <a href="<?php echo esc_url(wp_lostpassword_url(home_url())); ?>" class="mailpn-btn"><?php esc_html_e('Create new password', 'mailpn'); ?></a>
      </div>

      <?php if (!empty(get_option('mailpn_password_new_after'))): ?>
        <?php echo wp_kses_post(get_option('mailpn_password_new_after')); ?>
      <?php else: ?>
        <p><?php esc_html_e('Thank you!', 'mailpn'); ?></p>
      <?php endif ?>
    <?php
    $mail_content = ob_get_contents(); 
    ob_end_clean();

    $mailpn_socials = [];
    $mailpn_legal_name = get_option('mailpn_legal_name');
    $mailpn_legal_address = get_option('mailpn_legal_address');
    $mailpn_user_to = $user->ID;

    $wp_new_user_notification_email['subject'] = $blogname . ' ' . esc_html(__('New user', 'mailpn'));
    $wp_new_user_notification_email['headers'] = ['Content-Type: text/html; charset=UTF-8'];
    $mailpn_view_token = wp_generate_password(32, false);
    $wp_new_user_notification_email['message'] = $this->mailpn_template($blogname . ' ' . esc_html(__('New user', 'mailpn')), $mail_content, $mailpn_socials, $mailpn_legal_name, $mailpn_legal_address, $mailpn_user_to, 0, '', $mailpn_view_token);

    return $wp_new_user_notification_email;
  }

  public function mailpn_test_email_btn($atts) {
    if (!current_user_can('manage_options')) {
      return '';
    }

    ob_start();
    ?>
      <div class="mailpn-test-email-wrapper">
        <a class="mailpn-test-email-btn mailpn-btn mailpn-btn-mini">
          <?php esc_html_e('Send test email', 'mailpn'); ?>
        </a>
        <?php esc_html(MAILPN_Data::mailpn_loader()); ?>

        <span class="mailpn-test-email-result"></span>
      </div>
    <?php
    $mailpn_return_string = ob_get_contents();
    ob_end_clean();
    return $mailpn_return_string;
  }

  public function mailpn_wp_mail_wrapper($args) {
    $message = $args['message'];
    $subject = $args['subject'];
    $headers = $args['headers'];

    // Skip if already wrapped by MailPN
    if (stripos($message, 'mailpn-table-main') !== false) {
      return $args;
    }

    // Detect if the message is already HTML
    $is_html = false;

    // Check Content-Type header for text/html
    $header_str = is_array($headers) ? implode("\n", $headers) : (string) $headers;
    if (preg_match('/Content-Type:\s*text\/html/i', $header_str)) {
      $is_html = true;
    }

    // Check for HTML document structures
    if (!$is_html && (stripos($message, '<!DOCTYPE') !== false || stripos($message, '<html') !== false)) {
      $is_html = true;
    }

    // Check for common HTML block-level tags
    if (!$is_html && preg_match('/<(p|div|table|br\s*\/?>|h[1-6]|ul|ol|center|style|head|body)\b/i', $message)) {
      $is_html = true;
    }

    if ($is_html) {
      // Content is already HTML — extract body content if it's a full document
      $html = $message;
      if (preg_match('/<body[^>]*>(.*)<\/body>/is', $html, $body_match)) {
        $html = trim($body_match[1]);
      } elseif (preg_match('/<html[^>]*>(.*)<\/html>/is', $html, $html_match)) {
        $html = preg_replace('/<head[^>]*>.*?<\/head>/is', '', $html_match[1]);
        $html = trim($html);
      }
    } else {
      // Convert plain text body to HTML
      $html = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
      // URLs → clickable links
      $html = preg_replace(
        '/(https?:\/\/[^\s<>\)\"]+)/i',
        '<a href="$1" target="_blank" style="color:#3d731a;text-decoration:underline;">$1</a>',
        $html
      );
      // Double newlines → paragraphs, single newlines → <br>
      $paragraphs = preg_split('/\n\s*\n/', $html);
      $html = '<p>' . implode('</p><p>', array_map(function($p) {
        return nl2br(trim($p));
      }, $paragraphs)) . '</p>';
    }

    // Clean subject: remove [Site Name] prefix
    $clean_subject = preg_replace('/^\[.+?\]\s*/', '', $subject);

    // Wrap with MailPN template
    $mailpn_legal_name = get_option('mailpn_legal_name');
    $mailpn_legal_address = get_option('mailpn_legal_address');
    $mailpn_view_token = wp_generate_password(32, false);
    $wrapped_message = $this->mailpn_template($clean_subject, $html, [], $mailpn_legal_name, $mailpn_legal_address, 0, 0, '', $mailpn_view_token);

    // Set HTML content type header
    $new_headers = is_array($headers) ? $headers : (is_string($headers) && !empty($headers) ? explode("\n", $headers) : []);
    // Remove any existing content-type header
    $new_headers = array_filter($new_headers, function($h) {
      return stripos($h, 'content-type') === false;
    });
    $new_headers[] = 'Content-Type: text/html; charset=UTF-8';

    // Store data for logging (headers are the original ones, kept so
    // the record can be attributed to its origin plugin, 1.0.189)
    $this->wrapped_email_data = [
      'to' => $args['to'],
      'subject' => $clean_subject,
      'message_html' => $wrapped_message,
      'message_text' => $message,
      'view_token' => $mailpn_view_token,
      'headers' => $header_str,
    ];

    $args['subject'] = $clean_subject;
    $args['message'] = $wrapped_message;
    $args['headers'] = $new_headers;

    return $args;
  }

  /**
   * Filter wp_mail calls to enforce exception domain rules on ALL emails.
   * Emails already sent through mailpn_sender_run are detected by the
   * mailpn-table-main marker and skipped (they have their own exception check).
   */
  public function mailpn_wp_mail_exception_filter($args) {
    // Skip emails already processed by mailpn (they have their own exception logic)
    if (!empty($args['message']) && stripos($args['message'], 'mailpn-table-main') !== false) {
      return $args;
    }

    // Check if exception emails feature is enabled
    if (get_option('mailpn_exception_emails') != 'on') {
      return $args;
    }

    $to = $args['to'];
    $recipients = is_array($to) ? $to : (is_string($to) ? array_map('trim', explode(',', $to)) : []);

    $filtered = [];
    foreach ($recipients as $recipient) {
      $email = trim($recipient);
      // Extract email from "Name <email>" format
      if (preg_match('/<([^>]+)>/', $email, $matches)) {
        $email = $matches[1];
      }
      if (!self::mailpn_is_email_address_excepted($email)) {
        $filtered[] = $recipient;
      }
    }

    if (empty($filtered)) {
      $args['to'] = '';
      return $args;
    }

    $args['to'] = is_array($to) ? $filtered : implode(', ', $filtered);
    return $args;
  }

  /**
   * Check if an email address should be blocked based on exception domain
   * and exception address settings. Works with raw email addresses
   * (unlike mailpn_is_email_excepted which requires a user ID).
   */
  public static function mailpn_is_email_address_excepted($email) {
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return false;
    }

    $email = strtolower($email);

    $mailpn_exception_emails_domains = get_option('mailpn_exception_emails_domains');
    $mailpn_exception_emails_addresses = get_option('mailpn_exception_emails_addresses');

    if ($mailpn_exception_emails_domains == 'on') {
      $exception_domains = get_option('mailpn_exception_emails_domain');

      if (!empty($exception_domains) && is_array($exception_domains)) {
        $whitelist_enabled = get_option('mailpn_exception_emails_domains_whitelist');
        $whitelist = $whitelist_enabled == 'on' ? get_option('mailpn_exception_emails_domains_whitelist_address') : [];
        if (!is_array($whitelist)) {
          $whitelist = [];
        }
        $whitelist_lower = array_map('strtolower', $whitelist);
        $is_whitelisted = in_array($email, $whitelist_lower);

        foreach ($exception_domains as $domain) {
          if (stripos($email, strtolower($domain)) !== false && !$is_whitelisted) {
            return true;
          }
        }
      }
    }

    if ($mailpn_exception_emails_addresses == 'on') {
      $exception_addresses = get_option('mailpn_exception_emails_address');

      if (!empty($exception_addresses) && is_array($exception_addresses)) {
        $exception_lower = array_map('strtolower', $exception_addresses);
        if (in_array($email, $exception_lower)) {
          return true;
        }
      }
    }

    return false;
  }

  public function mailpn_log_wrapped_email($mail_data) {
    if ($this->wrapped_email_data === null) {
      return;
    }

    $data = $this->wrapped_email_data;
    $this->wrapped_email_data = null;

    $to = is_array($data['to']) ? $data['to'][0] : $data['to'];
    $user = get_user_by('email', $to);
    $user_id = $user ? $user->ID : 0;

    // Origin plugin when the send carries the notification header
    // (suite notification emails); empty otherwise (1.0.189).
    $mailpn_source = MAILPN_Data::mailpn_source_from_headers(isset($data['headers']) ? $data['headers'] : '');

    $post_functions = new MAILPN_Functions_Post();
    $post_functions->mailpn_insert_post($data['subject'], wp_strip_all_tags($data['message_html']), '', sanitize_title($data['subject']), 'mailpn_rec', 'publish', 1, 0, [], [], [
      'mailpn_rec_content' => $data['message_html'],
      'mailpn_rec_type' => 'wp_core_email',
      'mailpn_rec_source' => $mailpn_source,
      'mailpn_rec_to' => $user_id,
      'mailpn_rec_to_email' => $to,
      'mailpn_rec_attachments' => [],
      'mailpn_rec_mail_id' => 0,
      'mailpn_rec_mail_result' => 1,
      'mailpn_rec_post_id' => 0,
      'mailpn_rec_headers' => 'Content-Type: text/html; charset=UTF-8',
      'mailpn_rec_error' => '',
      'mailpn_rec_server_ip' => isset($_SERVER['SERVER_ADDR']) && is_string($_SERVER['SERVER_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_ADDR'])) : '',
      'mailpn_rec_sent_datetime' => current_time('mysql'),
      'mailpn_rec_subject' => $data['subject'],
      'mailpn_rec_content_html' => $data['message_html'],
      'mailpn_rec_content_text' => $data['message_text'],
      'mailpn_rec_view_token' => $data['view_token'] ?? '',
    ], false);
  }

  /**
   * Wrapper for WooCommerce emails
   * Detects WooCommerce emails and wraps them with MailPN template
   *
   * @since    1.0.40
   */
  public function mailpn_wc_mail_wrapper($args) {
    // Only process if it's a WooCommerce email
    // WooCommerce emails typically have specific headers or come from WC classes
    $is_wc_email = false;

    // Check if headers contain WooCommerce indicators
    if (!empty($args['headers'])) {
      $headers = is_array($args['headers']) ? implode("\n", $args['headers']) : $args['headers'];
      if (stripos($headers, 'woocommerce') !== false || stripos($headers, 'X-Mailer: WooCommerce') !== false) {
        $is_wc_email = true;
      }
    }

    // Check if message contains WooCommerce template markers
    if (!$is_wc_email && !empty($args['message'])) {
      if (stripos($args['message'], 'woocommerce') !== false ||
          stripos($args['message'], 'id="template_container"') !== false ||
          stripos($args['message'], 'id="template_header"') !== false) {
        $is_wc_email = true;
      }
    }

    // If not a WooCommerce email, return unchanged
    if (!$is_wc_email) {
      return $args;
    }

    // Skip if already wrapped by MailPN
    if (stripos($args['message'], 'mailpn-table-main') !== false) {
      return $args;
    }

    // Get MailPN template settings
    $legal_name = get_option('mailpn_legal_name');
    $legal_address = get_option('mailpn_legal_address');

    // Extract subject from args
    $subject = isset($args['subject']) ? $args['subject'] : '';

    // Use mailpn_template to apply design settings
    $mailpn_view_token = wp_generate_password(32, false);
    $wrapped_message = $this->mailpn_template($subject, $args['message'], [], $legal_name, $legal_address, 0, 0, '', $mailpn_view_token);

    $args['message'] = $wrapped_message;

    // Ensure content type is HTML
    if (!empty($args['headers'])) {
      if (is_array($args['headers'])) {
        $has_content_type = false;
        foreach ($args['headers'] as $header) {
          if (stripos($header, 'content-type') !== false) {
            $has_content_type = true;
            break;
          }
        }
        if (!$has_content_type) {
          $args['headers'][] = 'Content-Type: text/html; charset=UTF-8';
        }
      } else {
        if (stripos($args['headers'], 'content-type') === false) {
          $args['headers'] .= "\nContent-Type: text/html; charset=UTF-8";
        }
      }
    } else {
      $args['headers'] = ['Content-Type: text/html; charset=UTF-8'];
    }

    return $args;
  }

  /**
   * Add custom CSS styles to WooCommerce emails
   *
   * @since    1.0.40
   */
  public function mailpn_wc_email_styles($css, $email) {
    $links_color = get_option('mailpn_links_color', '#0073aa');
    $max_width = get_option('mailpn_max_width', '600');

    $custom_css = "
      a {
        color: {$links_color} !important;
      }
      #template_container {
        max-width: {$max_width}px !important;
      }
    ";

    return $css . $custom_css;
  }
}
