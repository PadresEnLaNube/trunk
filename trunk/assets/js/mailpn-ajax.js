(function($) {
	'use strict';

  $(document).ready(function() {
    $(document).on('submit', '.mailpn-form', function(e){
      var mailpn_form = $(this);
      var mailpn_btn = mailpn_form.find('input[type="submit"]');
      mailpn_btn.addClass('mailpn-link-disabled').siblings('.mailpn-waiting').removeClass('mailpn-display-none');

      var ajax_url = mailpn_ajax.ajax_url;
      var data = {
        action: 'mailpn_ajax_nopriv',
        mailpn_ajax_nopriv_nonce: mailpn_ajax.mailpn_public_nonce || mailpn_ajax.mailpn_ajax_nonce,
        mailpn_ajax_nopriv_type: 'mailpn_form_save',
        mailpn_form_id: mailpn_form.attr('id'),
        mailpn_form_type: mailpn_btn.attr('data-mailpn-type'),
        mailpn_form_subtype: mailpn_btn.attr('data-mailpn-subtype'),
        mailpn_form_user_id: mailpn_btn.attr('data-mailpn-user-id'),
        mailpn_form_post_id: mailpn_btn.attr('data-mailpn-post-id'),
        mailpn_form_post_type: mailpn_form.attr('data-mailpn-post-type'),
        mailpn_ajax_keys: [],
      };

      if (!(typeof window['mailpn_window_vars'] !== 'undefined')) {
        window['mailpn_window_vars'] = [];
      }

      $(mailpn_form.find('input:not([type="submit"]), select, textarea')).each(function(index, element) {
        if ($(this).parents('.mailpn-html-multi-group').length) {
          if (!(typeof window['mailpn_window_vars']['form_field_' + element.name] !== 'undefined')) {
            window['mailpn_window_vars']['form_field_' + element.name] = [];
          }

          window['mailpn_window_vars']['form_field_' + element.name].push($(element).val());

          data[element.name] = window['mailpn_window_vars']['form_field_' + element.name];
        }else{
          if ($(this).is(':checkbox')) {
            if ($(this).is(':checked')) {
              data[element.name] = $(element).val();
            }else{
              data[element.name] = '';
            }
          }else if ($(this).is(':radio')) {
            if ($(this).is(':checked')) {
              data[element.name] = $(element).val();
            }
          }else{
            data[element.name] = $(element).val();
          }
        }

        data.mailpn_ajax_keys.push({
          id: element.name,
          node: element.nodeName,
          type: element.type,
        });
      });

      $.post(ajax_url, data, function(response) {

        var response_json = $.parseJSON(response);

        if (response_json['error_key'] == 'mailpn_form_save_error_unlogged') {
          mailpn_get_main_message(mailpn_i18n.user_unlogged);

          if (!$('.userspn-profile-wrapper .user-unlogged').length) {
            $('.userspn-profile-wrapper').prepend('<div class="userspn-alert userspn-alert-warning user-unlogged">' + mailpn_i18n.user_unlogged + '</div>');
          }

          MAILPN_Popups.open($('#userspn-profile-popup'));
          $('#userspn-login input#user_login').focus();
        }else if (response_json['error_key'] != '') {
          mailpn_get_main_message(response_json['error_content'] || response_json['error_message'] || mailpn_i18n.an_error_has_occurred);
        }else {
          mailpn_get_main_message(mailpn_i18n.saved_successfully);
        }

        if (response_json['update_list']) {
          $('.mailpn-' + data.mailpn_form_post_type + '-list').html(response_json['update_html']);
        }

        if (response_json['popup_close']) {
          MAILPN_Popups.close();
          $('.mailpn-menu-more-overlay').fadeOut('fast');
        }

        if (response_json['check'] == 'post_check') {
          MAILPN_Popups.close();
          $('.mailpn-menu-more-overlay').fadeOut('fast');
          $('.mailpn-' + data.mailpn_form_post_type + '[data-mailpn-' + data.mailpn_form_post_type + '-id="' + data.mailpn_form_post_id + '"] .mailpn-check-wrapper i').text('mail_alt');
        }else if (response_json['check'] == 'post_uncheck') {
          MAILPN_Popups.close();
          $('.mailpn-menu-more-overlay').fadeOut('fast');
          $('.mailpn-' + data.mailpn_form_post_type + '[data-mailpn-' + data.mailpn_form_post_type + '-id="' + data.mailpn_form_post_id + '"] .mailpn-check-wrapper i').text('radio_button_unchecked');
        }

        mailpn_btn.removeClass('mailpn-link-disabled').siblings('.mailpn-waiting').addClass('mailpn-display-none')
      }).fail(function(jqXHR) {
        // Transport-level failure: recover the button and its loader
        // exactly as on success, and tell the admin it did not save.
        // Prefer the server's own error text when it sent one.
        mailpn_btn.removeClass('mailpn-link-disabled').siblings('.mailpn-waiting').addClass('mailpn-display-none');
        var mailpn_fail_message = mailpn_i18n.an_error_has_occurred;
        var mailpn_fail_json = jqXHR && jqXHR.responseJSON;
        if (!mailpn_fail_json && jqXHR && jqXHR.responseText) {
          try { mailpn_fail_json = $.parseJSON(jqXHR.responseText); } catch (e) { mailpn_fail_json = null; }
        }
        if (mailpn_fail_json && (mailpn_fail_json['error_content'] || mailpn_fail_json['error_message'])) {
          mailpn_fail_message = mailpn_fail_json['error_content'] || mailpn_fail_json['error_message'];
        }
        mailpn_get_main_message(mailpn_fail_message);
      });

      delete window['mailpn_window_vars'];
      return false;
    });

    $(document).on('click', '#mailpn-email-scanner-btn', function(e) {
      e.preventDefault();

      var btn = $(this);
      var loader = btn.siblings('.mailpn-waiting');

      btn.addClass('mailpn-link-disabled');
      loader.removeClass('mailpn-display-none');

      $.post(mailpn_ajax.ajax_url, {
        action: 'mailpn_ajax',
        mailpn_ajax_type: 'mailpn_scan_plugin_emails',
        mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
      }, function(response) {
        response = JSON.parse(response);

        btn.removeClass('mailpn-link-disabled');
        loader.addClass('mailpn-display-none');

        if (response.error_key === '') {
          $('#mailpn-scanner-results-container').html(response.html);
          btn.html('<i class="material-icons-outlined mailpn-vertical-align-middle">search</i> ' + (mailpn_i18n.rescan || 'Re-scan'));
        } else {
          mailpn_get_main_message(response.error_content || mailpn_i18n.an_error_has_occurred);
        }
      });
    });

    $(document).on('click', '.mailpn-scanner-send-test-btn', function(e) {
      e.preventDefault();

      var btn = $(this);
      var resultSpan = btn.siblings('.mailpn-scanner-test-result');

      btn.addClass('mailpn-link-disabled');
      resultSpan.html('<span class="mailpn-waiting"></span>');

      $.post(mailpn_ajax.ajax_url, {
        action: 'mailpn_ajax',
        mailpn_ajax_type: 'mailpn_scan_send_test',
        mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
        scanner_plugin: btn.data('plugin'),
        scanner_file: btn.data('file'),
        scanner_line: btn.data('line'),
      }, function(response) {
        response = JSON.parse(response);

        btn.removeClass('mailpn-link-disabled');

        if (response.error_key === '') {
          resultSpan.html('<small class="mailpn-color-success">✓</small>');
        } else {
          resultSpan.html('<small class="mailpn-color-error" title="' + mailpn_esc_attr(response.error_content || '') + '">✗</small>');
        }
      });
    });

    $(document).on('click', '.mailpn-test-email-btn', function(e) {
      e.preventDefault();

      var btn = $(this);
      var loader = btn.siblings('.mailpn-waiting');
      var result = btn.siblings('.mailpn-test-email-result');

      btn.addClass('mailpn-link-disabled');
      loader.removeClass('mailpn-display-none-soft');
      result.html('');

      var ajax_url = mailpn_ajax.ajax_url;
      var data = {
        action: 'mailpn_ajax',
        mailpn_ajax_type: 'mailpn_test_email_send',
        mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
      };

      $.post(ajax_url, data, function(response) {
        response = JSON.parse(response);

        if (response.error_key == '') {
          mailpn_get_main_message(response.error_content);
          result.html('<p class="mailpn-alert mailpn-alert-success">' + mailpn_esc_html(response.error_content) + '</p>');
        } else {
          mailpn_get_main_message(response.error_content);
          result.html('<p class="mailpn-alert mailpn-alert-error">' + mailpn_esc_html(response.error_content) + '</p>');
        }

        btn.removeClass('mailpn-link-disabled');
        loader.addClass('mailpn-display-none-soft');
      });
    });
  });
})(jQuery);
