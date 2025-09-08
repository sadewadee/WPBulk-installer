/**
 * WPBulk Installer - Admin JavaScript
 * Handles UI interactions and AJAX requests
 *
 * @package WPBulk
 */

(function($) {
    'use strict';

    // Global variables
    let currentInstallation = null;
    let validationResults = [];
    let selectedPreset = null;

    /**
     * Initialize the admin interface
     */
    function init() {
        bindEvents();
        initializePresets();
        setupFormValidation();
        initializeTabs();
    }

    // Initialize tab navigation
    function initializeTabs() {
        const tabLinks = document.querySelectorAll('.wpbulk-tab');
        const tabContents = document.querySelectorAll('.wpbulk-tab-content');

        // Get active tab from URL hash or default to first tab
        let activeTab = window.location.hash.substring(1) || 'installer';

        // Show active tab
        showTab(activeTab);

        // Add click handlers for tab links
        tabLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tabId = this.getAttribute('href').substring(1);
                showTab(tabId);
                window.location.hash = tabId;
            });
        });
    }

    // Show specific tab
    function showTab(tabId) {
        const tabLinks = document.querySelectorAll('.wpbulk-tab');
        const tabContents = document.querySelectorAll('.wpbulk-tab-content');

        // Remove active class from all tabs
        tabLinks.forEach(function(link) {
            link.classList.remove('wpbulk-tab-active');
        });

        // Hide all tab contents
        tabContents.forEach(function(content) {
            content.classList.remove('active');
        });

        // Show active tab content
        const activeContent = document.getElementById('wpbulk-tab-' + tabId);
        const activeLink = document.querySelector('a[href="#' + tabId + '"]');

        if (activeContent) {
            activeContent.classList.add('active');
        }

        if (activeLink) {
            activeLink.classList.add('wpbulk-tab-active');
        }
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Preset selection
        $(document).on('click', '.wpbulk-preset-card', handlePresetSelection);
        $(document).on('click', '.wpbulk-use-preset', handleUsePreset);

        // Form actions
        $('#wpbulk-validate').on('click', handleValidatePlugins);
        $('#wpbulk-install-form').on('submit', handleInstallPlugins);
    $('#wpbulk-plugins').on('input', handleTextareaChange);
    // Normalize on paste and blur to 1 slug per line
    $('#wpbulk-plugins').on('paste', normalizeTextareaOnEvent);
    $('#wpbulk-plugins').on('blur', normalizeTextareaOnEvent);

        // Progress monitoring
        $(document).on('wpbulk:progress', handleProgressUpdate);
        $(document).on('wpbulk:complete', handleInstallationComplete);
        $(document).on('wpbulk:error', handleInstallationError);

        // Preset management buttons
        $(document).on('click', '.wpbulk-install-preset', handleInstallPreset);
        $(document).on('click', '.wpbulk-edit-preset', handleEditPreset);
        $(document).on('click', '.wpbulk-delete-preset', handleDeletePreset);
        $(document).on('click', '.wpbulk-export-preset', handleExportPreset);
        $(document).on('click', '.wpbulk-duplicate-preset', handleDuplicatePreset);

        // Create and import preset buttons
        $(document).on('click', '#wpbulk-create-preset', handleCreatePreset);
        $(document).on('click', '#wpbulk-import-preset', handleImportPreset);

        // Settings form
        $(document).on('submit', '#wpbulk-settings-form', handleSettingsSubmit);
        $(document).on('click', '#wpbulk-clear-cache', handleClearCache);

        // Plugin list toggle in preset cards
        $(document).on('click', '.wpbulk-preset-plugins-toggle', handlePluginListToggle);
    }

    /**
     * Initialize preset functionality
     */
    function initializePresets() {
        $('.wpbulk-preset-card').each(function() {
            const $card = $(this);
            const presetId = $card.data('preset-id');

            // Add accessibility attributes
            $card.attr({
                'role': 'button',
                'tabindex': '0',
                'aria-label': wpbulkAjax.strings.select_preset + ': ' + $card.find('h3').text()
            });

            // Keyboard navigation
            $card.on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    $(this).click();
                }
            });
        });
    }

    /**
     * Setup form validation
     */
    function setupFormValidation() {
        const $textarea = $('#wpbulk-plugins');
        const $validateBtn = $('#wpbulk-validate');
        const $installBtn = $('#wpbulk-install');

        // Real-time validation feedback
        $textarea.on('input', function() {
            const value = $(this).val().trim();
            const hasContent = value.length > 0;

            $validateBtn.prop('disabled', !hasContent);

            if (!hasContent) {
                $installBtn.prop('disabled', true);
                hideValidationResults();
            }
        });
    }

    /**
     * Handle preset card selection
     */
    function handlePresetSelection(e) {
        e.preventDefault();

        const $card = $(this);
        const presetId = $card.data('preset-id');

        // Remove previous selection
        $('.wpbulk-preset-card').removeClass('selected');

        // Select current card
        $card.addClass('selected');
        selectedPreset = presetId;

        // Update aria-selected
        $('.wpbulk-preset-card').attr('aria-selected', 'false');
        $card.attr('aria-selected', 'true');

        showNotification(wpbulkAjax.strings.preset_selected, 'info');
    }

    /**
     * Handle use preset button click
     */
    function handleUsePreset(e) {
        e.preventDefault();
        e.stopPropagation();

        const $card = $(this).closest('.wpbulk-preset-card');
        const presetId = $card.data('preset-id');

        // Get preset plugins
        const plugins = [];
        $card.find('.wpbulk-preset-plugins li').each(function() {
            plugins.push($(this).text().trim());
        });

        if (plugins.length === 0) {
            showNotification(wpbulkAjax.strings.no_plugins_in_preset, 'error');
            return;
        }

        // Populate textarea
        $('#wpbulk-plugins').val(plugins.join('\n')).trigger('input');

        // Scroll to form
        $('html, body').animate({
            scrollTop: $('#wpbulk-install-form').offset().top - 50
        }, 500);

        showNotification(wpbulkAjax.strings.preset_loaded, 'success');
    }

    /**
     * Handle textarea content change
     */
    function handleTextareaChange() {
        const $textarea = $(this);
        const content = $textarea.val();
        const lines = content.split('\n').filter(line => line.trim().length > 0);

        // Update counter if exists
        updatePluginCounter(lines.length);

        // Reset validation state
        validationResults = [];
        $('#wpbulk-install').prop('disabled', true);
        hideValidationResults();
    }

    // Normalize textarea content to one slug per line
    function normalizeTextareaOnEvent(e) {
        const $textarea = $('#wpbulk-plugins');
        // Delay to allow paste to complete
        setTimeout(() => {
            const raw = $textarea.val();
            if (!raw) return;

            // Replace commas and semicolons and multiple spaces with newline
            let normalized = raw
                .replace(/[;,]+/g, '\n')
                .replace(/\s+/g, ' ')
                .replace(/\s*\n\s*/g, '\n')
                .trim();

            // Split, trim, filter empties, lowercase, dedupe
            const seen = new Set();
            const lines = normalized
                .split(/\n|\s/) // allow space separated too
                .map(s => s.trim().toLowerCase())
                .filter(s => s.length > 0 && !seen.has(s) && (seen.add(s) || true));

            const finalText = lines.join('\n');
            if ($textarea.val() !== finalText) {
                $textarea.val(finalText).trigger('input');
            }
        }, 0);
    }

    /**
     * Handle plugin validation
     */
    function handleValidatePlugins(e) {
        e.preventDefault();

        const $button = $(this);
        const $textarea = $('#wpbulk-plugins');
        const plugins = $textarea.val().trim();

        if (!plugins) {
            showNotification(wpbulkAjax.strings.no_plugins_specified, 'error');
            return;
        }

        // Show loading state
        $button.prop('disabled', true).text(wpbulkAjax.strings.validating);
        showValidationResults();
        $('#wpbulk-validation-content').html('<div class="wpbulk-loading">' + wpbulkAjax.strings.validating + '</div>');

        // AJAX request
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_validate_plugins',
                nonce: wpbulkAjax.nonce,
                plugins: plugins
            },
            success: function(response) {
                if (response.success) {
                    validationResults = response.data;
                    displayValidationResults(validationResults);

                    // Enable install button if there are valid plugins
                    const validPlugins = validationResults.filter(item => item.status === 'valid');
                    $('#wpbulk-install').prop('disabled', validPlugins.length === 0);
                } else {
                    showNotification(response.data || wpbulkAjax.strings.validation_error, 'error');
                }
            },
            error: function() {
                showNotification(wpbulkAjax.strings.ajax_error, 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text(wpbulkAjax.strings.validate_plugins);
            }
        });
    }

    /**
     * Handle plugin installation
     */
    function handleInstallPlugins(e) {
        e.preventDefault();

        if (currentInstallation) {
            showNotification(wpbulkAjax.strings.installation_in_progress, 'warning');
            return;
        }

        const $form = $(this);
        const plugins = $('#wpbulk-plugins').val().trim();
        const activatePlugins = $('#wpbulk-activate').is(':checked');

        if (!plugins) {
            showNotification(wpbulkAjax.strings.no_plugins_specified, 'error');
            return;
        }

        // Confirmation dialog
        if (!confirm(wpbulkAjax.strings.confirm_install)) {
            return;
        }

        // Start installation
        startInstallation(plugins, activatePlugins);
    }

    /**
     * Start the installation process
     */
    function startInstallation(plugins, activatePlugins) {
        // Show progress section
        showProgressSection();

        // Disable form
        $('#wpbulk-install-form input, #wpbulk-install-form button, #wpbulk-install-form textarea').prop('disabled', true);

        // Initialize progress
        updateProgress(0, wpbulkAjax.strings.starting_installation);

        // Start AJAX installation
        currentInstallation = {
            plugins: plugins.split('\n').filter(p => p.trim().length > 0),
            activatePlugins: activatePlugins,
            currentIndex: 0,
            results: []
        };

        processNextPlugin();
    }

    /**
     * Process the next plugin in the queue
     */
    function processNextPlugin() {
        if (!currentInstallation) return;

        const { plugins, currentIndex, activatePlugins } = currentInstallation;

        if (currentIndex >= plugins.length) {
            completeInstallation();
            return;
        }

        const plugin = plugins[currentIndex].trim();
        const progress = Math.round((currentIndex / plugins.length) * 100);

        updateProgress(progress, wpbulkAjax.strings.installing + ': ' + plugin);

        // AJAX request for single plugin
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_install_plugin',
                nonce: wpbulkAjax.nonce,
                plugin: plugin,
                activate: activatePlugins
            },
            success: function(response) {
                const result = {
                    plugin: plugin,
                    success: response.success,
                    message: response.data || (response.success ? wpbulkAjax.strings.installed_successfully : wpbulkAjax.strings.installation_failed)
                };

                currentInstallation.results.push(result);
                logProgress(plugin, result.success, result.message);

                // Move to next plugin
                currentInstallation.currentIndex++;
                setTimeout(processNextPlugin, 500); // Small delay between installations
            },
            error: function() {
                const result = {
                    plugin: plugin,
                    success: false,
                    message: wpbulkAjax.strings.ajax_error
                };

                currentInstallation.results.push(result);
                logProgress(plugin, false, result.message);

                // Move to next plugin even on error
                currentInstallation.currentIndex++;
                setTimeout(processNextPlugin, 500);
            }
        });
    }

    /**
     * Complete the installation process
     */
    function completeInstallation() {
        if (!currentInstallation) return;

        updateProgress(100, wpbulkAjax.strings.installation_complete);

        // Show results
        displayInstallationResults(currentInstallation.results);

        // Re-enable form
        $('#wpbulk-install-form input, #wpbulk-install-form button, #wpbulk-install-form textarea').prop('disabled', false);

        // Clear current installation
        currentInstallation = null;

        // Show completion notification
        showNotification(wpbulkAjax.strings.installation_complete, 'success');
    }

    /**
     * Display validation results
     */
    function displayValidationResults(results) {
        const $container = $('#wpbulk-validation-content');
        let html = '';

        results.forEach(function(item) {
            const statusClass = item.status;
            const iconClass = getStatusIconClass(item.status);

            html += `
                <div class="wpbulk-validation-item ${statusClass}">
                    <span class="wpbulk-validation-icon ${iconClass}"></span>
                    <div class="wpbulk-validation-details">
                        <strong>${escapeHtml(item.slug)}</strong>
                        <span class="wpbulk-validation-message">${escapeHtml(item.message)}</span>
                    </div>
                </div>
            `;
        });

        $container.html(html);

        // Show summary
        const summary = getValidationSummary(results);
        const summaryHtml = `
            <div class="wpbulk-validation-summary">
                <p><strong>${wpbulkAjax.strings.validation_summary}:</strong></p>
                <ul>
                    <li class="valid">${summary.valid} ${wpbulkAjax.strings.ready_to_install}</li>
                    <li class="installed">${summary.installed} ${wpbulkAjax.strings.already_installed}</li>
                    <li class="invalid">${summary.invalid} ${wpbulkAjax.strings.invalid_or_not_found}</li>
                </ul>
            </div>
        `;

        $container.prepend(summaryHtml);
    }

    /**
     * Display installation results
     */
    function displayInstallationResults(results) {
        const $section = $('#wpbulk-results');
        const $content = $('#wpbulk-results-content');

        // Calculate statistics
        const stats = {
            total: results.length,
            successful: results.filter(r => r.success).length,
            failed: results.filter(r => !r.success).length
        };

        // Create summary
        const summaryHtml = `
            <div class="wpbulk-result-summary">
                <div class="wpbulk-result-stat">
                    <div class="number">${stats.total}</div>
                    <div class="label">${wpbulkAjax.strings.total_plugins}</div>
                </div>
                <div class="wpbulk-result-stat">
                    <div class="number">${stats.successful}</div>
                    <div class="label">${wpbulkAjax.strings.successful}</div>
                </div>
                <div class="wpbulk-result-stat">
                    <div class="number">${stats.failed}</div>
                    <div class="label">${wpbulkAjax.strings.failed}</div>
                </div>
            </div>
        `;

        // Create detailed results
        let detailsHtml = '<div class="wpbulk-result-details">';
        results.forEach(function(result) {
            const statusClass = result.success ? 'success' : 'error';
            const icon = result.success ? '✓' : '✗';

            detailsHtml += `
                <div class="wpbulk-result-item ${statusClass}">
                    <span class="wpbulk-result-icon">${icon}</span>
                    <div class="wpbulk-result-info">
                        <strong>${escapeHtml(result.plugin)}</strong>
                        <span class="wpbulk-result-message">${escapeHtml(result.message)}</span>
                    </div>
                </div>
            `;
        });
        detailsHtml += '</div>';

        $content.html(summaryHtml + detailsHtml);
        $section.show();

        // Scroll to results
        $('html, body').animate({
            scrollTop: $section.offset().top - 50
        }, 500);
    }

    /**
     * Update progress bar and text
     */
    function updateProgress(percentage, message) {
        $('#wpbulk-progress-fill').css('width', percentage + '%');
        $('#wpbulk-progress-text').text(message);
    }

    /**
     * Log progress message
     */
    function logProgress(plugin, success, message) {
        const $log = $('#wpbulk-progress-log');
        const timestamp = new Date().toLocaleTimeString();
        const status = success ? 'SUCCESS' : 'ERROR';
        const statusClass = success ? 'success' : 'error';

        const logEntry = `
            <div class="wpbulk-log-entry ${statusClass}">
                [${timestamp}] ${status}: ${escapeHtml(plugin)} - ${escapeHtml(message)}
            </div>
        `;

        $log.append(logEntry);
        $log.scrollTop($log[0].scrollHeight);
    }

    /**
     * Show/hide sections
     */
    function showValidationResults() {
        $('#wpbulk-validation-results').show();
    }

    function hideValidationResults() {
        $('#wpbulk-validation-results').hide();
    }

    function showProgressSection() {
        $('#wpbulk-progress').show();
        $('#wpbulk-progress-log').empty();
    }

    /**
     * Show notification
     */
    function showNotification(message, type = 'info') {
        // Remove existing notifications
        $('.wpbulk-notification').remove();

        const $notification = $(`
            <div class="wpbulk-notification wpbulk-notification-${type}">
                <span class="wpbulk-notification-message">${escapeHtml(message)}</span>
                <button type="button" class="wpbulk-notification-close">&times;</button>
            </div>
        `);

        $('body').append($notification);

        // Auto-hide after 5 seconds
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);

        // Manual close
        $notification.find('.wpbulk-notification-close').on('click', function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        });
    }

    /**
     * Utility functions
     */
    function getStatusIconClass(status) {
        const iconMap = {
            'valid': 'valid',
            'invalid': 'invalid',
            'installed': 'installed',
            'not_found': 'not_found'
        };
        return iconMap[status] || 'invalid';
    }

    function getValidationSummary(results) {
        return {
            valid: results.filter(r => r.status === 'valid').length,
            installed: results.filter(r => r.status === 'installed').length,
            invalid: results.filter(r => r.status === 'invalid' || r.status === 'not_found').length
        };
    }

    function updatePluginCounter(count) {
        let $counter = $('.wpbulk-plugin-counter');
        if ($counter.length === 0) {
            $counter = $('<div class="wpbulk-plugin-counter"></div>');
            $('#wpbulk-plugins').after($counter);
        }
        $counter.text(count + ' ' + (count === 1 ? wpbulkAjax.strings.plugin : wpbulkAjax.strings.plugins));
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Handle progress updates from server
     */
    function handleProgressUpdate(e, data) {
        if (data.percentage !== undefined) {
            updateProgress(data.percentage, data.message || '');
        }
        if (data.log) {
            logProgress(data.plugin || '', data.success || false, data.log);
        }
    }

    /**
     * Handle installation completion
     */
    function handleInstallationComplete(e, data) {
        completeInstallation();
    }

    /**
     * Handle installation errors
     */
    function handleInstallationError(e, data) {
        showNotification(data.message || wpbulkAjax.strings.installation_error, 'error');

        // Re-enable form
        $('#wpbulk-install-form input, #wpbulk-install-form button, #wpbulk-install-form textarea').prop('disabled', false);
        currentInstallation = null;
    }

    // Preset management handlers
    function handleInstallPreset(e) {
        e.preventDefault();
        const presetId = $(this).data('preset-id');
        const $container = $(this).closest('.wpbulk-preset-card, .wpbulk-preset-item');
        const presetName = $container.find('.wpbulk-preset-name').text();

        if (confirm('Install all plugins from preset "' + presetName + '"?')) {
            installPresetPlugins(presetId);
        }
    }

    function handleEditPreset(e) {
        e.preventDefault();
        const presetId = $(this).data('preset-id');
        openEditPresetModal(presetId);
    }

    function handleDeletePreset(e) {
        e.preventDefault();
        const presetId = $(this).data('preset-id');
        const $container = $(this).closest('.wpbulk-preset-card, .wpbulk-preset-item');
        const presetName = $container.find('.wpbulk-preset-name').text();

        if (confirm('Are you sure you want to delete preset "' + presetName + '"? This action cannot be undone.')) {
            deletePreset(presetId);
        }
    }

    function handleExportPreset(e) {
        e.preventDefault();
        const presetId = $(this).data('preset-id');
        exportPreset(presetId);
    }

    function handleDuplicatePreset(e) {
        e.preventDefault();
        const presetId = $(this).data('preset-id');
        const $container = $(this).closest('.wpbulk-preset-card, .wpbulk-preset-item');
        const presetName = $container.find('.wpbulk-preset-name').text();

        duplicatePreset(presetId, presetName + ' (Copy)');
    }

    function handleCreatePreset(e) {
        e.preventDefault();
        openCreatePresetModal();
    }

    function handleImportPreset(e) {
        e.preventDefault();
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = '.json';
        input.onchange = function(event) {
            const file = event.target.files[0];
            if (file) {
                importPreset(file);
            }
        };
        input.click();
    }

    function handleSettingsSubmit(e) {
        e.preventDefault();
        const formData = new FormData(this);

        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_save_settings',
                nonce: wpbulkAjax.nonce,
                settings: Object.fromEntries(formData)
            },
            success: function(response) {
                if (response.success) {
                    showNotice('Settings saved successfully!', 'success');
                } else {
                    showNotice('Error saving settings: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error saving settings. Please try again.', 'error');
            }
        });
    }

    function handleClearCache(e) {
        e.preventDefault();

        if (confirm('Are you sure you want to clear the plugin cache?')) {
            $.ajax({
                url: wpbulkAjax.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpbulk_clear_cache',
                    nonce: wpbulkAjax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        showNotice('Cache cleared successfully!', 'success');
                    } else {
                        showNotice('Error clearing cache: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showNotice('Error clearing cache. Please try again.', 'error');
                }
            });
        }
    }

    // Export preset function
    function exportPreset(presetId) {
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_export_preset',
                nonce: wpbulkAjax.nonce,
                preset_id: presetId
            },
            success: function(response) {
                if (response.success) {
                    const preset = response.data;
                    const dataStr = JSON.stringify(preset, null, 2);
                    const dataBlob = new Blob([dataStr], {type: 'application/json'});

                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(dataBlob);
                    link.download = 'wpbulk-preset-' + preset.name.toLowerCase().replace(/[^a-z0-9]/g, '-') + '.json';
                    link.click();

                    showNotice('Preset exported successfully!', 'success');
                } else {
                    showNotice('Error exporting preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error exporting preset. Please try again.', 'error');
            }
        });
    }

    // Import preset function
    function importPreset(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const preset = JSON.parse(e.target.result);

                $.ajax({
                    url: wpbulkAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wpbulk_import_preset',
                        nonce: wpbulkAjax.nonce,
                        preset_data: JSON.stringify(preset)
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotice('Preset imported successfully!', 'success');
                            location.reload(); // Refresh to show new preset
                        } else {
                            showNotice('Error importing preset: ' + response.data, 'error');
                        }
                    },
                    error: function() {
                        showNotice('Error importing preset. Please try again.', 'error');
                    }
                });
            } catch (error) {
                showNotice('Invalid preset file format.', 'error');
            }
        };
        reader.readAsText(file);
    }

    // Show notice function
    function showNotice(message, type) {
        type = type || 'info';

        // Create notification element
        const notification = $('<div class="wpbulk-notification ' + type + '">' +
            escapeHtml(message) +
        '</div>');

        // Add to page
        $('body').append(notification);

        // Auto dismiss after 4 seconds
        setTimeout(function() {
            notification.addClass('slide-out');
            setTimeout(function() {
                notification.remove();
            }, 300);
        }, 4000);

        // Handle click to dismiss
        notification.on('click', function() {
            $(this).addClass('slide-out');
            setTimeout(function() {
                notification.remove();
            }, 300);
        });
    }

    // Alternative function for WordPress-style notices
    function showWPNotice(message, type) {
        type = type || 'info';

        // Remove existing notices
        $('.wpbulk-notice').remove();

        // Create notice element
        const notice = $('<div class="wpbulk-notice notice notice-' + type + ' is-dismissible">' +
            '<p>' + escapeHtml(message) + '</p>' +
            '<button type="button" class="notice-dismiss">' +
                '<span class="screen-reader-text">Dismiss this notice.</span>' +
            '</button>' +
        '</div>');

        // Add to page
        $('.wpbulk-container').prepend(notice);

        // Auto dismiss after 5 seconds
        setTimeout(function() {
            notice.fadeOut(function() {
                notice.remove();
            });
        }, 5000);

        // Handle dismiss button
        notice.find('.notice-dismiss').on('click', function() {
            notice.fadeOut(function() {
                notice.remove();
            });
        });
    }

    // Handle plugin list toggle in preset cards
    function handlePluginListToggle(e) {
        e.preventDefault();
        e.stopPropagation();

        const $toggle = $(this);
        const $list = $toggle.siblings('.wpbulk-preset-plugins-list');

        if ($list.hasClass('show')) {
            $list.removeClass('show').slideUp(200);
            $toggle.text('Show plugins');
        } else {
            $list.addClass('show').slideDown(200);
            $toggle.text('Hide plugins');
        }
    }

    // Modal functions
    function openCreatePresetModal() {
        $('#wpbulk-create-preset-modal').show();
        $('#preset-name').focus();
    }

    function closeCreatePresetModal() {
        $('#wpbulk-create-preset-modal').hide();
        $('#wpbulk-create-preset-form')[0].reset();
    }

    function openEditPresetModal(presetId) {
        // Get preset data first
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_edit_preset',
                nonce: wpbulkAjax.nonce,
                preset_id: presetId
            },
            success: function(response) {
                if (response.success) {
                    const preset = response.data;
                    $('#edit-preset-id').val(presetId);
                    $('#edit-preset-name').val(preset.name);
                    $('#edit-preset-description').val(preset.description || '');
                    $('#edit-preset-plugins').val(preset.plugins_text || '');
                    $('#edit-preset-tags').val(preset.tags_text || '');
                    $('#wpbulk-edit-preset-modal').show();
                    $('#edit-preset-name').focus();
                } else {
                    showNotice('Error loading preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error loading preset data.', 'error');
            }
        });
    }

    function closeEditPresetModal() {
        $('#wpbulk-edit-preset-modal').hide();
        $('#wpbulk-edit-preset-form')[0].reset();
    }

    function savePreset() {
        const formData = {
            action: 'wpbulk_create_preset',
            nonce: wpbulkAjax.nonce,
            preset_name: $('#preset-name').val(),
            preset_description: $('#preset-description').val(),
            preset_plugins: $('#preset-plugins').val(),
            preset_tags: $('#preset-tags').val()
        };

        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    closeCreatePresetModal();
                    location.reload(); // Refresh to show new preset
                } else {
                    showNotice('Error creating preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error creating preset.', 'error');
            }
        });
    }

    function updatePreset() {
        const formData = {
            action: 'wpbulk_update_preset',
            nonce: wpbulkAjax.nonce,
            preset_id: $('#edit-preset-id').val(),
            preset_name: $('#edit-preset-name').val(),
            preset_description: $('#edit-preset-description').val(),
            preset_plugins: $('#edit-preset-plugins').val(),
            preset_tags: $('#edit-preset-tags').val()
        };

        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showNotice(response.data, 'success');
                    closeEditPresetModal();
                    location.reload(); // Refresh to show updated preset
                } else {
                    showNotice('Error updating preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error updating preset.', 'error');
            }
        });
    }

    function deletePreset(presetId) {
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_delete_preset',
                nonce: wpbulkAjax.nonce,
                preset_id: presetId
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data, 'success');
                    location.reload(); // Refresh to remove deleted preset
                } else {
                    showNotice('Error deleting preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error deleting preset.', 'error');
            }
        });
    }

    function duplicatePreset(presetId, newName) {
        $.ajax({
            url: wpbulkAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'wpbulk_duplicate_preset',
                nonce: wpbulkAjax.nonce,
                preset_id: presetId,
                new_name: newName
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data.message, 'success');
                    location.reload(); // Refresh to show duplicated preset
                } else {
                    showNotice('Error duplicating preset: ' + response.data, 'error');
                }
            },
            error: function() {
                showNotice('Error duplicating preset.', 'error');
            }
        });
    }

    // Additional event bindings for modals
    function bindModalEvents() {
        // Create preset modal events
        $(document).on('click', '#wpbulk-save-preset', savePreset);
        $(document).on('click', '#wpbulk-cancel-create-preset', closeCreatePresetModal);
        $(document).on('click', '.wpbulk-modal-close', function() {
            $(this).closest('.wpbulk-modal').hide();
        });

        // Edit preset modal events
        $(document).on('click', '#wpbulk-update-preset', updatePreset);
        $(document).on('click', '#wpbulk-cancel-edit-preset', closeEditPresetModal);

        // Close modal when clicking outside
        $(document).on('click', '.wpbulk-modal', function(e) {
            if (e.target === this) {
                $(this).hide();
            }
        });

        // Close modal with ESC key
        $(document).on('keydown', function(e) {
            if (e.keyCode === 27) { // ESC key
                $('.wpbulk-modal:visible').hide();
            }
        });
    }

    // Initialize when document is ready
    $(document).ready(function() {
        init();
        bindModalEvents();
    });

    // Expose public methods
    window.WPBulkInstaller = {
        startInstallation: startInstallation,
        showNotification: showNotification,
        updateProgress: updateProgress
    };

})(jQuery);