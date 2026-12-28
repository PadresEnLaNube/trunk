/**
 * PN suite onboarding engine (shared pattern, generated from the BasePN seed).
 *
 * Step navigation with per-admin progress saved on the server, resume
 * where the admin stopped, skip/finish semantics, and one-click
 * install/activate for the rest of the suite in the final step.
 * Closing the popup only dismisses the view; progress is kept.
 */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  ready(function () {
    var cfgObj = window['mailpnTutorial'] || {};
    var cfg = cfgObj.onboarding || cfgObj.tutorial || null;
    var AJAXURL = cfgObj.ajaxUrl || (cfg && cfg.ajaxUrl) || '';
    var NONCE = cfgObj.nonce || cfgObj.adminNonce || (cfg && cfg.nonce) || '';
    var root = document.querySelector('[data-mailpn-onboarding]');
    if (!root) {
      return;
    }
    var shell = 'popup' === 'shell';
    var popups = window['MAILPN_Popups'] || null;

    function openPopup() {
      if (shell) {
        root.hidden = false;
        var ov = document.querySelector('[data-mailpn-ob-overlay]');
        if (ov) { ov.hidden = false; }
        return;
      }
      if (popups && root.id) {
        popups.open(root.id);
      } else {
        root.classList.remove('mailpn-display-none-soft');
        root.classList.add('mailpn-popup-active');
        root.style.display = '';
        var overlay = document.querySelector('.mailpn-popup-overlay');
        if (overlay) {
          overlay.classList.remove('mailpn-display-none-soft');
          overlay.classList.add('mailpn-popup-overlay-active');
          overlay.style.display = '';
        }
      }
    }

    function closePopup() {
      if (shell) {
        root.hidden = true;
        var ov = document.querySelector('[data-mailpn-ob-overlay]');
        if (ov) { ov.hidden = true; }
        return;
      }
      if (popups) {
        popups.close();
      } else {
        root.classList.remove('mailpn-popup-active');
        root.classList.add('mailpn-display-none-soft');
        root.style.display = 'none';
        var overlay = document.querySelector('.mailpn-popup-overlay');
        if (overlay) {
          overlay.classList.remove('mailpn-popup-overlay-active');
          overlay.classList.add('mailpn-display-none-soft');
          overlay.style.display = 'none';
        }
      }
    }

    function post(fields) {
      if (!cfg || !AJAXURL) {
        return Promise.resolve(null);
      }
      var data = new FormData();
      if (cfg.mode === 'direct') {
        data.append('action', fields.action);
        data.append('_ajax_nonce', NONCE);
      } else {
        data.append('action', cfg.action);
        data.append(cfg.typeKey, fields.type);
        data.append(cfg.nonceKey, NONCE);
      }
      Object.keys(fields.data || {}).forEach(function (key) {
        var value = fields.data[key];
        if (value && typeof value === 'object') {
          Object.keys(value).forEach(function (sub) {
            data.append(key + '[' + sub + ']', value[sub]);
          });
        } else {
          data.append(key, value);
        }
      });
      return fetch(AJAXURL, { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .catch(function () { return null; });
    }

    function saveState(status, step) {
      if (!cfg) {
        return;
      }
      // A replayed, already-decided tour does not overwrite its state
      // just by being browsed; only explicit Skip/Finish change it.
      if ((cfg.status === 'completed' || cfg.status === 'skipped') && status === 'in_progress') {
        return;
      }
      cfg.status = status;
      if (cfg.mode === 'direct') {
        post({ action: cfg.actions.state, data: { status: status, step: step } });
      } else {
        post({ type: cfg.types.state, data: { status: status, step: step } });
      }
    }

    var steps = root.querySelectorAll('[data-mailpn-ob-step]');
    var prev = root.querySelector('[data-mailpn-ob-prev]');
    var next = root.querySelector('[data-mailpn-ob-next]');
    var done = root.querySelector('[data-mailpn-ob-done]');
    var skip = root.querySelector('[data-mailpn-ob-skip]');
    var current = 0;

    function showStep(index) {
      current = Math.max(0, Math.min(index, steps.length - 1));
      steps.forEach(function (step, i) {
        step.hidden = i !== current;
      });
      var progress = root.querySelector('[data-mailpn-ob-progress]');
      var progressFill = root.querySelector('[data-mailpn-ob-progress-fill]');
      if (progress && progressFill && steps.length) {
        progress.setAttribute('aria-valuenow', String(current + 1));
        progressFill.style.width = ((current + 1) / steps.length * 100) + '%';
      }
      if (prev) { prev.hidden = current === 0; }
      if (next) { next.hidden = current === steps.length - 1; }
      if (done) { done.hidden = current !== steps.length - 1; }
      if (skip) { skip.hidden = current === steps.length - 1; }
    }

    function openAt(index) {
      showStep(index);
      openPopup();
    }

    document.querySelectorAll('[data-mailpn-open-onboarding], [data-mailpn-open-tutorial]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openAt(cfg && cfg.status === 'in_progress' ? cfg.initialStep || 0 : 0);
      });
    });
    // The standalone suite popup (seed pattern) reuses the same list.
    document.querySelectorAll('[data-mailpn-open-suite]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var suite = document.querySelector('[data-mailpn-suite-popup]');
        if (!suite) { return; }
        if (popups && suite.id) {
          popups.open(suite.id);
        } else {
          suite.classList.remove('mailpn-display-none-soft');
          suite.classList.add('mailpn-popup-active');
          suite.style.display = '';
        }
      });
    });

    var closeBtn = root.querySelector('[data-mailpn-ob-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', closePopup);
    }
    var overlayEl = document.querySelector('[data-mailpn-ob-overlay]');
    if (overlayEl) {
      overlayEl.addEventListener('click', closePopup);
    }

    /* ------------- Step configuration: save before moving on ------------- */

    function stepValues(index) {
      var box = root.querySelector('[data-mailpn-ob-fields="' + index + '"]');
      if (!box) {
        return null;
      }
      var values = {};
      box.querySelectorAll('[data-mailpn-ob-field]').forEach(function (input) {
        var key = input.getAttribute('data-mailpn-ob-field');
        var type = input.getAttribute('data-mailpn-ob-field-type');
        values[key] = type === 'toggle' ? (input.checked ? 'on' : '') : input.value;
      });
      return values;
    }

    function setConfigError(index, message) {
      var box = root.querySelector('[data-mailpn-ob-fields="' + index + '"]');
      var error = box ? box.querySelector('[data-mailpn-ob-config-error]') : null;
      if (!error) {
        return;
      }
      error.textContent = message || '';
      error.hidden = !message;
    }

    function saveStepConfig(index) {
      var values = stepValues(index);
      if (!values || !cfg) {
        return Promise.resolve(true);
      }
      setConfigError(index, '');
      var request;
      if (cfg.mode === 'direct') {
        request = post({ action: cfg.actions.config, data: { step: index, values: values } });
      } else {
        request = post({ type: cfg.types.config, data: { step: index, values: values } });
      }
      return request.then(function (res) {
        if (!res || res.error_key) {
          setConfigError(index, (cfg.i18n && cfg.i18n.savingError) || 'Your changes could not be saved. Check your connection and try again.');
          return false;
        }
        return true;
      });
    }

    if (next) {
      next.addEventListener('click', function () {
        if (next.disabled) {
          return;
        }
        next.disabled = true;
        saveStepConfig(current).then(function (ok) {
          next.disabled = false;
          if (!ok) {
            return;
          }
          showStep(current + 1);
          saveState('in_progress', current);
        });
      });
    }
    if (prev) {
      prev.addEventListener('click', function () {
        showStep(current - 1);
        saveState('in_progress', current);
      });
    }
    if (skip) {
      skip.addEventListener('click', function () {
        saveState('skipped', current);
        closePopup();
      });
    }
    if (done) {
      done.addEventListener('click', function () {
        if (done.disabled) {
          return;
        }
        done.disabled = true;
        saveStepConfig(current).then(function (ok) {
          done.disabled = false;
          if (!ok) {
            return;
          }
          saveState('completed', current);
          closePopup();
        });
      });
    }

    /* ---------------- Suite step: install / activate ---------------- */

    function rowFor(slug) {
      return root.parentElement.querySelector('[data-mailpn-ob-row][data-slug="' + slug + '"]') ||
        document.querySelector('[data-mailpn-ob-row][data-slug="' + slug + '"]');
    }

    function setRowError(row, message) {
      var error = row.querySelector('[data-mailpn-ob-error]');
      if (!error) { return; }
      if (message) {
        error.textContent = message;
        error.hidden = false;
      } else {
        error.textContent = '';
        error.hidden = true;
      }
    }

    function setRowStatus(row, status) {
      row.setAttribute('data-status', status);
      var badge = row.querySelector('[data-mailpn-ob-badge]');
      var action = row.querySelector('[data-mailpn-ob-action]');
      var i18n = (cfg && cfg.i18n) || {};
      if (badge) {
        badge.textContent = status === 'active' ? (i18n.active || 'Active') : (i18n.installed || 'Installed');
        badge.className = badge.className.replace(/mailpn-onboarding-badge-(active|installed|available)/, 'mailpn-onboarding-badge-' + status);
      }
      if (action && status === 'active') {
        action.innerHTML = '<span class="mailpn-onboarding-done"><i class="material-icons-outlined">check_circle</i></span>';
      }
    }

    function callSuite(kind, slug) {
      if (!cfg) {
        return Promise.resolve(null);
      }
      if (cfg.mode === 'direct') {
        return post({ action: cfg.actions[kind], data: { slug: slug } });
      }
      return post({ type: cfg.types[kind], data: { slug: slug } });
    }

    function busy(btn, busyText) {
      btn.disabled = true;
      btn.setAttribute('data-ob-label', btn.textContent);
      btn.innerHTML = '<span class="mailpn-onboarding-spinner"></span> ' + busyText;
    }

    function unbusy(btn) {
      btn.disabled = false;
      var label = btn.getAttribute('data-ob-label');
      if (label) { btn.textContent = label; }
    }

    document.querySelectorAll('[data-mailpn-ob-install]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var slug = btn.getAttribute('data-mailpn-ob-install');
        var row = btn.closest('[data-mailpn-ob-row]');
        var i18n = (cfg && cfg.i18n) || {};
        setRowError(row, '');
        busy(btn, i18n.installing || 'Installing…');
        callSuite('install', slug).then(function (res) {
          if (!res || res.error_key) {
            unbusy(btn);
            setRowError(row, (res && res.error_content) || i18n.error || 'Something went wrong.');
            return;
          }
          // Installed: chain activation so one click completes the job.
          btn.textContent = i18n.activating || 'Activating…';
          callSuite('activate', slug).then(function (res2) {
            if (!res2 || res2.error_key) {
              unbusy(btn);
              setRowStatus(row, 'installed');
              setRowError(row, (res2 && res2.error_content) || i18n.error || 'Something went wrong.');
              var action = row.querySelector('[data-mailpn-ob-action]');
              if (action) {
                action.innerHTML = '';
                var act = document.createElement('button');
                act.type = 'button';
                act.className = btn.className;
                act.textContent = 'Activate';
                act.setAttribute('data-mailpn-ob-activate', slug);
                action.appendChild(act);
                bindActivate(act);
              }
              return;
            }
            setRowStatus(row, 'active');
          });
        });
      });
    });

    function bindActivate(btn) {
      btn.addEventListener('click', function () {
        var slug = btn.getAttribute('data-mailpn-ob-activate');
        var row = btn.closest('[data-mailpn-ob-row]');
        var i18n = (cfg && cfg.i18n) || {};
        setRowError(row, '');
        busy(btn, i18n.activating || 'Activating…');
        callSuite('activate', slug).then(function (res) {
          if (!res || res.error_key) {
            unbusy(btn);
            setRowError(row, (res && res.error_content) || i18n.error || 'Something went wrong.');
            return;
          }
          setRowStatus(row, 'active');
        });
      });
    }
    document.querySelectorAll('[data-mailpn-ob-activate]').forEach(bindActivate);

    /* ---------------- Auto-open & resume ---------------- */

    showStep(cfg && cfg.status === 'in_progress' ? cfg.initialStep || 0 : 0);
    if (cfg && cfg.autoOpen) {
      openPopup();
    }
  });
})();

