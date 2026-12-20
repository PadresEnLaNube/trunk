(function($) {
  'use strict';

  var hiddenClass = 'mailpn-display-none-soft';
  var currentListId = null;
  var currentListName = null;
  var confirmCallback = null;
  var membersTableInstance = null;

  function init() {
    // Initialize the main lists table via BASEPN_Tables.
    BASEPN_Tables.init('mailpn-dl-table', {
      ajaxAction: 'mailpn_dl_fetch_table',
      ajaxUrl:    mailpnDL.ajaxUrl,
      nonce:      mailpnDL.nonce,
      perPage:    20,
      onAfterLoad: function() {
        // Reset bulk selection state after table reload.
        $('#mailpn-dl-select-all').prop('checked', false);
        $('#mailpn-dl-bulk-delete-btn').addClass(hiddenClass);
      }
    });

    bindEvents();
  }

  function bindEvents() {
    $(document).on('click', '#mailpn-dl-create-btn, .mailpn-dl-create-trigger', showCreatePopup);
    $(document).on('click', '#mailpn-dl-modal-cancel', function() {
      MAILPN_Popups.close();
    });
    $(document).on('click', '#mailpn-dl-modal-save', saveList);
    $(document).on('click', '.mailpn-dl-view-btn', function() {
      var $btn = $(this);
      var listId = $btn.data('list-id');
      var listName = $btn.data('list-name');
      setBtnLoading($btn);
      viewMembers(listId, listName, function() {
        restoreBtnIcon($btn, 'group');
      });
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
      currentListName = null;
    });

    // Bulk select
    $(document).on('change', '#mailpn-dl-select-all', function() {
      var checked = $(this).prop('checked');
      $('.mailpn-dl-row-check').prop('checked', checked);
      toggleBulkBtn();
    });
    $(document).on('change', '.mailpn-dl-row-check', function() {
      toggleBulkBtn();
      var total = $('.mailpn-dl-row-check').length;
      var selected = $('.mailpn-dl-row-check:checked').length;
      $('#mailpn-dl-select-all').prop('checked', total > 0 && selected === total);
    });
    $(document).on('click', '#mailpn-dl-bulk-delete-btn', bulkDeleteLists);

    // Confirm popup buttons
    $(document).on('click', '#mailpn-dl-confirm-ok', function() {
      MAILPN_Popups.close();
      if (confirmCallback) {
        confirmCallback();
        confirmCallback = null;
      }
    });
    $(document).on('click', '#mailpn-dl-confirm-cancel', function() {
      confirmCallback = null;
      MAILPN_Popups.close();
    });
  }

  // ── Button loading helpers ──

  function setBtnLoading($btn) {
    $btn.prop('disabled', true).data('orig-html', $btn.html()).html(
      '<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>'
    );
  }

  function restoreBtnIcon($btn, iconName) {
    $btn.prop('disabled', false).html('<span class="material-icons-outlined">' + iconName + '</span>');
  }

  // ── Bulk selection helpers ──

  function toggleBulkBtn() {
    var selected = $('.mailpn-dl-row-check:checked').length;
    var $btn = $('#mailpn-dl-bulk-delete-btn');
    if (selected > 0) {
      $btn.removeClass(hiddenClass);
    } else {
      $btn.addClass(hiddenClass);
    }
  }

  function getSelectedIds() {
    var ids = [];
    $('.mailpn-dl-row-check:checked').each(function() {
      ids.push($(this).val());
    });
    return ids;
  }

  // ── Popup helpers ──

  function showConfirm(message, onConfirm) {
    confirmCallback = onConfirm;
    $('#mailpn-dl-confirm-title').text(mailpnDL.i18n.confirm);
    $('#mailpn-dl-confirm-message').text(message);
    MAILPN_Popups.open('mailpn-dl-confirm-popup');
  }

  // ── Reload Lists (uses BASEPN_Tables) ──

  function reloadLists(resetPage) {
    BASEPN_Tables.reload('mailpn-dl-table', resetPage);
  }

  // ── Create List Popup ──

  function showCreatePopup() {
    $('#mailpn-dl-list-name').val('');
    $('#mailpn-dl-list-name-error').addClass(hiddenClass).text('');
    MAILPN_Popups.open('mailpn-dl-create-popup');
    $('#mailpn-dl-list-name').trigger('focus');
  }

  function saveList() {
    var name = $.trim($('#mailpn-dl-list-name').val());
    if (!name) {
      $('#mailpn-dl-list-name-error').text(mailpnDL.i18n.listNameRequired).removeClass(hiddenClass);
      return;
    }

    $('#mailpn-dl-list-name-error').addClass(hiddenClass);
    var $btn = $('#mailpn-dl-modal-save');
    $btn.prop('disabled', true);

    ajaxPost('mailpn_dl_create_list', { list_name: name }, function(response) {
      $btn.prop('disabled', false);
      if (response.error_key === '') {
        MAILPN_Popups.close();
        reloadLists(true);
      }
    }, function() {
      $btn.prop('disabled', false);
    });
  }

  // ── Delete List ──

  function deleteList(listId) {
    showConfirm(mailpnDL.i18n.confirmDelete, function() {
      var $btn = $('.mailpn-dl-delete-btn[data-list-id="' + listId + '"]');
      setBtnLoading($btn);

      ajaxPost('mailpn_dl_delete_list', { list_id: listId }, function(response) {
        if (response.error_key === '') {
          reloadLists(false);
          if (currentListId && parseInt(currentListId, 10) === parseInt(listId, 10)) {
            $('#mailpn-dl-members-panel').addClass(hiddenClass);
            currentListId = null;
            currentListName = null;
          }
        } else {
          restoreBtnIcon($btn, 'delete');
        }
      }, function() {
        restoreBtnIcon($btn, 'delete');
      });
    });
  }

  // ── Bulk Delete Lists ──

  function bulkDeleteLists() {
    var ids = getSelectedIds();
    if (ids.length === 0) return;

    var message = mailpnDL.i18n.confirmBulkDelete.replace('%d', ids.length);
    showConfirm(message, function() {
      var $btn = $('#mailpn-dl-bulk-delete-btn');
      var origHtml = $btn.html();
      $btn.prop('disabled', true).html(
        '<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>'
      );

      var completed = 0;
      var total = ids.length;

      for (var i = 0; i < total; i++) {
        (function(listId) {
          ajaxPost('mailpn_dl_delete_list', { list_id: listId }, function() {
            completed++;
            if (currentListId && parseInt(currentListId, 10) === parseInt(listId, 10)) {
              $('#mailpn-dl-members-panel').addClass(hiddenClass);
              currentListId = null;
              currentListName = null;
            }
            if (completed === total) {
              $btn.prop('disabled', false).html(origHtml);
              reloadLists(false);
            }
          }, function() {
            completed++;
            if (completed === total) {
              $btn.prop('disabled', false).html(origHtml);
              reloadLists(false);
            }
          });
        })(ids[i]);
      }
    });
  }

  // ── View Members (renders a BASEPN_Tables members table inside the panel) ──

  function viewMembers(listId, listName, onReady) {
    currentListId = listId;
    currentListName = listName;
    var $panel = $('#mailpn-dl-members-panel');
    var $content = $('#mailpn-dl-members-content');
    var $title = $('#mailpn-dl-members-title');

    $title.text(listName);
    $panel.removeClass(hiddenClass);

    // Fetch members via the paged handler for the initial render.
    ajaxPost('mailpn_dl_fetch_members_table', { list_id: listId, page: 1, per_page: 20, sort_column: 'name', sort_direction: 'asc' }, function(response) {
      if (onReady) onReady();

      if (response.error_key !== '') {
        $content.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content || '') + '</span>');
        return;
      }

      // Build a minimal BASEPN_Tables wrapper for the members table.
      var membersHtml = '<div id="mailpn-dl-members-table-wrap" class="basepn-table-wrap"'
        + ' data-per-page="20"'
        + ' data-sort-column="name"'
        + ' data-sort-direction="asc"'
        + ' data-current-page="' + (response.current_page || 1) + '"'
        + ' data-total-pages="' + (response.total_pages || 1) + '"'
        + ' data-total-items="' + (response.total_items || 0) + '">'
        + '<div class="basepn-table-toolbar">'
        + '<div class="basepn-table-toolbar__left">'
        + '<button type="button" class="basepn-table-toolbar__icon basepn-table-toolbar__icon--sort" title="Sort"><span class="material-icons-outlined">unfold_more</span></button>'
        + '<button type="button" class="basepn-table-toolbar__icon basepn-table-toolbar__icon--search" title="Search"><span class="material-icons-outlined">search</span></button>'
        + '<input type="text" class="basepn-table-toolbar__search" placeholder="Search members…" style="display:none;" />'
        + '</div>'
        + '<div class="basepn-table-toolbar__right"></div>'
        + '</div>'
        + '<div class="basepn-table-drawer basepn-table-drawer--sort">'
        + '<div class="basepn-table-drawer__sort">'
        + '<label class="basepn-table-drawer__label">Sort by</label>'
        + '<select class="basepn-table-drawer__sort-field">'
        + '<option value="name">Name</option>'
        + '<option value="email">Email</option>'
        + '</select>'
        + '<select class="basepn-table-drawer__sort-dir">'
        + '<option value="asc">Ascending</option>'
        + '<option value="desc">Descending</option>'
        + '</select>'
        + '</div>'
        + '</div>'
        + '<div class="basepn-table-container">'
        + '<table class="basepn-table">'
        + '<thead><tr>'
        + '<th class="basepn-table__th basepn-table__th--sortable basepn-table__th--sorted" data-column="name"><span class="basepn-table__th-label">Name</span> <span class="material-icons-outlined basepn-table__sort-indicator">arrow_upward</span></th>'
        + '<th class="basepn-table__th basepn-table__th--sortable" data-column="email"><span class="basepn-table__th-label">Email</span> <span class="material-icons-outlined basepn-table__sort-indicator">unfold_more</span></th>'
        + '<th class="basepn-table__th" data-column="tags"><span class="basepn-table__th-label">Tags</span></th>'
        + '<th class="basepn-table__th" data-column="actions"><span class="basepn-table__th-label">Actions</span></th>'
        + '</tr></thead>'
        + '<tbody>' + response.html + '</tbody>'
        + '</table>'
        + '</div>'
        + '<div class="basepn-table-pagination-wrap">' + (response.pagination_html || '') + '</div>'
        + '<div class="basepn-table-loading" style="display:none;"><span class="basepn-table-loading__spinner"></span></div>'
        + '</div>';

      $content.html(membersHtml);

      // Initialize BASEPN_Tables on the members table.
      membersTableInstance = BASEPN_Tables.init('mailpn-dl-members-table-wrap', {
        ajaxAction: 'mailpn_dl_fetch_members_table',
        ajaxUrl:    mailpnDL.ajaxUrl,
        nonce:      mailpnDL.nonce,
        perPage:    20,
        onBeforeRequest: function(params) {
          params.list_id = currentListId;
          return params;
        }
      });

      $('html, body').animate({ scrollTop: $panel.offset().top - 40 }, 300);
    }, function() {
      if (onReady) onReady();
      $content.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnDL.i18n.networkError) + '</span>');
      $('html, body').animate({ scrollTop: $panel.offset().top - 40 }, 300);
    });
  }

  // ── Remove Member ──

  function removeMember(userId) {
    if (!currentListId) return;

    showConfirm(mailpnDL.i18n.confirmRemove, function() {
      var $btn = $('.mailpn-dl-remove-member-btn[data-user-id="' + userId + '"]');
      setBtnLoading($btn);

      ajaxPost('mailpn_dl_remove_member', { list_id: currentListId, user_id: userId }, function(response) {
        if (response.error_key === '') {
          // Reload both members and lists tables.
          if (membersTableInstance) {
            BASEPN_Tables.reload('mailpn-dl-members-table-wrap', false);
          }
          reloadLists(false);
        } else {
          restoreBtnIcon($btn, 'person_remove');
        }
      }, function() {
        restoreBtnIcon($btn, 'person_remove');
      });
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
