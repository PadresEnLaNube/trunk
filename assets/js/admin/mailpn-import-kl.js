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
    currentCursor: '',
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
    if (mailpnImportKL.hasCredentials) {
      autoTestConnection();
    }

    // Load history
    fetchHistory();
  }

  function bindEvents() {
    // Test connection
    $(document).on('click', '#mailpn-kl-test-connection', testConnection);

    // Start wizard
    $(document).on('click', '#mailpn-kl-import-start-wizard', startWizard);

    // Step navigation
    $(document).on('click', '#mailpn-kl-import-btn-action', onActionClick);
    $(document).on('click', '#mailpn-kl-import-btn-prev', prevStep);
    $(document).on('click', '#mailpn-kl-import-btn-retry', retryImport);
    $(document).on('click', '#mailpn-kl-import-btn-stop', stopImport);
    $(document).on('click', '#mailpn-kl-import-btn-cancel', cancelWizard);
    $(document).on('click', '#mailpn-kl-import-btn-stop-inline', stopImport);
    $(document).on('click', '#mailpn-kl-import-btn-resume', resumeImport);
    $(document).on('click', '#mailpn-kl-import-btn-finish', importComplete);

    // Checkbox toggles
    $(document).on('change', '#mailpn-kl-import-contacts, #mailpn-kl-import-campaigns', updateActionButtonState);
  }

  // ── Connection ──

  function autoTestConnection() {
    var $status = $('#mailpn-kl-connection-card-status');
    $status.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_kl_test_connection', {}, function(response) {
      if (response.error_key === '' && response.success) {
        $status.html('<span class="mailpn-import-success"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">check_circle</span> ' + mailpn_esc_html(mailpnImportKL.i18n.connected) + '</span>');
      } else {
        var msg = response.message || mailpnImportKL.i18n.connectionFailed;
        $status.html('<span class="mailpn-import-error"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">error</span> ' + mailpn_esc_html(msg) + '</span>');
      }
    }, function() {
      $status.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportKL.i18n.networkError) + '</span>');
    });
  }

  function testConnection(e) {
    e.preventDefault();
    var $btn = $(this);
    var $status = $('#mailpn-kl-connection-card-status');

    $btn.prop('disabled', true);
    $status.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_kl_test_connection', {}, function(response) {
      $btn.prop('disabled', false);
      if (response.error_key === '' && response.success) {
        $status.html('<span class="mailpn-import-success"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">check_circle</span> ' + mailpn_esc_html(mailpnImportKL.i18n.connectionSuccess) + '</span>');
      } else {
        var msg = response.message || mailpnImportKL.i18n.connectionFailed;
        $status.html('<span class="mailpn-import-error"><span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">error</span> ' + mailpn_esc_html(msg) + '</span>');
      }
    }, function() {
      $btn.prop('disabled', false);
      $status.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportKL.i18n.networkError) + '</span>');
    });
  }

  // ── History ──

  function fetchHistory() {
    var $container = $('#mailpn-kl-import-history-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_kl_fetch_history', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content || '') + '</span>');
        return;
      }

      if (!response.contacts_count && !response.campaigns_count) {
        $container.html('<p class="mailpn-color-muted">' + mailpn_esc_html(mailpnImportKL.i18n.noHistory) + '</p>');
        return;
      }

      var html = '<table class="mailpn-import-history-table">';
      html += '<thead><tr><th>' + mailpn_esc_html(mailpnImportKL.i18n.importedContacts) + '</th><th>' + mailpn_esc_html(mailpnImportKL.i18n.importedCampaigns) + '</th><th>' + mailpn_esc_html(mailpnImportKL.i18n.lastImport) + '</th></tr></thead>';
      html += '<tbody><tr>';
      html += '<td><strong>' + mailpn_esc_html(String(response.contacts_count)) + '</strong></td>';
      html += '<td><strong>' + mailpn_esc_html(String(response.campaigns_count)) + '</strong></td>';
      html += '<td>' + mailpn_esc_html(response.last_import || '—') + '</td>';
      html += '</tr></tbody></table>';

      $container.html(html);
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportKL.i18n.networkError) + '</span>');
    });
  }

  // ── Wizard ──

  function startWizard(e) {
    e.preventDefault();
    $('#mailpn-kl-import-wizard').removeClass('mailpn-display-none-soft');
    $('#mailpn-kl-import-new-card, .mailpn-kl-import-new-card').addClass('mailpn-display-none-soft');
    showStep(1);
    fetchSummary();
  }

  function cancelWizard(e) {
    e.preventDefault();
    if (importState.isImporting) return;
    $('#mailpn-kl-import-wizard').addClass('mailpn-display-none-soft');
    $('#mailpn-kl-import-new-card, .mailpn-kl-import-new-card').removeClass('mailpn-display-none-soft');
    resetState();
  }

  function showStep(step) {
    currentStep = step;

    // Update step indicators
    $('.mailpn-kl-import-step-indicator').each(function() {
      var $el = $(this);
      var s = parseInt($el.attr('id').replace('mailpn-kl-import-indicator-', ''), 10);
      $el.removeClass('active completed');
      if (s === currentStep) {
        $el.addClass('active');
      } else if (s < currentStep) {
        $el.addClass('completed');
      }
    });

    // Show/hide step content
    $('.mailpn-kl-import-step-content').addClass('mailpn-display-none-soft');
    $('#mailpn-kl-import-step-' + currentStep).removeClass('mailpn-display-none-soft');

    // Button visibility per step
    var $action  = $('#mailpn-kl-import-btn-action');
    var $prev    = $('#mailpn-kl-import-btn-prev');
    var $retry   = $('#mailpn-kl-import-btn-retry');
    var $stop    = $('#mailpn-kl-import-btn-stop');
    var $cancel  = $('#mailpn-kl-import-btn-cancel');

    $action.addClass(hiddenClass);
    $prev.addClass(hiddenClass);
    $retry.addClass(hiddenClass);
    $stop.addClass(hiddenClass);
    $cancel.addClass(hiddenClass);

    switch (currentStep) {
      case 1: // Select: [Cancel] [Next]
        $cancel.removeClass(hiddenClass);
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">arrow_forward</span> ' + mailpn_esc_html(mailpnImportKL.i18n.next))
          .removeClass('mailpn-import-btn-success').addClass('mailpn-import-btn-primary');
        updateActionButtonState();
        break;

      case 2: // Mapping: [Back] [Cancel] [Start Import]
        $prev.removeClass(hiddenClass);
        $cancel.removeClass(hiddenClass);
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">play_arrow</span> ' + mailpn_esc_html(mailpnImportKL.i18n.startImport))
          .removeClass('mailpn-import-btn-primary').addClass('mailpn-import-btn-success')
          .prop('disabled', false);
        break;

      case 3: // Importing: [Stop Import] (Retry on error)
        $('#mailpn-kl-import-btn-stop').removeClass(hiddenClass);
        $('#mailpn-kl-import-btn-stop-inline').removeClass(hiddenClass);
        $('#mailpn-kl-import-paused-controls').addClass(hiddenClass);
        break;

      case 4: // Complete: [Done]
        $action.removeClass(hiddenClass)
          .html('<span class="material-icons-outlined">check</span> ' + mailpn_esc_html(mailpnImportKL.i18n.done))
          .removeClass('mailpn-import-btn-success').addClass('mailpn-import-btn-primary')
          .prop('disabled', false);
        break;
    }
  }

  function updateActionButtonState() {
    if (currentStep === 1) {
      var checked = $('#mailpn-kl-import-contacts').is(':checked') || $('#mailpn-kl-import-campaigns').is(':checked');
      $('#mailpn-kl-import-btn-action').prop('disabled', !checked);
    }
  }

  function onActionClick(e) {
    e.preventDefault();
    switch (currentStep) {
      case 1:
        importState.importContacts = $('#mailpn-kl-import-contacts').is(':checked');
        importState.importCampaigns = $('#mailpn-kl-import-campaigns').is(':checked');
        importState.enableNotifications = $('#mailpn-kl-enable-notifications').is(':checked');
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
    var $container = $('#mailpn-kl-import-summary-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_kl_fetch_summary', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content) + '</span>');
        return;
      }

      importState.contactsTotal = parseInt(response.contacts_total, 10) || 0;
      importState.campaignsTotal = parseInt(response.campaigns_total, 10) || 0;

      var html = '<div class="mailpn-import-checklist">';
      html += '<label class="mailpn-import-check-item">';
      html += '<input type="checkbox" id="mailpn-kl-import-contacts" value="1"' + (importState.contactsTotal > 0 ? '' : ' disabled') + '>';
      html += '<span>' + mailpn_esc_html(mailpnImportKL.i18n.contacts) + ': <strong>' + mailpn_esc_html(String(importState.contactsTotal)) + '</strong></span>';
      html += '</label>';
      html += '<label class="mailpn-import-check-item">';
      html += '<input type="checkbox" id="mailpn-kl-import-campaigns" value="1"' + (importState.campaignsTotal > 0 ? '' : ' disabled') + '>';
      html += '<span>' + mailpn_esc_html(mailpnImportKL.i18n.campaigns) + ': <strong>' + mailpn_esc_html(String(importState.campaignsTotal)) + '</strong></span>';
      html += '</label>';
      html += '</div>';

      $container.html(html);
      updateActionButtonState();
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportKL.i18n.networkError) + '</span>');
    });
  }

  // ── Step 2: Mapping ──

  function fetchListsAndTags() {
    var $container = $('#mailpn-kl-import-mapping-content');
    $container.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>');

    ajaxPost('mailpn_kl_fetch_lists_tags', {}, function(response) {
      if (response.error_key !== '') {
        $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(response.error_content) + '</span>');
        return;
      }

      var html = '';

      if (response.lists && response.lists.length > 0) {
        html += '<h4>' + mailpn_esc_html(mailpnImportKL.i18n.listRoleMapping) + '</h4>';
        html += '<table class="mailpn-import-mapping-table">';
        html += '<thead><tr><th>' + mailpn_esc_html(mailpnImportKL.i18n.klList) + '</th><th>' + mailpn_esc_html(mailpnImportKL.i18n.wpRole) + '</th></tr></thead>';
        html += '<tbody>';

        for (var i = 0; i < response.lists.length; i++) {
          var list = response.lists[i];
          html += '<tr>';
          html += '<td>' + mailpn_esc_html(list.name) + '</td>';
          html += '<td><select class="mailpn-kl-import-list-role" data-list-id="' + mailpn_esc_attr(String(list.id)) + '">';
          html += '<option value="subscriber">' + mailpn_esc_html(mailpnImportKL.i18n.subscriber) + '</option>';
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
        html += '<h4>' + mailpn_esc_html(mailpnImportKL.i18n.tagsFound) + '</h4>';
        html += '<div class="mailpn-import-tags-list">';
        for (var t = 0; t < response.tags.length; t++) {
          html += '<span class="mailpn-import-tag">' + mailpn_esc_html(response.tags[t].tag) + '</span>';
        }
        html += '</div>';
      }

      if (!html) {
        html = '<p>' + mailpn_esc_html(mailpnImportKL.i18n.noMappingNeeded) + '</p>';
      }

      $container.html(html);
    }, function() {
      $container.html('<span class="mailpn-import-error">' + mailpn_esc_html(mailpnImportKL.i18n.networkError) + '</span>');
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
    $('.mailpn-kl-import-list-role').each(function() {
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
    importState.currentCursor = '';
    importState.isImporting = true;

    showStep(3);
    updateProgressUI();

    if (importState.importContacts && importState.contactsTotal > 0) {
      importState.currentType = 'contacts';
      importState.currentCursor = '';
      importBatch();
    } else if (importState.importCampaigns && importState.campaignsTotal > 0) {
      importState.currentType = 'campaigns';
      importState.currentCursor = '';
      importBatch();
    } else {
      importComplete();
    }
  }

  function importBatch() {
    if (!importState.isImporting) return;

    var batchSize = importState.currentType === 'contacts' ? 25 : 10;

    ajaxPost('mailpn_kl_import_batch', {
      import_type: importState.currentType,
      cursor: importState.currentCursor,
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

      importState.currentCursor = response.next_cursor || '';
      updateProgressUI();

      if (response.has_more) {
        importBatch();
      } else if (importState.currentType === 'contacts' && importState.importCampaigns && importState.campaignsTotal > 0) {
        importState.currentType = 'campaigns';
        importState.currentCursor = '';
        importBatch();
      } else {
        importComplete();
      }
    }, function() {
      showRetryButton(mailpnImportKL.i18n.networkError);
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

    $('#mailpn-kl-import-progress-bar').css('width', pct + '%');
    $('#mailpn-kl-import-progress-text').text(pct + '%');

    if (importState.importContacts) {
      $('#mailpn-kl-import-contacts-created').text(importState.contactsCreated);
      $('#mailpn-kl-import-contacts-updated').text(importState.contactsUpdated);
      $('#mailpn-kl-import-contacts-skipped').text(importState.contactsSkipped);
      $('#mailpn-kl-import-contacts-errors').text(importState.contactsErrors);
    }

    if (importState.importCampaigns) {
      $('#mailpn-kl-import-campaigns-created').text(importState.campaignsCreated);
      $('#mailpn-kl-import-campaigns-skipped').text(importState.campaignsSkipped);
      $('#mailpn-kl-import-campaigns-errors').text(importState.campaignsErrors);
    }

    var typeLabel = importState.currentType === 'contacts' ? mailpnImportKL.i18n.importingContacts : mailpnImportKL.i18n.importingCampaigns;
    $('#mailpn-kl-import-current-type').text(typeLabel);
  }

  function showRetryButton(message) {
    var isNonce = isNonceError(message);
    importState.lastNonceError = isNonce;

    if (isNonce) {
      $('#mailpn-kl-import-current-type').html(
        '<span class="mailpn-import-error">' + mailpn_esc_html(message) + '</span>'
      );
      $('#mailpn-kl-import-btn-stop-inline').addClass(hiddenClass);
      $('#mailpn-kl-import-btn-stop').addClass(hiddenClass);
      $('#mailpn-kl-import-btn-retry').removeClass(hiddenClass)
        .html('<span class="material-icons-outlined" style="font-size:16px;vertical-align:middle;">refresh</span> ' + mailpn_esc_html(mailpnImportKL.i18n.reloadPage || 'Reload page'));
      $('#mailpn-kl-import-step-3 .mailpn-waiting').hide();
    } else {
      $('#mailpn-kl-import-current-type').html(
        '<span class="mailpn-import-error">' + mailpn_esc_html(message) + '</span>'
      );
      $('#mailpn-kl-import-btn-stop').addClass(hiddenClass);
      $('#mailpn-kl-import-btn-stop-inline').addClass(hiddenClass);
      $('#mailpn-kl-import-btn-retry').removeClass(hiddenClass);
      $('#mailpn-kl-import-step-3 .mailpn-waiting').hide();
    }
  }

  function stopImport(e) {
    e.preventDefault();
    importState.isImporting = false;
    $('#mailpn-kl-import-btn-stop').addClass(hiddenClass);
    $('#mailpn-kl-import-btn-stop-inline').addClass(hiddenClass);
    $('#mailpn-kl-import-paused-controls').removeClass(hiddenClass);
    $('#mailpn-kl-import-step-3 .mailpn-waiting').hide();
  }

  function resumeImport(e) {
    e.preventDefault();
    importState.isImporting = true;
    $('#mailpn-kl-import-paused-controls').addClass(hiddenClass);
    $('#mailpn-kl-import-btn-stop-inline').removeClass(hiddenClass);
    $('#mailpn-kl-import-step-3 .mailpn-waiting').show();
    importBatch();
  }

  function retryImport(e) {
    e.preventDefault();
    if (importState.lastNonceError) {
      window.location.reload();
      return;
    }
    $('#mailpn-kl-import-btn-retry').addClass(hiddenClass);
    $('#mailpn-kl-import-current-type').text('');
    $('#mailpn-kl-import-step-3 .mailpn-waiting').show();
    importBatch();
  }

  function importComplete() {
    importState.isImporting = false;
    $('#mailpn-kl-import-paused-controls').addClass(hiddenClass);
    $('#mailpn-kl-import-btn-stop-inline').addClass(hiddenClass);
    $('#mailpn-kl-import-step-3 .mailpn-waiting').hide();
    showStep(4);
    renderSummary();
    fetchHistory();
  }

  // ── Step 4: Summary ──

  function renderSummary() {
    var html = '<div class="mailpn-import-summary-cards">';

    if (importState.importContacts) {
      html += '<div class="mailpn-import-summary-card">';
      html += '<h4>' + mailpn_esc_html(mailpnImportKL.i18n.contacts) + '</h4>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.created) + '</span><strong>' + mailpn_esc_html(String(importState.contactsCreated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.updated) + '</span><strong>' + mailpn_esc_html(String(importState.contactsUpdated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.skipped) + '</span><strong>' + mailpn_esc_html(String(importState.contactsSkipped)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.errorsLabel) + '</span><strong>' + mailpn_esc_html(String(importState.contactsErrors)) + '</strong></div>';
      html += '</div>';
    }

    if (importState.importCampaigns) {
      html += '<div class="mailpn-import-summary-card">';
      html += '<h4>' + mailpn_esc_html(mailpnImportKL.i18n.campaigns) + '</h4>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.created) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsCreated)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.skipped) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsSkipped)) + '</strong></div>';
      html += '<div class="mailpn-import-summary-row"><span>' + mailpn_esc_html(mailpnImportKL.i18n.errorsLabel) + '</span><strong>' + mailpn_esc_html(String(importState.campaignsErrors)) + '</strong></div>';
      html += '</div>';
    }

    html += '</div>';
    $('#mailpn-kl-import-summary-final').html(html);
  }

  // ── Done / Reset ──

  function doneImport() {
    $('#mailpn-kl-import-wizard').addClass('mailpn-display-none-soft');
    $('.mailpn-kl-import-new-card').removeClass('mailpn-display-none-soft');
    resetState();
  }

  function resetState() {
    currentStep = 0;
    importState.importContacts = false;
    importState.importCampaigns = false;
    importState.contactsTotal = 0;
    importState.campaignsTotal = 0;
    importState.currentCursor = '';
    importState.isImporting = false;
    importState.enableNotifications = false;
    importState.lastNonceError = false;
    $('#mailpn-kl-import-progress-bar').css('width', '0%');
    $('#mailpn-kl-import-progress-text').text('0%');
  }

  // ── AJAX Helper ──

  function ajaxPost(actionType, params, onSuccess, onError) {
    var data = $.extend({
      action: 'mailpn_ajax',
      mailpn_ajax_type: actionType,
      mailpn_ajax_nonce: mailpnImportKL.nonce
    }, params);

    $.post(mailpnImportKL.ajaxUrl, data, function(raw) {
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