/* ---------- Setup hub: Quick Setup card wiring ---------- */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  ready(function () {
    var card = document.querySelector('[data-mailpn-quick-setup]');
    if (!card) {
      return;
    }
    var cfgObj = window['mailpnTutorialHub'] || window['mailpnTutorial'] || {};
    var hub = cfgObj.hub || null;
    var AJAXURL = cfgObj.ajaxUrl || '';
    var NONCE = cfgObj.nonce || cfgObj.adminNonce || '';
    if (!hub || !AJAXURL) {
      return;
    }
    var i18n = hub.i18n || {};

    function post(kind, data) {
      var fd = new FormData();
      if (hub.mode === 'direct') {
        fd.append('action', hub.actions[kind]);
        fd.append('_ajax_nonce', NONCE);
      } else {
        fd.append('action', hub.action);
        fd.append(hub.typeKey, hub.types[kind]);
        fd.append(hub.nonceKey, NONCE);
      }
      Object.keys(data || {}).forEach(function (key) {
        fd.append(key, data[key]);
      });
      return fetch(AJAXURL, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .catch(function () { return null; });
    }

    function notice(message) {
      var box = card.querySelector('[data-mailpn-qs-notice]');
      if (!box) {
        return;
      }
      box.textContent = message || '';
      box.hidden = !message;
    }

    document.addEventListener('click', function (e) {
      var header = e.target.closest ? e.target.closest('[data-pn-hub-toggle]') : null;
      if (!header) { return; }
      var block = header.parentElement;
      var body = block ? block.querySelector('[class*="config-block-body"]') : null;
      if (!body) { return; }
      var open = window.getComputedStyle(body).display !== 'none';
      body.style.display = open ? 'none' : '';
      header.setAttribute('aria-expanded', open ? 'false' : 'true');
    });

    var applyBtn = card.querySelector('[data-mailpn-qs-apply]');
    if (applyBtn) {
      applyBtn.addEventListener('click', function () {
        if (applyBtn.disabled) {
          return;
        }
        applyBtn.disabled = true;
        notice(i18n.working || 'Applying recommended settings…');
        post('autoConfigure', {}).then(function (res) {
          if (!res || res.error_key) {
            applyBtn.disabled = false;
            notice((res && res.error_content) || i18n.error || 'Auto-configure failed. No settings were changed; please try again.');
            return;
          }
          notice(i18n.done || 'Quick Setup complete: recommended settings applied and saved.');
          // The settings form on screen still holds pre-auto-configure
          // values; reload so blocks, card and form all show reality.
          setTimeout(function () { window.location.reload(); }, 1200);
        });
      });
    }

    var dismissBtn = card.querySelector('[data-mailpn-qs-dismiss]');
    if (dismissBtn) {
      dismissBtn.addEventListener('click', function () {
        dismissBtn.disabled = true;
        post('dismiss', {}).then(function (res) {
          if (!res || res.error_key) {
            dismissBtn.disabled = false;
            return;
          }
          card.style.display = 'none';
        });
      });
    }
  });
})();

