/**
 * MailPN floating queue status button.
 *
 * Behaviour for the admin/front floating button printed by
 * MAILPN_Mailing::mailpn_queue_status_button() (button markup,
 * global queue status popup, the play/pause/stop transport,
 * load more and remove from queue). Loaded wherever the button
 * is printed, including
 * wp-admin screens outside MailPN, via
 * MAILPN_Common::mailpn_enqueue_queue_float_assets().
 *
 * Requires: jQuery, mailpn-aux (mailpn_esc_html), MAILPN_Popups
 * (with inline fallback), the mailpn_i18n global and the
 * dedicated mailpn_queue_float global (ajax_url + the private
 * dispatcher's admin nonce, localized on this script's own handle
 * by the enqueue helper). The shared mailpn_ajax global is only a
 * fallback: sibling suite plugins publish their own mailpn_ajax
 * compatibility object, so it cannot be trusted to still hold
 * MailPN's values by the time this runs.
 */
// Floating queue status button
(function($) {
  'use strict';

  var mailpn_qf_ajax = window.mailpn_queue_float || window.mailpn_ajax || {};

  // Suite popup for the errors of this flow (replaces native alerts):
  // official popup structure, corporate buttons, no auto close.
  window.mailpn_queue_float_show_error = function(message, allowRetry) {
    var popup_id = 'mailpn-queue-float-error-popup';
    var popup_html = '<div id="' + popup_id + '" class="mailpn-popup mailpn-error-popup" role="dialog" aria-modal="true" aria-labelledby="' + popup_id + '-title">' +
      '<div class="mailpn-popup-content">' +
      '<div class="mailpn-popup-header">' +
      '<h3 id="' + popup_id + '-title">' + (mailpn_i18n.error || 'Error') + '</h3>' +
      '</div>' +
      '<div class="mailpn-popup-body">' +
      '<p>' + mailpn_esc_html(message) + '</p>' +
      '</div>' +
      '<div class="mailpn-popup-footer mailpn-popup-buttons">';

    if (allowRetry) {
      popup_html += '<button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-qf-error-retry">' + (mailpn_i18n.retry || 'Retry') + '</button>';
    }

    popup_html += '<button type="button" class="mailpn-btn mailpn-btn-mini mailpn-btn-transparent mailpn-popup-close">' + (mailpn_i18n.close || 'Close') + '</button>' +
      '</div>' +
      '</div>' +
      '</div>';

    $('#' + popup_id).remove();
    $('body').append(popup_html);

    if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.open) {
      MAILPN_Popups.open(popup_id);
    } else {
      $('#' + popup_id).show();
      if (!$('.mailpn-popup-overlay').length) {
        $('body').append('<div class="mailpn-popup-overlay"></div>');
        $('.mailpn-popup-overlay').fadeIn('fast');
      }
    }
  };

  // Retry after a failed queue status load: dismiss the error popup
  // and run the floating button again.
  $(document).on('click', '.mailpn-qf-error-retry', function(e) {
    e.preventDefault();
    if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
      MAILPN_Popups.close();
    } else {
      $('#mailpn-queue-float-error-popup').hide();
      $('.mailpn-popup-overlay').fadeOut('fast');
    }
    $('#mailpn-open-queue-status').trigger('click');
  });

  // Function to render queue popup content
  window.mailpn_render_queue_popup_content = function(result) {
    var popup_content = '<div class="mailpn-popup-header">';
    popup_content += '<h3 id="mailpn-global-queue-popup-title"><i class="material-icons-outlined">assessment</i>' + (mailpn_i18n.queue_status || 'Queue Status') + '</h3>';
    popup_content += '</div>';

    popup_content += '<div class="mailpn-popup-body">';
    popup_content += '<div class="mailpn-global-queue-popup">';

    // Status badge
    if (result.is_paused) {
      popup_content += '<div class="mailpn-queue-status mailpn-status-paused-badge">';
      popup_content += '<div>';
      popup_content += '<i class="material-icons-outlined">pause_circle</i> ';
      popup_content += '</div>';
      popup_content += '<div>';
      popup_content += '<strong>' + (mailpn_i18n.paused || 'Paused') + '</strong>';
      if (result.paused_by_errors) {
        popup_content += '<p>' + (mailpn_i18n.paused_by_errors_msg || 'Paused due to consecutive errors') + '</p>';
      } else if (result.hit_daily_limit) {
        popup_content += '<p>' + (mailpn_i18n.paused_daily_limit || 'Paused due to daily limit') + '</p>';
        if (result.resume_tomorrow) {
          popup_content += '<p class="mailpn-mt-8-text"><i class="material-icons-outlined mailpn-icon-16-middle">schedule</i> ';
          popup_content += (mailpn_i18n.resume_at || 'Will resume at') + ': <strong>' + mailpn_esc_html(result.resume_tomorrow) + '</strong></p>';
        }
      } else if (result.paused_daily_limit) {
        popup_content += '<p>' + (mailpn_i18n.paused_daily_limit || 'Paused due to daily limit') + '</p>';
      }
      popup_content += '</div>';
      popup_content += '</div>';
    } else if (result.is_active) {
      popup_content += '<div class="mailpn-queue-status mailpn-status-active-badge">';
      popup_content += '<div>';
      popup_content += '<i class="material-icons-outlined">check_circle</i> ';
      popup_content += '</div>';
      popup_content += '<div>';
      popup_content += '<strong>' + (mailpn_i18n.active || 'Active') + '</strong>';
      popup_content += '<p>' + (mailpn_i18n.processing_queue || 'Processing queue') + '</p>';
      popup_content += '</div>';
      popup_content += '</div>';
    }

    // Statistics
    popup_content += '<div class="mailpn-queue-section">';
    popup_content += '<h4>' + (mailpn_i18n.statistics || 'Statistics') + '</h4>';
    popup_content += '<ul class="mailpn-queue-stats">';
    popup_content += '<li><strong>' + (mailpn_i18n.total_pending || 'Total pending') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.total_pending) + '</div></li>';
    popup_content += '<li><strong>' + (mailpn_i18n.sent_today || 'Sent today') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.mails_sent_today) + ' / ' + mailpn_esc_html(result.daily_limit) + '</div></li>';
    popup_content += '<li><strong>' + (mailpn_i18n.rate_limit || 'Rate limit') + '</strong><div class="mailpn-queue-stat-value">' + mailpn_esc_html(result.rate_limit) + ' / 10min</div></li>';
    popup_content += '</ul>';
    popup_content += '</div>';

    // Templates in queue
    if (result.templates_in_queue.length > 0) {
      popup_content += '<div class="mailpn-queue-section">';
      popup_content += '<h4>' + (mailpn_i18n.templates_in_queue || 'Templates in Queue') + '</h4>';
      popup_content += '<ul class="mailpn-queue-templates-list">';
      result.templates_in_queue.forEach(function(template) {
        popup_content += '<li>';
        popup_content += '<strong>' + mailpn_esc_html(template.title) + '</strong>';
        popup_content += '<span class="mailpn-template-pending">' + mailpn_esc_html(template.pending) + ' ' + (mailpn_i18n.pending || 'pending') + '</span>';
        if (template.scheduled_start) {
          popup_content += '<span class="mailpn-template-scheduled"><i class="material-icons-outlined mailpn-icon-16-middle">schedule</i> ' + (mailpn_i18n.scheduled_for || 'Scheduled for') + ' ' + mailpn_esc_html(template.scheduled_start) + '</span>';
        }
        popup_content += '</li>';
      });
      popup_content += '</ul>';
      popup_content += '</div>';
    }

    // Next batch
    if (result.next_batch.length > 0) {
      popup_content += '<div class="mailpn-queue-section">';

      // Group by date (today vs tomorrow vs scheduled) and then by batch
      var todayBatches = {};
      var tomorrowBatches = {};
      var scheduledBatches = {};

      result.next_batch.forEach(function(item) {
        var batches;
        if (item.is_scheduled) {
          batches = scheduledBatches;
        } else if (item.sends_tomorrow) {
          batches = tomorrowBatches;
        } else {
          batches = todayBatches;
        }
        var key = item.estimated_send_formatted;

        if (!batches[key]) {
          batches[key] = {
            items: [],
            time: item.estimated_send_formatted,
            batch_number: item.batch_number,
            sends_tomorrow: item.sends_tomorrow,
            is_scheduled: item.is_scheduled,
            scheduled_start: item.scheduled_start
          };
        }
        batches[key].items.push(item);
      });

      // Display today's batches first
      var todayKeys = Object.keys(todayBatches);
      if (todayKeys.length > 0) {
        todayKeys.forEach(function(key, index) {
          var batch = todayBatches[key];
          var batchLabel = index === 0 && !result.hit_daily_limit ?
            (mailpn_i18n.sending_now || 'Sending now') :
            (mailpn_i18n.batch || 'Batch') + ' ' + (index + 1);

          popup_content += '<div class="mailpn-batch-group">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">schedule</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      // Display tomorrow's batches
      var tomorrowKeys = Object.keys(tomorrowBatches);
      if (tomorrowKeys.length > 0) {
        tomorrowKeys.forEach(function(key, index) {
          var batch = tomorrowBatches[key];
          var batchLabel = index === 0 ?
            (mailpn_i18n.sending_tomorrow || 'Sending tomorrow') :
            (mailpn_i18n.batch || 'Batch') + ' ' + (index + 1) + ' (' + (mailpn_i18n.sending_tomorrow || 'tomorrow') + ')';

          popup_content += '<div class="mailpn-batch-group mailpn-batch-tomorrow">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">schedule</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      // Display scheduled batches (templates with a future start time)
      var scheduledKeys = Object.keys(scheduledBatches);
      if (scheduledKeys.length > 0) {
        scheduledKeys.forEach(function(key) {
          var batch = scheduledBatches[key];
          var batchLabel = (mailpn_i18n.scheduled_for || 'Scheduled for') + ' ' + mailpn_esc_html(batch.scheduled_start);

          popup_content += '<div class="mailpn-batch-group mailpn-batch-scheduled">';
          popup_content += '<h4 class="mailpn-batch-title">';
          popup_content += '<span>' + batchLabel + '</span>';
          popup_content += '<span class="mailpn-batch-time">';
          popup_content += '<i class="material-icons-outlined">event</i> ';
          popup_content += mailpn_esc_html(batch.time);
          popup_content += '</span>';
          popup_content += '</h4>';

          popup_content += '<ul class="mailpn-queue-pending-list">';
          batch.items.forEach(function(item) {
            popup_content += '<li>';
            popup_content += '<div class="mailpn-queue-item-info">';
            popup_content += '<strong>#' + mailpn_esc_html(item.user_id) + ' ' + mailpn_esc_html(item.name) + '</strong>';
            popup_content += '<span class="mailpn-user-email">' + mailpn_esc_html(item.email) + '</span>';
            popup_content += '<span class="mailpn-template-tag">' + mailpn_esc_html(item.template_title) + '</span>';
            popup_content += '</div>';
            popup_content += '<button class="mailpn-btn-remove-from-queue" data-mail-id="' + mailpn_esc_attr(item.template_id) + '" data-user-id="' + mailpn_esc_attr(item.user_id) + '">';
            popup_content += '';
            popup_content += '</button>';
            popup_content += '</li>';
          });
          popup_content += '</ul>';
          popup_content += '</div>';
        });
      }

      popup_content += '</div>';

      // "Load more" is a plain text link on the showing line,
      // not a button (Felix, 2026-12-26).
      if (result.has_more_items) {
        popup_content += '<div class="mailpn-queue-load-more-section">';
        popup_content += '<p class="mailpn-queue-showing-info">';
        popup_content += (mailpn_i18n.showing || 'Showing') + ' ' + result.next_batch_shown + ' ' + (mailpn_i18n.of || 'of') + ' ' + result.total_pending + ' ' + (mailpn_i18n.pending_emails || 'pending emails');
        popup_content += ' &middot; <a href="#" class="mailpn-load-more-link mailpn-btn-load-more-queue" data-current-multiplier="' + result.preview_multiplier + '">' + (mailpn_i18n.load_more || 'Load more') + '</a>';
        popup_content += '</p>';
        popup_content += '</div>';
      }
    }

    popup_content += '</div>';
    popup_content += '</div>';

    // Footer: a compact transport player (play / pause / stop),
    // like a small MP3 player (Felix, 2026-12-26). All three
    // buttons always render; the one matching the current queue
    // state is shown faded and disabled so the state reads at a
    // glance. Stop replaces the old footer close button: closing
    // lives in the header X of the official popup. Stop is the
    // hard stop (sending halts and every pending email is
    // cancelled); pause keeps the queue intact.
    popup_content += '<div class="mailpn-popup-footer mailpn-popup-buttons mailpn-queue-player-footer">';
    popup_content += '<div class="mailpn-queue-player" role="group">';

    popup_content += '<button type="button" class="mailpn-icon-btn mailpn-player-btn mailpn-tooltip mailpn-btn-resume-queue-popup' + (result.is_active ? ' mailpn-player-current' : '') + '" data-source="global-popup" title="' + mailpn_esc_attr(mailpn_i18n.resume_queue || 'Resume Queue') + '" aria-label="' + mailpn_esc_attr(mailpn_i18n.resume_queue || 'Resume Queue') + '"' + (result.is_active ? ' disabled aria-disabled="true"' : '') + '>';
    popup_content += '<i class="material-icons-outlined">play_circle</i>';
    popup_content += '</button>';

    popup_content += '<button type="button" class="mailpn-icon-btn mailpn-player-btn mailpn-tooltip mailpn-btn-pause-queue-popup' + (result.is_paused ? ' mailpn-player-current' : '') + '" data-source="global-popup" title="' + mailpn_esc_attr(mailpn_i18n.pause_queue || 'Pause Queue') + '" aria-label="' + mailpn_esc_attr(mailpn_i18n.pause_queue || 'Pause Queue') + '"' + (result.is_paused ? ' disabled aria-disabled="true"' : '') + '>';
    popup_content += '<i class="material-icons-outlined">pause_circle</i>';
    popup_content += '</button>';

    var mailpn_stop_disabled = !(result.total_pending > 0);
    popup_content += '<button type="button" class="mailpn-icon-btn mailpn-player-btn mailpn-tooltip mailpn-btn-stop-queue-popup' + (mailpn_stop_disabled ? ' mailpn-player-current' : '') + '" data-source="global-popup" title="' + mailpn_esc_attr(mailpn_i18n.stop_queue || 'Stop Queue') + '" aria-label="' + mailpn_esc_attr(mailpn_i18n.stop_queue || 'Stop Queue') + '"' + (mailpn_stop_disabled ? ' disabled aria-disabled="true"' : '') + '>';
    popup_content += '<i class="material-icons-outlined">stop</i>';
    popup_content += '</button>';

    popup_content += '</div>';
    popup_content += '</div>';

    return popup_content;
  };

  $(document).on('click', '#mailpn-open-queue-status', function(e) {
    e.preventDefault();

    // Show loading state
    var btn = $(this);
    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    // Use stored multiplier if available, otherwise default to undefined (server will use 3)
    var previewMultiplier = window.mailpn_preview_multiplier || undefined;

    var ajaxData = {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_get_global_queue_status',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
    };

    if (previewMultiplier) {
      ajaxData.preview_multiplier = previewMultiplier;
    }

    $.post(mailpn_qf_ajax.ajax_url, ajaxData, function(response) {
      btn.prop('disabled', false).html(originalHTML);

      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_loading_queue_status || 'Error loading queue status', true);
        return;
      }

      // Build popup content using shared rendering function
      var popup_content = window.mailpn_render_queue_popup_content(result);

      // Show popup using MAILPN_Popups
      var popup_id = 'mailpn-global-queue-popup';
      var full_popup_html = '<div id="' + popup_id + '" class="mailpn-popup mailpn-global-queue-popup-wrapper mailpn-popup-size-medium" role="dialog" aria-modal="true" aria-labelledby="mailpn-global-queue-popup-title">' +
        '<div class="mailpn-popup-content">' + popup_content + '</div>' +
        '</div>';

      $('#' + popup_id).remove();
      $('body').append(full_popup_html);

      if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.open) {
        MAILPN_Popups.open(popup_id);
      } else {
        $('#' + popup_id).show();
        if (!$('.mailpn-popup-overlay').length) {
          $('body').append('<div class="mailpn-popup-overlay"></div>');
          $('.mailpn-popup-overlay').fadeIn('fast');
        }
      }

      // Arm the suite tooltips on the freshly built footer buttons
      if (window.MAILPN_Tooltips && MAILPN_Tooltips.init) {
        MAILPN_Tooltips.init('#' + popup_id + ' .mailpn-tooltip');
      }

      // Scroll to the first new item if we're loading more
      if (window.mailpn_scroll_to_item !== undefined) {
        setTimeout(function() {
          var allItems = $('.mailpn-queue-pending-list li');
          var targetIndex = window.mailpn_scroll_to_item;

          if (allItems.length > targetIndex) {
            var targetItem = allItems.eq(targetIndex);
            if (targetItem.length) {
              // Find the popup body (the scrolling element) to scroll
              var popupContent = $('#' + popup_id).find('.mailpn-popup-body');
              if (popupContent.length) {
                var itemOffsetTop = targetItem.position().top;
                var popupScrollTop = popupContent.scrollTop();
                var targetScrollTop = popupScrollTop + itemOffsetTop - 100; // 100px offset from top

                popupContent.animate({
                  scrollTop: targetScrollTop
                }, 400);
              }
            }
          }

          // Clear the scroll target
          window.mailpn_scroll_to_item = undefined;
        }, 100); // Small delay to ensure DOM is fully rendered
      }
    }).fail(function() {
      btn.prop('disabled', false).html(originalHTML);
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', true);
    });
  });

  // Resume queue from global popup
  $(document).on('click', '.mailpn-btn-resume-queue-popup', function(e) {
    e.preventDefault();
    var btn = $(this);

    if (!confirm(mailpn_i18n.confirm_resume_queue || 'Are you sure you want to resume the queue? Make sure you have fixed the issue that caused the errors.')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    $.post(mailpn_qf_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_resume_queue',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_resuming_queue || 'Error resuming queue', false);
        btn.prop('disabled', false).html(originalHTML);
      } else {
        btn.html('<i class="material-icons-outlined">check</i>');

        // Close popup and reload after 1 second
        setTimeout(function() {
          if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
            MAILPN_Popups.close();
          }
          location.reload();
        }, 1000);
      }
    }).fail(function() {
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', false);
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Pause queue from global popup
  $(document).on('click', '.mailpn-btn-pause-queue-popup', function(e) {
    e.preventDefault();
    var btn = $(this);

    if (!confirm(mailpn_i18n.confirm_pause_queue || 'Are you sure you want to pause the email sending queue?')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    $.post(mailpn_qf_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_pause_queue',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_pausing_queue || 'Error pausing queue', false);
        btn.prop('disabled', false).html(originalHTML);
      } else {
        btn.html('<i class="material-icons-outlined">check</i>');

        // Close popup and reload after 1 second
        setTimeout(function() {
          if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
            MAILPN_Popups.close();
          }
          location.reload();
        }, 1000);
      }
    }).fail(function() {
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', false);
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Stop queue from global popup: the hard stop. Sending halts
  // and every pending email is cancelled (the queue is emptied),
  // unlike pause, which keeps the queue intact for a later resume.
  $(document).on('click', '.mailpn-btn-stop-queue-popup', function(e) {
    e.preventDefault();
    var btn = $(this);

    if (!confirm(mailpn_i18n.confirm_stop_queue || 'Are you sure you want to stop the queue? This cancels all pending emails and removes them from the queue. This action cannot be undone.')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    $.post(mailpn_qf_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_stop_queue',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_stopping_queue || 'Error stopping queue', false);
        btn.prop('disabled', false).html(originalHTML);
      } else {
        btn.html('<i class="material-icons-outlined">check</i>');

        // Close popup and reload after 1 second (with the queue
        // empty, the floating button no longer renders)
        setTimeout(function() {
          if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
            MAILPN_Popups.close();
          }
          location.reload();
        }, 1000);
      }
    }).fail(function() {
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', false);
      btn.prop('disabled', false).html(originalHTML);
    });
  });

  // Load more queue items
  $(document).on('click', '.mailpn-btn-load-more-queue', function(e) {
    e.preventDefault();
    var btn = $(this);

    // The control is a text link now, so it has no disabled state
    // to guard against a second click while loading.
    if (btn.data('mailpn-loading')) {
      return;
    }
    btn.data('mailpn-loading', true);

    var currentMultiplier = parseInt(btn.data('current-multiplier')) || 3;
    var newMultiplier = currentMultiplier + 3; // Load 3 more batches each time

    // Count current number of items before loading more
    var currentItemCount = $('.mailpn-queue-pending-list li').length;

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div> ' + (mailpn_i18n.loading || 'Loading...'));

    $.post(mailpn_qf_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_get_global_queue_status',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
      preview_multiplier: newMultiplier
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_loading_more || 'Error loading more items', false);
        btn.prop('disabled', false).html(originalHTML).data('mailpn-loading', false);
      } else {
        // Update the popup content with new data (using the same rendering logic)
        var popup_content = mailpn_render_queue_popup_content(result);

        // Replace the content
        $('#mailpn-global-queue-popup .mailpn-popup-content').html(popup_content);

        // Arm the suite tooltips on the freshly built footer buttons
        if (window.MAILPN_Tooltips && MAILPN_Tooltips.init) {
          MAILPN_Tooltips.init('#mailpn-global-queue-popup .mailpn-tooltip');
        }

        // Scroll to the first new item
        setTimeout(function() {
          var allItems = $('.mailpn-queue-pending-list li');
          var targetIndex = currentItemCount;

          if (allItems.length > targetIndex) {
            var targetItem = allItems.eq(targetIndex);
            if (targetItem.length) {
              // Get the popup content wrapper
              var popupContent = $('#mailpn-global-queue-popup');

              // Scroll to the target item
              targetItem[0].scrollIntoView({
                behavior: 'smooth',
                block: 'start'
              });

              // Adjust scroll position to add some padding at the top
              setTimeout(function() {
                var currentScroll = popupContent.scrollTop();
                popupContent.scrollTop(currentScroll - 100);
              }, 100);
            }
          }
        }, 100);
      }
    }).fail(function() {
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', false);
      btn.prop('disabled', false).html(originalHTML).data('mailpn-loading', false);
    });
  });

  // Reset preview multiplier when popup closes (the header close
  // control or the shared overlay)
  $(document).on('click', '.mailpn-popup-close, .mailpn-popup-close-wrapper, .mailpn-popup-overlay', function(e) {
    // Reset the multiplier and scroll position so next time it starts from default
    window.mailpn_preview_multiplier = undefined;
    window.mailpn_scroll_to_item = undefined;
  });

  // Remove item from queue
  $(document).on('click', '.mailpn-btn-remove-from-queue', function(e) {
    e.preventDefault();
    var btn = $(this);
    var mailId = btn.data('mail-id');
    var userId = btn.data('user-id');

    if (!confirm(mailpn_i18n.confirm_remove_from_queue || 'Are you sure you want to remove this email from the queue?')) {
      return;
    }

    var originalHTML = btn.html();
    btn.prop('disabled', true).html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    $.post(mailpn_qf_ajax.ajax_url, {
      action: 'mailpn_ajax',
      mailpn_ajax_type: 'mailpn_remove_from_queue',
      mailpn_ajax_nonce: mailpn_qf_ajax.mailpn_ajax_nonce,
      mail_id: mailId,
      user_id: userId
    }, function(response) {
      var result = $.parseJSON(response);

      if (result.error_key !== '') {
        window.mailpn_queue_float_show_error(mailpn_i18n.error_removing_from_queue || 'Error removing from queue', false);
        btn.prop('disabled', false).html(originalHTML);
      } else {
        // Remove the item from the UI with animation
        btn.closest('li').fadeOut(300, function() {
          $(this).remove();
          // Reload queue status to update counts
          $('#mailpn-open-queue-status').trigger('click');
        });
      }
    }).fail(function() {
      window.mailpn_queue_float_show_error(mailpn_i18n.network_error || 'Network error', false);
      btn.prop('disabled', false).html(originalHTML);
    });
  });

})(jQuery);
