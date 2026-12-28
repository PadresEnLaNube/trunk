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
class MAILPN_Post_Type_Mail
{
  /**
   * HTML of the content shortcodes help block.
   *
   * The [user-name], [post-name] and [new-contents] shortcodes are
   * only replaced inside the campaign content when the email is
   * sent (MAILPN_Mailing::mailpn_sender_run()), never in the
   * subject or the other settings. Since 1.0.162 the help is
   * therefore shown next to the content editor, in its own meta
   * box, and no longer inside the Campaign details settings box.
   *
   * @since 1.0.162
   * @since 1.0.163 Added the $expanded parameter.
   *
   * @param bool $expanded Optional. When true, the list is printed
   *                       already expanded, with no own toggle link:
   *                       the wrapper trades the mailpn-sc-collapsed
   *                       class for mailpn-sc-expanded. Used by the
   *                       "Content shortcodes" meta box since 1.0.163,
   *                       where the WordPress box already has its own
   *                       collapse handle and the list must simply be
   *                       visible. Default false (collapsed, with the
   *                       "Shortcodes" toggle link, as before).
   * @return string
   */
  public static function mailpn_shortcodes_help_html($expanded = false)
  {
    $mailpn_shortcodes_help = '<div class="mailpn-sc-help' . ($expanded ? ' mailpn-sc-expanded' : ' mailpn-sc-collapsed') . '">'
        . ($expanded ? '' : '<a href="#" class="mailpn-sc-toggle mailpn-sc-btn"> ' . esc_html__('Shortcodes', 'mailpn') . '</a>')
        . '<div class="mailpn-sc-list">'
        . '<span class="mailpn-sc-item"><span id="mailpn-sc-user-name" class="mailpn-sc-code">&#91;user-name&#93;</span><a href="#" class="mailpn-btn-copy" data-mailpn-copy-content="#mailpn-sc-user-name" aria-label="' . esc_attr(sprintf(/* translators: %s: shortcode. */ __('Copy %s shortcode', 'mailpn'), '[user-name]')) . '"><i class="material-icons-outlined" aria-hidden="true">content_copy</i></a></span>'
        . '<span class="mailpn-sc-item"><span id="mailpn-sc-post-name" class="mailpn-sc-code">&#91;post-name&#93;</span><a href="#" class="mailpn-btn-copy" data-mailpn-copy-content="#mailpn-sc-post-name" aria-label="' . esc_attr(sprintf(/* translators: %s: shortcode. */ __('Copy %s shortcode', 'mailpn'), '[post-name]')) . '"><i class="material-icons-outlined" aria-hidden="true">content_copy</i></a></span>'
        . '<span class="mailpn-sc-item"><span id="mailpn-sc-new-contents" class="mailpn-sc-code">&#91;new-contents&#93;</span><a href="#" class="mailpn-btn-copy" data-mailpn-copy-content="#mailpn-sc-new-contents" aria-label="' . esc_attr(sprintf(/* translators: %s: shortcode. */ __('Copy %s shortcode', 'mailpn'), '[new-contents]')) . '"><i class="material-icons-outlined" aria-hidden="true">content_copy</i></a></span>'
        . apply_filters('mailpn_shortcode_ui_items', '')
        . '</div>'
        . '</div>';

    return $mailpn_shortcodes_help;
  }

