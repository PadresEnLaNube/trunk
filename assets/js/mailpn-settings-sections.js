/**
 * mailpn – Settings page section behaviours that cannot ride the
 * generic options form: the "Segments & preferences" section
 * editor (its writes go through the MAILPN_Phase2 AJAX endpoints,
 * like the campaign editor's inline segment builder) and the
 * "Notification channels" section test button.
 *
 * The sections are injected lazily by mailpn-settings-lazy.js, so
 * everything here is delegated or initialised on appearance.
 *
 * @package MAILPN
 */
(function () {
  'use strict';

  var cfg = window.mailpnSettingsSections || null;
  if (!cfg || !cfg.ajaxUrl) {
    return;
  }

  function post(data) {
    return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
      .then(function (r) { return r.json(); });
  }

  /* ── Notification channels: send a test to yourself ────────── */

  document.addEventListener('click', function (event) {
    var button = event.target && event.target.closest ? event.target.closest('#mailpn-notifications-send-test') : null;
    if (!button) {
      return;
    }
    var result = document.getElementById('mailpn-notifications-send-test-result');
    button.disabled = true;
    var data = new FormData();
    data.append('action', 'mailpn_notifications_send_test');
    data.append('nonce', cfg.nonces.notificationsTest);
    post(data).then(function (response) {
      button.disabled = false;
      if (result) {
        result.textContent = response && response.success && response.data && response.data.message
          ? response.data.message
          : (cfg.texts.errorText || '');
      }
    }).catch(function () {
      button.disabled = false;
      if (result) {
        result.textContent = cfg.texts.errorText || '';
      }
    });
  });

  /* ── Segments editor ───────────────────────────────────────── */

  var segmentInitDone = false;

  function initSegments() {
    var root = document.getElementById('mailpn-settings-segment');
    if (!root || segmentInitDone) {
      return;
    }
    var container = document.getElementById('mailpn-settings-segment-conditions');
    var template = document.getElementById('mailpn-settings-segment-condition-template');
    var countEl = document.getElementById('mailpn-settings-segment-live-count');
    var editor = document.getElementById('mailpn-settings-segment-editor');
    if (!container || !template || !countEl || !editor) {
      return;
    }
    segmentInitDone = true;

    var idEl = document.getElementById('mailpn-settings-segment-id');
    var nameEl = document.getElementById('mailpn-settings-segment-name');
    var matchEl = document.getElementById('mailpn-settings-segment-match');
    var titleEl = document.getElementById('mailpn-settings-segment-editor-title');
    var saveBtn = document.getElementById('mailpn-settings-segment-save');
    var newBtn = document.getElementById('mailpn-settings-segment-new');
    var messageEl = document.getElementById('mailpn-settings-segment-message');
    var table = document.getElementById('mailpn-settings-segment-table');
    var emptyNote = document.getElementById('mailpn-settings-segment-empty');

    function rows() {
      return Array.prototype.slice.call(container.querySelectorAll('.mailpn-segment-condition'));
    }
    function refreshRow(row) {
      var typeField = row.querySelector('.mailpn-segment-type');
      if (!typeField) {
        return;
      }
      var type = typeField.value;
      Array.prototype.forEach.call(row.querySelectorAll('[data-group]'), function (group) {
        var show = group.getAttribute('data-group').split(' ').indexOf(type) !== -1;
        group.style.display = show ? '' : 'none';
        Array.prototype.forEach.call(group.querySelectorAll('input, select'), function (field) {
          field.disabled = !show;
        });
      });
    }
    function reindex() {
      rows().forEach(function (row, i) {
        Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (field) {
          field.name = field.name.replace(/\[conditions\]\[[^\]]+\]/, '[conditions][' + i + ']');
        });
        refreshRow(row);
      });
    }
    function serialize() {
      var data = new FormData();
      Array.prototype.forEach.call(editor.querySelectorAll('input, select, textarea'), function (field) {
        if (!field.name || field.disabled) {
          return;
        }
        if (field.type === 'checkbox' || field.type === 'radio') {
          if (field.checked) {
            data.append(field.name, field.value);
          }
          return;
        }
        if (field.tagName === 'SELECT' && field.multiple) {
          Array.prototype.forEach.call(field.selectedOptions, function (option) {
            data.append(field.name, option.value);
          });
          return;
        }
        data.append(field.name, field.value);
      });
      return data;
    }
    var timer = null;
    function liveCount() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        reindex();
        var data = serialize();
        data.append('action', 'mailpn_segment_count');
        data.append('nonce', cfg.nonces.segmentCount);
        post(data).then(function (response) {
          if (response && response.success) {
            countEl.textContent = String(response.data.count);
          }
        }).catch(function () {});
      }, 400);
    }
    function resetEditor() {
      idEl.value = '0';
      nameEl.value = '';
      matchEl.value = 'all';
      container.innerHTML = '';
      var node = template.content.firstElementChild.cloneNode(true);
      container.appendChild(node);
      titleEl.textContent = cfg.texts.newSegment;
      saveBtn.textContent = cfg.texts.createSegment;
      newBtn.style.display = 'none';
      messageEl.textContent = '';
      reindex();
      liveCount();
    }
    function upsertRow(data) {
      if (!table) {
        return;
      }
      table.style.display = '';
      if (emptyNote) {
        emptyNote.style.display = 'none';
      }
      var row = table.querySelector('[data-mailpn-segment-row="' + data.id + '"]');
      if (!row) {
        row = document.createElement('tr');
        row.setAttribute('data-mailpn-segment-row', String(data.id));
        row.innerHTML = '<td><strong data-mailpn-segment-title></strong></td>' +
          '<td data-mailpn-segment-summary></td>' +
          '<td data-mailpn-segment-count></td>' +
          '<td><button type="button" class="button-link" data-mailpn-segment-edit="' + data.id + '">' + cfg.texts.edit + '</button>' +
          ' | <button type="button" class="button-link" data-mailpn-segment-delete="' + data.id + '">' + cfg.texts.deleteText + '</button></td>';
        table.querySelector('tbody').appendChild(row);
      }
      row.querySelector('[data-mailpn-segment-title]').textContent = data.title;
      row.querySelector('[data-mailpn-segment-summary]').textContent = data.summary;
      row.querySelector('[data-mailpn-segment-count]').textContent = Number(data.count).toLocaleString();
    }

    document.getElementById('mailpn-settings-segment-add-condition').addEventListener('click', function () {
      var node = template.content.firstElementChild.cloneNode(true);
      container.appendChild(node);
      reindex();
      liveCount();
    });
    container.addEventListener('click', function (event) {
      if (event.target.classList.contains('mailpn-segment-remove')) {
        var row = event.target.closest('.mailpn-segment-condition');
        if (row && rows().length > 1) {
          row.remove();
          reindex();
          liveCount();
        }
      }
    });
    editor.addEventListener('change', liveCount);
    editor.addEventListener('input', liveCount);

    newBtn.addEventListener('click', resetEditor);

    saveBtn.addEventListener('click', function () {
      reindex();
      var data = serialize();
      data.append('action', 'mailpn_segment_save');
      data.append('nonce', cfg.nonces.segmentSave);
      data.append('segment_id', idEl.value || '0');
      messageEl.textContent = '';
      saveBtn.disabled = true;
      post(data).then(function (response) {
        saveBtn.disabled = false;
        if (response && response.success) {
          idEl.value = String(response.data.id);
          titleEl.textContent = cfg.texts.editSegment;
          saveBtn.textContent = cfg.texts.saveSegment;
          newBtn.style.display = '';
          messageEl.textContent = cfg.texts.savedText;
          upsertRow(response.data);
        } else {
          messageEl.textContent = (response && response.data && response.data.error_content) ? response.data.error_content : cfg.texts.errorText;
        }
      }).catch(function () {
        saveBtn.disabled = false;
        messageEl.textContent = cfg.texts.errorText;
      });
    });

    root.addEventListener('click', function (event) {
      var editBtn = event.target.closest ? event.target.closest('[data-mailpn-segment-edit]') : null;
      if (editBtn) {
        var getData = new FormData();
        getData.append('action', 'mailpn_segment_get');
        getData.append('nonce', cfg.nonces.segmentGet);
        getData.append('segment_id', editBtn.getAttribute('data-mailpn-segment-edit'));
        post(getData).then(function (response) {
          if (response && response.success) {
            idEl.value = String(response.data.id);
            nameEl.value = response.data.title;
            matchEl.value = response.data.match;
            container.innerHTML = response.data.rows_html;
            titleEl.textContent = cfg.texts.editSegment;
            saveBtn.textContent = cfg.texts.saveSegment;
            newBtn.style.display = '';
            messageEl.textContent = '';
            reindex();
            liveCount();
            editor.scrollIntoView({ behavior: 'smooth', block: 'start' });
          } else {
            messageEl.textContent = cfg.texts.errorText;
          }
        }).catch(function () {
          messageEl.textContent = cfg.texts.errorText;
        });
        return;
      }
      var deleteBtn = event.target.closest ? event.target.closest('[data-mailpn-segment-delete]') : null;
      if (deleteBtn) {
        if (!window.confirm(cfg.texts.confirmDelete)) {
          return;
        }
        var segmentId = deleteBtn.getAttribute('data-mailpn-segment-delete');
        var delData = new FormData();
        delData.append('action', 'mailpn_segment_delete');
        delData.append('nonce', cfg.nonces.segmentDelete);
        delData.append('segment_id', segmentId);
        post(delData).then(function (response) {
          if (response && response.success) {
            var row = table ? table.querySelector('[data-mailpn-segment-row="' + segmentId + '"]') : null;
            if (row) {
              row.remove();
            }
            if (table && !table.querySelector('[data-mailpn-segment-row]')) {
              table.style.display = 'none';
              if (emptyNote) {
                emptyNote.style.display = '';
              }
            }
            if (idEl.value === String(segmentId)) {
              resetEditor();
            }
            messageEl.textContent = cfg.texts.deletedText;
          } else {
            messageEl.textContent = cfg.texts.errorText;
          }
        }).catch(function () {
          messageEl.textContent = cfg.texts.errorText;
        });
      }
    });

    reindex();
    liveCount();
  }

  if (document.getElementById('mailpn-settings-segment')) {
    initSegments();
  } else if (window.MutationObserver) {
    var observer = new MutationObserver(function () {
      if (document.getElementById('mailpn-settings-segment')) {
        initSegments();
        if (segmentInitDone) {
          observer.disconnect();
        }
      }
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }
})();
