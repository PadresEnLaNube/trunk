(function($) {
  'use strict';

  // Define mailpn_form_update function
  window.mailpn_form_update = function (){
    $('.mailpn-field[data-mailpn-parent-option]').closest('.mailpn-input-wrapper').addClass('mailpn-display-none');

    $('.mailpn-field[data-mailpn-parent~="this"]').each(function(index_parent, element_parent) {
      var parent_this = $(this);

      $('.mailpn-field[data-mailpn-parent~=' + parent_this.attr('id') + ']').each(function(index, element) {
        if (parent_this.hasClass('mailpn-checkbox')) {
          if (parent_this.is(':checked') && $(this).attr('data-mailpn-parent-option') == 'on') {
            $(this).closest('.mailpn-input-wrapper').removeClass('mailpn-display-none');
          }
        }else{
          if (parent_this.val() == $(this).attr('data-mailpn-parent-option')) {
            $(this).closest('.mailpn-input-wrapper').removeClass('mailpn-display-none');
          }
        }
      });
    });
  }

  $(document).ready(function() {
      // The show/hide eye is always rendered and toggles only its own field.
      // The strength meter runs only on fields that rendered their opt-in
      // popover (.mailpn-password-popover); it is off by default.
      $(document).on('click', '.mailpn-show-pass', function(e){
        e.preventDefault();
        e.stopPropagation();

        var $toggle = $(this);
        var $input = $toggle.closest('.mailpn-password-input').find('input').first();
        if (!$input.length) {
          return;
        }

        var show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $toggle.find('i').text(show ? 'visibility_off' : 'visibility');
        $toggle.attr('aria-pressed', show ? 'true' : 'false');

        var label = show ? $toggle.attr('data-mailpn-hide-label') : $toggle.attr('data-mailpn-show-label');
        if (label) {
          $toggle.attr('title', label);
          $toggle.attr('aria-label', label);
        }
      });

      function mailpn_pass_check_strength($input) {
        var $checker = $input.closest('.mailpn-password-checker');
        var $popover = $checker.find('.mailpn-password-popover');
        if (!$popover.length) {
          return;
        }

        var pass = $input.val() || '';
        var strength = 0;
        var low_upper_case = $popover.find('.low-upper-case i');
        var number = $popover.find('.one-number i');
        var special_char = $popover.find('.one-special-char i');
        var eight_chars = $popover.find('.eight-character i');

        //If pass contains both lower and uppercase characters
        if (pass.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) {
          strength += 1;
          low_upper_case.text('task_alt');
        } else {
          low_upper_case.text('radio_button_unchecked');
        }

        //If it has numbers and characters
        if (pass.match(/([0-9])/)) {
          strength += 1;
          number.text('task_alt');
        } else {
          number.text('radio_button_unchecked');
        }

        //If it has one special character
        if (pass.match()) {
          strength += 1;
          special_char.text('task_alt');
        } else {
          special_char.text('radio_button_unchecked');
        }

        //If pass is greater than 7
        if (pass.length > 7) {
          strength += 1;
          eight_chars.text('task_alt');
        } else {
          eight_chars.text('radio_button_unchecked');
        }

        // If value is less than 2
        var $bar = $popover.find('.mailpn-password-strength-bar');
        if (strength < 2) {
          $bar.removeClass('mailpn-progress-bar-warning mailpn-progress-bar-success').addClass('mailpn-progress-bar-danger').css('width', '10%');
        } else if (strength == 3) {
          $bar.removeClass('mailpn-progress-bar-success mailpn-progress-bar-danger').addClass('mailpn-progress-bar-warning').css('width', '60%');
        } else if (strength == 4) {
          $bar.removeClass('mailpn-progress-bar-warning mailpn-progress-bar-danger').addClass('mailpn-progress-bar-success').css('width', '100%');
        }

        if (!$popover.is(':visible')) {
          $popover.fadeIn('slow');
        }
      }

      $(document).on('keyup', '.mailpn-password-strength', function(e){
        mailpn_pass_check_strength($(this));
      });

      $(document).on('click', '.mailpn-password-popover .mailpn-close-icon', function(){
        $(this).closest('.mailpn-password-popover').fadeOut('slow');
      });
    
    $(document).on('mouseover', '.mailpn-input-star', function(e){
      if (!$(this).closest('.mailpn-input-stars').hasClass('clicked')) {
        $(this).text('star');
        $(this).prevAll('.mailpn-input-star').text('star');
      }
    });

    $(document).on('mouseout', '.mailpn-input-stars', function(e){
      if (!$(this).hasClass('clicked')) {
        $(this).find('.mailpn-input-star').text('star_border');
      }
    });

    $(document).on('click', '.mailpn-input-star', function(e){
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      $(this).closest('.mailpn-input-stars').addClass('clicked');
      $(this).closest('.mailpn-input-stars').find('.mailpn-input-star').text('star_border');
      $(this).text('star');
      $(this).prevAll('.mailpn-input-star').text('star');
      $(this).closest('.mailpn-input-stars').siblings('.mailpn-input-hidden-stars').val($(this).prevAll('.mailpn-input-star').length + 1);
    });

    $(document).on('change', '.mailpn-input-hidden-stars', function(e){
      $(this).siblings('.mailpn-input-stars').find('.mailpn-input-star').text('star_border');
      $(this).siblings('.mailpn-input-stars').find('.mailpn-input-star').slice(0, $(this).val()).text('star');
    });

    // Star rating keyboard support (radiogroup pattern): arrows move and
    // select, Home/End jump to the ends, only the checked star (or the
    // first one when nothing is selected) stays in the tab order.
    function mailpn_set_star_rating(star) {
      var stars = star.closest('.mailpn-input-stars').find('.mailpn-input-star');
      var value = stars.index(star) + 1;
      star.closest('.mailpn-input-stars').addClass('clicked');
      stars.text('star_border').attr('aria-checked', 'false').attr('tabindex', '-1');
      stars.slice(0, value).text('star');
      star.attr('aria-checked', 'true').attr('tabindex', '0');
      star.closest('.mailpn-input-stars').siblings('.mailpn-input-hidden-stars').val(value);
    }

    $(document).on('keydown', '.mailpn-input-star', function(e){
      var stars = $(this).closest('.mailpn-input-stars').find('.mailpn-input-star');
      var index = stars.index(this);
      var target = null;
      if (e.key === 'ArrowRight' || e.key === 'ArrowUp') {
        target = stars.eq(Math.min(index + 1, stars.length - 1));
      } else if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') {
        target = stars.eq(Math.max(index - 1, 0));
      } else if (e.key === 'Home') {
        target = stars.eq(0);
      } else if (e.key === 'End') {
        target = stars.eq(stars.length - 1);
      } else if (e.key === ' ' || e.key === 'Enter') {
        e.preventDefault();
        mailpn_set_star_rating($(this));
        return;
      } else {
        return;
      }
      e.preventDefault();
      mailpn_set_star_rating(target);
      target.focus();
    });

    // Register event listener unconditionally (delegated events work for dynamic content)
    $(document).on('change', '.mailpn-field[data-mailpn-parent~="this"]', function(e) {
      mailpn_form_update();
    });

    // Call form update on document ready if fields exist
    if ($('.mailpn-field[data-mailpn-parent]').length) {
      mailpn_form_update();
    }

    if ($('.mailpn-html-multi-group').length) {
      $(document).on('click', '.mailpn-html-multi-remove-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        var mailpn_users_btn = $(this);

        if (mailpn_users_btn.closest('.mailpn-html-multi-wrapper').find('.mailpn-html-multi-group').length > 1) {
          $(this).closest('.mailpn-html-multi-group').remove();
        }else{
          $(this).closest('.mailpn-html-multi-group').find('input, select, textarea').val('');
        }
      });

      $(document).on('click', '.mailpn-html-multi-add-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        $(this).closest('.mailpn-html-multi-wrapper').find('.mailpn-html-multi-group:first').clone().insertAfter($(this).closest('.mailpn-html-multi-wrapper').find('.mailpn-html-multi-group:last'));
        $(this).closest('.mailpn-html-multi-wrapper').find('.mailpn-html-multi-group:last').find('input, select, textarea').val('');

        $(this).closest('.mailpn-html-multi-wrapper').find('.mailpn-input-range').each(function(index, element) {
          $(this).siblings('.mailpn-input-range-output').html($(this).val());
        });
      });

      $('.mailpn-html-multi-wrapper').sortable({handle: '.mailpn-multi-sorting'});

      $(document).on('sortstop', '.mailpn-html-multi-wrapper', function(event, ui){
        mailpn_get_main_message(mailpn_i18n.ordered_element);
      });
    }

    if ($('.mailpn-input-range').length) {
      $('.mailpn-input-range').each(function(index, element) {
        $(this).siblings('.mailpn-input-range-output').html($(this).val());
      });

      $(document).on('input', '.mailpn-input-range', function(e) {
        $(this).siblings('.mailpn-input-range-output').html($(this).val());
      });
    }

    // Upload fields (Forms media fields and raw file inputs): intuitive drop
    // zone, drag and drop, and per-file rows with minimalist icon actions.
    {
      var mailpn_upload_types = {
        image: {btn: 'mailpn-image-btn', library: 'image', select: 'select_image', select_multiple: 'select_images'},
        video: {btn: 'mailpn-video-btn', library: 'video', select: 'select_video', select_multiple: 'select_videos'},
        audio: {btn: 'mailpn-audio-btn', library: 'audio', select: 'select_audio', select_multiple: 'select_audios'},
        file: {btn: 'mailpn-file-btn', library: null, select: 'select_file', select_multiple: 'select_files'}
      };

      function mailpn_upload_escape_html(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
      }

      function mailpn_upload_escape_attr(text) {
        return mailpn_upload_escape_html(text).replace(/"/g, '&quot;');
      }

      function mailpn_upload_format_size(bytes) {
        if (bytes === null || bytes === undefined || bytes === '' || isNaN(bytes)) {
          return '';
        }
        var units = ['B', 'KB', 'MB', 'GB', 'TB'];
        var i = 0;
        bytes = parseFloat(bytes);
        while (bytes >= 1024 && i < units.length - 1) {
          bytes = bytes / 1024;
          i++;
        }
        return (i === 0 ? bytes : bytes.toFixed(1)) + ' ' + units[i];
      }

      function mailpn_upload_icon(mime, type) {
        if (mime) {
          if (mime.indexOf('video/') === 0) { return 'movie'; }
          if (mime.indexOf('audio/') === 0) { return 'audiotrack'; }
          if (mime.indexOf('image/') === 0) { return 'image'; }
          if (mime === 'application/pdf') { return 'picture_as_pdf'; }
        }
        if (type === 'video') { return 'movie'; }
        if (type === 'audio') { return 'audiotrack'; }
        if (type === 'image') { return 'image'; }
        return 'insert_drive_file';
      }

      function mailpn_upload_row(block, attachment) {
        var type = block.attr('data-mailpn-upload-type');
        var icon_html;
        if (type === 'image' && attachment.thumb) {
          icon_html = '<img class="mailpn-upload-item-thumb" src="' + mailpn_upload_escape_attr(attachment.thumb) + '" alt="">';
        } else {
          icon_html = '<i class="material-icons-outlined" aria-hidden="true">' + mailpn_upload_icon(attachment.mime, type) + '</i>';
        }
        var remove_label = (mailpn_i18n.upload_remove || 'Remove') + (attachment.name ? ': ' + attachment.name : '');
        return '<div class="mailpn-upload-item" data-mailpn-upload-id="' + mailpn_upload_escape_attr(attachment.id) + '">' +
          '<span class="mailpn-upload-item-icon">' + icon_html + '</span>' +
          '<span class="mailpn-upload-item-meta">' +
            '<span class="mailpn-upload-item-name">' + mailpn_upload_escape_html(attachment.name) + '</span>' +
            (attachment.size ? '<span class="mailpn-upload-item-size">' + mailpn_upload_escape_html(attachment.size) + '</span>' : '') +
          '</span>' +
          '<button type="button" class="mailpn-upload-remove mailpn-tooltip" data-mailpn-upload-remove title="' + mailpn_upload_escape_attr(remove_label) + '" aria-label="' + mailpn_upload_escape_attr(remove_label) + '"><i class="material-icons-outlined" aria-hidden="true">close</i></button>' +
        '</div>';
      }

      function mailpn_upload_tooltips(block) {
        if ($.fn.tooltipster) {
          block.find('.mailpn-tooltip').tooltipster({maxWidth: 300, delayTouch: [0, 4000], customClass: 'mailpn-tooltip'});
        }
      }

      function mailpn_upload_zone_label(block, has_files) {
        var zone = block.find('.mailpn-upload-zone');
        var label = has_files ? zone.attr('data-mailpn-upload-edit') : zone.attr('data-mailpn-upload-add');
        zone.find('.mailpn-upload-zone-label').text(label);
        zone.attr('aria-label', label);
      }

      function mailpn_upload_sync(block) {
        var ids = [];
        block.find('.mailpn-upload-item').each(function() {
          var id = $(this).attr('data-mailpn-upload-id');
          if (id) {
            ids.push(id);
          }
        });
        block.find('.mailpn-upload-value').val(ids.join(',')).trigger('change');
        mailpn_upload_zone_label(block, ids.length > 0);
      }

      function mailpn_upload_open_frame(block) {
        var type = block.attr('data-mailpn-upload-type');
        var config = mailpn_upload_types[type];
        if (!config || typeof wp === 'undefined' || !wp.media) {
          return;
        }
        var multiple = block.attr('data-mailpn-upload-multiple') === 'true';
        // Reuse the frame created for this field: a fresh wp.media() frame
        // per click stacks another modal on top of the previous one, and
        // every stacked modal then needs its own close.
        var existing_frame = block.data('mailpn-upload-frame');
        if (existing_frame) {
          existing_frame.open();
          return;
        }
        var frame_config = {
          title: multiple ? mailpn_i18n[config.select_multiple] : mailpn_i18n[config.select],
          multiple: multiple
        };
        if (config.library) {
          frame_config.library = {type: config.library};
        }
        var upload_frame = wp.media(frame_config);
        upload_frame.states.add([
          new wp.media.controller.Library({
            id: 'post-gallery',
            title: multiple ? mailpn_i18n[config.select_multiple] : mailpn_i18n[config.select],
            priority: 20,
            toolbar: 'main-gallery',
            filterable: 'uploaded',
            library: wp.media.query(frame_config.library),
            multiple: multiple ? 'reset' : 'false',
            editable: true,
            allowLocalEdits: true,
            displaySettings: true,
            displayUserSettings: true
          })
        ]);
        upload_frame.on('select', function() {
          var attachments = upload_frame.state().get('selection').toJSON();
          var list = block.find('.mailpn-upload-list');
          list.html('');
          $.each(attachments, function(index, attachment) {
            var thumb = '';
            if (attachment.sizes && attachment.sizes.thumbnail) {
              thumb = attachment.sizes.thumbnail.url;
            } else if (attachment.sizes && attachment.sizes.medium) {
              thumb = attachment.sizes.medium.url;
            }
            list.append(mailpn_upload_row(block, {
              id: attachment.id,
              name: attachment.title || attachment.filename || '',
              mime: attachment.mime || '',
              size: attachment.filesizeHumanReadable || mailpn_upload_format_size(attachment.filesize),
              thumb: thumb
            }));
          });
          mailpn_upload_sync(block);
          mailpn_upload_tooltips(block);
        });
        block.data('mailpn-upload-frame', upload_frame);
        upload_frame.open();
      }

      function mailpn_upload_set_waiting(block, waiting) {
        var loader = block.find('.mailpn-waiting');
        if (waiting) {
          loader.removeClass('mailpn-display-none').addClass('mailpn-display-block');
          block.addClass('mailpn-upload-uploading');
        } else {
          loader.addClass('mailpn-display-none').removeClass('mailpn-display-block');
          block.removeClass('mailpn-upload-uploading');
        }
      }

      function mailpn_upload_send(block, files) {
        if (typeof wpApiSettings === 'undefined' || !wpApiSettings.nonce || !wpApiSettings.root) {
          // No REST credentials on this screen: fall back to the media frame,
          // which has its own drag and drop uploader.
          mailpn_upload_open_frame(block);
          return;
        }
        var multiple = block.attr('data-mailpn-upload-multiple') === 'true';
        var list = block.find('.mailpn-upload-list');
        var queue = Array.prototype.slice.call(files);
        if (!multiple) {
          queue = queue.slice(0, 1);
          list.html('');
        }
        mailpn_upload_set_waiting(block, true);
        var upload_next = function() {
          if (!queue.length) {
            mailpn_upload_set_waiting(block, false);
            mailpn_upload_sync(block);
            mailpn_upload_tooltips(block);
            return;
          }
          var file = queue.shift();
          var form_data = new FormData();
          form_data.append('file', file, file.name);
          $.ajax({
            url: wpApiSettings.root + 'wp/v2/media',
            method: 'POST',
            data: form_data,
            processData: false,
            contentType: false,
            beforeSend: function(xhr) {
              xhr.setRequestHeader('X-WP-Nonce', wpApiSettings.nonce);
            }
          }).done(function(response) {
            var thumb = '';
            if (response.media_details && response.media_details.sizes && response.media_details.sizes.thumbnail) {
              thumb = response.media_details.sizes.thumbnail.source_url;
            }
            list.append(mailpn_upload_row(block, {
              id: response.id,
              name: (response.title && response.title.rendered) || response.slug || file.name,
              mime: response.mime_type || file.type || '',
              size: mailpn_upload_format_size(response.media_details ? response.media_details.filesize : file.size),
              thumb: thumb
            }));
            upload_next();
          }).fail(function() {
            mailpn_upload_set_waiting(block, false);
            mailpn_upload_sync(block);
            if (typeof mailpn_get_main_message === 'function') {
              mailpn_get_main_message(mailpn_i18n.an_error_has_occurred);
            }
          });
        };
        upload_next();
      }

      function mailpn_upload_raw_render(block) {
        var input = block.find('.mailpn-upload-native').get(0);
        var list = block.find('.mailpn-upload-list');
        list.html('');
        if (input && input.files && input.files.length) {
          var file = input.files[0];
          list.append(mailpn_upload_row(block, {
            id: '',
            name: file.name,
            mime: file.type || '',
            size: mailpn_upload_format_size(file.size),
            thumb: ''
          }));
          mailpn_upload_tooltips(block);
        }
        mailpn_upload_zone_label(block, list.find('.mailpn-upload-item').length > 0);
      }

      $(document).on('click', '.mailpn-image-btn, .mailpn-video-btn, .mailpn-audio-btn, .mailpn-file-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        var block = $(this).closest('.mailpn-upload');
        if (!block.length || block.hasClass('mailpn-upload-disabled')) {
          return;
        }
        mailpn_upload_open_frame(block);
      });

      $(document).on('click', '.mailpn-upload-raw-zone', function() {
        var block = $(this).closest('.mailpn-upload');
        if (block.hasClass('mailpn-upload-disabled')) {
          return;
        }
        block.find('.mailpn-upload-native').trigger('click');
      });

      $(document).on('change', '.mailpn-upload-native', function() {
        mailpn_upload_raw_render($(this).closest('.mailpn-upload'));
      });

      $(document).on('click', '[data-mailpn-upload-remove]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var block = $(this).closest('.mailpn-upload');
        var item = $(this).closest('.mailpn-upload-item');
        if (block.hasClass('mailpn-upload-raw')) {
          block.find('.mailpn-upload-native').val('');
          item.remove();
          mailpn_upload_zone_label(block, false);
        } else {
          item.remove();
          mailpn_upload_sync(block);
        }
      });

      $(document).on('keydown', '.mailpn-upload-zone', function(e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
          e.preventDefault();
          $(this).trigger('click');
        }
      });

      $(document).on('dragenter dragover', '.mailpn-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('mailpn-upload-dragover');
      });

      $(document).on('dragleave', '.mailpn-upload-zone', function(e) {
        if (e.relatedTarget && $.contains(this, e.relatedTarget)) {
          return;
        }
        $(this).removeClass('mailpn-upload-dragover');
      });

      $(document).on('drop', '.mailpn-upload-zone', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var zone = $(this);
        zone.removeClass('mailpn-upload-dragover');
        var block = zone.closest('.mailpn-upload');
        if (block.hasClass('mailpn-upload-disabled')) {
          return;
        }
        var transfer = e.originalEvent ? e.originalEvent.dataTransfer : null;
        if (!transfer || !transfer.files || !transfer.files.length) {
          return;
        }
        if (block.hasClass('mailpn-upload-raw')) {
          var input = block.find('.mailpn-upload-native').get(0);
          try {
            input.files = transfer.files;
          } catch (err) {}
          mailpn_upload_raw_render(block);
        } else {
          mailpn_upload_send(block, transfer.files);
        }
      });
    }



  });

  $(document).on('click', '.mailpn-toggle', function(e) {
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();

    var mailpn_toggle = $(this);

    if (mailpn_toggle.find('i').length) {
      if (mailpn_toggle.siblings('.mailpn-toggle-content').is(':visible')) {
        mailpn_toggle.find('i').text('add');
      }else{
        mailpn_toggle.find('i').text('clear');
      }
    }

    mailpn_toggle.siblings('.mailpn-toggle-content').fadeToggle();
  });

  // ── Auto-expand settings section from URL ?section= parameter ──
  // Format: ?section=parent_id.child_id (dot-separated for nested sections)
  (function () {
    var params = new URLSearchParams(window.location.search);
    var sectionParam = params.get('section');
    if (!sectionParam) return;

    var sectionIds = sectionParam.split('.');

    setTimeout(function () {
      var $lastSection = null;

      for (var i = 0; i < sectionIds.length; i++) {
        var $section = $('#' + sectionIds[i]);
        if (!$section.length) continue;

        var $content = $section.children('.mailpn-toggle-content');
        var $toggle = $section.children('.mailpn-toggle');

        if ($content.length && $content.is(':hidden')) {
          $content.removeClass('mailpn-display-none-soft').show();
          if ($toggle.find('i').length) {
            $toggle.find('i').first().text('clear');
          }
        }

        $lastSection = $section;
      }

      if ($lastSection && $lastSection.length) {
        $('html, body').animate({
          scrollTop: $lastSection.offset().top - 40
        }, 400);
      }
    }, 300);
  })();

  // Role management functionality
  function mailpn_handle_role_action(action, btn) {
    var wrapper = btn.closest('.mailpn-user-role-selector-wrapper');
    var select = wrapper.find('.mailpn-user-role-select');
    var selectedUsers = select.val();
    var role = select.data('role');
    var roleLabel = select.data('role-label');
    var nonce = wrapper.find('.mailpn-role-nonce').val();
    var messageDiv = wrapper.find('.mailpn-role-message');

    if (!selectedUsers || selectedUsers.length === 0) {
      messageDiv.removeClass('mailpn-display-none-soft').html('<p class="mailpn-color-error"><i class="material-icons-outlined mailpn-vertical-align-middle">warning</i> Please select at least one user.</p>');
      return;
    }

    var confirmMsg = action === 'assign'
      ? 'Are you sure you want to assign the ' + roleLabel + ' role to ' + selectedUsers.length + ' user(s)?'
      : 'Are you sure you want to remove the ' + roleLabel + ' role from ' + selectedUsers.length + ' user(s)?';

    if (!confirm(confirmMsg)) return;

    btn.prop('disabled', true);

    $.ajax({
      url: mailpn_ajax.ajax_url,
      type: 'POST',
      dataType: 'json',
      data: {
        action: 'mailpn_ajax',
        mailpn_ajax_type: 'mailpn_update_user_role',
        mailpn_ajax_nonce: mailpn_ajax.mailpn_ajax_nonce,
        role_action: action,
        role: role,
        user_ids: selectedUsers,
        role_nonce: nonce
      },
      success: function(response) {
        if (typeof response === 'string') {
          try { response = JSON.parse(response); } catch(e) { return; }
        }
        if (response.error_key === '') {
          messageDiv.removeClass('mailpn-display-none-soft').html('<p class="mailpn-color-success"><i class="material-icons-outlined mailpn-vertical-align-middle">check_circle</i> ' + response.error_content + '</p>');
          setTimeout(function() { location.reload(); }, 1500);
        } else {
          messageDiv.removeClass('mailpn-display-none-soft').html('<p class="mailpn-color-error"><i class="material-icons-outlined mailpn-vertical-align-middle">error</i> ' + response.error_content + '</p>');
          btn.prop('disabled', false);
        }
      },
      error: function() {
        messageDiv.removeClass('mailpn-display-none-soft').html('<p class="mailpn-color-error"><i class="material-icons-outlined mailpn-vertical-align-middle">error</i> An error occurred. Please try again.</p>');
        btn.prop('disabled', false);
      }
    });
  }

  $(document).on('click', '.mailpn-assign-role-btn', function(e) {
    e.preventDefault();
    mailpn_handle_role_action('assign', $(this));
  });

  $(document).on('click', '.mailpn-remove-role-btn', function(e) {
    e.preventDefault();
    mailpn_handle_role_action('remove', $(this));
  });
})(jQuery);