  public function mailpn_get_fields_meta()
  {
    global $wp_roles, $post;
    $post_id = $post->ID;

    // Legacy WooCommerce buyers campaigns (1.0.165): until 1.0.163
    // the buyers audience was the mail type 'woo_product_buyers'
    // with its product stored in mailpn_woo_product. The type was
    // retired in 1.0.164, so the editor showed such a campaign with
    // an invalid type, an empty distribution and no product, and a
    // save from that screen could lose the audience. The stored
    // meta is NOT rewritten here: below, the fields of a legacy
    // campaign are only presented as their new-form equivalent (the
    // retired type added back as a valid option of this editor, the
    // distribution presented as 'woo_product' and the product
    // preselected, both through the Forms 'value' fallbacks, which
    // apply because the new metas are empty). Sending keeps
    // resolving through the legacy branch of
    // MAILPN_Mailing::mailpn_get_users_to(), which runs before the
    // distribution branch, so the recipients never change; if the
    // admin saves, the distribution and the product are also stored
    // in the new form, ready for whenever the type itself changes.
    $mailpn_is_legacy_woo = !empty($post_id) && get_post_meta($post_id, 'mailpn_type', true) === 'woo_product_buyers';
    $mailpn_legacy_woo_product = $mailpn_is_legacy_woo ? intval(get_post_meta($post_id, 'mailpn_woo_product', true)) : 0;

    $cpt_options = [];
    foreach (get_post_types() as $post_type) {
      $cpt_options[$post_type] = str_replace('_', ' ', ucfirst($post_type));
    }

    $role_options = [];
    foreach ($wp_roles->roles as $role_key => $role_value) {
      $role_options[$role_key] = $role_value['name'];
    }

    $mailpn_user_options = [];
    foreach (get_users(['fields' => 'ids', 'number' => -1, 'orderby' => 'display_name', 'order' => 'ASC',]) as $user_id) {
      $mailpn_user_options[$user_id] = get_user_by('id', $user_id)->user_email . ' (ID#' . $user_id . ') ' . get_user_meta($user_id, 'first_name', true) . ' ' . get_user_meta($user_id, 'last_name', true);
    }

    $mailpn_attachments_options = [];
    foreach (get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'attachment', 'orderby' => 'display_name', 'order' => 'ASC',]) as $attachment_id) {
      $mailpn_attachments_options[$attachment_id] = get_the_title($attachment_id) . ' (ID#' . get_post($attachment_id)->ID . ')';
    }

    // WooCommerce products and product categories for the buyer
    // distributions (1.0.164: buyers are a recipient choice, not a
    // mail type). Only built when WooCommerce is active. Same
    // full-list select pattern as the users and attachments
    // selectors above: the Forms class has no AJAX-search select.
    $mailpn_woo_product_options = [];
    $mailpn_woo_category_options = [];
    if (class_exists('WooCommerce')) {
      foreach (get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'product', 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC',]) as $mailpn_product_id) {
        $mailpn_woo_product_options[$mailpn_product_id] = get_the_title($mailpn_product_id) . ' (ID#' . $mailpn_product_id . ')';
      }
      foreach ((array) get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC',]) as $mailpn_product_cat) {
        if ($mailpn_product_cat instanceof WP_Term) {
          $mailpn_woo_category_options[$mailpn_product_cat->term_id] = $mailpn_product_cat->name . ' (ID#' . $mailpn_product_cat->term_id . ')';
        }
      }
    }

    $mailpn_fields_meta = [];
    $mailpn_fields_meta['mailpn_tools'] = [
      'id' => 'mailpn_tools',
      'input' => 'html',
      'html_content' => '[mailpn-tools post_id="' . $post_id . '"]',
    ];
    // Since 1.0.162 the content shortcodes help is not a field of
    // this settings box: it is rendered next to the content editor
    // by the mailpn_shortcodes_meta_box meta box (see
    // mailpn_add_meta_box()), because those shortcodes are only
    // replaced inside the campaign content.
    $mailpn_fields_meta['mailpn_subject'] = [
      'id' => 'mailpn_subject',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'this',
      'label' => __('Email subject', 'mailpn'),
      'placeholder' => __('Email subject', 'mailpn'),
      'description' => __('Subject line recipients see. Leave empty to use the campaign title as the subject.', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_subtitle'] = [
      'id' => 'mailpn_subtitle',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'text',
      'parent' => 'this',
      'label' => __('Email subtitle', 'mailpn'),
      'placeholder' => __('Email subtitle', 'mailpn'),
      'description' => __('Optional subtitle that will be displayed below the title in the email body.', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_type'] = [
      'id' => 'mailpn_type',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => MAILPN_Data::mailpn_mail_types(),
      'required' => 'true',
      'parent' => 'this',
      'label' => __('Email type', 'mailpn'),
      'placeholder' => __('Email type', 'mailpn'),
    ];
    if ($mailpn_is_legacy_woo) {
      // Retired type, offered only while editing a campaign that
      // still stores it, so the required type field shows a valid
      // selected value instead of the empty placeholder (1.0.165).
      $mailpn_fields_meta['mailpn_type']['options']['woo_product_buyers'] = __('WooCommerce product buyers', 'mailpn');
    }

    // Welcome email delay configuration
    $mailpn_fields_meta['mailpn_welcome_delay_enabled'] = [
      'id' => 'mailpn_welcome_delay_enabled',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this mailpn_type',
      'parent_option' => 'email_welcome',
      'label' => __('Enable delayed sending', 'mailpn'),
      'description' => __('If enabled, the welcome email will be sent after a specified delay instead of immediately upon user registration.', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_welcome_delay_value'] = [
      'id' => 'mailpn_welcome_delay_value',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => '1',
      'parent' => 'mailpn_welcome_delay_enabled',
      'parent_option' => 'on',
      'label' => __('Delay value', 'mailpn'),
      'placeholder' => __('Enter delay value', 'mailpn'),
      'description' => __('The number of time units to wait before sending the welcome email.', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_welcome_delay_unit'] = [
      'id' => 'mailpn_welcome_delay_unit',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => [
        'hours' => __('Hours', 'mailpn'),
        'days' => __('Days', 'mailpn'),
        'weeks' => __('Weeks', 'mailpn'),
        'months' => __('Months', 'mailpn'),
        'years' => __('Years', 'mailpn'),
      ],
      'parent' => 'mailpn_welcome_delay_enabled',
      'parent_option' => 'on',
      'label' => __('Delay unit', 'mailpn'),
      'placeholder' => __('Select time unit', 'mailpn'),
      'description' => __('The time unit for the delay period.', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_periodic_period'] = [
      'id' => 'mailpn_periodic_period',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => ['hourly' => __('Each hour', 'mailpn'), 'daily' => __('Each day', 'mailpn'), 'weekly' => __('Each week', 'mailpn'), 'monthly' => __('Each month', 'mailpn'), 'yearly' => __('Each year', 'mailpn'),],
      'parent' => 'mailpn_type',
      'parent_option' => 'email_periodic',
      'label' => __('Sending period', 'mailpn'),
      'placeholder' => __('Sending period', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_updated_content_cpt'] = [
      'id' => 'mailpn_updated_content_cpt',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => $cpt_options,
      'parent' => 'mailpn_type',
      'parent_option' => 'email_published_content',
      'label' => __('Which content will be sent?', 'mailpn'),
      'placeholder' => __('Which content will be sent?', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_updated_content'] = [
      'id' => 'mailpn_updated_content',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => ['email_published_content_new' => __('Each new content', 'mailpn'), 'email_published_content_period' => __('From time to time', 'mailpn'), 'email_published_content_date' => __('In a specific date', 'mailpn'),],
      'parent' => 'this mailpn_type',
      'parent_option' => 'email_published_content',
      'label' => __('When will it be sent?', 'mailpn'),
      'placeholder' => __('When will it be sent?', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_updated_content_period'] = [
      'id' => 'mailpn_updated_content_period',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => ['hourly' => __('Each hour', 'mailpn'), 'daily' => __('Each day', 'mailpn'), 'weekly' => __('Each week', 'mailpn'), 'monthly' => __('Each month', 'mailpn'), 'yearly' => __('Each year', 'mailpn'),],
      'parent' => 'mailpn_updated_content',
      'parent_option' => 'email_published_content_period',
      'label' => __('Sending period', 'mailpn'),
      'placeholder' => __('Sending period', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_updated_content_date'] = [
      'id' => 'mailpn_updated_content_date',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => ['in_minute_on_hour' => __('In a specific minute each hour', 'mailpn'), 'in_hour_on_day' => __('In a specific hour each day', 'mailpn'), 'in_day_on_week' => __('In a specific day each week', 'mailpn'), 'in_day_on_month' => __('In a specific day each month', 'mailpn'), 'in_week_on_year' => __('In a specific week each year', 'mailpn'), 'in_month_on_year' => __('In a specific month each year', 'mailpn'),],
      'parent' => 'mailpn_updated_content',
      'parent_option' => 'email_published_content_date',
      'label' => __('Sending period', 'mailpn'),
      'placeholder' => __('Sending period', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_email_coded_once'] = [
      'id' => 'mailpn_email_coded_once',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'mailpn_type',
      'parent_option' => 'email_coded',
      'label' => __('Only send once', 'mailpn'),
    ];

    // WooCommerce Purchase Email Delay Configuration
    $mailpn_fields_meta['mailpn_woocommerce_purchase_delay_value'] = [
      'id' => 'mailpn_woocommerce_purchase_delay_value',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => '1',
      'parent' => 'mailpn_type',
      'parent_option' => 'email_woocommerce_purchase',
      'label' => __('Delay value', 'mailpn'),
      'placeholder' => __('Enter delay value', 'mailpn'),
      'description' => __('The number of time units to wait before sending the email after purchase.', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_woocommerce_purchase_delay_unit'] = [
      'id' => 'mailpn_woocommerce_purchase_delay_unit',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => [
        'minutes' => __('Minutes', 'mailpn'),
        'hours' => __('Hours', 'mailpn'),
        'days' => __('Days', 'mailpn'),
      ],
      'parent' => 'mailpn_type',
      'parent_option' => 'email_woocommerce_purchase',
      'label' => __('Delay unit', 'mailpn'),
      'placeholder' => __('Select time unit', 'mailpn'),
      'description' => __('The time unit for the delay period.', 'mailpn'),
    ];

    // WooCommerce Abandoned Cart Email Delay Configuration
    $mailpn_fields_meta['mailpn_woocommerce_abandoned_cart_delay_value'] = [
      'id' => 'mailpn_woocommerce_abandoned_cart_delay_value',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'number',
      'min' => '1',
      'parent' => 'mailpn_type',
      'parent_option' => 'email_woocommerce_abandoned_cart',
      'label' => __('Delay value', 'mailpn'),
      'placeholder' => __('Enter delay value', 'mailpn'),
      'description' => __('The number of time units to wait before sending the abandoned cart email.', 'mailpn'),
    ];

    $mailpn_fields_meta['mailpn_woocommerce_abandoned_cart_delay_unit'] = [
      'id' => 'mailpn_woocommerce_abandoned_cart_delay_unit',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => [
        'minutes' => __('Minutes', 'mailpn'),
        'hours' => __('Hours', 'mailpn'),
        'days' => __('Days', 'mailpn'),
      ],
      'parent' => 'mailpn_type',
      'parent_option' => 'email_woocommerce_abandoned_cart',
      'label' => __('Delay unit', 'mailpn'),
      'placeholder' => __('Select time unit', 'mailpn'),
      'description' => __('The time unit for the delay period.', 'mailpn'),
    ];

    // Since 1.0.164 the former "WooCommerce product buyers" mail
    // type is a distribution (recipient) choice below: the
    // type-bound mailpn_woo_product field is gone, and buyers are
    // picked with mailpn_distribution_woo_product /
    // mailpn_distribution_woo_category instead. The stored
    // mailpn_woo_product value of older campaigns is still read by
    // the legacy branch in MAILPN_Mailing::mailpn_get_users_to(),
    // and since 1.0.165 the editor presents those campaigns in the
    // new form (see the legacy mapping at the top of this method).
    $mailpn_distribution_options = ['public' => __('Everybody will receive', 'mailpn'), 'private_role' => __('Only users with specific role will receive', 'mailpn'), 'private_user' => __('Only specific users will receive', 'mailpn'), 'segment' => __('Only a dynamic segment will receive', 'mailpn'),];
    if (class_exists('WooCommerce')) {
      $mailpn_distribution_options['woo_product'] = __('Users who bought a product', 'mailpn');
      $mailpn_distribution_options['woo_category'] = __('Users who bought from a category', 'mailpn');
    }
    $mailpn_fields_meta['mailpn_distribution'] = [
      'id' => 'mailpn_distribution',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => 'checkbox',
      'options' => $mailpn_distribution_options,
      'parent' => 'this',
      'label' => __('Email distribution', 'mailpn'),
      'placeholder' => __('Email distribution', 'mailpn'),
    ];
    if ($mailpn_is_legacy_woo) {
      // Presentation fallback only: the Forms builder uses 'value'
      // when the stored meta is empty, as mailpn_distribution is
      // for legacy campaigns, so the audience shows as its new-form
      // equivalent (1.0.165). The stored meta is not changed here.
      $mailpn_fields_meta['mailpn_distribution']['value'] = 'woo_product';
    }
    $mailpn_fields_meta['mailpn_distribution_role'] = [
      'id' => 'mailpn_distribution_role',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => $role_options,
      'multiple' => 'true',
      'parent' => 'mailpn_distribution',
      'parent_option' => 'private_role',
      'label' => __('Roles receiving the email', 'mailpn'),
      'placeholder' => __('Roles receiving the email', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_welcome_priority'] = [
      'id' => 'mailpn_welcome_priority',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'mailpn_distribution',
      'parent_option' => 'private_role',
      'label' => __('Priority welcome email', 'mailpn'),
      'description' => __('If multiple welcome emails target the same user through different roles, only the first priority email will be sent. This prevents users with multiple roles from receiving duplicate welcome sequences.', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_distribution_user'] = [
      'id' => 'mailpn_distribution_user',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => $mailpn_user_options,
      'multiple' => 'true',
      'parent' => 'mailpn_distribution',
      'parent_option' => 'private_user',
      'multiple' => 'true',
      'label' => __('Users receiving the email', 'mailpn'),
      'placeholder' => __('Users receiving the email', 'mailpn'),
    ];
    $mailpn_segment_options = class_exists('MAILPN_Phase2') ? MAILPN_Phase2::segments() : [];
    $mailpn_fields_meta['mailpn_distribution_segment'] = [
      'id' => 'mailpn_distribution_segment',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'input' => 'select',
      'options' => $mailpn_segment_options,
      'parent' => 'mailpn_distribution',
      'parent_option' => 'segment',
      'label' => __('Dynamic segment receiving the email', 'mailpn'),
      'placeholder' => __('Dynamic segment receiving the email', 'mailpn'),
      'description' => __('Membership is recalculated when the campaign is sent. Pick a saved segment or create a new one below without leaving this screen.', 'mailpn'),
    ];
    // WooCommerce buyers as recipients (1.0.164). The fields only
    // exist when WooCommerce is active, and the Forms parent
    // mechanism only shows each one while its distribution is
    // chosen. Resolution reuses the segment engine (a WooCommerce
    // condition), so only registered users are reached: guest
    // checkouts without an account are not included, unlike the
    // retired 1.0.162 mail type.
    if (class_exists('WooCommerce')) {
      $mailpn_fields_meta['mailpn_distribution_woo_product'] = [
        'id' => 'mailpn_distribution_woo_product',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'options' => $mailpn_woo_product_options,
        'parent' => 'mailpn_distribution',
        'parent_option' => 'woo_product',
        'label' => __('Product whose buyers will receive the email', 'mailpn'),
        'placeholder' => __('Product whose buyers will receive the email', 'mailpn'),
        'description' => __('Every registered user who has bought this product will receive the email. Guest checkouts without an account are not included. Unsubscribed and suppressed addresses are always excluded.', 'mailpn'),
      ];
      if ($mailpn_legacy_woo_product > 0) {
        // Legacy campaign (1.0.165): preselect the product stored
        // in the retired mailpn_woo_product field through the same
        // 'value' fallback (the new meta is empty).
        $mailpn_fields_meta['mailpn_distribution_woo_product']['value'] = $mailpn_legacy_woo_product;
      }
      $mailpn_fields_meta['mailpn_distribution_woo_category'] = [
        'id' => 'mailpn_distribution_woo_category',
        'class' => 'mailpn-select mailpn-width-100-percent',
        'input' => 'select',
        'options' => $mailpn_woo_category_options,
        'parent' => 'mailpn_distribution',
        'parent_option' => 'woo_category',
        'label' => __('Category whose buyers will receive the email', 'mailpn'),
        'placeholder' => __('Category whose buyers will receive the email', 'mailpn'),
        'description' => __('Every registered user who has bought any product from this category will receive the email. Guest checkouts without an account are not included. Unsubscribed and suppressed addresses are always excluded.', 'mailpn'),
      ];
    }
    $mailpn_fields_meta['mailpn_time'] = [
      'id' => 'mailpn_time',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'checkbox',
      'parent' => 'this',
      'label' => __('Time email', 'mailpn'),
      'placeholder' => __('Time email', 'mailpn'),
      'description' => __('If you select this option, the email will be active only in the temporal frame selected, after the date and time start, and before the date and time end.', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_date_start'] = [
      'id' => 'mailpn_date_start',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'date',
      'parent' => 'mailpn_time',
      'parent_option' => 'on',
      'label' => __('Mail sending start date', 'mailpn'),
      'placeholder' => __('Mail sending start date', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_time_start'] = [
      'id' => 'mailpn_time_start',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'time',
      'parent' => 'mailpn_time',
      'parent_option' => 'on',
      'label' => __('Mail sending start time', 'mailpn'),
      'placeholder' => __('Mail sending start time', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_date_end'] = [
      'id' => 'mailpn_date_end',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'date',
      'parent' => 'mailpn_time',
      'parent_option' => 'on',
      'label' => __('Mail sending end date', 'mailpn'),
      'placeholder' => __('Mail sending end date', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_time_end'] = [
      'id' => 'mailpn_time_end',
      'class' => 'mailpn-input mailpn-width-100-percent',
      'input' => 'input',
      'type' => 'time',
      'parent' => 'mailpn_time',
      'parent_option' => 'on',
      'label' => __('Mail sending end time', 'mailpn'),
      'placeholder' => __('Mail sending end time', 'mailpn'),
    ];
    $mailpn_fields_meta['mailpn_attachments'] = [
      'id' => 'mailpn_attachments',
      'class' => 'mailpn-select mailpn-width-100-percent',
      'multiple' => 'true',
      'input' => 'select',
      'options' => $mailpn_attachments_options,
      'label' => __('Mail attachments', 'mailpn'),
      'placeholder' => __('Mail attachments', 'mailpn'),
      'description' => __('You can include several files to be sent with this email as attachments. To see the files here, please upload them in the library and then refresh this page.', 'mailpn'),
    ];

    // Schedule preview section
    $mailpn_fields_meta['mailpn_schedule_preview'] = [
      'id' => 'mailpn_schedule_preview',
      'input' => 'html',
      'html_content' => self::mailpn_get_schedule_preview_html($post_id),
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
    // Campaigns in the admin (menu, list heading, editor), matching
    // Campaign features / campaign statistics naming. The post type
    // slug stays mailpn_mail, so URLs and stored data are unchanged.
    $labels = [
      'name' => _x('Campaigns', 'Post Type general name', 'mailpn'),
      'singular_name' => _x('Campaign', 'Post Type singular name', 'mailpn'),
      'menu_name' => esc_html(__('Campaigns', 'mailpn')),
      'parent_item_colon' => esc_html(__('Parent Campaign', 'mailpn')),
      'all_items' => esc_html(__('All Campaigns', 'mailpn')),
      'view_item' => esc_html(__('View Campaign', 'mailpn')),
      'add_new_item' => esc_html(__('Add new Campaign', 'mailpn')),
      'add_new' => esc_html(__('Add new Campaign', 'mailpn')),
      'edit_item' => esc_html(__('Edit Campaign', 'mailpn')),
      'update_item' => esc_html(__('Update Campaign', 'mailpn')),
      'search_items' => esc_html(__('Search Campaigns', 'mailpn')),
      'not_found' => esc_html(__('No Campaign found', 'mailpn')),
      'not_found_in_trash' => esc_html(__('No Campaign found in Trash', 'mailpn')),
    ];

    $args = [
      'labels' => $labels,
      'rewrite' => ['slug' => (!empty(get_option('mailpn')) ? get_option('mailpn') : 'mailpn'), 'with_front' => false],
      'label' => esc_html(__('Campaign', 'mailpn')),
      'description' => esc_html(__('MailPN campaign or automation', 'mailpn')),
      'supports' => ['title', 'editor', 'excerpt', 'author', 'thumbnail', 'revisions', 'page-attributes',],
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
      'map_meta_cap' => true,
      'taxonomies' => ['mailpn_mail_category'],
      'show_in_rest' => true,
    ];

    register_post_type('mailpn_mail', $args);
    add_theme_support('post-thumbnails', ['page', 'mailpn_mail']);
  }

  /**
   * Block REST API access for mailpn_mail post type while keeping Gutenberg editor
   *
   * @param WP_Error|null|bool $errors WP_Error if authentication error, null if authentication method wasn't used, true if authentication succeeded.
   * @return WP_Error|null|bool
   */
  public function mailpn_mail_block_rest_api_access($errors)
  {
    // Get the current REST route
    $current_route = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';

    // Check if this is a request to the mailpn_mail endpoint
    if (strpos($current_route, '/wp-json/wp/v2/mailpn_mail') !== false) {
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
    // Content shortcodes help first (1.0.162): it belongs to the
    // content editor, so it gets its own box registered before the
    // Campaign details settings box; in the editor it renders right
    // after the content area, ahead of every setting.
    add_meta_box('mailpn_shortcodes_meta_box', esc_html(__('Content shortcodes', 'mailpn')), [$this, 'mailpn_shortcodes_meta_box_function'], 'mailpn_mail', 'normal', 'high', ['__block_editor_compatible_meta_box' => true,]);
    add_meta_box('mailpn_meta_box', esc_html(__('Campaign details', 'mailpn')), [$this, 'mailpn_meta_box_function'], 'mailpn_mail', 'normal', 'high', ['__block_editor_compatible_meta_box' => true,]);
    // Send box last (1.0.164): the replica of the publish action
    // that opens the pre-send review, after every other box.
    add_meta_box('mailpn_send_review_meta_box', esc_html(__('Send', 'mailpn')), [$this, 'mailpn_send_review_meta_box_function'], 'mailpn_mail', 'normal', 'low', ['__block_editor_compatible_meta_box' => true,]);
  }

  /**
   * Defines the content shortcodes meta box contents.
   *
   * Prints the same block the Forms 'html' field printed inside the
   * Campaign details box until 1.0.161, with the same escaping the
   * Forms builder applies to 'html' fields. Since 1.0.163 it asks
   * for the expanded variant: the list is always visible inside the
   * box, because the WordPress meta box already provides the
   * collapse handle and the block's own toggle link was not reliably
   * clickable there.
   *
   * @since    1.0.162
   */
  public function mailpn_shortcodes_meta_box_function($post)
  {
    echo wp_kses(do_shortcode(self::mailpn_shortcodes_help_html(true)), MAILPN_KSES); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with wp_kses() using the plugin allowlist, as the Forms 'html' field does.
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

    // Inline segment builder (1.0.164): printed directly, not as a
    // Forms 'html' field, because the Forms builder passes 'html'
    // content through wp_kses() and would strip the builder's
    // template, fieldset and script markup. It carries the same
    // Forms parent attributes as the conditional fields, so it
    // only shows while the distribution is "segment".
    if (class_exists('MAILPN_Phase2')) {
      MAILPN_Phase2::render_inline_segment_builder();
    }
  }

  /**
   * The "Send" box at the end of the campaign editor (1.0.164):
   * a replica of the publish action that opens the pre-send
   * review, plus the review popup itself (printed once, here).
   * Since 1.0.165 it also carries a "Simulate send" button: the
   * same popup and the same endpoint, in a read-only simulation
   * mode (no confirm button, with a simulation note), so the
   * summary can be checked at any time without sending.
   * The button uses the MailPN button class and triggers exactly
   * the same flow as the renamed publish button: review, then
   * confirmation, then the normal save + publish + send of the
   * post (see assets/js/mailpn-send-review.js).
   */
  public function mailpn_send_review_meta_box_function($post)
  {
    ?>
    <p><?php esc_html_e('When you are ready, send the email from here or with the publish button: you will first see a summary of who receives it, when and with what settings, and nothing is sent until you confirm.', 'mailpn'); ?></p>
    <p>
      <button type="button" id="mailpn-send-review-open" class="mailpn-btn"><?php esc_html_e('Send the email', 'mailpn'); ?></button>
      <button type="button" id="mailpn-send-review-simulate" class="mailpn-btn mailpn-btn-transparent"><?php esc_html_e('Simulate send', 'mailpn'); ?></button>
    </p>
    <div id="mailpn-send-review-popup" class="mailpn-popup mailpn-popup-size-medium mailpn-display-none-soft" role="dialog" aria-modal="true" aria-labelledby="mailpn-send-review-popup-title">
      <div class="mailpn-popup-content mailpn-p-30">
        <button type="button" class="mailpn-popup-close-wrapper" aria-label="<?php esc_attr_e('Close', 'mailpn'); ?>">
          <span class="material-icons-outlined">close</span>
        </button>
        <div class="mailpn-popup-header">
          <h3 id="mailpn-send-review-popup-title"><?php esc_html_e('Review before sending', 'mailpn'); ?></h3>
        </div>
        <div class="mailpn-popup-body">
          <p id="mailpn-send-review-simulation-note" class="mailpn-display-none-soft"><strong><?php esc_html_e('This is a simulation: nothing will be sent.', 'mailpn'); ?></strong></p>
          <div id="mailpn-send-review-loading">
            <?php echo wp_kses_post(MAILPN_Data::mailpn_loader(true)); ?>
            <span><?php esc_html_e('Preparing the summary…', 'mailpn'); ?></span>
          </div>
          <div id="mailpn-send-review-content"></div>
          <p id="mailpn-send-review-error" class="mailpn-display-none-soft"></p>
        </div>
        <div class="mailpn-popup-footer">
          <button type="button" id="mailpn-send-review-cancel" class="mailpn-btn mailpn-btn-transparent"><?php esc_html_e('Cancel', 'mailpn'); ?></button>
          <button type="button" id="mailpn-send-review-confirm" class="mailpn-btn"><?php esc_html_e('Confirm and send', 'mailpn'); ?></button>
        </div>
      </div>
    </div>
    <?php
  }

  /**
   * Enqueue the pre-send review script on the campaign editor
   * only (classic and block editor alike), with its own nonce.
   */
  public function mailpn_enqueue_send_review($hook)
  {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
      return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'mailpn_mail') {
      return;
    }
    wp_enqueue_script('mailpn-send-review', MAILPN_URL . 'assets/js/mailpn-send-review.js', ['jquery'], MAILPN_VERSION, true);
    wp_localize_script('mailpn-send-review', 'mailpn_send_review', [
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce' => wp_create_nonce('mailpn_send_review'),
      // Label the block editor's own publish button is rewritten
      // to by mailpn-send-review.js (1.0.165): that button is built
      // in JavaScript, so no PHP gettext filter can rename it.
      'publish_label' => __('Send the email', 'mailpn'),
      'error_text' => __('The summary could not be prepared, so nothing has been sent. Please try again.', 'mailpn'),
      'labels' => [
        'recipients' => __('Recipients', 'mailpn'),
        'no_recipients' => __('No recipients match this campaign right now.', 'mailpn'),
        /* translators: %d: number of additional recipients not listed */
        'and_more' => __('… and %d more', 'mailpn'),
        'eta_expired' => __('Outside the time window', 'mailpn'),
        'when' => __('When', 'mailpn'),
        'subject' => __('Subject', 'mailpn'),
        'from' => __('From', 'mailpn'),
        'reply_to' => __('Reply to', 'mailpn'),
        'type' => __('Email type', 'mailpn'),
        'distribution' => __('Distribution', 'mailpn'),
        'count' => __('Total recipients', 'mailpn'),
        'channel' => __('Channel', 'mailpn'),
        'template' => __('Template', 'mailpn'),
      ],
    ]);
  }

  /**
   * Rename the publish action to "Send the email" for campaigns
   * only (1.0.164, fixed in 1.0.165). The classic editor prints
   * the core "Publish" string with the default text domain in the
   * publish meta box; this gettext filter rewrites just that
   * string, only on the mailpn_mail edit screens.
   *
   * Why the 1.0.164 rename did not show in production: mailpn_mail
   * is registered with the editor support and show_in_rest, so the
   * editor that opens for campaigns is the block editor, whose
   * publish button is built in JavaScript and never passes through
   * a PHP gettext filter; the label is rewritten there by
   * mailpn-send-review.js instead (see mailpn_enqueue_send_review(),
   * which passes it as publish_label). And even in the classic
   * editor the core publish button label is translated with a
   * context (_x('Publish', 'post action/button label') in
   * post_submit_meta_box()), which the 'gettext' filter never
   * sees: the companion mailpn_filter_publish_button_text_with_context()
   * below covers that call through 'gettext_with_context'.
   */
  public function mailpn_filter_publish_button_text($translation, $text, $domain)
  {
    if ($domain !== 'default' || $text !== 'Publish' || !is_admin()) {
      return $translation;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->post_type === 'mailpn_mail' && $screen->base === 'post') {
      return __('Send the email', 'mailpn');
    }
    return $translation;
  }

  /**
   * Context variant of the publish rename (1.0.165): the classic
   * editor's publish button label is a context string, so it is
   * translated through 'gettext_with_context', not 'gettext'.
   * Same scoping as mailpn_filter_publish_button_text().
   */
  public function mailpn_filter_publish_button_text_with_context($translation, $text, $context, $domain)
  {
    if ($domain !== 'default' || $text !== 'Publish' || !is_admin()) {
      return $translation;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->post_type === 'mailpn_mail' && $screen->base === 'post') {
      return __('Send the email', 'mailpn');
    }
    return $translation;
  }

  /**
   * Pre-send review endpoint (1.0.164).
   *
   * Receives the campaign form values exactly as they stand in
   * the editor (saved or not) and answers with the summary the
   * review popup shows: recipients resolved on the server with
   * MAILPN_Mailing::mailpn_get_users_to() and those values as
   * overrides, the effective send moment and the send details.
   * Nothing is saved or sent here: confirming the review submits
   * the editor's normal publish flow. If this endpoint fails,
   * the script does not send anything (fail closed).
   */
  public function mailpn_ajax_send_review()
  {
    $mail_id = isset($_POST['mail_id']) ? absint(wp_unslash($_POST['mail_id'])) : 0;
    if (!$mail_id || get_post_type($mail_id) !== 'mailpn_mail' || !current_user_can('edit_post', $mail_id)) {
      wp_send_json_error(['message' => 'forbidden'], 403);
    }
    $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'mailpn_send_review')) {
      wp_send_json_error(['message' => 'invalid_nonce'], 403);
    }

    // Form values as they stand: posted value when the editor sent
    // it (sanitized exactly like mailpn_save_post() does), stored
    // meta otherwise. mailpn_get_fields_meta() reads the global
    // $post, like on the edit screen.
    $GLOBALS['post'] = get_post($mail_id); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The field definitions read the global post, as on the edit screen; set to the campaign being reviewed.
    $values = [];
    foreach ($this->mailpn_get_fields_meta() as $mailpn_field) {
      if (empty($mailpn_field['id']) || empty($mailpn_field['input']) || in_array($mailpn_field['input'], ['html', 'html_multi', 'nonce'], true)) {
        continue;
      }
      $field_id = $mailpn_field['id'];
      if (array_key_exists($field_id, $_POST)) {
        $raw = wp_unslash($_POST[$field_id]); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field type on the next lines, as in mailpn_save_post().
        if (!empty($mailpn_field['multiple'])) {
          $values[$field_id] = [];
          foreach ((array) $raw as $multi_value) {
            $values[$field_id][] = MAILPN_Forms::mailpn_sanitizer($multi_value, $mailpn_field['input'], !empty($mailpn_field['type']) ? $mailpn_field['type'] : '');
          }
        } else {
          $values[$field_id] = MAILPN_Forms::mailpn_sanitizer(is_scalar($raw) ? $raw : '', $mailpn_field['input'], !empty($mailpn_field['type']) ? $mailpn_field['type'] : '');
        }
      } else {
        $values[$field_id] = get_post_meta($mail_id, $field_id, true);
      }
    }

    $title = isset($_POST['review_title']) && is_string($_POST['review_title'])
      ? sanitize_text_field(wp_unslash($_POST['review_title'])) : get_the_title($mail_id);

    // The audience, resolved with the unsaved values as overrides.
    $override_keys = ['mailpn_type', 'mailpn_woo_product', 'mailpn_distribution', 'mailpn_distribution_role', 'mailpn_distribution_user', 'mailpn_distribution_segment', 'mailpn_distribution_woo_product', 'mailpn_distribution_woo_category'];
    $overrides = [];
    foreach ($override_keys as $override_key) {
      if (array_key_exists($override_key, $values)) {
        $overrides[$override_key] = $values[$override_key];
      }
    }
    $users_to = MAILPN_Mailing::mailpn_get_users_to($mail_id, $overrides);
    if (!is_array($users_to)) {
      $users_to = [];
    }

    // Queue projection (1.0.170): for one-time sends that are
    // neither sent nor already queued, simulate how the real
    // sending queue would drain if this campaign joined it at
    // the start moment (now, or the scheduled publication time
    // when it is in the future), so the review can show each
    // recipient's projected sending time instead of claiming
    // the send is immediate. Read-only: nothing is queued,
    // saved or sent here, in simulation mode or in the review
    // that precedes a real send — the projection is the same.
    $mail_type = isset($values['mailpn_type']) ? $values['mailpn_type'] : '';
    $sim_start = time();
    $sim_schedule = isset($_POST['review_schedule']) && is_string($_POST['review_schedule'])
      ? sanitize_text_field(wp_unslash($_POST['review_schedule'])) : '';
    if ($sim_schedule !== '') {
      $sim_schedule_ts = strtotime($sim_schedule);
      if ($sim_schedule_ts && $sim_schedule_ts > $sim_start) {
        $sim_start = $sim_schedule_ts;
      }
    }
    $simulation = null;
    if (in_array($mail_type, ['email_one_time', 'woo_product_buyers'], true) && !empty($users_to)) {
      $status_now = get_post_meta($mail_id, 'mailpn_status', true);
      $queue_now = get_option('mailpn_queue');
      $already_queued = is_array($queue_now) && !empty($queue_now[$mail_id]);
      if ($status_now !== 'sent' && $status_now !== 'queue' && !$already_queued) {
        $simulation = $this->mailpn_review_simulate_sending($values, $mail_id, $users_to, $sim_start);
      }
    }

    $recipients = [];
    foreach (array_slice($users_to, 0, 100, true) as $position => $recipient) {
      $eta = '';
      $eta_expired = false;
      if ($simulation !== null) {
        if (isset($simulation['times'][$position])) {
          $eta = $this->mailpn_review_format_eta($simulation['times'][$position]);
        } elseif (isset($simulation['expired'][$position])) {
          $eta_expired = true;
        }
      }
      if (is_int($recipient) || (is_string($recipient) && ctype_digit($recipient))) {
        $user = get_userdata(intval($recipient));
        if ($user) {
          $recipients[] = ['name' => $user->display_name, 'email' => $user->user_email, 'eta' => $eta, 'eta_expired' => $eta_expired];
        }
      } elseif (is_string($recipient) && is_email($recipient)) {
        // Guest buyer of a legacy campaign: address only.
        $recipients[] = ['name' => '', 'email' => $recipient, 'eta' => $eta, 'eta_expired' => $eta_expired];
      }
    }

    $subject = isset($values['mailpn_subject']) && $values['mailpn_subject'] !== '' ? $values['mailpn_subject'] : $title;
    $from_name = (string) get_option('mailpn_from_name', '');
    $from_email = (string) get_option('mailpn_from_email', '');
    if ($from_name === '') {
      $from_name = (string) get_bloginfo('name');
    }
    if ($from_email === '') {
      $from_email = (string) get_bloginfo('admin_email');
    }

    // Reply-To is the bare sender address (1.0.165): if the stored
    // sender value ever carries a "Name <address>" format, extract
    // the address, and sanitize the result, so the review never
    // paints a stray angle bracket after the address.
    $reply_to = $from_email;
    if (preg_match('/<([^<>]+)>/', $reply_to, $mailpn_reply_to_matches)) {
      $reply_to = trim($mailpn_reply_to_matches[1]);
    }
    $reply_to = sanitize_email($reply_to);

    wp_send_json_success([
      'count' => count($users_to),
      'recipients' => $recipients,
      'more' => max(0, count($users_to) - count($recipients)),
      'when' => $this->mailpn_review_when_text($values, $mail_id, $simulation, $sim_start),
      'projection' => $simulation === null ? null : [
        'first' => $simulation['first'] !== null ? $this->mailpn_review_format_eta($simulation['first']) : '',
        'last' => $simulation['last'] !== null ? $this->mailpn_review_format_eta($simulation['last']) : '',
        'ahead' => $simulation['ahead'],
        'per_ten' => $simulation['per_ten'],
        'per_day' => $simulation['per_day'],
        'paused' => $simulation['paused'],
        'expired' => $simulation['expired_count'],
      ],
      'subject' => $subject,
      'from' => $from_name . ' <' . $from_email . '>',
      'reply_to' => $reply_to,
      'type' => $this->mailpn_review_type_label(isset($values['mailpn_type']) ? $values['mailpn_type'] : ''),
      'distribution' => $this->mailpn_review_distribution_text($values),
      'channel' => __('Email', 'mailpn'),
      'template' => __('MailPN email template', 'mailpn'),
    ]);
  }

  /** Label of a mail type for the review, including the retired one. */
  private function mailpn_review_type_label($type)
  {
    if ($type === 'woo_product_buyers') {
      return __('WooCommerce product buyers', 'mailpn');
    }
    $types = MAILPN_Data::mailpn_mail_types();
    return isset($types[$type]) ? $types[$type] : $type;
  }

  /** Human description of the chosen distribution for the review. */
  private function mailpn_review_distribution_text($values)
  {
    $distribution = isset($values['mailpn_distribution']) ? $values['mailpn_distribution'] : '';
    switch ($distribution) {
      case 'private_role':
        global $wp_roles;
        $names = [];
        foreach ((array) (isset($values['mailpn_distribution_role']) ? $values['mailpn_distribution_role'] : []) as $role) {
          $names[] = isset($wp_roles->roles[$role]['name']) ? $wp_roles->roles[$role]['name'] : $role;
        }
        return __('Only users with specific role will receive', 'mailpn') . ($names ? ': ' . implode(', ', $names) : '');
      case 'private_user':
        $count = count((array) (isset($values['mailpn_distribution_user']) ? $values['mailpn_distribution_user'] : []));
        /* translators: %d: number of selected users */
        return __('Only specific users will receive', 'mailpn') . ($count ? ' (' . sprintf(_n('%d user selected', '%d users selected', $count, 'mailpn'), $count) . ')' : '');
      case 'segment':
        $segment_id = intval(isset($values['mailpn_distribution_segment']) ? $values['mailpn_distribution_segment'] : 0);
        $segment_title = $segment_id ? html_entity_decode(get_the_title($segment_id), ENT_QUOTES, 'UTF-8') : '';
        return __('Only a dynamic segment will receive', 'mailpn') . ($segment_title !== '' ? ': ' . $segment_title : '');
      case 'woo_product':
        $product_id = intval(isset($values['mailpn_distribution_woo_product']) ? $values['mailpn_distribution_woo_product'] : 0);
        $product_title = $product_id ? html_entity_decode(get_the_title($product_id), ENT_QUOTES, 'UTF-8') : '';
        return __('Users who bought a product', 'mailpn') . ($product_title !== '' ? ': ' . $product_title : '');
      case 'woo_category':
        $category_id = intval(isset($values['mailpn_distribution_woo_category']) ? $values['mailpn_distribution_woo_category'] : 0);
        $term = $category_id ? get_term($category_id, 'product_cat') : null;
        return __('Users who bought from a category', 'mailpn') . ($term instanceof WP_Term ? ': ' . html_entity_decode($term->name, ENT_QUOTES, 'UTF-8') : '');
      case 'public':
      default:
        return __('Everybody will receive', 'mailpn');
    }
  }

  /**
   * The effective send moment for the review, from the form
   * values: a future post date wins, then the campaign time
   * window, then the rule of each mail type. Since 1.0.170,
   * one-time sends with a queue projection ($simulation, built
   * by mailpn_review_simulate_sending()) describe the projected
   * queue times instead of claiming an immediate send; the
   * scheduled-publication shortcut only applies when there is
   * no projection, because the projection already starts at
   * the scheduled moment.
   */
  private function mailpn_review_when_text($values, $mail_id, $simulation = null, $sim_start = 0)
  {
    // Scheduled publication (classic editor date fields, posted
    // by the review script when present).
    $schedule = isset($_POST['review_schedule']) && is_string($_POST['review_schedule'])
      ? sanitize_text_field(wp_unslash($_POST['review_schedule'])) : '';
    $schedule_ts = $schedule !== '' ? strtotime($schedule) : false;
    if ($simulation === null && $schedule_ts && $schedule_ts > time()) {
      /* translators: %s: scheduled date and time */
      return sprintf(__('Scheduled for %s.', 'mailpn'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $schedule_ts));
    }

    $lines = [];
    if (!empty($values['mailpn_time']) && $values['mailpn_time'] === 'on') {
      $start = trim((isset($values['mailpn_date_start']) ? $values['mailpn_date_start'] : '') . ' ' . (isset($values['mailpn_time_start']) ? $values['mailpn_time_start'] : ''));
      $end = trim((isset($values['mailpn_date_end']) ? $values['mailpn_date_end'] : '') . ' ' . (isset($values['mailpn_time_end']) ? $values['mailpn_time_end'] : ''));
      if ($start !== '' || $end !== '') {
        /* translators: 1: window start, 2: window end */
        $lines[] = sprintf(__('Only inside the campaign time window: from %1$s to %2$s.', 'mailpn'), $start, $end);
      }
    }

    $type = isset($values['mailpn_type']) ? $values['mailpn_type'] : '';
    $period_labels = ['hourly' => __('Each hour', 'mailpn'), 'daily' => __('Each day', 'mailpn'), 'weekly' => __('Each week', 'mailpn'), 'monthly' => __('Each month', 'mailpn'), 'yearly' => __('Each year', 'mailpn')];
    $unit_labels = ['minutes' => __('Minutes', 'mailpn'), 'hours' => __('Hours', 'mailpn'), 'days' => __('Days', 'mailpn'), 'weeks' => __('Weeks', 'mailpn'), 'months' => __('Months', 'mailpn'), 'years' => __('Years', 'mailpn')];
    switch ($type) {
      case 'email_one_time':
      case 'woo_product_buyers':
        $status = get_post_meta($mail_id, 'mailpn_status', true);
        if ($status === 'sent') {
          $lines[] = __('This campaign was already sent: publishing it again will not send it a second time.', 'mailpn');
        } elseif ($status === 'queue') {
          $lines[] = __('This campaign is already in the sending queue.', 'mailpn');
        } elseif ($simulation !== null) {
          $lines[] = $this->mailpn_review_when_text_projection($simulation, $schedule_ts);
        } else {
          $lines[] = __('Immediately, as soon as you confirm.', 'mailpn');
        }
        break;
      case 'email_periodic':
        $period = isset($values['mailpn_periodic_period']) ? $values['mailpn_periodic_period'] : '';
        /* translators: %s: sending period, for example "Each day" */
        $lines[] = sprintf(__('Repeatedly: %s.', 'mailpn'), isset($period_labels[$period]) ? $period_labels[$period] : $period);
        break;
      case 'email_published_content':
        $when = isset($values['mailpn_updated_content']) ? $values['mailpn_updated_content'] : '';
        if ($when === 'email_published_content_new') {
          $lines[] = __('Each time new content is published.', 'mailpn');
        } elseif ($when === 'email_published_content_period') {
          $period = isset($values['mailpn_updated_content_period']) ? $values['mailpn_updated_content_period'] : '';
          /* translators: %s: sending period, for example "Each week" */
          $lines[] = sprintf(__('From time to time: %s.', 'mailpn'), isset($period_labels[$period]) ? $period_labels[$period] : $period);
        } elseif ($when === 'email_published_content_date') {
          $lines[] = __('On the specific date pattern chosen in the campaign settings.', 'mailpn');
        } else {
          $lines[] = __('When new content is published, as configured in the campaign settings.', 'mailpn');
        }
        break;
      case 'email_welcome':
        if (!empty($values['mailpn_welcome_delay_enabled']) && $values['mailpn_welcome_delay_enabled'] === 'on') {
          $delay_value = isset($values['mailpn_welcome_delay_value']) ? $values['mailpn_welcome_delay_value'] : '';
          $delay_unit = isset($values['mailpn_welcome_delay_unit']) ? $values['mailpn_welcome_delay_unit'] : '';
          /* translators: 1: delay value, 2: delay unit */
          $lines[] = sprintf(__('When a new user registers, after a delay of %1$s %2$s.', 'mailpn'), $delay_value, isset($unit_labels[$delay_unit]) ? $unit_labels[$delay_unit] : $delay_unit);
        } else {
          $lines[] = __('When a new user registers.', 'mailpn');
        }
        break;
      case 'newsletter_welcome':
        $lines[] = __('When a visitor subscribes to the newsletter.', 'mailpn');
        break;
      case 'email_woocommerce_purchase':
        $delay_value = intval(isset($values['mailpn_woocommerce_purchase_delay_value']) ? $values['mailpn_woocommerce_purchase_delay_value'] : 0);
        $delay_unit = isset($values['mailpn_woocommerce_purchase_delay_unit']) ? $values['mailpn_woocommerce_purchase_delay_unit'] : '';
        if ($delay_value > 0) {
          /* translators: 1: delay value, 2: delay unit */
          $lines[] = sprintf(__('After each purchase, with a delay of %1$s %2$s.', 'mailpn'), $delay_value, isset($unit_labels[$delay_unit]) ? $unit_labels[$delay_unit] : $delay_unit);
        } else {
          $lines[] = __('After each purchase.', 'mailpn');
        }
        break;
      case 'email_woocommerce_abandoned_cart':
        $delay_value = intval(isset($values['mailpn_woocommerce_abandoned_cart_delay_value']) ? $values['mailpn_woocommerce_abandoned_cart_delay_value'] : 0);
        $delay_unit = isset($values['mailpn_woocommerce_abandoned_cart_delay_unit']) ? $values['mailpn_woocommerce_abandoned_cart_delay_unit'] : '';
        if ($delay_value > 0) {
          /* translators: 1: delay value, 2: delay unit */
          $lines[] = sprintf(__('After a cart is abandoned, with a delay of %1$s %2$s.', 'mailpn'), $delay_value, isset($unit_labels[$delay_unit]) ? $unit_labels[$delay_unit] : $delay_unit);
        } else {
          $lines[] = __('After a cart is abandoned.', 'mailpn');
        }
        break;
      case 'email_coded':
        $lines[] = !empty($values['mailpn_email_coded_once']) && $values['mailpn_email_coded_once'] === 'on'
          ? __('When it is triggered from code, once per recipient.', 'mailpn')
          : __('When it is triggered from code.', 'mailpn');
        break;
      case 'email_verify_code':
      case 'email_password_reset':
        $lines[] = __('When a user requests it.', 'mailpn');
        break;
      default:
        $lines[] = __('According to the campaign type settings.', 'mailpn');
        break;
    }
    return implode(' ', $lines);
  }

  /**
   * The "when" text for one-time sends, built from the queue
   * projection (1.0.170) instead of claiming the send is
   * immediate: the emails join the queue on confirmation and
   * leave it at the queue's pace, so the text says when the
   * first and last are projected to go out, what is waiting
   * ahead of them, which limits apply and whether the queue
   * is paused.
   */
  private function mailpn_review_when_text_projection($simulation, $schedule_ts)
  {
    $lines = [];
    if ($schedule_ts && $schedule_ts > time()) {
      /* translators: %s: scheduled date and time */
      $lines[] = sprintf(__('It joins the sending queue at the scheduled time, %s.', 'mailpn'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $schedule_ts));
    } else {
      $lines[] = __('It joins the sending queue as soon as you confirm.', 'mailpn');
    }
    if (!empty($simulation['paused_manual'])) {
      $lines[] = __('The sending queue is currently paused manually; it will not resume until you resume it.', 'mailpn');
    } elseif ($simulation['paused'] && $simulation['paused_until']) {
      /* translators: %s: date and time the queue is projected to resume */
      $lines[] = sprintf(__('The sending queue is currently paused; it is projected to resume on %s.', 'mailpn'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $simulation['paused_until']));
    }
    if ($simulation['first'] !== null && empty($simulation['paused_manual'])) {
      if ($simulation['ahead'] === 0 && !$simulation['paused'] && $simulation['first'] === $simulation['last']) {
        /* translators: %s: projected sending time of the whole campaign */
        $lines[] = sprintf(__('Projected sending: all emails in the first queue run, at %s.', 'mailpn'), $this->mailpn_review_format_eta($simulation['first']));
      } else {
        /* translators: 1: projected sending time of the first email, 2: projected sending time of the last email */
        $lines[] = sprintf(__('Projected sending: first email (%1$s), last email (%2$s).', 'mailpn'), $this->mailpn_review_format_eta($simulation['first']), $this->mailpn_review_format_eta($simulation['last']));
      }
    }
    if ($simulation['ahead'] > 0) {
      /* translators: %d: emails already waiting in the queue */
      $lines[] = sprintf(_n('%d email is already waiting in the queue ahead of this campaign.', '%d emails are already waiting in the queue ahead of this campaign.', $simulation['ahead'], 'mailpn'), $simulation['ahead']);
    }
    /* translators: 1: maximum emails sent every 10 minutes, 2: maximum emails sent per day */
    $lines[] = sprintf(__('Sending limits applied: at most %1$d emails every 10 minutes and %2$d per day.', 'mailpn'), $simulation['per_ten'], $simulation['per_day']);
    if ($simulation['ab'] !== null) {
      $lines[] = sprintf(
        /* translators: 1: sample recipients, 2: remaining recipients, 3: wait in hours */
        _n('A/B test: a sample of %1$d recipients is sent first; the remaining %2$d recipients are queued after a %3$d-hour wait once the sample has been sent.', 'A/B test: a sample of %1$d recipients is sent first; the remaining %2$d recipients are queued after a %3$d-hour wait once the sample has been sent.', $simulation['ab']['wait_hours'], 'mailpn'),
        $simulation['ab']['sample'],
        $simulation['ab']['rest'],
        $simulation['ab']['wait_hours']
      );
    }
    if ($simulation['expired_count'] > 0) {
      /* translators: %d: recipients outside the campaign time window */
      $lines[] = sprintf(_n('%d recipient falls outside the campaign time window and would not receive the email.', '%d recipients fall outside the campaign time window and would not receive the email.', $simulation['expired_count'], 'mailpn'), $simulation['expired_count']);
    }
    return implode(' ', $lines);
  }

  /**
   * Format a projected sending time for the review (1.0.170):
   * the time alone when it falls today, date and time
   * otherwise, always in the site's formats and timezone.
   */
  private function mailpn_review_format_eta($timestamp)
  {
    $time = date_i18n(get_option('time_format'), $timestamp);
    if (date_i18n('Y-m-d', $timestamp) === date_i18n('Y-m-d', time())) {
      return $time;
    }
    return date_i18n(get_option('date_format'), $timestamp) . ' ' . $time;
  }

  /**
   * Parse a campaign time window into timestamps (1.0.170),
   * exactly as MAILPN_Mailing::mailpn_queue_process() does:
   * the start defaults to 00:00 and the end to 23:59 when
   * only a date is set. Returns ['start' => ts|null,
   * 'end' => ts|null]; a null side means no limit on it.
   */
  private function mailpn_review_window_timestamps($date_start, $time_start, $date_end, $time_end)
  {
    $window = ['start' => null, 'end' => null];
    $date_start = is_string($date_start) ? trim($date_start) : '';
    $time_start = is_string($time_start) ? trim($time_start) : '';
    $date_end = is_string($date_end) ? trim($date_end) : '';
    $time_end = is_string($time_end) ? trim($time_end) : '';
    if ($date_start !== '') {
      $start_ts = strtotime($date_start . ' ' . ($time_start !== '' ? $time_start : '00:00'));
      if ($start_ts) {
        $window['start'] = $start_ts;
      }
    }
    if ($date_end !== '') {
      $end_ts = strtotime($date_end . ' ' . ($time_end !== '' ? $time_end : '23:59'));
      if ($end_ts) {
        $window['end'] = $end_ts;
      }
    }
    return $window;
  }

  /**
   * A/B split for the queue projection (1.0.170). Mirrors
   * MAILPN_Features::ab_configured() and ::maybe_start_tests()
   * — same activation conditions, same sample size, same
   * deterministic shuffle — but computed over the review's
   * recipient list and with the review's effective subject A
   * (the form value), so unsaved subject edits count. Returns
   * null when no test applies, otherwise the recipient
   * positions of the sample and of the held remainder (each in
   * the order they would be sent) plus the wait in hours.
   */
  private function mailpn_review_ab_split($values, $mail_id, $users_to)
  {
    if (!isset($values['mailpn_type']) || $values['mailpn_type'] !== 'email_one_time') {
      return null;
    }
    if (get_post_meta($mail_id, 'mailpn_ab_enabled', true) !== 'on') {
      return null;
    }
    $subject_b = trim((string) get_post_meta($mail_id, 'mailpn_ab_subject_b', true));
    $subject_a = trim((string) (isset($values['mailpn_subject']) ? $values['mailpn_subject'] : ''));
    if ($subject_a === '') {
      $subject_a = trim((string) get_the_title($mail_id));
    }
    if ($subject_b === '' || $subject_b === $subject_a) {
      return null;
    }
    $total = count($users_to);
    $percent = intval(get_post_meta($mail_id, 'mailpn_ab_sample_percent', true));
    $percent = $percent > 0 ? max(5, min(50, $percent)) : 20;
    $sample_size = (int) round($total * $percent / 100);
    if ($total < 4 || $sample_size < 2 || $sample_size >= $total) {
      // Too few recipients for a meaningful split: the real
      // flow sends normally, and so does the projection.
      return null;
    }
    $wait_hours = intval(get_post_meta($mail_id, 'mailpn_ab_wait_hours', true));
    $wait_hours = $wait_hours > 0 ? max(1, min(72, $wait_hours)) : 4;

    $positions_by_value = [];
    foreach ($users_to as $position => $user_to) {
      $positions_by_value[(string) $user_to][] = $position;
    }
    $unique = array_keys($positions_by_value);
    usort($unique, function ($a, $b) use ($mail_id) {
      return strcmp(wp_hash($mail_id . '|' . $a), wp_hash($mail_id . '|' . $b));
    });
    $sample_positions = [];
    foreach (array_slice($unique, 0, $sample_size) as $value) {
      foreach ($positions_by_value[$value] as $position) {
        $sample_positions[] = $position;
      }
    }
    $rest_positions = [];
    foreach (array_slice($unique, $sample_size) as $value) {
      foreach ($positions_by_value[$value] as $position) {
        $rest_positions[] = $position;
      }
    }
    return ['sample_positions' => $sample_positions, 'rest_positions' => $rest_positions, 'wait_hours' => $wait_hours];
  }

  /**
   * Queue projection for the pre-send review (1.0.170): the
   * projected sending time of every recipient of this campaign
   * if it joined the sending queue at $start_ts, replicating
   * MAILPN_Mailing::mailpn_queue_process() without sending,
   * writing or resolving anything per user — counts and
   * timestamps only:
   *
   * - The virtual queue is what mailpn_queue holds today, in
   *   the processor's order (campaigns without a time window
   *   first, in insertion order, then the timed ones), with
   *   this campaign appended at the end of its own group.
   * - Runs happen every 10 minutes from $start_ts. Each run
   *   sends at most mailpn_sent_every_ten_minutes emails in
   *   total, and only from campaigns whose time window
   *   contains the run's moment; a timed campaign reached
   *   after its window end is dropped, so its remaining
   *   recipients never send.
   * - The daily budget (mailpn_sent_every_day) is shared per
   *   GMT day and starts from today's real counter, with the
   *   processor's reset rule; a day whose budget is spent
   *   sends nothing more.
   * - While mailpn_queue_paused is set, nothing sends before
   *   the pause timestamp plus one day. A manual pause
   *   (mailpn_queue_paused_manual) never auto-expires, so it has
   *   no projected resume date.
   * - With an A/B test, the sample goes through the queue
   *   first; the remainder joins the end of its group once
   *   the configured wait has elapsed since the sample
   *   finished, carrying the simulation state over.
   *
   * Returns the per-recipient times keyed by position in
   * $users_to, the recipients that would fall outside the
   * campaign window, and the summary figures the review
   * shows.
   */
  private function mailpn_review_simulate_sending($values, $mail_id, $users_to, $start_ts)
  {
    $per_ten = intval(get_option('mailpn_sent_every_ten_minutes', 5));
    if ($per_ten < 1) {
      $per_ten = 5;
    }
    $per_day = intval(get_option('mailpn_sent_every_day', 500));
    if ($per_day < 1) {
      $per_day = 500;
    }

    $paused_raw = get_option('mailpn_queue_paused');
    $paused_until = !empty($paused_raw) ? intval($paused_raw) + DAY_IN_SECONDS : 0;
    $paused_manual = !empty(get_option('mailpn_queue_paused_manual'));

    // Daily budget already spent today (GMT), with the same
    // reset rule as the processor: the stored counter only
    // counts when its reset date is today's GMT date.
    $daily_used = [];
    $today_gmt = gmdate('Y-m-d');
    if (get_option('mailpn_mails_sent_today_last_reset') === $today_gmt) {
      $daily_used[$today_gmt] = intval(get_option('mailpn_mails_sent_today', 0));
    }

    // Campaigns already waiting, in the processor's order.
    // Only their counts and windows matter here.
    $blocks = [];
    $ahead_total = 0;
    $queue = get_option('mailpn_queue');
    if (is_array($queue)) {
      foreach ($queue as $queued_mail_id => $queued_users) {
        if (intval($queued_mail_id) === $mail_id || !is_array($queued_users) || empty($queued_users)) {
          continue;
        }
        $block = ['remaining' => count($queued_users), 'start' => null, 'end' => null, 'positions' => null, 'next' => 0, 'own' => 0];
        $ahead_total += $block['remaining'];
        if (get_post_meta($queued_mail_id, 'mailpn_time', true) === 'on') {
          $window = $this->mailpn_review_window_timestamps(
            get_post_meta($queued_mail_id, 'mailpn_date_start', true),
            get_post_meta($queued_mail_id, 'mailpn_time_start', true),
            get_post_meta($queued_mail_id, 'mailpn_date_end', true),
            get_post_meta($queued_mail_id, 'mailpn_time_end', true)
          );
          $block['start'] = $window['start'];
          $block['end'] = $window['end'];
          $block['group'] = 'timed';
        } else {
          $block['group'] = 'immediate';
        }
        $blocks[] = $block;
      }
    }

    // This campaign's own window comes from the form values,
    // as everywhere else in the review.
    $own_timed = isset($values['mailpn_time']) && $values['mailpn_time'] === 'on';
    $own_window = ['start' => null, 'end' => null];
    if ($own_timed) {
      $own_window = $this->mailpn_review_window_timestamps(
        isset($values['mailpn_date_start']) ? $values['mailpn_date_start'] : '',
        isset($values['mailpn_time_start']) ? $values['mailpn_time_start'] : '',
        isset($values['mailpn_date_end']) ? $values['mailpn_date_end'] : '',
        isset($values['mailpn_time_end']) ? $values['mailpn_time_end'] : ''
      );
    }

    $ab = $this->mailpn_review_ab_split($values, $mail_id, $users_to);
    if ($ab !== null) {
      $first_positions = $ab['sample_positions'];
      $rest_positions = $ab['rest_positions'];
    } else {
      $first_positions = array_keys($users_to);
      $rest_positions = [];
    }
    $make_own_block = function ($positions, $own_marker) use ($own_window, $own_timed) {
      return [
        'remaining' => count($positions),
        'start' => $own_window['start'],
        'end' => $own_window['end'],
        'positions' => array_values($positions),
        'next' => 0,
        'own' => $own_marker,
        'group' => $own_timed ? 'timed' : 'immediate',
      ];
    };
    $own_block = $make_own_block($first_positions, 1);
    $rest_block = $ab !== null ? $make_own_block($rest_positions, 2) : null;

    // Append this campaign at the end of its own group:
    // immediate blocks all come before timed ones.
    $insert_at_index = count($blocks);
    if (!$own_timed) {
      foreach ($blocks as $block_index => $block) {
        if ($block['group'] === 'timed') {
          $insert_at_index = $block_index;
          break;
        }
      }
    }
    array_splice($blocks, $insert_at_index, 0, [$own_block]);

    $times = [];
    $expired = [];
    $t = $start_ts;
    $rest_insert_at = null;
    $rest_inserted = $rest_block === null;
    $guard = 0;

    while (true) {
      if (++$guard > 100000) {
        break;
      }

      // The A/B remainder joins the end of its group once the
      // wait since the sample finished has elapsed.
      if (!$rest_inserted && $rest_insert_at !== null && $t >= $rest_insert_at) {
        $insert_at_index = count($blocks);
        if (!$own_timed) {
          foreach ($blocks as $block_index => $block) {
            if ($block['group'] === 'timed') {
              $insert_at_index = $block_index;
              break;
            }
          }
        }
        array_splice($blocks, $insert_at_index, 0, [$rest_block]);
        $rest_inserted = true;
      }

      $day = gmdate('Y-m-d', $t);
      $budget = $per_ten;
      if (isset($daily_used[$day])) {
        $budget = min($budget, max(0, $per_day - $daily_used[$day]));
      }
      $can_send = $t >= $paused_until && $budget > 0;
      $sent = 0;
      $block_count = count($blocks);
      for ($bi = 0; $bi < $block_count; $bi++) {
        if ($blocks[$bi]['remaining'] <= 0) {
          continue;
        }
        // Window ended: the processor drops the campaign, its
        // remaining recipients never send.
        if ($blocks[$bi]['end'] !== null && $t > $blocks[$bi]['end']) {
          if ($blocks[$bi]['positions'] !== null) {
            $position_count = count($blocks[$bi]['positions']);
            for ($k = $blocks[$bi]['next']; $k < $position_count; $k++) {
              $expired[$blocks[$bi]['positions'][$k]] = true;
            }
            if ($blocks[$bi]['own'] === 1 && $rest_block !== null && $rest_insert_at === null) {
              $rest_insert_at = $t + $ab['wait_hours'] * HOUR_IN_SECONDS;
            }
          }
          $blocks[$bi]['remaining'] = 0;
          continue;
        }
        if (!$can_send) {
          continue;
        }
        if ($budget <= 0) {
          // The processor returns as soon as the per-run
          // budget is spent; later campaigns are not even
          // window-checked in that run.
          break;
        }
        if ($blocks[$bi]['start'] !== null && $t < $blocks[$bi]['start']) {
          continue;
        }
        $n = min($budget, $blocks[$bi]['remaining']);
        if ($blocks[$bi]['positions'] !== null) {
          for ($k = 0; $k < $n; $k++) {
            $times[$blocks[$bi]['positions'][$blocks[$bi]['next'] + $k]] = $t;
          }
          $blocks[$bi]['next'] += $n;
          if ($blocks[$bi]['own'] === 1 && $rest_block !== null && $rest_insert_at === null && $blocks[$bi]['remaining'] - $n <= 0) {
            $rest_insert_at = $t + $ab['wait_hours'] * HOUR_IN_SECONDS;
          }
        }
        $blocks[$bi]['remaining'] -= $n;
        $budget -= $n;
        $sent += $n;
        if (!isset($daily_used[$day])) {
          $daily_used[$day] = 0;
        }
        $daily_used[$day] += $n;
      }

      // This campaign is fully projected when both its blocks
      // (or its single block) are drained or dropped.
      $own_done = $rest_inserted;
      foreach ($blocks as $block) {
        if ($block['own'] > 0 && $block['remaining'] > 0) {
          $own_done = false;
          break;
        }
      }
      if ($own_done) {
        break;
      }

      if ($sent > 0) {
        $t += 600;
        continue;
      }

      // Nothing could send in this run: jump to the next
      // moment something can change, on the 10-minute grid
      // anchored at the start.
      $candidates = [];
      if ($paused_until > $t) {
        $candidates[] = $paused_until;
      }
      if (!$rest_inserted && $rest_insert_at !== null && $rest_insert_at > $t) {
        $candidates[] = $rest_insert_at;
      }
      foreach ($blocks as $block) {
        if ($block['remaining'] > 0 && $block['start'] !== null && $block['start'] > $t) {
          $candidates[] = $block['start'];
        }
      }
      if (isset($daily_used[$day]) && $daily_used[$day] >= $per_day) {
        $candidates[] = gmmktime(0, 0, 0, intval(gmdate('n', $t)), intval(gmdate('j', $t)) + 1, intval(gmdate('Y', $t)));
      }
      if (empty($candidates)) {
        break;
      }
      $next = min($candidates);
      $steps = (int) ceil(($next - $start_ts) / 600);
      $new_t = $start_ts + $steps * 600;
      $t = $new_t > $t ? $new_t : $t + 600;
    }

    // Anything of this campaign left unresolved (only the
    // safety guard or a dead end can leave some) never sends.
    foreach ($blocks as $block) {
      if ($block['own'] > 0 && $block['remaining'] > 0 && $block['positions'] !== null) {
        $position_count = count($block['positions']);
        for ($k = $block['next']; $k < $position_count; $k++) {
          $expired[$block['positions'][$k]] = true;
        }
      }
    }
    if (!$rest_inserted && $rest_block !== null) {
      foreach ($rest_positions as $position) {
        $expired[$position] = true;
      }
    }

    $all_times = array_values($times);
    return [
      'times' => $times,
      'expired' => $expired,
      'expired_count' => count($expired),
      'first' => $all_times ? min($all_times) : null,
      'last' => $all_times ? max($all_times) : null,
      'ahead' => $ahead_total,
      'per_ten' => $per_ten,
      'per_day' => $per_day,
      'paused' => $paused_manual || $paused_until > $start_ts,
      'paused_manual' => $paused_manual,
      'paused_until' => $paused_until ? $paused_until : null,
      'window_start' => $own_window['start'],
      'window_end' => $own_window['end'],
      'ab' => $ab === null ? null : [
        'sample' => count($ab['sample_positions']),
        'rest' => count($ab['rest_positions']),
        'wait_hours' => $ab['wait_hours'],
      ],
    ];
  }

  public function mailpn_save_post($post_id)
  {
    // If this is an autosave, our form has not been submitted
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
      return $post_id;
    }

    // Check if this is a mailpn_mail post type
    if (get_post_type($post_id) !== 'mailpn_mail') {
      return $post_id;
    }

    // Check the user's permissions
    if (!current_user_can('edit_post', $post_id)) {
      return $post_id;
    }

    // Check if we have the required fields
    if (!array_key_exists('mailpn_type', $_POST)) {
      return $post_id;
    }

    // Always require nonce verification
    if (!array_key_exists('mailpn_ajax_nonce', $_POST)) {
      return $post_id;
    }

    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mailpn_ajax_nonce'])), 'mailpn-admin-nonce')) {
      return $post_id;
    }

    // Don't process if this is a duplicate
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
          } else {
            update_post_meta($post_id, $mailpn_field['id'], '');
          }
        }
      }
    }

    // ONE TIME email processing (the WooCommerce product buyers
    // type, added in 1.0.162, is also a send-once campaign: its
    // audience is resolved by MAILPN_Mailing::mailpn_get_users_to()
    // from the selected product instead of the distribution fields)
    if (in_array(get_post_meta($post_id, 'mailpn_type', true), ['email_one_time', 'woo_product_buyers']) && (empty(get_post_meta($post_id, 'mailpn_status', true)) || !in_array(get_post_meta($post_id, 'mailpn_status', true), ['queue', 'sent']))) {
      $mailing_plugin = new MAILPN_Mailing();

      $users_to = $mailing_plugin->mailpn_get_users_to($post_id);
      if (!empty($users_to)) {
        foreach ($users_to as $index => $user_id) {
          $mailing_plugin->mailpn_queue_add($post_id, $user_id);

          if ($index == (count($users_to) - 1)) {
            update_post_meta($post_id, 'mailpn_status', 'queue');
          }
        }
      }
    }
  }

  public function mailpn_mail_posts_columns($columns)
  {
    $new_columns = [];

    $new_columns['cb']    = isset($columns['cb']) ? $columns['cb'] : '<input type="checkbox" />';
    $new_columns['title'] = isset($columns['title']) ? $columns['title'] : __('Title', 'mailpn');
    $new_columns['mailpn_mail_subject'] = __('Subject', 'mailpn');
    $new_columns['mailpn_mail_type']   = __('Mail Type', 'mailpn');
    $new_columns['mailpn_mail_status'] = __('Status', 'mailpn');

    if (isset($columns['date'])) {
      $new_columns['date'] = $columns['date'];
    }

    return $new_columns;
  }

  public function mailpn_mail_posts_custom_column($column_slug, $post_id)
  {
    switch ($column_slug) {
      case 'mailpn_mail_subject':
        // Real subject line: the explicit Email subject field when set,
        // otherwise the campaign title (which is what the sender uses
        // as the subject in that case). Show subject B too when an A/B
        // test is configured for this campaign.
        $mailpn_subject = trim((string) get_post_meta($post_id, 'mailpn_subject', true));
        echo esc_html($mailpn_subject !== '' ? $mailpn_subject : get_the_title($post_id));
        $mailpn_subject_b = get_post_meta($post_id, 'mailpn_ab_subject_b', true);
        if (!empty($mailpn_subject_b)) {
          echo '<br><small>' . esc_html__('Subject B:', 'mailpn') . ' ' . esc_html($mailpn_subject_b) . '</small>';
        }
        break;

      case 'mailpn_mail_type':
        $mail_type = get_post_meta($post_id, 'mailpn_type', true);
        if ($mail_type) {
          ?>
          <p><i class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-mr-10">mark_email_read</i>
            <?php echo isset(MAILPN_Data::mailpn_mail_types()[$mail_type]) ? esc_html(MAILPN_Data::mailpn_mail_types()[$mail_type]) : esc_html($mail_type); ?>
          </p>
          <?php
          // Distribution info
          $distribution = get_post_meta($post_id, 'mailpn_distribution', true);
          if (!empty($distribution)) {
            ?>
            <div class="mailpn-column-meta">
              <?php if ($distribution === 'private_role'): ?>
                <?php
                  $roles = get_post_meta($post_id, 'mailpn_distribution_role', true);
                  if (!empty($roles) && is_array($roles)):
                    global $wp_roles;
                ?>
                  <span class="mailpn-column-meta-item" title="<?php esc_attr_e('Roles receiving this email', 'mailpn'); ?>">
                    <i class="material-icons-outlined">group</i>
                    <?php
                      $role_names = [];
                      foreach ($roles as $role_slug) {
                        $role_names[] = isset($wp_roles->roles[$role_slug]) ? $wp_roles->roles[$role_slug]['name'] : $role_slug;
                      }
                      echo esc_html(implode(', ', $role_names));
                    ?>
                  </span>
                <?php endif; ?>
              <?php elseif ($distribution === 'private_user'): ?>
                <?php
                  $user_list = get_post_meta($post_id, 'mailpn_distribution_user', true);
                  $user_count = !empty($user_list) && is_array($user_list) ? count($user_list) : 0;
                ?>
                <span class="mailpn-column-meta-item" title="<?php esc_attr_e('Specific users', 'mailpn'); ?>">
                  <i class="material-icons-outlined">person</i>
                  <?php
                  /* translators: %d: number of users */
                  echo esc_html(sprintf(_n('%d user', '%d users', $user_count, 'mailpn'), $user_count)); ?>
                </span>
              <?php elseif ($distribution === 'public'): ?>
                <span class="mailpn-column-meta-item" title="<?php esc_attr_e('All users', 'mailpn'); ?>">
                  <i class="material-icons-outlined">public</i>
                  <?php esc_html_e('All users', 'mailpn'); ?>
                </span>
              <?php endif; ?>

              <?php
              // Delay info for welcome emails
              if ($mail_type === 'email_welcome') {
                $delay_enabled = get_post_meta($post_id, 'mailpn_welcome_delay_enabled', true);
                if ($delay_enabled === 'on') {
                  $delay_value = get_post_meta($post_id, 'mailpn_welcome_delay_value', true);
                  $delay_unit = get_post_meta($post_id, 'mailpn_welcome_delay_unit', true);
                  if (!empty($delay_value) && !empty($delay_unit)) {
                    $unit_labels = [
                      /* translators: %d: number of hours */
                      'hours' => _n_noop('%d hour', '%d hours', 'mailpn'),
                      /* translators: %d: number of days */
                      'days' => _n_noop('%d day', '%d days', 'mailpn'),
                      /* translators: %d: number of weeks */
                      'weeks' => _n_noop('%d week', '%d weeks', 'mailpn'),
                      /* translators: %d: number of months */
                      'months' => _n_noop('%d month', '%d months', 'mailpn'),
                    ];
                    $delay_label = isset($unit_labels[$delay_unit])
                      ? sprintf(translate_nooped_plural($unit_labels[$delay_unit], intval($delay_value)), intval($delay_value))
                      : $delay_value . ' ' . $delay_unit;
                    ?>
                    <span class="mailpn-column-meta-item mailpn-column-meta-delay" title="<?php esc_attr_e('Sending delay', 'mailpn'); ?>">
                      <i class="material-icons-outlined">schedule</i>
                      <?php echo esc_html($delay_label); ?>
                    </span>
                    <?php
                  }
                }
              }
              ?>
            </div>
          <?php
          }
        } else {
          ?>
          <p><i
              class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-20 mailpn-color-red mailpn-mr-10">mark_email_read</i>
            <?php esc_html_e('Unset email type.', 'mailpn'); ?></p>
          <?php
        }
        break;

      case 'mailpn_mail_status':
        $mailpn_status = get_post_meta($post_id, 'mailpn_status', true);
        $mail_type = get_post_meta($post_id, 'mailpn_type', true);
        $wp_post_status = get_post_status($post_id);
        $sent_count = count(get_posts(['fields' => 'ids', 'numberposts' => -1, 'post_type' => 'mailpn_rec', 'post_status' => ['any'], 'meta_key' => 'mailpn_rec_mail_id', 'meta_value' => $post_id]));
        $mailpn_timestamps = get_post_meta($post_id, 'mailpn_timestamp_sent', true);
        $last_sent = !empty($mailpn_timestamps) && is_array($mailpn_timestamps) ? end($mailpn_timestamps) : '';
        /* translators: %d: number of emails sent */
        $send_count_label = $sent_count > 0 ? sprintf(__('%d sent', 'mailpn'), $sent_count) : '';

        // Time window info
        $time_window_label = '';
        if (get_post_meta($post_id, 'mailpn_time', true) === 'on') {
          $tw_date_start = get_post_meta($post_id, 'mailpn_date_start', true);
          $tw_time_start = get_post_meta($post_id, 'mailpn_time_start', true);
          $tw_date_end = get_post_meta($post_id, 'mailpn_date_end', true);
          $tw_time_end = get_post_meta($post_id, 'mailpn_time_end', true);
          $date_format = get_option('date_format');
          if (!empty($tw_date_start)) {
            $start_str = $tw_date_start . (!empty($tw_time_start) ? ' ' . $tw_time_start : ' 00:00');
            $start_ts = strtotime($start_str);
            if ($start_ts && $start_ts > current_time('timestamp')) {
              /* translators: %s: scheduled date and time */
              $time_window_label = sprintf(__('Scheduled: %s', 'mailpn'), date_i18n($date_format . ' H:i', $start_ts));
            }
          }
          if (!empty($tw_date_end)) {
            $end_str = $tw_date_end . (!empty($tw_time_end) ? ' ' . $tw_time_end : ' 23:59');
            $end_ts = strtotime($end_str);
            if ($end_ts) {
              /* translators: %s: expiration date and time */
              $end_label = sprintf(__('Expires: %s', 'mailpn'), date_i18n($date_format . ' H:i', $end_ts));
              $time_window_label = !empty($time_window_label) ? $time_window_label . ' · ' . $end_label : $end_label;
            }
          }
        }

        if ($mailpn_status === 'queue') {
          // Currently sending
          $mailpn_queue_data = get_option('mailpn_queue');
          $emails_pending = !empty($mailpn_queue_data[$post_id]) ? count($mailpn_queue_data[$post_id]) : 0;
          $emails_total = $emails_pending + $sent_count;
          ?>
          <span class="mailpn-column-status-badge mailpn-column-status-queue mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
            <i class="material-icons-outlined mailpn-vertical-align-middle">send</i>
            <?php esc_html_e('Sending...', 'mailpn'); ?>
          </span>
          <?php if ($emails_total > 0): ?>
            <span class="mailpn-column-status-detail"><?php echo esc_html($sent_count); ?> <?php esc_html_e('of', 'mailpn'); ?> <?php echo esc_html($emails_total); ?></span>
          <?php endif; ?>
          <?php if (!empty($time_window_label)): ?>
            <span class="mailpn-column-status-detail"><i class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-16">schedule</i> <?php echo esc_html($time_window_label); ?></span>
          <?php endif; ?>
          <?php

        } elseif ($mailpn_status === 'sent' && $mail_type === 'email_periodic') {
          // Periodic email — sent at least once, will send again
          $period = get_post_meta($post_id, 'mailpn_periodic_period', true);
          $next_send = !empty($last_sent) && !empty($period)
            ? $last_sent + MAILPN_Cron::mailpn_periodic_interval_seconds_static($period)
            : 0;
          ?>
          <span class="mailpn-column-status-badge mailpn-column-status-active mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
            <i class="material-icons-outlined mailpn-vertical-align-middle">autorenew</i>
            <?php esc_html_e('Active', 'mailpn'); ?>
          </span>
          <span class="mailpn-column-status-detail">
            <?php echo esc_html($send_count_label); ?>
            <?php if ($next_send > 0): ?>
              · <?php
              /* translators: %s: next scheduled send date and time */
              echo esc_html(sprintf(__('Next: %s', 'mailpn'), date_i18n(get_option('date_format') . ' H:i', $next_send))); ?>
            <?php endif; ?>
          </span>
          <?php

        } elseif ($mailpn_status === 'sent') {
          // Non-periodic sent email
          ?>
          <span class="mailpn-column-status-badge mailpn-column-status-sent mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
            <i class="material-icons-outlined mailpn-vertical-align-middle">check_circle</i>
            <?php esc_html_e('Sent', 'mailpn'); ?>
          </span>
          <span class="mailpn-column-status-detail">
            <?php if ($sent_count > 0): ?>
              <?php
              /* translators: %d: number of email recipients */
              echo esc_html(sprintf(__('%d recipients', 'mailpn'), $sent_count)); ?>
            <?php endif; ?>
            <?php if (!empty($last_sent)): ?>
              · <?php echo esc_html(date_i18n(get_option('date_format'), $last_sent)); ?>
            <?php endif; ?>
          </span>
          <?php

        } elseif ($wp_post_status === 'publish') {
          // Published template with no explicit status
          if ($mail_type === 'email_periodic') {
            // Periodic waiting for first send
            ?>
            <span class="mailpn-column-status-badge mailpn-column-status-scheduled mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
              <i class="material-icons-outlined mailpn-vertical-align-middle">schedule_send</i>
              <?php esc_html_e('Scheduled', 'mailpn'); ?>
            </span>
            <span class="mailpn-column-status-detail">
              <?php if (!empty($time_window_label)): ?>
                <i class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-16">schedule</i> <?php echo esc_html($time_window_label); ?>
              <?php else: ?>
                <?php esc_html_e('Waiting for first send', 'mailpn'); ?>
              <?php endif; ?>
            </span>
            <?php
          } elseif (in_array($mail_type, ['email_welcome', 'newsletter_welcome', 'email_verify_code', 'email_password_reset', 'email_coded', 'email_published_content', 'email_woocommerce_purchase', 'email_woocommerce_abandoned_cart'])) {
            // Event-triggered email
            ?>
            <span class="mailpn-column-status-badge mailpn-column-status-active mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
              <i class="material-icons-outlined mailpn-vertical-align-middle">bolt</i>
              <?php esc_html_e('Active', 'mailpn'); ?>
            </span>
            <?php if ($sent_count > 0): ?>
              <span class="mailpn-column-status-detail"><?php echo esc_html($send_count_label); ?></span>
            <?php else: ?>
              <span class="mailpn-column-status-detail"><?php esc_html_e('Waiting for trigger', 'mailpn'); ?></span>
            <?php endif; ?>
            <?php
          } elseif (in_array($mail_type, ['email_one_time', 'woo_product_buyers'], true) && $sent_count > 0) {
            // One-time already sent (status meta may have been lost)
            ?>
            <span class="mailpn-column-status-badge mailpn-column-status-sent mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
              <i class="material-icons-outlined mailpn-vertical-align-middle">check_circle</i>
              <?php esc_html_e('Sent', 'mailpn'); ?>
            </span>
            <span class="mailpn-column-status-detail"><?php
            /* translators: %d: number of email recipients */
            echo esc_html(sprintf(__('%d recipients', 'mailpn'), $sent_count)); ?></span>
            <?php
          } elseif (in_array($mail_type, ['email_one_time', 'woo_product_buyers'], true)) {
            // One-time ready to send
            ?>
            <span class="mailpn-column-status-badge mailpn-column-status-ready mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
              <i class="material-icons-outlined mailpn-vertical-align-middle">pending</i>
              <?php esc_html_e('Ready', 'mailpn'); ?>
            </span>
            <?php if (!empty($time_window_label)): ?>
              <span class="mailpn-column-status-detail"><i class="material-icons-outlined mailpn-vertical-align-middle mailpn-font-size-16">schedule</i> <?php echo esc_html($time_window_label); ?></span>
            <?php endif; ?>
            <?php
          } else {
            // Other published types
            ?>
            <span class="mailpn-column-status-badge mailpn-column-status-active mailpn-status-clickable" data-post-id="<?php echo esc_attr($post_id); ?>">
              <i class="material-icons-outlined mailpn-vertical-align-middle">check_circle</i>
              <?php esc_html_e('Active', 'mailpn'); ?>
            </span>
            <?php if ($sent_count > 0): ?>
              <span class="mailpn-column-status-detail"><?php echo esc_html($send_count_label); ?></span>
            <?php endif; ?>
            <?php
          }

        } else {
          // WordPress draft
          ?>
          <span class="mailpn-column-status-badge mailpn-column-status-draft">
            <i class="material-icons-outlined mailpn-vertical-align-middle">drafts</i>
            <?php esc_html_e('Draft', 'mailpn'); ?>
          </span>
          <?php
        }
        break;
    }
  }

  /**
   * Handle form save action for mail post type.
   *
   * @param int $element_id The element ID (post ID or user ID)
   * @param array $key_value The form data
   * @param string $mailpn_form_type The form type (post, user, option)
   * @param string $mailpn_form_subtype The form subtype
   * @since 1.0.0
   */
  public function mailpn_form_save($element_id, $key_value, $mailpn_form_type, $mailpn_form_subtype)
  {
    $post_type = !empty(get_post_type($element_id)) ? get_post_type($element_id) : 'mailpn_mail';

    if ($post_type == 'mailpn_mail') {
      switch ($mailpn_form_type) {
        case 'post':
          switch ($mailpn_form_subtype) {
            case 'post_new':
            case 'post_edit':
              $mailpn_form_data = array();
              if (!empty($key_value)) {
                foreach ($key_value as $key => $value) {
                  if (strpos($key, 'mailpn_') !== false) {
                    $mailpn_form_data[$key] = $value;
                    delete_post_meta($element_id, $key);
                  }
                }
              }

              // Complete the save the collector above starts: write the
              // collected values back, restricted to the mail editor's
              // own field set (the same allowlist source the form
              // dispatcher uses, so server-side state keys stay
              // unwritable from a form submission). This second half of
              // the pattern — present in full in
              // MAILPN_Post_Type_Rec::mailpn_form_save() — was missing
              // here, so the collector deleted every value the
              // dispatcher had just stored and a post_new/post_edit
              // save of a mail silently lost all its fields. Title and
              // description need no handling here: the dispatcher
              // already applies them to the post itself.
              if (!empty($mailpn_form_data)) {
                $mailpn_allowed_keys = array();
                foreach ($this->mailpn_get_fields_meta() as $mailpn_field) {
                  if (!empty($mailpn_field['id'])) {
                    $mailpn_allowed_keys[] = $mailpn_field['id'];
                  }
                }
                $mailpn_allowed_keys = apply_filters('mailpn_allowed_post_meta_keys', $mailpn_allowed_keys, $post_type);
                foreach ($mailpn_form_data as $key => $value) {
                  if (in_array($key, $mailpn_allowed_keys, true)) {
                    update_post_meta($element_id, $key, $value);
                  }
                }
              }
              break;
          }
          break;
      }
    }
  }

  /**
   * Build the schedule preview HTML for the meta box.
   *
   * @param int $post_id The mail template post ID.
   * @return string HTML content.
   */
  public static function mailpn_get_schedule_preview_html($post_id) {
    if (empty($post_id) || get_post_type($post_id) !== 'mailpn_mail') {
      return '';
    }

    $mail_type       = get_post_meta($post_id, 'mailpn_type', true);
    $mailpn_status   = get_post_meta($post_id, 'mailpn_status', true);
    $wp_post_status  = get_post_status($post_id);
    $timestamps_sent = get_post_meta($post_id, 'mailpn_timestamp_sent', true);
    $last_sent       = !empty($timestamps_sent) && is_array($timestamps_sent) ? end($timestamps_sent) : 0;

    // Count sent emails
    $sent_count = count(get_posts([
      'fields'      => 'ids',
      'numberposts' => -1,
      'post_type'   => 'mailpn_rec',
      'post_status' => ['any'],
      'meta_key'    => 'mailpn_rec_mail_id',
      'meta_value'  => $post_id,
    ]));

    // Queue info
    $queue_data     = get_option('mailpn_queue');
    $queue_pending  = !empty($queue_data[$post_id]) ? count($queue_data[$post_id]) : 0;

    ob_start();
    ?>
    <div class="mailpn-schedule-preview">
      <h4 class="mailpn-section-header">
        <i class="material-icons-outlined mailpn-section-header-icon">insights</i>
        <?php esc_html_e('Send overview', 'mailpn'); ?>
      </h4>
      <div class="mailpn-schedule-preview-grid">
        <div class="mailpn-sp-card mailpn-sp-card-blue">
          <div class="mailpn-sp-card-value mailpn-sp-card-value-blue"><?php echo esc_html($sent_count); ?></div>
          <div class="mailpn-sp-card-label"><?php esc_html_e('Emails sent', 'mailpn'); ?></div>
        </div>
        <?php if ($queue_pending > 0): ?>
        <div class="mailpn-sp-card mailpn-sp-card-yellow">
          <div class="mailpn-sp-card-value mailpn-sp-card-value-yellow"><?php echo esc_html($queue_pending); ?></div>
          <div class="mailpn-sp-card-label"><?php esc_html_e('In queue', 'mailpn'); ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($last_sent)): ?>
        <div class="mailpn-sp-card mailpn-sp-card-green">
          <div class="mailpn-sp-card-value mailpn-sp-card-value-small mailpn-sp-card-value-green"><?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $last_sent)); ?></div>
          <div class="mailpn-sp-card-label"><?php esc_html_e('Last sent', 'mailpn'); ?></div>
        </div>
        <?php endif; ?>
      </div>

      <?php
      // Upcoming sends for periodic emails
      if ($mail_type === 'email_periodic' && $wp_post_status === 'publish') {
        $period     = get_post_meta($post_id, 'mailpn_periodic_period', true);
        $interval   = !empty($period) ? MAILPN_Cron::mailpn_periodic_interval_seconds_static($period) : 0;
        $period_labels = [
          'hourly'  => __('Each hour', 'mailpn'),
          'daily'   => __('Each day', 'mailpn'),
          'weekly'  => __('Each week', 'mailpn'),
          'monthly' => __('Each month', 'mailpn'),
          'yearly'  => __('Each year', 'mailpn'),
        ];
        $period_label = isset($period_labels[$period]) ? $period_labels[$period] : $period;

        if ($interval > 0) {
          $base_time = !empty($last_sent) ? $last_sent : current_time('timestamp');
          $now       = current_time('timestamp');
          // Find the next occurrence after now
          $next = $base_time + $interval;
          while ($next < $now) {
            $next += $interval;
          }
          ?>
          <h4 class="mailpn-section-header mailpn-section-header-small">
            <i class="material-icons-outlined mailpn-section-header-icon">event_repeat</i>
            <?php esc_html_e('Upcoming scheduled sends', 'mailpn'); ?>
            <span class="mailpn-section-header-subtitle">(<?php echo esc_html($period_label); ?>)</span>
          </h4>
          <table class="mailpn-emails-table">
            <thead>
              <tr>
                <th>#</th>
                <th><?php esc_html_e('Scheduled date', 'mailpn'); ?></th>
                <th><?php esc_html_e('Time remaining', 'mailpn'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php for ($i = 0; $i < 5; $i++):
                $send_time = $next + ($i * $interval);
                $diff      = $send_time - $now;
                if ($diff < HOUR_IN_SECONDS) {
                  /* translators: %d: number of minutes remaining */
                  $remaining = sprintf(__('%d min', 'mailpn'), max(1, intval($diff / 60)));
                } elseif ($diff < DAY_IN_SECONDS) {
                  /* translators: %d: number of hours remaining */
                  $remaining = sprintf(__('%d hours', 'mailpn'), intval($diff / HOUR_IN_SECONDS));
                } else {
                  /* translators: %d: number of days remaining */
                  $remaining = sprintf(__('%d days', 'mailpn'), intval($diff / DAY_IN_SECONDS));
                }
              ?>
              <tr>
                <td><?php echo esc_html($i + 1); ?></td>
                <td>
                  <i class="material-icons-outlined mailpn-table-icon">schedule</i>
                  <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $send_time)); ?>
                </td>
                <td><?php echo esc_html($remaining); ?></td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
          <?php
        }
      }

      // Send history
      if (!empty($timestamps_sent) && is_array($timestamps_sent) && count($timestamps_sent) > 0) {
        ?>
        <h4 class="mailpn-section-header mailpn-section-header-small">
          <i class="material-icons-outlined mailpn-section-header-icon">history</i>
          <?php esc_html_e('Send history', 'mailpn'); ?>
        </h4>
        <table class="mailpn-emails-table">
          <thead>
            <tr>
              <th class="mailpn-table-th-left">#</th>
              <th class="mailpn-table-th-left"><?php esc_html_e('Date', 'mailpn'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php
            $reversed = array_reverse($timestamps_sent);
            $shown = array_slice($reversed, 0, 10);
            foreach ($shown as $idx => $ts): ?>
            <tr>
              <td class="mailpn-table-td-default"><?php echo esc_html(count($timestamps_sent) - $idx); ?></td>
              <td class="mailpn-table-td-default">
                <i class="material-icons-outlined mailpn-font-size-16 mailpn-vertical-align-middle">check_circle</i>
                <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i:s', $ts)); ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($timestamps_sent) > 10): ?>
            <tr>
              <td colspan="2" class="mailpn-table-td-muted-italic">
                <?php
                /* translators: %d: number of additional send history entries */
                echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($timestamps_sent) - 10)); ?>
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
        <?php
      }
      ?>
    </div>
    <?php
    return ob_get_clean();
  }

  /**
   * Build schedule detail HTML for the status popup (AJAX).
   *
   * @param int $post_id The mail template post ID.
   * @return string HTML content.
   */
  public static function mailpn_get_status_popup_html($post_id) {
    if (empty($post_id) || get_post_type($post_id) !== 'mailpn_mail') {
      return '<p>' . esc_html__('Invalid email template.', 'mailpn') . '</p>';
    }

    $mail_type       = get_post_meta($post_id, 'mailpn_type', true);
    $mailpn_status   = get_post_meta($post_id, 'mailpn_status', true);
    $wp_post_status  = get_post_status($post_id);
    $timestamps_sent = get_post_meta($post_id, 'mailpn_timestamp_sent', true);
    $last_sent       = !empty($timestamps_sent) && is_array($timestamps_sent) ? end($timestamps_sent) : 0;
    $mail_types      = MAILPN_Data::mailpn_mail_types();
    $type_label      = isset($mail_types[$mail_type]) ? $mail_types[$mail_type] : $mail_type;

    $sent_count = count(get_posts([
      'fields'      => 'ids',
      'numberposts' => -1,
      'post_type'   => 'mailpn_rec',
      'post_status' => ['any'],
      'meta_key'    => 'mailpn_rec_mail_id',
      'meta_value'  => $post_id,
    ]));

    $queue_data    = get_option('mailpn_queue');
    $queue_pending = !empty($queue_data[$post_id]) ? count($queue_data[$post_id]) : 0;

    ob_start();
    ?>
    <div class="mailpn-status-popup-inner">
      <h3 class="mailpn-section-header mailpn-status-popup-header">
        <i class="material-icons-outlined">mail</i>
        <?php echo esc_html(get_the_title($post_id)); ?>
      </h3>

      <div class="mailpn-info-stats-grid">
        <div class="mailpn-info-stat-card">
          <div class="mailpn-info-stat-label"><?php esc_html_e('Type', 'mailpn'); ?></div>
          <div class="mailpn-info-stat-value"><?php echo esc_html($type_label); ?></div>
        </div>
        <div class="mailpn-info-stat-card">
          <div class="mailpn-info-stat-label"><?php esc_html_e('Total sent', 'mailpn'); ?></div>
          <div class="mailpn-info-stat-value mailpn-info-stat-value-large"><?php echo esc_html($sent_count); ?></div>
        </div>
      </div>

      <?php
      // Bounce figures from the automatic bounce processing log
      // (1.0.248): only shown once at least one bounce has been
      // attributed to this campaign. Bounces that could not be
      // attributed to a campaign are not counted here.
      if (class_exists('MAILPN_Bounce_Processor')):
        $mailpn_bounce_rates = MAILPN_Bounce_Processor::campaign_rates($post_id);
        if ($mailpn_bounce_rates['total'] > 0):
          ?>
          <div class="mailpn-info-stats-grid">
            <div class="mailpn-info-stat-card">
              <div class="mailpn-info-stat-label"><?php esc_html_e('Bounced', 'mailpn'); ?></div>
              <div class="mailpn-info-stat-value mailpn-info-stat-value-large"><?php echo esc_html($mailpn_bounce_rates['total']); ?></div>
            </div>
            <div class="mailpn-info-stat-card">
              <div class="mailpn-info-stat-label"><?php esc_html_e('Bounce rate', 'mailpn'); ?></div>
              <div class="mailpn-info-stat-value mailpn-info-stat-value-large"><?php echo esc_html(number_format_i18n($mailpn_bounce_rates['bounce_rate'], 2)); ?>%</div>
            </div>
            <div class="mailpn-info-stat-card">
              <div class="mailpn-info-stat-label"><?php esc_html_e('Hard / Soft', 'mailpn'); ?></div>
              <div class="mailpn-info-stat-value mailpn-info-stat-value-large"><?php echo esc_html($mailpn_bounce_rates['hard'] . ' / ' . $mailpn_bounce_rates['soft']); ?></div>
            </div>
          </div>
          <?php
        endif;
      endif;
      ?>

      <?php if ($queue_pending > 0): ?>
      <div class="mailpn-warning-banner">
        <i class="material-icons-outlined mailpn-warning-icon">hourglass_top</i>
        <span><?php
        /* translators: %d: number of emails pending in the send queue */
        echo esc_html(sprintf(__('%d emails pending in queue', 'mailpn'), $queue_pending)); ?></span>
      </div>
      <?php endif; ?>

      <?php if (!empty($last_sent)): ?>
      <div class="mailpn-meta-info">
        <i class="material-icons-outlined mailpn-table-icon mailpn-vertical-align-middle">schedule</i>
        <?php
        /* translators: %s: date and time of the last send */
        echo esc_html(sprintf(__('Last sent: %s', 'mailpn'), date_i18n(get_option('date_format') . ' H:i', $last_sent))); ?>
      </div>
      <?php endif; ?>

      <?php
      // Upcoming sends for periodic emails
      if ($mail_type === 'email_periodic' && $wp_post_status === 'publish') {
        $period   = get_post_meta($post_id, 'mailpn_periodic_period', true);
        $interval = !empty($period) ? MAILPN_Cron::mailpn_periodic_interval_seconds_static($period) : 0;
        $period_labels = [
          'hourly'  => __('Each hour', 'mailpn'),
          'daily'   => __('Each day', 'mailpn'),
          'weekly'  => __('Each week', 'mailpn'),
          'monthly' => __('Each month', 'mailpn'),
          'yearly'  => __('Each year', 'mailpn'),
        ];
        $period_label = isset($period_labels[$period]) ? $period_labels[$period] : $period;

        if ($interval > 0) {
          $base_time = !empty($last_sent) ? $last_sent : current_time('timestamp');
          $now       = current_time('timestamp');
          $next      = $base_time + $interval;
          while ($next < $now) {
            $next += $interval;
          }
          ?>
          <h4 class="mailpn-section-header-medium">
            <i class="material-icons-outlined mailpn-icon-size-18">event_repeat</i>
            <?php esc_html_e('Upcoming sends', 'mailpn'); ?>
            <span class="mailpn-section-header-subtitle-alt">(<?php echo esc_html($period_label); ?>)</span>
          </h4>
          <table class="mailpn-emails-table mailpn-emails-table-spaced">
            <tbody>
              <?php for ($i = 0; $i < 5; $i++):
                $send_time = $next + ($i * $interval);
                $diff = $send_time - $now;
                if ($diff < HOUR_IN_SECONDS) {
                  /* translators: %d: number of minutes remaining */
                  $remaining = sprintf(__('%d min', 'mailpn'), max(1, intval($diff / 60)));
                } elseif ($diff < DAY_IN_SECONDS) {
                  /* translators: %d: number of hours remaining */
                  $remaining = sprintf(__('%d hours', 'mailpn'), intval($diff / HOUR_IN_SECONDS));
                } else {
                  /* translators: %d: number of days remaining */
                  $remaining = sprintf(__('%d days', 'mailpn'), intval($diff / DAY_IN_SECONDS));
                }
              ?>
              <tr>
                <td class="mailpn-table-cell-normal">
                  <i class="material-icons-outlined mailpn-table-icon mailpn-vertical-align-middle mailpn-table-icon-blue">schedule</i>
                  <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $send_time)); ?>
                </td>
                <td class="mailpn-table-cell-right"><?php echo esc_html($remaining); ?></td>
              </tr>
              <?php endfor; ?>
            </tbody>
          </table>
          <?php
        }
      }

      // Send history
      if (!empty($timestamps_sent) && is_array($timestamps_sent) && count($timestamps_sent) > 0) {
        ?>
        <h4 class="mailpn-section-header-alt">
          <i class="material-icons-outlined mailpn-font-size-18">history</i>
          <?php esc_html_e('Send history', 'mailpn'); ?>
        </h4>
        <table class="mailpn-emails-table mailpn-emails-table-spaced">
          <tbody>
            <?php
            $reversed = array_reverse($timestamps_sent);
            $shown = array_slice($reversed, 0, 10);
            foreach ($shown as $idx => $ts): ?>
            <tr>
              <td class="mailpn-table-cell-normal">
                <i class="material-icons-outlined mailpn-font-size-16 mailpn-vertical-align-middle mailpn-icon-success">check_circle</i>
                <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i:s', $ts)); ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($timestamps_sent) > 10): ?>
            <tr>
              <td class="mailpn-table-cell-muted">
                <?php
                /* translators: %d: number of additional send history entries */
                echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($timestamps_sent) - 10)); ?>
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
        <?php
      }

      // Scheduled welcome emails pending delivery
      if (in_array($mail_type, ['email_welcome', 'newsletter_welcome'])) {
        $scheduled_welcome = get_option('mailpn_scheduled_welcome_emails', []);
        if (!is_array($scheduled_welcome)) {
          $scheduled_welcome = [];
        }
        // Filter entries for this template, sorted by scheduled_time
        $pending_for_template = [];
        foreach ($scheduled_welcome as $entry) {
          if (!empty($entry['email_id']) && intval($entry['email_id']) === intval($post_id)) {
            $pending_for_template[] = $entry;
          }
        }
        usort($pending_for_template, function($a, $b) {
          return ($a['scheduled_time'] ?? 0) - ($b['scheduled_time'] ?? 0);
        });

        if (!empty($pending_for_template)) {
          $now = current_time('timestamp');
          ?>
          <h4 class="mailpn-section-header-alt">
            <i class="material-icons-outlined mailpn-font-size-18">schedule_send</i>
            <?php
            /* translators: %d: number of scheduled email sends */
            echo esc_html(sprintf(__('Scheduled sends (%d)', 'mailpn'), count($pending_for_template))); ?>
          </h4>
          <table class="mailpn-emails-table mailpn-emails-table-spaced">
            <thead>
              <tr>
                <th class="mailpn-table-th-left-lg"><?php esc_html_e('User', 'mailpn'); ?></th>
                <th class="mailpn-table-th-left-lg"><?php esc_html_e('Scheduled date', 'mailpn'); ?></th>
                <th class="mailpn-table-th-left-lg"><?php esc_html_e('Time remaining', 'mailpn'); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php
              $shown_entries = array_slice($pending_for_template, 0, 15);
              foreach ($shown_entries as $entry):
                $entry_user = get_userdata($entry['user_id']);
                $entry_time = $entry['scheduled_time'];
                $diff = $entry_time - $now;
                if ($diff <= 0) {
                  $remaining = __('Imminent', 'mailpn');
                } elseif ($diff < HOUR_IN_SECONDS) {
                  /* translators: %d: number of minutes remaining */
                  $remaining = sprintf(__('%d min', 'mailpn'), max(1, intval($diff / 60)));
                } elseif ($diff < DAY_IN_SECONDS) {
                  /* translators: %d: number of hours remaining */
                  $remaining = sprintf(__('%d hours', 'mailpn'), intval($diff / HOUR_IN_SECONDS));
                } else {
                  /* translators: %d: number of days remaining */
                  $remaining = sprintf(__('%d days', 'mailpn'), intval($diff / DAY_IN_SECONDS));
                }
              ?>
              <tr>
                <td class="mailpn-table-cell-normal">
                  <?php if ($entry_user): ?>
                    <i class="material-icons-outlined mailpn-icon-size-14 mailpn-vertical-align-middle mailpn-icon-gray">person</i>
                    <?php echo esc_html($entry_user->display_name); ?>
                    <span class="mailpn-user-email-small"><?php echo esc_html($entry_user->user_email); ?></span>
                  <?php else: ?>
                    <span class="mailpn-user-email-small"><?php
                    /* translators: %d: user ID of a deleted user */
                    echo esc_html(sprintf(__('User #%d (deleted)', 'mailpn'), $entry['user_id'])); ?></span>
                  <?php endif; ?>
                </td>
                <td class="mailpn-table-cell-normal">
                  <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $entry_time)); ?>
                </td>
                <td class="mailpn-table-cell-normal mailpn-icon-gray">
                  <?php echo esc_html($remaining); ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (count($pending_for_template) > 15): ?>
              <tr>
                <td colspan="3" class="mailpn-table-cell-empty">
                  <?php
                  /* translators: %d: number of additional scheduled sends */
                  echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($pending_for_template) - 15)); ?>
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
          <?php
        }

        // Also show pending registrations waiting to be processed
        $pending_registrations = get_option('mailpn_pending_welcome_registrations', []);
        if (!is_array($pending_registrations)) {
          $pending_registrations = [];
        }
        $unprocessed = [];
        foreach ($pending_registrations as $reg) {
          if (empty($reg['processed'])) {
            $reg_user = get_userdata($reg['user_id']);
            if ($reg_user && MAILPN_Mailing::mailpn_user_matches_distribution($post_id, $reg['user_id'])) {
              $unprocessed[] = $reg;
            }
          }
        }
        if (!empty($unprocessed)) {
          ?>
          <h4 class="mailpn-section-header-alt">
            <i class="material-icons-outlined mailpn-font-size-18">pending</i>
            <?php
            /* translators: %d: number of pending user registrations */
            echo esc_html(sprintf(__('Pending registrations (%d)', 'mailpn'), count($unprocessed))); ?>
          </h4>
          <table class="mailpn-emails-table mailpn-emails-table-spaced">
            <tbody>
              <?php foreach (array_slice($unprocessed, 0, 10) as $reg):
                $reg_user = get_userdata($reg['user_id']);
              ?>
              <tr>
                <td class="mailpn-table-td-pending">
                  <i class="material-icons-outlined mailpn-icon-size-14 mailpn-vertical-align-middle mailpn-icon-warning">person</i>
                  <?php echo esc_html($reg_user->display_name); ?>
                  <span class="mailpn-user-email-small"><?php echo esc_html($reg_user->user_email); ?></span>
                </td>
                <td class="mailpn-table-td-pending mailpn-color-muted">
                  <?php echo esc_html(date_i18n(get_option('date_format') . ' H:i', $reg['registration_time'])); ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (count($unprocessed) > 10): ?>
              <tr>
                <td colspan="2" class="mailpn-table-cell-empty">
                  <?php
                  /* translators: %d: number of additional pending registrations */
                  echo esc_html(sprintf(__('... and %d more', 'mailpn'), count($unprocessed) - 10)); ?>
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
          <?php
        }

        // If no scheduled and no pending, show info
        if (empty($pending_for_template) && empty($unprocessed)) {
          ?>
          <div class="mailpn-info-banner-neutral">
            <i class="material-icons-outlined mailpn-font-size-18 mailpn-icon-gray">info</i>
            <span class="mailpn-font-size-13 mailpn-color-muted"><?php esc_html_e('No scheduled sends at this time. Emails will be sent when new users register.', 'mailpn'); ?></span>
          </div>
          <?php
        }
      }

      // Resend info
      if ($mail_type === 'email_periodic') {
        ?>
        <div class="mailpn-info-banner-success">
          <i class="material-icons-outlined mailpn-icon-success-green">autorenew</i>
          <span class="mailpn-font-size-13"><?php esc_html_e('This is a recurring email. It will be sent again automatically based on the configured period.', 'mailpn'); ?></span>
        </div>
        <?php
      } elseif (in_array($mail_type, ['email_welcome', 'newsletter_welcome', 'email_published_content', 'email_coded', 'email_woocommerce_purchase', 'email_woocommerce_abandoned_cart'])) {
        ?>
        <div class="mailpn-info-banner-info">
          <i class="material-icons-outlined mailpn-icon-info-blue">bolt</i>
          <span class="mailpn-font-size-13"><?php esc_html_e('This email is triggered automatically by events (new users, purchases, etc.).', 'mailpn'); ?></span>
        </div>
        <?php
      } elseif ($mail_type === 'email_one_time' && $mailpn_status === 'sent') {
        ?>
        <div class="mailpn-info-banner-info">
          <i class="material-icons-outlined mailpn-icon-info-blue">info</i>
          <span class="mailpn-font-size-13"><?php esc_html_e('This is a one-time email. Use "Resend All" from the tools to send it again.', 'mailpn'); ?></span>
        </div>
        <?php
      }
      ?>
    </div>
    <?php
    return ob_get_clean();
  }
}