<?php
/**
 * Mail creator.
 *
 * This class defines Mail options, menus and templates.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Post_Type_Rec
{
  public function mailpn_get_fields_meta()
  {
    $mailpn_user_options = [];
    foreach (get_users(['fields' => 'ids', 'number' => -1, 'orderby' => 'display_name', 'order' => 'ASC',]) as $user_id) {
      $mailpn_user_options[$user_id] = get_user_by('id', $user_id)->user_email . ' (ID#' . $user_id . ') ' . get_user_meta($user_id, 'first_name', true) . ' ' . get_user_meta($user_id, 'last_name', true);
    }

    $mailpn_attachments_options = [];
    foreach (get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'attachment', 'orderby' => 'display_name', 'order' => 'ASC',]) as $attachment_id) {
      $mailpn_attachments_options[$attachment_id] = get_the_title($attachment_id) . ' (ID#' . get_post($attachment_id)->ID . ')';
    }

    $mailpn_fields_meta = [];
    $mailpn_fields_meta['mailpn_rec_type'] = [
      'id' => 'mailpn_rec_type',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'disabled' => 'true',
      'required' => 'true',
      'input' => 'select',
      'options' => MAILPN_Data::mailpn_mail_types(),
      'label' => __('Email type', 'mailpn'),
      'placeholder' => __('Email type', 'mailpn'),
    ];

    // Origin plugin of the send (1.0.189), stamped when the record
    // is created; records without it predate the attribution or
    // could not be attributed.
    $mailpn_fields_meta['mailpn_rec_source'] = [
      'id' => 'mailpn_rec_source',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'select',
      'options' => MAILPN_Data::mailpn_source_plugins(),
      'label' => __('Source plugin', 'mailpn'),
      'placeholder' => __('Source plugin', 'mailpn'),
    ];

    // New fields for additional email information
    $mailpn_fields_meta['mailpn_rec_subject'] = [
      'id' => 'mailpn_rec_subject',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Email Subject', 'mailpn'),
      'placeholder' => __('Email subject line', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_content_html'] = [
      'id' => 'mailpn_rec_content_html',
      'class' => 'mailpn-input mailpn-width-100-percent mailpn-height-300',
      'disabled' => 'true',
      'input' => 'textarea',
      'label' => __('Email HTML Content', 'mailpn'),
      'placeholder' => __('Email HTML content', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_content_text'] = [
      'id' => 'mailpn_rec_content_text',
      'class' => 'mailpn-input mailpn-width-100-percent mailpn-height-300',
      'disabled' => 'true',
      'input' => 'textarea',
      'label' => __('Email Text Content', 'mailpn'),
      'placeholder' => __('Email plain text content', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_headers'] = [
      'id' => 'mailpn_rec_headers',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'textarea',
      'label' => __('Email Headers', 'mailpn'),
      'placeholder' => __('Email headers (From, Reply-To, CC, BCC)', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_error'] = [
      'id' => 'mailpn_rec_error',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'textarea',
      'label' => __('Error Message', 'mailpn'),
      'placeholder' => __('Error message if email failed to send', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_server_ip'] = [
      'id' => 'mailpn_rec_server_ip',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Server IP Address', 'mailpn'),
      'placeholder' => __('IP address of originating server', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_sent_datetime'] = [
      'id' => 'mailpn_rec_sent_datetime',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'input',
      'type' => 'text',
      'label' => __('Date and Time Sent', 'mailpn'),
      'placeholder' => __('Date and time when email was sent', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_to_email'] = [
      'id' => 'mailpn_rec_to_email',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'input',
      'type' => 'email',
      'label' => __('Recipient Email', 'mailpn'),
      'placeholder' => __('Recipient email address', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_rec_post_id'] = [
      'id' => 'mailpn_rec_post_id',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'input',
      'type' => 'number',
      'label' => __('Source post/page ID', 'mailpn'),
      'placeholder' => __('ID of the post/page where the email was sent from', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_rec_to'] = [
      'id' => 'mailpn_rec_to',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'disabled' => 'true',
      'input' => 'select',
      'options' => $mailpn_user_options,
      'label' => __('Mail addressee', 'mailpn'),
      'placeholder' => __('Mail addressee', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_rec_attachments'] = [
      'id' => 'mailpn_rec_attachments',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'disabled' => 'true',
      'multiple' => 'true',
      'input' => 'select',
      'options' => $mailpn_attachments_options,
      'label' => __('Mail attachments', 'mailpn'),
      'placeholder' => __('Mail attachments', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_rec_content'] = [
      'id' => 'mailpn_rec_content',
      'class' => 'mailpn-input mailpn-width-100-percent mailpn-height-300',
      'disabled' => 'true',
      'input' => 'textarea',
      'label' => __('Mail HTML content', 'mailpn'),
      'placeholder' => __('Mail HTML content', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_ajax_nonce'] = [
      'id' => 'mailpn_ajax_nonce',
      'input' => 'input',
      'type' => 'nonce',
    ];

    return $mailpn_fields_meta;
  }

  /**
   * Register Mail.
   *
   * @since    1.0.0
   */
  public function mailpn_register_post_type()
  {
    // Sendings in the admin (per-recipient sending records), matching
    // the MailPN > Sendings menu. Slug stays mailpn_rec.
    $labels = [
      'name' => _x('Sendings', 'Post Type general name', 'mailpn'),
      'singular_name' => _x('Sending', 'Post Type singular name', 'mailpn'),
      'menu_name' => esc_html(__('Sendings', 'mailpn')),
      'parent_item_colon' => esc_html(__('Parent Sending', 'mailpn')),
      'all_items' => esc_html(__('All Sendings', 'mailpn')),
      'view_item' => esc_html(__('View Sending', 'mailpn')),
      'add_new_item' => esc_html(__('Add new Sending', 'mailpn')),
      'add_new' => esc_html(__('Add new Sending', 'mailpn')),
      'edit_item' => esc_html(__('Edit Sending', 'mailpn')),
      'update_item' => esc_html(__('Update Sending', 'mailpn')),
      'search_items' => esc_html(__('Search Sendings', 'mailpn')),
      'not_found' => esc_html(__('No Sending found', 'mailpn')),
      'not_found_in_trash' => esc_html(__('No Sending found in Trash', 'mailpn')),
    ];

    $args = [
      'labels' => $labels,
      'rewrite' => ['slug' => 'mail-record', 'with_front' => false],
      'label' => esc_html(__('Sending', 'mailpn')),
      'description' => esc_html(__('MailPN sending record', 'mailpn')),
      'supports' => ['title', 'editor', 'author', 'thumbnail', 'revisions',],
      'hierarchical' => false,
      'public' => false,
      'show_ui' => true,
      'show_in_menu' => false,
      'show_in_nav_menus' => false,
      'show_in_admin_bar' => false,
      'can_export' => false,
      'has_archive' => false,
      'exclude_from_search' => true,
      'publicly_queryable' => false,
      'capability_type' => 'page',
      'taxonomies' => ['mailpn_rec_category'],
      'show_in_rest' => true,
    ];

    register_post_type('mailpn_rec', $args);
    add_theme_support('post-thumbnails', ['page', 'mailpn_rec']);
  }

  /**
   * Block REST API access for mailpn_rec post type while keeping Gutenberg editor
   *
   * @param WP_Error|null|bool $errors WP_Error if authentication error, null if authentication method wasn't used, true if authentication succeeded.
   * @return WP_Error|null|bool
   */
  public function mailpn_rec_block_rest_api_access($errors)
  {
    // Get the current REST route
    $current_route = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';

    // Check if this is a request to the mailpn_rec endpoint
    if (strpos($current_route, '/wp-json/wp/v2/mailpn_rec') !== false) {
      // Allow all POST/PUT/DELETE requests (needed for saving/updating posts)
      if (!isset($_SERVER['REQUEST_METHOD']) || !is_string($_SERVER['REQUEST_METHOD']) || strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) !== 'GET') {
        return $errors;
      }

      // For GET requests, only allow access for authenticated users in admin context
      if (!is_user_logged_in() || !is_admin()) {
        return new WP_Error(
          'rest_forbidden',
          __('Sorry, you are not allowed to access this endpoint.', 'mailpn'),
          ['status' => rest_authorization_required_code()]
        );
      }
    }

    return $errors;
  }

  /**
   * Add Mail dashboard metabox.
   *
   * @since    1.0.0
   */
  public function mailpn_add_meta_box()
  {
    add_meta_box('mailpn_meta_box', esc_html(__('Mail details', 'mailpn')), [$this, 'mailpn_meta_box_function'], 'mailpn_rec', 'normal', 'high', ['__block_editor_compatible_meta_box' => true,]);
  }

  /**
   * Defines Mail dashboard contents.
   *
   * @since    1.0.0
   */
  public function mailpn_meta_box_function($post)
  {
    foreach ($this->mailpn_get_fields_meta() as $mailpn_field) {
      MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_field, 'post', $post->ID);
    }
  }

  /**
   * Save post data for mailpn_rec post type.
   * WordPress save_post hook compatible method.
   *
   * @param int $post_id The post ID
   */
  public function mailpn_save_post($post_id)
  {
    // If this is an autosave, our form has not been submitted
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
      return;
    }

    // Check if this is a mailpn_rec post type
    if (get_post_type($post_id) !== 'mailpn_rec') {
      return;
    }

    // Check if we have the required fields
    if (!array_key_exists('mailpn_rec_type', $_POST)) {
      return;
    }

    // Always require nonce verification
    if (!array_key_exists('mailpn_ajax_nonce', $_POST)) {
      return;
    }

    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mailpn_ajax_nonce'])), 'mailpn-admin-nonce')) {
      return;
    }

    // Check the user's permissions
    if (!current_user_can('edit_post', $post_id)) {
      return;
    }

    // Now safe to save data
    if (!array_key_exists('mailpn_duplicate', $_POST)) {
      foreach ($this->mailpn_get_fields_meta() as $mailpn_field) {
        $mailpn_input = array_key_exists('input', $mailpn_field) ? $mailpn_field['input'] : '';

        if (array_key_exists($mailpn_field['id'], $_POST) || $mailpn_input == 'html_multi') {
          // phpcs:ignoreNextLine WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by MAILPN_Forms::mailpn_sanitizer() per field type; nonce verified above.
          $mailpn_value = array_key_exists($mailpn_field['id'], $_POST) ? MAILPN_Forms::mailpn_sanitizer(wp_unslash($_POST[$mailpn_field['id']]), $mailpn_field['input'], (!empty($mailpn_field['type']) ? $mailpn_field['type'] : '')) : '';

          if (!empty($mailpn_input)) {
            switch ($mailpn_input) {
              case 'input':
                if (array_key_exists('type', $mailpn_field) && $mailpn_field['type'] == 'checkbox') {
                  if (isset($_POST[$mailpn_field['id']])) {
                    update_post_meta($post_id, $mailpn_field['id'], $mailpn_value);
                  } else {
                    update_post_meta($post_id, $mailpn_field['id'], '');
                  }
                } else {
                  update_post_meta($post_id, $mailpn_field['id'], $mailpn_value);
                }

                break;
              case 'select':
                if (array_key_exists('multiple', $mailpn_field) && $mailpn_field['multiple']) {
                  $multi_array = [];
                  $empty = true;

                  foreach ((isset($_POST[$mailpn_field['id']]) && is_array($_POST[$mailpn_field['id']]) ? wp_unslash($_POST[$mailpn_field['id']]) : []) as $multi_value) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized in the loop.
                    $multi_array[] = MAILPN_Forms::mailpn_sanitizer($multi_value, $mailpn_field['input'], (!empty($mailpn_field['type']) ? $mailpn_field['type'] : ''));
                  }

                  update_post_meta($post_id, $mailpn_field['id'], $multi_array);
                } else {
                  update_post_meta($post_id, $mailpn_field['id'], $mailpn_value);
                }

                break;
              case 'html_multi':
                foreach ($mailpn_field['html_multi_fields'] as $mailpn_multi_field) {
                  if (array_key_exists($mailpn_multi_field['id'], $_POST)) {
                    $multi_array = [];
                    $empty = true;

                    foreach ((isset($_POST[$mailpn_multi_field['id']]) && is_array($_POST[$mailpn_multi_field['id']]) ? wp_unslash($_POST[$mailpn_multi_field['id']]) : []) as $multi_value) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized in the loop.
                      if (!empty($multi_value)) {
                        $empty = false;
                      }

                      $multi_array[] = MAILPN_Forms::mailpn_sanitizer($multi_value, $mailpn_multi_field['input'], (!empty($mailpn_multi_field['type']) ? $mailpn_multi_field['type'] : ''));
                    }

                    if (!$empty) {
                      update_post_meta($post_id, $mailpn_multi_field['id'], $multi_array);
                    } else {
                      update_post_meta($post_id, $mailpn_field['id'], '');
                    }
                  }
                }

                break;
              default:
                update_post_meta($post_id, $mailpn_field['id'], $mailpn_value);
                break;
            }
          }
        } else {
          update_post_meta($post_id, $mailpn_field['id'], '');
        }
      }
    }
  }

  public function mailpn_form_save($element_id, $key_value, $mailpn_form_type, $mailpn_form_subtype)
  {
    $post_type = !empty(get_post_type($element_id)) ? get_post_type($element_id) : 'mailpn_rec';

    if ($post_type == 'mailpn_rec') {
      switch ($mailpn_form_type) {
        case 'post':
          switch ($mailpn_form_subtype) {
            case 'post_new':
              $mailpn_form_data = array();
              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  if (strpos($key, 'mailpn_') !== false) {
                    $mailpn_form_data[$key] = $value;
                    delete_post_meta($post_id, $key);
                  }
                }
              }

              $post_functions = new MAILPN_Functions_Post();
              $mail_id = $post_functions->mailpn_insert_post(esc_html($rec_), $mailpn_description, '', sanitize_title(esc_html($rec_)), 'mailpn_rec', 'publish', get_current_user_id());

              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  update_post_meta($mail_id, $key, $value);
                }
              }

              break;
            case 'post_edit':
              $mailpn_form_data = array();
              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  if (strpos($key, 'mailpn_') !== false) {
                    $mailpn_form_data[$key] = $value;
                    delete_post_meta($post_id, $key);
                  }
                }
              }

              $mail_id = $element_id;
              wp_update_post(['ID' => $mail_id, 'post_title' => $rec_, 'post_content' => $mailpn_description,]);

              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  update_post_meta($mail_id, $key, $value);
                }
              }

              break;
            case 'post_check':
              self::mailpn_history_add($element_id);
              break;
            case 'post_uncheck':
              $mailpn_form_data = array();
              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  if (strpos($key, 'mailpn_') !== false) {
                    $mailpn_form_data[$key] = $value;
                    delete_post_meta($element_id, $key);
                  }
                }
              }

              break;
          }
      }
    }
  }

  public function mailpn_rec_posts_columns($columns)
  {
    unset($columns['author']);
    unset($columns['date']);
    unset($columns['comments']);

    // Subject right after Title, before the other record columns.
    $mailpn_subject_column = ['mailpn_rec_subject' => __('Subject', 'mailpn')];
    $mailpn_title_pos = array_search('title', array_keys($columns), true);
    if ($mailpn_title_pos === false) {
      $columns = array_merge($mailpn_subject_column, $columns);
    } else {
      $columns = array_merge(
        array_slice($columns, 0, $mailpn_title_pos + 1, true),
        $mailpn_subject_column,
        array_slice($columns, $mailpn_title_pos + 1, null, true)
      );
    }

    $columns['mailpn_rec_date_sent'] = __('Date sent', 'mailpn');
    $columns['mailpn_rec_mail_template'] = __('Mail Template', 'mailpn');
    $columns['mailpn_rec_to'] = __('Recipient', 'mailpn');
    $columns['mailpn_rec_mail_result'] = __('Result', 'mailpn');

    // Only show Opened column if tracking is enabled
    if (get_option('mailpn_open_tracking') == 'on' || get_option('mailpn_click_tracking') == 'on') {
      $columns['mailpn_rec_opened'] = __('Opened', 'mailpn');
    }

    return $columns;
  }

  public function mailpn_rec_posts_custom_column($column_slug, $post_id)
  {
    switch ($column_slug) {
      case 'mailpn_rec_subject':
        $mailpn_rec_subject = get_post_meta($post_id, 'mailpn_rec_subject', true);
        echo esc_html(!empty($mailpn_rec_subject) ? $mailpn_rec_subject : get_the_title($post_id));
        break;
      case 'mailpn_rec_mail_template':
        $mail_id = get_post_meta($post_id, 'mailpn_rec_mail_id', true);
        $mail_type = get_post_meta($post_id, 'mailpn_rec_type', true);

        ?>
        <?php if ($mail_type): ?>
          <p><a href="<?php echo esc_url(admin_url('post.php?post=' . $mail_id . '&action=edit')); ?>"
              class="mailpn-color-main-0 mailpn-font-weight-bold mailpn-mr-10" target="_blank">
              #<?php echo esc_html($mail_id) ?>
              <?php echo isset(MAILPN_Data::mailpn_mail_types()[$mail_type]) ? esc_html(MAILPN_Data::mailpn_mail_types()[$mail_type]) : esc_html($mail_type); ?></a>
          </p>
        <?php else: ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-red mailpn-mr-10">mark_email_read</i>
            <?php esc_html_e('Unset email type.', 'mailpn'); ?></p>
        <?php endif ?>
        <?php
        break;
      case 'mailpn_rec_to':
        $user_id = get_post_meta($post_id, 'mailpn_rec_to', true);
        $rec_to_email = get_post_meta($post_id, 'mailpn_rec_to_email', true);
        $display_email = !empty($rec_to_email) ? $rec_to_email : (filter_var($user_id, FILTER_VALIDATE_EMAIL) ? $user_id : '');

        if (get_userdata($user_id) !== false) {
          $user_info = get_userdata($user_id);
          ?>
          <p><a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $user_id)); ?>"
              class="mailpn-color-main-0 mailpn-font-weight-bold mailpn-mr-10" target="_blank">
              #<?php echo esc_html($user_id); ?>
              <?php echo esc_html($user_info->first_name) . ' ' . esc_html($user_info->last_name); ?></a> (<a
              href="mailto:<?php echo esc_html($user_info->user_email); ?>"
              target="_blank"><?php echo esc_html($user_info->user_email); ?></a>)</p>
          <?php
        } elseif (empty($user_id) || !is_numeric($user_id)) {
          ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-main-0 mailpn-mr-10">alternate_email</i>
            <?php if (!empty($display_email)): ?>
              <a href="mailto:<?php echo esc_attr($display_email); ?>" target="_blank"><?php echo esc_html($display_email); ?></a>
            <?php else: ?>
              <?php esc_html_e('Email sent by email address.', 'mailpn'); ?>
            <?php endif; ?>
          </p>
          <?php
        } else {
          ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-red mailpn-mr-10">person_off</i>
            <?php esc_html_e('Deleted user.', 'mailpn'); ?>
            <?php if (!empty($display_email)): ?>
              (<a href="mailto:<?php echo esc_attr($display_email); ?>" target="_blank"><?php echo esc_html($display_email); ?></a>)
            <?php endif; ?>
          </p>
          <?php
        }
        break;
      case 'mailpn_rec_date_sent':
        $date_sent = strtotime(get_post($post_id)->post_date);
        ?>
        <p><i
            class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-main-0 mailpn-mr-10">calendar_today</i>
          <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $date_sent)); ?></p>
        <?php
        break;
      case 'mailpn_rec_mail_result':
        $mailpn_rec_mail_result = get_post_meta($post_id, 'mailpn_rec_mail_result', true);
        $mailpn_rec_post_id = get_post_meta($post_id, 'mailpn_rec_post_id', true);
        ?>
        <?php if ($mailpn_rec_mail_result): ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-green mailpn-mr-10">check</i>
            <?php esc_html_e('Successfully sent.', 'mailpn'); ?></p>

          <?php if (!empty($mailpn_rec_post_id) && get_post($mailpn_rec_post_id)): ?>
            <small><i
                class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-main-0 mailpn-mr-10">article</i>
              <?php esc_html_e('Sent from:', 'mailpn'); ?> <a href="<?php echo esc_url(get_edit_post_link($mailpn_rec_post_id)); ?>"
                class="mailpn-color-main-0 mailpn-font-weight-bold" target="_blank">#<?php echo esc_html($mailpn_rec_post_id); ?>
                <?php echo esc_html(get_the_title($mailpn_rec_post_id)); ?></a></small>
          <?php endif ?>
        <?php else: ?>
          <p>
            <i class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-red mailpn-mr-10">block</i>
            <?php esc_html_e('Email not sent. Errors have been found.', 'mailpn'); ?>
            <a href="#" class="mailpn-view-error-details mailpn-ml-10" data-rec-id="<?php echo esc_attr($post_id); ?>">
              
              <?php esc_html_e('View Details', 'mailpn'); ?>
            </a>
            <a href="#" class="mailpn-retry-email mailpn-ml-10" data-rec-id="<?php echo esc_attr($post_id); ?>">
              
              <?php esc_html_e('Retry', 'mailpn'); ?>
            </a>
          </p>
        <?php endif ?>
        <?php
        break;
      case 'mailpn_rec_opened':
        $opened = get_post_meta($post_id, 'mailpn_rec_opened', true);
        $opened_at = get_post_meta($post_id, 'mailpn_rec_opened_at', true);
        $clicks = get_post_meta($post_id, 'mailpn_rec_clicks', true);
        $mail_id = get_post_meta($post_id, 'mailpn_rec_mail_id', true);
        ?>
        <?php if ($opened): ?>
          <p>
            <i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-green mailpn-mr-10">visibility</i>
            <?php esc_html_e('Opened', 'mailpn'); ?>
            <?php if ($opened_at): ?>
              <br>
              <small>
                <?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($opened_at))); ?>
              </small>
            <?php endif; ?>
          </p>

          <?php if (is_array($clicks) && !empty($clicks)): ?>
            <?php $mailpn_links_color = get_option('mailpn_links_color', '#86b3ac'); ?>
            <a href="#" class="mailpn-popup-open" data-mailpn-popup-id="mailpn-click-stats-<?php echo esc_attr($post_id); ?>" style="color:<?php echo esc_attr($mailpn_links_color); ?>;">
              
              <?php
              $total_clicks = count($clicks);

              printf(
                /* translators: %d: number of link clicks */
                esc_html(_n('%d click', '%d clicks', $total_clicks, 'mailpn')),
                intval($total_clicks)
              );
              ?>
            </a>

            <div class="mailpn-popup mailpn-popup-size-medium" id="mailpn-click-stats-<?php echo esc_attr($post_id); ?>" role="dialog" aria-modal="true" aria-labelledby="mailpn-click-stats-<?php echo esc_attr($post_id); ?>-title">
              <div class="mailpn-popup-content">
                <div class="mailpn-p-30">
                  <h3 id="mailpn-click-stats-<?php echo esc_attr($post_id); ?>-title"><?php esc_html_e('Click Statistics', 'mailpn'); ?></h3>

                  <div class="mailpn-click-stats-data">
                    <?php
                    $unique_urls = [];
                    $clicks_by_url = [];
                    foreach ($clicks as $click) {
                      $url = $click['url'];
                      if (!isset($clicks_by_url[$url])) {
                        $clicks_by_url[$url] = 0;
                        $unique_urls[] = $url;
                      }
                      $clicks_by_url[$url]++;
                    }
                    ?>

                    <p><strong><?php esc_html_e('Total Clicks:', 'mailpn'); ?></strong> <?php echo esc_html($total_clicks); ?></p>
                    <p><strong><?php esc_html_e('Unique URLs:', 'mailpn'); ?></strong> <?php echo esc_html(count($unique_urls)); ?>
                    </p>

                    <?php if (!empty($clicks_by_url)): ?>
                      <table class="widefat">
                        <thead>
                          <tr>
                            <th><?php esc_html_e('URL', 'mailpn'); ?></th>
                            <th><?php esc_html_e('Clicks', 'mailpn'); ?></th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($clicks_by_url as $url => $count): ?>
                            <tr>
                              <td style="word-break:break-all;"><?php echo esc_html($url); ?></td>
                              <td><?php echo esc_html($count); ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-red mailpn-mr-10">visibility_off</i>
            <?php esc_html_e('Not opened', 'mailpn'); ?></p>
        <?php endif; ?>
        <?php
        break;
    }
  }

  public function mailpn_rec_filter_dropdown()
  {
    global $typenow;
    if ($typenow == 'mailpn_rec') {
      // Mail Type Filter
      $selected_type = isset($_GET['mailpn_type_filter']) && is_string($_GET['mailpn_type_filter']) ? sanitize_text_field(wp_unslash($_GET['mailpn_type_filter'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.
      ?>
      <select name="mailpn_type_filter" aria-label="<?php esc_attr_e( 'Filter by type', 'mailpn' ); ?>">
        <option value=""><?php echo esc_html__('All mail types', 'mailpn'); ?></option>
        <?php foreach (MAILPN_Data::mailpn_mail_types() as $type_key => $type_label): ?>
          <option value="<?php echo esc_attr($type_key); ?>" <?php echo selected((string) $selected_type, (string) $type_key, false); ?>>
            <?php echo esc_html($type_label); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <?php
      // Mail Template Filter
      $selected_template = isset($_GET['mailpn_template_filter']) && is_string($_GET['mailpn_template_filter']) ? sanitize_text_field(wp_unslash($_GET['mailpn_template_filter'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.

      $args = [
        'fields' => 'ids',
        'post_type' => 'mailpn_mail',
        'posts_per_page' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
        'post_status' => 'publish',
      ];

      if (class_exists('Polylang')) {
        $args['lang'] = pll_current_language('slug');
      }

      $templates = get_posts($args);
      ?>
      <select name="mailpn_template_filter" aria-label="<?php esc_attr_e( 'Filter by template', 'mailpn' ); ?>">
        <option value=""><?php echo esc_html__('All mail templates', 'mailpn'); ?></option>

        <?php if (!empty($templates)) { ?>
          <?php foreach ($templates as $template): ?>
            <?php $template = get_post($template); ?>
            <option value="<?php echo esc_attr($template->ID); ?>" <?php selected((string) $selected_template, (string) $template->ID, false); ?>>
              #<?php echo esc_html($template->ID); ?>           <?php echo esc_html($template->post_title); ?>
            </option>
          <?php endforeach; ?>
        <?php } ?>
      </select>

      <?php
      // Recipient Filter - Only show users who have received emails
      $selected_recipient = isset($_GET['mailpn_recipient_filter']) && is_string($_GET['mailpn_recipient_filter']) ? sanitize_text_field(wp_unslash($_GET['mailpn_recipient_filter'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.

      // Get unique user IDs from email records
      $recipient_user_ids = get_posts([
        'fields' => 'ids',
        'post_type' => 'mailpn_rec',
        'posts_per_page' => -1,
        'meta_query' => [
          [
            'key' => 'mailpn_rec_to',
            'compare' => 'EXISTS'
          ]
        ]
      ]);

      // Get unique user IDs from the meta values
      $unique_user_ids = [];
      foreach ($recipient_user_ids as $record_id) {
        $user_id = get_post_meta($record_id, 'mailpn_rec_to', true);
        if (!empty($user_id) && !in_array($user_id, $unique_user_ids)) {
          $unique_user_ids[] = $user_id;
        }
      }

      // Sort user IDs
      sort($unique_user_ids, SORT_NUMERIC);

      // Get user data for the unique recipients
      $recipients = [];
      if (!empty($unique_user_ids)) {
        $recipients = get_users([
          'include' => $unique_user_ids,
          'fields' => ['ID', 'user_email'],
          'orderby' => 'ID',
          'order' => 'ASC'
        ]);
      }
      ?>
      <select name="mailpn_recipient_filter" aria-label="<?php esc_attr_e( 'Filter by recipient', 'mailpn' ); ?>">
        <option value=""><?php echo esc_html__('All users', 'mailpn'); ?></option>

        <?php foreach ($recipients as $recipient):
          $first_name = get_user_meta($recipient->ID, 'first_name', true);
          $last_name = get_user_meta($recipient->ID, 'last_name', true);
          ?>
          <option value="<?php echo esc_attr($recipient->ID); ?>" <?php echo selected((string) $selected_recipient, (string) $recipient->ID, false); ?>>
            #<?php echo esc_html($recipient->ID); ?>         <?php echo esc_html($first_name); ?>         <?php echo esc_html($last_name); ?>
            (<?php echo esc_html($recipient->user_email); ?>)
          </option>
        <?php endforeach; ?>
      </select>

      <?php
      // Source Plugin Filter (1.0.189) - Only suite plugins that
      // actually appear in the records, plus the unattributed group
      // while records without a recorded origin exist.
      $selected_source = isset($_GET['mailpn_source_filter']) && is_string($_GET['mailpn_source_filter']) ? sanitize_key(wp_unslash($_GET['mailpn_source_filter'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.

      global $wpdb;
      $recorded_sources = $wpdb->get_col(
        "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
        WHERE p.post_type = 'mailpn_rec' AND pm.meta_key = 'mailpn_rec_source' AND pm.meta_value != ''
        ORDER BY pm.meta_value ASC"
      );
      $unattributed_count = (int) $wpdb->get_var(
        "SELECT COUNT(*) FROM {$wpdb->posts} p
        WHERE p.post_type = 'mailpn_rec' AND p.post_status NOT IN ('trash', 'auto-draft')
        AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_source')"
      );

      // Registry order first, then any other recorded source.
      $source_options = [];
      foreach (array_keys(MAILPN_Data::mailpn_source_plugins()) as $source_key) {
        if (in_array($source_key, (array) $recorded_sources, true)) {
          $source_options[] = $source_key;
        }
      }
      foreach ((array) $recorded_sources as $recorded_source) {
        if (!in_array($recorded_source, $source_options, true)) {
          $source_options[] = $recorded_source;
        }
      }
      ?>
      <select name="mailpn_source_filter" aria-label="<?php esc_attr_e('Filter by source plugin', 'mailpn'); ?>">
        <option value=""><?php echo esc_html__('All source plugins', 'mailpn'); ?></option>
        <?php foreach ($source_options as $source_key): ?>
          <option value="<?php echo esc_attr($source_key); ?>" <?php echo selected((string) $selected_source, (string) $source_key, false); ?>>
            <?php echo esc_html(MAILPN_Data::mailpn_source_label($source_key)); ?>
          </option>
        <?php endforeach; ?>
        <?php if ($unattributed_count > 0): ?>
          <option value="__unattributed" <?php echo selected((string) $selected_source, '__unattributed', false); ?>>
            <?php echo esc_html__('Unattributed', 'mailpn'); ?>
          </option>
        <?php endif; ?>
      </select>
      <?php
    }
  }

  public function mailpn_rec_filter_query($query)
  {
    global $pagenow, $typenow;

    if (is_admin() && $pagenow == 'edit.php' && $typenow == 'mailpn_rec') {
      $meta_query = [];

      // Filter by recipient if set and not empty
      if (isset($_GET['mailpn_recipient_filter']) && is_string($_GET['mailpn_recipient_filter']) && $_GET['mailpn_recipient_filter'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.
        $meta_query[] = [
          'key' => 'mailpn_rec_to',
          'value' => sanitize_text_field(wp_unslash($_GET['mailpn_recipient_filter']))
        ];
      }

      // Filter by mail type if set and not empty
      if (isset($_GET['mailpn_type_filter']) && is_string($_GET['mailpn_type_filter']) && $_GET['mailpn_type_filter'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.
        $meta_query[] = [
          'key' => 'mailpn_rec_type',
          'value' => sanitize_text_field(wp_unslash($_GET['mailpn_type_filter']))
        ];
      }

      // Filter by mail template if set and not empty
      if (isset($_GET['mailpn_template_filter']) && is_string($_GET['mailpn_template_filter']) && $_GET['mailpn_template_filter'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.
        $meta_query[] = [
          'key' => 'mailpn_rec_mail_id',
          'value' => sanitize_text_field(wp_unslash($_GET['mailpn_template_filter'])),
          'compare' => '='
        ];
      }

      // Filter by source plugin if set and not empty (1.0.189).
      // "__unattributed" selects the records with no recorded origin.
      if (isset($_GET['mailpn_source_filter']) && is_string($_GET['mailpn_source_filter']) && $_GET['mailpn_source_filter'] !== '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list-table filter; core list form/pagination carry no plugin nonce.
        $mailpn_source_filter = sanitize_key(wp_unslash($_GET['mailpn_source_filter']));
        if ($mailpn_source_filter === '__unattributed') {
          $meta_query[] = [
            'key' => 'mailpn_rec_source',
            'compare' => 'NOT EXISTS'
          ];
        } elseif ($mailpn_source_filter !== '') {
          $meta_query[] = [
            'key' => 'mailpn_rec_source',
            'value' => $mailpn_source_filter,
            'compare' => '='
          ];
        }
      }

      // Apply meta query if we have any filters
      if (!empty($meta_query)) {
        $meta_query['relation'] = 'AND';
        $query->set('meta_query', $meta_query);
      }

      // Debug output removed
    }
  }

  /**
   * One-time attribution of records created before 1.0.189.
   *
   * Runs in batches of 500 records per admin load, walking the
   * records by ID so every record is visited exactly once. The
   * origin is derived only from the mail type the record already
   * carries (suite notification types are "{plugin}_{event}"), so
   * the attribution comes from recorded data, never from a guess:
   * records whose type names no suite plugin keep no source meta
   * and stay in the "Unattributed" group of the Sendings filter.
   */
  public function mailpn_rec_source_backfill()
  {
    // When the type resolver learns a new prefix, the backfill runs
    // once more over the records that still carry no source meta;
    // records already attributed are never visited again.
    $backfill_version = 2;
    if ((int) get_option('mailpn_rec_source_backfill_v', 1) < $backfill_version) {
      // Stamp the new version in the same pass that resets the
      // cursor, so later calls continue the walk instead of
      // resetting it again.
      update_option('mailpn_rec_source_backfill_v', $backfill_version);
      delete_option('mailpn_rec_source_backfill_done');
      delete_option('mailpn_rec_source_backfill_after');
    }
    if (get_option('mailpn_rec_source_backfill_done')) {
      return;
    }

    global $wpdb;
    $after_id = (int) get_option('mailpn_rec_source_backfill_after', 0);
    $record_ids = $wpdb->get_col($wpdb->prepare(
      "SELECT p.ID FROM {$wpdb->posts} p
      WHERE p.post_type = 'mailpn_rec' AND p.ID > %d
      AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = p.ID AND pm.meta_key = 'mailpn_rec_source')
      ORDER BY p.ID ASC LIMIT 500",
      $after_id
    ));

    if (empty($record_ids)) {
      update_option('mailpn_rec_source_backfill_done', 1);
      delete_option('mailpn_rec_source_backfill_after');
      return;
    }

    foreach ($record_ids as $record_id) {
      $source = MAILPN_Data::mailpn_source_from_type(get_post_meta($record_id, 'mailpn_rec_type', true));
      if ($source !== '') {
        update_post_meta($record_id, 'mailpn_rec_source', $source);
      }
    }

    update_option('mailpn_rec_source_backfill_after', (int) end($record_ids));
  }

  /**
   * Get statistics data via AJAX
   */
  public function mailpn_get_statistics_data()
  {
    // Debug log removed

    // Verify nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'mailpn_statistics_nonce')) {
      wp_die('Security check failed');
    }

    if (!current_user_can('manage_options')) {
      wp_send_json_error('Unauthorized', 403);
    }

    // Get current filters
    $filters = [
      'recipient' => isset($_POST['recipient_filter']) && is_string($_POST['recipient_filter']) ? sanitize_text_field(wp_unslash($_POST['recipient_filter'])) : '',
      'type' => isset($_POST['type_filter']) && is_string($_POST['type_filter']) ? sanitize_text_field(wp_unslash($_POST['type_filter'])) : '',
      'template' => isset($_POST['template_filter']) && is_string($_POST['template_filter']) ? sanitize_text_field(wp_unslash($_POST['template_filter'])) : '',
    ];

    // Build query args
    $args = [
      'post_type' => 'mailpn_rec',
      'posts_per_page' => -1,
      'post_status' => 'publish',
    ];

    $meta_query = [];

    if (!empty($filters['recipient'])) {
      $meta_query[] = [
        'key' => 'mailpn_rec_to',
        'value' => $filters['recipient']
      ];
    }

    if (!empty($filters['type'])) {
      $meta_query[] = [
        'key' => 'mailpn_rec_type',
        'value' => $filters['type']
      ];
    }

    if (!empty($filters['template'])) {
      $meta_query[] = [
        'key' => 'mailpn_rec_mail_id',
        'value' => $filters['template'],
        'compare' => '='
      ];
    }

    if (!empty($meta_query)) {
      $meta_query['relation'] = 'AND';
      $args['meta_query'] = $meta_query;
    }

    $query = new WP_Query($args);
    $records = $query->posts;

    

    // Calculate statistics
    $stats = [
      'total_emails' => count($records),
      'opened_emails' => 0,
      'total_clicks' => 0,
      'unique_urls' => [],
      'clicks_by_url' => [],
      'opened_by_date' => [],
      'sent_by_date' => [],
    ];

    foreach ($records as $record) {
      $opened = get_post_meta($record->ID, 'mailpn_rec_opened', true);
      $opened_at = get_post_meta($record->ID, 'mailpn_rec_opened_at', true);
      $clicks = get_post_meta($record->ID, 'mailpn_rec_clicks', true);
      $sent_date = gmdate('Y-m-d', strtotime($record->post_date));

      // Count opened emails
      if ($opened) {
        $stats['opened_emails']++;

        if ($opened_at) {
          $opened_date = gmdate('Y-m-d', strtotime($opened_at));
          if (!isset($stats['opened_by_date'][$opened_date])) {
            $stats['opened_by_date'][$opened_date] = 0;
          }
          $stats['opened_by_date'][$opened_date]++;
        }
      }

      // Count sent emails by date
      if (!isset($stats['sent_by_date'][$sent_date])) {
        $stats['sent_by_date'][$sent_date] = 0;
      }
      $stats['sent_by_date'][$sent_date]++;

      // Process clicks
      if (is_array($clicks) && !empty($clicks)) {
        foreach ($clicks as $click) {
          $stats['total_clicks']++;
          $url = $click['url'];

          if (!in_array($url, $stats['unique_urls'])) {
            $stats['unique_urls'][] = $url;
          }

          if (!isset($stats['clicks_by_url'][$url])) {
            $stats['clicks_by_url'][$url] = 0;
          }
          $stats['clicks_by_url'][$url]++;
        }
      }
    }

    // Calculate open rate
    $stats['open_rate'] = $stats['total_emails'] > 0 ? round(($stats['opened_emails'] / $stats['total_emails']) * 100, 2) : 0;

    // Sort data for charts
    ksort($stats['opened_by_date']);
    ksort($stats['sent_by_date']);
    arsort($stats['clicks_by_url']);

    

    wp_send_json_success($stats);
  }

  /**
   * Add statistics button to the admin page
   */
  public function mailpn_add_statistics_button()
  {
    global $typenow;

    if ($typenow == 'mailpn_rec') {
      ?>
      <div class="mailpn-statistics-button-wrapper mailpn-display-inline-block mailpn-ml-10 mailpn-float-right">
        <button type="button" id="mailpn-statistics-button" class="button">
          
          <?php esc_html_e('View Statistics', 'mailpn'); ?>
        </button>
      </div>

      <!-- Statistics Popup -->
      <div id="mailpn-statistics-popup" class="mailpn-popup mailpn-popup-size-large" role="dialog" aria-modal="true" aria-labelledby="mailpn-statistics-popup-title">
        <div class="mailpn-popup-content">
          <div class="mailpn-p-30">
            <h3 id="mailpn-statistics-popup-title"><?php esc_html_e('Email Statistics', 'mailpn'); ?></h3>

            <div id="mailpn-statistics-content">
              <div class="mailpn-loading">
                <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    }
  }

  /**
   * "View in browser" row action on the Sendings list (1.0.225).
   *
   * Opens the stored final HTML of that exact sending in a new tab,
   * so an admin sees the email exactly as it went out — header,
   * footer, template and substitutions already applied — instead of
   * the raw template shown by the record editor. Records with no
   * stored HTML get no action.
   */
  public function mailpn_rec_row_actions($actions, $post)
  {
    if (!$post instanceof WP_Post || $post->post_type !== 'mailpn_rec') {
      return $actions;
    }

    if (empty(get_post_meta($post->ID, 'mailpn_rec_content_html', true))) {
      return $actions;
    }

    $view_url = wp_nonce_url(
      admin_url('admin.php?action=mailpn_view_sending&rec_id=' . $post->ID),
      'mailpn_view_sending_' . $post->ID
    );

    $view_action = '<a href="' . esc_url($view_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('View in browser', 'mailpn') . '</a>';

    // Right after Edit, where the other record actions live.
    $reordered = [];
    $inserted = false;
    foreach ($actions as $action_key => $action_html) {
      $reordered[$action_key] = $action_html;
      if ($action_key === 'edit' && !$inserted) {
        $reordered['mailpn_view_in_browser'] = $view_action;
        $inserted = true;
      }
    }
    if (!$inserted) {
      $reordered['mailpn_view_in_browser'] = $view_action;
    }

    return $reordered;
  }

  /**
   * Serve the stored final HTML of one sending to an administrator
   * (admin.php?action=mailpn_view_sending&rec_id=ID, 1.0.225).
   *
   * It serves the same snapshot as the public token view
   * (mailpn_rec_content_html, written at send time from the exact
   * message handed to wp_mail), behind a login, a per-record nonce
   * and the record's edit capability. Unlike the public view it never
   * marks the sending as opened — an admin checking how the email
   * looked is not a recipient open — and it also works for records
   * whose public token is missing or past its 90-day expiry.
   */
  public function mailpn_view_sending()
  {
    $rec_id = isset($_GET['rec_id']) ? absint($_GET['rec_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified just below with wp_verify_nonce() before any use.

    if (!$rec_id || !isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'mailpn_view_sending_' . $rec_id)) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Value is only compared by wp_verify_nonce().
      wp_die(esc_html__('Sorry, you are not allowed to access this endpoint.', 'mailpn'), '', ['response' => 403]);
    }

    $post = get_post($rec_id);
    if (!$post || $post->post_type !== 'mailpn_rec') {
      wp_die(esc_html__('Email not found.', 'mailpn'), '', ['response' => 404]);
    }

    if (!current_user_can('edit_post', $rec_id)) {
      wp_die(esc_html__('Sorry, you are not allowed to access this endpoint.', 'mailpn'), '', ['response' => 403]);
    }

    $html = get_post_meta($rec_id, 'mailpn_rec_content_html', true);
    if (empty($html)) {
      wp_die(esc_html__('Email content not available.', 'mailpn'), '', ['response' => 404]);
    }

    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    // Same posture as the public view: the stored email HTML renders
    // (inline styles, remote images and fonts) but scripts, forms,
    // plugins and any navigation it may carry stay blocked.
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src https: http: data:; media-src https: http:; style-src 'unsafe-inline' https: http:; font-src https: http: data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Full HTML email template, same as the public view handler.
    exit;
  }
}