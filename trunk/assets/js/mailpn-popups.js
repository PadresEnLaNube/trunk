(function($) {
    'use strict';
  
    var mailpnReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var mailpnFocusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    window.MAILPN_Popups = {
      open: function(popup, options = {}) {
        var popupElement = typeof popup === 'string' ? $('#' + popup) : popup;

        if (!popupElement.length) {
          console.error('MAILPN_Popups: Popup element not found');
          return;
        }

        // Remember the element that had focus so it can be restored on close
        popupElement.data('mailpnReturnFocus', document.activeElement);

        if (typeof options.beforeShow === 'function') {
          options.beforeShow();
        }

        // Show overlay
        if (!$('.mailpn-popup-overlay').length) {
          $('body').append('<div class="mailpn-popup-overlay"></div>');
        }

        // Show the popup
        if (mailpnReducedMotion) {
          popupElement.addClass('mailpn-popup-active').show();
          $('.mailpn-popup-overlay').show();
        } else {
          popupElement.addClass('mailpn-popup-active').fadeIn('fast');
          $('.mailpn-popup-overlay').fadeIn('fast');
        }
        document.body.classList.add('mailpn-popup-open');

        // Move focus inside the dialog
        var focusables = popupElement.find(mailpnFocusableSelector).filter(':visible');
        if (focusables.length) {
          focusables.first().focus();
        } else {
          var content = popupElement.find('.mailpn-popup-content').first();
          content.attr('tabindex', '-1').focus();
        }
  
        // Add close button if not present
        if (!popupElement.find('.mailpn-popup-close, .mailpn-popup-close-wrapper').length) {
          var closeButton = $('<button type="button" class="mailpn-popup-close-wrapper" aria-label="Close"><i class="material-icons-outlined" aria-hidden="true">close</i></button>');
          closeButton.on('click', function() {
            MAILPN_Popups.close();
          });
          popupElement.find('.mailpn-popup-content').append(closeButton);
        }
  
        // Store and call callbacks if provided
        if (options.beforeShow) {
          popupElement.data('beforeShow', options.beforeShow);
        }
        if (options.afterClose) {
          popupElement.data('afterClose', options.afterClose);
        }
      },
  
      close: function() {
        // Capture the element to return focus to before hiding
        var returnFocus = null;
        $('.mailpn-popup').each(function() {
          var stored = $(this).data('mailpnReturnFocus');
          if (stored) {
            returnFocus = stored;
            $(this).removeData('mailpnReturnFocus');
          }
        });

        // Hide all popups
        if (mailpnReducedMotion) {
          $('.mailpn-popup').hide();
          $('.mailpn-popup-overlay').hide();
        } else {
          $('.mailpn-popup').fadeOut('fast');
          $('.mailpn-popup-overlay').fadeOut('fast');
        }
        document.body.classList.remove('mailpn-popup-open');

        // Return focus to the element that opened the popup
        if (returnFocus && document.contains(returnFocus)) {
          returnFocus.focus();
        }
  
        // Call afterClose callback if exists
        $('.mailpn-popup').each(function() {
          const afterClose = $(this).data('afterClose');
          if (typeof afterClose === 'function') {
            afterClose();
            $(this).removeData('afterClose');
          }
        });
      },

      showSuccessPopup: function(message) {
        var popupId = 'mailpn-success-popup';
        var popupHtml = '<div id="' + popupId + '" class="mailpn-popup mailpn-success-popup" role="dialog" aria-modal="true" aria-labelledby="' + popupId + '-title">' +
          '<div class="mailpn-popup-content">' +
            '<div class="mailpn-popup-header">' +
              '<h3 id="' + popupId + '-title">Success</h3>' +
            '</div>' +
            '<div class="mailpn-popup-body">' +
              '<p>' + mailpn_esc_html(message) + '</p>' +
            '</div>' +
            '<div class="mailpn-popup-footer">' +
              '<button type="button" class="mailpn-popup-close" aria-label="Close">Close</button>' +
            '</div>' +
          '</div>' +
        '</div>';

        // Remove existing popup if any
        $('#' + popupId).remove();

        // Add popup to body
        $('body').append(popupHtml);

        // Open popup
        this.open(popupId);

        // Auto close after 3 seconds
        setTimeout(function() {
          MAILPN_Popups.close();
        }, 3000);
      },

      showErrorPopup: function(message) {
        var popupId = 'mailpn-error-popup';
        var popupHtml = '<div id="' + popupId + '" class="mailpn-popup mailpn-error-popup" role="dialog" aria-modal="true" aria-labelledby="' + popupId + '-title">' +
          '<div class="mailpn-popup-content">' +
            '<div class="mailpn-popup-header">' +
              '<h3 id="' + popupId + '-title">Error</h3>' +
            '</div>' +
            '<div class="mailpn-popup-body">' +
              '<p>' + mailpn_esc_html(message) + '</p>' +
            '</div>' +
            '<div class="mailpn-popup-footer">' +
              '<button type="button" class="mailpn-popup-close" aria-label="Close">Close</button>' +
            '</div>' +
          '</div>' +
        '</div>';

        // Remove existing popup if any
        $('#' + popupId).remove();

        // Add popup to body
        $('body').append(popupHtml);

        // Open popup
        this.open(popupId);

        // Auto close after 5 seconds for errors
        setTimeout(function() {
          MAILPN_Popups.close();
        }, 5000);
      }
    };
  
    // Initialize popup functionality
    $(document).ready(function() {
      // Close popup when clicking overlay
      $(document).on('click', '.mailpn-popup-overlay', function(e) {
        MAILPN_Popups.close();
      });
  
      // Close popup when pressing ESC key
      $(document).on('keyup', function(e) {
        if (e.keyCode === 27) { // ESC key
          MAILPN_Popups.close();
        }
      });

      // Focus trap: keep Tab navigation inside the topmost open popup
      $(document).on('keydown', function(e) {
        if (e.key !== 'Tab') {
          return;
        }
        var openPopups = $('.mailpn-popup').filter(':visible');
        if (!openPopups.length) {
          return;
        }
        var popupElement = openPopups.last();
        var focusables = popupElement.find(mailpnFocusableSelector).filter(':visible');
        if (!focusables.length) {
          e.preventDefault();
          return;
        }
        var first = focusables.first()[0];
        var last = focusables.last()[0];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        } else if (!popupElement[0].contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      });
  
      // Close popup when clicking close button
      $(document).on('click', '.mailpn-popup-close, .mailpn-popup-close-wrapper', function(e) {
        e.preventDefault();
        MAILPN_Popups.close();
      });
    });
  })(jQuery); 