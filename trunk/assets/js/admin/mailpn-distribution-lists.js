(function($) {
  'use strict';

  var hiddenClass = 'mailpn-display-none-soft';
  var currentListId = null;

  function init() {
    bindEvents();
    fetchLists();
  }

  function bindEvents() {
    $(document).on('click', '#mailpn-dl-create-btn, .mailpn-dl-create-trigger', showCreateModal);
    $(document).on('click', '#mailpn-dl-modal-cancel, #mailpn-dl-modal-close', hideModal);
    $(document).on('click', '#mailpn-dl-modal-save', saveList);
    $(document).on('click', '.mailpn-dl-view-btn', function() {
      var listId = $(this).data('list-id');
      var listName = $(this).data('list-name');
      viewMembers(listId, listName);
    });
    $(document).on('click', '.mailpn-dl-delete-btn', function() {
      var listId = $(this).data('list-id');
      deleteList(listId);
    });
    $(document).on('click', '.mailpn-dl-remove-member-btn', function() {
      var userId = $(this).data('user-id');
      removeMember(userId);
    });
    $(document).on('click', '#mailpn-dl-members-close', function() {
      $('#mailpn-dl-members-panel').addClass(hiddenClass);
      currentListId = null;
    });
  }

  // ── Fetch Lists ──

  function fetchLists() {
    var $container = $('#mailpn-dl-lists-container');
    $container.html('<span class=\"mailpn-import-loading\">' + '<span class="mailpn-loader-circle-waiting" style="display:inline-block;vertical-align:middle;width:16px;height:16px;margin-right:4px"><span></span><span></span><span></span><span></span></span>' + mailpn_esc_html(mailpnDL.i18n.loading) + '</span>');

    ajaxPost('mailpn_dl_fetch_lists', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content || '') + '</span>');
        return;
      }

      if (!response.lists || response.lists.length === 0) {
        $container.html('<p class="mailpn-color-muted">' + mailpn_esc_html(mailpnDL.i18n.noLists) + '</p>' +
          '<button type="button" class="mailpn-import-btn mailpn-import-btn-primary mailpn-dl-create-trigger">' +
          ' ' +
          mailpn_esc_html(mailpnDL.i18n.createList) + '</button>');
        return;
      }

      var html = '<table class="mailpn-dl-table">';
      html += '<thead><tr>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.name) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.source) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.members) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.created) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.actions) + '</th>';
      html += '</tr></thead><tbody>';

      for (var i = 0; i < response.lists.length; i++) {
        var list = response.lists[i];
        var sourceClass = 'mailpn-dl-badge-manual';
        var sourceLabel = mailpnDL.i18n.manual;
        if (list.source === 'activecampaign') {
          sourceClass = 'mailpn-dl-badge-ac';
          sourceLabel = mailpnDL.i18n.activecampaign;
        } else if (list.source === 'mailchimp') {
          sourceClass = 'mailpn-dl-badge-mc';
          sourceLabel = mailpnDL.i18n.mailchimp;
        } else if (list.source === 'mailpoet') {
          sourceClass = 'mailpn-dl-badge-mp';
          sourceLabel = mailpnDL.i18n.mailpoet;
        } else if (list.source === 'klaviyo') {
          sourceClass = 'mailpn-dl-badge-kl';
          sourceLabel = mailpnDL.i18n.klaviyo;
        } else if (list.source === 'brevo') {
          sourceClass = 'mailpn-dl-badge-br';
          sourceLabel = mailpnDL.i18n.brevo;
        }

        html += '<tr>';
        html += '<td><strong>' + mailpn_esc_html(list.name) + '</strong></td>';
        html += '<td><span class="mailpn-dl-badge ' + mailpn_esc_attr(sourceClass) + '">' + mailpn_esc_html(sourceLabel) + '</span></td>';
        html += '<td>' + mailpn_esc_html(String(list.member_count)) + '</td>';
        html += '<td>' + mailpn_esc_html(list.created || '—') + '</td>';
        html += '<td class="mailpn-dl-actions">';
        html += '<button type="button" class="mailpn-import-btn mailpn-import-btn-primary mailpn-import-btn-sm mailpn-dl-view-btn" data-list-id="' + mailpn_esc_attr(String(list.id)) + '" data-list-name="' + mailpn_esc_attr(list.name) + '"> ' + mailpn_esc_html(mailpnDL.i18n.view) + '</button>';
        html += '<button type="button" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-dl-delete-btn" data-list-id="' + mailpn_esc_attr(String(list.id)) + '"> ' + mailpn_esc_html(mailpnDL.i18n.deleteList) + '</button>';
        html += '</td>';
        html += '</tr>';
      }

      html += '</tbody></table>';
      $container.html(html);
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnDL.i18n.networkError) + '</span>');
    });
  }

  // ── Create popup (MAILPN_Popups) ──

  function showCreateModal() {
    $('#mailpn-dl-list-name').val('');
    $('#mailpn-dl-modal-title').text(mailpnDL.i18n.createList);
    if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.open) {
      MAILPN_Popups.open('mailpn-dl-modal');
    }
    $('#mailpn-dl-list-name').trigger('focus');
  }

  function hideModal() {
    if (typeof MAILPN_Popups !== 'undefined' && MAILPN_Popups.close) {
      MAILPN_Popups.close();
    }
  }

  function saveList() {
    var name = $.trim($('#mailpn-dl-list-name').val());
    if (!name) {
      alert(mailpnDL.i18n.listNameRequired);
      return;
    }

    var $btn = $('#mailpn-dl-modal-save');
    $btn.prop('disabled', true);

    ajaxPost('mailpn_dl_create_list', { list_name: name }, function(response) {
      $btn.prop('disabled', false);
      if (response.error_key === '') {
        hideModal();
        fetchLists();
      }
    }, function() {
      $btn.prop('disabled', false);
    });
  }

  // ── Delete List ──

  function deleteList(listId) {
    if (!confirm(mailpnDL.i18n.confirmDelete)) return;

    ajaxPost('mailpn_dl_delete_list', { list_id: listId }, function(response) {
      if (response.error_key === '') {
        fetchLists();
        if (currentListId && parseInt(currentListId, 10) === parseInt(listId, 10)) {
          $('#mailpn-dl-members-panel').addClass(hiddenClass);
          currentListId = null;
        }
      }
    });
  }

  // ── View Members ──

  function viewMembers(listId, listName) {
    currentListId = listId;
    var $panel = $('#mailpn-dl-members-panel');
    var $content = $('#mailpn-dl-members-content');
    var $title = $('#mailpn-dl-members-title');

    $title.text(listName);
    $content.html('<span class=\"mailpn-import-loading\">' + '<span class="mailpn-loader-circle-waiting" style="display:inline-block;vertical-align:middle;width:16px;height:16px;margin-right:4px"><span></span><span></span><span></span><span></span></span>' + mailpn_esc_html(mailpnDL.i18n.loading) + '</span>');
    $panel.removeClass(hiddenClass);

    ajaxPost('mailpn_dl_fetch_members', { list_id: listId }, function(response) {
      if (response.error_key !== '') {
        $content.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content || '') + '</span>');
        return;
      }

      if (!response.members || response.members.length === 0) {
        $content.html('<p class="mailpn-color-muted">' + mailpn_esc_html(mailpnDL.i18n.noMembers) + '</p>');
        return;
      }

      var html = '<table class="mailpn-dl-members-table">';
      html += '<thead><tr>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.name) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.email) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.tags) + '</th>';
      html += '<th>' + mailpn_esc_html(mailpnDL.i18n.actions) + '</th>';
      html += '</tr></thead><tbody>';

      for (var i = 0; i < response.members.length; i++) {
        var member = response.members[i];
        html += '<tr>';
        html += '<td>' + mailpn_esc_html(member.display_name) + '</td>';
        html += '<td>' + mailpn_esc_html(member.email) + '</td>';
        html += '<td>';
        if (member.tags && member.tags.length > 0) {
          for (var t = 0; t < member.tags.length; t++) {
            html += '<span class="mailpn-dl-tag-pill">' + mailpn_esc_html(member.tags[t]) + '</span>';
          }
        } else {
          html += '—';
        }
        html += '</td>';
        html += '<td><button type="button" class="mailpn-import-btn mailpn-import-btn-secondary mailpn-import-btn-sm mailpn-dl-remove-member-btn" data-user-id="' + mailpn_esc_attr(String(member.user_id)) + '"> ' + mailpn_esc_html(mailpnDL.i18n.remove) + '</button></td>';
        html += '</tr>';
      }

      html += '</tbody></table>';
      $content.html(html);
    }, function() {
      $content.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnDL.i18n.networkError) + '</span>');
    });
  }

  // ── Remove Member ──

  function removeMember(userId) {
    if (!confirm(mailpnDL.i18n.confirmRemove)) return;
    if (!currentListId) return;

    ajaxPost('mailpn_dl_remove_member', { list_id: currentListId, user_id: userId }, function(response) {
      if (response.error_key === '') {
        // Refresh members panel
        var listName = $('#mailpn-dl-members-title').text();
        viewMembers(currentListId, listName);
        fetchLists(); // Refresh count
      }
    });
  }

  // ── AJAX Helper ──

  function ajaxPost(actionType, params, onSuccess, onError) {
    var data = $.extend({
      action: 'mailpn_ajax',
      mailpn_ajax_type: actionType,
      mailpn_ajax_nonce: mailpnDL.nonce
    }, params);

    $.post(mailpnDL.ajaxUrl, data, function(raw) {
      var response;
      try {
        response = typeof raw === 'string' ? JSON.parse(raw) : raw;
      } catch (e) {
        if (onError) onError();
        return;
      }
      if (onSuccess) onSuccess(response);
    }).fail(function() {
      if (onError) onError();
    });
  }

  $(document).ready(function() {
    init();
  });

})(jQuery);
