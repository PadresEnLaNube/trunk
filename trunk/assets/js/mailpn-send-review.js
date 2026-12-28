/**
 * MailPN pre-send review (1.0.164).
 *
 * Intercepts the campaign publish action (classic editor) and the
 * "Send the email" replica button in the Send box (both editors):
 * before anything is saved or sent, it asks the server for a
 * summary of the campaign exactly as it stands in the form
 * (unsaved changes included) and shows it in the MailPN review
 * popup. Only when the admin confirms does it run the editor's
 * normal publish flow. If the summary cannot be loaded, nothing
 * is sent (fail closed).
 *
 * Since 1.0.165 it also renames the block editor's own publish
 * button to "Send the email" (cfg.publish_label): that button is
 * rendered by React, so no PHP gettext filter can reach it. Only
 * buttons whose current label is exactly the core publish label
 * are rewritten, and only on this post type's editor (this script
 * is enqueued nowhere else).
 *
 * The Send box also has a "Simulate send" button (1.0.165): it
 * opens this same review in simulation mode — same endpoint, same
 * unsaved values — with the confirm button hidden and a note
 * making clear that nothing will be sent.
 *
 * Since 1.0.168 the popup element is moved to <body> when the
 * review opens: printed inside the "Send" meta box, the block
 * editor trapped it in a stacking context under the overlay.
 *
 * Since 1.0.170 the endpoint also projects the sending queue
 * for one-time campaigns: every listed recipient carries the
 * estimated time the queue would send to them (or the note
 * that they fall outside the campaign time window), and the
 * "when" text is built from that projection. Same data in the
 * review and in simulation mode.
 */
