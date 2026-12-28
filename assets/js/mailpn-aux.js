/**
 * Escape HTML special characters to prevent XSS.
 */
function mailpn_esc_html(str) {
    if (typeof str !== 'string') str = String(str);
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}

function mailpn_esc_attr(str) {
    if (typeof str !== 'string') str = String(str);
    return str.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

(function($) {
	'use strict';

  var mailpnSelectorInitRunning = false;

  // Initialize the plugin's own selector component on every
  // select.mailpn-select inside the given root. Safe to call again:
  // the selector plugin skips elements it already enhanced.
  window.mailpn_init_selectors = function(root) {
    if (!$.fn.MAILPN_Selector || mailpnSelectorInitRunning) {
      return;
    }
    var $targets;
    if (root) {
      var $root = $(root);
      $targets = $root.is('select.mailpn-select') ? $root : $();
      $targets = $targets.add($root.find('select.mailpn-select'));
    } else {
      $targets = $('select.mailpn-select');
    }
    if (!$targets.length) {
      return;
    }
    mailpnSelectorInitRunning = true;
    $targets.each(function(index) {
      if ($(this).attr('multiple') == 'true') {
        // For a multiple select
        $(this).MAILPN_Selector({
          multiple: true,
          searchable: true,
          placeholder: typeof mailpn_i18n !== 'undefined' ? mailpn_i18n.select_options : '',
        });
      } else {
        // For a single select
        $(this).MAILPN_Selector();
      }
    });
    mailpnSelectorInitRunning = false;
  };

  $(document).ready(function() {
    if (window.MAILPN_Tooltips) { MAILPN_Tooltips.init(); }

    window.mailpn_init_selectors();

    // Content loaded later (lazy settings sections, popups, cloned
    // rows) brings new selects with it: enhance them on arrival.
    if (window.MutationObserver && document.body) {
      var mailpnSelectorObserver = new MutationObserver(function(mutations) {
        for (var i = 0; i < mutations.length; i++) {
          for (var j = 0; j < mutations[i].addedNodes.length; j++) {
            var node = mutations[i].addedNodes[j];
            if (node.nodeType === 1) {
              window.mailpn_init_selectors(node);
            }
          }
        }
      });
      mailpnSelectorObserver.observe(document.body, { childList: true, subtree: true });
    }

    if ($.trumbowyg && typeof mailpn_trumbowyg !== 'undefined' && $('.mailpn-wysiwyg').length) {
      $.trumbowyg.svgPath = mailpn_trumbowyg.path;
      $('.mailpn-wysiwyg').each(function(index, element) {
        $(this).trumbowyg();
      });
    }
  });
})(jQuery);
