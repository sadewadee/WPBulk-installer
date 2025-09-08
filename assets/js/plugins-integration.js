/**
 * WPBulk Installer - Plugins Page Integration JavaScript
 * Handles modal interactions and AJAX calls for plugins page integration
 *
 * @package WPBulk
 */

(function($) {
    'use strict';

    // Global variables
    let selectedPreset = null;
    let isInstalling = false;

    /**
     * Initialize plugins integration
     */
    function init() {
        bindEvents();
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Open modal trigger
        $(document).on('click', '#wpbulk-open-modal', function(e) {
            e.preventDefault();
            openModal();
        });

        // Close modal
        $(document).on('click', '.wpbulk-modal-close, #wpbulk-modal-cancel', function(e) {
            e.preventDefault();
            closeModal();
        });

        // Close modal on backdrop click
        $(document).on('click', '.wpbulk-modal', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Preset selection
        $(document).on('click', '.wpbulk-modal-preset-card', function() {
            selectPreset($(this));
        });

        // Install button
        $(document).on('click', '#wpbulk-modal-install', function(e) {
            e.preventDefault();
            if (selectedPreset && !isInstalling) {
                installSelectedPreset();
            }
        });

        // Close progress modal
        $(document).on('click', '#wpbulk-modal-close-progress', function(e) {
            e.preventDefault();
            closeProgressModal();
        });

        // Dismiss notice
        $(document).on('click', '.wpbulk-plugins-notice .notice-dismiss', function() {
            // Optional: Save dismissal state
        });

        // Keyboard navigation
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeProgressModal();
            }
        });
    }

    /**
     * Open the main modal
     */
    function openModal() {
        const $modal = $('#wpbulk-plugins-modal');
        const $content = $('#wpbulk-modal-content');

        // Show modal
        $modal.fadeIn(300);

        // Load presets
        loadPresets($content);

        // Focus management
        $modal.find('.wpbulk-modal-close').focus();
    }

    /**
     * Close the main modal
     */
    function closeModal() {
        $('#wpbulk-plugins-modal').fadeOut(300);
        selectedPreset = null;
        $('#wpbulk-modal-install').prop('disabled', true);
    }

    /**
     * Load presets via AJAX
     */
    function loadPresets($container) {
        $container.html('<div class="wpbulk-loading">' + wpbulk_plugins.strings.loading + '</div>');

        $.ajax({
            url: wpbulk_plugins.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbulk_get_presets_modal',
                nonce: wpbulk_plugins.nonce
            },
            success: function(response) {
                if (response.success) {
                    $container.html(response.data.html);
                } else {
                    showError($container, response.data.message || wpbulk_plugins.strings.error);
                }
            },
            error: function() {
                showError($container, wpbulk_plugins.strings.error);
            }
        });
    }

    /**
     * Select a preset
     */
    function selectPreset($card) {
        // Remove previous selection
        $('.wpbulk-modal-preset-card').removeClass('selected');

        // Select current card
        $card.addClass('selected');

        // Store selected preset
        selectedPreset = $card.data('preset-id');

        // Enable install button
        $('#wpbulk-modal-install').prop('disabled', false);

        // Update button text
        const pluginCount = $card.find('.wpbulk-preset-plugin-count').text();
        $('#wpbulk-modal-install').text(wpbulk_plugins.strings.install_selected + ' (' + pluginCount + ')');
    }

    /**
     * Install selected preset
     */
    function installSelectedPreset() {
        if (!selectedPreset || isInstalling) {
            return;
        }

        isInstalling = true;

        // Get activation preference
        const activateAfter = $('#wpbulk-activate-after-install').is(':checked');

        // Close main modal and show progress modal
        closeModal();
        showProgressModal();

        // Start installation
        $.ajax({
            url: wpbulk_plugins.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbulk_install_from_modal',
                preset_id: selectedPreset,
                activate_after: activateAfter,
                nonce: wpbulk_plugins.nonce
            },
            success: function(response) {
                if (response.success) {
                    handleInstallationSuccess(response.data);
                } else {
                    handleInstallationError(response.data.message || wpbulk_plugins.strings.error);
                }
            },
            error: function() {
                handleInstallationError(wpbulk_plugins.strings.error);
            },
            complete: function() {
                isInstalling = false;
            }
        });
    }

    /**
     * Show progress modal
     */
    function showProgressModal() {
        const $modal = $('#wpbulk-progress-modal');
        $modal.fadeIn(300);

        // Reset progress
        $('#wpbulk-modal-progress-fill').css('width', '0%');
        $('#wpbulk-modal-progress-text').text(wpbulk_plugins.strings.installing);
        $('#wpbulk-modal-progress-log').empty();
        $('#wpbulk-modal-close-progress').hide();
    }

    /**
     * Close progress modal
     */
    function closeProgressModal() {
        $('#wpbulk-progress-modal').fadeOut(300);
    }

    /**
     * Handle installation success
     */
    function handleInstallationSuccess(data) {
        // Update progress to 100%
        $('#wpbulk-modal-progress-fill').css('width', '100%');
        $('#wpbulk-modal-progress-text').text(wpbulk_plugins.strings.success);

        // Show results in log
        if (data.summary) {
            const summary = data.summary;
            let logHtml = '<div class="wpbulk-log-entry success">';
            logHtml += 'Installation completed: ' + summary.installed + ' installed, ';
            logHtml += summary.activated + ' activated, ' + summary.errors + ' errors';
            logHtml += '</div>';

            $('#wpbulk-modal-progress-log').html(logHtml);
        }

        // Show close button
        $('#wpbulk-modal-close-progress').show().focus();

        // Auto-close after delay
        setTimeout(function() {
            if ($('#wpbulk-progress-modal').is(':visible')) {
                closeProgressModal();
                // Refresh page to show newly installed plugins
                window.location.reload();
            }
        }, 3000);
    }

    /**
     * Handle installation error
     */
    function handleInstallationError(message) {
        $('#wpbulk-modal-progress-text').text(wpbulk_plugins.strings.error);

        const logHtml = '<div class="wpbulk-log-entry error">' + message + '</div>';
        $('#wpbulk-modal-progress-log').html(logHtml);

        // Show close button
        $('#wpbulk-modal-close-progress').show().focus();
    }

    /**
     * Show error message
     */
    function showError($container, message) {
        const errorHtml = '<div class="wpbulk-error">' +
            '<p><strong>' + wpbulk_plugins.strings.error + '</strong></p>' +
            '<p>' + message + '</p>' +
            '</div>';
        $container.html(errorHtml);
    }

    /**
     * Update progress (for streaming responses)
     */
    function updateProgress(data) {
        if (data.progress) {
            $('#wpbulk-modal-progress-fill').css('width', data.progress + '%');
        }

        if (data.slug && data.status) {
            const statusClass = data.status === 'error' ? 'error' : 'success';
            const logEntry = '<div class="wpbulk-log-entry ' + statusClass + '">' +
                data.slug + ': ' + (data.message || data.status) +
                '</div>';
            $('#wpbulk-modal-progress-log').append(logEntry);

            // Scroll to bottom
            const $log = $('#wpbulk-modal-progress-log');
            $log.scrollTop($log[0].scrollHeight);
        }
    }

    /**
     * Accessibility improvements
     */
    function enhanceAccessibility() {
        // Add ARIA labels
        $('.wpbulk-modal').attr('role', 'dialog').attr('aria-modal', 'true');
        $('.wpbulk-modal-preset-card').attr('role', 'button').attr('tabindex', '0');

        // Keyboard navigation for preset cards
        $(document).on('keydown', '.wpbulk-modal-preset-card', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                selectPreset($(this));
            }
        });
    }

    // Initialize when document is ready
    $(document).ready(function() {
        init();
        enhanceAccessibility();
    });

})(jQuery);