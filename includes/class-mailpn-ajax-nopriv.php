<?php
/**
 * Load the plugin no private Ajax functions.
 *
 * Load the plugin no private Ajax functions to be executed in background.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Ajax_Nopriv {
	/**
	 * Load the plugin templates.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_ajax_nopriv_server() {
    if (array_key_exists('mailpn_ajax_nopriv_type', $_POST)) {
      // Always require nonce verification
      if (!array_key_exists('mailpn_ajax_nopriv_nonce', $_POST)) {
        echo wp_json_encode([
          'error_key' => 'mailpn_ajax_nopriv_nonce_error_required',
          'error_content' => esc_html(__('Security check failed: Nonce is required.', 'mailpn')),
        ]);

        exit;
      }

      if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mailpn_ajax_nopriv_nonce'])), 'mailpn-nonce')) {
        echo wp_json_encode([
          'error_key' => 'mailpn_ajax_nopriv_nonce_error_invalid',
          'error_content' => esc_html(__('Security check failed: Invalid nonce.', 'mailpn')),
        ]);

        exit;
      }

  		$mailpn_ajax_nopriv_type = MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_ajax_nopriv_type']));
      $mailpn_ajax_keys = !empty($_POST['mailpn_ajax_keys']) ? wp_unslash($_POST['mailpn_ajax_keys']) : [];
      $mailpn_key_value = [];

      $mailpn_form_data = array();

      if (!empty($mailpn_ajax_keys)) {
        foreach ($mailpn_ajax_keys as $mailpn_key) {
          if (strpos($mailpn_key['id'], '[]') !== false) {
            $mailpn_clear_key = str_replace('[]', '', $mailpn_key['id']);
            $mailpn_form_data[$mailpn_clear_key] = $mailpn_key_value[$mailpn_clear_key] = [];

            if (!empty($_POST[$mailpn_clear_key])) {
              foreach (wp_unslash($_POST[$mailpn_clear_key]) as $multi_key => $multi_value) {
                $final_value = !empty($_POST[$mailpn_clear_key][$multi_key]) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$mailpn_clear_key][$multi_key]), $mailpn_key['node'], $mailpn_key['type']) : '';
                $mailpn_form_data[$mailpn_clear_key][$multi_key] = $mailpn_key_value[$mailpn_clear_key][$multi_key] = $final_value;
              }
            }else{
              $mailpn_form_data[$mailpn_clear_key] = '';
              $mailpn_key_value[$mailpn_clear_key][$multi_key] = '';
            }
          }else{
            $mailpn_key_id = !empty($_POST[$mailpn_key['id']]) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$mailpn_key['id']]), $mailpn_key['node'], $mailpn_key['type']) : '';
            $mailpn_form_data[$mailpn_key['id']] = $mailpn_key_value[$mailpn_key['id']] = $mailpn_key_id;
          }
        }
      }

      switch ($mailpn_ajax_nopriv_type) {
        case 'mailpn_form_save':
          $mailpn_form_type = !empty($_POST['mailpn_form_type']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_type'])) : '';

          if (!empty($mailpn_key_value) && !empty($mailpn_form_type)) {
            $mailpn_form_id = !empty($_POST['mailpn_form_id']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_id'])) : 0;
            $mailpn_form_subtype = !empty($_POST['mailpn_form_subtype']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_subtype'])) : '';
            $user_id = !empty($_POST['mailpn_form_user_id']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_user_id'])) : 0;
            $post_id = !empty($_POST['mailpn_form_post_id']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_post_id'])) : 0;
            $post_type = !empty($_POST['mailpn_form_post_type']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['mailpn_form_post_type'])) : '';

            if (($mailpn_form_type == 'user' && empty($user_id) && !in_array($mailpn_form_subtype, ['user_alt_new'])) || ($mailpn_form_type == 'post' && (empty($post_id) && !(!empty($mailpn_form_subtype) && in_array($mailpn_form_subtype, ['post_new', 'post_edit'])))) || ($mailpn_form_type == 'option' && !is_user_logged_in())) {
              session_start();

              $_SESSION['mailpn_form'] = [];
              $_SESSION['mailpn_form'][$mailpn_form_id] = [];
              $_SESSION['mailpn_form'][$mailpn_form_id]['form_type'] = $mailpn_form_type;
              $_SESSION['mailpn_form'][$mailpn_form_id]['values'] = $mailpn_key_value;

              if (!empty($post_id)) {
                $_SESSION['mailpn_form'][$mailpn_form_id]['post_id'] = $post_id;
              }

              echo wp_json_encode(['error_key' => 'mailpn_form_save_error_unlogged', ]);exit;
            }else{
              switch ($mailpn_form_type) {
                case 'user':
                  if (!in_array($mailpn_form_subtype, ['user_alt_new'])) {
                    if (empty($user_id)) {
                      if (MAILPN_Functions_User::is_user_admin(get_current_user_id())) {
                        $user_login = !empty($_POST['user_login']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['user_login'])) : 0;
                        $user_password = !empty($_POST['user_password']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['user_password'])) : 0;
                        $user_email = !empty($_POST['user_email']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST['user_email'])) : 0;

                        $user_id = MAILPN_Functions_User::insert_user($user_login, $user_password, $user_email);
                      }
                    }

                    if (!empty($user_id)) {
                      // Authorization: only the account owner or an admin may update user meta
                      if (!is_user_logged_in() || (intval($user_id) !== get_current_user_id() && !MAILPN_Functions_User::is_user_admin(get_current_user_id()))) {
                        echo wp_json_encode(['error_key' => 'mailpn_form_save_error_unauthorized', 'error_content' => esc_html(__('You are not authorized to perform this action.', 'mailpn'))]);
                        exit;
                      }

                      $allowed_user_meta_keys = array(
                        'mailpn_notifications', 'mailpn_newsletter', 'mailpn_newsletter_active',
                        'mailpn_current_login', 'mailpn_last_login', 'mailpn_profile_updated',
                      );

                      foreach ($mailpn_key_value as $mailpn_key => $mailpn_value) {
                        // Skip action and ajax type keys
                        if (in_array($mailpn_key, ['action', 'mailpn_ajax_nopriv_type'])) {
                          continue;
                        }

                        // Ensure option name is prefixed with mailpn_
                        if (strpos($mailpn_key, 'mailpn_') !== 0) {
                          $mailpn_key = 'mailpn_' . $mailpn_key;
                        }

                        if (!in_array($mailpn_key, $allowed_user_meta_keys, true)) {
                          continue;
                        }

                        update_user_meta($user_id, $mailpn_key, $mailpn_value);
                      }
                    }
                  }

                  do_action('mailpn_form_save', $user_id, $mailpn_key_value, $mailpn_form_type, $mailpn_form_subtype, '');
                  break;
                case 'post':
                  if (empty($mailpn_form_subtype) || in_array($mailpn_form_subtype, ['post_new', 'post_edit'])) {
                    if (empty($post_id)) {
                      if (MAILPN_Functions_User::is_user_admin(get_current_user_id())) {
                        $post_functions = new MAILPN_Functions_Post();
                        $title = !empty($_POST[$post_type . '_title']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$post_type . '_title'])) : '';
                        $description = !empty($_POST[$post_type . '_description']) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$post_type . '_description'])) : '';
                        
                        $post_id = $post_functions->mailpn_mailpn_insert_post($title, $description, '', sanitize_title($title), $post_type, 'publish', get_current_user_id());
                      }
                    }

                    if (!empty($post_id)) {
                      // Authorization: only post owner or admin may update post meta
                      if (!is_user_logged_in()) {
                        echo wp_json_encode(['error_key' => 'mailpn_form_save_error_unauthorized', 'error_content' => esc_html(__('You are not authorized to perform this action.', 'mailpn'))]);
                        exit;
                      }
                      $post_author_id = intval(get_post_field('post_author', $post_id));
                      if (get_current_user_id() !== $post_author_id && !MAILPN_Functions_User::is_user_admin(get_current_user_id())) {
                        echo wp_json_encode(['error_key' => 'mailpn_form_save_error_unauthorized', 'error_content' => esc_html(__('You are not authorized to perform this action.', 'mailpn'))]);
                        exit;
                      }

                      foreach ($mailpn_key_value as $mailpn_key => $mailpn_value) {
                        if ($mailpn_key == $post_type . '_title') {
                          wp_update_post([
                            'ID' => $post_id,
                            'post_title' => esc_html($mailpn_value),
                          ]);
                        }

                        if ($mailpn_key == $post_type . '_description') {
                          wp_update_post([
                            'ID' => $post_id,
                            'post_content' => esc_html($mailpn_value),
                          ]);
                        }

                        // Skip action and ajax type keys
                        if (in_array($mailpn_key, ['action', 'mailpn_ajax_nopriv_type'])) {
                          continue;
                        }

                        // Ensure option name is prefixed with mailpn_
                        if (strpos($mailpn_key, 'mailpn_') !== 0) {
                          $mailpn_key = 'mailpn_' . $mailpn_key;
                        }

                        update_post_meta($post_id, $mailpn_key, $mailpn_value);
                      }
                    }
                  }

                  do_action('mailpn_form_save', $post_id, $mailpn_key_value, $mailpn_form_type, $mailpn_form_subtype, $post_type);
                  break;
                case 'option':
                  if (MAILPN_Functions_User::is_user_admin(get_current_user_id())) {
                    $mailpn_settings = new MAILPN_Settings();
                    $mailpn_options = $mailpn_settings->mailpn_get_options();
                    $mailpn_allowed_options = array_keys($mailpn_options);
                    
                    foreach ($mailpn_options as $mailpn_option) {
                      if (!empty($mailpn_option['input']) && $mailpn_option['input'] == 'html_multi') {
                        foreach ($mailpn_option['html_multi_fields'] as $mailpn_multi_field) {
                          $mailpn_allowed_options[] = $mailpn_multi_field['id'];
                        }
                      }
                    }

                    foreach ($mailpn_key_value as $mailpn_key => $mailpn_value) {
                      // Skip action and ajax type keys
                      if (in_array($mailpn_key, ['action', 'mailpn_ajax_nopriv_type'])) {
                        continue;
                      }

                      // Ensure option name is prefixed with mailpn_
                      if (strpos($mailpn_key, 'mailpn_') !== 0) {
                        $mailpn_key = 'mailpn_' . $mailpn_key;
                      }

                      // Only update if option is in allowed options list
                      if (in_array($mailpn_key, $mailpn_allowed_options)) {
                        update_option($mailpn_key, $mailpn_value);
                      }
                    }
                    
                    do_action('mailpn_form_save', 0, $mailpn_key_value, $mailpn_form_type, $mailpn_form_subtype, '');
                  }
                  
                  break;
              }

              $popup_close = in_array($mailpn_form_subtype, ['post_new', 'post_edit', 'user_alt_new']) ? true : '';
              $update_list = in_array($mailpn_form_subtype, ['post_new', 'post_edit', 'user_alt_new']) ? true : '';

              if ($update_list && !empty($post_type)) {
                switch ($post_type) {
                  case 'mailpn_mail':
                    $plugin_post_type_mail = new MAILPN_Post_Type_Mail();
                    $update_html = $plugin_post_type_mail->mailpn_mail_list();
                    break;
                }
              }else{
                $update_html = '';
              }

              echo wp_json_encode([
                'error_key' => '', 
                'popup_close' => $popup_close, 
                'update_list' => $update_list, 
                'update_html' => $update_html
              ]);
              
              exit;
            }
          }else{
            echo wp_json_encode([
              'error_key' => 'mailpn_form_save_error', 
              'error_content' => esc_html(__('Error saving form.', 'mailpn')),
            ]);

            exit;
          }
          break;
      }

      echo wp_json_encode(['error_key' => '', ]);exit;
  	}
  }
}