/* ---------- Rating block (settings screen, once per admin) ---------- */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  ready(function () {
    var block = document.querySelector('[data-mailpn-rating]');
    if (!block) {
      return;
    }
    var cfgObj = window['mailpnTutorialHub'] || window['mailpnTutorial'] || {};
    var hub = cfgObj.hub || null;
    var AJAXURL = cfgObj.ajaxUrl || '';
    var NONCE = cfgObj.nonce || cfgObj.adminNonce || '';
    if (!hub || !AJAXURL) {
      return;
    }
    var i18n = hub.i18n || {};

    function post(kind, data) {
      var fd = new FormData();
      if (hub.mode === 'direct') {
        fd.append('action', hub.actions[kind]);
        fd.append('_ajax_nonce', NONCE);
      } else {
        fd.append('action', hub.action);
        fd.append(hub.typeKey, hub.types[kind]);
        fd.append(hub.nonceKey, NONCE);
      }
      Object.keys(data || {}).forEach(function (key) {
        fd.append(key, data[key]);
      });
      return fetch(AJAXURL, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .catch(function () { return null; });
    }

    var stars = Array.prototype.slice.call(block.querySelectorAll('.mailpn-rating-star'));
    var feedback = block.querySelector('[data-mailpn-rating-feedback]');
    var textarea = block.querySelector('.mailpn-rating-textarea');
    var sendBtn = block.querySelector('[data-mailpn-rating-send]');
    var notice = block.querySelector('[data-mailpn-rating-notice]');
    var errorBox = block.querySelector('[data-mailpn-rating-error]');
    var selected = 0;
    var busy = false;

    function paint() {
      stars.forEach(function (btn, idx) {
        var on = idx < selected;
        btn.setAttribute('aria-checked', selected > 0 && idx === selected - 1 ? 'true' : 'false');
        btn.classList.toggle('mailpn-rating-star-on', on);
        var icon = btn.querySelector('.material-icons-outlined');
        if (icon) {
          icon.textContent = on ? 'star' : 'star_border';
        }
      });
    }

    function showError(message) {
      if (!errorBox) {
        return;
      }
      errorBox.textContent = message || '';
      errorBox.hidden = !message;
    }

    function showNotice(message) {
      if (!notice) {
        return;
      }
      notice.textContent = message || '';
      notice.hidden = !message;
    }

    function finish() {
      showError('');
      showNotice(i18n.ratingThanks || 'Thank you! Your rating has been recorded.');
      setTimeout(function () {
        block.style.display = 'none';
      }, 1600);
    }

    function preview(value, focus) {
      selected = value;
      stars.forEach(function (btn, idx) {
        btn.tabIndex = idx === value - 1 ? 0 : -1;
      });
      paint();
      if (focus) {
        stars[value - 1].focus();
      }
    }

    function choose(value) {
      if (busy) {
        return;
      }
      preview(value, false);
      showError('');
      if (value === 5) {
        busy = true;
        post('rating', { rating_stars: '5' }).then(function (res) {
          busy = false;
          if (!res || res.error_key) {
            showError((res && res.error_content) || i18n.ratingError || 'Something went wrong. Please try again.');
            return;
          }
          if (res.reviews_url) {
            window.open(res.reviews_url, '_blank', 'noopener');
          }
          finish();
        });
      } else if (feedback) {
        feedback.hidden = false;
        if (textarea) {
          textarea.focus();
        }
      }
    }

    stars.forEach(function (btn, idx) {
      btn.addEventListener('click', function () {
        choose(idx + 1);
      });
      btn.addEventListener('keydown', function (e) {
        var value = null;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
          value = selected >= 5 ? 1 : selected + 1;
        } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
          value = selected <= 1 ? 5 : selected - 1;
        } else if (e.key === 'Home') {
          value = 1;
        } else if (e.key === 'End') {
          value = 5;
        }
        if (value !== null) {
          e.preventDefault();
          preview(value, true);
        }
      });
    });

    if (sendBtn) {
      sendBtn.addEventListener('click', function () {
        if (busy || selected < 1 || selected > 4) {
          return;
        }
        busy = true;
        sendBtn.disabled = true;
        showError('');
        showNotice(i18n.ratingSending || 'Sending your feedback...');
        post('rating', {
          rating_stars: String(selected),
          rating_comment: textarea ? textarea.value : ''
        }).then(function (res) {
          busy = false;
          sendBtn.disabled = false;
          if (!res || res.error_key) {
            showNotice('');
            showError((res && res.error_content) || i18n.ratingError || 'Something went wrong. Please try again.');
            return;
          }
          finish();
        });
      });
    }
  });
})();
