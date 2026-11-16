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

  $(document).ready(function() {
    if (window.MAILPN_Tooltips) { MAILPN_Tooltips.init(); }

    if ($('.mailpn-select').length && $.fn.MAILPN_Selector) {
      $('.mailpn-select').each(function(index) {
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
    }

    if ($.trumbowyg && typeof mailpn_trumbowyg !== 'undefined' && $('.mailpn-wysiwyg').length) {
      $.trumbowyg.svgPath = mailpn_trumbowyg.path;
      $('.mailpn-wysiwyg').each(function(index, element) {
        $(this).trumbowyg();
      });
    }
  });
})(jQuery);
