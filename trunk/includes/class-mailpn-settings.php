<?php
/**
 * Settings manager.
 *
 * This class defines plugin settings, both in dashboard or in front-end.
 *
 * @link       padresenlanube.com/
 * @since      1.0.0
 * @package    MAILPN
 * @subpackage MAILPN/includes
 * @author     Padres en la Nube <info@padresenlanube.com>
 */
class MAILPN_Settings {
  /**
   * Enqueue the lazy settings-sections script (settings page only).
   */
  public function mailpn_enqueue_settings_lazy() {
    wp_enqueue_script('mailpn-settings-lazy', MAILPN_URL . 'assets/js/mailpn-settings-lazy.js', ['jquery'], MAILPN_VERSION, true);
    wp_localize_script('mailpn-settings-lazy', 'mailpnSettingsLazy', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('mailpn-admin-nonce'),
      'mode' => 'dispatcher',
      'prefix' => 'mailpn',
      'slug' => 'mailpn',
      'errorMessage' => __('An error has occurred. Please try again in a few minutes.', 'mailpn'),
    ]);
    // Behaviours of the sections that do not ride the generic
    // options form (Segments editor, notification test button).
    wp_enqueue_script('mailpn-settings-sections', MAILPN_URL . 'assets/js/mailpn-settings-sections.js', [], MAILPN_VERSION, true);
    wp_localize_script('mailpn-settings-sections', 'mailpnSettingsSections', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonces' => [
        'segmentCount' => wp_create_nonce('mailpn_segment_count'),
        'segmentGet' => wp_create_nonce('mailpn_segment_get'),
        'segmentSave' => wp_create_nonce('mailpn_segment_save'),
        'segmentDelete' => wp_create_nonce('mailpn_segment_delete'),
        'notificationsTest' => wp_create_nonce('mailpn_notifications_send_test'),
      ],
      'texts' => [
        'newSegment' => __('New segment', 'mailpn'),
        'editSegment' => __('Edit segment', 'mailpn'),
        'createSegment' => __('Create segment', 'mailpn'),
        'saveSegment' => __('Save segment', 'mailpn'),
        'edit' => __('Edit', 'mailpn'),
        'deleteText' => __('Delete', 'mailpn'),
        'confirmDelete' => __('Delete this segment?', 'mailpn'),
        'savedText' => __('Segment saved.', 'mailpn'),
        'deletedText' => __('Segment deleted. Campaigns pointing to it will reach nobody until you pick another destination.', 'mailpn'),
        'errorText' => __('An error has occurred. Please try again in a few minutes.', 'mailpn'),
      ],
    ]);
  }

  public function mailpn_get_options() {
    $mailpn_options['mailpn_section_contents_start'] = [
      'id' => 'mailpn_section_contents_start',
      'section' => 'start',
      'label' => __('Email contents', 'mailpn'),
      'description' => __('This options section sets information that the email will be showing.', 'mailpn'),
    ];
      $mailpn_options['mailpn_from_name'] = [
        'id' => 'mailpn_from_name',
        'class' => 'mailpn-input mailpn-vertical-align-top mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('From name', 'mailpn'),
        'placeholder' => get_bloginfo('name'),
        'default' => get_bloginfo('name'),
        'description' => __('This option sets the sender name that will appear in the emails that the system sends. Defaults to your site name.', 'mailpn'),
      ];
      $mailpn_options['mailpn_from_email'] = [
        'id' => 'mailpn_from_email',
        'class' => 'mailpn-input mailpn-vertical-align-top mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'email',
        'label' => __('From email address', 'mailpn'),
        'placeholder' => get_option('admin_email'),
        'default' => get_option('admin_email'),
        'description' => __('This option sets the sender email that will appear in the emails that the system sends. Defaults to your site admin email.', 'mailpn'),
      ];
      $mailpn_options['mailpn_image_header'] = [
        'id' => 'mailpn_image_header',
        'class' => 'mailpn-input mailpn-vertical-align-top mailpn-width-100-percent',
        'input' => 'image',
        'label' => 'Email header image',
        'placeholder' => 'Email header image',
      ];
      $mailpn_options['mailpn_image_footer'] = [
        'id' => 'mailpn_image_footer',
        'class' => 'mailpn-input mailpn-vertical-align-top mailpn-width-100-percent',
        'input' => 'image',
        'label' => 'Email footer image',
        'placeholder' => 'Email footer image',
      ];
      $mailpn_options['mailpn_legal_name'] = [
        'id' => 'mailpn_legal_name',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('Legal name', 'mailpn'),
        'label' => __('Enterprise legal name', 'mailpn'),
        'placeholder' => __('Enterprise legal name', 'mailpn'),
      ];
      $mailpn_options['mailpn_legal_address'] = [
        'id' => 'mailpn_legal_address',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('Email legal address', 'mailpn'),
        'placeholder' => __('Email legal address', 'mailpn'),
      ];
      $mailpn_options['mailpn_footer_reason'] = [
        'id' => 'mailpn_footer_reason',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('Custom reasons to receive email block', 'mailpn'),
        'placeholder' => __('Custom reasons to receive email block', 'mailpn'),
      ];
    $mailpn_options['mailpn_section_contents_end'] = [
      'section' => 'end',
    ];

    $mailpn_options['mailpn_section_design_start'] = [
      'id' => 'mailpn_section_design_start',
      'section' => 'start',
      'label' => __('Email Design', 'mailpn'),
      'description' => __('Customize the appearance of your emails including fonts, colors, and formats.', 'mailpn'),
    ];
      $mailpn_options['mailpn_subsection_preview_start'] = [
        'section' => 'start',
        'label' => __('Live Preview', 'mailpn'),
        'class' => 'mailpn-design-preview-section',
      ];
      $mailpn_options['mailpn_design_preset_info'] = [
        'id' => 'mailpn_design_preset_info',
        'class' => 'mailpn-width-100-percent',
        'input' => 'html',
        'html_content' => '<div class="mailpn-info-box-blue"><i class="material-icons-outlined">info</i> ' . __('Default values are already optimized for good readability on both desktop and mobile devices.', 'mailpn') . '</div>',
      ];
      $mailpn_options['mailpn_design_preview'] = [
        'id' => 'mailpn_design_preview',
        'class' => 'mailpn-width-100-percent',
        'input' => 'html',
        'html_content' => '
          <div class="mailpn-design-preview-wrapper">
            <div class="mailpn-preview-mode-buttons">
              <button type="button" id="mailpn-preview-desktop" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-preview-mode-btn active">
                
                ' . __('Desktop', 'mailpn') . '
              </button>
              <button type="button" id="mailpn-preview-mobile" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-preview-mode-btn">
                
                ' . __('Mobile', 'mailpn') . '
              </button>
            </div>
            <div id="mailpn-device-frame" class="mailpn-device-frame mailpn-device-desktop">
              <div class="mailpn-device-topbar">
                <span class="mailpn-device-dot"></span>
                <span class="mailpn-device-dot"></span>
                <span class="mailpn-device-dot"></span>
              </div>
              <div class="mailpn-device-screen">
                <div id="mailpn-design-preview-content" class="mailpn-preview-content">
                  <h1 id="preview-h1" class="mailpn-preview-h1">Main Heading (H1)</h1>
                  <h2 id="preview-h2" class="mailpn-preview-h2">Secondary Heading (H2)</h2>
                  <h3 id="preview-h3" class="mailpn-preview-h3">Tertiary Heading (H3)</h3>
                  <p id="preview-paragraph" class="mailpn-preview-p">
                    This is a <strong>sample paragraph</strong> showing how your email text will look with the selected settings.
                    You can customize the <em>font, sizes, colors</em> and spacing to match your brand.
                  </p>
                  <p id="preview-paragraph-2" class="mailpn-preview-p">
                    Changes are reflected in <a href="#" class="mailpn-preview-link">real time</a> as you adjust the options.
                  </p>
                  <ul id="preview-list" class="mailpn-preview-list">
                    <li>List item 1</li>
                    <li>List item 2</li>
                    <li>List item 3</li>
                  </ul>
                  <div class="mailpn-preview-button-wrapper">
                    <a id="preview-button" href="#" class="mailpn-preview-button">
                      Sample Button
                    </a>
                  </div>
                  <div id="preview-footer" class="mailpn-preview-footer">
                    <small>Sample footer text</small>
                  </div>
                </div>
              </div>
            </div>
          </div>
        ',
      ];
      $mailpn_options['mailpn_subsection_preview_end'] = [
        'section' => 'end',
      ];
      $mailpn_options['mailpn_subsection_typography_start'] = [
        'section' => 'start',
        'label' => __('Typography', 'mailpn'),
      ];
      $mailpn_options['mailpn_font_family'] = [
        'id' => 'mailpn_font_family',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'label' => __('Email Font Family', 'mailpn'),
        'description' => __('Select the font family for email content.', 'mailpn'),
        'options' => [
          'Arial, sans-serif' => 'Arial',
          'Helvetica, sans-serif' => 'Helvetica',
          'Georgia, serif' => 'Georgia',
          'Times New Roman, serif' => 'Times New Roman',
          'Courier New, monospace' => 'Courier New',
          'Verdana, sans-serif' => 'Verdana',
          'Trebuchet MS, sans-serif' => 'Trebuchet MS',
          '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif' => 'System Default',
        ],
        'default' => 'Arial, sans-serif',
      ];
      $mailpn_options['mailpn_max_width'] = [
        'id' => 'mailpn_max_width',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'number',
        'label' => __('Email max width (px)', 'mailpn'),
        'description' => __('Maximum width for the email on large screens. The email will be responsive and adapt to smaller screens. Default: 700', 'mailpn'),
        'placeholder' => '700',
        'default' => '700',
      ];
      $mailpn_options['mailpn_font_size_desktop'] = [
        'id' => 'mailpn_font_size_desktop',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('Desktop Font Size (px)', 'mailpn'),
        'description' => __('Base font size for desktop email viewing. Default: 14px', 'mailpn'),
        'placeholder' => '14',
        'default' => '14',
        'min' => '8',
        'max' => '24',
        'step' => '1',
      ];
      $mailpn_options['mailpn_font_size_mobile'] = [
        'id' => 'mailpn_font_size_mobile',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('Mobile Font Size (px)', 'mailpn'),
        'description' => __('Base font size for mobile email viewing (screens under 600px). Default: 14px', 'mailpn'),
        'placeholder' => '14',
        'default' => '14',
        'min' => '8',
        'max' => '24',
        'step' => '1',
      ];
      $mailpn_options['mailpn_heading_size_h1'] = [
        'id' => 'mailpn_heading_size_h1',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('H1 Heading Size (px)', 'mailpn'),
        'description' => __('Font size for H1 headings. Default: 22px', 'mailpn'),
        'placeholder' => '22',
        'default' => '22',
        'min' => '10',
        'max' => '48',
        'step' => '1',
      ];
      $mailpn_options['mailpn_heading_size_h2'] = [
        'id' => 'mailpn_heading_size_h2',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('H2 Heading Size (px)', 'mailpn'),
        'description' => __('Font size for H2 headings. Default: 18px', 'mailpn'),
        'placeholder' => '18',
        'default' => '18',
        'min' => '10',
        'max' => '40',
        'step' => '1',
      ];
      $mailpn_options['mailpn_heading_size_h3'] = [
        'id' => 'mailpn_heading_size_h3',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('H3 Heading Size (px)', 'mailpn'),
        'description' => __('Font size for H3 headings. Default: 16px', 'mailpn'),
        'placeholder' => '16',
        'default' => '16',
        'min' => '10',
        'max' => '36',
        'step' => '1',
      ];
      $mailpn_options['mailpn_line_height'] = [
        'id' => 'mailpn_line_height',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'text',
        'label' => __('Line Height', 'mailpn'),
        'description' => __('Line height for email content. Use decimals like 1.4 or percentages like 140%. Default: 1.4', 'mailpn'),
        'placeholder' => '1.4',
        'default' => '1.4',
      ];
      $mailpn_options['mailpn_subsection_typography_end'] = [
        'section' => 'end',
      ];
      $mailpn_options['mailpn_subsection_colors_start'] = [
        'section' => 'start',
        'label' => __('Colors', 'mailpn'),
      ];
      $mailpn_options['mailpn_background_color'] = [
        'id' => 'mailpn_background_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Email Background Color', 'mailpn'),
        'description' => __('Background color for the email content. Default: #ffffff (white)', 'mailpn'),
        'placeholder' => '#ffffff',
        'default' => '#ffffff',
      ];
      $mailpn_options['mailpn_text_color'] = [
        'id' => 'mailpn_text_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Text Color', 'mailpn'),
        'description' => __('Default text color for email content. Default: #333333', 'mailpn'),
        'placeholder' => '#333333',
        'default' => '#333333',
      ];
      $mailpn_options['mailpn_links_color'] = [
        'id' => 'mailpn_links_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Link Color', 'mailpn'),
        'description' => __('Color for links in emails. Default: #2271b1', 'mailpn'),
        'placeholder' => '#2271b1',
        'default' => '#2271b1',
      ];
      $mailpn_options['mailpn_button_bg_color'] = [
        'id' => 'mailpn_button_bg_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Button Background Color', 'mailpn'),
        'description' => __('Background color for buttons in emails. Default: #2271b1', 'mailpn'),
        'placeholder' => '#2271b1',
        'default' => '#2271b1',
      ];
      $mailpn_options['mailpn_button_text_color'] = [
        'id' => 'mailpn_button_text_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Button Text Color', 'mailpn'),
        'description' => __('Text color for buttons in emails. Default: #ffffff (white)', 'mailpn'),
        'placeholder' => '#ffffff',
        'default' => '#ffffff',
      ];
      $mailpn_options['mailpn_button_border_radius'] = [
        'id' => 'mailpn_button_border_radius',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'range',
        'label' => __('Button Border Radius (px)', 'mailpn'),
        'description' => __('Border radius for buttons. 0 = square, higher values = more rounded. Default: 4px', 'mailpn'),
        'placeholder' => '4',
        'default' => '4',
        'min' => '0',
        'max' => '50',
        'step' => '1',
      ];
      $mailpn_options['mailpn_subsection_colors_end'] = [
        'section' => 'end',
      ];
      $mailpn_options['mailpn_subsection_sections_start'] = [
        'section' => 'start',
        'label' => __('Header & Footer', 'mailpn'),
      ];
      $mailpn_options['mailpn_header_bg_color'] = [
        'id' => 'mailpn_header_bg_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Header Background Color', 'mailpn'),
        'description' => __('Background color for email header section. Default: #ffffff (white)', 'mailpn'),
        'placeholder' => '#ffffff',
        'default' => '#ffffff',
      ];
      $mailpn_options['mailpn_footer_bg_color'] = [
        'id' => 'mailpn_footer_bg_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Footer Background Color', 'mailpn'),
        'description' => __('Background color for email footer section. Default: #ffffff (white)', 'mailpn'),
        'placeholder' => '#ffffff',
        'default' => '#ffffff',
      ];
      $mailpn_options['mailpn_footer_text_color'] = [
        'id' => 'mailpn_footer_text_color',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'color',
        'label' => __('Footer Text Color', 'mailpn'),
        'description' => __('Text color for email footer. Default: #6c757d', 'mailpn'),
        'placeholder' => '#6c757d',
        'default' => '#6c757d',
      ];
      $mailpn_options['mailpn_subsection_sections_end'] = [
        'section' => 'end',
      ];
    $mailpn_options['mailpn_section_design_end'] = [
      'section' => 'end',
    ];

    $mailpn_options['mailpn_section_mechanics_start'] = [
      'section' => 'start',
      'label' => __('Email mechanics', 'mailpn'),
      'description' => __('Set the way in which the emails will be sent.', 'mailpn'),
    ];
      $mailpn_options['mailpn_sent_every_ten_minutes'] = [
        'id' => 'mailpn_sent_every_ten_minutes',
        'class' => 'mailpn-input mailpn-width-100-percent mailpn-rate-limit-input',
        'input' => 'input',
        'type' => 'number',
        'label' => __('Emails sent every ten minutes', 'mailpn'),
        'description' => __('Set the number of emails that the system will send every 10 minutes. Default emails sent will be 5.', 'mailpn'),
      ];
      $mailpn_options['mailpn_calculated_daily_rate'] = [
        'id' => 'mailpn_calculated_daily_rate',
        'class' => 'mailpn-width-100-percent',
        'input' => 'html',
        'html_content' => self::mailpn_get_daily_rate_calculation_html(),
      ];
      $mailpn_options['mailpn_sent_every_day'] = [
        'id' => 'mailpn_sent_every_day',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'number',
        'label' => __('Maximum emails sent per day', 'mailpn'),
        'description' => __('Set the maximum number of emails that can be sent per day. Check your mail server settings and the system will automatically be adjusted to this number. Default is 500.', 'mailpn'),
        'default' => '500',
      ];
      $mailpn_options['mailpn_new_user_notifications'] = [
        'id' => 'mailpn_new_user_notifications',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('New users active notifications', 'mailpn'),
        'description' => __('If you turn on this options the system will activate users notifications automatically on new accounts creation. It implieas that contacts will receive platform communications from the their user creation. Please, take into account to add this feature in your policies pages.', 'mailpn'),
      ];
      $mailpn_options['mailpn_open_tracking'] = [
        'id' => 'mailpn_open_tracking',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Enable open tracking', 'mailpn'),
        'description' => __('Track when recipients open emails using a tracking pixel. Warning: Uses inline JavaScript which may affect spam score. Disable if you prioritize deliverability over tracking.', 'mailpn'),
      ];
      $mailpn_options['mailpn_click_tracking'] = [
        'id' => 'mailpn_click_tracking',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Enable click tracking', 'mailpn'),
        'description' => __('Track clicks on links in emails to gather statistics about user engagement.', 'mailpn'),
      ];
      $mailpn_options['mailpn_password_new'] = [
        'id' => 'mailpn_password_new',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('New user creation welcome email', 'mailpn'),
        'description' => __('Send a New user creation welcome email instead of the WP template.', 'mailpn'),
      ];
        $mailpn_options['mailpn_password_new_before'] = [
          'id' => 'mailpn_password_new_before',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'editor',
          'parent' => 'mailpn_password_new',
          'parent_option' => 'on',
          'label' => __('Email contents before password creation link', 'mailpn'),
          'description' => __('If you complete this field the contents before the password creation link of the email will be customized with your information.', 'mailpn'),
        ];
        $mailpn_options['mailpn_password_new_after'] = [
          'id' => 'mailpn_password_new_after',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'editor',
          'parent' => 'mailpn_password_new',
          'parent_option' => 'on',
          'label' => __('Email contents after password creation link', 'mailpn'),
          'description' => __('If you complete this field the contents after the password creation link of the email will be customized with your information.', 'mailpn'),
        ];
      $mailpn_options['mailpn_password_retrieve'] = [
        'id' => 'mailpn_password_retrieve',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Custom Password reset email', 'mailpn'),
        'placeholder' => __('Custom Password reset email', 'mailpn'),
        'description' => __('Send a custom Password reset email instead of the WP template.', 'mailpn'),
      ];
        $mailpn_options['mailpn_password_retrieve_before'] = [
          'id' => 'mailpn_password_retrieve_before',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'editor',
          'parent' => 'mailpn_password_retrieve',
          'parent_option' => 'on',
          'label' => __('Email contents before reset password link', 'mailpn'),
          'description' => __('If you complete this field the contents before the reset password link of the email will be customized with your information.', 'mailpn'),
        ];
        $mailpn_options['mailpn_password_retrieve_after'] = [
          'id' => 'mailpn_password_retrieve_after',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'editor',
          'parent' => 'mailpn_password_retrieve',
          'parent_option' => 'on',
          'label' => __('Email contents after reset password link', 'mailpn'),
          'description' => __('If you complete this field the contents after the reset password link of the email will be customized with your information.', 'mailpn'),
        ];
      $mailpn_options['mailpn_wp_emails_wrapper'] = [
        'id' => 'mailpn_wp_emails_wrapper',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Format all WordPress emails', 'mailpn'),
        'description' => __('Automatically wrap all WordPress core emails (password change, email change, admin notifications, etc.) with the MailPN email template. Adds header/footer, makes links clickable, removes [Site Name] from subjects, and logs all sends.', 'mailpn'),
      ];
      // Only show WooCommerce option if WooCommerce is installed
      if (class_exists('WooCommerce')) {
        $mailpn_options['mailpn_wc_emails_wrapper'] = [
          'id' => 'mailpn_wc_emails_wrapper',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'label' => __('Format all WooCommerce emails', 'mailpn'),
          'description' => __('Automatically wrap all WooCommerce emails (order confirmations, shipping notifications, etc.) with the MailPN email template. Requires WooCommerce plugin to be active. Adds header/footer, applies custom styling, and logs all sends.', 'mailpn'),
        ];
      }
      $mailpn_options['mailpn_exception_emails'] = [
        'id' => 'mailpn_exception_emails',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Exception emails', 'mailpn'),
        'placeholder' => __('Exception emails', 'mailpn'),
        'description' => __('Set the email addresses or domains that will be excluded from the email sending.', 'mailpn'),
      ];
        $mailpn_domain = str_replace(['www.', 'http://', 'https://'], '', get_bloginfo('url'));

        $mailpn_options['mailpn_exception_emails_domains'] = [
          'id' => 'mailpn_exception_emails_domains',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'parent' => 'this mailpn_exception_emails',
          'parent_option' => 'on',
          'label' => __('Exception emails domains', 'mailpn'),
          'placeholder' => __('Exception emails domains', 'mailpn'),
          'description' => __('You can set complete domains that will be excluded from the email sending.', 'mailpn'),
        ];
          $mailpn_options['mailpn_exception_emails_domains_list'] = [
            'id' => 'mailpn_exception_emails_domains_list',
            'class' => 'mailpn-input mailpn-width-100-percent',
            'input' => 'html_multi',
            'multi_array' => ['address', ],
            'parent' => 'mailpn_exception_emails_domains',
            'parent_option' => 'on',
            'label' => __('Exception emails domains list', 'mailpn'),
            'placeholder' => __('Exception emails domains list', 'mailpn'),
            'description' => __('Set the domains that will be excluded from the email sending. You can set the domains separated by commas.', 'mailpn'),
            'html_multi_fields' => [
              $mailpn_exception_emails_domain = [
                'id' => 'mailpn_exception_emails_domain',
                'class' => 'mailpn-input mailpn-width-100-percent',
                'input' => 'input',
                'type' => 'text',
                'multiple' => true,
                /* translators: %s: Site domain name */
                'label' => esc_html(sprintf(__('Domain (for example: @%s)', 'mailpn'), $mailpn_domain)),
                /* translators: %s: Site domain name */
                'placeholder' => esc_html(sprintf(__('@%s', 'mailpn'), $mailpn_domain)),
              ],
            ]
          ];
          $mailpn_options['mailpn_exception_emails_domains_whitelist'] = [
            'id' => 'mailpn_exception_emails_domains_whitelist',
            'class' => 'mailpn-input mailpn-width-100-percent',
            'input' => 'input',
            'type' => 'checkbox',
            'parent' => 'this mailpn_exception_emails_domains',
            'parent_option' => 'on',
            'label' => __('Whitelist addresses from excluded domains', 'mailpn'),
            'placeholder' => __('Whitelist addresses from excluded domains', 'mailpn'),
            'description' => __('Allow specific email addresses to receive emails even if their domain is excluded.', 'mailpn'),
          ];
            $mailpn_options['mailpn_exception_emails_domains_whitelist_list'] = [
              'id' => 'mailpn_exception_emails_domains_whitelist_list',
              'class' => 'mailpn-input mailpn-width-100-percent',
              'input' => 'html_multi',
              'multi_array' => ['address', ],
              'parent' => 'mailpn_exception_emails_domains_whitelist',
              'parent_option' => 'on',
              'label' => __('Whitelisted email addresses', 'mailpn'),
              'placeholder' => __('Whitelisted email addresses', 'mailpn'),
              'description' => __('Set the email addresses that will be allowed to receive emails even if their domain is excluded.', 'mailpn'),
              'html_multi_fields' => [
                $mailpn_exception_emails_domains_whitelist_address = [
                  'id' => 'mailpn_exception_emails_domains_whitelist_address',
                  'class' => 'mailpn-input mailpn-width-100-percent',
                  'input' => 'input',
                  'type' => 'text',
                  'multiple' => true,
                  /* translators: %s: Site domain name */
                  'label' => esc_html(sprintf(__('Address (for example: comercial@%s)', 'mailpn'), $mailpn_domain)),
                  /* translators: %s: Site domain name */
                  'placeholder' => esc_html(sprintf(__('comercial@%s', 'mailpn'), $mailpn_domain)),
                ],
              ]
            ];
        $mailpn_options['mailpn_exception_emails_addresses'] = [
          'id' => 'mailpn_exception_emails_addresses',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'parent' => 'this mailpn_exception_emails',
          'parent_option' => 'on',
          'label' => __('Exception emails addresses', 'mailpn'),
          'placeholder' => __('Exception emails addresses', 'mailpn'),
          'description' => __('You can set the addresses that will be excluded from the email sending.', 'mailpn'),
        ];
          $mailpn_options['mailpn_exception_emails_addresses_list'] = [
            'id' => 'mailpn_exception_emails_addresses_list',
            'class' => 'mailpn-input mailpn-width-100-percent',
            'input' => 'html_multi',
            'multi_array' => ['address', ],
            'parent' => 'mailpn_exception_emails_addresses',
            'parent_option' => 'on',
            'label' => __('Exception emails addresses list', 'mailpn'),
            'placeholder' => __('Exception emails addresses list', 'mailpn'),
            'description' => __('Set the addresses that will be excluded from the email sending. You can set the addresses separated by commas.', 'mailpn'),
            'html_multi_fields' => [
              $mailpn_exception_emails_address = [
                'id' => 'mailpn_exception_emails_address',
                'class' => 'mailpn-input mailpn-width-100-percent',
                'input' => 'input',
                'type' => 'text',
                'multiple' => 'true',
                'parent' => 'mailpn_exception_emails_addresses_list',
                /* translators: %s: Site domain name */
                'label' => esc_html(sprintf(__('Address (for example: info@%s)', 'mailpn'), $mailpn_domain)),
                /* translators: %s: Site domain name */
                'placeholder' => esc_html(sprintf(__('info@%s', 'mailpn'), $mailpn_domain)),
              ],
            ]
          ];
        $mailpn_options['mailpn_errors_to_admin'] = [
          'id' => 'mailpn_errors_to_admin',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'label' => __('Send errors to admin account', 'mailpn'),
          'description' => __('Send an email to the administrator account whenever an error is produced on sending. It can reduce dramatically the number of emails sent to the users.', 'mailpn'),
        ];
        $mailpn_options['mailpn_consecutive_errors_limit'] = [
          'id' => 'mailpn_consecutive_errors_limit',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'number',
          'label' => __('Consecutive errors limit', 'mailpn'),
          'description' => __('Set the maximum number of consecutive errors allowed before stopping the sending process. When this limit is reached, the queue will be paused and an email will be sent to the administrator. Default: 10, Minimum: 1.', 'mailpn'),
          'default' => '10',
        ];
  $mailpn_options['mailpn_auto_delete_records'] = [
      'id' => 'mailpn_auto_delete_records',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Auto-delete old mail records', 'mailpn'),
      'description' => __('Automatically delete mail records older than the specified number of days to save database space.', 'mailpn'),
    ];
    $mailpn_options['mailpn_auto_delete_records_days'] = [
      'id' => 'mailpn_auto_delete_records_days',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'mailpn_auto_delete_records',
      'parent_option' => 'on',
      'label' => __('Days to keep mail records', 'mailpn'),
      'description' => __('Mail records older than this number of days will be permanently deleted. Minimum: 30 days.', 'mailpn'),
      'default' => '365',
    ];
    $mailpn_options['mailpn_subsection_scanner_start'] = [
      'section' => 'start',
      'label' => __('Plugin Email Scanner', 'mailpn'),
      'description' => __('Scan all active plugins for wp_mail() calls to identify which plugins send emails.', 'mailpn'),
    ];

      $mailpn_options['mailpn_email_scanner'] = [
        'id' => 'mailpn_email_scanner',
        'input' => 'email_scanner',
      ];

    $mailpn_options['mailpn_subsection_scanner_end'] = [
      'section' => 'end',
    ];

  $mailpn_options['mailpn_section_mechanics_end'] = [
      'section' => 'end',
    ];

    // SMTP Configuration Section
    $mailpn_options['mailpn_section_smtp_start'] = [
      'id' => 'mailpn_section_smtp_start',
      'section' => 'start',
      'label' => __('SMTP Configuration', 'mailpn'),
      'description' => __('Configure your SMTP server settings for sending emails. To set up SMTP: 1) Enable SMTP by checking the "Enable SMTP" checkbox, 2) Enter your SMTP Host (e.g., smtp.gmail.com for Gmail, smtp.mail.yahoo.com for Yahoo), 3) Set the SMTP Port (commonly 587 for TLS or 465 for SSL), 4) Select the Security type (TLS, SSL, or None), 5) If your server requires authentication, enable "SMTP Authentication" and enter your Username and Password (for Gmail, you must use an App Password, not your regular password), 6) Optionally set the From Email and From Name that will appear as the sender. After configuration, test your settings by sending a test email.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_enabled'] = [
      'id' => 'mailpn_smtp_enabled',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Enable SMTP', 'mailpn'),
      'description' => __('Enable SMTP for sending emails instead of using the default mail() function.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_host'] = [
      'id' => 'mailpn_smtp_host',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('SMTP Host', 'mailpn'),
      'placeholder' => 'smtp.example.com',
      'description' => __('The hostname of your SMTP server.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_port'] = [
      'id' => 'mailpn_smtp_port',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('SMTP Port', 'mailpn'),
      'placeholder' => '587',
      'description' => __('The port number of your SMTP server. Common ports: 587 (TLS), 465 (SSL).', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_secure'] = [
      'id' => 'mailpn_smtp_secure',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'options' => [
        'none' => __('None', 'mailpn'),
        'ssl' => __('SSL', 'mailpn'),
        'tls' => __('TLS', 'mailpn'),
      ],
      'label' => __('SMTP Security', 'mailpn'),
      'description' => __('The security type for your SMTP connection.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_auth'] = [
      'id' => 'mailpn_smtp_auth',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('SMTP Authentication', 'mailpn'),
      'description' => __('Enable if your SMTP server requires authentication.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_username'] = [
      'id' => 'mailpn_smtp_username',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'mailpn_smtp_auth',
      'parent_option' => 'on',
      'label' => __('SMTP Username', 'mailpn'),
      'placeholder' => __('your@email.com', 'mailpn'),
      'description' => __('Your SMTP username or email address.', 'mailpn'),
      'autocomplete' => 'off',
    ];

    $mailpn_options['mailpn_smtp_password'] = [
      'id' => 'mailpn_smtp_password',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'password',
      'parent' => 'mailpn_smtp_auth',
      'parent_option' => 'on',
      'label' => __('SMTP Password', 'mailpn'),
      'placeholder' => '••••••••',
      'description' => __('Your SMTP password or app password. For Gmail, you MUST use an App Password (not your regular password). To create an App Password: 1) Enable 2-Factor Authentication on your Google Account, 2) Go to Security → App passwords, 3) Generate a password for "Mail".', 'mailpn'),
      'autocomplete' => 'off',
    ];

    $mailpn_options['mailpn_smtp_from_email'] = [
      'id' => 'mailpn_smtp_from_email',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'email',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('From Email (SMTP)', 'mailpn'),
      'placeholder' => __('your@email.com', 'mailpn'),
      'description' => __('The email address that will be used as the sender when using SMTP.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_from_name'] = [
      'id' => 'mailpn_smtp_from_name',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('From Name (SMTP)', 'mailpn'),
      'placeholder' => 'Your Name',
      'description' => __('The name that will be used as the sender when using SMTP.', 'mailpn'),
    ];

    $mailpn_options['mailpn_smtp_wp_native_emails'] = [
      'id' => 'mailpn_smtp_wp_native_emails',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'mailpn_smtp_enabled',
      'parent_option' => 'on',
      'label' => __('Use SMTP for native WordPress emails', 'mailpn'),
      'description' => __('When enabled, all native WordPress emails (password recovery, new user notification, comment notifications, admin notifications, etc.) will be sent via your SMTP server instead of the default PHP mail(). Requires SMTP to be enabled and configured above.', 'mailpn'),
    ];

    $mailpn_options['mailpn_section_smtp_end'] = [
      'section' => 'end',
    ];

    // Email Security & Deliverability Section
    $mailpn_options['mailpn_section_deliverability_start'] = [
      'section' => 'start',
      'label' => __('Email Security & Deliverability', 'mailpn'),
      'description' => __('Analyze your email configuration to ensure maximum deliverability and avoid spam filters. This tool checks DNS records (SPF, DKIM, DMARC), blacklists, and email content.', 'mailpn'),
    ];

      // Subsection: Deliverability Analysis
      $mailpn_options['mailpn_subsection_deliverability_analysis_start'] = [
        'section' => 'start',
        'label' => __('Deliverability Analysis', 'mailpn'),
        'description' => __('Automatically checks your email configuration including DNS records (SPF, DKIM, DMARC, MX), SMTP settings, and sender configuration. Provides a deliverability score (0-100) and specific recommendations for improving email delivery and avoiding spam filters.', 'mailpn'),
      ];

        $mailpn_options['mailpn_deliverability_checker'] = [
          'id' => 'mailpn_deliverability_checker',
          'input' => 'deliverability_checker',
        ];

      $mailpn_options['mailpn_subsection_deliverability_analysis_end'] = [
        'section' => 'end',
      ];

      // Subsection: Scheduled Spam Scan (1.0.241)
      $mailpn_options['mailpn_subsection_spam_scan_start'] = [
        'section' => 'start',
        'label' => __('Spam Scan (Scheduled)', 'mailpn'),
        'description' => __('Periodically scans the signals that send your email to spam: public blocklists (your sending IPs and your sender domain), SPF, DKIM and DMARC records, and MailPN\'s own bounce and complaint rates from the last 30 days. Each scan is saved in the persistent history below with its date, result and full detail. If a scan finds a new problem, the site administrator is emailed once; a problem that keeps failing is not re-alerted, and its resolution is emailed too.', 'mailpn'),
      ];

        $mailpn_options['mailpn_spam_scan_enabled'] = [
          'id' => 'mailpn_spam_scan_enabled',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'parent' => 'this',
          'default' => 'on',
          'label' => __('Enable scheduled spam scan', 'mailpn'),
          'description' => __('On by default. When disabled, no scan is scheduled and "Run now" below is the only way to scan.', 'mailpn'),
        ];

        $mailpn_options['mailpn_spam_scan_frequency'] = [
          'id' => 'mailpn_spam_scan_frequency',
          'class' => 'mailpn-select mailpn-width-100-percent',
          'input' => 'select',
          'parent' => 'mailpn_spam_scan_enabled',
          'parent_option' => 'on',
          'options' => [
            'daily' => __('Daily', 'mailpn'),
            'weekly' => __('Weekly', 'mailpn'),
            'monthly' => __('Monthly', 'mailpn'),
            'manual' => __('Manual only', 'mailpn'),
          ],
          'default' => 'weekly',
          'label' => __('Scan frequency', 'mailpn'),
          'description' => __('How often the scan runs on its own. Weekly by default. Saving re-schedules the scan to the new frequency.', 'mailpn'),
        ];

        $mailpn_options['mailpn_spam_scan_panel'] = [
          'id' => 'mailpn_spam_scan_panel',
          'input' => 'spam_scan',
        ];

      $mailpn_options['mailpn_subsection_spam_scan_end'] = [
        'section' => 'end',
      ];

      // Subsection: Email Audit (1.0.242)
      $mailpn_options['mailpn_subsection_mail_audit_start'] = [
        'section' => 'start',
        'label' => __('Email Audit', 'mailpn'),
        'description' => __('A structured review of the whole email setup: sender identity and Reply-To, SMTP transport and authentication, SPF, DKIM and DMARC records, queue limits and pace, tracking defaults, and the sending health of the last 30 days. Every audit is saved in a persistent history with its full detail and a 0-100 score, and the panel compares the latest audit with the previous one (new, resolved and persistent findings). History is kept for at least a year and at least the last 200 runs of each review type.', 'mailpn'),
      ];

        $mailpn_options['mailpn_mail_audit_enabled'] = [
          'id' => 'mailpn_mail_audit_enabled',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'parent' => 'this',
          'default' => '',
          'label' => __('Enable scheduled email audit', 'mailpn'),
          'description' => __('Off by default. When enabled, the audit also runs on the frequency below; "Run audit" under it works at any time, scheduled or not.', 'mailpn'),
        ];

        $mailpn_options['mailpn_mail_audit_frequency'] = [
          'id' => 'mailpn_mail_audit_frequency',
          'class' => 'mailpn-select mailpn-width-100-percent',
          'input' => 'select',
          'parent' => 'mailpn_mail_audit_enabled',
          'parent_option' => 'on',
          'options' => [
            'daily' => __('Daily', 'mailpn'),
            'weekly' => __('Weekly', 'mailpn'),
            'monthly' => __('Monthly', 'mailpn'),
            'manual' => __('Manual only', 'mailpn'),
          ],
          'default' => 'weekly',
          'label' => __('Audit frequency', 'mailpn'),
          'description' => __('How often the audit runs on its own when scheduled audits are enabled. Weekly by default. Saving re-schedules the audit to the new frequency.', 'mailpn'),
        ];

        $mailpn_options['mailpn_mail_audit_panel'] = [
          'id' => 'mailpn_mail_audit_panel',
          'input' => 'mail_audit',
        ];

      $mailpn_options['mailpn_subsection_mail_audit_end'] = [
        'section' => 'end',
      ];

      // Subsection: Automatic Bounce Processing (1.0.248)
      $mailpn_options['mailpn_subsection_bounce_processing_start'] = [
        'section' => 'start',
        'label' => __('Bounce Processing (Automatic)', 'mailpn'),
        'description' => __('Most bounces never appear at send time: the receiving server accepts the email and sends a delivery notification (DSN) back to the sender mailbox afterwards. MailPN can read that mailbox over IMAP on a schedule, classify every notification (hard bounces 5.x.x, soft bounces 4.x.x), feed the suppression list with it — hard bounces are suppressed at once, soft bounces at the third strike — and log every bounce so the bounce rate shows in the campaign analytics and in the Email Audit above. Processed notifications are only marked as read, never deleted, and normal mail in the mailbox is left untouched. Until the mailbox below is fully configured, the scheduled processing stays inert.', 'mailpn'),
      ];

        $mailpn_options['mailpn_bounce_enabled'] = [
          'id' => 'mailpn_bounce_enabled',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'checkbox',
          'parent' => 'this',
          'default' => 'on',
          'label' => __('Enable automatic bounce processing', 'mailpn'),
          'description' => __('On by default. When disabled, no processing is scheduled and "Process now" below is the only way to process the mailbox.', 'mailpn'),
        ];

        $mailpn_options['mailpn_bounce_imap_host'] = [
          'id' => 'mailpn_bounce_imap_host',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'text',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'label' => __('IMAP server', 'mailpn'),
          'placeholder' => 'imap.example.com',
          'description' => __('The IMAP hostname of the mailbox that receives the delivery notifications (usually the sender mailbox).', 'mailpn'),
          'autocomplete' => 'off',
        ];

        $mailpn_options['mailpn_bounce_imap_port'] = [
          'id' => 'mailpn_bounce_imap_port',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'number',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'default' => '993',
          'label' => __('IMAP port', 'mailpn'),
          'placeholder' => '993',
          'description' => __('Common ports: 993 (SSL), 143 (no encryption).', 'mailpn'),
        ];

        $mailpn_options['mailpn_bounce_imap_ssl'] = [
          'id' => 'mailpn_bounce_imap_ssl',
          'class' => 'mailpn-select mailpn-width-100-percent',
          'input' => 'select',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'options' => [
            'ssl' => __('SSL', 'mailpn'),
            'none' => __('None', 'mailpn'),
          ],
          'default' => 'ssl',
          'label' => __('IMAP encryption', 'mailpn'),
          'description' => __('Use SSL whenever the server offers it (port 993).', 'mailpn'),
        ];

        $mailpn_options['mailpn_bounce_imap_folder'] = [
          'id' => 'mailpn_bounce_imap_folder',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'text',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'default' => 'INBOX',
          'label' => __('IMAP folder', 'mailpn'),
          'placeholder' => 'INBOX',
          'description' => __('The folder that receives the delivery notifications. INBOX in almost every setup.', 'mailpn'),
          'autocomplete' => 'off',
        ];

        $mailpn_options['mailpn_bounce_imap_username'] = [
          'id' => 'mailpn_bounce_imap_username',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'text',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'label' => __('Mailbox (email address)', 'mailpn'),
          'placeholder' => __('your@email.com', 'mailpn'),
          'description' => __('The full email address of the mailbox that receives the bounces.', 'mailpn'),
          'autocomplete' => 'off',
        ];

        $mailpn_options['mailpn_bounce_imap_password'] = [
          'id' => 'mailpn_bounce_imap_password',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'password',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'label' => __('Mailbox password', 'mailpn'),
          'placeholder' => '••••••••',
          'description' => __('The password of that mailbox. It is stored encrypted, and leaving the field empty keeps the stored password.', 'mailpn'),
          'autocomplete' => 'off',
        ];

        $mailpn_options['mailpn_bounce_frequency'] = [
          'id' => 'mailpn_bounce_frequency',
          'class' => 'mailpn-select mailpn-width-100-percent',
          'input' => 'select',
          'parent' => 'mailpn_bounce_enabled',
          'parent_option' => 'on',
          'options' => [
            'daily' => __('Daily', 'mailpn'),
            'weekly' => __('Weekly', 'mailpn'),
            'manual' => __('Manual only', 'mailpn'),
          ],
          'default' => 'daily',
          'label' => __('Processing frequency', 'mailpn'),
          'description' => __('How often the mailbox is processed on its own. Daily by default. Saving re-schedules the processing to the new frequency.', 'mailpn'),
        ];

        $mailpn_options['mailpn_bounce_panel'] = [
          'id' => 'mailpn_bounce_panel',
          'input' => 'bounce_processing',
        ];

      $mailpn_options['mailpn_subsection_bounce_processing_end'] = [
        'section' => 'end',
      ];

      // Subsection: Advanced Header Analysis
      $mailpn_options['mailpn_subsection_header_analysis_start'] = [
        'section' => 'start',
        'label' => __('Advanced Header Analysis (Optional)', 'mailpn'),
        'description' => __('Send a test email to yourself, then copy and paste the complete email headers here for deep analysis. This will check authentication results, DKIM signatures, SPF validation, and more.', 'mailpn'),
      ];

        $mailpn_options['mailpn_header_analyzer'] = [
          'id' => 'mailpn_header_analyzer',
          'input' => 'header_analyzer',
        ];

      $mailpn_options['mailpn_subsection_header_analysis_end'] = [
        'section' => 'end',
      ];

      // Subsection: External Service Test
      $mailpn_options['mailpn_subsection_external_test_start'] = [
        'section' => 'start',
        'label' => __('External Service Test (Optional)', 'mailpn'),
        'description' => __('Use external services like Mail-Tester to get a comprehensive spam score and detailed deliverability report.', 'mailpn'),
      ];

        $mailpn_options['mailpn_external_tester'] = [
          'id' => 'mailpn_external_tester',
          'input' => 'external_tester',
        ];

      $mailpn_options['mailpn_subsection_external_test_end'] = [
        'section' => 'end',
      ];

      $mailpn_options['mailpn_subsection_user_notifications_start'] = [
        'section' => 'start',
        'label' => __('Users Receiving Emails', 'mailpn'),
        'description' => __('Manage users who have email notifications enabled. Search for users, enable or disable their notifications, and view their sending history.', 'mailpn'),
      ];

      $mailpn_options['mailpn_user_notifications_manager'] = [
        'id' => 'mailpn_user_notifications_manager',
        'input' => 'user_notifications_manager',
      ];

      $mailpn_options['mailpn_subsection_user_notifications_end'] = [
        'section' => 'end',
      ];

    $mailpn_options['mailpn_section_deliverability_end'] = [
      'section' => 'end',
    ];

    // ── IMPORTS SECTION ──────────────────────────────────────
    $mailpn_options['mailpn_section_imports_start'] = [
      'section' => 'start',
      'label' => __('Imports', 'mailpn'),
      'description' => __('Import contacts and campaigns from external email marketing platforms.', 'mailpn'),
    ];

      $mailpn_options['mailpn_ac_enabled'] = [
        'id' => 'mailpn_ac_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('ActiveCampaign', 'mailpn'),
        'description' => __('Enable ActiveCampaign integration to import contacts and campaigns.', 'mailpn'),
      ];

      $mailpn_options['mailpn_ac_api_url'] = [
        'id' => 'mailpn_ac_api_url',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'url',
        'label' => __('ActiveCampaign API URL', 'mailpn'),
        'placeholder' => 'https://youraccountname.api-us1.com',
        'description' => __('Your ActiveCampaign account API URL. Found in Settings > Developer.', 'mailpn'),
        'parent' => 'mailpn_ac_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_ac_api_key'] = [
        'id' => 'mailpn_ac_api_key',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'password',
        'label' => __('ActiveCampaign API Key', 'mailpn'),
        'placeholder' => '',
        'description' => __('Your ActiveCampaign account API key. Found in Settings > Developer.', 'mailpn'),
        'parent' => 'mailpn_ac_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_ac_import_link'] = [
        'id' => 'mailpn_ac_import_link',
        'input' => 'html',
        'label' => '',
        'html_content' => '<a href="' . esc_url(admin_url('admin.php?page=mailpn_imports')) . '">' . esc_html__('Go to Imports page', 'mailpn') . ' &rarr;</a>',
        'parent' => 'mailpn_ac_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_mc_enabled'] = [
        'id' => 'mailpn_mc_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Mailchimp', 'mailpn'),
        'description' => __('Enable Mailchimp integration to import contacts and campaigns.', 'mailpn'),
      ];

      $mailpn_options['mailpn_mc_api_key'] = [
        'id' => 'mailpn_mc_api_key',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'password',
        'label' => __('Mailchimp API Key', 'mailpn'),
        'placeholder' => '',
        'description' => __('Your Mailchimp API key. Found in Account > Extras > API keys.', 'mailpn'),
        'parent' => 'mailpn_mc_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_mc_import_link'] = [
        'id' => 'mailpn_mc_import_link',
        'input' => 'html',
        'label' => '',
        'html_content' => '<a href="' . esc_url(admin_url('admin.php?page=mailpn_imports')) . '">' . esc_html__('Go to Imports page', 'mailpn') . ' &rarr;</a>',
        'parent' => 'mailpn_mc_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_mp_enabled'] = [
        'id' => 'mailpn_mp_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('MailPoet', 'mailpn'),
        'description' => __('Enable MailPoet integration to import subscribers and newsletters. Requires the MailPoet plugin to be active.', 'mailpn'),
      ];

      $mailpn_options['mailpn_mp_import_link'] = [
        'id' => 'mailpn_mp_import_link',
        'input' => 'html',
        'label' => '',
        'html_content' => '<a href="' . esc_url(admin_url('admin.php?page=mailpn_imports')) . '">' . esc_html__('Go to Imports page', 'mailpn') . ' &rarr;</a>',
        'parent' => 'mailpn_mp_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_kl_enabled'] = [
        'id' => 'mailpn_kl_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Klaviyo', 'mailpn'),
        'description' => __('Enable Klaviyo integration to import contacts and campaigns.', 'mailpn'),
      ];

      $mailpn_options['mailpn_kl_api_key'] = [
        'id' => 'mailpn_kl_api_key',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'password',
        'label' => __('Klaviyo Private API Key', 'mailpn'),
        'placeholder' => '',
        'description' => __('Your Klaviyo private API key. Found in Account > Settings > API Keys.', 'mailpn'),
        'parent' => 'mailpn_kl_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_kl_import_link'] = [
        'id' => 'mailpn_kl_import_link',
        'input' => 'html',
        'label' => '',
        'html_content' => '<a href="' . esc_url(admin_url('admin.php?page=mailpn_imports')) . '">' . esc_html__('Go to Imports page', 'mailpn') . ' &rarr;</a>',
        'parent' => 'mailpn_kl_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_br_enabled'] = [
        'id' => 'mailpn_br_enabled',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'parent' => 'this',
        'label' => __('Brevo', 'mailpn'),
        'description' => __('Enable Brevo (formerly Sendinblue) integration to import contacts and campaigns.', 'mailpn'),
      ];

      $mailpn_options['mailpn_br_api_key'] = [
        'id' => 'mailpn_br_api_key',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'password',
        'label' => __('Brevo API Key', 'mailpn'),
        'placeholder' => '',
        'description' => __('Your Brevo API key. Found in SMTP & API > API Keys.', 'mailpn'),
        'parent' => 'mailpn_br_enabled',
        'parent_option' => 'on',
      ];

      $mailpn_options['mailpn_br_import_link'] = [
        'id' => 'mailpn_br_import_link',
        'input' => 'html',
        'label' => '',
        'html_content' => '<a href="' . esc_url(admin_url('admin.php?page=mailpn_imports')) . '">' . esc_html__('Go to Imports page', 'mailpn') . ' &rarr;</a>',
        'parent' => 'mailpn_br_enabled',
        'parent_option' => 'on',
      ];

    $mailpn_options['mailpn_section_imports_end'] = [
      'section' => 'end',
    ];

    // ── NOTIFICATION CHANNELS SECTION ─────────────────────────
    // Added in 1.0.164: the suite notification channels (email,
    // Telegram, WhatsApp, SMS) also live here, on the same data
    // MAILPN_Multichannel reads (the shared pn_suite_integrations
    // option and the mailpn_notifications_test_mode mirror). The
    // single custom field renders its inputs through the Forms
    // class; they are not per-field options and the generic save
    // never stores them as such (see
    // MAILPN_Multichannel::handle_options_form_save()).
    $mailpn_options['mailpn_section_notifications_start'] = [
      'id' => 'mailpn_section_notifications_start',
      'section' => 'start',
      'label' => __('Notification channels', 'mailpn'),
      'description' => __('Channels the PN suite uses for transactional notifications. Per-user preferences and destinations stay in UsersPN; this section holds the channel switches, the test mode, the MailPN sending extras and, while UsersPN is not active, the fallback credentials.', 'mailpn'),
    ];

      $mailpn_options['mailpn_notification_channels'] = [
        'id' => 'mailpn_notification_channels',
        'input' => 'notification_channels',
      ];

    $mailpn_options['mailpn_section_notifications_end'] = [
      'section' => 'end',
    ];

    // ── CAMPAIGN FEATURES SECTION ─────────────────────────────
    // Added in 1.0.166: the former standalone "Campaign features"
    // page (global UTM and attribution settings, revenue by
    // campaign, A/B subject tests) lives here as one more
    // section, and its menu page is retired (the old URL
    // redirects to this section). The single custom field
    // renders its inputs through the Forms class; they are not
    // per-field options and the generic save never stores them
    // as such (see MAILPN_Features::handle_options_form_save()).
    $mailpn_options['mailpn_section_features_start'] = [
      'id' => 'mailpn_section_features_start',
      'section' => 'start',
      'label' => __('Campaign features', 'mailpn'),
      'description' => __('Automatic UTM parameters on campaign links, WooCommerce revenue attribution per campaign, and A/B subject testing (configured per campaign in the campaign editor).', 'mailpn'),
    ];

      $mailpn_options['mailpn_campaign_features'] = [
        'id' => 'mailpn_campaign_features',
        'input' => 'campaign_features',
      ];

    $mailpn_options['mailpn_section_features_end'] = [
      'section' => 'end',
    ];

    // ── INTEGRATIONS SECTION ──────────────────────────────────
    // Added in 1.0.224: the former standalone "AI integrations"
    // page lives here as the "AI Integrations" subsection of this
    // "Integrations" section, and its menu page is retired (the
    // old URL redirects to this section). The single custom field
    // renders its inputs through the Forms class; they are not
    // per-field options and the generic save never stores them as
    // such (see MAILPN_AI::handle_options_form_save()).
    $mailpn_options['mailpn_section_integrations_start'] = [
      'id' => 'mailpn_section_integrations_start',
      'section' => 'start',
      'label' => __('Integrations', 'mailpn'),
      'description' => __('External services and agent integrations of this plugin.', 'mailpn'),
    ];

      $mailpn_options['mailpn_subsection_ai_integrations_start'] = [
        'id' => 'mailpn_subsection_ai_integrations_start',
        'section' => 'start',
        'label' => __('AI Integrations', 'mailpn'),
        'description' => __('Abilities, REST discovery, signed webhooks and llms.txt for AI agents and search engines.', 'mailpn'),
      ];

        $mailpn_options['mailpn_ai_integrations'] = [
          'id' => 'mailpn_ai_integrations',
          'input' => 'ai_integrations',
        ];

      $mailpn_options['mailpn_subsection_ai_integrations_end'] = [
        'section' => 'end',
      ];

    $mailpn_options['mailpn_section_integrations_end'] = [
      'section' => 'end',
    ];

    // ── SEGMENTS & PREFERENCES SECTION ────────────────────────
    // Added in 1.0.224: the former standalone "Segments &
    // preferences" page (dynamic segments, subscription and
    // double opt-in settings, preference center) lives here as
    // one more section, and its menu page is retired (the old URL
    // redirects to this section). The single custom field renders
    // the whole block through the Forms class; segment writes use
    // the MAILPN_Phase2 AJAX endpoints and the subscription
    // settings are stored by
    // MAILPN_Phase2::handle_options_form_save().
    $mailpn_options['mailpn_section_segments_start'] = [
      'id' => 'mailpn_section_segments_start',
      'section' => 'start',
      'label' => __('Segments & preferences', 'mailpn'),
      'description' => __('Dynamic segments, subscription and double opt-in settings, and the preference center.', 'mailpn'),
    ];

      $mailpn_options['mailpn_segments'] = [
        'id' => 'mailpn_segments',
        'input' => 'segments',
      ];

    $mailpn_options['mailpn_section_segments_end'] = [
      'section' => 'end',
    ];

    // ── SYSTEM SECTION ────────────────────────────────────────
    $mailpn_options['mailpn_section_system_start'] = [
      'section' => 'start',
      'label' => __('System', 'mailpn'),
      'description' => __('General plugin settings, slugs, and user roles.', 'mailpn'),
    ];

    $mailpn_options['mailpn_activity_history_enabled'] = [
      'id' => 'mailpn_activity_history_enabled',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'label' => __('Enable activity history', 'mailpn'),
      'description' => __('Record the actions carried out through this plugin (settings changes and created, edited, deleted or status-changed items) in its own history table, so you can review what changed on the platform. Nothing is recorded while this is off. The recorded history is shown at the bottom of this settings page.', 'mailpn'),
    ];

    $mailpn_options['mailpn_activity_history_retention'] = [
      'id' => 'mailpn_activity_history_retention',
      'class' => 'mailpn-input',
      'input' => 'input',
      'type' => 'number',
      'label' => __('Activity history retention (days)', 'mailpn'),
      'description' => __('Number of days to keep activity history entries. Older entries are automatically deleted daily. Set to 0 to keep entries indefinitely. Default: 90.', 'mailpn'),
      'default' => '90',
      'min' => '0',
      'step' => '1',
    ];

      $mailpn_options['mailpn_show_tutorial'] = [
        'id' => 'mailpn_show_tutorial',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Show tutorial on settings page load', 'mailpn'),
        'description' => __('Show the interactive onboarding tutorial when loading the plugin settings page.', 'mailpn'),
        'default' => 'on',
      ];

      $mailpn_options['mailpn_show_banner'] = [
        'id' => 'mailpn_show_banner',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Show settings banner image', 'mailpn'),
        'description' => __('Show the banner image at the top of the settings page.', 'mailpn'),
        'default' => 'on',
      ];

      $mailpn_options['mailpn_options_remove'] = [
        'id' => 'mailpn_options_remove',
        'class' => 'mailpn-input mailpn-width-100-percent',
        'input' => 'input',
        'type' => 'checkbox',
        'label' => __('Remove plugin options on deactivation', 'mailpn'),
        'description' => __('If you activate this option the plugin will remove all options on deactivation. Please, be careful. This process cannot be undone.', 'mailpn'),
      ];

      // ── CPT Slugs subsection ──
      $mailpn_options['mailpn_subsection_slugs_start'] = [
        'section' => 'start',
        'label' => __('CPT Slugs', 'mailpn'),
        'description' => __('Configure the URL slugs for the custom post types registered by this plugin.', 'mailpn'),
      ];

      foreach (MAILPN_CPTS as $mailpn_cpt_key => $mailpn_cpt_value) {
        $mailpn_options['mailpn_' . $mailpn_cpt_key . '_slug'] = [
          'id' => 'mailpn_' . $mailpn_cpt_key . '_slug',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'text',
          'label' => sprintf(
            /* translators: %s: Post type name */
            __('%s slug', 'mailpn'),
            $mailpn_cpt_value
          ),
          'placeholder' => $mailpn_cpt_key,
          'description' => sprintf(
            /* translators: %1$s: Post type name */
            __('This option sets the slug of the %1$s pages.', 'mailpn'),
            $mailpn_cpt_value
          ) . '<br><code>' . esc_url(home_url('/' . $mailpn_cpt_key)) . '</code>',
        ];
      }

      $mailpn_options['mailpn_subsection_slugs_end'] = [
        'section' => 'end',
      ];

      // ── Design subsection ──
      $mailpn_options['mailpn_subsection_system_design_start'] = [
        'section' => 'start',
        'label' => __('Design', 'mailpn'),
        'description' => __('Configure the design of the plugin.', 'mailpn'),
      ];

        $mailpn_options['mailpn_color_main'] = [
          'id' => 'mailpn_color_main',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Main color', 'mailpn'),
          'value' => '#86b3ac',
          'description' => __('Maps to --mailpn-color-main', 'mailpn'),
        ];

        $mailpn_options['mailpn_bg_color_main'] = [
          'id' => 'mailpn_bg_color_main',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Main background color', 'mailpn'),
          'value' => '#86b3ac',
          'description' => __('Maps to --mailpn-bg-color-main', 'mailpn'),
        ];

        $mailpn_options['mailpn_border_color_main'] = [
          'id' => 'mailpn_border_color_main',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Main border color', 'mailpn'),
          'value' => '#86b3ac',
          'description' => __('Maps to --mailpn-border-color-main', 'mailpn'),
        ];

        $mailpn_options['mailpn_color_main_alt'] = [
          'id' => 'mailpn_color_main_alt',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Alternative color', 'mailpn'),
          'value' => '#6a9a94',
          'description' => __('Maps to --mailpn-color-main-alt', 'mailpn'),
        ];

        $mailpn_options['mailpn_bg_color_main_alt'] = [
          'id' => 'mailpn_bg_color_main_alt',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Alternative background color', 'mailpn'),
          'value' => '#6a9a94',
          'description' => __('Maps to --mailpn-bg-color-main-alt', 'mailpn'),
        ];

        $mailpn_options['mailpn_border_color_main_alt'] = [
          'id' => 'mailpn_border_color_main_alt',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Alternative border color', 'mailpn'),
          'value' => '#6a9a94',
          'description' => __('Maps to --mailpn-border-color-main-alt', 'mailpn'),
        ];

        $mailpn_options['mailpn_color_main_blue'] = [
          'id' => 'mailpn_color_main_blue',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Main blue color', 'mailpn'),
          'value' => '#86b3ac',
          'description' => __('Maps to --mailpn-color-main-blue', 'mailpn'),
        ];

        $mailpn_options['mailpn_color_main_green'] = [
          'id' => 'mailpn_color_main_green',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'color',
          'label' => __('Main green color', 'mailpn'),
          'value' => '#86b3ac',
          'description' => __('Maps to --mailpn-color-main-green', 'mailpn'),
        ];

        $mailpn_options['mailpn_custom_css'] = [
          'id' => 'mailpn_custom_css',
          'class' => 'mailpn-input mailpn-width-100-percent',
          'input' => 'input',
          'type' => 'textarea',
          'label' => __('Custom CSS', 'mailpn'),
          'description' => __('Add custom CSS rules for the plugin front-end elements.', 'mailpn'),
          'placeholder' => '.mailpn-element { color: #333; }',
        ];

      $mailpn_options['mailpn_subsection_system_design_end'] = [
        'section' => 'end',
      ];

      // ── User Roles subsection ──
      $mailpn_options['mailpn_subsection_roles_start'] = [
        'section' => 'start',
        'label' => __('User Roles', 'mailpn'),
        'description' => __('Manage which users have the MailPN role. Users with this role can manage email campaigns and settings.', 'mailpn'),
      ];

        $mailpn_options['mailpn_role_manager_selector'] = [
          'id' => 'mailpn_role_manager_selector',
          'input' => 'user_role_selector',
          'label' => __('MailPN Role', 'mailpn'),
          'role' => 'mailpn_role_manager',
          'role_label' => __('MailPN', 'mailpn'),
        ];

      $mailpn_options['mailpn_subsection_roles_end'] = [
        'section' => 'end',
      ];

    // Seasonal decorations (shared component): master switch and per-period modes.
    $mailpn_options = array_merge($mailpn_options, MAILPN_Seasonal::settings_fields());

    $mailpn_options['mailpn_section_system_end'] = [
      'section' => 'end',
    ];

    return $mailpn_options;
  }

	/**
	 * Administrator menu.
	 *
	 * @since    1.0.0
	 */
	public function mailpn_admin_menu() {
    // PN suite menu block (keep consecutive in every PN plugin):
    // 80.1 PN Customers Manager, 80.2 MailPN, 80.3 UsersPN,
    // 80.4 PN Tasks Manager, 80.5 PN Cookies Manager, 80.6 PN Learning Manager.
    add_menu_page(
      esc_html__('Mail Manager Settings', 'mailpn'),
      esc_html__('Mail Manager', 'mailpn'),
      'manage_options',
      'mailpn_options',
      [$this, 'mailpn_options'],
      esc_url(MAILPN_URL . 'assets/media/mailpn-menu-icon.svg'),
      80.2
    );

    add_submenu_page(
      'mailpn_options',
      esc_html__('Settings', 'mailpn'),
      esc_html__('Settings', 'mailpn'),
      'manage_options',
      'mailpn_options',
      [$this, 'mailpn_options']
    );

    // Campaigns = mailpn_mail (campaigns/automations, same naming as
    // Campaign features and campaign statistics); Sendings below is the
    // per-recipient record list (mailpn_rec). Slugs are unchanged.
    add_submenu_page(
      'mailpn_options',
      esc_html__('Campaigns', 'mailpn'),
      esc_html__('Campaigns', 'mailpn'),
      'manage_options',
      'edit.php?post_type=mailpn_mail',
    );

    add_submenu_page(
      'mailpn_options',
      esc_html__('Sendings', 'mailpn'),
      esc_html__('Sendings', 'mailpn'),
      'manage_options',
      'edit.php?post_type=mailpn_rec',
    );

    add_submenu_page(
      'mailpn_options',
      esc_html__('Imports', 'mailpn'),
      esc_html__('Imports', 'mailpn'),
      'manage_options',
      'mailpn_imports',
      [$this, 'mailpn_imports_page']
    );

    add_submenu_page(
      'mailpn_options',
      esc_html__('Distribution Lists', 'mailpn'),
      esc_html__('Distribution Lists', 'mailpn'),
      'manage_options',
      'mailpn_distribution_lists',
      [$this, 'mailpn_distribution_lists_page']
    );

    // Statistics last, as everywhere in the PN suite.
    add_submenu_page(
      'mailpn_options',
      esc_html__('Statistics', 'mailpn'),
      esc_html__('Statistics', 'mailpn'),
      'manage_options',
      'mailpn_dashboard',
      [$this, 'mailpn_dashboard_page']
    );
	}

	/**
	 * Render the "Suite Pro" section at the bottom of the settings screen.
	 *
	 * Upsell only, on this plugin's own settings screen: no locked or
	 * time/quota-limited features, no Pro code, no tracking, and this
	 * plugin never downloads, installs or updates Pro (WordPress.org
	 * guidelines 5, 8 and 11). When the separate PN Suite Pro add-on is
	 * active it defines PN_SUITE_PRO_VERSION / PN_SUITE_PRO_ACTIVE or the
	 * PN_Suite_Pro class, and this section just reports "Pro active".
	 *
	 * @since 1.0.131
	 */
	private function mailpn_render_suite_pro_section()
	{
	  if (!current_user_can('manage_options')) {
	    return;
	  }
	  $mailpn_suite_pro_active = (defined('PN_SUITE_PRO_VERSION') && PN_SUITE_PRO_VERSION)
	    || (defined('PN_SUITE_PRO_ACTIVE') && PN_SUITE_PRO_ACTIVE)
	    || class_exists('PN_Suite_Pro', false);
	  $mailpn_license_state = class_exists('PN_Suite_Pro_License', false) && method_exists('PN_Suite_Pro_License', 'state')
	    ? PN_Suite_Pro_License::state()
	    : get_option('pn_suite_pro_license', []);
	  if (!is_array($mailpn_license_state)) {
	    $mailpn_license_state = [];
	  }
	  $mailpn_license_expires = (int) ($mailpn_license_state['expires_at'] ?? 0);
	  $mailpn_license_grace_until = (int) ($mailpn_license_state['grace_until'] ?? 0);
	  $mailpn_license_status = class_exists('PN_Suite_Pro_License', false) && method_exists('PN_Suite_Pro_License', 'status')
	    ? PN_Suite_Pro_License::status()
	    : (string) ($mailpn_license_state['status'] ?? 'none');
	  if (!class_exists('PN_Suite_Pro_License', false) && 'active' === $mailpn_license_status && $mailpn_license_expires > 0 && time() > $mailpn_license_expires) {
	    $mailpn_license_status = ($mailpn_license_grace_until > time()) ? 'grace' : 'expired';
	  }
	  $mailpn_license_labels = [
	    'active' => __('Active', 'mailpn'),
	    'grace' => __('In grace period', 'mailpn'),
	    'expired' => __('Expired', 'mailpn'),
	    'cancelled' => __('Cancelled', 'mailpn'),
	    'suspended' => __('Suspended', 'mailpn'),
	    'revoked' => __('Revoked', 'mailpn'),
	    'invalid' => __('Invalid licence', 'mailpn'),
	    'none' => __('Not activated', 'mailpn'),
	    'inactive' => __('Not activated', 'mailpn'),
	  ];
	  $mailpn_license_days_left = $mailpn_license_expires > 0 ? (int) ceil(($mailpn_license_expires - time()) / DAY_IN_SECONDS) : 0;
	  $mailpn_license_grace_days_left = $mailpn_license_grace_until > 0 ? (int) ceil(($mailpn_license_grace_until - time()) / DAY_IN_SECONDS) : 0;
	  ?>
	  <section class="mailpn-suite-pro" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:20px 24px;margin:0 0 30px;">
	    <h2 style="margin:0 0 8px;"><?php esc_html_e('Suite Pro', 'mailpn'); ?></h2>
	    <?php if ($mailpn_suite_pro_active): ?>
	      <p><strong><?php esc_html_e('Pro active', 'mailpn'); ?></strong></p>
	      <?php if ('none' === $mailpn_license_status || 'inactive' === $mailpn_license_status): ?>
	        <p><?php esc_html_e('No licence has been activated on this site yet, so there is no expiry date to count down.', 'mailpn'); ?></p>
	      <?php else: ?>
	        <p><?php
	          $mailpn_license_line = /* translators: %s: Licence status label. */ sprintf(__('Licence status: %s', 'mailpn'), $mailpn_license_labels[$mailpn_license_status] ?? ucfirst($mailpn_license_status));
	          if (!empty($mailpn_license_state['plan'])) {
	            $mailpn_license_line .= ' · ' . /* translators: %s: Licence plan name. */ sprintf(__('Plan: %s', 'mailpn'), ucwords(str_replace(['-', '_'], ' ', (string) $mailpn_license_state['plan'])));
	          }
	          echo esc_html($mailpn_license_line);
	        ?></p>
	        <?php if ('grace' === $mailpn_license_status): ?>
	          <p><?php echo esc_html(/* translators: %s: Licence expiry date. */ sprintf(__('The licence expired on %s.', 'mailpn'), date_i18n(get_option('date_format'), $mailpn_license_expires))); ?></p>
	          <?php if ($mailpn_license_grace_until > $mailpn_license_expires): ?>
	            <p style="font-size:28px;font-weight:600;line-height:1.2;margin:4px 0;"><?php echo esc_html(max(0, $mailpn_license_grace_days_left)); ?> <span style="font-size:14px;font-weight:400;"><?php echo esc_html(_n('day of grace remaining', 'days of grace remaining', max(1, $mailpn_license_grace_days_left), 'mailpn')); ?></span></p>
	            <p><?php echo esc_html(/* translators: %s: Grace period end date. */ sprintf(__('Grace period ends on %s.', 'mailpn'), date_i18n(get_option('date_format'), $mailpn_license_grace_until))); ?></p>
	          <?php endif; ?>
	        <?php elseif ($mailpn_license_expires > 0 && 'expired' !== $mailpn_license_status && 'cancelled' !== $mailpn_license_status && 'revoked' !== $mailpn_license_status && 'suspended' !== $mailpn_license_status && 'invalid' !== $mailpn_license_status): ?>
	          <p style="font-size:28px;font-weight:600;line-height:1.2;margin:4px 0;"><?php echo esc_html(max(0, $mailpn_license_days_left)); ?> <span style="font-size:14px;font-weight:400;"><?php echo esc_html(_n('day remaining', 'days remaining', max(1, $mailpn_license_days_left), 'mailpn')); ?></span></p>
	          <p><?php echo esc_html(/* translators: %s: Licence expiry date. */ sprintf(__('Licence expires on %s.', 'mailpn'), date_i18n(get_option('date_format'), $mailpn_license_expires))); ?></p>
	        <?php elseif ($mailpn_license_expires > 0): ?>
	          <p><?php echo esc_html(/* translators: %s: Licence expiry date. */ sprintf(__('Licence expired on %s.', 'mailpn'), date_i18n(get_option('date_format'), $mailpn_license_expires))); ?></p>
	        <?php else: ?>
	          <p><?php esc_html_e('Lifetime licence: it does not expire.', 'mailpn'); ?></p>
	        <?php endif; ?>
	        <?php if ((int) ($mailpn_license_state['sites_limit'] ?? 0) > 0): ?>
	          <p><?php echo esc_html(/* translators: 1: Sites in use, 2: Site limit. */ sprintf(__('Sites in use: %1$d of %2$d', 'mailpn'), (int) ($mailpn_license_state['sites_used'] ?? 0), (int) $mailpn_license_state['sites_limit'])); ?></p>
	        <?php elseif ((int) ($mailpn_license_state['sites_used'] ?? 0) > 0): ?>
	          <p><?php echo esc_html(/* translators: %d: Sites in use. */ sprintf(__('Sites in use: %d (unlimited plan)', 'mailpn'), (int) ($mailpn_license_state['sites_used'] ?? 0))); ?></p>
	        <?php endif; ?>
	      <?php endif; ?>
	    <?php else: ?>
	      <p><?php esc_html_e('PN Suite Pro is a separate add-on for the whole PN suite, sold and installed outside WordPress.org. For MailPN it adds:', 'mailpn'); ?></p>
	      <ul style="list-style:disc;padding-left:20px;">
	        <li><?php esc_html_e('Conditional automations for the CRM (field/operator/value conditions and trigger-wide gates) alongside your email journeys', 'mailpn'); ?></li>
	        <li><?php esc_html_e('Agency reports: branded printable HTML (Print to PDF) with cookie-consent aggregates and the CRM pipeline', 'mailpn'); ?></li>
	        <li><?php esc_html_e('One licence for the whole suite (1, 5 or unlimited sites), with signed updates from padresenlanube.com', 'mailpn'); ?></li>
	        <li><?php esc_html_e('Priority support', 'mailpn'); ?></li>
	      </ul>
	      <p><a class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent" href="<?php echo esc_url('https://padresenlanube.com/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See PN Suite Pro at padresenlanube.com', 'mailpn'); ?></a></p>
	      <p><em><?php esc_html_e('Pricing placeholder: plans and pricing will be published at padresenlanube.com.', 'mailpn'); ?></em></p>
	    <?php endif; ?>
	    <p><?php esc_html_e('MailPN free stays complete: every current feature keeps working without Pro, with nothing locked, time-limited or quota-limited.', 'mailpn'); ?></p>
	  </section>
	  <?php
	}

	public function mailpn_options() {
	  ?>
	    <div class="mailpn-options mailpn-max-width-1000 mailpn-margin-auto mailpn-mt-50 mailpn-mb-50">
        <?php if (get_option('mailpn_show_banner', 'on') === 'on'): ?>
        <div class="mailpn-banner-wrapper">
          <img src="<?php echo esc_url(MAILPN_URL . 'assets/media/banner-1544x500.png'); ?>" alt="<?php esc_html_e('Plugin main Banner', 'mailpn'); ?>" title="<?php esc_html_e('Plugin main Banner', 'mailpn'); ?>" class="mailpn-width-100-percent mailpn-border-radius-20 mailpn-mb-30">
          <button type="button" id="mailpn-banner-hide-btn" class="mailpn-banner-hide-btn mailpn-tooltip" title="<?php esc_attr_e('Hide image', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Hide image', 'mailpn'); ?>">
            <i class="material-icons-outlined">close</i>
          </button>
        </div>
        <?php endif; ?>

        <div class="mailpn-display-table mailpn-width-100-percent">
          <div class="mailpn-display-inline-table mailpn-width-70-percent mailpn-tablet-display-block mailpn-tablet-width-100-percent">
            <h1 class="mailpn-mb-30"><?php esc_html_e('Mail Manager Settings', 'mailpn'); ?></h1>
          </div>
          <div class="mailpn-display-inline-table mailpn-width-30-percent mailpn-tablet-display-block mailpn-tablet-width-100-percent mailpn-text-align-center">
            <?php echo do_shortcode('[mailpn-test-email-button]'); ?>
          </div>
        </div>

        <?php MAILPN_Tutorial::render_config_blocks(); ?>
        <?php MAILPN_Tutorial::render_quick_setup_card(); ?>

        <div class="mailpn-options-fields mailpn-mb-30 mailpn-settings-pb-80">
          <form action="" method="post" id="mailpn_form" class="mailpn-form mailpn-p-30">
            <?php
              $options = $this->mailpn_get_options();
              $in_design_section = false;

              MAILPN_Forms::mailpn_set_deferred_sections(true);
                              $this->mailpn_enqueue_settings_lazy();
                              foreach ($options as $mailpn_option):
                // Track if we're in the design section
                if (isset($mailpn_option['section'])) {
                  if ($mailpn_option['section'] === 'start' && isset($mailpn_option['label']) && $mailpn_option['label'] === __('Email Design', 'mailpn')) {
                    $in_design_section = true;
                  } elseif ($mailpn_option['section'] === 'end' && $in_design_section) {
                    $in_design_section = false;
                  }
                }

                // Use full width for deliverability tools and design section
                $format = 'half';
                if ($in_design_section || (isset($mailpn_option['id']) && in_array($mailpn_option['id'], [
                  'mailpn_deliverability_checker',
                  'mailpn_header_analyzer',
                  'mailpn_external_tester',
                  'mailpn_user_notifications_manager',
                  'mailpn_email_scanner',
                  'mailpn_role_manager_selector',
                  'mailpn_notification_channels',
                  'mailpn_campaign_features',
                  'mailpn_ai_integrations',
                  'mailpn_segments',
                  'mailpn_custom_css'
                ]))) {
                  $format = 'full';
                }
                MAILPN_Forms::mailpn_input_wrapper_builder($mailpn_option, 'option', 0, 0, $format);
              endforeach;
            ?>
            <?php MAILPN_Forms::mailpn_set_deferred_sections(false); ?>
                              <input type="submit" name="mailpn_submit" id="mailpn_submit" class="mailpn-settings-hidden-submit" data-mailpn-type="option" value="<?php esc_attr_e('Save options', 'mailpn'); ?>">
          </form>
        </div>
        <?php $this->mailpn_render_suite_pro_section(); ?>
        <?php if (class_exists('MAILPN_Activity_History')) { MAILPN_Activity_History::render_admin_block(); } ?>
        <?php MAILPN_Tutorial::render_rating_block(); ?>
      </div>

      <?php
      // --- Recommended plugins ---
      $pn_family = [
        'mailpn' => [
          'name' => 'MailPN',
          'file' => 'mailpn/mailpn.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 840 720"><path d="m558-240-170-170 56-56 114 114 226-226 56 56zM400-680 720-880H80zm0 80-320-200v400h206l80 80H80Q47-320 23.5-343.5 0-367 0-400V-880Q0-913 23.5-936.5 47-960 80-960h640q33 0 56.5 23.5 23.5 23.5 56.5v174l-80 80v-174zm0 0zm0-80zm0 80z" fill="#ffcc00"/></svg>',
          'settings_page' => 'mailpn_options',
          'desc' => __('Newsletter and email marketing with SMTP delivery.', 'mailpn'),
        ],
        'pn-customers-manager' => [
          'name' => 'PN Customers Manager',
          'file' => 'pn-customers-manager/pn-customers-manager.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 800 720"><path d="m 360,-240 v -80 H 680 V -604 Q 680,-721 598.5,-802.5 517,-884 400,-884 283,-884 201.5,-802.5 120,-721 120,-604 v 244 H 80 Q 47,-360 23.5,-383.5 0,-407 0,-440 v -80 Q 0,-541 10.5,-559.5 21,-578 40,-589 l 3,-53 q 8,-68 39.5,-126 31.5,-58 79,-101 47.5,-43 109,-67 61.5,-24 129.5,-24 68,0 129,24 61,24 109,66.5 48,42.5 79,100.5 31,58 40,126 l 3,52 q 19,9 29.5,27 10.5,18 10.5,38 v 92 q 0,20 -10.5,38 -10.5,18 -29.5,27 v 49 q 0,33 -23.5,56.5 Q 713,-240 680,-240 Z m -80,-280 q -17,0 -28.5,-11.5 Q 240,-543 240,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 297,-520 280,-520 Z m 240,0 q -17,0 -28.5,-11.5 Q 480,-543 480,-560 q 0,-17 11.5,-28.5 11.5,-11.5 28.5,-11.5 17,0 28.5,11.5 11.5,11.5 11.5,28.5 0,17 -11.5,28.5 Q 537,-520 520,-520 Z m -359,-62 q -7,-106 64,-182 71,-76 177,-76 89,0 156.5,56.5 Q 626,-727 640,-639 549,-640 472.5,-688 396,-736 355,-818 339,-738 287.5,-675.5 236,-613 161,-582 Z" fill="#0000aa"/></svg>',
          'settings_page' => 'pn_customers_manager_options',
          'desc' => __('CRM with AI-powered WhatsApp and Instagram chat.', 'mailpn'),
        ],
        'userspn' => [
          'name' => 'UsersPN',
          'file' => 'userspn/userspn.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M234-276q51-39 114-61.5T480-360q69 0 132 22.5T726-276q35-41 54.5-93T800-480q0-133-93.5-226.5T480-800q-133 0-226.5 93.5T160-480q0 59 19.5 111t54.5 93Zm246-164q-59 0-99.5-40.5T340-580q0-59 40.5-99.5T480-720q59 0 99.5 40.5T620-580q0 59-40.5 99.5T480-440Zm0 360q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q53 0 100-15.5t86-44.5q-39-29-86-44.5T480-280q-53 0-100 15.5T294-220q39 29 86 44.5T480-160Zm0-360q26 0 43-17t17-43q0-26-17-43t-43-17q-26 0-43 17t-17 43q0 26 17 43t43 17Zm0-60Zm0 360Z" fill="#00aa44"/></svg>',
          'settings_page' => 'userspn_options',
          'desc' => __('User management and registration forms.', 'mailpn'),
        ],
        'pn-tasks-manager' => [
          'name' => 'PN Tasks Manager',
          'file' => 'pn-tasks-manager/pn-tasks-manager.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="m438-240 226-226-58-58-169 169-84-84-57 57 142 142ZM240-80q-33 0-56.5-23.5T160-160v-640q0-33 23.5-56.5T240-880h320l240 240v480q0 33-23.5 56.5T720-80H240Zm280-520v-200H240v640h480v-440H520ZM240-800v200-200 640-640Z" fill="#552200"/></svg>',
          'settings_page' => 'pn_tasks_manager_options',
          'desc' => __('Task and project management.', 'mailpn'),
        ],
        'pn-cookies-manager' => [
          'name' => 'PN Cookies Manager',
          'file' => 'pn-cookies-manager/pn-cookies-manager.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-80Q397-80 324-111.5 251-143 197-197 143-251 111.5-324 80-397 80-480q0-75 29-147 29-72 81-128.5 52-56.5 125-91 73-34.5 160-34.5 21 0 43 2 22 2 45 7-9 45 6 85 15 40 45 66.5 30 26.5 71.5 36.5 41.5 10 85.5-5-26 59 7.5 113 33.5 54 99.5 56 1 11 1.5 20.5.5 9.5.5 20.5 0 82-31.5 154.5-31.5 72.5-85.5 127-54 54.5-127 86Q563-80 480-80Zm-60-480q25 0 42.5-17.5Q480-595 480-620q0-25-17.5-42.5T420-680q-25 0-42.5 17.5T360-620q0 25 17.5 42.5T420-560Zm-80 200q25 0 42.5-17.5Q400-395 400-420q0-25-17.5-42.5T340-480q-25 0-42.5 17.5T280-420q0 25 17.5 42.5T340-360Zm260 40q17 0 28.5-11.5Q640-343 640-360q0-17-11.5-28.5T600-400q-17 0-28.5 11.5T560-360q0 17 11.5 28.5T600-320ZM480-160q122 0 216.5-84 94.5-84 103.5-214-50-22-78.5-60-28.5-38-38.5-85-77-11-132-66-55-55-68-132-80-2-140.5 29-60.5 31-101 79.5-40.5 48.5-61 105.5-20.5 57-20.5 107 0 133 93.5 226.5T480-160Zm0-324Z" fill="#803300"/></svg>',
          'settings_page' => 'pn_cookies_manager_options',
          'desc' => __('Cookie consent and GDPR compliance.', 'mailpn'),
        ],
        'pn-learning-manager' => [
          'name' => 'PN Learning Manager',
          'file' => 'pn-learning-manager/pn-learning-manager.php',
          'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82zM12 3 1 9l11 6 9-4.91V17h2V9L12 3z" fill="#16ecff"/></svg>',
          'settings_page' => 'pn-learning-manager-options',
          'desc' => __('LMS with online courses, quizzes and certificates.', 'mailpn'),
        ],
      ];
      $pn_recommended = ['userspn'];
      if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
      }
      $pn_installed = get_plugins();
      $pn_rp_badge = 0;
      foreach ($pn_recommended as $pn_s) {
        if (isset($pn_family[$pn_s]) && !isset($pn_installed[$pn_family[$pn_s]['file']])) {
          $pn_rp_badge++;
        }
      }
      ?>

      <!-- Sticky settings footer bar -->
      <div id="mailpn-settings-footer" class="mailpn-settings-footer">
        <div class="mailpn-settings-footer-inner">
          <div class="mailpn-settings-footer-left">
            <span class="mailpn-settings-footer-plugin-name">MailPN</span>
            <span class="mailpn-settings-footer-version">v<?php echo esc_html(MAILPN_VERSION); ?></span>
          </div>
          <div class="mailpn-settings-footer-right">
            <a href="<?php echo esc_url(admin_url('admin.php?page=mailpn_options&mailpn_tutorial=1')); ?>" id="mailpn-settings-replay-tutorial" class="mailpn-settings-footer-icon-btn mailpn-settings-footer-labeled-btn mailpn-tooltip" title="<?php esc_attr_e('Replay the onboarding tutorial', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Replay the onboarding tutorial', 'mailpn'); ?>">
              <span class="material-icons-outlined">school</span>
            </a>
            <button type="button" id="mailpn-settings-recommended" class="mailpn-settings-footer-icon-btn mailpn-settings-footer-labeled-btn pn-cm-rp-btn mailpn-tooltip" title="<?php esc_attr_e('Recommended plugins', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Recommended plugins', 'mailpn'); ?>">
              <span class="material-icons-outlined">extension</span>
              
              <?php if ($pn_rp_badge > 0) : ?>
                <span class="pn-cm-rp-badge"><?php echo (int) $pn_rp_badge; ?></span>
              <?php endif; ?>
            </button>
            <input type="file" id="mailpn-settings-import-file" class="mailpn-settings-hidden-input" accept=".json" aria-label="<?php esc_attr_e( 'Import settings file', 'mailpn' ); ?>">
            <button type="button" id="mailpn-settings-import" class="mailpn-settings-footer-icon-btn mailpn-settings-footer-labeled-btn mailpn-tooltip" title="<?php esc_attr_e('Import settings', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Import settings', 'mailpn'); ?>">
              <span class="material-icons-outlined">file_upload</span>
            </button>
            <button type="button" id="mailpn-settings-export" class="mailpn-settings-footer-icon-btn mailpn-settings-footer-labeled-btn mailpn-tooltip" title="<?php esc_attr_e('Export settings', 'mailpn'); ?>" aria-label="<?php esc_attr_e('Export settings', 'mailpn'); ?>">
              <span class="material-icons-outlined">file_download</span>
            </button>
            <?php echo MAILPN_Data::mailpn_loader(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Loader markup is built internally by the Data class. ?>
            <button type="button" id="mailpn-settings-save" class="mailpn-btn mailpn-btn-mini">
              <?php esc_html_e('Save', 'mailpn'); ?>
            </button>
          </div>
        </div>
      </div>

      <!-- Recommended plugins popup -->
      <div class="mailpn-popup-overlay mailpn-display-none-soft mailpn-z-index-1000000"></div>
      <div id="mailpn-recommended-plugins" class="mailpn-popup mailpn-popup-size-medium mailpn-display-none-soft mailpn-z-index-1000001" role="dialog" aria-modal="true" aria-labelledby="mailpn-recommended-plugins-title">
        <div class="mailpn-popup-content mailpn-p-30">
          <h3 id="mailpn-recommended-plugins-title" class="mailpn-m-0-0-8"><?php esc_html_e('Recommended Plugins', 'mailpn'); ?></h3>
          <p class="mailpn-color-muted mailpn-m-0-0-20"><?php esc_html_e('Enhance your workflow with these companion plugins.', 'mailpn'); ?></p>
          <div class="pn-cm-rp-list">
            <?php foreach ($pn_family as $pn_slug => $pn_pl) :
              $pn_is_installed = isset($pn_installed[$pn_pl['file']]);
              $pn_is_active    = $pn_is_installed && is_plugin_active($pn_pl['file']);
              $pn_is_rec       = in_array($pn_slug, $pn_recommended, true);
            ?>
            <div class="pn-cm-rp-card" data-slug="<?php echo esc_attr($pn_slug); ?>">
              <div class="pn-cm-rp-icon"><?php echo wp_kses_post($pn_pl['icon']); ?></div>
              <div class="pn-cm-rp-info">
                <div class="pn-cm-rp-name">
                  <?php echo esc_html($pn_pl['name']); ?>
                  <?php if ($pn_is_rec) : ?>
                    <span class="pn-cm-rp-recommended"><?php esc_html_e('Recommended', 'mailpn'); ?></span>
                  <?php endif; ?>
                </div>
                <div class="pn-cm-rp-desc"><?php echo esc_html($pn_pl['desc']); ?></div>
              </div>
              <div class="pn-cm-rp-action">
                <?php if ($pn_is_active) : ?>
                  <span class="pn-cm-rp-active-badge"><?php esc_html_e('Active', 'mailpn'); ?></span>
                <?php elseif ($pn_is_installed) : ?>
                  <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent pn-cm-rp-activate" data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Activate', 'mailpn'); ?></button>
                <?php else : ?>
                  <button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent pn-cm-rp-install" data-slug="<?php echo esc_attr($pn_slug); ?>"><?php esc_html_e('Install', 'mailpn'); ?></button>
                <?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <?php
      wp_enqueue_script(
        'mailpn-settings-footer',
        MAILPN_URL . 'assets/js/admin/mailpn-settings-footer.js',
        ['mailpn-popups'],
        MAILPN_VERSION,
        true
      );

      $pn_rp_settings = [];
      foreach ($pn_family as $pn_slug => $pn_pl) {
        $pn_rp_settings[$pn_slug] = admin_url('admin.php?page=' . $pn_pl['settings_page']);
      }

      wp_localize_script('mailpn-settings-footer', 'mailpnSettingsFooter', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'adminUrl' => admin_url(),
        'nonce'   => wp_create_nonce('mailpn-admin-nonce'),
        'settingsPages' => $pn_rp_settings,
        'i18n'    => [
          'confirmImport'  => __('This will overwrite your current settings. Continue?', 'mailpn'),
          'importSuccess'  => __('Settings imported successfully. Reloading...', 'mailpn'),
          'importSecretsSkipped' => __('Settings imported. API keys and passwords are not imported for security: please re-enter them manually. Reloading...', 'mailpn'),
          'importError'    => __('Error importing settings.', 'mailpn'),
          'invalidFile'    => __('Invalid JSON file.', 'mailpn'),
          'exportError'    => __('Error exporting settings.', 'mailpn'),
          'installing'     => __('Installing...', 'mailpn'),
          'activating'     => __('Activating...', 'mailpn'),
          'installError'   => __('Error installing plugin.', 'mailpn'),
          'activateError'  => __('Error activating plugin.', 'mailpn'),
          'active'         => __('Active', 'mailpn'),
          'activate'       => __('Activate', 'mailpn'),
          'confirmHideBanner' => __('Are you sure you want to hide the banner image? You can re-enable it in System settings.', 'mailpn'),
        ],
      ]);

	  ?>

	  <?php
	  // Render tutorial if not completed
	  MAILPN_Tutorial::render();
	  ?>
	  <?php
	}

	/**
	 * Dashboard page
	 *
	 * @since    1.0.0
	 */
	public function mailpn_dashboard_page() {
		$dashboard = new MAILPN_Dashboard();
		$dashboard->render_dashboard_page();
	}

	/**
	 * Imports page — dedicated page for data imports from external platforms.
	 */
	public function mailpn_imports_page() {
		$ac_enabled = get_option('mailpn_ac_enabled', '') === 'on';
		$ac_api_url = get_option('mailpn_ac_api_url', '');
		$ac_api_key = get_option('mailpn_ac_api_key', '');
		$has_credentials = $ac_enabled && !empty($ac_api_url) && !empty($ac_api_key);

		$mc_enabled = get_option('mailpn_mc_enabled', '') === 'on';
		$mc_api_key = get_option('mailpn_mc_api_key', '');
		$mc_has_credentials = $mc_enabled && !empty($mc_api_key);

		$mp_enabled = get_option('mailpn_mp_enabled', '') === 'on';
		$mp_is_available = $mp_enabled && MAILPN_Import_MailPoet::is_available();

		$kl_enabled = get_option('mailpn_kl_enabled', '') === 'on';
		$kl_api_key = get_option('mailpn_kl_api_key', '');
		$kl_has_credentials = $kl_enabled && !empty($kl_api_key);

		$br_enabled = get_option('mailpn_br_enabled', '') === 'on';
		$br_api_key = get_option('mailpn_br_api_key', '');
		$br_has_credentials = $br_enabled && !empty($br_api_key);
		?>
		<div class="mailpn-max-width-1000 mailpn-margin-auto mailpn-p-30">
			<h1 class="mailpn-m-0-0-20"><?php esc_html_e('Imports', 'mailpn'); ?></h1>

			<!-- Tabs -->
			<div class="mailpn-import-tabs">
				<button type="button" class="mailpn-import-tab active" data-tab="activecampaign">ActiveCampaign</button>
				<button type="button" class="mailpn-import-tab" data-tab="mailchimp">Mailchimp</button>
				<button type="button" class="mailpn-import-tab" data-tab="mailpoet">MailPoet</button>
				<button type="button" class="mailpn-import-tab" data-tab="klaviyo">Klaviyo</button>
				<button type="button" class="mailpn-import-tab" data-tab="brevo">Brevo</button>
				<button type="button" class="mailpn-import-tab" data-tab="coming-soon" disabled><?php esc_html_e('More coming soon', 'mailpn'); ?></button>
			</div>

			<!-- Tab: ActiveCampaign -->
			<div class="mailpn-import-tab-content active" id="mailpn-import-tab-activecampaign">

				<!-- Connection card -->
				<div class="mailpn-import-connection-card">
					<div class="mailpn-import-connection-header">
						<span class="material-icons-outlined">cloud_sync</span>
						<h2><?php esc_html_e('ActiveCampaign Connection', 'mailpn'); ?></h2>
					</div>
					<div class="mailpn-import-connection-body">
						<?php if ($has_credentials) : ?>
							<div class="mailpn-import-connection-status" id="mailpn-ac-connection-card-status">
								<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Checking connection...', 'mailpn'); ?></span>
							</div>
							<p class="mailpn-import-api-url"><?php echo esc_html($ac_api_url); ?></p>
						<?php else : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('API credentials not configured.', 'mailpn'); ?>
								</span>
							</div>
							<p>
								<?php
								printf(
									/* translators: %s: link to settings page */
									esc_html__('Configure your ActiveCampaign API URL and Key in %s first.', 'mailpn'),
									'<a href="' . esc_url(admin_url('admin.php?page=mailpn_options')) . '">' . esc_html__('Settings', 'mailpn') . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<button type="button" id="mailpn-ac-test-connection" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $has_credentials ? '' : 'disabled'; ?>>
							
							<?php esc_html_e('Test Connection', 'mailpn'); ?>
						</button>
					</div>
				</div>

				<!-- Import history -->
				<div class="mailpn-import-history-card">
					<h3><?php esc_html_e('Import History', 'mailpn'); ?></h3>
					<div id="mailpn-import-history-content">
						<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading history...', 'mailpn'); ?></span>
					</div>
				</div>

				<!-- New import section -->
				<div class="mailpn-import-new-card">
					<h3><?php esc_html_e('New Import', 'mailpn'); ?></h3>
					<p><?php esc_html_e('Import contacts and campaigns from your ActiveCampaign account.', 'mailpn'); ?></p>
					<button type="button" id="mailpn-import-start-wizard" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $has_credentials ? '' : 'disabled'; ?>>
						
						<?php esc_html_e('Start New Import', 'mailpn'); ?>
					</button>
				</div>

				<!-- Wizard (hidden by default) -->
				<div id="mailpn-import-wizard" class="mailpn-import-wizard mailpn-display-none-soft">
					<div class="mailpn-import-steps">
						<span class="mailpn-import-step-indicator active" id="mailpn-import-indicator-1">1</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator" id="mailpn-import-indicator-2">2</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator" id="mailpn-import-indicator-3">3</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator" id="mailpn-import-indicator-4">4</span>
					</div>

					<div id="mailpn-import-step-1" class="mailpn-import-step-content">
						<h3><?php esc_html_e('Select What to Import', 'mailpn'); ?></h3>
						<div id="mailpn-import-summary-content">
							<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading data from ActiveCampaign...', 'mailpn'); ?></span>
						</div>
						<div class="mailpn-import-notifications-option" style="margin-top:16px;">
							<label class="mailpn-import-check-item">
								<input type="checkbox" id="mailpn-ac-enable-notifications" value="1">
							</label>
							<p class="mailpn-color-muted" style="font-size:12px;margin:6px 0 0 28px;"><?php esc_html_e('When unchecked, imported users will not receive emails until manually enabled.', 'mailpn'); ?></p>
						</div>
					</div>

					<div id="mailpn-import-step-2" class="mailpn-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Configure Mapping', 'mailpn'); ?></h3>
						<div id="mailpn-import-mapping-content"></div>
					</div>

					<div id="mailpn-import-step-3" class="mailpn-import-step-content mailpn-display-none-soft">
						<h3 class="mailpn-import-step3-title"><?php esc_html_e('Importing...', 'mailpn'); ?> <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?></h3>
						<div class="mailpn-import-progress-wrapper">
							<div class="mailpn-import-progress-track">
								<div class="mailpn-import-progress-bar" id="mailpn-import-progress-bar"></div>
								<span class="mailpn-import-progress-text" id="mailpn-import-progress-text">0%</span>
							</div>
						</div>
						<div class="mailpn-import-current-type" id="mailpn-import-current-type"></div>
						<div class="mailpn-import-counters">
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Contacts', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-contacts-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-contacts-updated">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-contacts-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-contacts-errors">0</span></div>
							</div>
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Campaigns', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-campaigns-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-campaigns-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-import-campaigns-errors">0</span></div>
							</div>
						</div>
					</div>

					<div id="mailpn-import-step-4" class="mailpn-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Import Complete', 'mailpn'); ?></h3>
						<div id="mailpn-import-summary-final"></div>
					</div>

					<div class="mailpn-import-buttons">
						<div class="mailpn-import-buttons-left">
							<button type="button" id="mailpn-import-btn-prev" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Back', 'mailpn'); ?></button>
							<button type="button" id="mailpn-import-btn-cancel" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Cancel', 'mailpn'); ?></button>
						</div>
						<div class="mailpn-import-buttons-right">
							<button type="button" id="mailpn-import-btn-action" class="mailpn-import-btn mailpn-import-btn-primary mailpn-hidden" disabled> <?php esc_html_e('Next', 'mailpn'); ?></button>
							<button type="button" id="mailpn-import-btn-retry" class="mailpn-import-btn mailpn-import-btn-warning mailpn-hidden"> <?php esc_html_e('Retry', 'mailpn'); ?></button>
						</div>
					</div>
				</div>

			</div>

			<!-- Tab: Mailchimp -->
			<div class="mailpn-import-tab-content" id="mailpn-import-tab-mailchimp" style="display:none;">

				<!-- Connection card -->
				<div class="mailpn-import-connection-card">
					<div class="mailpn-import-connection-header">
						<span class="material-icons-outlined">cloud_sync</span>
						<h2><?php esc_html_e('Mailchimp Connection', 'mailpn'); ?></h2>
					</div>
					<div class="mailpn-import-connection-body">
						<?php if ($mc_has_credentials) : ?>
							<div class="mailpn-import-connection-status" id="mailpn-mc-connection-card-status">
								<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Checking connection...', 'mailpn'); ?></span>
							</div>
							<p class="mailpn-import-api-url"><?php
								/* translators: %s: partially masked API key */
								printf( esc_html__('API Key: %s', 'mailpn'), esc_html( substr($mc_api_key, 0, 4) . '••••••••-' . MAILPN_Import_Mailchimp::extract_dc($mc_api_key) ) );
							?></p>
						<?php else : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('API credentials not configured.', 'mailpn'); ?>
								</span>
							</div>
							<p>
								<?php
								printf(
									/* translators: %s: link to settings page */
									esc_html__('Configure your Mailchimp API Key in %s first.', 'mailpn'),
									'<a href="' . esc_url(admin_url('admin.php?page=mailpn_options')) . '">' . esc_html__('Settings', 'mailpn') . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<button type="button" id="mailpn-mc-test-connection" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $mc_has_credentials ? '' : 'disabled'; ?>>
							
							<?php esc_html_e('Test Connection', 'mailpn'); ?>
						</button>
					</div>
				</div>

				<!-- Import history -->
				<div class="mailpn-import-history-card">
					<h3><?php esc_html_e('Import History', 'mailpn'); ?></h3>
					<div id="mailpn-mc-import-history-content">
						<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading history...', 'mailpn'); ?></span>
					</div>
				</div>

				<!-- New import section -->
				<div class="mailpn-mc-import-new-card mailpn-import-new-card">
					<h3><?php esc_html_e('New Import', 'mailpn'); ?></h3>
					<p><?php esc_html_e('Import contacts and campaigns from your Mailchimp account.', 'mailpn'); ?></p>
					<button type="button" id="mailpn-mc-import-start-wizard" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $mc_has_credentials ? '' : 'disabled'; ?>>
						
						<?php esc_html_e('Start New Import', 'mailpn'); ?>
					</button>
				</div>

				<!-- Wizard (hidden by default) -->
				<div id="mailpn-mc-import-wizard" class="mailpn-import-wizard mailpn-display-none-soft">
					<div class="mailpn-import-steps">
						<span class="mailpn-import-step-indicator mailpn-mc-import-step-indicator active" id="mailpn-mc-import-indicator-1">1</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mc-import-step-indicator" id="mailpn-mc-import-indicator-2">2</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mc-import-step-indicator" id="mailpn-mc-import-indicator-3">3</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mc-import-step-indicator" id="mailpn-mc-import-indicator-4">4</span>
					</div>

					<div id="mailpn-mc-import-step-1" class="mailpn-import-step-content mailpn-mc-import-step-content">
						<h3><?php esc_html_e('Select What to Import', 'mailpn'); ?></h3>
						<div id="mailpn-mc-import-summary-content">
							<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading data from Mailchimp...', 'mailpn'); ?></span>
						</div>
						<div class="mailpn-import-notifications-option" style="margin-top:16px;">
							<label class="mailpn-import-check-item">
								<input type="checkbox" id="mailpn-mc-enable-notifications" value="1">
							</label>
							<p class="mailpn-color-muted" style="font-size:12px;margin:6px 0 0 28px;"><?php esc_html_e('When unchecked, imported users will not receive emails until manually enabled.', 'mailpn'); ?></p>
						</div>
					</div>

					<div id="mailpn-mc-import-step-2" class="mailpn-import-step-content mailpn-mc-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Configure Mapping', 'mailpn'); ?></h3>
						<div id="mailpn-mc-import-mapping-content"></div>
					</div>

					<div id="mailpn-mc-import-step-3" class="mailpn-import-step-content mailpn-mc-import-step-content mailpn-display-none-soft">
						<h3 class="mailpn-import-step3-title"><?php esc_html_e('Importing...', 'mailpn'); ?> <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?></h3>
						<div class="mailpn-import-progress-wrapper">
							<div class="mailpn-import-progress-track">
								<div class="mailpn-import-progress-bar" id="mailpn-mc-import-progress-bar"></div>
								<span class="mailpn-import-progress-text" id="mailpn-mc-import-progress-text">0%</span>
							</div>
						</div>
						<div class="mailpn-import-current-type" id="mailpn-mc-import-current-type"></div>
						<div class="mailpn-import-counters">
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Contacts', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-contacts-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-contacts-updated">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-contacts-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-contacts-errors">0</span></div>
							</div>
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Campaigns', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-campaigns-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-campaigns-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mc-import-campaigns-errors">0</span></div>
							</div>
						</div>
					</div>

					<div id="mailpn-mc-import-step-4" class="mailpn-import-step-content mailpn-mc-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Import Complete', 'mailpn'); ?></h3>
						<div id="mailpn-mc-import-summary-final"></div>
					</div>

					<div class="mailpn-import-buttons">
						<div class="mailpn-import-buttons-left">
							<button type="button" id="mailpn-mc-import-btn-prev" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Back', 'mailpn'); ?></button>
							<button type="button" id="mailpn-mc-import-btn-cancel" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Cancel', 'mailpn'); ?></button>
						</div>
						<div class="mailpn-import-buttons-right">
							<button type="button" id="mailpn-mc-import-btn-action" class="mailpn-import-btn mailpn-import-btn-primary mailpn-hidden" disabled> <?php esc_html_e('Next', 'mailpn'); ?></button>
							<button type="button" id="mailpn-mc-import-btn-retry" class="mailpn-import-btn mailpn-import-btn-warning mailpn-hidden"> <?php esc_html_e('Retry', 'mailpn'); ?></button>
						</div>
					</div>
				</div>

			</div>

			<!-- Tab: MailPoet -->
			<div class="mailpn-import-tab-content" id="mailpn-import-tab-mailpoet" style="display:none;">

				<!-- Connection card -->
				<div class="mailpn-import-connection-card">
					<div class="mailpn-import-connection-header">
						<span class="material-icons-outlined">cloud_sync</span>
						<h2><?php esc_html_e('MailPoet Connection', 'mailpn'); ?></h2>
					</div>
					<div class="mailpn-import-connection-body">
						<?php if ($mp_is_available) : ?>
							<div class="mailpn-import-connection-status" id="mailpn-mp-connection-card-status">
								<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Checking connection...', 'mailpn'); ?></span>
							</div>
							<p class="mailpn-import-api-url"><?php esc_html_e('Using local MailPoet plugin data.', 'mailpn'); ?></p>
						<?php elseif ($mp_enabled && !MAILPN_Import_MailPoet::is_available()) : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('MailPoet plugin is not active.', 'mailpn'); ?>
								</span>
							</div>
							<p><?php esc_html_e('Please install and activate the MailPoet plugin to use this import source.', 'mailpn'); ?></p>
						<?php else : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('MailPoet integration not enabled.', 'mailpn'); ?>
								</span>
							</div>
							<p>
								<?php
								printf(
									/* translators: %s: link to settings page */
									esc_html__('Enable the MailPoet integration in %s first.', 'mailpn'),
									'<a href="' . esc_url(admin_url('admin.php?page=mailpn_options')) . '">' . esc_html__('Settings', 'mailpn') . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<button type="button" id="mailpn-mp-test-connection" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $mp_is_available ? '' : 'disabled'; ?>>
							
							<?php esc_html_e('Test Connection', 'mailpn'); ?>
						</button>
					</div>
				</div>

				<!-- Import history -->
				<div class="mailpn-import-history-card">
					<h3><?php esc_html_e('Import History', 'mailpn'); ?></h3>
					<div id="mailpn-mp-import-history-content">
						<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading history...', 'mailpn'); ?></span>
					</div>
				</div>

				<!-- New import section -->
				<div class="mailpn-mp-import-new-card mailpn-import-new-card">
					<h3><?php esc_html_e('New Import', 'mailpn'); ?></h3>
					<p><?php esc_html_e('Import subscribers and newsletters from your MailPoet plugin.', 'mailpn'); ?></p>
					<button type="button" id="mailpn-mp-import-start-wizard" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $mp_is_available ? '' : 'disabled'; ?>>
						
						<?php esc_html_e('Start New Import', 'mailpn'); ?>
					</button>
				</div>

				<!-- Wizard (hidden by default) -->
				<div id="mailpn-mp-import-wizard" class="mailpn-import-wizard mailpn-display-none-soft">
					<div class="mailpn-import-steps">
						<span class="mailpn-import-step-indicator mailpn-mp-import-step-indicator active" id="mailpn-mp-import-indicator-1">1</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mp-import-step-indicator" id="mailpn-mp-import-indicator-2">2</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mp-import-step-indicator" id="mailpn-mp-import-indicator-3">3</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-mp-import-step-indicator" id="mailpn-mp-import-indicator-4">4</span>
					</div>

					<div id="mailpn-mp-import-step-1" class="mailpn-import-step-content mailpn-mp-import-step-content">
						<h3><?php esc_html_e('Select What to Import', 'mailpn'); ?></h3>
						<div id="mailpn-mp-import-summary-content">
							<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading data from MailPoet...', 'mailpn'); ?></span>
						</div>
						<div class="mailpn-import-notifications-option" style="margin-top:16px;">
							<label class="mailpn-import-check-item">
								<input type="checkbox" id="mailpn-mp-enable-notifications" value="1">
							</label>
							<p class="mailpn-color-muted" style="font-size:12px;margin:6px 0 0 28px;"><?php esc_html_e('When unchecked, imported users will not receive emails until manually enabled.', 'mailpn'); ?></p>
						</div>
					</div>

					<div id="mailpn-mp-import-step-2" class="mailpn-import-step-content mailpn-mp-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Configure Mapping', 'mailpn'); ?></h3>
						<div id="mailpn-mp-import-mapping-content"></div>
					</div>

					<div id="mailpn-mp-import-step-3" class="mailpn-import-step-content mailpn-mp-import-step-content mailpn-display-none-soft">
						<h3 class="mailpn-import-step3-title"><?php esc_html_e('Importing...', 'mailpn'); ?> <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?></h3>
						<div class="mailpn-import-progress-wrapper">
							<div class="mailpn-import-progress-track">
								<div class="mailpn-import-progress-bar" id="mailpn-mp-import-progress-bar"></div>
								<span class="mailpn-import-progress-text" id="mailpn-mp-import-progress-text">0%</span>
							</div>
						</div>
						<div class="mailpn-import-current-type" id="mailpn-mp-import-current-type"></div>
						<div class="mailpn-import-counters">
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Subscribers', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-contacts-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-contacts-updated">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-contacts-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-contacts-errors">0</span></div>
							</div>
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Newsletters', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-campaigns-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-campaigns-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-mp-import-campaigns-errors">0</span></div>
							</div>
						</div>
					</div>

					<div id="mailpn-mp-import-step-4" class="mailpn-import-step-content mailpn-mp-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Import Complete', 'mailpn'); ?></h3>
						<div id="mailpn-mp-import-summary-final"></div>
					</div>

					<div class="mailpn-import-buttons">
						<div class="mailpn-import-buttons-left">
							<button type="button" id="mailpn-mp-import-btn-prev" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Back', 'mailpn'); ?></button>
							<button type="button" id="mailpn-mp-import-btn-cancel" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Cancel', 'mailpn'); ?></button>
						</div>
						<div class="mailpn-import-buttons-right">
							<button type="button" id="mailpn-mp-import-btn-action" class="mailpn-import-btn mailpn-import-btn-primary mailpn-hidden" disabled> <?php esc_html_e('Next', 'mailpn'); ?></button>
							<button type="button" id="mailpn-mp-import-btn-retry" class="mailpn-import-btn mailpn-import-btn-warning mailpn-hidden"> <?php esc_html_e('Retry', 'mailpn'); ?></button>
						</div>
					</div>
				</div>

			</div>

			<!-- Tab: Klaviyo -->
			<div class="mailpn-import-tab-content" id="mailpn-import-tab-klaviyo" style="display:none;">

				<!-- Connection card -->
				<div class="mailpn-import-connection-card">
					<div class="mailpn-import-connection-header">
						<span class="material-icons-outlined">cloud_sync</span>
						<h2><?php esc_html_e('Klaviyo Connection', 'mailpn'); ?></h2>
					</div>
					<div class="mailpn-import-connection-body">
						<?php if ($kl_has_credentials) : ?>
							<div class="mailpn-import-connection-status" id="mailpn-kl-connection-card-status">
								<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Checking connection...', 'mailpn'); ?></span>
							</div>
							<p class="mailpn-import-api-url"><?php
								/* translators: %s: partially masked API key */
								printf( esc_html__('API Key: %s', 'mailpn'), esc_html( substr($kl_api_key, 0, 6) . '••••••••' ) );
							?></p>
						<?php else : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('API credentials not configured.', 'mailpn'); ?>
								</span>
							</div>
							<p>
								<?php
								printf(
									/* translators: %s: link to settings page */
									esc_html__('Configure your Klaviyo API Key in %s first.', 'mailpn'),
									'<a href="' . esc_url(admin_url('admin.php?page=mailpn_options')) . '">' . esc_html__('Settings', 'mailpn') . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<button type="button" id="mailpn-kl-test-connection" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $kl_has_credentials ? '' : 'disabled'; ?>>
							
							<?php esc_html_e('Test Connection', 'mailpn'); ?>
						</button>
					</div>
				</div>

				<!-- Import history -->
				<div class="mailpn-import-history-card">
					<h3><?php esc_html_e('Import History', 'mailpn'); ?></h3>
					<div id="mailpn-kl-import-history-content">
						<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading history...', 'mailpn'); ?></span>
					</div>
				</div>

				<!-- New import section -->
				<div class="mailpn-kl-import-new-card mailpn-import-new-card">
					<h3><?php esc_html_e('New Import', 'mailpn'); ?></h3>
					<p><?php esc_html_e('Import contacts and campaigns from your Klaviyo account.', 'mailpn'); ?></p>
					<button type="button" id="mailpn-kl-import-start-wizard" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $kl_has_credentials ? '' : 'disabled'; ?>>
						
						<?php esc_html_e('Start New Import', 'mailpn'); ?>
					</button>
				</div>

				<!-- Wizard (hidden by default) -->
				<div id="mailpn-kl-import-wizard" class="mailpn-import-wizard mailpn-display-none-soft">
					<div class="mailpn-import-steps">
						<span class="mailpn-import-step-indicator mailpn-kl-import-step-indicator active" id="mailpn-kl-import-indicator-1">1</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-kl-import-step-indicator" id="mailpn-kl-import-indicator-2">2</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-kl-import-step-indicator" id="mailpn-kl-import-indicator-3">3</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-kl-import-step-indicator" id="mailpn-kl-import-indicator-4">4</span>
					</div>

					<div id="mailpn-kl-import-step-1" class="mailpn-import-step-content mailpn-kl-import-step-content">
						<h3><?php esc_html_e('Select What to Import', 'mailpn'); ?></h3>
						<div id="mailpn-kl-import-summary-content">
							<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading data from Klaviyo...', 'mailpn'); ?></span>
						</div>
						<div class="mailpn-import-notifications-option" style="margin-top:16px;">
							<label class="mailpn-import-check-item">
								<input type="checkbox" id="mailpn-kl-enable-notifications" value="1">
							</label>
							<p class="mailpn-color-muted" style="font-size:12px;margin:6px 0 0 28px;"><?php esc_html_e('When unchecked, imported users will not receive emails until manually enabled.', 'mailpn'); ?></p>
						</div>
					</div>

					<div id="mailpn-kl-import-step-2" class="mailpn-import-step-content mailpn-kl-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Configure Mapping', 'mailpn'); ?></h3>
						<div id="mailpn-kl-import-mapping-content"></div>
					</div>

					<div id="mailpn-kl-import-step-3" class="mailpn-import-step-content mailpn-kl-import-step-content mailpn-display-none-soft">
						<h3 class="mailpn-import-step3-title"><?php esc_html_e('Importing...', 'mailpn'); ?> <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?></h3>
						<div class="mailpn-import-progress-wrapper">
							<div class="mailpn-import-progress-track">
								<div class="mailpn-import-progress-bar" id="mailpn-kl-import-progress-bar"></div>
								<span class="mailpn-import-progress-text" id="mailpn-kl-import-progress-text">0%</span>
							</div>
						</div>
						<div class="mailpn-import-current-type" id="mailpn-kl-import-current-type"></div>
						<div class="mailpn-import-counters">
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Contacts', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-contacts-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-contacts-updated">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-contacts-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-contacts-errors">0</span></div>
							</div>
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Campaigns', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-campaigns-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-campaigns-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-kl-import-campaigns-errors">0</span></div>
							</div>
						</div>
					</div>

					<div id="mailpn-kl-import-step-4" class="mailpn-import-step-content mailpn-kl-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Import Complete', 'mailpn'); ?></h3>
						<div id="mailpn-kl-import-summary-final"></div>
					</div>

					<div class="mailpn-import-buttons">
						<div class="mailpn-import-buttons-left">
							<button type="button" id="mailpn-kl-import-btn-prev" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Back', 'mailpn'); ?></button>
							<button type="button" id="mailpn-kl-import-btn-cancel" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Cancel', 'mailpn'); ?></button>
						</div>
						<div class="mailpn-import-buttons-right">
							<button type="button" id="mailpn-kl-import-btn-action" class="mailpn-import-btn mailpn-import-btn-primary mailpn-hidden" disabled> <?php esc_html_e('Next', 'mailpn'); ?></button>
							<button type="button" id="mailpn-kl-import-btn-retry" class="mailpn-import-btn mailpn-import-btn-warning mailpn-hidden"> <?php esc_html_e('Retry', 'mailpn'); ?></button>
						</div>
					</div>
				</div>

			</div>

			<!-- Tab: Brevo -->
			<div class="mailpn-import-tab-content" id="mailpn-import-tab-brevo" style="display:none;">

				<!-- Connection card -->
				<div class="mailpn-import-connection-card">
					<div class="mailpn-import-connection-header">
						<span class="material-icons-outlined">cloud_sync</span>
						<h2><?php esc_html_e('Brevo Connection', 'mailpn'); ?></h2>
					</div>
					<div class="mailpn-import-connection-body">
						<?php if ($br_has_credentials) : ?>
							<div class="mailpn-import-connection-status" id="mailpn-br-connection-card-status">
								<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Checking connection...', 'mailpn'); ?></span>
							</div>
							<p class="mailpn-import-api-url"><?php
								/* translators: %s: partially masked API key */
								printf( esc_html__('API Key: %s', 'mailpn'), esc_html( substr($br_api_key, 0, 8) . '••••••••' ) );
							?></p>
						<?php else : ?>
							<div class="mailpn-import-connection-status">
								<span class="mailpn-import-error">
									<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">warning</span>
									<?php esc_html_e('API credentials not configured.', 'mailpn'); ?>
								</span>
							</div>
							<p>
								<?php
								printf(
									/* translators: %s: link to settings page */
									esc_html__('Configure your Brevo API Key in %s first.', 'mailpn'),
									'<a href="' . esc_url(admin_url('admin.php?page=mailpn_options')) . '">' . esc_html__('Settings', 'mailpn') . '</a>'
								);
								?>
							</p>
						<?php endif; ?>
						<button type="button" id="mailpn-br-test-connection" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $br_has_credentials ? '' : 'disabled'; ?>>
							
							<?php esc_html_e('Test Connection', 'mailpn'); ?>
						</button>
					</div>
				</div>

				<!-- Import history -->
				<div class="mailpn-import-history-card">
					<h3><?php esc_html_e('Import History', 'mailpn'); ?></h3>
					<div id="mailpn-br-import-history-content">
						<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading history...', 'mailpn'); ?></span>
					</div>
				</div>

				<!-- New import section -->
				<div class="mailpn-br-import-new-card mailpn-import-new-card">
					<h3><?php esc_html_e('New Import', 'mailpn'); ?></h3>
					<p><?php esc_html_e('Import contacts and campaigns from your Brevo account.', 'mailpn'); ?></p>
					<button type="button" id="mailpn-br-import-start-wizard" class="mailpn-import-btn mailpn-import-btn-primary" <?php echo $br_has_credentials ? '' : 'disabled'; ?>>
						
						<?php esc_html_e('Start New Import', 'mailpn'); ?>
					</button>
				</div>

				<!-- Wizard (hidden by default) -->
				<div id="mailpn-br-import-wizard" class="mailpn-import-wizard mailpn-display-none-soft">
					<div class="mailpn-import-steps">
						<span class="mailpn-import-step-indicator mailpn-br-import-step-indicator active" id="mailpn-br-import-indicator-1">1</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-br-import-step-indicator" id="mailpn-br-import-indicator-2">2</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-br-import-step-indicator" id="mailpn-br-import-indicator-3">3</span>
						<span class="mailpn-import-step-line"></span>
						<span class="mailpn-import-step-indicator mailpn-br-import-step-indicator" id="mailpn-br-import-indicator-4">4</span>
					</div>

					<div id="mailpn-br-import-step-1" class="mailpn-import-step-content mailpn-br-import-step-content">
						<h3><?php esc_html_e('Select What to Import', 'mailpn'); ?></h3>
						<div id="mailpn-br-import-summary-content">
							<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading data from Brevo...', 'mailpn'); ?></span>
						</div>
						<div class="mailpn-import-notifications-option" style="margin-top:16px;">
							<label class="mailpn-import-check-item">
								<input type="checkbox" id="mailpn-br-enable-notifications" value="1">
							</label>
							<p class="mailpn-color-muted" style="font-size:12px;margin:6px 0 0 28px;"><?php esc_html_e('When unchecked, imported users will not receive emails until manually enabled.', 'mailpn'); ?></p>
						</div>
					</div>

					<div id="mailpn-br-import-step-2" class="mailpn-import-step-content mailpn-br-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Configure Mapping', 'mailpn'); ?></h3>
						<div id="mailpn-br-import-mapping-content"></div>
					</div>

					<div id="mailpn-br-import-step-3" class="mailpn-import-step-content mailpn-br-import-step-content mailpn-display-none-soft">
						<h3 class="mailpn-import-step3-title"><?php esc_html_e('Importing...', 'mailpn'); ?> <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?></h3>
						<div class="mailpn-import-progress-wrapper">
							<div class="mailpn-import-progress-track">
								<div class="mailpn-import-progress-bar" id="mailpn-br-import-progress-bar"></div>
								<span class="mailpn-import-progress-text" id="mailpn-br-import-progress-text">0%</span>
							</div>
						</div>
						<div class="mailpn-import-current-type" id="mailpn-br-import-current-type"></div>
						<div class="mailpn-import-counters">
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Contacts', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-contacts-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-contacts-updated">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-contacts-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-contacts-errors">0</span></div>
							</div>
							<div class="mailpn-import-counter-group">
								<h4><?php esc_html_e('Campaigns', 'mailpn'); ?></h4>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-campaigns-created">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-campaigns-skipped">0</span></div>
								<div class="mailpn-import-counter-row"><span id="mailpn-br-import-campaigns-errors">0</span></div>
							</div>
						</div>
					</div>

					<div id="mailpn-br-import-step-4" class="mailpn-import-step-content mailpn-br-import-step-content mailpn-display-none-soft">
						<h3><?php esc_html_e('Import Complete', 'mailpn'); ?></h3>
						<div id="mailpn-br-import-summary-final"></div>
					</div>

					<div class="mailpn-import-buttons">
						<div class="mailpn-import-buttons-left">
							<button type="button" id="mailpn-br-import-btn-prev" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Back', 'mailpn'); ?></button>
							<button type="button" id="mailpn-br-import-btn-cancel" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-hidden"> <?php esc_html_e('Cancel', 'mailpn'); ?></button>
						</div>
						<div class="mailpn-import-buttons-right">
							<button type="button" id="mailpn-br-import-btn-action" class="mailpn-import-btn mailpn-import-btn-primary mailpn-hidden" disabled> <?php esc_html_e('Next', 'mailpn'); ?></button>
							<button type="button" id="mailpn-br-import-btn-retry" class="mailpn-import-btn mailpn-import-btn-warning mailpn-hidden"> <?php esc_html_e('Retry', 'mailpn'); ?></button>
						</div>
					</div>
				</div>

			</div>

			<!-- Tab: Coming soon -->
			<div class="mailpn-import-tab-content" id="mailpn-import-tab-coming-soon" style="display:none;">
				<p><?php esc_html_e('More import sources will be available in future updates.', 'mailpn'); ?></p>
			</div>
		</div>
		<?php

		wp_enqueue_style('mailpn-import', MAILPN_URL . 'assets/css/admin/mailpn-import.css', [], MAILPN_VERSION, 'all');

		wp_enqueue_script(
			'mailpn-import',
			MAILPN_URL . 'assets/js/admin/mailpn-import.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-import', 'mailpnImport', [
			'ajaxUrl'        => admin_url('admin-ajax.php'),
			'nonce'          => wp_create_nonce('mailpn-admin-nonce'),
			'hasCredentials' => $has_credentials,
			'i18n'           => [
				'testing'            => __('Testing connection...', 'mailpn'),
				'connectionSuccess'  => __('Connection successful!', 'mailpn'),
				'connectionFailed'   => __('Connection failed.', 'mailpn'),
				'networkError'       => __('Network error. Please try again.', 'mailpn'),
				'loadingData'        => __('Loading data from ActiveCampaign...', 'mailpn'),
				'loadingMapping'     => __('Loading lists and tags...', 'mailpn'),
				'contacts'           => __('Contacts', 'mailpn'),
				'campaigns'          => __('Campaigns', 'mailpn'),
				'listRoleMapping'    => __('Map ActiveCampaign Lists to WordPress Roles', 'mailpn'),
				'acList'             => __('ActiveCampaign List', 'mailpn'),
				'wpRole'             => __('WordPress Role', 'mailpn'),
				'subscriber'         => __('Subscriber', 'mailpn'),
				'tagsFound'          => __('Tags found in ActiveCampaign', 'mailpn'),
				'noMappingNeeded'    => __('No lists or tags found. Contacts will be imported as subscribers.', 'mailpn'),
				'importingContacts'  => __('Importing contacts...', 'mailpn'),
				'importingCampaigns' => __('Importing campaigns...', 'mailpn'),
				'created'            => __('Created', 'mailpn'),
				'updated'            => __('Updated', 'mailpn'),
				'skipped'            => __('Skipped', 'mailpn'),
				'errorsLabel'        => __('Errors', 'mailpn'),
				'noHistory'          => __('No imports have been performed yet.', 'mailpn'),
				'importedContacts'   => __('Imported contacts', 'mailpn'),
				'importedCampaigns'  => __('Imported campaigns', 'mailpn'),
				'lastImport'         => __('Last import', 'mailpn'),
				'loadingHistory'     => __('Loading history...', 'mailpn'),
				'connected'          => __('Connected', 'mailpn'),
				'notConfigured'      => __('Not configured', 'mailpn'),
				'next'               => __('Next', 'mailpn'),
				'startImport'        => __('Start Import', 'mailpn'),
				'done'               => __('Done', 'mailpn'),
			],
		]);

		wp_enqueue_script(
			'mailpn-import-mc',
			MAILPN_URL . 'assets/js/admin/mailpn-import-mc.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-import-mc', 'mailpnImportMC', [
			'ajaxUrl'        => admin_url('admin-ajax.php'),
			'nonce'          => wp_create_nonce('mailpn-admin-nonce'),
			'hasCredentials' => $mc_has_credentials,
			'i18n'           => [
				'testing'            => __('Testing connection...', 'mailpn'),
				'connectionSuccess'  => __('Connection successful!', 'mailpn'),
				'connectionFailed'   => __('Connection failed.', 'mailpn'),
				'networkError'       => __('Network error. Please try again.', 'mailpn'),
				'loadingData'        => __('Loading data from Mailchimp...', 'mailpn'),
				'loadingMapping'     => __('Loading lists and tags...', 'mailpn'),
				'contacts'           => __('Contacts', 'mailpn'),
				'campaigns'          => __('Campaigns', 'mailpn'),
				'listRoleMapping'    => __('Map Mailchimp Audiences to WordPress Roles', 'mailpn'),
				'mcList'             => __('Mailchimp Audience', 'mailpn'),
				'wpRole'             => __('WordPress Role', 'mailpn'),
				'subscriber'         => __('Subscriber', 'mailpn'),
				'tagsFound'          => __('Tags found in Mailchimp', 'mailpn'),
				'noMappingNeeded'    => __('No lists or tags found. Contacts will be imported as subscribers.', 'mailpn'),
				'importingContacts'  => __('Importing contacts...', 'mailpn'),
				'importingCampaigns' => __('Importing campaigns...', 'mailpn'),
				'created'            => __('Created', 'mailpn'),
				'updated'            => __('Updated', 'mailpn'),
				'skipped'            => __('Skipped', 'mailpn'),
				'errorsLabel'        => __('Errors', 'mailpn'),
				'noHistory'          => __('No imports have been performed yet.', 'mailpn'),
				'importedContacts'   => __('Imported contacts', 'mailpn'),
				'importedCampaigns'  => __('Imported campaigns', 'mailpn'),
				'lastImport'         => __('Last import', 'mailpn'),
				'loadingHistory'     => __('Loading history...', 'mailpn'),
				'connected'          => __('Connected', 'mailpn'),
				'notConfigured'      => __('Not configured', 'mailpn'),
				'next'               => __('Next', 'mailpn'),
				'startImport'        => __('Start Import', 'mailpn'),
				'done'               => __('Done', 'mailpn'),
			],
		]);

		wp_enqueue_script(
			'mailpn-import-mp',
			MAILPN_URL . 'assets/js/admin/mailpn-import-mp.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-import-mp', 'mailpnImportMP', [
			'ajaxUrl'     => admin_url('admin-ajax.php'),
			'nonce'       => wp_create_nonce('mailpn-admin-nonce'),
			'isAvailable' => $mp_is_available,
			'i18n'        => [
				'testing'            => __('Checking MailPoet...', 'mailpn'),
				'connectionSuccess'  => __('MailPoet is active and responding!', 'mailpn'),
				'connectionFailed'   => __('Could not connect to MailPoet.', 'mailpn'),
				'networkError'       => __('Network error. Please try again.', 'mailpn'),
				'loadingData'        => __('Loading data from MailPoet...', 'mailpn'),
				'loadingMapping'     => __('Loading lists and tags...', 'mailpn'),
				'contacts'           => __('Subscribers', 'mailpn'),
				'newsletters'        => __('Newsletters', 'mailpn'),
				'campaigns'          => __('Newsletters', 'mailpn'),
				'listRoleMapping'    => __('Map MailPoet Lists to WordPress Roles', 'mailpn'),
				'mpList'             => __('MailPoet List', 'mailpn'),
				'wpRole'             => __('WordPress Role', 'mailpn'),
				'subscriber'         => __('Subscriber', 'mailpn'),
				'tagsFound'          => __('Tags found in MailPoet', 'mailpn'),
				'noMappingNeeded'    => __('No lists or tags found. Subscribers will be imported as subscribers.', 'mailpn'),
				'importingContacts'  => __('Importing subscribers...', 'mailpn'),
				'importingCampaigns' => __('Importing newsletters...', 'mailpn'),
				'created'            => __('Created', 'mailpn'),
				'updated'            => __('Updated', 'mailpn'),
				'skipped'            => __('Skipped', 'mailpn'),
				'errorsLabel'        => __('Errors', 'mailpn'),
				'noHistory'          => __('No imports have been performed yet.', 'mailpn'),
				'importedContacts'   => __('Imported subscribers', 'mailpn'),
				'importedCampaigns'  => __('Imported newsletters', 'mailpn'),
				'lastImport'         => __('Last import', 'mailpn'),
				'loadingHistory'     => __('Loading history...', 'mailpn'),
				'connected'          => __('MailPoet active', 'mailpn'),
				'notConfigured'      => __('Not configured', 'mailpn'),
				'next'               => __('Next', 'mailpn'),
				'startImport'        => __('Start Import', 'mailpn'),
				'done'               => __('Done', 'mailpn'),
			],
		]);

		wp_enqueue_script(
			'mailpn-import-kl',
			MAILPN_URL . 'assets/js/admin/mailpn-import-kl.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-import-kl', 'mailpnImportKL', [
			'ajaxUrl'        => admin_url('admin-ajax.php'),
			'nonce'          => wp_create_nonce('mailpn-admin-nonce'),
			'hasCredentials' => $kl_has_credentials,
			'i18n'           => [
				'testing'            => __('Testing connection...', 'mailpn'),
				'connectionSuccess'  => __('Connection successful!', 'mailpn'),
				'connectionFailed'   => __('Connection failed.', 'mailpn'),
				'networkError'       => __('Network error. Please try again.', 'mailpn'),
				'loadingData'        => __('Loading data from Klaviyo...', 'mailpn'),
				'loadingMapping'     => __('Loading lists and tags...', 'mailpn'),
				'contacts'           => __('Contacts', 'mailpn'),
				'campaigns'          => __('Campaigns', 'mailpn'),
				'listRoleMapping'    => __('Map Klaviyo Lists to WordPress Roles', 'mailpn'),
				'klList'             => __('Klaviyo List', 'mailpn'),
				'wpRole'             => __('WordPress Role', 'mailpn'),
				'subscriber'         => __('Subscriber', 'mailpn'),
				'tagsFound'          => __('Tags found in Klaviyo', 'mailpn'),
				'noMappingNeeded'    => __('No lists or tags found. Contacts will be imported as subscribers.', 'mailpn'),
				'importingContacts'  => __('Importing contacts...', 'mailpn'),
				'importingCampaigns' => __('Importing campaigns...', 'mailpn'),
				'created'            => __('Created', 'mailpn'),
				'updated'            => __('Updated', 'mailpn'),
				'skipped'            => __('Skipped', 'mailpn'),
				'errorsLabel'        => __('Errors', 'mailpn'),
				'noHistory'          => __('No imports have been performed yet.', 'mailpn'),
				'importedContacts'   => __('Imported contacts', 'mailpn'),
				'importedCampaigns'  => __('Imported campaigns', 'mailpn'),
				'lastImport'         => __('Last import', 'mailpn'),
				'loadingHistory'     => __('Loading history...', 'mailpn'),
				'connected'          => __('Connected', 'mailpn'),
				'notConfigured'      => __('Not configured', 'mailpn'),
				'next'               => __('Next', 'mailpn'),
				'startImport'        => __('Start Import', 'mailpn'),
				'done'               => __('Done', 'mailpn'),
			],
		]);

		wp_enqueue_script(
			'mailpn-import-br',
			MAILPN_URL . 'assets/js/admin/mailpn-import-br.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-import-br', 'mailpnImportBR', [
			'ajaxUrl'        => admin_url('admin-ajax.php'),
			'nonce'          => wp_create_nonce('mailpn-admin-nonce'),
			'hasCredentials' => $br_has_credentials,
			'i18n'           => [
				'testing'            => __('Testing connection...', 'mailpn'),
				'connectionSuccess'  => __('Connection successful!', 'mailpn'),
				'connectionFailed'   => __('Connection failed.', 'mailpn'),
				'networkError'       => __('Network error. Please try again.', 'mailpn'),
				'loadingData'        => __('Loading data from Brevo...', 'mailpn'),
				'loadingMapping'     => __('Loading lists and tags...', 'mailpn'),
				'contacts'           => __('Contacts', 'mailpn'),
				'campaigns'          => __('Campaigns', 'mailpn'),
				'listRoleMapping'    => __('Map Brevo Lists to WordPress Roles', 'mailpn'),
				'brList'             => __('Brevo List', 'mailpn'),
				'wpRole'             => __('WordPress Role', 'mailpn'),
				'subscriber'         => __('Subscriber', 'mailpn'),
				'tagsFound'          => __('Attributes found in Brevo', 'mailpn'),
				'noMappingNeeded'    => __('No lists found. Contacts will be imported as subscribers.', 'mailpn'),
				'importingContacts'  => __('Importing contacts...', 'mailpn'),
				'importingCampaigns' => __('Importing campaigns...', 'mailpn'),
				'created'            => __('Created', 'mailpn'),
				'updated'            => __('Updated', 'mailpn'),
				'skipped'            => __('Skipped', 'mailpn'),
				'errorsLabel'        => __('Errors', 'mailpn'),
				'noHistory'          => __('No imports have been performed yet.', 'mailpn'),
				'importedContacts'   => __('Imported contacts', 'mailpn'),
				'importedCampaigns'  => __('Imported campaigns', 'mailpn'),
				'lastImport'         => __('Last import', 'mailpn'),
				'loadingHistory'     => __('Loading history...', 'mailpn'),
				'connected'          => __('Connected', 'mailpn'),
				'notConfigured'      => __('Not configured', 'mailpn'),
				'next'               => __('Next', 'mailpn'),
				'startImport'        => __('Start Import', 'mailpn'),
				'done'               => __('Done', 'mailpn'),
			],
		]);
	}

	/**
	 * Distribution Lists page — manage distribution lists and their members.
	 */
	public function mailpn_distribution_lists_page() {
		// The shared BasePN table component is optional: MailPN must work
		// standalone, so load the compatible fallback when BasePN is not
		// active instead of fataling with "Class BASEPN_Tables not found".
		// Lazy load, after every plugin has loaded, avoids any redeclare
		// clash with the real BasePN class.
		if (!class_exists('BASEPN_Tables') && defined('MAILPN_DIR')) {
			require_once MAILPN_DIR . 'includes/class-mailpn-tables-fallback.php';
		}
		?>
		<div class="mailpn-max-width-1000 mailpn-margin-auto mailpn-p-30">
			<div class="mailpn-dl-header">
				<h1 class="mailpn-m-0"><?php esc_html_e('Distribution Lists', 'mailpn'); ?></h1>
				<button type="button" id="mailpn-dl-create-btn" class="mailpn-import-btn mailpn-import-btn-primary mailpn-dl-create-trigger">
					
					<?php esc_html_e('Create List', 'mailpn'); ?>
				</button>
			</div>

			<!-- Lists container -->
			<div id="mailpn-dl-lists-container" class="mailpn-dl-lists-container">
				<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading lists...', 'mailpn'); ?></span>
			</div>

			<!-- Members panel -->
			<div id="mailpn-dl-members-panel" class="mailpn-dl-members-panel mailpn-display-none-soft">
				<div class="mailpn-dl-members-header">
					<h2 id="mailpn-dl-members-title"></h2>
					<button type="button" id="mailpn-dl-members-close" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm">
						 <?php esc_html_e('Close', 'mailpn'); ?>
					</button>
				</div>
				<div id="mailpn-dl-members-content">
					<?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?><span><?php esc_html_e('Loading members...', 'mailpn'); ?></span>
				</div>
			</div>

			<!-- Create/Edit popup (MAILPN_Popups) -->
			<div id="mailpn-dl-modal" class="mailpn-popup mailpn-popup-size-medium mailpn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="mailpn-dl-modal-title">
				<div class="mailpn-popup-content mailpn-p-30">
					<button type="button" id="mailpn-dl-modal-close" class="mailpn-popup-close-wrapper" aria-label="<?php esc_attr_e('Close', 'mailpn'); ?>">
						<span class="material-icons-outlined">close</span>
					</button>
					<div class="mailpn-popup-header">
						<h3 id="mailpn-dl-modal-title"><?php esc_html_e('Create Distribution List', 'mailpn'); ?></h3>
					</div>
					<div class="mailpn-popup-body">
						<label for="mailpn-dl-list-name"><?php esc_html_e('List Name', 'mailpn'); ?></label>
						<input type="text" id="mailpn-dl-list-name" class="mailpn-input mailpn-width-100-percent" placeholder="<?php esc_attr_e('Enter list name...', 'mailpn'); ?>">
					</div>
					<div class="mailpn-popup-footer mailpn-dl-popup-footer">
						<button type="button" id="mailpn-dl-modal-cancel" class="mailpn-import-btn mailpn-import-btn-secondary">
							<?php esc_html_e('Cancel', 'mailpn'); ?>
						</button>
						<button type="button" id="mailpn-dl-modal-save" class="mailpn-import-btn mailpn-import-btn-primary">
							<?php esc_html_e('Save', 'mailpn'); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php

		wp_enqueue_style('mailpn-popups', MAILPN_URL . 'assets/css/mailpn-popups.css', [], MAILPN_VERSION, 'all');

		wp_enqueue_style('mailpn-distribution-lists', MAILPN_URL . 'assets/css/admin/mailpn-distribution-lists.css', [], MAILPN_VERSION, 'all');

		wp_enqueue_script(
			'mailpn-popups',
			MAILPN_URL . 'assets/js/mailpn-popups.js',
			['jquery'],
			MAILPN_VERSION,
			true
		);

		wp_enqueue_script(
			'mailpn-distribution-lists',
			MAILPN_URL . 'assets/js/admin/mailpn-distribution-lists.js',
			['jquery', 'mailpn-popups'],
			MAILPN_VERSION,
			true
		);

		wp_localize_script('mailpn-distribution-lists', 'mailpnDL', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce'   => wp_create_nonce('mailpn-admin-nonce'),
			'i18n'    => [
				'loading'          => __('Loading...', 'mailpn'),
				'noLists'          => __('No distribution lists found. Create one to get started.', 'mailpn'),
				'name'             => __('Name', 'mailpn'),
				'source'           => __('Source', 'mailpn'),
				'members'          => __('Members', 'mailpn'),
				'actions'          => __('Actions', 'mailpn'),
				'manual'           => __('Manual', 'mailpn'),
				'activecampaign'   => __('ActiveCampaign', 'mailpn'),
				'mailchimp'        => __('Mailchimp', 'mailpn'),
				'mailpoet'         => __('MailPoet', 'mailpn'),
				'klaviyo'          => __('Klaviyo', 'mailpn'),
				'brevo'            => __('Brevo', 'mailpn'),
				'view'             => __('View', 'mailpn'),
				'deleteList'       => __('Delete', 'mailpn'),
				'confirmDelete'    => __('Are you sure you want to delete this list? Members will be unlinked.', 'mailpn'),
				'noMembers'        => __('No members in this list.', 'mailpn'),
				'email'            => __('Email', 'mailpn'),
				'tags'             => __('Tags', 'mailpn'),
				'remove'           => __('Remove', 'mailpn'),
				'confirmRemove'    => __('Remove this member from the list?', 'mailpn'),
				'networkError'     => __('Network error. Please try again.', 'mailpn'),
				'created'          => __('Created', 'mailpn'),
				'listNameRequired' => __('Please enter a list name.', 'mailpn'),
				'createList'       => __('Create Distribution List', 'mailpn'),
			],
		]);
	}

  public function mailpn_activated_plugin($plugin) {
    if($plugin == 'mailpn/mailpn.php') {
      // Check if this is a fresh activation using transient
      if (get_transient('mailpn_activation_redirect')) {
        // Clear the transient
        delete_transient('mailpn_activation_redirect');
        // Redirect to settings page
        wp_safe_redirect(esc_url(admin_url('admin.php?page=mailpn_options')));
        exit;
      }
    }
  }

  /**
   * Check for activation redirect on admin init
   */
  public function mailpn_admin_init() {
    // Check if this is a fresh activation using transient
    if (get_transient('mailpn_activation_redirect')) {
      // Clear the transient
      delete_transient('mailpn_activation_redirect');
      // Redirect to settings page
      wp_safe_redirect(esc_url(admin_url('admin.php?page=mailpn_options')));
      exit;
    }
  }

  /**
   * Add admin notice and redirect script for fresh activations (fallback)
   */
  public function mailpn_admin_notices() {
    // Check if this is a fresh activation using transient
    if (get_transient('mailpn_activation_redirect')) {
      // Clear the transient immediately to prevent multiple redirects
      delete_transient('mailpn_activation_redirect');
      
      // Add JavaScript redirect
      ?>
      <script type="text/javascript">
        window.location.href = '<?php echo esc_url(admin_url('admin.php?page=mailpn_options')); ?>';
      </script>
      <?php
    }
  }

  public function mailpn_wp_mail_from($email_address) {
    $from_mail = get_option('mailpn_from_email');
    if (!empty($from_mail)) {
      return $from_mail;
    }
    $admin_email = get_option('admin_email');
    return !empty($admin_email) ? $admin_email : $email_address;
  }
  
  public function mailpn_wp_mail_from_name($email_name) {
    $from_name = get_option('mailpn_from_name');
    if (!empty($from_name)) {
      return $from_name;
    }
    $blog_name = get_bloginfo('name');
    return !empty($blog_name) ? $blog_name : $email_name;
  }

  public function mailpn_user_register($user_id) {
    if (get_option('mailpn_new_user_notifications') == 'on') {
      update_user_meta($user_id, 'userspn_notifications', 'on');
    }
    
    // Instead of triggering welcome emails immediately, accumulate the registration
    // for later processing when roles are properly defined
    $this->mailpn_accumulate_user_registration($user_id);

    // Immediately try to process to handle simple registration cases without delay
    $this->mailpn_process_pending_welcome_registrations();
  }
  
  /**
   * Accumulate user registration for later welcome email processing
   *
   * @param int $user_id The user ID
   */
  public function mailpn_accumulate_user_registration($user_id) {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    // Ensure $pending_registrations is always an array
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    // Add this user to pending registrations
    $pending_registrations[] = [
      'user_id' => $user_id,
      'registration_time' => time(),
      'processed' => false
    ];
    
    update_option('mailpn_pending_welcome_registrations', $pending_registrations);
  }
  
  /**
   * Check if a user's email is in the exception lists
   *
   * @param int $user_id The user ID
   * @return bool True if email should be excluded, false otherwise
   */
  public function mailpn_is_email_excepted($user_id) {
    $user = get_userdata($user_id);
    if (!$user) {
      return false;
    }

    return MAILPN_Mailing::mailpn_is_email_address_excepted($user->user_email);
  }

  /**
   * Process pending welcome registrations
   *
   * @param int|null $user_id The user ID (optional)
   * @param string|null $role The role (optional)
   * @param array|null $old_roles The old roles (optional)
   */
  public function mailpn_process_pending_welcome_registrations($user_id = null, $role = null, $old_roles = null) {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    // Ensure $pending_registrations is always an array
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    if (empty($pending_registrations)) {
      return;
    }
    
    
    
    $updated_pending_registrations = [];
    $processed_count = 0;
    $skipped_count = 0;
    
    foreach ($pending_registrations as $registration) {
      // If already processed, keep it for cleanup later
      if ($registration['processed']) {
        $updated_pending_registrations[] = $registration;
        $processed_count++;
        continue;
      }
      
      $reg_user_id = $registration['user_id'];
      $user = get_userdata($reg_user_id);
      
      // If user doesn't exist, discard this registration
      if (!$user) {
        $skipped_count++;
        continue;
      }
      
      
      
      // If user has the newsletter subscriber role, mark as processed and keep
      if (in_array('userspn_newsletter_subscriber', $user->roles)) {
        $registration['processed'] = true;
        $updated_pending_registrations[] = $registration;
        
        $processed_count++;
        continue;
      }
      
      // If user's email is in the exception lists, mark as processed and keep
      if ($this->mailpn_is_email_excepted($reg_user_id)) {
        $registration['processed'] = true;
        $updated_pending_registrations[] = $registration;
        
        $processed_count++;
        continue;
      }
      
      // Try to send welcome emails
      $sent = $this->mailpn_trigger_welcome_emails($reg_user_id);
      
      // If an email was sent, mark as processed
      if ($sent) {
        $registration['processed'] = true;
        
        $processed_count++;
      } else {
        $skipped_count++;
      }
      
      // Always add the registration back to the list (it's either now processed or will be retried)
      $updated_pending_registrations[] = $registration;
    }
    
    
    
    update_option('mailpn_pending_welcome_registrations', $updated_pending_registrations);
  }
  
  /**
   * Process a specific welcome registration
   *
   * @param array $registration The registration data
   * @return bool True if processed successfully, false otherwise
   */
  public function mailpn_process_specific_welcome_registration($registration) {
    $reg_user_id = $registration['user_id'];
    $user = get_userdata($reg_user_id);
    
    // If user doesn't exist, return false
    if (!$user) {
      return false;
    }
    
    // If user has the newsletter subscriber role, mark as processed
    if (in_array('userspn_newsletter_subscriber', $user->roles)) {
      return true;
    }
    
    // If user's email is in the exception lists, mark as processed
    if ($this->mailpn_is_email_excepted($reg_user_id)) {
      return true;
    }
    
    // Try to send welcome emails
    $sent = $this->mailpn_trigger_welcome_emails($reg_user_id);
    
    return $sent;
  }
  
  /**
   * Clean up old processed registrations (older than 7 days)
   */
  public function mailpn_cleanup_old_pending_registrations() {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    // Ensure $pending_registrations is always an array
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    $seven_days_ago = time() - (7 * DAY_IN_SECONDS);
    $cleaned_registrations = [];
    
    foreach ($pending_registrations as $registration) {
      // Keep only recent registrations or unprocessed ones
      if ($registration['registration_time'] > $seven_days_ago || !$registration['processed']) {
        $cleaned_registrations[] = $registration;
      }
    }
    
    update_option('mailpn_pending_welcome_registrations', $cleaned_registrations);
  }

  /**
   * Clean up all processed pending registrations (weekly cleanup)
   */
  public function mailpn_cleanup_processed_pending_registrations() {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    // Ensure $pending_registrations is always an array
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    $cleaned_registrations = [];
    
    foreach ($pending_registrations as $registration) {
      // Keep only unprocessed registrations
      if (!$registration['processed']) {
        $cleaned_registrations[] = $registration;
      }
    }
    
    update_option('mailpn_pending_welcome_registrations', $cleaned_registrations);
  }
  
  /**
   * Trigger welcome emails for newly registered users
   *
   * @param int $user_id The user ID
   */
  public function mailpn_trigger_welcome_emails($user_id) {
    // Check if user's email is in the exception lists
    if ($this->mailpn_is_email_excepted($user_id)) {
      
      return false;
    }
    
    // Get all welcome email templates (include 'draft' so that templates
    // saved as WP drafts still schedule delayed welcome emails)
    $welcome_emails = get_posts([
      'fields' => 'ids',
      'numberposts' => -1,
      'post_type' => 'mailpn_mail',
      'post_status' => ['publish', 'draft'],
      'meta_query' => [
        [
          'key' => 'mailpn_type',
          'value' => 'email_welcome',
          'compare' => '='
        ]
      ]
    ]);
    
    if (empty($welcome_emails)) {
      return false;
    }
    
    
    
    $mailing_plugin = new MAILPN_Mailing();
    $email_queued = false;

    // Collect all matching welcome emails for this user
    $matching_emails = [];
    foreach ($welcome_emails as $email_id) {
      if (!MAILPN_Mailing::mailpn_user_matches_distribution($email_id, $user_id)) {
        continue;
      }
      $matching_emails[] = $email_id;
    }

    if (empty($matching_emails)) {
      return false;
    }

    // Check if any matching email has the priority flag enabled
    $priority_email_id = null;
    foreach ($matching_emails as $email_id) {
      if (get_post_meta($email_id, 'mailpn_welcome_priority', true) === 'on') {
        $priority_email_id = $email_id;
        break;
      }
    }

    // If a priority email was found, only send that one
    $emails_to_send = $priority_email_id ? [$priority_email_id] : $matching_emails;

    foreach ($emails_to_send as $email_id) {
      // Check if delay is enabled for this welcome email
      $delay_enabled = get_post_meta($email_id, 'mailpn_welcome_delay_enabled', true);

      if ($delay_enabled === 'on') {
        // Schedule the email for delayed sending
        $this->mailpn_schedule_delayed_welcome_email($email_id, $user_id);
      } else {
        // Send immediately
        $result = $mailing_plugin->mailpn_queue_add($email_id, $user_id);
      }
      $email_queued = true;
    }

    return $email_queued;
  }
  
  /**
   * Schedule a delayed welcome email
   *
   * @param int $email_id The email template ID
   * @param int $user_id The user ID
   */
  public function mailpn_schedule_delayed_welcome_email($email_id, $user_id) {
    
    
    // Check if user's email is in the exception lists
    if ($this->mailpn_is_email_excepted($user_id)) {
      return;
    }
    
    $delay_value = get_post_meta($email_id, 'mailpn_welcome_delay_value', true);
    $delay_unit = get_post_meta($email_id, 'mailpn_welcome_delay_unit', true);
    
    
    
    if (empty($delay_value) || empty($delay_unit)) {
      return;
    }
    
    // Calculate the delay in seconds
    $delay_seconds = $this->mailpn_calculate_delay_seconds($delay_value, $delay_unit);
    
    
    
    if ($delay_seconds <= 0) {
      return;
    }
    
    // Calculate the scheduled time
    $scheduled_time = time() + $delay_seconds;
    
    
    
    // Get existing scheduled emails
    $scheduled_emails = get_option('mailpn_scheduled_welcome_emails', []);
    
    // Ensure $scheduled_emails is always an array
    if (!is_array($scheduled_emails)) {
      $scheduled_emails = [];
    }
    
    // Add the new scheduled email
    $scheduled_emails[] = [
      'email_id' => $email_id,
      'user_id' => $user_id,
      'scheduled_time' => $scheduled_time,
      'created_time' => time()
    ];
    
    $result = update_option('mailpn_scheduled_welcome_emails', $scheduled_emails);
  }
  
  /**
   * Calculate delay in seconds based on value and unit
   *
   * @param int $value The delay value
   * @param string $unit The delay unit (hours, days, weeks, months, years)
   * @return int The delay in seconds
   */
  public function mailpn_calculate_delay_seconds($value, $unit) {
    $value = intval($value);
    
    switch ($unit) {
      case 'hours':
        return $value * HOUR_IN_SECONDS;
      case 'days':
        return $value * DAY_IN_SECONDS;
      case 'weeks':
        return $value * WEEK_IN_SECONDS;
      case 'months':
        return $value * MONTH_IN_SECONDS;
      case 'years':
        return $value * YEAR_IN_SECONDS;
      default:
        return 0;
    }
  }

  /**
   * Diagnostic function to check pending registrations status
   * This can be called manually to debug why registrations are not being processed
   */
  public function mailpn_diagnose_pending_registrations() {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    if (empty($pending_registrations)) {
      echo "No pending registrations found.\n";
      return;
    }
    
    echo "Found " . count($pending_registrations) . " pending registrations:\n\n";
    
    $unprocessed_count = 0;
    $processed_count = 0;
    
    foreach ($pending_registrations as $index => $registration) {
      $user_id = $registration['user_id'];
      $registration_time = $registration['registration_time'];
      $processed = $registration['processed'];
      $days_old = round((time() - $registration_time) / DAY_IN_SECONDS, 1);
      
      $user = get_userdata($user_id);
      $user_email = $user ? $user->user_email : 'User not found';
      $user_roles = $user ? implode(', ', $user->roles) : 'N/A';
      
      echo "Registration #" . esc_html($index) . ":\n";
      echo "  User ID: " . esc_html($user_id) . "\n";
      echo "  Email: " . esc_html($user_email) . "\n";
      echo "  Roles: " . esc_html($user_roles) . "\n";
      echo "  Registration time: " . esc_html(gmdate('Y-m-d H:i:s', $registration_time)) . " (" . esc_html($days_old) . " days ago)\n";
      echo "  Processed: " . ($processed ? 'Yes' : 'No') . "\n";
      
      if (!$processed) {
        $unprocessed_count++;
        
        // Check why it's not processed
        if (!$user) {
          echo "  Reason: User doesn't exist\n";
        } elseif (in_array('userspn_newsletter_subscriber', $user->roles)) {
          echo "  Reason: User has newsletter subscriber role\n";
        } elseif ($this->mailpn_is_email_excepted($user_id)) {
          echo "  Reason: User email is in exception list\n";
        } else {
          // Check if there are welcome email templates
          $welcome_emails = get_posts([
            'fields' => 'ids',
            'numberposts' => -1,
            'post_type' => 'mailpn_mail',
            'post_status' => 'publish',
            'meta_query' => [
              [
                'key' => 'mailpn_type',
                'value' => 'email_welcome',
                'compare' => '='
              ]
            ]
          ]);
          
          if (empty($welcome_emails)) {
            echo "  Reason: No welcome email templates found\n";
          } else {
            echo "  Reason: Welcome email templates exist but distribution may not match\n";
            echo "  Available templates: " . esc_html(implode(', ', $welcome_emails)) . "\n";
            
            // Check distribution for each template
            foreach ($welcome_emails as $email_id) {
              $distribution = get_post_meta($email_id, 'mailpn_distribution', true);
              echo "    Template " . esc_html($email_id) . " distribution: " . esc_html($distribution) . "\n";
              
              if ($distribution === 'private_role') {
                $user_roles = get_post_meta($email_id, 'mailpn_distribution_role', true);
                echo "    Required roles: " . esc_html(implode(', ', $user_roles)) . "\n";
              } elseif ($distribution === 'private_user') {
                $user_list = get_post_meta($email_id, 'mailpn_distribution_user', true);
                echo "    User list: " . esc_html(implode(', ', $user_list)) . "\n";
              }
            }
          }
        }
      } else {
        $processed_count++;
      }
      
      echo "\n";
    }
    
    echo "Summary:\n";
    echo "  Total registrations: " . intval(count($pending_registrations)) . "\n";
    echo "  Processed: " . esc_html($processed_count) . "\n";
    echo "  Unprocessed: " . esc_html($unprocessed_count) . "\n";
    
    // Check cron status
    $next_cron = wp_next_scheduled('mailpn_cron_ten_minutes');
    if ($next_cron) {
      echo "  Next cron execution: " . esc_html(gmdate('Y-m-d H:i:s', $next_cron)) . "\n";
    } else {
      echo "  Cron not scheduled!\n";
    }
  }

  /**
   * Force process pending registrations manually
   * This can be called to process stuck registrations
   */
  public function mailpn_force_process_pending_registrations() {
    echo "Starting forced processing of pending registrations...\n";
    
    // First, diagnose the current state
    $this->mailpn_diagnose_pending_registrations();
    
    echo "\n--- Processing registrations ---\n";
    
    // Process all pending registrations
    $this->mailpn_process_pending_welcome_registrations();
    
    echo "\n--- Processing complete ---\n";
    
    // Diagnose again to see the results
    $this->mailpn_diagnose_pending_registrations();
    
    echo "\nForced processing complete.\n";
  }

  /**
   * Clean up old unprocessed registrations (older than 30 days)
   * This can help remove stuck registrations that can't be processed
   */
  public function mailpn_cleanup_stuck_pending_registrations() {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    $thirty_days_ago = time() - (30 * DAY_IN_SECONDS);
    $cleaned_registrations = [];
    $removed_count = 0;
    
    foreach ($pending_registrations as $registration) {
      // Keep processed registrations and recent unprocessed ones
      if ($registration['processed'] || $registration['registration_time'] > $thirty_days_ago) {
        $cleaned_registrations[] = $registration;
      } else {
        $removed_count++;
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Removed stuck registration for user {$registration['user_id']} (older than 30 days)"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
      }
    }
    
    update_option('mailpn_pending_welcome_registrations', $cleaned_registrations);
    
    if ($removed_count > 0) {
      if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Cleaned up $removed_count stuck pending registrations"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
    }
    
    return $removed_count;
  }

  /**
   * Clean up problematic pending registrations
   * Removes registrations for non-existent users and those that can't be processed
   */
  public function mailpn_cleanup_problematic_pending_registrations() {
    $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
    
    if (!is_array($pending_registrations)) {
      $pending_registrations = [];
    }
    
    $cleaned_registrations = [];
    $removed_count = 0;
    $removed_reasons = [];
    
    foreach ($pending_registrations as $registration) {
      $reg_user_id = $registration['user_id'];
      $user = get_userdata($reg_user_id);
      
      // Remove registrations for non-existent users
      if (!$user) {
        $removed_count++;
        $removed_reasons['non_existent_users'] = ($removed_reasons['non_existent_users'] ?? 0) + 1;
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Removed registration for non-existent user $reg_user_id"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        continue;
      }
      
      // Remove registrations for users with newsletter subscriber role
      if (in_array('userspn_newsletter_subscriber', $user->roles)) {
        $removed_count++;
        $removed_reasons['newsletter_subscribers'] = ($removed_reasons['newsletter_subscribers'] ?? 0) + 1;
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Removed registration for newsletter subscriber user $reg_user_id"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        continue;
      }
      
      // Remove registrations for users with emails in exception list
      if ($this->mailpn_is_email_excepted($reg_user_id)) {
        $removed_count++;
        $removed_reasons['excepted_emails'] = ($removed_reasons['excepted_emails'] ?? 0) + 1;
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Removed registration for excepted email user $reg_user_id"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        continue;
      }
      
      // Check if user can receive any welcome emails
      $welcome_emails = get_posts([
        'fields' => 'ids',
        'numberposts' => -1,
        'post_type' => 'mailpn_mail',
        'post_status' => 'publish',
        'meta_query' => [
          [
            'key' => 'mailpn_type',
            'value' => 'email_welcome',
            'compare' => '='
          ]
        ]
      ]);
      
      $can_receive_emails = false;
      foreach ($welcome_emails as $email_id) {
        if (MAILPN_Mailing::mailpn_user_matches_distribution($email_id, $reg_user_id)) {
          $can_receive_emails = true;
          break;
        }
      }
      
      // Remove registrations for users who can't receive any welcome emails
      if (!$can_receive_emails) {
        $removed_count++;
        $removed_reasons['role_mismatch'] = ($removed_reasons['role_mismatch'] ?? 0) + 1;
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Removed registration for user $reg_user_id - no matching email templates"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
        continue;
      }
      
      // Keep this registration
      $cleaned_registrations[] = $registration;
    }
    
    update_option('mailpn_pending_welcome_registrations', $cleaned_registrations);
    
    if ($removed_count > 0) {
      if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: Cleaned up $removed_count problematic pending registrations"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
      foreach ($removed_reasons as $reason => $count) {
        if (defined('WP_DEBUG') && WP_DEBUG) { error_log("MAILPN: - $reason: $count"); } // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging behind WP_DEBUG.
      }
    }
    
    return [
      'removed_count' => $removed_count,
      'removed_reasons' => $removed_reasons,
      'remaining_count' => count($cleaned_registrations)
    ];
  }

  public function mailpn_init_hook() {
    if (!isset($_GET['mailpn_action'])) {
        return;
    }

    switch (is_string($_GET['mailpn_action']) ? sanitize_key(wp_unslash($_GET['mailpn_action'])) : '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Each action verifies its own nonce or signed token below.
        case 'popup_open':
          // Signed token (1.0.230): email links are opened logged out and
          // often days after sending, when any nonce has expired or was
          // minted for another session, so the link carries a wp_hash
          // token instead -- the same scheme as the unsubscribe link
          // below: possession of the link is the credential, and the popup
          // itself still requires login before it shows or changes any
          // account data. Legacy nonce links from emails already sent are
          // still accepted while their nonce verifies. A link that fails
          // every check redirects home; it must never wp_die(), which
          // answers 500 to link scanners and logged-out recipients.
          $popup_user_id = isset($_GET['user_id']) ? absint(wp_unslash($_GET['user_id'])) : 0;
          $popup_token = isset($_GET['t']) ? sanitize_text_field(wp_unslash($_GET['t'])) : '';
          $link_valid = false;

          if ($popup_user_id && $popup_token !== '') {
              $link_valid = hash_equals(wp_hash('popup|' . $popup_user_id), $popup_token);
          } elseif (isset($_GET['_wpnonce'])) {
              $nonce = sanitize_text_field(wp_unslash($_GET['_wpnonce']));
              if (wp_verify_nonce($nonce, 'mailpn_action')) {
                  $link_valid = true;
              } elseif ($popup_user_id && wp_verify_nonce($nonce, 'mailpn_action_' . $popup_user_id)) {
                  $link_valid = true;
              }
          }

          if (!$link_valid || !isset($_GET['mailpn_popup'])) {
              wp_safe_redirect(home_url());
              exit;
          }
          // The popup will be handled by JavaScript
          break;
        case 'subscription-unsubscribe':
            // Signed token (1.0.121): works logged out and does not expire
            // like a nonce. Legacy nonce links from recent emails are still
            // accepted; possession of the link is the credential, so no
            // session or capability is required.
            $user_id = isset($_GET['user']) ? absint(wp_unslash($_GET['user'])) : 0;
            $list_id = isset($_GET['list']) ? absint(wp_unslash($_GET['list'])) : 0;
            $email = isset($_GET['email']) ? sanitize_email(wp_unslash($_GET['email'])) : '';
            $token = isset($_GET['t']) ? sanitize_text_field(wp_unslash($_GET['t'])) : '';
            $is_post = isset($_SERVER['REQUEST_METHOD']) && strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) === 'POST';

            $mailpn_unsub_valid = false;
            if ($user_id && $token !== '') {
                $mailpn_unsub_valid = hash_equals(wp_hash('unsub|' . $user_id . '|' . $list_id), $token);
            } elseif ($email !== '' && $token !== '') {
                $mailpn_unsub_valid = hash_equals(wp_hash('unsub|' . strtolower($email)), $token);
            } elseif ($user_id && isset($_GET['subscription-unsubscribe-nonce'])) {
                $mailpn_unsub_valid = wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['subscription-unsubscribe-nonce'])), 'subscription-unsubscribe');
            }

            if (!$mailpn_unsub_valid || (!$user_id && $email === '')) {
                if ($is_post) {
                    status_header(403);
                    echo esc_html__('Invalid unsubscribe link.', 'mailpn');
                    exit;
                }
                wp_safe_redirect(home_url('?mailpn_notice=subscription-unsubscribe-error'));
                exit;
            }

            if (!$is_post) {
                // GET (footer/header link, link scanners): show a
                // confirmation form instead of unsubscribing immediately.
                $mailpn_confirm_args = ['mailpn_action' => 'subscription-unsubscribe'];
                if ($user_id) {
                    $mailpn_confirm_args['user'] = $user_id;
                    $mailpn_confirm_args['list'] = $list_id;
                }
                if ($email !== '') {
                    $mailpn_confirm_args['email'] = $email;
                }
                if ($token !== '') {
                    $mailpn_confirm_args['t'] = $token;
                } elseif (isset($_GET['subscription-unsubscribe-nonce'])) {
                    $mailpn_confirm_args['subscription-unsubscribe-nonce'] = sanitize_text_field(wp_unslash($_GET['subscription-unsubscribe-nonce']));
                }
                $mailpn_confirm_url = add_query_arg($mailpn_confirm_args, home_url('/'));
                $mailpn_confirm_html = '<p>' . esc_html__('Do you want to unsubscribe from our emails?', 'mailpn') . '</p>'
                    . '<form method="post" action="' . esc_url($mailpn_confirm_url) . '">'
                    . '<input type="hidden" name="mailpn_unsub_confirm" value="1" />'
                    . '<p><button type="submit">' . esc_html__('Unsubscribe', 'mailpn') . '</button></p>'
                    . '</form>';
                wp_die($mailpn_confirm_html, esc_html__('Unsubscribe', 'mailpn'), ['response' => 200]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts above.
            }

            // POST: one-click (RFC 8058) or confirmation form submission.
            if ($user_id) {
                // Find most recent mailpn_rec for this user and mark as unsubscribed
                $recent_rec = get_posts([
                    'post_type'      => 'mailpn_rec',
                    'post_status'    => 'any',
                    'posts_per_page' => 1,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'fields'         => 'ids',
                    'meta_query'     => [
                        [
                            'key'   => 'mailpn_rec_to',
                            'value' => $user_id,
                        ],
                    ],
                ]);
                if ($recent_rec) {
                    update_post_meta($recent_rec[0], '_mailpn_unsubscribed', '1');
                    update_post_meta($recent_rec[0], '_mailpn_unsubscribed_at', current_time('mysql'));
                }

                update_user_meta($user_id, 'userspn_notifications', '');
                $mailpn_unsub_user = get_userdata($user_id);
                if ($mailpn_unsub_user && !empty($mailpn_unsub_user->user_email)) {
                    MAILPN_Suppression::add($mailpn_unsub_user->user_email, 'unsubscribe', 'unsubscribe-link');
                }
            }

            if ($email !== '') {
                MAILPN_Suppression::add($email, 'unsubscribe', 'unsubscribe-link');
                $mailpn_unsub_user = get_user_by('email', $email);
                if ($mailpn_unsub_user) {
                    update_user_meta($mailpn_unsub_user->ID, 'userspn_notifications', '');
                }
            }

            if (!isset($_POST['mailpn_unsub_confirm'])) {
                // One-click POST from the mail provider: plain 200, no redirect.
                status_header(200);
                echo esc_html__('You have been unsubscribed.', 'mailpn');
                exit;
            }

            wp_safe_redirect(home_url('?mailpn_notice=subscription-unsubscribe-success'));
            exit;
            break;
    }
  }

  public function mailpn_pre_get_posts($query) {
    global $pagenow;
    $meta_query = [];

    if (is_admin() && $pagenow == 'edit.php') {
      switch (!empty($_GET['post_type']) && is_string($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '') { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only core list-table parameter.
        case 'mailpn_rec':
          if (!isset($_GET['orderby'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only core list-table parameter.
            $query->set('orderby', 'publish_date');
            $query->set('order', 'desc');
          }
      }

      if (!empty($meta_query)) {
        $query->set('meta_query', ['relation'  => 'AND', $meta_query]);
      }
    }
  }

  /**
   * Adds the Settings link to the plugin list
   */
  public function mailpn_plugin_action_links($links) {
      $settings_link = '<a href="admin.php?page=mailpn_options">' . esc_html__('Settings', 'mailpn') . '</a>';
      array_unshift($links, $settings_link);

      return $links;
  }

  /**
   * Generate HTML for dynamic daily rate calculation
   *
   * @return string HTML content
   */
  public static function mailpn_get_daily_rate_calculation_html() {
    $current_rate = (int) get_option('mailpn_sent_every_ten_minutes', 5);
    $calculated_daily = $current_rate * 6 * 24; // 6 intervals per hour × 24 hours

    ob_start();
    ?>
    <div class="mailpn-daily-rate-calc-wrapper mailpn-mb-10">
      <label class="mailpn-vertical-align-middle mailpn-display-block mailpn-toggle mailpn-cursor-pointer">
        <h4 class="mailpn-daily-calc-header">
          <?php esc_html_e('Estimated daily capacity', 'mailpn'); ?>:
          <strong class="mailpn-daily-number mailpn-color-main-0"><?php echo esc_html(number_format($calculated_daily)); ?></strong>
          <?php esc_html_e('emails/day', 'mailpn'); ?>
          <i class="material-icons-outlined mailpn-cursor-pointer mailpn-float-right">add</i>
        </h4>
      </label>

      <div class="mailpn-toggle-content mailpn-display-none-soft mailpn-mt-10">
        <div class="mailpn-section-info-block">
          <i class="material-icons-outlined mailpn-section-info-icon">info</i>
          <div>
            <p class="mailpn-mb-10">
              <strong><?php esc_html_e('Based on current rate limit:', 'mailpn'); ?></strong>
            </p>
            <p class="mailpn-mb-10">
              <span class="mailpn-rate-value"><?php echo esc_html($current_rate); ?></span>
              <?php esc_html_e('emails every 10 min', 'mailpn'); ?>
              × 6 <?php esc_html_e('per hour', 'mailpn'); ?>
              × 24 <?php esc_html_e('hours', 'mailpn'); ?>
              = <strong class="mailpn-daily-number mailpn-color-main-0"><?php echo esc_html(number_format($calculated_daily)); ?></strong>
              <?php esc_html_e('emails/day', 'mailpn'); ?>
            </p>
            <small>
              <?php esc_html_e('This is the theoretical maximum. The actual daily limit below may be lower based on your email server capacity.', 'mailpn'); ?>
            </small>
          </div>
        </div>
      </div>
    </div>
    <?php
    return ob_get_clean();
  }

}