(function ($) {
  'use strict';

  var cfg = window.mailpn_send_review || {};
  var reviewPassed = false;
  var pendingConfirm = null;
  var simulationMode = false;

  function isBlockEditor() {
    return !!(window.wp && wp.data && wp.data.select && wp.data.select('core/editor'));
  }

  function currentPostId() {
    if (isBlockEditor()) {
      return wp.data.select('core/editor').getCurrentPostId();
    }
    var field = document.getElementById('post_ID');
    return field ? field.value : '';
  }

  function currentTitle() {
    if (isBlockEditor()) {
      var title = wp.data.select('core/editor').getEditedPostAttribute('title');
      if (title && typeof title === 'object') {
        return title.raw || title.rendered || '';
      }
      return title || '';
    }
    var field = document.getElementById('title');
    return field ? field.value : '';
  }

  function currentSchedule() {
    // Classic editor publish date fields (aa/mm/jj/hh/mn). The
    // block editor has no equivalent inputs; its schedule is set
    // in its own publish panel and is not part of the summary.
    var aa = document.getElementById('aa');
    var mm = document.getElementById('mm');
    var jj = document.getElementById('jj');
    var hh = document.getElementById('hh');
    var mn = document.getElementById('mn');
    if (!aa || !mm || !jj) {
      return '';
    }
    function pad(value) {
      value = String(value || '');
      return value.length === 1 ? '0' + value : value;
    }
    return aa.value + '-' + pad(mm.value) + '-' + pad(jj.value) + ' ' + pad(hh ? hh.value : '0') + ':' + pad(mn ? mn.value : '0') + ':00';
  }

  /**
   * Collect the Campaign details values exactly as they stand.
   * Mirrors how the form will be posted: unchecked checkboxes
   * count as empty, multiple selects as arrays. The inline
   * segment builder fields are skipped: they are not campaign
   * fields (the endpoint reads the chosen segment id instead).
   */
  function collectValues() {
    var data = {
      action: 'mailpn_send_review',
      nonce: cfg.nonce,
      mail_id: currentPostId(),
      review_title: currentTitle(),
      review_schedule: currentSchedule()
    };
    var box = document.getElementById('mailpn_meta_box');
    if (!box) {
      return data;
    }
    $(box).find('input, select, textarea').each(function () {
      var field = this;
      if (!field.name || field.disabled) {
        return;
      }
      if ($(field).closest('#mailpn-inline-segment').length) {
        return;
      }
      var name = field.name.replace(/\[\]$/, '');
      if (field.type === 'checkbox') {
        data[name] = field.checked ? (field.value || 'on') : '';
      } else if (field.type === 'radio') {
        if (field.checked) {
          data[name] = field.value;
        }
      } else if (field.tagName === 'SELECT' && field.multiple) {
        data[name] = $(field).val() || [];
      } else {
        data[name] = $(field).val();
      }
    });
    return data;
  }

  function label(key) {
    return (cfg.labels && cfg.labels[key]) || key;
  }

  function detailRow(labelText, value) {
    var row = $('<div class="mailpn-mb-10"></div>');
    row.append($('<strong></strong>').text(labelText + ': '));
    row.append($('<span></span>').text(value));
    return row;
  }

  function renderSummary(summary) {
    var content = $('#mailpn-send-review-content');
    content.empty();

    content.append(detailRow(label('recipients'), ''));
    var list = $('<ul class="mailpn-send-review-recipients"></ul>');
    if (!summary.recipients.length) {
      list.append($('<li></li>').text(label('no_recipients')));
    }
    summary.recipients.forEach(function (recipient) {
      var text = recipient.name ? recipient.name + ' <' + recipient.email + '>' : recipient.email;
      var item = $('<li></li>').text(text);
      // Queue projection (1.0.170): the recipient's estimated
      // sending time, or the outside-the-window note when the
      // projection says they would not be sent to.
      if (recipient.eta) {
        item.append($('<span class="mailpn-send-review-eta"></span>').text(' · ' + recipient.eta));
      } else if (recipient.eta_expired) {
        item.append($('<span class="mailpn-send-review-eta"></span>').text(' · ' + label('eta_expired')));
      }
      list.append(item);
    });
    if (summary.more > 0) {
      list.append($('<li></li>').text(label('and_more').replace('%d', summary.more)));
    }
    content.append(list);

    content.append(detailRow(label('when'), summary.when));
    content.append(detailRow(label('subject'), summary.subject));
    content.append(detailRow(label('from'), summary.from));
    content.append(detailRow(label('reply_to'), summary.reply_to));
    content.append(detailRow(label('type'), summary.type));
    content.append(detailRow(label('distribution'), summary.distribution));
    content.append(detailRow(label('count'), String(summary.count)));
    content.append(detailRow(label('channel'), summary.channel));
    content.append(detailRow(label('template'), summary.template));

    $('#mailpn-send-review-loading').hide();
    $('#mailpn-send-review-error').addClass('mailpn-display-none-soft').text('');
    content.show();
    if (simulationMode) {
      // Simulation (1.0.165): the summary is consult-only, the
      // confirm action stays hidden and disabled.
      $('#mailpn-send-review-confirm').hide().prop('disabled', true);
    } else {
      $('#mailpn-send-review-confirm').show().prop('disabled', false);
    }
  }

  function renderError() {
    $('#mailpn-send-review-loading').hide();
    $('#mailpn-send-review-content').hide();
    $('#mailpn-send-review-error')
      .removeClass('mailpn-display-none-soft')
      .text(cfg.error_text || 'The summary could not be prepared, so nothing has been sent. Please try again.');
    $('#mailpn-send-review-confirm').prop('disabled', true);
  }

  function openReview(onConfirm, isSimulation) {
    pendingConfirm = onConfirm;
    simulationMode = !!isSimulation;
    $('#mailpn-send-review-simulation-note').toggleClass('mailpn-display-none-soft', !simulationMode);
    $('#mailpn-send-review-confirm').toggle(!simulationMode);
    $('#mailpn-send-review-content').hide().empty();
    $('#mailpn-send-review-error').addClass('mailpn-display-none-soft').text('');
    $('#mailpn-send-review-loading').show();
    $('#mailpn-send-review-confirm').prop('disabled', true);
    // 1.0.168: the popup markup is printed inside the "Send"
    // meta box. In the block editor that container creates a
    // stacking context, so the fixed-position popup stays
    // trapped under the overlay (which is appended to <body>)
    // and off-centre over the meta boxes. Move the popup to
    // <body> before opening — the same pattern showSuccessPopup
    // uses in mailpn-popups.js. Idempotent: once moved, the
    // popup stays there and later opens skip the move.
    var popup = $('#mailpn-send-review-popup');
    if (popup.length && popup.parent().get(0) !== document.body) {
      popup.appendTo(document.body);
    }
    MAILPN_Popups.open(popup);

    $.post(cfg.ajax_url, collectValues())
      .done(function (response) {
        if (response && response.success && response.data) {
          renderSummary(response.data);
        } else {
          renderError();
        }
      })
      .fail(renderError);
  }

  /**
   * Rewrite the block editor's publish button label (1.0.165).
   * The header toggle and the pre-publish panel button are the
   * only targets, and only while they still read exactly the core
   * publish label in the editor's locale (wp.i18n resolves it) —
   * an already published campaign's "Update" button, for example,
   * is never touched. Setting the label cannot loop the observer
   * below: once rewritten, the text no longer matches the core
   * label, so the next pass is a no-op.
   */
  function relabelPublishButton() {
    if (!cfg.publish_label || !isBlockEditor()) {
      return;
    }
    var coreLabel = 'Publish';
    if (window.wp && wp.i18n && typeof wp.i18n.__ === 'function') {
      coreLabel = wp.i18n.__('Publish');
    }
    var buttons = document.querySelectorAll('.editor-post-publish-panel__toggle, .editor-post-publish-button');
    for (var i = 0; i < buttons.length; i++) {
      var text = buttons[i].textContent ? buttons[i].textContent.trim() : '';
      if (text === coreLabel || text === 'Publish') {
        buttons[i].textContent = cfg.publish_label;
      }
    }
  }

  function runNormalPublish() {
    if (isBlockEditor()) {
      var editor = wp.data.dispatch('core/editor');
      editor.editPost({ status: 'publish' });
      editor.savePost();
      return;
    }
    var publish = document.getElementById('publish');
    if (publish) {
      reviewPassed = true;
      publish.click();
    }
  }

  $(document).ready(function () {
    // Block editor publish button label (1.0.165): the editor
    // renders and re-renders it asynchronously, so watch for it.
    relabelPublishButton();
    if (window.MutationObserver && document.body) {
      new MutationObserver(relabelPublishButton).observe(document.body, {
        childList: true,
        subtree: true,
        characterData: true
      });
    }

    // Replica button in the Send box (both editors).
    $(document).on('click', '#mailpn-send-review-open', function (e) {
      e.preventDefault();
      openReview(runNormalPublish);
    });

    // Simulation button in the Send box (1.0.165): same popup,
    // same endpoint, same unsaved form values, but no confirm
    // action and a simulation note: consult only, nothing sends.
    $(document).on('click', '#mailpn-send-review-simulate', function (e) {
      e.preventDefault();
      openReview(null, true);
    });

    // Classic editor publish button: review first, publish on
    // confirm. The block editor's own publish button is a React
    // control with no clean interception point, so there the
    // replica button above is the entry point.
    $(document).on('click', '#publish', function (e) {
      if (reviewPassed) {
        reviewPassed = false;
        return;
      }
      if (document.getElementById('mailpn-send-review-popup')) {
        e.preventDefault();
        e.stopImmediatePropagation();
        openReview(runNormalPublish);
      }
    });

    $(document).on('click', '#mailpn-send-review-cancel', function () {
      pendingConfirm = null;
      MAILPN_Popups.close();
    });

    $(document).on('click', '#mailpn-send-review-confirm', function () {
      var onConfirm = pendingConfirm;
      pendingConfirm = null;
      MAILPN_Popups.close();
      if (typeof onConfirm === 'function') {
        onConfirm();
      }
    });
  });
})(jQuery);
