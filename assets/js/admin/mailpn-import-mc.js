(function($) {
  'use strict';

  var currentStep = 0; // 0 = not started
  var totalSteps = 4;
  var hiddenClass = 'mailpn-hidden';
  var importState = {
    importContacts: false,
    importCampaigns: false,
    contactsTotal: 0,
    campaignsTotal: 0,
    listMapping: {},
    contactsCreated: 0,
    contactsUpdated: 0,
    contactsSkipped: 0,
    contactsErrors: 0,
    campaignsCreated: 0,
    campaignsSkipped: 0,
    campaignsErrors: 0,
    currentOffset: 0,
    currentType: '',
    isImporting: false,
    enableNotifications: false,
    lastNonceError: false
  };

  function isNonceError(msg) {
    if (!msg) return false;
    var lower = msg.toLowerCase();
    return lower.indexOf('nonce') !== -1 || lower.indexOf('security') !== -1 || lower.indexOf('403') !== -1;
  }

  function init() {
    bindEvents();

    // Auto-test connection if credentials exist
    if (mailpnImportMC.hasCredentials) {
      autoTestConnection();
    }

    // Load history
    fetchHistory();
  }

  function bindEvents() {
    // Test connection
    $(document).on('click', '#mailpn-mc-test-connection', testConnection);

    // Start wizard
    $(document).on('click', '#mailpn-mc-import-start-wizard', startWizard);

    // Step navigation
    $(document).on('click', '#mailpn-mc-import-btn-action', onActionClick);
    $(document).on('click', '#mailpn-mc-import-btn-prev', prevStep);
    $(document).on('click', '#mailpn-mc-import-btn-retry', retryImport);
    $(document).on('click', '#mailpn-mc-import-btn-stop', stopImport);
    $(document).on('click', '#mailpn-mc-import-btn-stop-inline', stopImport);
    $(document).on('click', '#mailpn-mc-import-btn-resume', resumeImport);
    $(document).on('click', '#mailpn-mc-import-btn-finish', importComplete);
    $(document).on('click', '#mailpn-mc-import-btn-cancel', cancelWizard);

    // Checkbox toggles
    $(document).on('change', '#mailpn-mc-import-contacts, #mailpn-mc-import-campaigns', updateActionButtonState);
  }

  // ── Connection ──

  function autoTestConnection() {
    var $status = $('#mailpn-mc-connection-card-status');
    $status.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_mc_test_connection', {}, function(response) {
      if (response.error_key === '' && response.success) {
        $status.html('<span class="mailpn-import-success"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">check_circle</span> ' + mailpn_esc_html(mailpnImportMC.i18n.connected) + '</span>');
      } else {
        var msg = response.message || mailpnImportMC.i18n.connectionFailed;
        $status.html('<span class="mailpn-import-error"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">error</span> ' + mailpn_esc_html(msg) + '</span>');
      }
    }, function() {
      $status.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportMC.i18n.networkError) + '</span>');
    });
  }

  function testConnection(e) {
    e.preventDefault();
    var $btn = $(this);
    var $status = $('#mailpn-mc-connection-card-status');

    $btn.prop('disabled', true);
    $status.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_mc_test_connection', {}, function(response) {
      $btn.prop('disabled', false);
      if (response.error_key === '' && response.success) {
        $status.html('<span class="mailpn-import-success"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">check_circle</span> ' + mailpn_esc_html(mailpnImportMC.i18n.connectionSuccess) + '</span>');
      } else {
        var msg = response.message || mailpnImportMC.i18n.connectionFailed;
        $status.html('<span class="mailpn-import-error"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">error</span> ' + mailpn_esc_html(msg) + '</span>');
      }
    }, function() {
      $btn.prop('disabled', false);
      $status.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportMC.i18n.networkError) + '</span>');
    });
  }

  // ── History ──

  function fetchHistory() {
    var $container = $('#mailpn-mc-import-history-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_mc_fetch_history', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content || '') + '</span>');
        return;
      }

      if (!response.contacts_count && !response.campaigns_count) {
        $container.html('<p class="mailpn-color-muted">' + mailpn_esc_html(mailpnImportMC.i18n.noHistory) + '</p>');
        return;
      }

      var html = '<table class="mailpn-import-history-table">';
      html += '<thead><tr><th>' + mailpn_esc_html(mailpnImportMC.i18n.importedContacts) + '</th><th>' + mailpn_esc_html(mailpnImportMC.i18n.importedCampaigns) + '</th><th>' + mailpn_esc_html(mailpnImportMC.i18n.lastImport) + '</th></tr></thead>';
      html += '<tbody><tr>';
      html += '<td><strong>' + mailpn_esc_html(String(response.contacts_count)) + '</strong></td>';
      html += '<td><strong>' + mailpn_esc_html(String(response.campaigns_count)) + '</strong></td>';
      html += '<td>' + mailpn_esc_html(response.last_import || '—') + '</td>';
      html += '</tr></tbody></table>';

      $container.html(html);
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportMC.i18n.networkError) + '</span>');
    });
  }

  // ── Wizard ──

  function startWizard(e) {
    e.preventDefault();
    $('#mailpn-mc-import-wizard').removeClass('mailpn-display-none-soft');
    $('#mailpn-mc-import-new-card, .mailpn-mc-import-new-card').addClass('mailpn-display-none-soft');
    showStep(1);
    fetchSummary();
  }

  function cancelWizard(e) {
    e.preventDefault();
    if (importState.isImporting) return;
    $('#mailpn-mc-import-wizard').addClass('mailpn-display-none-soft');
    $('#mailpn-mc-import-new-card, .mailpn-mc-import-new-card').removeClass('mailpn-display-none-soft');
    resetState();
  }

  function showStep(step) {
    currentStep = step;

    // Update step indicators
    $('.mailpn-mc-import-step-indicator').each(function() {
      var $el = $(this);
      var s = parseInt($el.attr('id').replace('mailpn-mc-import-indicator-', ''), 10);
      $el.removeClass('active completed');
      if (s === currentStep) {
        $el.addClass('active');
      } else if (s < currentStep) {
        $el.addClass('completed');
      }
    });

    // Show/hide step content
    $('.mailpn-mc-import-step-content').addClass('mailpn-display-none-soft');
    $('#mailpn-mc-import-step-' + currentStep).removeClass('mailpn-display-none-soft');

    // Button visibility per step
    var $action  = $('#mailpn-mc-import-btn-action');
    var $prev    = $('#mailpn-mc-import-btn-prev');
    var $retry   = $('#mailpn-mc-import-btn-retry');
    var $stop    = $('#mailpn-mc-import-btn-stop');
    var $cancel  = $('#mailpn-mc-import-btn-cancel');

    $action.addClass(hiddenClass);
    $prev.addClass(hiddenClass);
    $retry.addClass(hiddenClass);
    $stop.addClass(hiddenClass);
    $cancel.addClass(hiddenClass);

    switch (currentStep) {
      case 1: // Select: [Cancel] [Next]
        $cancel.removeClass(hiddenClass);
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">arrow_forward</span> ' + mailpn_esc_html(mailpnImportMC.i18n.next))
          .removeClass('mailpn-import-btn-success').addClass('mailpn-import-btn-primary');
        updateActionButtonState();
        break;

      case 2: // Mapping: [Back] [Cancel] [Start Import]
        $prev.removeClass(hiddenClass);
        $cancel.removeClass(hiddenClass);
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">play_arrow</span> ' + mailpn_esc_html(mailpnImportMC.i18n.startImport))
          .removeClass('mailpn-import-btn-primary').addClass('mailpn-import-btn-success')
          .prop('disabled', false);
        break;

      case 3: // Importing: [■ Stop Import] (Retry on error)
        $('#mailpn-mc-import-btn-stop').removeClass(hiddenClass);
        $('#mailpn-mc-import-btn-stop-inline').removeClass(hiddenClass);
        $('#mailpn-mc-import-paused-controls').addClass(hiddenClass);
        break;

      case 4: // Complete: [Done]
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">check</span> ' + mailpn_esc_html(mailpnImportMC.i18n.done))
          .removeClass('mailpn-import-btn-success').addClass('mailpn-import-btn-primary')
          .prop('disabled', false);
        break;
    }
  }

  function updateActionButtonState() {
    if (currentStep === 1) {
      var checked = $('#mailpn-mc-import-contacts').is(':checked') || $('#mailpn-mc-import-campaigns').is(':checked');
      $('#mailpn-mc-import-btn-action').prop('disabled', !checked);
    }
  }

  function onActionClick(e) {
    e.preventDefault();
    switch (currentStep) {
      case 1:
        importState.importContacts = $('#mailpn-mc-import-contacts').is(':checked');
        importState.importCampaigns = $('#mailpn-mc-import-campaigns').is(':checked');
        importState.enableNotifications = $('#mailpn-mc-enable-notifications').is(':checked');
        showStep(2);
        fetchListsAndTags();
        break;

      case 2:
        startImport();
        break;

      case 4:
        doneImport();
        break;
    }
  }

  // ── Step 1: Fetch Summary ──

  function fetchSummary() {
    var $container = $('#mailpn-mc-import-summary-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_mc_fetch_summary', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content) + '</span>');
        return;
      }

      importState.contactsTotal = parseInt(response.contacts_total, 10) || 0;
      importState.campaignsTotal = parseInt(response.campaigns_total, 10) || 0;

      var html = '<div class="mailpn-import-checklist">';
      html += '<label class="mailpn-import-check-item">';
      html += '<input type="checkbox" id="mailpn-mc-import-contacts" value="1"' + (importState.contactsTotal > 0 ? '' : ' disabled') + '>';
      html += '<span>' + mailpn_esc_html(mailpnImportMC.i18n.contacts) + ': <strong>' + mailpn_esc_html(String(importState.contactsTotal)) + '</strong></span>';
      html += '</label>';
      html += '<label class="mailpn-import-check-item">';
      html += '<input type="checkbox" id="mailpn-mc-import-campaigns" value="1"' + (importState.campaignsTotal > 0 ? '' : ' disabled') + '>';
      html += '<span>' + mailpn_esc_html(mailpnImportMC.i18n.campaigns) + ': <strong>' + mailpn_esc_html(String(importState.campaignsTotal)) + '</strong></span>';
      html += '</label>';
      html += '</div>';

      $container.html(html);
      updateActionButtonState();
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportMC.i18n.networkError) + '</span>');
    });
  }

  // ── Step 2: Mapping ──

  function fetchListsAndTags() {
    var $container = $('#mailpn-mc-import-mapping-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_mc_fetch_lists_tags', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content) + '</span>');
        return;
      }

      var html = '';

      if (response.lists && response.lists.length > 0) {
        html += '<h4>' + mailpn_esc_html(mailpnImportMC.i18n.listRoleMapping) + '</h4>';
        html += '<table class="mailpn-import-mapping-table">';
        html += '<thead><tr><th>' + mailpn_esc_html(mailpnImportMC.i18n.mcList) + '</th><th>' + mailpn_esc_html(mailpnImportMC.i18n.wpRole) + '</th></tr></thead>';
        html += '<tbody>';

        for (var i = 0; i < response.lists.length; i++) {
          var list = response.lists[i];
          html += '<tr>';
          html += '<td>' + mailpn_esc_html(list.name) + '</td>';
          html += '<td><select class="mailpn-mc-import-list-role" data-list-id="' + mailpn_esc_attr(String(list.id)) + '">';
          html += '<option value="subscriber">' + mailpn_esc_html(mailpnImportMC.i18n.subscriber) + '</option>';
          if (response.roles) {
            for (var roleKey in response.roles) {
              if (response.roles.hasOwnProperty(roleKey) && roleKey !== 'subscriber') {
                html += '<option value="' + mailpn_esc_attr(roleKey) + '">' + mailpn_esc_html(response.roles[roleKey]) + '</option>';
              }
            }
          }
          html += '</select></td>';
          html += '</tr>';
        }

        html += '</tbody></table>';
      }

      if (response.tags && response.tags.length > 0) {
        html += '<h4>' + mailpn_esc_html(mailpnImportMC.i18n.tagsFound) + '</h4>';
        html += '<div class="mailpn-import-tags-list">';
        for (var t = 0; t < response.tags.length; t++) {
          html += '<span class="mailpn-import-tag">' + mailpn_esc_html(response.tags[t].tag) + '</span>';
        }
        html += '</div>';
      }

      if (!html) {
        html = '<p>' + mailpn_esc_html(mailpnImportMC.i18n.noMappingNeeded) + '</p>';
      }

      $container.html(html);
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportMC.i18n.networkError) + '</span>');
    });
  }

  // ── Step Navigation ──

  function prevStep(e) {
    e.preventDefault();
    if (importState.isImporting) return;
    if (currentStep > 1) {
      showStep(currentStep - 1);
    }
  }

  // ── Step 3: Import ──

  function startImport() {
    importState.listMapping = {};
    $('.mailpn-mc-import-list-role').each(function() {
      var $sel = $(this);
      importState.listMapping[$sel.data('list-id')] = $sel.val();
    });

    importState.contactsCreated = 0;
    importState.contactsUpdated = 0;
    importState.contactsSkipped = 0;
    importState.contactsErrors = 0;
    importState.campaignsCreated = 0;
    importState.campaignsSkipped = 0;
    importState.campaignsErrors = 0;
    importState.currentOffset = 0;
    importState.isImporting = true;

    showStep(3);
    updateProgressUI();

    if (importState.importContacts && importState.contactsTotal > 0) {
      importState.currentType = 'contacts';
      importState.currentOffset = 0;
      importBatch();
    } else if (importState.importCampaigns && importState.campaignsTotal > 0) {
      importState.currentType = 'campaigns';
      importState.currentOffset = 0;
      importBatch();
    } else {
      importComplete();
    }
  }

  function importBatch() {
    if (!importState.isImporting) return;

    var batchSize = importState.currentType === 'contacts' ? 25 : 10;

    ajaxPost('mailpn_mc_import_batch', {
      import_type: importState.currentType,
      offset: importState.currentOffset,
      batch_size: batchSize,
      list_mapping: JSON.stringify(importState.listMapping),
      enable_notifications: importState.enableNotifications ? '1' : '0'
    }, function(response) {
      if (response.error_key !== '') {
        showRetryButton(response.error_content);
        return;
      }

      if (importState.currentType === 'contacts') {
        importState.contactsCreated += parseInt(response.created, 10) || 0;
        importState.contactsUpdated += parseInt(response.updated, 10) || 0;
        importState.contactsSkipped += parseInt(response.skipped, 10) || 0;
        importState.contactsErrors += parseInt(response.errors, 10) || 0;
      } else {
        importState.campaignsCreated += parseInt(response.created, 10) || 0;
        importState.campaignsSkipped += parseInt(response.skipped, 10) || 0;
        importState.campaignsErrors += parseInt(response.errors, 10) || 0;
      }

      importState.currentOffset = parseInt(response.next_offset, 10) || 0;
      updateProgressUI();

      if (response.has_more) {
        importBatch();
      } else if (importState.currentType === 'contacts' && importState.importCampaigns && importState.campaignsTotal > 0) {
        importState.currentType = 'campaigns';
        importState.currentOffset = 0;
        importBatch();
      } else {
        importComplete();
      }
    }, function() {
      showRetryButton(mailpnImportMC.i18n.networkError);
    });
  }

  function updateProgressUI() {
    var totalItems = 0;
    var processedItems = 0;

    if (importState.importContacts) {
      totalItems += importState.contactsTotal;
      processedItems += importState.contactsCreated + importState.contactsUpdated + importState.contactsSkipped + importState.contactsErrors;
    }
    if (importState.importCampaigns) {
      totalItems += importState.campaignsTotal;
      processedItems += importState.campaignsCreated + importState.campaignsSkipped + importState.campaignsErrors;
    }

    var pct = totalItems > 0 ? Math.min(Math.round((processedItems / totalItems) * 100), 100) : 0;

    $('#mailpn-mc-import-progress-bar').css('width', pct + '%');
    $('#mailpn-mc-import-progress-text').text(pct + '%');

    if (importState.importContacts) {
      $('#mailpn-mc-import-contacts-created').text(importState.contactsCreated);
      $('#mailpn-mc-import-contacts-updated').text(importState.contactsUpdated);
      $('#mailpn-mc-import-contacts-skipped').text(importState.contactsSkipped);
      $('#mailpn-mc-import-contacts-errors').text(importState.contactsErrors);
    }

    if (importState.importCampaigns) {
      $('#mailpn-mc-import-campaigns-created').text(importState.campaignsCreated);
      $('#mailpn-mc-import-campaigns-skipped').text(importState.campaignsSkipped);
      $('#mailpn-mc-import-campaigns-errors').text(importState.campaignsErrors);
    }

    var typeLabel = importState.currentType === 'contacts' ? mailpnImportMC.i18n.importingContacts : mailpnImportMC.i18n.importingCampaigns;
    $('#mailpn-mc-import-current-type').text(typeLabel);
  }

  function showRetryButton(message) {
    var isNonce = isNonceError(message);
    importState.lastNonceError = isNonce;

    if (isNonce) {
      $('#mailpn-mc-import-current-type').html(
        '<span class="mailpn-import-error">' + mailpn_esc_html(message) + '</span>'
      );
      $('#mailpn-mc-import-btn-stop-inline').addClass(hiddenClass);
      $('#mailpn-mc-import-btn-stop').addClass(hiddenClass);
      // Show reload button instead of retry
      $('#mailpn-mc-import-btn-retry').removeClass(hiddenClass)
        .html('<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">refresh</span> ' + mailpn_esc_html(mailpnImportMC.i18n.reloadPage || 'Reload page'));
      $('#mailpn-mc-import-step-3 .mailpn-waiting').hide();
    } else {
      $('#mailpn-mc-import-current-type').html(
        '<span class="mailpn-import-error">' + mailpn_esc_html(message) + '</span>'
      );
      $('#mailpn-mc-import-btn-stop').addClass(hiddenClass);
      $('#mailpn-mc-import-btn-stop-inline').addClass(hiddenClass);
      $('#mailpn-mc-import-btn-retry').removeClass(hiddenClass);
      $('#mailpn-mc-import-step-3 .mailpn-waiting').hide();
    }
  }

  function stopImport(e) {
    e.preventDefault();
    importState.isImporting = false;
    $('#mailpn-mc-import-btn-stop').addClass(hiddenClass);
    $('#mailpn-mc-import-btn-stop-inline').addClass(hiddenClass);
    $('#mailpn-mc-import-paused-controls').removeClass(hiddenClass);
    $('#mailpn-mc-import-step-3 .mailpn-waiting').hide();
  }

  function resumeImport(e) {
    e.preventDefault();
    importState.isImporting = true;
    $('#mailpn-mc-import-paused-controls').addClass(hiddenClass);
    $('#mailpn-mc-import-btn-stop-inline').removeClass(hiddenClass);
    $('#mailpn-mc-import-step-3 .mailpn-waiting').show();
    importBatch();
  }

  function retryImport(e) {
    e.preventDefault();
    if (importState.lastNonceError) {
      window.location.reload();
      return;
    }
    $('#mailpn-mc-import-btn-retry').addClass(hiddenClass);
    $('#mailpn-mc-import-current-type').text('');
    $('#mailpn-mc-import-step-3 .mailpn-waiting').show();
    importBatch();
  }

  function importComplete() {
    importState.isImporting = false;
    $('#mailpn-mc-import-paused-controls').addClass(hiddenClass);
    $('#mailpn-mc-import-btn-stop-inline').addClass(hiddenClass);
    $('#mailpn-mc-import-step-3 .mailpn-waiting').hide();
    showStep(4);
    renderSummary();
    fetchHistory();
  }

  // ── Step 4: Summary ──

  function renderSummary() {
    var html = '<div class="mailpn-import-summary-cards">';

    if (importState.importContacts) {
      html += '<div class="mailpn-import-summary-card">';
      html += '<h4>' + mailpn_esc_html(mailpnImportMC.i18n.contacts) + '</h4>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.created) + '</span><strong>' + mailpn_esc_html(String(importState.contactsCreated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.updated) + '</span><strong>' + mailpn_esc_html(String(importState.contactsUpdated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.skipped) + '</span><strong>' + mailpn_esc_html(String(importState.contactsSkipped)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.errorsLabel) + '</span><strong>' + mailpn_esc_html(String(importState.contactsErrors)) + '</strong></div>';
      html += '</div>';
    }

    if (importState.importCampaigns) {
      html += '<div class="mailpn-import-summary-card">';
      html += '<h4>' + mailpn_esc_html(mailpnImportMC.i18n.campaigns) + '</h4>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.created) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsCreated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.skipped) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsSkipped)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportMC.i18n.errorsLabel) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsErrors)) + '</strong></div>';
      html += '</div>';
    }

    html += '</div>';
    $('#mailpn-mc-import-summary-final').html(html);
  }

  // ── Done / Reset ──

  function doneImport() {
    $('#mailpn-mc-import-wizard').addClass('mailpn-display-none-soft');
    $('.mailpn-mc-import-new-card').removeClass('mailpn-display-none-soft');
    resetState();
  }

  function resetState() {
    currentStep = 0;
    importState.importContacts = false;
    importState.importCampaigns = false;
    importState.contactsTotal = 0;
    importState.campaignsTotal = 0;
    importState.currentOffset = 0;
    importState.isImporting = false;
    importState.enableNotifications = false;
    importState.lastNonceError = false;
    $('#mailpn-mc-import-progress-bar').css('width', '0%');
    $('#mailpn-mc-import-progress-text').text('0%');
  }

  // ── AJAX Helper ──

  function ajaxPost(actionType, params, onSuccess, onError) {
    var data = $.extend({
      action: 'mailpn_ajax',
      mailpn_ajax_type: actionType,
      mailpn_ajax_nonce: mailpnImportMC.nonce
    }, params);

    $.post(mailpnImportMC.ajaxUrl, data, function(raw) {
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
