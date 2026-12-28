/**
 * MAILPN Notifications JavaScript
 * Handles notification interactions and AJAX calls
 */

jQuery(document).ready(function($) {
	'use strict';

    // Keep the read/unread state pill in sync with the notification:
    // same icon and label the server renders, so the state stays
    // readable at a glance after any mark action.
    function setNotificationState($notification, isRead) {
        $notification
            .removeClass('mailpn-notification-unread mailpn-notification-read')
            .addClass(isRead ? 'mailpn-notification-read' : 'mailpn-notification-unread');

        var $state = $notification.find('.mailpn-notification-state');
        if ($state.length) {
            $state
                .removeClass('mailpn-notification-state-unread mailpn-notification-state-read')
                .addClass(isRead ? 'mailpn-notification-state-read' : 'mailpn-notification-state-unread');
            $state.find('i').text(isRead ? 'mark_email_read' : 'mark_email_unread');
            $state.find('.mailpn-notification-state-text').text(isRead ? mailpn_notifications_ajax.read_text : mailpn_notifications_ajax.unread_text);
        }
    }

    function markUnreadButtonHTML(notificationId) {
        return '<div class="mailpn-tooltip"><button type="button" class="mailpn-notification-icon-btn mark-unread" data-notification-id="' + notificationId + '" aria-label="' + mailpn_notifications_ajax.mark_unread_text + '" title="' + mailpn_notifications_ajax.mark_unread_text + '"><i class="material-icons-outlined">mark_email_unread</i></button><span class="mailpn-tooltiptext">' + mailpn_notifications_ajax.mark_unread_text + '</span></div>';
    }

    function markReadButtonHTML(notificationId) {
        return '<div class="mailpn-tooltip"><button type="button" class="mailpn-notification-icon-btn mark-read" data-notification-id="' + notificationId + '" aria-label="' + mailpn_notifications_ajax.mark_read_text + '" title="' + mailpn_notifications_ajax.mark_read_text + '"><i class="material-icons-outlined">mark_email_read</i></button><span class="mailpn-tooltiptext">' + mailpn_notifications_ajax.mark_read_text + '</span></div>';
    }

    // Reveal the rest of a long body inline (delegated for dynamic content)
    $(document).on('click', '.mailpn-notification-more-btn', function() {
        var $button = $(this);
        var $notification = $button.closest('.mailpn-notification');
        var $moreText = $notification.find('.mailpn-notification-more-text');
        var expanded = $button.attr('aria-expanded') === 'true';

        if (expanded) {
            $moreText.prop('hidden', true);
            $button.attr('aria-expanded', 'false').text(mailpn_notifications_ajax.see_more_text);
        } else {
            $moreText.prop('hidden', false);
            $button.attr('aria-expanded', 'true').text(mailpn_notifications_ajax.see_less_text);
        }
    });

    // Mark single notification as read (delegated for dynamic content)
    $(document).on('click', '.mailpn-notification-icon-btn.mark-read', function() {
        var notificationId = $(this).data('notification-id');
        var $notification = $('.mailpn-notification[data-notification-id="' + notificationId + '"]');
        var $button = $(this);

        $.ajax({
            url: mailpn_notifications_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mailpn_mark_notification_read',
                notification_id: notificationId,
                nonce: mailpn_notifications_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    setNotificationState($notification, true);
                    $button.closest('.mailpn-tooltip').replaceWith(markUnreadButtonHTML(notificationId));
                }
            }
        });
    });

    // Mark single notification as unread (delegated for dynamic content)
    $(document).on('click', '.mailpn-notification-icon-btn.mark-unread', function() {
        var notificationId = $(this).data('notification-id');
        var $notification = $('.mailpn-notification[data-notification-id="' + notificationId + '"]');
        var $button = $(this);

        $.ajax({
            url: mailpn_notifications_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mailpn_mark_notification_unread',
                notification_id: notificationId,
                nonce: mailpn_notifications_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    setNotificationState($notification, false);
                    $button.closest('.mailpn-tooltip').replaceWith(markReadButtonHTML(notificationId));
                }
            }
        });
    });

    // Mark all notifications as read (delegated for dynamic content)
    $(document).on('click', '.mailpn-notification-icon-btn.mark-all-read', function() {
        var userId = $(this).data('user-id');
        var $button = $(this);
        var originalHTML = $button.html();

        $button.html('<div class="mailpn-waiting"><div class="mailpn-loader-circle-waiting"><div></div><div></div><div></div><div></div></div></div>').prop('disabled', true);

        $.ajax({
            url: mailpn_notifications_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'mailpn_mark_all_notifications_read',
                user_id: userId,
                nonce: mailpn_notifications_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('.mailpn-notification-unread').each(function() {
                        setNotificationState($(this), true);
                    });
                    $('.mailpn-notification-icon-btn.mark-read').each(function() {
                        var notificationId = $(this).data('notification-id');
                        $(this).closest('.mailpn-tooltip').replaceWith(markUnreadButtonHTML(notificationId));
                    });
                }
                $button.html(originalHTML).prop('disabled', false);
            },
            error: function() {
                $button.html(originalHTML).prop('disabled', false);
            }
        });
    });
});
