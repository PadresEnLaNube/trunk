(function($) {
    'use strict';

    // Corporate colors configured in the plugin settings, localized by
    // PHP (mailpn_statistics_ajax.colors); the fallbacks are the same
    // defaults the settings fields ship with.
    function mailpnStatsColors() {
        var fallback = { main: '#86b3ac', alt: '#6a9a94', blue: '#86b3ac', green: '#86b3ac' };
        var configured = (typeof mailpn_statistics_ajax !== 'undefined' && mailpn_statistics_ajax.colors) || {};
        var colors = {};
        Object.keys(fallback).forEach(function(key) {
            colors[key] = /^#[0-9a-fA-F]{6}$/.test(configured[key] || '') ? configured[key] : fallback[key];
        });
        return colors;
    }

    function mailpnHexToRgba(hex, alpha) {
        var r = parseInt(hex.substring(1, 3), 16);
        var g = parseInt(hex.substring(3, 5), 16);
        var b = parseInt(hex.substring(5, 7), 16);
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
    }

    function mailpnEscapeHtml(text) {
        return String(text).replace(/[&<>"']/g, function(ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    // Wrap a long URL into lines of at most ~34 chars, breaking on
    // slashes where possible, so a chart axis can show the full URL
    // across several lines instead of a truncated label.
    function mailpnWrapUrl(url) {
        var parts = String(url).split(/(?<=[/&?=_-])/);
        var lines = [];
        var line = '';
        parts.forEach(function(part) {
            while (part.length > 34) {
                if (line) { lines.push(line); line = ''; }
                lines.push(part.substring(0, 34));
                part = part.substring(34);
            }
            if ((line + part).length > 34) { lines.push(line); line = part; }
            else { line += part; }
        });
        if (line) { lines.push(line); }
        return lines;
    }

    window.MAILPN_Statistics = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $(document).on('click', '#mailpn-statistics-button', function(e) {
                e.preventDefault();
                MAILPN_Statistics.loadStatistics();
            });
        },

        loadStatistics: function() {
            
            // Check if MAILPN_Popups is available
            if (typeof MAILPN_Popups === 'undefined') {
                console.error('MAILPN_Statistics: MAILPN_Popups is not defined');
                return;
            }
            
            // Get current filters from URL
            var urlParams = new URLSearchParams(window.location.search);
            var filters = {
                recipient_filter: urlParams.get('mailpn_recipient_filter') || '',
                type_filter: urlParams.get('mailpn_type_filter') || '',
                template_filter: urlParams.get('mailpn_template_filter') || ''
            };

            // Show popup with loading state
            MAILPN_Popups.open('mailpn-statistics-popup');

            // Make AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'mailpn_get_statistics',
                    nonce: mailpn_statistics_ajax.nonce,
                    recipient_filter: filters.recipient_filter,
                    type_filter: filters.type_filter,
                    template_filter: filters.template_filter
                },
                success: function(response) {
                    if (response.success) {
                        MAILPN_Statistics.renderStatistics(response.data);
                    } else {
                        MAILPN_Statistics.showError('Error loading statistics');
                    }
                },
                error: function() {
                    MAILPN_Statistics.showError('Error loading statistics');
                }
            });
        },

        renderStatistics: function(data) {
            var colors = mailpnStatsColors();
            var content = $('#mailpn-statistics-content');
            
            // Create statistics HTML
            var html = '<div class="mailpn-statistics-grid">';
            
            // Summary cards
            html += '<div class="mailpn-statistics-summary">';
            html += '<div class="mailpn-stat-card">';
            html += '<div class="mailpn-stat-card-icon" style="background:' + colors.main + '"><i class="material-icons-outlined">email</i></div>';
            html += '<div class="mailpn-stat-card-content">';
            html += '<div class="mailpn-stat-card-number" style="color:' + colors.main + '">' + data.total_emails + '</div>';
            html += '<div class="mailpn-stat-card-label">' + mailpn_statistics_ajax.i18n.total_emails + '</div>';
            html += '</div></div>';
            
            html += '<div class="mailpn-stat-card">';
            html += '<div class="mailpn-stat-card-icon" style="background:' + colors.main + '"><i class="material-icons-outlined">visibility</i></div>';
            html += '<div class="mailpn-stat-card-content">';
            html += '<div class="mailpn-stat-card-number" style="color:' + colors.main + '">' + data.opened_emails + '</div>';
            html += '<div class="mailpn-stat-card-label">' + mailpn_statistics_ajax.i18n.opened_emails + '</div>';
            html += '</div></div>';
            
            html += '<div class="mailpn-stat-card">';
            html += '<div class="mailpn-stat-card-icon" style="background:' + colors.main + '"><i class="material-icons-outlined">trending_up</i></div>';
            html += '<div class="mailpn-stat-card-content">';
            html += '<div class="mailpn-stat-card-number" style="color:' + colors.main + '">' + data.open_rate + '%</div>';
            html += '<div class="mailpn-stat-card-label">' + mailpn_statistics_ajax.i18n.open_rate + '</div>';
            html += '</div></div>';
            
            html += '<div class="mailpn-stat-card">';
            html += '<div class="mailpn-stat-card-icon" style="background:' + colors.main + '"><i class="material-icons-outlined">link</i></div>';
            html += '<div class="mailpn-stat-card-content">';
            html += '<div class="mailpn-stat-card-number" style="color:' + colors.main + '">' + data.total_clicks + '</div>';
            html += '<div class="mailpn-stat-card-label">' + mailpn_statistics_ajax.i18n.total_clicks + '</div>';
            html += '</div></div>';
            html += '</div>';
            
            // Charts section
            html += '<div class="mailpn-statistics-charts">';
            
            // Sent vs Opened chart
            if (Object.keys(data.sent_by_date).length > 0) {
                html += '<div class="mailpn-chart-container">';
                html += '<h4>' + mailpn_statistics_ajax.i18n.sent_vs_opened + '</h4>';
                html += '<canvas id="mailpn-sent-opened-chart" width="400" height="200"></canvas>';
                html += '</div>';
            }
            
            // Clicks by URL chart
            if (Object.keys(data.clicks_by_url).length > 0) {
                html += '<div class="mailpn-chart-container">';
                html += '<h4>' + mailpn_statistics_ajax.i18n.clicks_by_url + '</h4>';
                html += '<canvas id="mailpn-clicks-chart" width="400" height="200"></canvas>';
                html += '</div>';
            }
            
            html += '</div>';
            
            // Clicks table
            if (Object.keys(data.clicks_by_url).length > 0) {
                html += '<div class="mailpn-clicks-table">';
                html += '<h4>' + mailpn_statistics_ajax.i18n.clicks_details + '</h4>';
                html += '<table class="widefat">';
                html += '<thead><tr><th>' + mailpn_statistics_ajax.i18n.url + '</th><th>' + mailpn_statistics_ajax.i18n.clicks + '</th></tr></thead>';
                html += '<tbody>';
                
                var sortedUrls = Object.keys(data.clicks_by_url).sort(function(a, b) {
                    return data.clicks_by_url[b] - data.clicks_by_url[a];
                });
                
                sortedUrls.forEach(function(url) {
                    html += '<tr>';
                    html += '<td class="mailpn-click-url">' + mailpnEscapeHtml(url) + '</td>';
                    html += '<td>' + data.clicks_by_url[url] + '</td>';
                    html += '</tr>';
                });
                
                html += '</tbody></table>';
                html += '</div>';
            }
            
            html += '</div>';
            
            content.html(html);
            
            // Render charts
            this.renderCharts(data);
        },

        renderCharts: function(data) {
            var colors = mailpnStatsColors();
            // Sent vs Opened chart
            if (document.getElementById('mailpn-sent-opened-chart')) {
                var sentOpenedCtx = document.getElementById('mailpn-sent-opened-chart').getContext('2d');
                
                var sentData = [];
                var openedData = [];
                var labels = [];
                
                // Combine sent and opened dates
                var allDates = new Set([
                    ...Object.keys(data.sent_by_date),
                    ...Object.keys(data.opened_by_date)
                ]);
                
                allDates.forEach(function(date) {
                    labels.push(date);
                    sentData.push(data.sent_by_date[date] || 0);
                    openedData.push(data.opened_by_date[date] || 0);
                });
                
                new Chart(sentOpenedCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: mailpn_statistics_ajax.i18n.sent_emails,
                            data: sentData,
                            borderColor: colors.blue,
                            backgroundColor: mailpnHexToRgba(colors.blue, 0.1),
                            tension: 0.1
                        }, {
                            label: mailpn_statistics_ajax.i18n.opened_emails,
                            data: openedData,
                            borderColor: colors.green,
                            backgroundColor: mailpnHexToRgba(colors.green, 0.1),
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            }
            
            // Clicks by URL chart
            if (document.getElementById('mailpn-clicks-chart')) {
                var clicksCtx = document.getElementById('mailpn-clicks-chart').getContext('2d');
                
                var urls = Object.keys(data.clicks_by_url);
                var clickCounts = urls.map(function(url) {
                    return data.clicks_by_url[url];
                });

                // Full URLs as labels: the axis wraps them across lines
                // and the tooltip always carries the complete URL.
                new Chart(clicksCtx, {
                    type: 'bar',
                    data: {
                        labels: urls,
                        datasets: [{
                            label: mailpn_statistics_ajax.i18n.clicks,
                            data: clickCounts,
                            backgroundColor: colors.main,
                            borderColor: colors.alt,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            x: {
                                ticks: {
                                    autoSkip: false,
                                    maxRotation: 0,
                                    callback: function(value) {
                                        return mailpnWrapUrl(urls[value]);
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        },
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    title: function(items) {
                                        return items.length ? urls[items[0].dataIndex] : '';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        },

        showError: function(message) {
            var content = $('#mailpn-statistics-content');
            content.html('<div class="mailpn-error">' + message + '</div>');
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        MAILPN_Statistics.init();
    });

})(jQuery);
