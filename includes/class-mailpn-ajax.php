<?php
/**
 * Load the plugin Ajax functions.
 *
 * Load the plugin Ajax functions to be executed in background.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Ajax {
	/**
	 * Load ajax functions.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_ajax_server() {
    if (array_key_exists('mailpn_ajax_type', $_POST)) {
      // Always require nonce verification
      if (!array_key_exists('mailpn_ajax_nonce', $_POST)) {
        echo wp_json_encode([
          'error_key' => 'mailpn_ajax_nonce_error_required',
          'error_content' => esc_html(__('Security check failed: Nonce is required.', 'mailpn')),
        ]);

        exit();
      }

      // Private dispatcher: admin-surface nonce only. The legacy shared
      // 'mailpn-nonce' and the public/user nonces do not unlock it.
      if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mailpn_ajax_nonce'])), 'mailpn-admin-nonce')) {
        echo wp_json_encode([
          'error_key' => 'mailpn_ajax_nonce_error_invalid',
          'error_content' => esc_html(__('Security check failed: Invalid nonce.', 'mailpn')),
        ]);

        exit();
      }

      $mailpn_ajax_type = MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_ajax_type']));

      // Capability gate, deny by default: every action needs manage_options
      // unless mapped to a narrower capability here. Per-case checks below
      // remain as defense in depth.
      $mailpn_cap_map = [
        'mailpn_mail_check' => 'edit_mailpn_mails',
        'mailpn_install_plugin' => 'install_plugins',
        'mailpn_activate_plugin' => 'activate_plugins',
      ];
      $mailpn_required_cap = isset($mailpn_cap_map[$mailpn_ajax_type]) ? $mailpn_cap_map[$mailpn_ajax_type] : 'manage_options';
      $mailpn_authorized = current_user_can($mailpn_required_cap);
      if (!$mailpn_authorized && $mailpn_ajax_type === 'mailpn_mail_check') {
        // edit_mailpn_mails is not granted to any role by default, so also
        // accept administrators and editors of the mail CPT.
        $mailpn_authorized = current_user_can('manage_options') || current_user_can('edit_mailpn_mail');
      }
      if (!$mailpn_authorized) {
        status_header(403);
        echo wp_json_encode([
          'error_key' => 'unauthorized',
          'error_content' => esc_html(__('You are not authorized to perform this action.', 'mailpn')),
        ]);
        exit();
      }
      $mailpn_ajax_keys = !empty($_POST['mailpn_ajax_keys']) && is_array($_POST['mailpn_ajax_keys']) ? wp_unslash($_POST['mailpn_ajax_keys']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each key descriptor is validated and every value is sanitized below.
      $mailpn_mail_id = !empty($_POST['mailpn_mail_id']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_mail_id'])) : 0;
      $mailpn_key_value = [];
      $mailpn_form_data = [];

      if (!empty($mailpn_ajax_keys)) {
        foreach ($mailpn_ajax_keys as $mailpn_key) {
          // Validate the client-supplied key descriptor before using it.
          if (!is_array($mailpn_key) || empty($mailpn_key['id']) || !is_string($mailpn_key['id'])) {
            continue;
          }
          $mailpn_key['node'] = isset($mailpn_key['node']) && is_string($mailpn_key['node']) ? sanitize_key($mailpn_key['node']) : '';
          $mailpn_key['type'] = isset($mailpn_key['type']) && is_string($mailpn_key['type']) ? sanitize_key($mailpn_key['type']) : '';
          // Never collect a user password into the generic values map: it
          // must not be stored as meta/option, passed to hooks, logged or
          // returned. It is read separately, only for user creation.
          if (in_array(strtolower(str_replace('[]', '', $mailpn_key['id'])), ['user_password', 'user_pass', 'password', 'pass', 'pwd'], true)) {
            continue;
          }
          if (strpos($mailpn_key['id'], '[]') !== false) {
            $mailpn_clear_key = str_replace('[]', '', $mailpn_key['id']);
            $mailpn_form_data[$mailpn_clear_key] = $mailpn_key_value[$mailpn_clear_key] = [];

            if (!empty($_POST[$mailpn_clear_key]) && is_array($_POST[$mailpn_clear_key])) {
              foreach (wp_unslash($_POST[$mailpn_clear_key]) as $multi_key => $multi_value) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per value on the next line.
                $final_value = MAILPN_Forms::mailpn_sanitizer($multi_value, $mailpn_key['node'], $mailpn_key['type']);
                $mailpn_form_data[$mailpn_clear_key][$multi_key] = $mailpn_key_value[$mailpn_clear_key][$multi_key] = $final_value;
              }
            }else{
              $mailpn_form_data[$mailpn_clear_key] = '';
              $mailpn_key_value[$mailpn_clear_key] = '';
            }
          }else{
            $mailpn_key_id = !empty($_POST[$mailpn_key['id']]) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$mailpn_key['id']]), $mailpn_key['node'], $mailpn_key['type']) : '';
            $mailpn_form_data[$mailpn_key['id']] = $mailpn_key_value[$mailpn_key['id']] = $mailpn_key_id;
          }
        }
      }

      switch ($mailpn_ajax_type) {
        case 'mailpn_settings_section_load':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'mailpn_settings_section_load_unauthorized', 'error_content' => esc_html__('You are not authorized to perform this action.', 'mailpn')]);
            exit();
          }
          $mailpn_section_id = isset($_POST['mailpn_section_id']) ? sanitize_text_field(wp_unslash($_POST['mailpn_section_id'])) : '';
          $mailpn_settings_obj = new MAILPN_Settings();
          $mailpn_all_options = $mailpn_settings_obj->mailpn_get_options();
          $mailpn_section_html = MAILPN_Forms::mailpn_render_settings_section($mailpn_all_options, $mailpn_section_id);
          if ($mailpn_section_html === null) {
            echo wp_json_encode(['error_key' => 'mailpn_settings_section_not_found', 'error_content' => esc_html__('The requested settings section could not be found.', 'mailpn')]);
            exit();
          }
          echo wp_json_encode([
            'error_key' => '',
            'html' => $mailpn_section_html,
          ]);
          exit();
        case 'mailpn_mail_check':
          if (!current_user_can('edit_mailpn_mails') && !current_user_can('manage_options') && !current_user_can('edit_mailpn_mail')) {
            wp_send_json_error('Unauthorized');
          }
          if (!empty($mailpn_mail_id)) {
            $plugin_post_type_mail = new MAILPN_Post_Type_Mail();
            echo wp_json_encode([
              'error_key' => '', 
              'html' => $plugin_post_type_mail->mailpn_mail_check($mailpn_mail_id), 
            ]);

            exit();
          }else{
            echo wp_json_encode([
              'error_key' => 'mailpn_mail_check_error', 
              'error_content' => esc_html(__('An error occurred while checking the Mail.', 'mailpn')), 
              ]);

            exit();
          }
          break;
        case 'mailpn_get_errors_list':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }
          if (!empty($mailpn_mail_id)) {
            // Get limit parameter (default 20 for initial load, -1 for all)
            $limit = !empty($_POST['limit']) ? intval(wp_unslash($_POST['limit'])) : 20;
            $error_list = [];

            // Get errors from mailpn_error option (pre-send validation errors)
            $mailpn_errors = get_option('mailpn_error');
            if (!empty($mailpn_errors[$mailpn_mail_id])) {
              foreach ($mailpn_errors[$mailpn_mail_id] as $unique_id => $mailpn_error) {
                $user_info = get_userdata($mailpn_error['mailpn_user_to']);
                if (!empty($user_info)) {
                  $error_list[] = [
                    'user_id' => $mailpn_error['mailpn_user_to'],
                    'name' => trim($user_info->first_name . ' ' . $user_info->last_name),
                    'email' => $user_info->user_email,
                    'type' => 'validation',
                  ];
                } else {
                  $error_list[] = [
                    'user_id' => $mailpn_error['mailpn_user_to'],
                    'name' => __('Unknown user', 'mailpn'),
                    'email' => $mailpn_error['user_email'] ?? '',
                    'type' => 'validation',
                  ];
                }
              }
            }

            // Get errors from mailpn_rec (actual send failures with error details)
            // BUT exclude users who already have a successful send
            $error_recs = get_posts([
              'fields'      => 'ids',
              'numberposts' => -1,
              'post_type'   => 'mailpn_rec',
              'post_status' => 'publish',
              'meta_query'  => [
                'relation' => 'AND',
                ['key' => 'mailpn_rec_mail_id', 'value' => $mailpn_mail_id],
                ['key' => 'mailpn_rec_error', 'value' => '', 'compare' => '!='],
              ],
            ]);

            if (!empty($error_recs)) {
              foreach ($error_recs as $rec_id) {
                $user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);
                $user_email = get_post_meta($rec_id, 'mailpn_rec_to_email', true);

                // Get ALL records for this user and mail_id
                $all_user_recs = get_posts([
                  'fields'      => 'ids',
                  'numberposts' => -1,
                  'post_type'   => 'mailpn_rec',
                  'post_status' => 'publish',
                  'meta_query'  => [
                    'relation' => 'AND',
                    ['key' => 'mailpn_rec_mail_id', 'value' => $mailpn_mail_id],
                    ['key' => 'mailpn_rec_to', 'value' => $user_id],
                  ],
                ]);

                // Check if any of these records has no error (successful send)
                $has_successful = false;
                foreach ($all_user_recs as $user_rec_id) {
                  $rec_error = get_post_meta($user_rec_id, 'mailpn_rec_error', true);
                  if (empty($rec_error)) {
                    $has_successful = true;
                    break;
                  }
                }

                // Skip this user if they have a successful send
                if ($has_successful) {
                  continue;
                }

                $user_info = is_numeric($user_id) ? get_userdata($user_id) : null;

                if (!empty($user_info)) {
                  $error_list[] = [
                    'user_id' => $user_id,
                    'name' => trim($user_info->first_name . ' ' . $user_info->last_name),
                    'email' => $user_email,
                    'type' => 'send_failure',
                  ];
                } else {
                  $error_list[] = [
                    'user_id' => $user_id,
                    'name' => __('Unknown user', 'mailpn'),
                    'email' => $user_email,
                    'type' => 'send_failure',
                  ];
                }
              }
            }

            $total_errors = count($error_list);

            // Apply limit if specified
            $limited_list = $error_list;
            $showing_all = true;
            if ($limit > 0 && $limit < $total_errors) {
              $limited_list = array_slice($error_list, 0, $limit);
              $showing_all = false;
            }

            echo wp_json_encode([
              'error_key' => '',
              'error_list' => $limited_list,
              'total_errors' => $total_errors,
              'showing_count' => count($limited_list),
              'showing_all' => $showing_all,
            ]);
          } else {
            echo wp_json_encode([
              'error_key' => 'mailpn_get_errors_list_error',
              'error_content' => esc_html(__('An error occurred while getting the errors list.', 'mailpn')),
            ]);
          }
          exit();
          break;
        case 'mailpn_resend_errors':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }
          if (!empty($mailpn_mail_id)) {
            $plugin_mailing = new MAILPN_Mailing();
            $plugin_mailing->mailpn_resend_errors($mailpn_mail_id);

            update_post_meta($mailpn_mail_id, 'mailpn_status', 'queue');
          }else{
            echo wp_json_encode(['error_key' => 'mailpn_resend_errors_error', 'error_content' => esc_html(__('An error occurred while resending the errors.', 'mailpn')), ]);exit();
          }

          echo wp_json_encode(['error_key' => '', ]);exit();
          break;
        case 'mailpn_resend_all':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }
          if (!empty($mailpn_mail_id)) {
            $plugin_mailing = new MAILPN_Mailing();
            $plugin_mailing->mailpn_resend_all($mailpn_mail_id);

            update_post_meta($mailpn_mail_id, 'mailpn_status', 'queue');
          }else{
            echo wp_json_encode(['error_key' => 'mailpn_resend_all_error', 'error_content' => esc_html(__('An error occurred while resending the mail.', 'mailpn')), ]);exit();
          }

          echo wp_json_encode(['error_key' => '', ]);exit();
          break;
        case 'mailpn_retry_email':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'unauthorized', 'message' => esc_html__('Unauthorized access', 'mailpn')]);
            exit();
          }

          $rec_id = !empty($_POST['rec_id']) ? intval(wp_unslash($_POST['rec_id'])) : 0;

          if (empty($rec_id)) {
            echo wp_json_encode(['error_key' => 'missing_id', 'message' => esc_html__('Missing record ID', 'mailpn')]);
            exit();
          }

          // Get record data
          $mail_id = get_post_meta($rec_id, 'mailpn_rec_mail_id', true);
          $user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);

          if (empty($mail_id) || empty($user_id)) {
            echo wp_json_encode(['error_key' => 'invalid_data', 'message' => esc_html__('Invalid record data', 'mailpn')]);
            exit();
          }

          // Check if template is published
          $mail_post = get_post($mail_id);
          if (!$mail_post || $mail_post->post_status !== 'publish') {
            echo wp_json_encode(['error_key' => 'invalid_template', 'message' => esc_html__('Email template is not available or not published', 'mailpn')]);
            exit();
          }

          // Get current queue
          $mailpn_queue = get_option('mailpn_queue', []);

          // Ensure the mail_id has an array in the queue
          if (!isset($mailpn_queue[$mail_id]) || !is_array($mailpn_queue[$mail_id])) {
            $mailpn_queue[$mail_id] = [];
          }

          // Add user to the FIRST position of the queue (beginning of array)
          array_unshift($mailpn_queue[$mail_id], $user_id);

          // Remove duplicates if any
          $mailpn_queue[$mail_id] = array_unique($mailpn_queue[$mail_id]);

          // Save updated queue
          update_option('mailpn_queue', $mailpn_queue);

          // Delete the error record
          wp_delete_post($rec_id, true);

          // Return success message
          echo wp_json_encode([
            'error_key' => '',
            'message' => esc_html__('Email added to queue for retry. It will be sent at the next processing cycle.', 'mailpn')
          ]);
          exit();
          break;
        case 'mailpn_force_send_periodic':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'unauthorized', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit();
          }
          if (!empty($mailpn_mail_id)) {
            $mail_type = get_post_meta($mailpn_mail_id, 'mailpn_type', true);
            if ($mail_type !== 'email_periodic') {
              echo wp_json_encode(['error_key' => 'invalid_type', 'error_content' => esc_html__('This email is not a periodic email.', 'mailpn')]);
              exit();
            }
            $plugin_mailing = new MAILPN_Mailing();
            $users_to = MAILPN_Mailing::mailpn_get_users_to($mailpn_mail_id);
            if (!empty($users_to)) {
              foreach ($users_to as $user_id) {
                $plugin_mailing->mailpn_queue_add($mailpn_mail_id, $user_id);
              }
              update_post_meta($mailpn_mail_id, 'mailpn_status', 'queue');
              // Process queue immediately so emails start sending now
              $plugin_mailing->mailpn_queue_process();
            }
            echo wp_json_encode(['error_key' => '']);
          } else {
            echo wp_json_encode(['error_key' => 'missing_id', 'error_content' => esc_html__('Missing email ID.', 'mailpn')]);
          }
          exit();
          break;
        case 'mailpn_test_email_send':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit();
          }

          $admin_user_id = get_current_user_id();

          // Enable notifications for the user performing the test
          update_user_meta($admin_user_id, 'userspn_notifications', 'on');

          $subject = esc_html__('Test email from MAILPN', 'mailpn');

          ob_start();
          ?>
            <h1><?php esc_html_e('Test Email - Main Title (H1)', 'mailpn'); ?></h1>
            <h2><?php esc_html_e('Secondary Subtitle (H2)', 'mailpn'); ?></h2>
            <h3><?php esc_html_e('Tertiary Heading (H3)', 'mailpn'); ?></h3>

            <p><?php esc_html_e('Hello', 'mailpn'); ?> [user-name],</p>

            <p><?php esc_html_e('This is a', 'mailpn'); ?> <strong><?php esc_html_e('test email', 'mailpn'); ?></strong> <?php esc_html_e('sent from the MAILPN plugin. You can customize the', 'mailpn'); ?> <em><?php esc_html_e('fonts, sizes, colors', 'mailpn'); ?></em> <?php esc_html_e('and spacing to match your brand.', 'mailpn'); ?></p>

            <p><?php esc_html_e('Changes will be reflected in', 'mailpn'); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=mailpn_options')); ?>"><?php esc_html_e('real-time', 'mailpn'); ?></a> <?php esc_html_e('while you adjust the options.', 'mailpn'); ?></p>

            <h4><?php esc_html_e('Features included:', 'mailpn'); ?></h4>
            <ul>
              <li><?php esc_html_e('Typography customization', 'mailpn'); ?></li>
              <li><?php esc_html_e('Color schemes', 'mailpn'); ?></li>
              <li><?php esc_html_e('Responsive design', 'mailpn'); ?></li>
            </ul>

            <p style="text-align: center; margin: 30px 0;">
              <a href="<?php echo esc_url(admin_url('admin.php?page=mailpn_options')); ?>" class="wp-block-button__link wp-element-button" style="background-color: #86b3ac; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; font-weight: 600;">
                <?php esc_html_e('Button Example', 'mailpn'); ?>
              </a>
            </p>

            <p><small><?php esc_html_e('This is a test to verify all formatting styles are applied correctly.', 'mailpn'); ?></small></p>
          <?php
          $content = ob_get_contents();
          ob_end_clean();

          // Clear previous errors
          $GLOBALS['mailpn_last_error'] = null;

          // Verify basic configuration before attempting to send
          $config_errors = [];

          // Verify SMTP configuration if enabled
          if (get_option('mailpn_smtp_enabled') === 'on') {
            $smtp_host = get_option('mailpn_smtp_host');
            $smtp_port = get_option('mailpn_smtp_port');
            $smtp_auth = get_option('mailpn_smtp_auth');
            $smtp_username = get_option('mailpn_smtp_username');
            $smtp_password = get_option('mailpn_smtp_password');

            if (empty($smtp_host)) {
              $config_errors[] = esc_html__('SMTP Host is empty', 'mailpn');
            }
            if (empty($smtp_port)) {
              $config_errors[] = esc_html__('SMTP Port is empty', 'mailpn');
            }
            if ($smtp_auth === 'on') {
              if (empty($smtp_username)) {
                $config_errors[] = esc_html__('SMTP Username is empty', 'mailpn');
              }
              if (empty($smtp_password)) {
                $config_errors[] = esc_html__('SMTP Password is empty', 'mailpn');
              }
            }
          } else {
            // Verify server configuration for sending without SMTP
            if (!ini_get('sendmail_path') && !function_exists('mail')) {
              $config_errors[] = esc_html__('No mail server configured (sendmail_path or mail() function)', 'mailpn');
            }
          }

          // If there are configuration errors, show them immediately
          if (!empty($config_errors)) {
            $error_message = esc_html__('Email configuration error', 'mailpn') . ': ' . implode('; ', $config_errors);
            self::mailpn_log_email_error('test_email_send', $error_message, [
              'user_id' => $admin_user_id,
              'config_errors' => $config_errors,
            ]);
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => $error_message]);exit();
          }

          // Enable PHPMailer error capturing
          $phpmailer_error = '';
          $original_error_handler = set_error_handler(function($severity, $message, $file, $line) use (&$phpmailer_error) {
            if (strpos($message, 'PHPMailer') !== false || strpos($message, 'SMTP') !== false || strpos($message, 'mail') !== false) {
              $phpmailer_error = $message;
            }
            return false; // Let PHP handle the error normally
          });

          $result = do_shortcode('[mailpn-sender mailpn_type="email_coded" mailpn_user_to="' . $admin_user_id . '" mailpn_subject="' . $subject . '"]' . $content . '[/mailpn-sender]');

          // Restore the original error handler
          if ($original_error_handler) {
            restore_error_handler();
          }

          if ($result) {
            echo wp_json_encode(['error_key' => '', 'error_content' => esc_html__('Test email sent successfully', 'mailpn')]);exit();
          } else {
            // Build detailed error message
            $error_message = esc_html__('Failed to send test email', 'mailpn');
            $error_details = [];

            // Check for errors captured by the error handler
            if (!empty($phpmailer_error)) {
              $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $phpmailer_error;
              $error_details['phpmailer_error'] = $phpmailer_error;
            } else {
              // Check globally stored error information
              if (isset($GLOBALS['mailpn_last_error']) && is_array($GLOBALS['mailpn_last_error'])) {
                $last_error = $GLOBALS['mailpn_last_error'];
                if (!empty($last_error['message'])) {
                  $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $last_error['message'];
                  $error_details = $last_error;
                }
              } else {
                // Check PHPMailer errors directly
                if (isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer'])) {
                  $phpmailer_error_info = $GLOBALS['phpmailer']->ErrorInfo;
                  if (!empty($phpmailer_error_info)) {
                    $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $phpmailer_error_info;
                    $error_details['phpmailer_error_info'] = $phpmailer_error_info;
                  }
                }
              }
            }

            // If no specific error, add diagnostic information
            if ($error_message === esc_html__('Failed to send test email', 'mailpn')) {
              $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . self::mailpn_build_mail_diagnostic();
            }

            // Log the error
            self::mailpn_log_email_error('test_email_send', $error_message, array_merge([
              'user_id' => $admin_user_id,
              'subject' => $subject,
            ], $error_details));

            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => $error_message]);exit();
          }

          break;
        case 'mailpn_send_test_email_campaign':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit();
          }
          
          $post_id = !empty($_POST['post_id']) ? intval(wp_unslash($_POST['post_id'])) : 0;
          $user_id = !empty($_POST['user_id']) ? intval(wp_unslash($_POST['user_id'])) : 0;
          
          if (empty($post_id) || empty($user_id)) {
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => esc_html__('Missing required parameters', 'mailpn')]);
            exit();
          }
          
          // Get the user's email
          $user_data = get_userdata($user_id);
          if (!$user_data) {
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => esc_html__('User not found', 'mailpn')]);
            exit();
          }
          
          $user_email = $user_data->user_email;
          
          // Enable notifications for the user performing the test
          update_user_meta($user_id, 'userspn_notifications', 'on');
          
          // Get the post content
          $post = get_post($post_id);
          if (!$post) {
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => esc_html__('Post not found', 'mailpn')]);
            exit();
          }
          
          $subject = trim((string) get_post_meta($post_id, 'mailpn_subject', true));
          if ($subject === '') {
            $subject = get_the_title($post_id);
          }
          $content = $post->post_content;
          
          // Clear previous errors
          $GLOBALS['mailpn_last_error'] = null;
          
          // Verify basic configuration before attempting to send
          $config_errors = [];
          
          // Verify SMTP configuration if enabled
          if (get_option('mailpn_smtp_enabled') === 'on') {
            $smtp_host = get_option('mailpn_smtp_host');
            $smtp_port = get_option('mailpn_smtp_port');
            $smtp_auth = get_option('mailpn_smtp_auth');
            $smtp_username = get_option('mailpn_smtp_username');
            $smtp_password = get_option('mailpn_smtp_password');
            
            if (empty($smtp_host)) {
              $config_errors[] = 'SMTP Host is empty';
            }
            if (empty($smtp_port)) {
              $config_errors[] = 'SMTP Port is empty';
            }
            if ($smtp_auth === 'on') {
              if (empty($smtp_username)) {
                $config_errors[] = 'SMTP Username is empty';
              }
              if (empty($smtp_password)) {
                $config_errors[] = 'SMTP Password is empty';
              }
            }
          } else {
            // Verify server configuration for sending without SMTP
            if (!ini_get('sendmail_path') && !function_exists('mail')) {
              $config_errors[] = 'No mail server configured (sendmail_path or mail() function)';
            }
          }
          
          // If there are configuration errors, show them immediately
          if (!empty($config_errors)) {
            $error_message = esc_html__('Email configuration error', 'mailpn') . ': ' . implode('; ', $config_errors);
            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => $error_message]);exit();
          }
          
          // Enable PHPMailer error capturing
          $phpmailer_error = '';
          $original_error_handler = set_error_handler(function($severity, $message, $file, $line) use (&$phpmailer_error) {
            if (strpos($message, 'PHPMailer') !== false || strpos($message, 'SMTP') !== false || strpos($message, 'mail') !== false) {
              $phpmailer_error = $message;
            }
            return false; // Let PHP handle the error normally
          });
          
          // Initialize test variables
          $test_result = false;
          $test_error = '';
          
          // Configure PHPMailer for SMTP if enabled
          if (get_option('mailpn_smtp_enabled') === 'on') {
            add_action('phpmailer_init', function($phpmailer) {
              $phpmailer->isSMTP();
              $phpmailer->Host = get_option('mailpn_smtp_host');
              $phpmailer->Port = get_option('mailpn_smtp_port');
              $phpmailer->SMTPSecure = get_option('mailpn_smtp_secure');
              $phpmailer->SMTPAuth = get_option('mailpn_smtp_auth') === 'on';
              if ($phpmailer->SMTPAuth) {
                $phpmailer->Username = get_option('mailpn_smtp_username');
                $phpmailer->Password = get_option('mailpn_smtp_password');
              }
              $phpmailer->Timeout = 10; // Short timeout for test sends
            });
          }
          
          // Send the actual email using the full template with mailpn_id so that
          // content shortcodes ([new-books], [new-contents]) receive the period
          // configuration from the mail template.
          $result = do_shortcode('[mailpn-sender mailpn_user_to="' . $user_id . '" mailpn_id="' . $post_id . '"]');

          // If it fails, capture the PHPMailer error
          if (!$result) {
            if (isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer'])) {
              $test_error = $GLOBALS['phpmailer']->ErrorInfo;
            }
          }

          // Restore the original error handler
          if ($original_error_handler) {
            restore_error_handler();
          }

          if ($result) {
            $success_message = esc_html__('Test email sent successfully to', 'mailpn') . ' ' . $user_email;
            // Pre-send accessibility check: warn about campaign images
            // without alternative text (the decorative tracking pixel is
            // added later by the mailing template and is not counted).
            $mailpn_images_without_alt = 0;
            if (preg_match_all('/<img\b[^>]*>/i', (string) $content, $mailpn_img_tags)) {
              foreach ($mailpn_img_tags[0] as $mailpn_img_tag) {
                if (!preg_match('/\balt\s*=\s*"[^"]+"/i', $mailpn_img_tag) && !preg_match("/\balt\s*=\s*'[^']+'/i", $mailpn_img_tag)) {
                  $mailpn_images_without_alt++;
                }
              }
            }
            if ($mailpn_images_without_alt > 0) {
              $success_message .= ' ' . sprintf(
                /* translators: %d: number of images without alternative text */
                esc_html__('Warning: %d image(s) in this campaign have no alternative text; add alt text so the email stays accessible when images are blocked.', 'mailpn'),
                $mailpn_images_without_alt
              );
            }
            echo wp_json_encode(['error_key' => '', 'error_content' => $success_message]);exit();
          } else {
            // Build detailed error message
            $error_message = esc_html__('Failed to send test email', 'mailpn');
            $error_details = [];

            // Use the direct test error if available
            if (!empty($test_error)) {
              $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $test_error;
              $error_details['phpmailer_error'] = $test_error;
            } else {
              // Check for errors captured by the error handler
              if (!empty($phpmailer_error)) {
                $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $phpmailer_error;
                $error_details['phpmailer_error'] = $phpmailer_error;
              } else {
                // Check globally stored error information
                if (isset($GLOBALS['mailpn_last_error']) && is_array($GLOBALS['mailpn_last_error'])) {
                  $last_error = $GLOBALS['mailpn_last_error'];
                  if (!empty($last_error['message'])) {
                    $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $last_error['message'];
                    $error_details = array_merge($error_details, $last_error);
                  }
                } else {
                  // Check PHPMailer errors directly
                  if (isset($GLOBALS['phpmailer']) && is_object($GLOBALS['phpmailer'])) {
                    $phpmailer_error_info = $GLOBALS['phpmailer']->ErrorInfo;
                    if (!empty($phpmailer_error_info)) {
                      $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $phpmailer_error_info;
                      $error_details['phpmailer_error_info'] = $phpmailer_error_info;
                    }
                  }
                }
              }
            }

            // If no specific error, add diagnostic information
            if ($error_message === esc_html__('Failed to send test email', 'mailpn')) {
              $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . self::mailpn_build_mail_diagnostic();
            }

            // Log the error with full details
            self::mailpn_log_email_error('campaign_test_email', $error_message, array_merge([
              'post_id' => $post_id,
              'user_id' => $user_id,
              'user_email' => $user_email,
              'subject' => $subject,
              'config_check_passed' => empty($config_errors),
            ], $error_details));

            echo wp_json_encode(['error_key' => 'mailpn_test_email_send_error', 'error_content' => $error_message]);exit();
          }
          
          break;
        case 'mailpn_update_user_role':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'mailpn_role_error', 'error_content' => esc_html__('Unauthorized access.', 'mailpn')]);
            exit();
          }

          $role_action = !empty($_POST['role_action']) ? sanitize_text_field(wp_unslash($_POST['role_action'])) : '';
          $role = !empty($_POST['role']) ? sanitize_text_field(wp_unslash($_POST['role'])) : '';
          $user_ids = !empty($_POST['user_ids']) ? array_map('intval', wp_unslash($_POST['user_ids'])) : [];
          $role_nonce = !empty($_POST['role_nonce']) ? sanitize_text_field(wp_unslash($_POST['role_nonce'])) : '';

          if (!wp_verify_nonce($role_nonce, 'mailpn-role-assignment')) {
            echo wp_json_encode(['error_key' => 'mailpn_role_nonce_error', 'error_content' => esc_html__('Security check failed.', 'mailpn')]);
            exit();
          }

          $plugin_roles = ['mailpn_role_manager'];
          $role_labels = ['mailpn_role_manager' => __('MailPN', 'mailpn')];

          if (!in_array($role, $plugin_roles)) {
            echo wp_json_encode(['error_key' => 'mailpn_role_invalid', 'error_content' => esc_html__('Invalid role specified.', 'mailpn')]);
            exit();
          }

          if (empty($user_ids)) {
            echo wp_json_encode(['error_key' => 'mailpn_role_no_users', 'error_content' => esc_html__('No users selected.', 'mailpn')]);
            exit();
          }

          $updated_count = 0;
          foreach ($user_ids as $user_id) {
            $user = get_user_by('id', $user_id);
            if ($user) {
              if ($role_action === 'assign') {
                $user->add_role($role);
                $updated_count++;
              } elseif ($role_action === 'remove') {
                $user->remove_role($role);
                $updated_count++;
              }
            }
          }

          $role_label_text = isset($role_labels[$role]) ? $role_labels[$role] : $role;
          if ($role_action === 'assign') {
            /* translators: %1$d: number of users updated, %2$s: role name */
            $message = sprintf(__('%1$d user(s) have been assigned the %2$s role.', 'mailpn'), $updated_count, $role_label_text);
          } else {
            /* translators: %1$d: number of users updated, %2$s: role name */
            $message = sprintf(__('%1$d user(s) have been removed from the %2$s role.', 'mailpn'), $updated_count, $role_label_text);
          }

          echo wp_json_encode(['error_key' => '', 'error_content' => $message]);
          exit();
          break;
        case 'mailpn_dashboard_stats_period':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'no_permission', 'error_content' => esc_html__('You do not have permission.', 'mailpn')]);
            exit();
          }
          MAILPN_Dashboard::ajax_dashboard_stats_period();
          exit();
          break;

        case 'mailpn_dashboard_stats_table':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'no_permission', 'error_content' => esc_html__('You do not have permission.', 'mailpn')]);
            exit();
          }
          MAILPN_Dashboard::ajax_dashboard_stats_table();
          exit();
          break;

        case 'mailpn_status_details':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'no_permission', 'error_content' => esc_html__('You do not have permission.', 'mailpn')]);
            exit();
          }
          $detail_post_id = !empty($_POST['post_id']) ? intval(wp_unslash($_POST['post_id'])) : 0;
          if (empty($detail_post_id)) {
            echo wp_json_encode(['error_key' => 'missing_id', 'error_content' => esc_html__('Missing email ID.', 'mailpn')]);
            exit();
          }
          echo wp_json_encode([
            'error_key' => '',
            'html' => MAILPN_Post_Type_Mail::mailpn_get_status_popup_html($detail_post_id),
          ]);
          exit();
          break;

        case 'mailpn_settings_export':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit();
          }

          $settings  = new MAILPN_Settings();
          $options   = $settings->mailpn_get_options();
          $export    = [];

          foreach ($options as $key => $config) {
            // Secrets never leave the site in an export file.
            if (MAILPN_Secrets::is_secret_key($key)) continue;
            if (!isset($config['input']) || in_array($config['input'], ['html_multi'])) continue;
            if (isset($config['type']) && in_array($config['type'], ['nonce', 'submit'])) continue;
            if (isset($config['section'])) continue;

            $value = get_option($key, '');
            if ($value !== '') {
              $export[$key] = $value;
            }
          }

          echo wp_json_encode(['error_key' => '', 'settings' => $export]);
          exit();
          break;

        case 'mailpn_settings_import':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit();
          }

          $raw = isset($_POST['settings']) && is_string($_POST['settings']) ? wp_unslash($_POST['settings']) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload; only allowlisted keys with scalar values are imported below.
          $import = json_decode($raw, true);

          if (!is_array($import) || empty($import)) {
            echo wp_json_encode(['error_key' => 'invalid_data', 'error_content' => 'Invalid settings data.']);
            exit();
          }

          $settings  = new MAILPN_Settings();
          $options   = $settings->mailpn_get_options();
          $allowed   = array_keys($options);
          $count     = 0;
          $skipped_secrets = 0;

          foreach ($import as $key => $value) {
            // Secrets are not imported (older exports may contain them):
            // they must be re-entered manually on this site.
            if (MAILPN_Secrets::is_secret_key($key)) {
              $skipped_secrets++;
              continue;
            }
            if (in_array($key, $allowed, true) && is_scalar($value)) {
              update_option($key, sanitize_text_field((string) $value));
              $count++;
            }
          }

          echo wp_json_encode(['error_key' => '', 'count' => $count, 'skipped_secrets' => $skipped_secrets]);
          exit();
          break;

        case 'mailpn_install_plugin':
          if (!current_user_can('install_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
          $allowed_slugs = ['pn-customers-manager', 'userspn', 'pn-tasks-manager', 'pn-cookies-manager', 'pn-learning-manager'];

          if (!in_array($slug, $allowed_slugs, true)) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
          include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
          include_once ABSPATH . 'wp-admin/includes/plugin.php';

          $api = plugins_api('plugin_information', [
            'slug'   => $slug,
            'fields' => ['sections' => false],
          ]);

          if (is_wp_error($api)) {
            echo wp_json_encode(['error_key' => 'api_error', 'error_content' => $api->get_error_message()]);
            exit;
          }

          $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());
          $result   = $upgrader->install($api->download_link);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'install_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          if ($result === false) {
            echo wp_json_encode(['error_key' => 'install_failed', 'error_content' => 'Installation failed.']);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'mailpn_activate_plugin':
          if (!current_user_can('activate_plugins')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $slug = isset($_POST['slug']) ? sanitize_text_field(wp_unslash($_POST['slug'])) : '';
          $plugin_files = [
            'pn-customers-manager' => 'pn-customers-manager/pn-customers-manager.php',
            'userspn'              => 'userspn/userspn.php',
            'pn-tasks-manager'     => 'pn-tasks-manager/pn-tasks-manager.php',
            'pn-cookies-manager'   => 'pn-cookies-manager/pn-cookies-manager.php',
            'pn-learning-manager'  => 'pn-learning-manager/pn-learning-manager.php',
          ];

          if (!isset($plugin_files[$slug])) {
            echo wp_json_encode(['error_key' => 'invalid_slug']);
            exit;
          }

          $plugin_file = $plugin_files[$slug];
          $result = activate_plugin($plugin_file);

          if (is_wp_error($result)) {
            echo wp_json_encode(['error_key' => 'activate_error', 'error_content' => $result->get_error_message()]);
            exit;
          }

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;
        case 'mailpn_get_queue_details':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $mail_id = !empty($_POST['mail_id']) ? intval(wp_unslash($_POST['mail_id'])) : 0;

          $queue_data = get_option('mailpn_queue', []);
          $queue_paused = get_option('mailpn_queue_paused');
          $paused_by_errors = get_option('mailpn_queue_paused_by_errors');
          $consecutive_errors = get_option('mailpn_consecutive_errors_count', 0);
          $consecutive_limit = get_option('mailpn_consecutive_errors_limit', 10);
          $mails_sent_today = get_option('mailpn_mails_sent_today', 0);
          $daily_limit = get_option('mailpn_sent_every_day', 500);
          $rate_limit = get_option('mailpn_sent_every_ten_minutes', 5);
          $paused_daily_limit = $mails_sent_today >= $daily_limit;

          // Calculate total pending across ALL templates (global queue)
          $total_pending = 0;
          $pending_list = [];
          $preview_limit = 30; // Show up to 30 emails from global queue

          foreach ($queue_data as $template_id => $users) {
            if (!empty($users)) {
              $total_pending += count($users);

              // Add users from this template to the list
              foreach ($users as $user_id) {
                if (count($pending_list) >= $preview_limit) break 2;

                $user = get_userdata($user_id);
                $template = get_post($template_id);

                if ($user && $template) {
                  $pending_list[] = [
                    'id' => $user_id,
                    'name' => trim($user->first_name . ' ' . $user->last_name),
                    'email' => $user->user_email,
                    'template_id' => $template_id,
                    'template_title' => $template->post_title,
                  ];
                }
              }
            }
          }

          // Check if we've hit the daily limit
          $remaining_today = $daily_limit - $mails_sent_today;
          $hit_daily_limit = $remaining_today <= 0;

          // Calculate percentage of daily limit used
          $daily_percentage = ($mails_sent_today / $daily_limit) * 100;

          // Determine if emails will send tomorrow
          $will_send_tomorrow = $hit_daily_limit ||
                                $paused_daily_limit ||
                                (!empty($queue_paused) && $daily_percentage >= 85);

          // Determine if system is effectively paused
          $is_paused = !empty($queue_paused) || $hit_daily_limit || $will_send_tomorrow;

          echo wp_json_encode([
            'error_key' => '',
            'is_paused' => $is_paused,
            'paused_by_errors' => !empty($paused_by_errors),
            'paused_daily_limit' => $paused_daily_limit,
            'hit_daily_limit' => $hit_daily_limit,
            'pause_timestamp' => $queue_paused,
            'consecutive_errors' => $consecutive_errors,
            'consecutive_limit' => $consecutive_limit,
            'mails_sent_today' => $mails_sent_today,
            'daily_limit' => $daily_limit,
            'rate_limit' => $rate_limit,
            'remaining_today' => max(0, $remaining_today),
            'total_pending' => $total_pending,
            'pending_list' => $pending_list,
            'showing_sample' => $total_pending > $preview_limit,
          ]);
          exit;
          break;
        case 'mailpn_resume_queue':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          // Resume queue by removing pause flags
          delete_option('mailpn_queue_paused');
          delete_option('mailpn_queue_paused_by_errors');
          delete_option('mailpn_queue_paused_manual');
          delete_option('mailpn_consecutive_errors_count');

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;
        case 'mailpn_pause_queue':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          // Pause queue by setting pause flag. A manual pause is
          // flagged as such: it never auto-expires and only an
          // explicit resume lifts it (see mailpn_queue_process()).
          update_option('mailpn_queue_paused', time());
          update_option('mailpn_queue_paused_manual', time());
          // Don't set paused_by_errors flag as this is a manual pause

          echo wp_json_encode(['error_key' => '']);
          exit;
          break;
        case 'mailpn_stop_queue':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          // Stop is the transport's hard stop, unlike pause: sending
          // halts AND every pending email is cancelled, so the queue
          // is emptied. The pause flag is set as well, leaving the
          // transport halted; a later resume only re-arms an empty
          // queue, and anything enqueued afterwards still waits for
          // an explicit resume.
          $queue_data = get_option('mailpn_queue', []);
          $stopped_count = 0;
          if (is_array($queue_data)) {
            foreach ($queue_data as $mail_users) {
              if (is_array($mail_users)) {
                $stopped_count += count($mail_users);
              }
            }
          }

          update_option('mailpn_queue', []);
          update_option('mailpn_queue_paused', time());
          update_option('mailpn_queue_paused_manual', time());
          // Don't keep the paused-by-errors flag: this is a manual stop
          delete_option('mailpn_queue_paused_by_errors');

          echo wp_json_encode(['error_key' => '', 'success' => true, 'stopped_count' => $stopped_count]);
          exit;
          break;
        case 'mailpn_get_error_details':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $rec_id = !empty($_POST['rec_id']) ? intval(wp_unslash($_POST['rec_id'])) : 0;
          if (!$rec_id) {
            echo wp_json_encode(['error_key' => 'invalid_rec_id']);
            exit;
          }

          // Get all error information
          $error_message = get_post_meta($rec_id, 'mailpn_rec_error', true);
          $to_email = get_post_meta($rec_id, 'mailpn_rec_to_email', true);
          $to_user_id = get_post_meta($rec_id, 'mailpn_rec_to', true);
          $subject = get_post_meta($rec_id, 'mailpn_rec_subject', true);
          $mail_id = get_post_meta($rec_id, 'mailpn_rec_mail_id', true);
          $sent_datetime = get_post_meta($rec_id, 'mailpn_rec_sent_datetime', true);
          $headers = get_post_meta($rec_id, 'mailpn_rec_headers', true);
          $server_ip = get_post_meta($rec_id, 'mailpn_rec_server_ip', true);

          // Parse error message into sections
          $error_lines = !empty($error_message) ? explode("\n", $error_message) : [];

          // Get user info
          $user_info = null;
          if ($to_user_id) {
            $user = get_userdata($to_user_id);
            if ($user) {
              $user_info = [
                'id' => $to_user_id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
                'email' => $user->user_email,
              ];
            }
          }

          // Get template info
          $template_info = null;
          if ($mail_id) {
            $template = get_post($mail_id);
            if ($template) {
              $template_info = [
                'id' => $mail_id,
                'title' => $template->post_title,
              ];
            }
          }

          echo wp_json_encode([
            'error_key' => '',
            'rec_id' => $rec_id,
            'error_message' => $error_message,
            'error_lines' => $error_lines,
            'to_email' => $to_email,
            'subject' => $subject,
            'sent_datetime' => $sent_datetime,
            'headers' => $headers,
            'server_ip' => $server_ip,
            'user_info' => $user_info,
            'template_info' => $template_info,
          ]);
          exit;
          break;
        case 'mailpn_get_global_queue_status':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $queue_data = get_option('mailpn_queue', []);
          $queue_paused = get_option('mailpn_queue_paused');
          $paused_by_errors = get_option('mailpn_queue_paused_by_errors');
          $mails_sent_today = get_option('mailpn_mails_sent_today', 0);
          $daily_limit = get_option('mailpn_sent_every_day', 500);
          $rate_limit = get_option('mailpn_sent_every_ten_minutes', 5);
          $paused_daily_limit = $mails_sent_today >= $daily_limit;

          // Calculate total pending across all templates
          $total_pending = 0;
          $templates_in_queue = [];
          $templates_time_window = []; // Time window info indexed by mail_id
          foreach ($queue_data as $mail_id => $users) {
            if (!empty($users)) {
              $count = count($users);
              $total_pending += $count;
              $template = get_post($mail_id);
              if ($template) {
                $template_data = [
                  'id' => $mail_id,
                  'title' => $template->post_title,
                  'pending' => $count,
                ];

                // Check time window for this template
                if (get_post_meta($mail_id, 'mailpn_time', true) === 'on') {
                  $date_start = get_post_meta($mail_id, 'mailpn_date_start', true);
                  $time_start = get_post_meta($mail_id, 'mailpn_time_start', true);

                  if (!empty($date_start)) {
                    $start_string = $date_start . (!empty($time_start) ? ' ' . $time_start : ' 00:00');
                    $start_timestamp = strtotime($start_string);
                    $now = current_time('timestamp');

                    if ($start_timestamp && $now < $start_timestamp) {
                      $formatted_start = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $start_timestamp);
                      $template_data['scheduled_start'] = $formatted_start;
                      $templates_time_window[$mail_id] = [
                        'is_scheduled' => true,
                        'scheduled_start' => $formatted_start,
                        'scheduled_start_timestamp' => $start_timestamp,
                      ];
                    }
                  }
                }

                $templates_in_queue[] = $template_data;
              }
            }
          }

          // Get next batch to send (up to 3x rate limit for preview by default)
          $next_batch = [];
          $batch_count = 0;
          $preview_multiplier = isset($_POST['preview_multiplier']) ? intval(wp_unslash($_POST['preview_multiplier'])) : 3;
          $preview_limit = $rate_limit * $preview_multiplier; // Show up to N batches
          $current_time = current_time('timestamp');

          // Check if we've hit the daily limit
          $remaining_today = $daily_limit - $mails_sent_today;
          $hit_daily_limit = $remaining_today <= 0;

          // Calculate percentage of daily limit used
          $daily_percentage = ($mails_sent_today / $daily_limit) * 100;

          // Determine if emails will send tomorrow:
          // 1. If we hit the daily limit (no quota left) → tomorrow
          // 2. If paused and we've used 85%+ of daily limit → likely tomorrow
          // 3. If paused by daily limit explicitly → tomorrow
          $will_send_tomorrow = $hit_daily_limit ||
                                $paused_daily_limit ||
                                (!empty($queue_paused) && $daily_percentage >= 85);

          // If we hit the daily limit or queue is paused with high usage, calculate from tomorrow
          $base_time = $current_time;
          if ($will_send_tomorrow) {
            // Set base time to tomorrow at the same time
            $base_time = strtotime('tomorrow', $current_time);
          }

          foreach ($queue_data as $mail_id => $users) {
            if ($batch_count >= $preview_limit) break;
            foreach ($users as $user_id) {
              if ($batch_count >= $preview_limit) break;
              $user = get_userdata($user_id);
              if ($user) {
                // Calculate estimated send time based on position in queue
                // Each batch of rate_limit emails takes 10 minutes

                if ($will_send_tomorrow) {
                  // All emails start from tomorrow
                  $batch_number = floor($batch_count / $rate_limit);
                  $estimated_minutes = $batch_number * 10;
                  $estimated_timestamp = $base_time + ($estimated_minutes * 60);
                  $is_tomorrow = true;
                } else {
                  // Check if this batch will fit in today's remaining quota
                  $batch_number = floor($batch_count / $rate_limit);
                  $emails_before_this = $batch_count;

                  if ($emails_before_this < $remaining_today) {
                    // This email can be sent today
                    $estimated_minutes = $batch_number * 10;
                    $estimated_timestamp = $base_time + ($estimated_minutes * 60);
                    $is_tomorrow = false;
                  } else {
                    // This email will be sent tomorrow
                    $tomorrow = strtotime('tomorrow', $current_time);
                    $emails_tomorrow = $emails_before_this - $remaining_today;
                    $batch_number_tomorrow = floor($emails_tomorrow / $rate_limit);
                    $estimated_minutes = $batch_number_tomorrow * 10;
                    $estimated_timestamp = $tomorrow + ($estimated_minutes * 60);
                    $is_tomorrow = true;
                  }
                }

                $batch_item = [
                  'user_id' => $user_id,
                  'name' => trim($user->first_name . ' ' . $user->last_name),
                  'email' => $user->user_email,
                  'template_id' => $mail_id,
                  'template_title' => get_the_title($mail_id),
                  'estimated_send_time' => $estimated_timestamp,
                  'estimated_send_formatted' => date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $estimated_timestamp),
                  'batch_number' => $batch_number,
                  'sends_tomorrow' => $is_tomorrow,
                  'is_scheduled' => false,
                  'scheduled_start' => '',
                ];

                // Override with time window info if this template is scheduled for the future
                if (!empty($templates_time_window[$mail_id])) {
                  $tw = $templates_time_window[$mail_id];
                  $batch_item['is_scheduled'] = true;
                  $batch_item['scheduled_start'] = $tw['scheduled_start'];
                  $batch_item['estimated_send_formatted'] = $tw['scheduled_start'];
                  $batch_item['sends_tomorrow'] = false;
                }

                $next_batch[] = $batch_item;
                $batch_count++;
              }
            }
          }

          // Determine if system is effectively paused
          $is_paused = !empty($queue_paused) || $hit_daily_limit || $will_send_tomorrow;

          // Check if there are more items beyond what we're showing
          $has_more_items = $total_pending > count($next_batch);

          echo wp_json_encode([
            'error_key' => '',
            'is_active' => !empty($queue_data) && !$is_paused,
            'is_paused' => $is_paused,
            'paused_by_errors' => !empty($paused_by_errors),
            'paused_daily_limit' => $paused_daily_limit,
            'hit_daily_limit' => $hit_daily_limit,
            'remaining_today' => max(0, $remaining_today),
            'total_pending' => $total_pending,
            'templates_in_queue' => $templates_in_queue,
            'next_batch' => $next_batch,
            'next_batch_shown' => count($next_batch),
            'has_more_items' => $has_more_items,
            'preview_multiplier' => $preview_multiplier,
            'mails_sent_today' => $mails_sent_today,
            'daily_limit' => $daily_limit,
            'rate_limit' => $rate_limit,
            'resume_tomorrow' => $hit_daily_limit || $will_send_tomorrow ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime('tomorrow', $current_time)) : '',
          ]);
          exit;
          break;
        case 'mailpn_remove_from_queue':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $mail_id = isset($_POST['mail_id']) ? intval(wp_unslash($_POST['mail_id'])) : 0;
          $user_id = isset($_POST['user_id']) ? intval(wp_unslash($_POST['user_id'])) : 0;

          if (!$mail_id || !$user_id) {
            echo wp_json_encode(['error_key' => 'invalid_params']);
            exit;
          }

          $queue_data = get_option('mailpn_queue', []);

          // Remove the user from the queue for this template
          if (isset($queue_data[$mail_id])) {
            $user_key = array_search($user_id, $queue_data[$mail_id]);
            if ($user_key !== false) {
              unset($queue_data[$mail_id][$user_key]);

              // If the queue for this mail_id is now empty, remove it completely
              if (empty($queue_data[$mail_id])) {
                unset($queue_data[$mail_id]);
              }

              update_option('mailpn_queue', $queue_data);

              echo wp_json_encode(['error_key' => '', 'success' => true]);
            } else {
              echo wp_json_encode(['error_key' => 'user_not_found']);
            }
          } else {
            echo wp_json_encode(['error_key' => 'template_not_found']);
          }
          exit;
          break;
        case 'mailpn_check_deliverability':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $checks = [];
          $score = 100;
          $from_email = get_option('mailpn_smtp_from_email');
          if (empty($from_email)) {
            $from_email = get_option('mailpn_from_email');
          }
          if (empty($from_email)) {
            $from_email = get_option('admin_email');
          }

          // Extract domain from email
          $domain = '';
          if (!empty($from_email) && strpos($from_email, '@') !== false) {
            $domain = substr($from_email, strpos($from_email, '@') + 1);
          }

          // Check 1: SPF Record
          if (!empty($domain)) {
            $spf_record = dns_get_record($domain, DNS_TXT);
            $has_spf = false;
            foreach ($spf_record as $record) {
              if (isset($record['txt']) && strpos($record['txt'], 'v=spf1') !== false) {
                $has_spf = true;
                break;
              }
            }
            $checks['spf'] = [
              'name' => 'SPF Record',
              'status' => $has_spf ? 'passed' : 'failed',
              'message' => $has_spf ? __('SPF record found and configured', 'mailpn') : __('SPF record not found. Add an SPF record to authorize your server.', 'mailpn'),
              'suggestion' => !$has_spf ? __('Add a TXT record to your DNS: "v=spf1 mx a ~all" or contact your hosting provider to configure SPF.', 'mailpn') : '',
            ];
            if (!$has_spf) $score -= 25;
          } else {
            $checks['spf'] = [
              'name' => 'SPF Record',
              'status' => 'failed',
              'message' => __('No email configured. Configure email in settings first.', 'mailpn'),
              'suggestion' => __('Go to Settings → Email contents and configure "From Email" field.', 'mailpn'),
            ];
            $score -= 25;
          }

          // Check 2: DKIM Record
          if (!empty($domain)) {
            // Direct TXT selectors plus delegated DKIM: many providers
            // (e.g. Hostinger) publish the key behind a CNAME at
            // <selector>._domainkey, so checking only a few selectors
            // for a TXT record reports healthy domains as missing DKIM.
            $dkim_selectors = ['default', 'selector1', 'selector2', 'mail', 'k1', 'google', 'hostingermail-a', 'hostingermail-b', 'hostingermail-c'];
            $has_dkim = false;
            $dkim_txt_has_key = function ($records) {
              if (empty($records) || !is_array($records)) {
                return false;
              }
              foreach ($records as $record) {
                $txt = isset($record['txt']) ? (string) $record['txt'] : '';
                if ($txt === '' && !empty($record['entries']) && is_array($record['entries'])) {
                  $txt = implode('', $record['entries']);
                }
                if (strpos($txt, 'v=DKIM1') !== false) {
                  return true;
                }
              }
              return false;
            };
            foreach ($dkim_selectors as $selector) {
              $dkim_domain = $selector . '._domainkey.' . $domain;
              if ($dkim_txt_has_key(@dns_get_record($dkim_domain, DNS_TXT))) {
                $has_dkim = true;
                break;
              }
              // Delegated DKIM: follow the CNAME to the provider's
              // DKIM host and read the key published there.
              $dkim_cname = @dns_get_record($dkim_domain, DNS_CNAME);
              if (!empty($dkim_cname) && is_array($dkim_cname)) {
                foreach ($dkim_cname as $cname_record) {
                  $dkim_target = isset($cname_record['target']) ? rtrim((string) $cname_record['target'], '.') : '';
                  if ($dkim_target === '') {
                    continue;
                  }
                  if ($dkim_txt_has_key(@dns_get_record($dkim_target, DNS_TXT))) {
                    $has_dkim = true;
                    break 2;
                  }
                  // A CNAME into a provider DKIM host means signing is
                  // delegated there even when the key lookup comes
                  // back empty.
                  if (strpos($dkim_target, '.dkim.') !== false) {
                    $has_dkim = true;
                    break 2;
                  }
                }
              }
            }
            $checks['dkim'] = [
              'name' => 'DKIM Record',
              'status' => $has_dkim ? 'passed' : 'warning',
              'message' => $has_dkim ? __('DKIM record found', 'mailpn') : __('DKIM record not found. DKIM helps prevent email spoofing.', 'mailpn'),
              'suggestion' => !$has_dkim ? __('Contact your email provider or hosting to enable DKIM signing. They will provide DNS records to add to your domain.', 'mailpn') : '',
            ];
            if (!$has_dkim) $score -= 15;
          }

          // Check 3: DMARC Record
          if (!empty($domain)) {
            $dmarc_domain = '_dmarc.' . $domain;
            $dmarc_record = @dns_get_record($dmarc_domain, DNS_TXT);
            $has_dmarc = false;
            if (!empty($dmarc_record)) {
              foreach ($dmarc_record as $record) {
                if (isset($record['txt']) && strpos($record['txt'], 'v=DMARC1') !== false) {
                  $has_dmarc = true;
                  break;
                }
              }
            }
            $checks['dmarc'] = [
              'name' => 'DMARC Record',
              'status' => $has_dmarc ? 'passed' : 'warning',
              'message' => $has_dmarc ? __('DMARC policy configured', 'mailpn') : __('DMARC not configured. Recommended for better deliverability.', 'mailpn'),
              /* translators: %1$s: email domain, %2$s: sender email address */
              'suggestion' => !$has_dmarc ? sprintf(__('Add a TXT record at "_dmarc.%1$s" with value: "v=DMARC1; p=none; rua=mailto:%2$s"', 'mailpn'), $domain, $from_email) : '',
            ];
            if (!$has_dmarc) $score -= 10;
          }

          // Check 4: MX Records
          if (!empty($domain)) {
            $mx_records = @dns_get_record($domain, DNS_MX);
            $has_mx = !empty($mx_records);
            $checks['mx'] = [
              'name' => 'MX Records',
              'status' => $has_mx ? 'passed' : 'failed',
              'message' => $has_mx ? __('MX records configured', 'mailpn') : __('MX records not found', 'mailpn'),
              'suggestion' => !$has_mx ? __('Contact your hosting provider to configure MX records for your domain.', 'mailpn') : '',
            ];
            if (!$has_mx) $score -= 20;
          }

          // Check 5: SMTP Configuration
          $smtp_enabled = get_option('mailpn_smtp_enabled') == 'on';
          $smtp_host = get_option('mailpn_smtp_host');
          $smtp_port = get_option('mailpn_smtp_port');
          $smtp_secure = get_option('mailpn_smtp_secure');

          if ($smtp_enabled && !empty($smtp_host) && !empty($smtp_port)) {
            $checks['smtp'] = [
              'name' => 'SMTP Configuration',
              'status' => 'passed',
              /* translators: %1$s: SMTP host, %2$s: SMTP port, %3$s: encryption type */
              'message' => sprintf(__('SMTP enabled (%1$s:%2$s with %3$s)', 'mailpn'), $smtp_host, $smtp_port, $smtp_secure),
              'suggestion' => '',
            ];
          } else {
            $checks['smtp'] = [
              'name' => 'SMTP Configuration',
              'status' => 'warning',
              'message' => __('SMTP not configured. Using PHP mail() function may have lower deliverability.', 'mailpn'),
              'suggestion' => __('Configure SMTP in Settings → SMTP Configuration. Use services like Gmail, SendGrid, or Mailgun for better deliverability.', 'mailpn'),
            ];
            $score -= 15;
          }

          // Check 6: From Email Configuration
          if (!empty($from_email) && filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
            $checks['from_email'] = [
              'name' => 'From Email',
              'status' => 'passed',
              /* translators: %s: sender email address */
              'message' => sprintf(__('Configured: %s', 'mailpn'), $from_email),
              'suggestion' => '',
            ];
          } else {
            $checks['from_email'] = [
              'name' => 'From Email',
              'status' => 'failed',
              'message' => __('From email not configured or invalid', 'mailpn'),
              'suggestion' => __('Go to Settings → Email contents and configure a valid email address in "From Email" field.', 'mailpn'),
            ];
            $score -= 15;
          }

          // Check 7: Open Tracking (JavaScript in emails)
          $open_tracking_enabled = get_option('mailpn_open_tracking') == 'on';
          if (!$open_tracking_enabled) {
            $checks['open_tracking'] = [
              'name' => 'Email JavaScript',
              'status' => 'passed',
              'message' => __('Open tracking disabled - no JavaScript in emails', 'mailpn'),
              'suggestion' => '',
            ];
          } else {
            $checks['open_tracking'] = [
              'name' => 'Email JavaScript',
              'status' => 'warning',
              'message' => __('Open tracking enabled - uses inline JavaScript which may affect spam score', 'mailpn'),
              'suggestion' => __('Consider disabling "Enable open tracking" in Settings → Email mechanics to improve deliverability. Spam filters penalize JavaScript in emails.', 'mailpn'),
            ];
            $score -= 10;
          }

          // Check 8: List-Unsubscribe Header
          // Always present for user IDs with UsersPN, or generic for direct emails
          $checks['list_unsubscribe'] = [
            'name' => 'List-Unsubscribe Header',
            'status' => 'passed',
            'message' => __('List-Unsubscribe header configured for all emails', 'mailpn'),
            'suggestion' => '',
          ];

          // Check 9: Text/Plain Version
          // Every HTML email is sent as multipart/alternative with a
          // generated plain-text part (see mailpn_add_plain_text_part),
          // so this check is satisfied by the sending path itself.
          $checks['text_version'] = [
            'name' => 'Text/Plain Version',
            'status' => 'passed',
            'message' => __('Emails are sent as multipart (HTML + text/plain)', 'mailpn'),
            'suggestion' => '',
          ];

          $score = max(0, $score);

          echo wp_json_encode([
            'error_key' => '',
            'score' => $score,
            'checks' => $checks,
            'domain' => $domain,
          ]);
          exit;
          break;
        case 'mailpn_spam_scan_run':
          // "Run now" for the scheduled spam & deliverability scan
          // (1.0.241). The dispatcher already required manage_options;
          // the check stays as defense in depth. Runs the full scan,
          // stores it in the history and returns the re-rendered panel
          // body (status line + latest result + history).
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          if (!class_exists('MAILPN_Spam_Scan')) {
            echo wp_json_encode(['error_key' => 'spam_scan_unavailable']);
            exit;
          }

          $spam_scan_result = MAILPN_Spam_Scan::run_scan('manual');

          ob_start();
          MAILPN_Spam_Scan::render_panel_body();
          $spam_scan_panel_html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'status' => $spam_scan_result['status'],
            'panel_html' => $spam_scan_panel_html,
          ]);
          exit;
          break;
        case 'mailpn_mail_audit_run':
          // "Run audit" for the email audit (1.0.242). The
          // dispatcher already required manage_options; the check
          // stays as defense in depth. Runs the full audit, stores
          // it in the review history and returns the re-rendered
          // panel body (status line + latest audit + comparison +
          // history).
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          if (!class_exists('MAILPN_Mail_Audit')) {
            echo wp_json_encode(['error_key' => 'mail_audit_unavailable']);
            exit;
          }

          $mail_audit_result = MAILPN_Mail_Audit::run_audit('manual');

          ob_start();
          MAILPN_Mail_Audit::render_panel_body();
          $mail_audit_panel_html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'status' => $mail_audit_result['status'],
            'score' => $mail_audit_result['score'],
            'panel_html' => $mail_audit_panel_html,
          ]);
          exit;
          break;
        case 'mailpn_bounce_test':
          // "Test connection" for the automatic bounce processing
          // mailbox (1.0.248). Validates the IMAP login and folder
          // only: it never processes a message. The dispatcher
          // already required manage_options; the check stays as
          // defense in depth.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          if (!class_exists('MAILPN_Bounce_Processor')) {
            echo wp_json_encode(['error_key' => 'bounce_processing_unavailable']);
            exit;
          }

          $bounce_test_result = MAILPN_Bounce_Processor::test_connection();

          echo wp_json_encode([
            'error_key' => '',
            'ok' => $bounce_test_result['ok'],
            'message' => $bounce_test_result['message'],
          ]);
          exit;
          break;
        case 'mailpn_bounce_run':
          // "Process now" for the automatic bounce processing
          // (1.0.248). Runs one full pass over the bounce mailbox,
          // stores the run and returns the re-rendered panel body
          // (status line + rates + last run + recent bounces). A
          // failed pass is reported in the run itself, never as a
          // sending failure: the queue is not involved here.
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          if (!class_exists('MAILPN_Bounce_Processor')) {
            echo wp_json_encode(['error_key' => 'bounce_processing_unavailable']);
            exit;
          }

          $bounce_run_result = MAILPN_Bounce_Processor::run_process('manual');

          ob_start();
          MAILPN_Bounce_Processor::render_panel_body();
          $bounce_panel_html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'status' => $bounce_run_result['status'],
            'panel_html' => $bounce_panel_html,
          ]);
          exit;
          break;
        case 'mailpn_review_history_detail':
          // Full detail of one stored review run (spam scan or email
          // audit), loaded by the "Details" buttons of the history
          // lists in both panels (1.0.242).
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          if (!class_exists('MAILPN_Review_History')) {
            echo wp_json_encode(['error_key' => 'review_history_unavailable']);
            exit;
          }

          $review_run_id = !empty($_POST['run_id']) ? absint(wp_unslash($_POST['run_id'])) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- absint() sanitizes the value.
          $review_run = $review_run_id ? MAILPN_Review_History::get_run($review_run_id) : null;

          if (!$review_run) {
            echo wp_json_encode(['error_key' => 'review_run_not_found']);
            exit;
          }

          ob_start();
          MAILPN_Review_History::render_run_detail($review_run);
          $review_detail_html = ob_get_clean();

          echo wp_json_encode([
            'error_key' => '',
            'detail_html' => $review_detail_html,
          ]);
          exit;
          break;
        case 'mailpn_analyze_headers':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $headers = !empty($_POST['headers']) ? sanitize_textarea_field(wp_unslash($_POST['headers'])) : '';

          if (empty($headers)) {
            echo wp_json_encode([
              'error_key' => 'empty_headers',
              'error_content' => __('No headers provided', 'mailpn'),
            ]);
            exit;
          }

          $analysis = [];
          $score = 100;

          // Check SPF
          if (preg_match('/spf=(\w+)/i', $headers, $matches)) {
            $spf_result = strtolower($matches[1]);
            $spf_passed = in_array($spf_result, ['pass', 'neutral']);
            $analysis['spf'] = [
              'name' => 'SPF Validation',
              'status' => $spf_passed ? 'passed' : 'failed',
              /* translators: %s: SPF validation result */
              'message' => sprintf(__('SPF Result: %s', 'mailpn'), $spf_result),
              'suggestion' => !$spf_passed ? __('SPF validation failed. Check your SPF records and ensure your sending server is authorized.', 'mailpn') : '',
            ];
            if (!$spf_passed) $score -= 30;
          } else {
            $analysis['spf'] = [
              'name' => 'SPF Validation',
              'status' => 'warning',
              'message' => __('SPF result not found in headers', 'mailpn'),
              'suggestion' => __('Could not detect SPF validation in headers. This might indicate the headers are incomplete.', 'mailpn'),
            ];
            $score -= 10;
          }

          // Check DKIM
          if (preg_match('/dkim=(\w+)/i', $headers, $matches)) {
            $dkim_result = strtolower($matches[1]);
            $dkim_passed = ($dkim_result === 'pass');
            $analysis['dkim'] = [
              'name' => 'DKIM Signature',
              'status' => $dkim_passed ? 'passed' : 'failed',
              /* translators: %s: DKIM validation result */
              'message' => sprintf(__('DKIM Result: %s', 'mailpn'), $dkim_result),
              'suggestion' => !$dkim_passed ? __('DKIM signature verification failed. Ensure DKIM is properly configured on your email server.', 'mailpn') : '',
            ];
            if (!$dkim_passed) $score -= 25;
          } else {
            $analysis['dkim'] = [
              'name' => 'DKIM Signature',
              'status' => 'warning',
              'message' => __('DKIM result not found in headers', 'mailpn'),
              'suggestion' => __('DKIM signature not detected. Consider enabling DKIM signing for better email authentication.', 'mailpn'),
            ];
            $score -= 15;
          }

          // Check DMARC
          if (preg_match('/dmarc=(\w+)/i', $headers, $matches)) {
            $dmarc_result = strtolower($matches[1]);
            $dmarc_passed = ($dmarc_result === 'pass');
            $analysis['dmarc'] = [
              'name' => 'DMARC Policy',
              'status' => $dmarc_passed ? 'passed' : 'failed',
              /* translators: %s: DMARC validation result */
              'message' => sprintf(__('DMARC Result: %s', 'mailpn'), $dmarc_result),
              'suggestion' => !$dmarc_passed ? __('DMARC validation failed. Review your DMARC policy and alignment.', 'mailpn') : '',
            ];
            if (!$dmarc_passed) $score -= 20;
          }

          // Check for spam headers
          $spam_indicators = [
            'X-Spam-Flag: YES' => 'Email marked as spam',
            'X-Spam-Status: Yes' => 'Spam filters detected spam patterns',
          ];

          foreach ($spam_indicators as $indicator => $message) {
            if (stripos($headers, $indicator) !== false) {
              $analysis['spam_flag'] = [
                'name' => 'Spam Detection',
                'status' => 'failed',
                'message' => $message,
                'suggestion' => __('Your email triggered spam filters. Review content for spam keywords, ensure proper authentication, and check blacklists.', 'mailpn'),
              ];
              $score -= 30;
              break;
            }
          }

          // Check for Return-Path
          if (preg_match('/Return-Path:\s*<?([^>\r\n]+)>?/i', $headers, $matches)) {
            $return_path = trim($matches[1], '<> ');
            $analysis['return_path'] = [
              'name' => 'Return-Path',
              'status' => 'passed',
              /* translators: %s: return-path email address */
              'message' => sprintf(__('Return-Path configured: %s', 'mailpn'), $return_path),
              'suggestion' => '',
            ];
          } else {
            $analysis['return_path'] = [
              'name' => 'Return-Path',
              'status' => 'warning',
              'message' => __('Return-Path not found', 'mailpn'),
              'suggestion' => __('Configure Return-Path header for better bounce handling.', 'mailpn'),
            ];
            $score -= 10;
          }

          $score = max(0, $score);

          echo wp_json_encode([
            'error_key' => '',
            'score' => $score,
            'analysis' => $analysis,
          ]);
          exit;
          break;
        case 'mailpn_view_email_error_log':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit;
          }

          $lines = !empty($_POST['lines']) ? intval(wp_unslash($_POST['lines'])) : 100;
          $log_content = MAILPN_Debug::get_email_error_log($lines);
          $stats = MAILPN_Debug::get_email_error_stats();

          echo wp_json_encode([
            'error_key' => '',
            'log_content' => $log_content,
            'stats' => $stats,
          ]);
          exit;
          break;

        case 'mailpn_clear_email_error_log':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit;
          }

          MAILPN_Debug::clear_email_error_log();

          echo wp_json_encode([
            'error_key' => '',
            'message' => esc_html__('Email error log cleared successfully', 'mailpn'),
          ]);
          exit;
          break;

        case 'mailpn_send_test_email_external':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }

          $to_email = !empty($_POST['to_email']) ? sanitize_email(wp_unslash($_POST['to_email'])) : '';

          if (empty($to_email) || !is_email($to_email)) {
            echo wp_json_encode([
              'error_key' => 'invalid_email',
              'error_content' => __('Please provide a valid email address', 'mailpn'),
            ]);
            exit;
          }

          // Get from email
          $from_email = get_option('mailpn_smtp_from_email');
          if (empty($from_email)) {
            $from_email = get_option('mailpn_from_email');
          }
          if (empty($from_email)) {
            $from_email = get_option('admin_email');
          }

          $from_name = get_option('mailpn_smtp_from_name');
          if (empty($from_name)) {
            $from_name = get_option('mailpn_from_name');
          }
          if (empty($from_name)) {
            $from_name = get_bloginfo('name');
          }

          /* translators: %s: site name */
          $subject = sprintf(__('Deliverability Test from %s', 'mailpn'), get_bloginfo('name'));

          $message = '<html><head><meta charset="UTF-8"></head><body>';
          $message .= '<h2>' . __('Email Deliverability Test', 'mailpn') . '</h2>';
          /* translators: %s: site name wrapped in bold tags */
          $message .= '<p>' . sprintf(__('This is a test email sent from %s to verify email deliverability.', 'mailpn'), '<strong>' . get_bloginfo('name') . '</strong>') . '</p>';
          $message .= '<hr>';
          $message .= '<h3>' . __('Email Configuration:', 'mailpn') . '</h3>';
          $message .= '<ul>';
          $message .= '<li><strong>' . __('From:', 'mailpn') . '</strong> ' . esc_html($from_name) . ' &lt;' . esc_html($from_email) . '&gt;</li>';
          $message .= '<li><strong>' . __('Site:', 'mailpn') . '</strong> ' . get_bloginfo('name') . ' (' . get_site_url() . ')</li>';
          $message .= '<li><strong>' . __('Date:', 'mailpn') . '</strong> ' . date_i18n(get_option('date_format') . ' ' . get_option('time_format')) . '</li>';

          $smtp_enabled = get_option('mailpn_smtp_enabled') == 'on';
          if ($smtp_enabled) {
            $smtp_host = get_option('mailpn_smtp_host');
            $smtp_port = get_option('mailpn_smtp_port');
            $smtp_secure = get_option('mailpn_smtp_secure');
            $message .= '<li><strong>' . __('SMTP:', 'mailpn') . '</strong> ' . esc_html($smtp_host) . ':' . esc_html($smtp_port) . ' (' . esc_html($smtp_secure) . ')</li>';
          } else {
            $message .= '<li><strong>' . __('Mail Method:', 'mailpn') . '</strong> PHP mail()</li>';
          }

          $message .= '</ul>';
          $message .= '<hr>';
          $message .= '<p style="color: #666; font-size: 12px;">' . __('This email was sent using MailPN plugin for WordPress.', 'mailpn') . '</p>';
          $message .= '</body></html>';

          $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
          ];

          $sent = wp_mail($to_email, $subject, $message, $headers);

          if ($sent) {
            echo wp_json_encode([
              'error_key' => '',
              /* translators: %s: recipient email address */
              'message' => sprintf(__('Test email sent successfully to %s. Check Mail-Tester for results.', 'mailpn'), $to_email),
            ]);
          } else {
            echo wp_json_encode([
              'error_key' => 'send_failed',
              'error_content' => esc_html__('Email sending failed', 'mailpn') . ': ' . self::mailpn_build_mail_diagnostic(),
            ]);
          }
          exit;
          break;

        case 'mailpn_search_users_notifications':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'error_key' => 'permission_denied',
              'error_content' => esc_html__('You do not have permission to perform this action.', 'mailpn'),
            ]);
            exit;
          }

          $search_term = !empty($_POST['search_term']) ? sanitize_text_field(wp_unslash($_POST['search_term'])) : '';

          if (empty($search_term)) {
            echo wp_json_encode([
              'error_key' => 'empty_search',
              'error_content' => esc_html__('Please enter a search term.', 'mailpn'),
            ]);
            exit;
          }

          $args = [
            'search' => '*' . $search_term . '*',
            'search_columns' => ['user_login', 'user_email', 'display_name'],
            'number' => 20,
          ];

          $user_query = new WP_User_Query($args);
          $users = $user_query->get_results();
          $users_data = [];

          foreach ($users as $user) {
            $notifications_status = get_user_meta($user->ID, 'userspn_notifications', true);
            $is_active = ($notifications_status === 'on');

            $user_data = [
              'id' => $user->ID,
              'display_name' => $user->display_name,
              'email' => $user->user_email,
              'notifications_active' => $is_active,
            ];

            // Generate autologin link if userspn is active
            if (class_exists('USERSPN_Functions_User') && get_option('userspn_auto_login') === 'on') {
              $user_functions = new USERSPN_Functions_User('userspn', '1.0.0');
              $user_data['autologin_link'] = $user_functions->userspn_link_magic($user->ID, home_url());
            }

            $users_data[] = $user_data;
          }

          // Check if userspn is active
          $userspn_active = class_exists('USERSPN_Functions_User') && get_option('userspn_auto_login') === 'on';

          echo wp_json_encode([
            'error_key' => '',
            'users' => $users_data,
            'userspn_active' => $userspn_active,
          ]);
          exit;
          break;

        case 'mailpn_toggle_user_notifications':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'error_key' => 'permission_denied',
              'error_content' => esc_html__('You do not have permission to perform this action.', 'mailpn'),
            ]);
            exit;
          }

          $user_id = !empty($_POST['user_id']) ? intval(wp_unslash($_POST['user_id'])) : 0;
          $new_status = !empty($_POST['new_status']) ? sanitize_text_field(wp_unslash($_POST['new_status'])) : '';

          if (empty($user_id) || !in_array($new_status, ['on', 'off'], true)) {
            echo wp_json_encode([
              'error_key' => 'invalid_params',
              'error_content' => esc_html__('Invalid parameters.', 'mailpn'),
            ]);
            exit;
          }

          update_user_meta($user_id, 'userspn_notifications', $new_status);

          echo wp_json_encode([
            'error_key' => '',
            'message' => esc_html__('Notification status updated successfully.', 'mailpn'),
          ]);
          exit;
          break;

        case 'mailpn_get_user_notification_stats':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode([
              'error_key' => 'permission_denied',
              'error_content' => esc_html__('You do not have permission to perform this action.', 'mailpn'),
            ]);
            exit;
          }

          $user_id = !empty($_POST['user_id']) ? intval(wp_unslash($_POST['user_id'])) : 0;

          if (empty($user_id)) {
            echo wp_json_encode([
              'error_key' => 'invalid_user',
              'error_content' => esc_html__('Invalid user.', 'mailpn'),
            ]);
            exit;
          }

          $user = get_userdata($user_id);
          if (!$user) {
            echo wp_json_encode([
              'error_key' => 'user_not_found',
              'error_content' => esc_html__('User not found.', 'mailpn'),
            ]);
            exit;
          }

          // Get sending history
          $args = [
            'post_type' => 'mailpn_rec',
            'posts_per_page' => 50,
            'post_status' => 'publish',
            'meta_query' => [
              [
                'key' => 'mailpn_rec_to',
                'value' => $user_id,
                'compare' => '=',
              ],
            ],
            'orderby' => 'date',
            'order' => 'DESC',
          ];

          $query = new WP_Query($args);
          $history = [];
          $stats = [
            'total_sent' => 0,
            'total_opened' => 0,
            'total_clicked' => 0,
            'last_sent' => '',
            'last_opened' => '',
          ];

          if ($query->have_posts()) {
            $stats['total_sent'] = $query->found_posts;

            while ($query->have_posts()) {
              $query->the_post();
              $post_id = get_the_ID();

              $subject = get_post_meta($post_id, 'mailpn_rec_subject', true);
              $sent_date = get_post_meta($post_id, 'mailpn_rec_sent_datetime', true);
              $opened = get_post_meta($post_id, 'mailpn_rec_opened', true);
              $opened_at = get_post_meta($post_id, 'mailpn_rec_opened_at', true);
              $clicks = get_post_meta($post_id, 'mailpn_rec_clicks', true);
              $mail_type = get_post_meta($post_id, 'mailpn_rec_type', true);
              $result = get_post_meta($post_id, 'mailpn_rec_mail_result', true);

              if ($opened) {
                $stats['total_opened']++;
              }

              if (is_array($clicks) && !empty($clicks)) {
                $stats['total_clicked']++;
              }

              if (empty($stats['last_sent'])) {
                $stats['last_sent'] = $sent_date;
              }

              if ($opened && empty($stats['last_opened'])) {
                $stats['last_opened'] = $opened_at;
              }

              $history[] = [
                'subject' => $subject,
                'sent_date' => $sent_date,
                'opened' => (bool) $opened,
                'opened_at' => $opened_at,
                'has_clicks' => is_array($clicks) && !empty($clicks),
                'clicks_count' => is_array($clicks) ? count($clicks) : 0,
                'mail_type' => $mail_type,
                'success' => (bool) $result,
              ];
            }
            wp_reset_postdata();
          }

          echo wp_json_encode([
            'error_key' => '',
            'user' => [
              'id' => $user->ID,
              'display_name' => $user->display_name,
              'email' => $user->user_email,
            ],
            'stats' => $stats,
            'history' => $history,
          ]);
          exit;
          break;

        case 'mailpn_activity_history_table':
          echo wp_json_encode(MAILPN_Activity_History::ajax_table());
          exit;
        case 'mailpn_onboarding_state':
          MAILPN_Tutorial::ajax_onboarding_state();
          break;
        case 'mailpn_onboarding_config':
          MAILPN_Tutorial::ajax_onboarding_config();
          break;
        case 'mailpn_auto_configure':
          MAILPN_Tutorial::ajax_auto_configure();
          break;
        case 'mailpn_quick_setup_dismiss':
          MAILPN_Tutorial::ajax_quick_setup_dismiss();
          break;
        case 'mailpn_rating_submit':
          MAILPN_Tutorial::ajax_rating_submit();
          break;
        case 'mailpn_complete_tutorial':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit();
          }
          $completed = !empty($_POST['completed']) ? intval(wp_unslash($_POST['completed'])) : 0;
          MAILPN_Tutorial::mark_completed($completed ? true : false);
          update_option('mailpn_show_tutorial', '');
          echo wp_json_encode(['success' => true]);
          exit;
          break;

        case 'mailpn_hide_banner':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied']);
            exit;
          }
          update_option('mailpn_show_banner', '');
          echo wp_json_encode(['error_key' => '']);
          exit;
          break;

        case 'mailpn_scan_plugin_emails':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit;
          }

          $active_plugins = get_option('active_plugins', []);
          $results = [];

          // Patterns: mailpn sending functions that plugins use
          $patterns = [
            'mailpn_sender' => '/do_shortcode\s*\(\s*[\'"].*?mailpn-sender/m',
            'queue_add'     => '/mailpn_queue_add\s*\(/m',
          ];

          foreach ($active_plugins as $plugin_file) {
            $plugin_slug = dirname($plugin_file);
            $plugin_dir = WP_PLUGIN_DIR . '/' . $plugin_slug;
            if (!is_dir($plugin_dir)) {
              continue;
            }

            $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file);
            $plugin_name = !empty($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_slug;

            // Find the plugin's menu icon SVG in its assets directory
            $plugin_icon = '';
            $svg_candidates = [
              'assets/media/' . $plugin_slug . '-menu-icon.svg',
              'assets/' . $plugin_slug . '-menu-icon.svg',
            ];
            // Also check for partial name matches (e.g., hostpn-part-menu-icon.svg)
            foreach (['assets/media/', 'assets/'] as $svg_rel_dir) {
              $svg_abs_dir = $plugin_dir . '/' . $svg_rel_dir;
              if (is_dir($svg_abs_dir)) {
                $svg_files = glob($svg_abs_dir . '*menu-icon.svg');
                if (!empty($svg_files)) {
                  $svg_candidates[] = $svg_rel_dir . basename($svg_files[0]);
                }
              }
            }
            foreach ($svg_candidates as $svg_relative) {
              if (file_exists($plugin_dir . '/' . $svg_relative)) {
                $plugin_icon = plugins_url($svg_relative, WP_PLUGIN_DIR . '/' . $plugin_file);
                break;
              }
            }

            $php_files = self::mailpn_find_php_files($plugin_dir);

            foreach ($php_files as $file_path) {
              $contents = file_get_contents($file_path);
              if ($contents === false) continue;

              $lines = explode("\n", $contents);
              $relative_path = str_replace(WP_PLUGIN_DIR . '/', '', $file_path);

              foreach ($patterns as $type => $pattern) {
                if (preg_match_all($pattern, $contents, $matches, PREG_OFFSET_CAPTURE)) {
                  foreach ($matches[0] as $match) {
                    $offset = $match[1];
                    $line_number = substr_count(substr($contents, 0, $offset), "\n") + 1;

                    // Extract generous context: 20 lines before, 10 after
                    $start = max(0, $line_number - 21);
                    $end = min(count($lines) - 1, $line_number + 9);
                    $context_lines = array_slice($lines, $start, $end - $start + 1);
                    $context = implode("\n", $context_lines);

                    // Extract subject and content from context
                    $subject = self::mailpn_extract_subject($context, $type);
                    $content_desc = self::mailpn_extract_content_description($context, $type);

                    // Check if this is a template-based send (has mailpn_id)
                    $template_id = 0;
                    if ($type === 'queue_add') {
                      $template_id = -1; // Flag: template ID is dynamic
                    } elseif (preg_match('/mailpn_id\s*=\s*["\']?\s*(?:\.\s*)?[\$]?(\w+)/', $context, $tid)) {
                      $template_id = -1; // Dynamic template reference
                    }

                    $results[] = [
                      'plugin' => $plugin_name,
                      'plugin_slug' => $plugin_slug,
                      'icon' => $plugin_icon,
                      'file' => $relative_path,
                      'line' => $line_number,
                      'type' => $type,
                      'subject' => $subject,
                      'content' => $content_desc,
                      'context' => $context,
                      'template_id' => $template_id,
                    ];
                  }
                }
              }
            }
          }

          $last_scan = current_time('mysql');
          update_option('mailpn_scanner_results', $results);
          update_option('mailpn_scanner_last_scan', $last_scan);

          $html = self::mailpn_build_scanner_results_html($results, $last_scan);

          echo wp_json_encode(['error_key' => '', 'html' => $html]);
          exit;
          break;

        case 'mailpn_scanner_get_results':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit;
          }

          $results = get_option('mailpn_scanner_results', []);
          $last_scan = get_option('mailpn_scanner_last_scan', '');

          $html = self::mailpn_build_scanner_results_html($results, $last_scan);

          echo wp_json_encode(['error_key' => '', 'html' => $html]);
          exit;
          break;

        case 'mailpn_scan_send_test':
          if (!current_user_can('manage_options')) {
            echo wp_json_encode(['error_key' => 'permission_denied', 'error_content' => esc_html__('Unauthorized access', 'mailpn')]);
            exit;
          }

          $scanner_file = !empty($_POST['scanner_file']) ? sanitize_text_field(wp_unslash($_POST['scanner_file'])) : '';
          $scanner_line = !empty($_POST['scanner_line']) ? intval(wp_unslash($_POST['scanner_line'])) : 0;

          if (empty($scanner_file) || empty($scanner_line)) {
            echo wp_json_encode(['error_key' => 'missing_params', 'error_content' => esc_html__('Missing required parameters.', 'mailpn')]);
            exit;
          }

          $admin_user_id = get_current_user_id();
          update_user_meta($admin_user_id, 'userspn_notifications', 'on');

          // Read the source file and extract the do_shortcode call to recreate the email
          $full_path = realpath(WP_PLUGIN_DIR . '/' . $scanner_file);
          if (!$full_path || strpos($full_path, realpath(WP_PLUGIN_DIR)) !== 0 || !file_exists($full_path)) {
            echo wp_json_encode(['error_key' => 'file_not_found', 'error_content' => esc_html__('Source file not found.', 'mailpn')]);
            exit;
          }

          $file_contents = file_get_contents($full_path);
          $file_lines = explode("\n", $file_contents);

          // Extract generous context around the line
          $start = max(0, $scanner_line - 21);
          $end = min(count($file_lines) - 1, $scanner_line + 14);
          $context = implode("\n", array_slice($file_lines, $start, $end - $start + 1));

          // 1. Extract mailpn_id (template reference) from the shortcode
          $mailpn_id = 0;
          if (preg_match('/mailpn_id\s*=\s*["\']?\s*[\'"]?\s*\.\s*(?:intval\s*\(\s*)?\$(\w+)/', $context, $mid)) {
            // Dynamic variable — can't resolve
          } elseif (preg_match('/mailpn_id\s*=\s*["\'](\d+)["\']/', $context, $mid)) {
            $mailpn_id = intval($mid[1]);
          }

          // 2. Extract mailpn_type
          $mailpn_type = 'email_coded';
          if (preg_match('/mailpn_type\s*=\s*["\']([^"\'\.]+)["\']/', $context, $m)) {
            $mailpn_type = $m[1];
          }

          // 3. Extract subject
          $subject = self::mailpn_extract_subject($context, 'mailpn_sender');
          if (strpos($subject, '$') === 0 || strpos($subject, '(') === 0) {
            /* translators: %1$s: source file name, %2$d: line number */
            $subject = sprintf(esc_html__('Scanner Test: %1$s (line %2$d)', 'mailpn'), basename($scanner_file), $scanner_line);
          }
          // Try to resolve get_the_title() or get_option() in subject
          if (preg_match('/mailpn_subject\s*=\s*["\']?\s*\.\s*get_the_title\s*\(\s*\$(\w+)/', $context, $ms)) {
            // Can't resolve dynamic variable, keep fallback
          } elseif (preg_match('/mailpn_subject\s*=\s*["\']?\s*\.\s*get_option\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $context, $ms)) {
            $resolved_subject = get_option($ms[1], '');
            if (!empty($resolved_subject)) {
              $subject = $resolved_subject;
            }
          } elseif (preg_match('/mailpn_subject\s*=\s*["\']?\s*\.\s*get_post_meta\s*\([^,]+,\s*[\'"]([^\'"]+)[\'"]\s*,\s*true\s*\)/', $context, $ms)) {
            // Can't resolve without post ID context, keep fallback
          }

          // 4. Build the shortcode to send
          $shortcode = '[mailpn-sender mailpn_type="' . esc_attr($mailpn_type) . '" mailpn_user_to="' . $admin_user_id . '" mailpn_subject="' . esc_attr($subject) . '"';

          // If we have a template ID, use it directly (the template has the full content)
          if (!empty($mailpn_id) && get_post($mailpn_id)) {
            $shortcode .= ' mailpn_id="' . $mailpn_id . '"]';
          } else {
            $shortcode .= ']';

            // 5. Try to extract/resolve content between shortcode tags
            $inline_content = '';

            // Pattern: get_option('option_key') as content
            if (preg_match('/\]\s*[\'"]?\s*\.\s*get_option\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)\s*\.\s*[\'"]?\s*\[\/mailpn-sender\]/', $context, $cm)) {
              $inline_content = get_option($cm[1], '');
            }
            // Pattern: get_post_meta($var, 'meta_key', true) as content
            elseif (preg_match('/\]\s*[\'"]?\s*\.\s*get_post_meta\s*\([^,]+,\s*[\'"]([^\'"]+)[\'"]\s*,\s*true\s*\)\s*\.\s*[\'"]?\s*\[\/mailpn-sender\]/', $context, $cm)) {
              // Can't resolve without the post ID, provide descriptive content
              /* translators: %s: post meta key name */
              $inline_content = '<p>' . sprintf(esc_html__('This email content is loaded dynamically from post meta: %s', 'mailpn'), '<code>' . esc_html($cm[1]) . '</code>') . '</p>';
            }
            // Pattern: literal HTML concatenated between tags (e.g., '] . __('text') . '<br>' . ... . '[/mailpn-sender]')
            elseif (preg_match('/\[\/mailpn-sender\]/', $context)) {
              // Extract everything between the opening tag end and closing tag in the PHP string
              // Match from ]' . (content pieces) . '[/mailpn-sender]
              if (preg_match('/\]\s*[\'"]?\s*\.\s*(.+?)\.\s*[\'"]?\s*\[\/mailpn-sender\]/s', $context, $cm)) {
                $content_expr = trim($cm[1]);
                // Try to evaluate simple concatenations of __() calls, strings, and HTML
                $parts = preg_split('/\s*\.\s*/', $content_expr);
                $resolved_parts = [];
                foreach ($parts as $part) {
                  $part = trim($part);
                  // Literal string: 'text' or "text"
                  if (preg_match('/^[\'"](.*)[\'"]\s*$/', $part, $sp)) {
                    $resolved_parts[] = $sp[1];
                  }
                  // __('text', 'domain') or esc_html__('text', 'domain')
                  elseif (preg_match('/(?:esc_html)?__\s*\(\s*[\'"](.+?)[\'"]\s*(?:,\s*[\'"][^\'"]+[\'"]\s*)?\)/', $part, $sp)) {
                    $resolved_parts[] = $sp[1];
                  }
                  // Function call we can't resolve — skip
                  elseif (preg_match('/^\$\w+$/', $part) || preg_match('/\(/', $part)) {
                    $resolved_parts[] = '[...]';
                  }
                }
                if (!empty($resolved_parts)) {
                  $inline_content = implode('', $resolved_parts);
                }
              }
            }

            // Fallback: descriptive test content
            if (empty($inline_content)) {
              ob_start();
              ?>
                <h2><?php esc_html_e('Email Scanner - Test Email', 'mailpn'); ?></h2>
                <?php /* translators: %1$s: source file name, %2$d: line number */ ?>
                <p><?php echo esc_html(sprintf(__('This is a test of the email found in %1$s at line %2$d.', 'mailpn'), basename($scanner_file), $scanner_line)); ?></p>
                <p><?php esc_html_e('The original email content is generated dynamically and could not be fully reconstructed for this test.', 'mailpn'); ?></p>
              <?php
              $inline_content = ob_get_clean();
            }

            $shortcode .= $inline_content . '[/mailpn-sender]';
          }

          $GLOBALS['mailpn_last_error'] = null;

          $result = do_shortcode($shortcode);

          if ($result) {
            echo wp_json_encode(['error_key' => '', 'error_content' => esc_html__('Test email sent successfully', 'mailpn')]);
          } else {
            $error_message = esc_html__('Failed to send test email', 'mailpn');
            if (isset($GLOBALS['mailpn_last_error']) && is_array($GLOBALS['mailpn_last_error']) && !empty($GLOBALS['mailpn_last_error']['message'])) {
              $error_message = esc_html__('Email sending failed', 'mailpn') . ': ' . $GLOBALS['mailpn_last_error']['message'];
            }
            echo wp_json_encode(['error_key' => 'mailpn_scan_send_test_error', 'error_content' => $error_message]);
          }
          exit;
          break;

        // ── ActiveCampaign Import ──────────────────────────────
        case 'mailpn_ac_test_connection':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $ac_api_url = get_option('mailpn_ac_api_url', '');
          $ac_api_key = get_option('mailpn_ac_api_key', '');

          if (empty($ac_api_url) || strpos($ac_api_url, 'https://') !== 0) {
            echo wp_json_encode([
              'error_key' => '',
              'success'   => false,
              'message'   => esc_html__('API URL must use HTTPS.', 'mailpn'),
            ]);
            exit;
          }

          $result = MAILPN_Import_ActiveCampaign::test_connection($ac_api_url, $ac_api_key);
          echo wp_json_encode([
            'error_key' => '',
            'success'   => $result['success'],
            'message'   => esc_html($result['message']),
          ]);
          exit;
          break;

        case 'mailpn_ac_fetch_summary':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $ac_api_url = get_option('mailpn_ac_api_url', '');
          $ac_api_key = get_option('mailpn_ac_api_key', '');

          $contacts_data  = MAILPN_Import_ActiveCampaign::fetch_contacts($ac_api_url, $ac_api_key, 0, 1);
          $campaigns_data = MAILPN_Import_ActiveCampaign::fetch_campaigns($ac_api_url, $ac_api_key, 0, 1);

          $contacts_total  = is_wp_error($contacts_data) ? 0 : $contacts_data['total'];
          $campaigns_total = is_wp_error($campaigns_data) ? 0 : $campaigns_data['total'];

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_total'  => intval($contacts_total),
            'campaigns_total' => intval($campaigns_total),
          ]);
          exit;
          break;

        case 'mailpn_ac_fetch_lists_tags':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $ac_api_url = get_option('mailpn_ac_api_url', '');
          $ac_api_key = get_option('mailpn_ac_api_key', '');

          $lists = MAILPN_Import_ActiveCampaign::fetch_lists($ac_api_url, $ac_api_key);
          $tags  = MAILPN_Import_ActiveCampaign::fetch_tags($ac_api_url, $ac_api_key);
          $roles = wp_roles()->get_names();

          // Create mailpn_list posts for AC lists if they don't exist
          if (!is_wp_error($lists) && !empty($lists)) {
            foreach ($lists as $ac_list) {
              $ac_list_id = isset($ac_list['id']) ? absint($ac_list['id']) : 0;
              if ($ac_list_id) {
                MAILPN_Import_ActiveCampaign::get_or_create_list_for_ac_id($ac_list_id, isset($ac_list['name']) ? $ac_list['name'] : '');
              }
            }
          }

          $categories = [];
          $terms = get_terms([
            'taxonomy'   => 'mailpn_mail_category',
            'hide_empty' => false,
          ]);
          if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
              $categories[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
              ];
            }
          }

          echo wp_json_encode([
            'error_key'  => '',
            'lists'      => is_wp_error($lists) ? [] : $lists,
            'tags'       => is_wp_error($tags) ? [] : $tags,
            'roles'      => $roles,
            'categories' => $categories,
          ]);
          exit;
          break;

        case 'mailpn_ac_import_batch':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $ac_api_url   = get_option('mailpn_ac_api_url', '');
          $ac_api_key   = get_option('mailpn_ac_api_key', '');
          $import_type  = isset($_POST['import_type']) ? sanitize_text_field(wp_unslash($_POST['import_type'])) : '';
          $offset       = isset($_POST['offset']) ? absint(wp_unslash($_POST['offset'])) : 0;
          $batch_size   = isset($_POST['batch_size']) ? absint(wp_unslash($_POST['batch_size'])) : 25;
          $list_mapping = isset($_POST['list_mapping']) ? json_decode(sanitize_text_field(wp_unslash($_POST['list_mapping'])), true) : [];
          $enable_notifications = isset($_POST['enable_notifications']) && is_string($_POST['enable_notifications']) && sanitize_text_field(wp_unslash($_POST['enable_notifications'])) === '1';

          if (!is_array($list_mapping)) {
            $list_mapping = [];
          }

          $created  = 0;
          $updated  = 0;
          $skipped  = 0;
          $errors   = 0;
          $has_more = false;
          $total    = 0;

          if ($import_type === 'contacts') {
            $batch_size = min($batch_size, 100);
            $data = MAILPN_Import_ActiveCampaign::fetch_contacts($ac_api_url, $ac_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_ac_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['contacts'] as $contact) {
              $contact_id = isset($contact['id']) ? absint($contact['id']) : 0;
              $ac_lists = [];
              $ac_tags = [];

              if ($contact_id) {
                // Fetch contact's list memberships
                $contact_lists_data = MAILPN_Import_ActiveCampaign::api_request(
                  sprintf('api/3/contacts/%d/contactLists', $contact_id),
                  $ac_api_url,
                  $ac_api_key
                );
                if (!is_wp_error($contact_lists_data) && !empty($contact_lists_data['contactLists'])) {
                  foreach ($contact_lists_data['contactLists'] as $cl) {
                    if (isset($cl['list']) && (isset($cl['status']) && intval($cl['status']) === 1)) {
                      $ac_lists[] = absint($cl['list']);
                    }
                  }
                }

                // Fetch contact's tags
                $ac_tags = MAILPN_Import_ActiveCampaign::fetch_contact_tags($ac_api_url, $ac_api_key, $contact_id);
              }

              $result = MAILPN_Import_ActiveCampaign::import_contact($contact, $list_mapping, [], $enable_notifications, $ac_lists, $ac_tags);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'updated':
                  $updated++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } elseif ($import_type === 'campaigns') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_ActiveCampaign::fetch_campaigns($ac_api_url, $ac_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_ac_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['campaigns'] as $campaign) {
              $campaign_id = isset($campaign['id']) ? absint($campaign['id']) : 0;
              $html = '';
              if ($campaign_id) {
                $html_result = MAILPN_Import_ActiveCampaign::fetch_campaign_message($ac_api_url, $ac_api_key, $campaign_id);
                if (!is_wp_error($html_result)) {
                  $html = $html_result;
                }
              }

              $result = MAILPN_Import_ActiveCampaign::import_campaign_as_template($campaign, $html);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } else {
            echo wp_json_encode([
              'error_key'     => 'mailpn_ac_import_error',
              'error_content' => esc_html__('Invalid import type.', 'mailpn'),
            ]);
            exit;
          }

          echo wp_json_encode([
            'error_key'   => '',
            'processed'   => $created + $updated + $skipped + $errors,
            'created'     => $created,
            'updated'     => $updated,
            'skipped'     => $skipped,
            'errors'      => $errors,
            'has_more'    => $has_more,
            'next_offset' => isset($next_offset) ? $next_offset : 0,
            'total'       => $total,
          ]);
          exit;
          break;

        case 'mailpn_ac_fetch_history':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          // Count users imported from ActiveCampaign
          $imported_users = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'activecampaign',
            'count_total' => true,
            'number'      => 0,
            'fields'      => 'ID',
          ]);
          $contacts_count = count($imported_users);

          // Count mail templates imported from ActiveCampaign
          $imported_templates = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'activecampaign',
            'numberposts' => -1,
            'fields'      => 'ids',
          ]);
          $campaigns_count = count($imported_templates);

          // Find last import date from most recent imported user or template
          $last_import = '';
          $latest_user = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'activecampaign',
            'number'     => 1,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'fields'     => ['ID', 'user_registered'],
          ]);
          if (!empty($latest_user)) {
            $last_import = $latest_user[0]->user_registered;
          }

          $latest_template = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'activecampaign',
            'numberposts' => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);
          if (!empty($latest_template)) {
            $template_date = $latest_template[0]->post_date;
            if (empty($last_import) || strtotime($template_date) > strtotime($last_import)) {
              $last_import = $template_date;
            }
          }

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_count'  => intval($contacts_count),
            'campaigns_count' => intval($campaigns_count),
            'last_import'     => $last_import ? gmdate('Y-m-d H:i', strtotime($last_import)) : '',
          ]);
          exit;
          break;

        // ── Mailchimp Import AJAX ──

        case 'mailpn_mc_test_connection':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $mc_api_key = get_option('mailpn_mc_api_key', '');

          if (empty($mc_api_key)) {
            echo wp_json_encode([
              'error_key' => '',
              'success'   => false,
              'message'   => esc_html__('API key is not configured.', 'mailpn'),
            ]);
            exit;
          }

          $result = MAILPN_Import_Mailchimp::test_connection($mc_api_key);
          echo wp_json_encode([
            'error_key' => '',
            'success'   => $result['success'],
            'message'   => esc_html($result['message']),
          ]);
          exit;
          break;

        case 'mailpn_mc_fetch_summary':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $mc_api_key = get_option('mailpn_mc_api_key', '');

          // Get total contacts by summing member_count from all lists
          $mc_lists = MAILPN_Import_Mailchimp::fetch_lists($mc_api_key);
          $contacts_total = 0;
          if (!is_wp_error($mc_lists)) {
            foreach ($mc_lists as $mc_list) {
              $contacts_total += isset($mc_list['stats']['member_count']) ? intval($mc_list['stats']['member_count']) : 0;
            }
          }

          $campaigns_data  = MAILPN_Import_Mailchimp::fetch_campaigns($mc_api_key, 0, 1);
          $campaigns_total = is_wp_error($campaigns_data) ? 0 : $campaigns_data['total'];

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_total'  => intval($contacts_total),
            'campaigns_total' => intval($campaigns_total),
          ]);
          exit;
          break;

        case 'mailpn_mc_fetch_lists_tags':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $mc_api_key = get_option('mailpn_mc_api_key', '');

          $lists = MAILPN_Import_Mailchimp::fetch_lists($mc_api_key);
          $tags  = MAILPN_Import_Mailchimp::fetch_tags($mc_api_key);
          $roles = wp_roles()->get_names();

          // Create mailpn_list posts for MC lists if they don't exist
          if (!is_wp_error($lists) && !empty($lists)) {
            foreach ($lists as $mc_list) {
              $mc_list_id = isset($mc_list['id']) ? sanitize_text_field($mc_list['id']) : '';
              if ($mc_list_id) {
                MAILPN_Import_Mailchimp::get_or_create_list_for_mc_id($mc_list_id, isset($mc_list['name']) ? $mc_list['name'] : '');
              }
            }
          }

          $categories = [];
          $terms = get_terms([
            'taxonomy'   => 'mailpn_mail_category',
            'hide_empty' => false,
          ]);
          if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
              $categories[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
              ];
            }
          }

          echo wp_json_encode([
            'error_key'  => '',
            'lists'      => is_wp_error($lists) ? [] : $lists,
            'tags'       => is_wp_error($tags) ? [] : $tags,
            'roles'      => $roles,
            'categories' => $categories,
          ]);
          exit;
          break;

        case 'mailpn_mc_import_batch':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $mc_api_key   = get_option('mailpn_mc_api_key', '');
          $import_type  = isset($_POST['import_type']) ? sanitize_text_field(wp_unslash($_POST['import_type'])) : '';
          $offset       = isset($_POST['offset']) ? absint(wp_unslash($_POST['offset'])) : 0;
          $batch_size   = isset($_POST['batch_size']) ? absint(wp_unslash($_POST['batch_size'])) : 25;
          $list_mapping = isset($_POST['list_mapping']) ? json_decode(sanitize_text_field(wp_unslash($_POST['list_mapping'])), true) : [];
          $enable_notifications = isset($_POST['enable_notifications']) && is_string($_POST['enable_notifications']) && sanitize_text_field(wp_unslash($_POST['enable_notifications'])) === '1';

          if (!is_array($list_mapping)) {
            $list_mapping = [];
          }

          $created  = 0;
          $updated  = 0;
          $skipped  = 0;
          $errors   = 0;
          $has_more = false;
          $total    = 0;

          if ($import_type === 'contacts') {
            $batch_size = min($batch_size, 100);
            $data = MAILPN_Import_Mailchimp::fetch_all_members($mc_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_mc_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['contacts'] as $contact) {
              $mc_lists_for_contact = [];
              $mc_tags_for_contact = [];

              $list_id = isset($contact['list_id']) ? sanitize_text_field($contact['list_id']) : '';
              if ($list_id) {
                $mc_lists_for_contact[] = $list_id;

                // Fetch contact's tags
                $email = isset($contact['email_address']) ? strtolower($contact['email_address']) : '';
                if ($email) {
                  $subscriber_hash = md5($email);
                  $mc_tags_for_contact = MAILPN_Import_Mailchimp::fetch_contact_tags($mc_api_key, $list_id, $subscriber_hash);
                }
              }

              $result = MAILPN_Import_Mailchimp::import_contact($contact, $list_mapping, [], $enable_notifications, $mc_lists_for_contact, $mc_tags_for_contact);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'updated':
                  $updated++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } elseif ($import_type === 'campaigns') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_Mailchimp::fetch_campaigns($mc_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_mc_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['campaigns'] as $campaign) {
              $campaign_id = isset($campaign['id']) ? sanitize_text_field($campaign['id']) : '';
              $html = '';
              if ($campaign_id) {
                $html_result = MAILPN_Import_Mailchimp::fetch_campaign_content($mc_api_key, $campaign_id);
                if (!is_wp_error($html_result)) {
                  $html = $html_result;
                }
              }

              $result = MAILPN_Import_Mailchimp::import_campaign_as_template($campaign, $html);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } else {
            echo wp_json_encode([
              'error_key'     => 'mailpn_mc_import_error',
              'error_content' => esc_html__('Invalid import type.', 'mailpn'),
            ]);
            exit;
          }

          echo wp_json_encode([
            'error_key'   => '',
            'processed'   => $created + $updated + $skipped + $errors,
            'created'     => $created,
            'updated'     => $updated,
            'skipped'     => $skipped,
            'errors'      => $errors,
            'has_more'    => $has_more,
            'next_offset' => isset($next_offset) ? $next_offset : 0,
            'total'       => $total,
          ]);
          exit;
          break;

        case 'mailpn_mc_fetch_history':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          // Count users imported from Mailchimp
          $imported_users = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'mailchimp',
            'count_total' => true,
            'number'      => 0,
            'fields'      => 'ID',
          ]);
          $contacts_count = count($imported_users);

          // Count mail templates imported from Mailchimp
          $imported_templates = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'mailchimp',
            'numberposts' => -1,
            'fields'      => 'ids',
          ]);
          $campaigns_count = count($imported_templates);

          // Find last import date
          $last_import = '';
          $latest_user = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'mailchimp',
            'number'     => 1,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'fields'     => ['ID', 'user_registered'],
          ]);
          if (!empty($latest_user)) {
            $last_import = $latest_user[0]->user_registered;
          }

          $latest_template = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'mailchimp',
            'numberposts' => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);
          if (!empty($latest_template)) {
            $template_date = $latest_template[0]->post_date;
            if (empty($last_import) || strtotime($template_date) > strtotime($last_import)) {
              $last_import = $template_date;
            }
          }

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_count'  => intval($contacts_count),
            'campaigns_count' => intval($campaigns_count),
            'last_import'     => $last_import ? gmdate('Y-m-d H:i', strtotime($last_import)) : '',
          ]);
          exit;
          break;

        // ── MailPoet Import AJAX ──

        case 'mailpn_mp_test_connection':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $result = MAILPN_Import_MailPoet::test_connection();
          echo wp_json_encode([
            'error_key' => '',
            'success'   => $result['success'],
            'message'   => esc_html($result['message']),
          ]);
          exit;
          break;

        case 'mailpn_mp_fetch_summary':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $subscribers_data = MAILPN_Import_MailPoet::fetch_subscribers(0, 1);
          $contacts_total   = is_wp_error($subscribers_data) ? 0 : $subscribers_data['total'];

          $newsletters_data  = MAILPN_Import_MailPoet::fetch_newsletters(0, 1);
          $campaigns_total   = is_wp_error($newsletters_data) ? 0 : $newsletters_data['total'];

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_total'  => intval($contacts_total),
            'campaigns_total' => intval($campaigns_total),
          ]);
          exit;
          break;

        case 'mailpn_mp_fetch_lists_tags':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $lists = MAILPN_Import_MailPoet::fetch_lists();
          $tags  = MAILPN_Import_MailPoet::fetch_tags();
          $roles = wp_roles()->get_names();

          // Create mailpn_list posts for MP lists if they don't exist
          if (!is_wp_error($lists) && !empty($lists)) {
            foreach ($lists as $mp_list) {
              $mp_list_id = isset($mp_list['id']) ? absint($mp_list['id']) : 0;
              if ($mp_list_id) {
                MAILPN_Import_MailPoet::get_or_create_list_for_mp_id($mp_list_id, isset($mp_list['name']) ? $mp_list['name'] : '');
              }
            }
          }

          $categories = [];
          $terms = get_terms([
            'taxonomy'   => 'mailpn_mail_category',
            'hide_empty' => false,
          ]);
          if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
              $categories[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
              ];
            }
          }

          echo wp_json_encode([
            'error_key'  => '',
            'lists'      => is_wp_error($lists) ? [] : $lists,
            'tags'       => is_wp_error($tags) ? [] : $tags,
            'roles'      => $roles,
            'categories' => $categories,
          ]);
          exit;
          break;

        case 'mailpn_mp_import_batch':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $import_type  = isset($_POST['import_type']) ? sanitize_text_field(wp_unslash($_POST['import_type'])) : '';
          $offset       = isset($_POST['offset']) ? absint(wp_unslash($_POST['offset'])) : 0;
          $batch_size   = isset($_POST['batch_size']) ? absint(wp_unslash($_POST['batch_size'])) : 25;
          $list_mapping = isset($_POST['list_mapping']) ? json_decode(sanitize_text_field(wp_unslash($_POST['list_mapping'])), true) : [];
          $enable_notifications = isset($_POST['enable_notifications']) && is_string($_POST['enable_notifications']) && sanitize_text_field(wp_unslash($_POST['enable_notifications'])) === '1';

          if (!is_array($list_mapping)) {
            $list_mapping = [];
          }

          $created  = 0;
          $updated  = 0;
          $skipped  = 0;
          $errors   = 0;
          $has_more = false;
          $total    = 0;

          if ($import_type === 'contacts') {
            $batch_size = min($batch_size, 100);
            $data = MAILPN_Import_MailPoet::fetch_subscribers($offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_mp_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['contacts'] as $subscriber) {
              $mp_lists = MAILPN_Import_MailPoet::get_subscriber_lists($subscriber);
              $mp_tags  = MAILPN_Import_MailPoet::get_subscriber_tags($subscriber);

              $result = MAILPN_Import_MailPoet::import_contact($subscriber, $list_mapping, [], $enable_notifications, $mp_lists, $mp_tags);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'updated':
                  $updated++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } elseif ($import_type === 'campaigns') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_MailPoet::fetch_newsletters($offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_mp_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['campaigns'] as $newsletter) {
              $html = MAILPN_Import_MailPoet::get_newsletter_html($newsletter);
              $result = MAILPN_Import_MailPoet::import_campaign_as_template($newsletter, $html);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } else {
            echo wp_json_encode([
              'error_key'     => 'mailpn_mp_import_error',
              'error_content' => esc_html__('Invalid import type.', 'mailpn'),
            ]);
            exit;
          }

          echo wp_json_encode([
            'error_key'   => '',
            'processed'   => $created + $updated + $skipped + $errors,
            'created'     => $created,
            'updated'     => $updated,
            'skipped'     => $skipped,
            'errors'      => $errors,
            'has_more'    => $has_more,
            'next_offset' => isset($next_offset) ? $next_offset : 0,
            'total'       => $total,
          ]);
          exit;
          break;

        case 'mailpn_mp_fetch_history':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          // Count users imported from MailPoet
          $imported_users = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'mailpoet',
            'count_total' => true,
            'number'      => 0,
            'fields'      => 'ID',
          ]);
          $contacts_count = count($imported_users);

          // Count mail templates imported from MailPoet
          $imported_templates = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'mailpoet',
            'numberposts' => -1,
            'fields'      => 'ids',
          ]);
          $campaigns_count = count($imported_templates);

          // Find last import date
          $last_import = '';
          $latest_user = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'mailpoet',
            'number'     => 1,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'fields'     => ['ID', 'user_registered'],
          ]);
          if (!empty($latest_user)) {
            $last_import = $latest_user[0]->user_registered;
          }

          $latest_template = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_source',
            'meta_value'  => 'mailpoet',
            'numberposts' => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);
          if (!empty($latest_template)) {
            $template_date = $latest_template[0]->post_date;
            if (empty($last_import) || strtotime($template_date) > strtotime($last_import)) {
              $last_import = $template_date;
            }
          }

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_count'  => intval($contacts_count),
            'campaigns_count' => intval($campaigns_count),
            'last_import'     => $last_import ? gmdate('Y-m-d H:i', strtotime($last_import)) : '',
          ]);
          exit;
          break;

        // ── Klaviyo Import AJAX ──

        case 'mailpn_kl_test_connection':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $kl_api_key = get_option('mailpn_kl_api_key', '');

          if (empty($kl_api_key)) {
            echo wp_json_encode([
              'error_key' => '',
              'success'   => false,
              'message'   => esc_html__('API key is not configured.', 'mailpn'),
            ]);
            exit;
          }

          $result = MAILPN_Import_Klaviyo::test_connection($kl_api_key);
          echo wp_json_encode([
            'error_key' => '',
            'success'   => $result['success'],
            'message'   => esc_html($result['message']),
          ]);
          exit;
          break;

        case 'mailpn_kl_fetch_summary':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $kl_api_key = get_option('mailpn_kl_api_key', '');

          $contacts_total  = MAILPN_Import_Klaviyo::get_profiles_count($kl_api_key);
          $campaigns_total = MAILPN_Import_Klaviyo::get_campaigns_count($kl_api_key);

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_total'  => intval($contacts_total),
            'campaigns_total' => intval($campaigns_total),
          ]);
          exit;
          break;

        case 'mailpn_kl_fetch_lists_tags':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $kl_api_key = get_option('mailpn_kl_api_key', '');

          $lists = MAILPN_Import_Klaviyo::fetch_lists($kl_api_key);
          $tags  = MAILPN_Import_Klaviyo::fetch_tags($kl_api_key);
          $roles = wp_roles()->get_names();

          // Create mailpn_list posts for Klaviyo lists if they don't exist
          if (!is_wp_error($lists) && !empty($lists)) {
            foreach ($lists as $kl_list) {
              $kl_list_id = isset($kl_list['id']) ? sanitize_text_field($kl_list['id']) : '';
              if ($kl_list_id) {
                MAILPN_Import_Klaviyo::get_or_create_list_for_kl_id($kl_list_id, isset($kl_list['name']) ? $kl_list['name'] : '');
              }
            }
          }

          $categories = [];
          $terms = get_terms([
            'taxonomy'   => 'mailpn_mail_category',
            'hide_empty' => false,
          ]);
          if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
              $categories[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
              ];
            }
          }

          echo wp_json_encode([
            'error_key'  => '',
            'lists'      => is_wp_error($lists) ? [] : $lists,
            'tags'       => is_wp_error($tags) ? [] : $tags,
            'roles'      => $roles,
            'categories' => $categories,
          ]);
          exit;
          break;

        case 'mailpn_kl_import_batch':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $kl_api_key   = get_option('mailpn_kl_api_key', '');
          $import_type  = isset($_POST['import_type']) ? sanitize_text_field(wp_unslash($_POST['import_type'])) : '';
          $cursor       = isset($_POST['cursor']) ? sanitize_text_field(wp_unslash($_POST['cursor'])) : '';
          $batch_size   = isset($_POST['batch_size']) ? absint(wp_unslash($_POST['batch_size'])) : 25;
          $list_mapping = isset($_POST['list_mapping']) ? json_decode(sanitize_text_field(wp_unslash($_POST['list_mapping'])), true) : [];
          $enable_notifications = isset($_POST['enable_notifications']) && is_string($_POST['enable_notifications']) && sanitize_text_field(wp_unslash($_POST['enable_notifications'])) === '1';

          if (!is_array($list_mapping)) {
            $list_mapping = [];
          }

          $created  = 0;
          $updated  = 0;
          $skipped  = 0;
          $errors   = 0;
          $has_more = false;
          $total    = 0;
          $next_cursor = '';

          if ($import_type === 'contacts') {
            $batch_size = min($batch_size, 100);
            $data = MAILPN_Import_Klaviyo::fetch_profiles($kl_api_key, $cursor, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_kl_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            foreach ($data['contacts'] as $contact) {
              $kl_lists_for_contact = [];
              $kl_tags_for_contact = [];

              // Fetch profile's lists
              $profile_id = isset($contact['id']) ? $contact['id'] : '';
              if ($profile_id) {
                $kl_lists_for_contact = MAILPN_Import_Klaviyo::fetch_profile_lists($kl_api_key, $profile_id);
              }

              $result = MAILPN_Import_Klaviyo::import_contact($contact, $list_mapping, [], $enable_notifications, $kl_lists_for_contact, $kl_tags_for_contact);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'updated':
                  $updated++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_cursor = $data['next_cursor'];
            $has_more    = !empty($next_cursor);

          } elseif ($import_type === 'campaigns') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_Klaviyo::fetch_campaigns($kl_api_key, $cursor, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_kl_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            foreach ($data['campaigns'] as $campaign) {
              $campaign_id = isset($campaign['id']) ? sanitize_text_field($campaign['id']) : '';
              $html = '';
              if ($campaign_id) {
                $html_result = MAILPN_Import_Klaviyo::fetch_campaign_content($kl_api_key, $campaign_id);
                if (!is_wp_error($html_result)) {
                  $html = $html_result;
                }
              }

              $result = MAILPN_Import_Klaviyo::import_campaign_as_template($campaign, $html);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_cursor = $data['next_cursor'];
            $has_more    = !empty($next_cursor);

          } else {
            echo wp_json_encode([
              'error_key'     => 'mailpn_kl_import_error',
              'error_content' => esc_html__('Invalid import type.', 'mailpn'),
            ]);
            exit;
          }

          echo wp_json_encode([
            'error_key'    => '',
            'processed'    => $created + $updated + $skipped + $errors,
            'created'      => $created,
            'updated'      => $updated,
            'skipped'      => $skipped,
            'errors'       => $errors,
            'has_more'     => $has_more,
            'next_cursor'  => $next_cursor,
            'total'        => $total,
          ]);
          exit;
          break;

        case 'mailpn_kl_fetch_history':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          // Count users imported from Klaviyo
          $imported_users = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'klaviyo',
            'count_total' => true,
            'number'      => 0,
            'fields'      => 'ID',
          ]);
          $contacts_count = count($imported_users);

          // Count mail templates imported from Klaviyo
          $imported_templates = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_kl_id',
            'numberposts' => -1,
            'fields'      => 'ids',
          ]);
          $campaigns_count = count($imported_templates);

          // Find last import date
          $last_import = '';
          $latest_user = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'klaviyo',
            'number'     => 1,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'fields'     => ['ID', 'user_registered'],
          ]);
          if (!empty($latest_user)) {
            $last_import = $latest_user[0]->user_registered;
          }

          $latest_template = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_kl_id',
            'numberposts' => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);
          if (!empty($latest_template)) {
            $template_date = $latest_template[0]->post_date;
            if (empty($last_import) || strtotime($template_date) > strtotime($last_import)) {
              $last_import = $template_date;
            }
          }

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_count'  => intval($contacts_count),
            'campaigns_count' => intval($campaigns_count),
            'last_import'     => $last_import ? gmdate('Y-m-d H:i', strtotime($last_import)) : '',
          ]);
          exit;
          break;

        // ── Brevo Import AJAX ──

        case 'mailpn_br_test_connection':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $br_api_key = get_option('mailpn_br_api_key', '');

          if (empty($br_api_key)) {
            echo wp_json_encode([
              'error_key' => '',
              'success'   => false,
              'message'   => esc_html__('API key is not configured.', 'mailpn'),
            ]);
            exit;
          }

          $result = MAILPN_Import_Brevo::test_connection($br_api_key);
          echo wp_json_encode([
            'error_key' => '',
            'success'   => $result['success'],
            'message'   => esc_html($result['message']),
          ]);
          exit;
          break;

        case 'mailpn_br_fetch_summary':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $br_api_key = get_option('mailpn_br_api_key', '');

          // Get total contacts
          $contacts_data  = MAILPN_Import_Brevo::fetch_contacts($br_api_key, 0, 1);
          $contacts_total = is_wp_error($contacts_data) ? 0 : $contacts_data['total'];

          // Get total campaigns
          $campaigns_data  = MAILPN_Import_Brevo::fetch_campaigns($br_api_key, 0, 1);
          $campaigns_total = is_wp_error($campaigns_data) ? 0 : $campaigns_data['total'];

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_total'  => intval($contacts_total),
            'campaigns_total' => intval($campaigns_total),
          ]);
          exit;
          break;

        case 'mailpn_br_fetch_lists_tags':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $br_api_key = get_option('mailpn_br_api_key', '');

          $lists = MAILPN_Import_Brevo::fetch_lists($br_api_key);
          $tags  = MAILPN_Import_Brevo::fetch_attributes($br_api_key);
          $roles = wp_roles()->get_names();

          // Create mailpn_list posts for Brevo lists if they don't exist
          if (!is_wp_error($lists) && !empty($lists)) {
            foreach ($lists as $br_list) {
              $br_list_id = isset($br_list['id']) ? sanitize_text_field((string) $br_list['id']) : '';
              if ($br_list_id) {
                MAILPN_Import_Brevo::get_or_create_list_for_br_id($br_list_id, isset($br_list['name']) ? $br_list['name'] : '');
              }
            }
          }

          $categories = [];
          $terms = get_terms([
            'taxonomy'   => 'mailpn_mail_category',
            'hide_empty' => false,
          ]);
          if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
              $categories[] = [
                'id'   => $term->term_id,
                'name' => $term->name,
              ];
            }
          }

          echo wp_json_encode([
            'error_key'  => '',
            'lists'      => is_wp_error($lists) ? [] : $lists,
            'tags'       => is_wp_error($tags) ? [] : $tags,
            'roles'      => $roles,
            'categories' => $categories,
          ]);
          exit;
          break;

        case 'mailpn_br_import_batch':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $br_api_key   = get_option('mailpn_br_api_key', '');
          $import_type  = isset($_POST['import_type']) ? sanitize_text_field(wp_unslash($_POST['import_type'])) : '';
          $offset       = isset($_POST['offset']) ? absint(wp_unslash($_POST['offset'])) : 0;
          $batch_size   = isset($_POST['batch_size']) ? absint(wp_unslash($_POST['batch_size'])) : 25;
          $list_mapping = isset($_POST['list_mapping']) ? json_decode(sanitize_text_field(wp_unslash($_POST['list_mapping'])), true) : [];
          $enable_notifications = isset($_POST['enable_notifications']) && is_string($_POST['enable_notifications']) && sanitize_text_field(wp_unslash($_POST['enable_notifications'])) === '1';

          if (!is_array($list_mapping)) {
            $list_mapping = [];
          }

          $created  = 0;
          $updated  = 0;
          $skipped  = 0;
          $errors   = 0;
          $has_more = false;
          $total    = 0;

          if ($import_type === 'contacts') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_Brevo::fetch_contacts($br_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_br_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['contacts'] as $contact) {
              // Brevo contacts have listIds directly in the response
              $br_lists_for_contact = isset($contact['list_ids']) ? array_map('strval', $contact['list_ids']) : [];
              $br_tags_for_contact = [];

              $result = MAILPN_Import_Brevo::import_contact($contact, $list_mapping, [], $enable_notifications, $br_lists_for_contact, $br_tags_for_contact);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'updated':
                  $updated++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } elseif ($import_type === 'campaigns') {
            $batch_size = min($batch_size, 50);
            $data = MAILPN_Import_Brevo::fetch_campaigns($br_api_key, $offset, $batch_size);

            if (is_wp_error($data)) {
              echo wp_json_encode([
                'error_key'     => 'mailpn_br_import_error',
                'error_content' => esc_html($data->get_error_message()),
              ]);
              exit;
            }

            $total = $data['total'];

            foreach ($data['campaigns'] as $campaign) {
              // Brevo includes htmlContent directly in campaign responses
              $html = isset($campaign['htmlContent']) ? $campaign['htmlContent'] : '';

              // If not included in list response, fetch individually
              if (empty($html)) {
                $campaign_id = isset($campaign['id']) ? absint($campaign['id']) : 0;
                if ($campaign_id) {
                  $html_result = MAILPN_Import_Brevo::fetch_campaign_content($br_api_key, $campaign_id);
                  if (!is_wp_error($html_result)) {
                    $html = $html_result;
                  }
                }
              }

              $result = MAILPN_Import_Brevo::import_campaign_as_template($campaign, $html);
              switch ($result['status']) {
                case 'created':
                  $created++;
                  break;
                case 'skipped':
                  $skipped++;
                  break;
                case 'error':
                  $errors++;
                  break;
              }
            }

            $next_offset = $offset + $batch_size;
            $has_more    = $next_offset < $total;

          } else {
            echo wp_json_encode([
              'error_key'     => 'mailpn_br_import_error',
              'error_content' => esc_html__('Invalid import type.', 'mailpn'),
            ]);
            exit;
          }

          echo wp_json_encode([
            'error_key'   => '',
            'processed'   => $created + $updated + $skipped + $errors,
            'created'     => $created,
            'updated'     => $updated,
            'skipped'     => $skipped,
            'errors'      => $errors,
            'has_more'    => $has_more,
            'next_offset' => isset($next_offset) ? $next_offset : 0,
            'total'       => $total,
          ]);
          exit;
          break;

        case 'mailpn_br_fetch_history':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          // Count users imported from Brevo
          $imported_users = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'brevo',
            'count_total' => true,
            'number'      => 0,
            'fields'      => 'ID',
          ]);
          $contacts_count = count($imported_users);

          // Count mail templates imported from Brevo
          $imported_templates = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_br_id',
            'numberposts' => -1,
            'fields'      => 'ids',
          ]);
          $campaigns_count = count($imported_templates);

          // Find last import date
          $last_import = '';
          $latest_user = get_users([
            'meta_key'   => 'mailpn_import_source',
            'meta_value' => 'brevo',
            'number'     => 1,
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'fields'     => ['ID', 'user_registered'],
          ]);
          if (!empty($latest_user)) {
            $last_import = $latest_user[0]->user_registered;
          }

          $latest_template = get_posts([
            'post_type'   => 'mailpn_mail',
            'post_status' => 'any',
            'meta_key'    => 'mailpn_import_br_id',
            'numberposts' => 1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);
          if (!empty($latest_template)) {
            $template_date = $latest_template[0]->post_date;
            if (empty($last_import) || strtotime($template_date) > strtotime($last_import)) {
              $last_import = $template_date;
            }
          }

          echo wp_json_encode([
            'error_key'       => '',
            'contacts_count'  => intval($contacts_count),
            'campaigns_count' => intval($campaigns_count),
            'last_import'     => $last_import ? gmdate('Y-m-d H:i', strtotime($last_import)) : '',
          ]);
          exit;
          break;

        // ── Distribution Lists AJAX ──

        case 'mailpn_dl_fetch_lists':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $list_posts = get_posts([
            'post_type'   => 'mailpn_list',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby'     => 'title',
            'order'       => 'ASC',
          ]);

          $lists = [];
          foreach ($list_posts as $list_post) {
            $source = get_post_meta($list_post->ID, 'mailpn_list_source', true);
            $created = get_post_meta($list_post->ID, 'mailpn_list_created', true);

            // Count members
            $members = get_users([
              'meta_key'   => 'mailpn_user_list',
              'meta_value' => $list_post->ID,
              'fields'     => 'ID',
              'number'     => 0,
            ]);

            $lists[] = [
              'id'           => $list_post->ID,
              'name'         => $list_post->post_title,
              'source'       => $source ?: 'manual',
              'member_count' => count($members),
              'created'      => $created ? gmdate('Y-m-d', intval($created)) : '',
            ];
          }

          echo wp_json_encode([
            'error_key' => '',
            'lists'     => $lists,
          ]);
          exit;
          break;

        case 'mailpn_dl_create_list':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $list_name = isset($_POST['list_name']) ? sanitize_text_field(wp_unslash($_POST['list_name'])) : '';

          if (empty($list_name)) {
            echo wp_json_encode([
              'error_key'     => 'mailpn_dl_error',
              'error_content' => esc_html__('List name is required.', 'mailpn'),
            ]);
            exit;
          }

          $post_id = wp_insert_post([
            'post_type'   => 'mailpn_list',
            'post_status' => 'publish',
            'post_title'  => $list_name,
          ], true);

          if (is_wp_error($post_id)) {
            echo wp_json_encode([
              'error_key'     => 'mailpn_dl_error',
              'error_content' => esc_html($post_id->get_error_message()),
            ]);
            exit;
          }

          update_post_meta($post_id, 'mailpn_list_source', 'manual');
          update_post_meta($post_id, 'mailpn_list_created', time());

          echo wp_json_encode([
            'error_key' => '',
            'list_id'   => $post_id,
          ]);
          exit;
          break;

        case 'mailpn_dl_delete_list':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $list_id = isset($_POST['list_id']) ? absint(wp_unslash($_POST['list_id'])) : 0;

          if (!$list_id || get_post_type($list_id) !== 'mailpn_list') {
            echo wp_json_encode([
              'error_key'     => 'mailpn_dl_error',
              'error_content' => esc_html__('Invalid list.', 'mailpn'),
            ]);
            exit;
          }

          // Remove all user meta associations
          $members = get_users([
            'meta_key'   => 'mailpn_user_list',
            'meta_value' => $list_id,
            'fields'     => 'ID',
            'number'     => 0,
          ]);
          foreach ($members as $member_id) {
            delete_user_meta($member_id, 'mailpn_user_list', $list_id);
          }

          wp_delete_post($list_id, true);

          echo wp_json_encode([
            'error_key' => '',
          ]);
          exit;
          break;

        case 'mailpn_dl_fetch_members':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $list_id = isset($_POST['list_id']) ? absint(wp_unslash($_POST['list_id'])) : 0;

          if (!$list_id || get_post_type($list_id) !== 'mailpn_list') {
            echo wp_json_encode([
              'error_key'     => 'mailpn_dl_error',
              'error_content' => esc_html__('Invalid list.', 'mailpn'),
            ]);
            exit;
          }

          $users = get_users([
            'meta_key'   => 'mailpn_user_list',
            'meta_value' => $list_id,
            'number'     => 0,
          ]);

          $members = [];
          foreach ($users as $user) {
            $tags = get_user_meta($user->ID, 'mailpn_user_tag');
            $members[] = [
              'user_id'      => $user->ID,
              'display_name' => $user->display_name,
              'email'        => $user->user_email,
              'tags'         => is_array($tags) ? $tags : [],
            ];
          }

          echo wp_json_encode([
            'error_key' => '',
            'members'   => $members,
          ]);
          exit;
          break;

        case 'mailpn_dl_remove_member':
          if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
          }

          $list_id = isset($_POST['list_id']) ? absint(wp_unslash($_POST['list_id'])) : 0;
          $user_id = isset($_POST['user_id']) ? absint(wp_unslash($_POST['user_id'])) : 0;

          if (!$list_id || !$user_id) {
            echo wp_json_encode([
              'error_key'     => 'mailpn_dl_error',
              'error_content' => esc_html__('Invalid parameters.', 'mailpn'),
            ]);
            exit;
          }

          delete_user_meta($user_id, 'mailpn_user_list', $list_id);

          echo wp_json_encode([
            'error_key' => '',
          ]);
          exit;
          break;

      }

      echo wp_json_encode([
        'error_key' => 'mailpn_save_error',
        'error_content' => esc_html__('Unknown AJAX type', 'mailpn'),
      ]);

      exit();
    } else {
      // No mailpn_ajax_type found
      echo wp_json_encode([
        'error_key' => 'mailpn_ajax_type_missing',
        'error_content' => esc_html__('AJAX type not specified', 'mailpn'),
      ]);
      exit();
    }
  }
  
  /**
   * Handle cart timestamp update AJAX request
   *
   * @since    1.0.0
   */
  public function mailpn_update_cart_timestamp() {
    // Check if user is logged in
    if (!is_user_logged_in()) {
      wp_die();
    }
    
    // Verify nonce (user surface; admin surface also accepted)
    $mailpn_cart_nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($mailpn_cart_nonce, 'mailpn-user-nonce') && !wp_verify_nonce($mailpn_cart_nonce, 'mailpn-admin-nonce')) {
      wp_die();
    }

    $user_id = get_current_user_id();

    // Get current cart items
    if (class_exists('WooCommerce')) {
      $cart_items = WC()->cart->get_cart();
      
      if (!empty($cart_items)) {
        update_user_meta($user_id, 'mailpn_woocommerce_cart_timestamp', time());
        update_user_meta($user_id, 'mailpn_woocommerce_cart_items', $cart_items);
      } else {
        // Cart is empty, remove cart meta
        delete_user_meta($user_id, 'mailpn_woocommerce_cart_timestamp');
        delete_user_meta($user_id, 'mailpn_woocommerce_cart_items');
      }
    }
    
    wp_die();
  }

  /**
   * Mark notification as read
   *
   * @since    1.0.0
   */
  public function mailpn_mark_notification_read() {
    // Check if user is logged in
    if (!is_user_logged_in()) {
      wp_send_json_error('User not logged in');
    }

    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'mailpn_notification_nonce')) {
      wp_send_json_error('Invalid nonce');
    }

    $notification_id = intval(wp_unslash($_POST['notification_id']));
    $notifications_manager = new MAILPN_Notifications_Manager();
    
    $success = $notifications_manager->mark_notification_read($notification_id);
    
    if ($success) {
      wp_send_json_success('Notification marked as read');
    } else {
      wp_send_json_error('Unauthorized access');
    }
  }

  /**
   * Mark notification as unread
   *
   * @since    1.0.0
   */
  public function mailpn_mark_notification_unread() {
    // Check if user is logged in
    if (!is_user_logged_in()) {
      wp_send_json_error('User not logged in');
    }

    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'mailpn_notification_nonce')) {
      wp_send_json_error('Invalid nonce');
    }

    $notification_id = intval(wp_unslash($_POST['notification_id']));
    $notifications_manager = new MAILPN_Notifications_Manager();
    
    $success = $notifications_manager->mark_notification_unread($notification_id);
    
    if ($success) {
      wp_send_json_success('Notification marked as unread');
    } else {
      wp_send_json_error('Unauthorized access');
    }
  }

  /**
   * Mark all notifications as read for a user
   *
   * @since    1.0.0
   */
  public function mailpn_mark_all_notifications_read() {
    // Check if user is logged in
    if (!is_user_logged_in()) {
      wp_send_json_error('User not logged in');
    }

    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'mailpn_notification_nonce')) {
      wp_send_json_error('Invalid nonce');
    }

    $user_id = intval(wp_unslash($_POST['user_id']));
    $current_user_id = get_current_user_id();

    // Verify the user is marking their own notifications
    if ($user_id != $current_user_id) {
      wp_send_json_error('Unauthorized access');
    }

    $notifications_manager = new MAILPN_Notifications_Manager();
    $marked_count = $notifications_manager->mark_all_notifications_read($user_id);

    wp_send_json_success(array(
      'message' => 'All notifications marked as read',
      'count' => $marked_count
    ));
  }

  /**
   * Log email sending errors with detailed information
   *
   * @param string $context Context of the error (e.g., 'test_email_send', 'campaign_test')
   * @param string $error_message The error message
   * @param array $additional_data Additional data to log
   * @since    1.0.55
   */
  private static function mailpn_build_mail_diagnostic() {
    $diagnostics = [];
    $smtp_enabled = get_option('mailpn_smtp_enabled') === 'on';

    if ($smtp_enabled) {
      $issues = [];
      if (empty(get_option('mailpn_smtp_host'))) $issues[] = esc_html__('Host is empty', 'mailpn');
      if (empty(get_option('mailpn_smtp_port'))) $issues[] = esc_html__('Port is empty', 'mailpn');
      if (get_option('mailpn_smtp_auth') === 'on') {
        if (empty(get_option('mailpn_smtp_username'))) $issues[] = esc_html__('Username is empty', 'mailpn');
        if (empty(get_option('mailpn_smtp_password'))) $issues[] = esc_html__('Password is empty', 'mailpn');
      }
      if (!empty($issues)) {
        $diagnostics[] = esc_html__('SMTP is enabled but has configuration issues', 'mailpn') . ': ' . implode(', ', $issues);
      } else {
        $diagnostics[] = esc_html__('SMTP is enabled and configured. The server may have rejected the connection or the credentials may be incorrect', 'mailpn');
      }
    } else {
      $diagnostics[] = esc_html__('SMTP is disabled, using server PHP mail()', 'mailpn');
      if (!ini_get('sendmail_path')) {
        $diagnostics[] = esc_html__('sendmail_path is not configured on this server — PHP mail() may not work', 'mailpn');
      }
    }

    $from_email = get_option('mailpn_from_email');
    if (empty($from_email)) {
      $diagnostics[] = esc_html__('Sender email (From) is not configured in plugin settings', 'mailpn');
    }

    return implode('. ', $diagnostics);
  }

  private static function mailpn_log_email_error($context, $error_message, $additional_data = []) {
    $log_entry = [
      'timestamp' => current_time('mysql'),
      'context' => $context,
      'error_message' => $error_message,
      'smtp_config' => [
        'smtp_enabled' => get_option('mailpn_smtp_enabled'),
        'smtp_host' => get_option('mailpn_smtp_host'),
        'smtp_port' => get_option('mailpn_smtp_port'),
        'smtp_secure' => get_option('mailpn_smtp_secure'),
        'smtp_auth' => get_option('mailpn_smtp_auth'),
        'smtp_from_email' => get_option('mailpn_smtp_from_email'),
      ],
      'server_info' => [
        'php_version' => PHP_VERSION,
        'wordpress_version' => get_bloginfo('version'),
        'server_software' => isset($_SERVER['SERVER_SOFTWARE']) && is_string($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : 'Unknown',
        'server_ip' => isset($_SERVER['SERVER_ADDR']) && is_string($_SERVER['SERVER_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_ADDR'])) : 'Unknown',
      ],
      'additional_data' => $additional_data,
    ];

    // Log to WordPress error log
    if (defined('WP_DEBUG') && WP_DEBUG) { error_log('[MAILPN Email Error] ' . $context . ': ' . $error_message); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.

    // Log to custom mailpn log file
    $upload_dir = wp_upload_dir();
    $log_dir = $upload_dir['basedir'] . '/mailpn-logs';
    $log_file = $log_dir . '/mailpn-email-errors.log';
    $log_message = sprintf(
      "[%s] %s: %s\nDetails: %s\n\n",
      $log_entry['timestamp'],
      $context,
      $error_message,
      print_r($log_entry, true)
    );

    MAILPN_Debug::ensure_log_directory_public($log_dir);
    file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);

    // Optionally send to admin if configured
    if (get_option('mailpn_errors_to_admin') == 'on') {
      $admin_email = get_option('admin_email');
      $site_name = get_bloginfo('name');
      $subject = sprintf('[%s] Email Test Error', $site_name);

      $body = sprintf(
        "An email sending error occurred on %s\n\n" .
        "Context: %s\n" .
        "Time: %s\n" .
        "Error: %s\n\n" .
        "SMTP Configuration:\n" .
        "- SMTP Enabled: %s\n" .
        "- SMTP Host: %s\n" .
        "- SMTP Port: %s\n" .
        "- SMTP Secure: %s\n\n" .
        "Additional Information:\n%s\n",
        $site_name,
        $context,
        $log_entry['timestamp'],
        $error_message,
        $log_entry['smtp_config']['smtp_enabled'] === 'on' ? 'Yes' : 'No',
        $log_entry['smtp_config']['smtp_host'],
        $log_entry['smtp_config']['smtp_port'],
        $log_entry['smtp_config']['smtp_secure'],
        print_r($additional_data, true)
      );

      wp_mail($admin_email, $subject, $body, ['Content-Type: text/plain; charset=UTF-8']);
    }
  }

  private static function mailpn_find_php_files($dir) {
    $files = [];
    try {
      $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
      );

      foreach ($iterator as $file) {
        $path = $file->getPathname();

        // Skip vendor and node_modules
        if (preg_match('#[/\\\\](vendor|node_modules)[/\\\\]#', $path)) {
          continue;
        }

        if ($file->getExtension() === 'php') {
          $files[] = $path;
        }
      }
    } catch (Exception $e) {
      // Skip inaccessible directories
    }

    return $files;
  }

  private static function mailpn_extract_subject($context, $type) {
    // For queue_add, subject comes from the mail template
    if ($type === 'queue_add') {
      if (preg_match('/\$mail_id\s*/', $context) || preg_match('/mailpn_queue_add\s*\(\s*\$/', $context)) {
        return __('(from mail template)', 'mailpn');
      }
    }

    // Try to extract subject from mailpn_subject="..." in shortcode
    if (preg_match('/mailpn_subject\s*=\s*["\']([^"\']*(?:\.\s*[^"\']*)*)["\']/', $context, $m)) {
      $subject = preg_replace('/["\']?\s*\.\s*["\']?/', '', $m[1]);
      return trim($subject);
    }

    // Try mailpn_subject=" . esc_attr(...) pattern (dynamic subject in PHP concatenation)
    if (preg_match('/mailpn_subject=.\s*\.\s*esc_attr\(\s*(.+?)\s*\)\s*\./s', $context, $m)) {
      $expr = trim($m[1]);
      // Try to resolve the expression: look for variable or i18n call
      if (preg_match('/^(?:__|esc_html__)\s*\(\s*[\'"]([^\'"]+)[\'"]/', $expr, $m2)) {
        return trim($m2[1]);
      }
      if (preg_match('/^\$(\w+)/', $expr, $m2)) {
        $var = $m2[1];
        if (preg_match('/\$' . preg_quote($var, '/') . '\s*=\s*["\']([^"\']+)["\']/', $context, $m3)) {
          return trim($m3[1]);
        }
        if (preg_match('/\$' . preg_quote($var, '/') . '\s*=\s*sprintf\s*\(\s*(?:__|esc_html__)\s*\(\s*[\'"]([^\'"]+)[\'"]/', $context, $m3)) {
          return trim($m3[1]);
        }
        return '$' . $var;
      }
      return $expr;
    }

    // Try $subject = 'string' or $subject = "string"
    if (preg_match('/\$subject\s*=\s*["\']([^"\']+)["\']/', $context, $m)) {
      return trim($m[1]);
    }

    // Try $subject = sprintf(__(...)...)
    if (preg_match('/\$subject\s*=\s*sprintf\s*\(\s*(?:__|esc_html__)\s*\(\s*[\'"]([^\'"]+)[\'"]/', $context, $m)) {
      return trim($m[1]);
    }

    // Try $mailpn_subject = ... (variable used inside shortcode)
    if (preg_match('/\$mailpn_subject\s*=\s*["\']([^"\']+)["\']/', $context, $m)) {
      return trim($m[1]);
    }

    // If shortcode with mailpn_id, the subject comes from the template
    if (preg_match('/mailpn_id\s*=/', $context)) {
      return __('(from mail template)', 'mailpn');
    }

    return __('(dynamic)', 'mailpn');
  }

  private static function mailpn_extract_content_description($context, $type) {
    // queue_add → content always from template
    if ($type === 'queue_add') {
      return __('Content from mail template (queued)', 'mailpn');
    }

    // Shortcode with mailpn_id → content from template
    if (preg_match('/mailpn_id\s*=/', $context)) {
      return __('Content from mail template', 'mailpn');
    }

    // Shortcode with mailpn_type
    if (preg_match('/mailpn_type\s*=\s*["\']([^"\']+)["\']/', $context, $m)) {
      $types = [
        'email_coded' => __('Programmatic email (inline content)', 'mailpn'),
        'email_password_reset' => __('Password reset email', 'mailpn'),
        'email_verify_code' => __('Email verification code', 'mailpn'),
        'email_welcome' => __('Welcome email', 'mailpn'),
        'email_one_time' => __('One-time email', 'mailpn'),
        'email_periodic' => __('Periodic email', 'mailpn'),
        'email_published_content' => __('Published content email', 'mailpn'),
        'email_woocommerce_purchase' => __('WooCommerce purchase email', 'mailpn'),
        'email_woocommerce_abandoned_cart' => __('WooCommerce abandoned cart email', 'mailpn'),
        'newsletter_welcome' => __('Newsletter welcome email', 'mailpn'),
      ];
      return isset($types[$m[1]]) ? $types[$m[1]] : $m[1];
    }

    // Try to extract content from shortcode inner content
    if (preg_match('/\[\/mailpn-sender\]/', $context)) {
      // Has closing tag, so there's inner content
      if (preg_match('/mailpn-sender[^\]]*\]\s*[\'"]?\s*\.\s*\$(\w+)\s*\.\s*[\'"]?\s*\[\/mailpn-sender\]/', $context, $m)) {
        /* translators: %s: PHP variable name */
        return sprintf(__('Dynamic content ($%s)', 'mailpn'), $m[1]);
      }
      return __('Inline HTML content', 'mailpn');
    }

    return __('Email content', 'mailpn');
  }

  private static function mailpn_build_scanner_results_html($results, $last_scan = '') {
    ob_start();
    ?>
    <?php if (!empty($last_scan)): ?>
      <?php /* translators: %s: date and time of the last scan */ ?>
      <p class="mailpn-color-gray"><small><?php echo esc_html(sprintf(__('Last scan: %s', 'mailpn'), $last_scan)); ?></small></p>
    <?php endif; ?>

    <?php if (empty($results)): ?>
      <p class="mailpn-color-gray"><?php esc_html_e('No email sends found through the mailpn system.', 'mailpn'); ?></p>
    <?php else: ?>
      <?php /* translators: %d: number of email sends found */ ?>
      <p class="mailpn-mb-10"><strong><?php echo esc_html(sprintf(__('Found %d email send(s) through mailpn', 'mailpn'), count($results))); ?></strong></p>
      <table class="mailpn-scanner-table" style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
          <tr style="background:#f0f0f0;">
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Plugin', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Subject', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('Content', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:left;"><?php esc_html_e('File', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Line', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Type', 'mailpn'); ?></th>
            <th style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php esc_html_e('Action', 'mailpn'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($results as $i => $result): ?>
            <tr style="<?php echo $i % 2 ? 'background:#fafafa;' : ''; ?>">
              <td style="padding:8px 12px;border:1px solid #ddd;">
                <?php if (!empty($result['icon'])): ?>
                  <img src="<?php echo esc_url($result['icon']); ?>" alt="" style="width:20px;height:20px;vertical-align:middle;margin-right:6px;border-radius:4px;">
                <?php else: ?>
                  <span class="dashicons dashicons-admin-plugins" style="font-size:20px;width:20px;height:20px;vertical-align:middle;margin-right:6px;color:#999;"></span>
                <?php endif; ?>
                <?php echo esc_html($result['plugin']); ?>
              </td>
              <td style="padding:8px 12px;border:1px solid #ddd;">
                <strong><?php echo esc_html($result['subject']); ?></strong>
              </td>
              <td style="padding:8px 12px;border:1px solid #ddd;">
                <small><?php echo esc_html($result['content']); ?></small>
              </td>
              <td style="padding:8px 12px;border:1px solid #ddd;word-break:break-all;">
                <code style="font-size:11px;"><?php echo esc_html(basename($result['file'])); ?></code>
              </td>
              <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;"><?php echo esc_html($result['line']); ?></td>
              <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;">
                <span style="background:<?php echo $result['type'] === 'queue_add' ? '#fff3cd' : '#d4edda'; ?>;padding:2px 8px;border-radius:3px;font-size:11px;">
                  <?php echo esc_html($result['type'] === 'queue_add' ? 'queue_add()' : '[mailpn-sender]'); ?>
                </span>
              </td>
              <td style="padding:8px 12px;border:1px solid #ddd;text-align:center;">
                <?php if (!empty($result['template_id'])): ?>
                  <a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" href="<?php echo esc_url(admin_url('edit.php?post_type=mailpn_mail')); ?>">
                    <?php esc_html_e('Go to templates', 'mailpn'); ?>
                  </a>
                <?php else: ?>
                  <a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-scanner-send-test-btn"
                     data-plugin="<?php echo esc_attr($result['plugin']); ?>"
                     data-file="<?php echo esc_attr($result['file']); ?>"
                     data-line="<?php echo esc_attr($result['line']); ?>">
                    <?php esc_html_e('Send Test', 'mailpn'); ?>
                  </a>
                  <span class="mailpn-scanner-test-result"></span>
                <?php endif; ?>
              </td>
            </tr>
            <tr style="<?php echo $i % 2 ? 'background:#fafafa;' : ''; ?>">
              <td colspan="7" style="padding:4px 12px 8px;border:1px solid #ddd;border-top:none;">
                <details>
                  <summary style="cursor:pointer;font-size:12px;color:#666;"><?php esc_html_e('Show code context', 'mailpn'); ?></summary>
                  <pre style="background:#f5f5f5;padding:8px;font-size:11px;overflow-x:auto;margin:4px 0 0;"><?php echo esc_html($result['context']); ?></pre>
                </details>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
    <?php
    return ob_get_clean();
  }
}