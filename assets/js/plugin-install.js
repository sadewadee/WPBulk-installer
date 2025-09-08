/**
 * WPBulk Plugin Install Page Integration Script
 * Handles UI interactions for plugin-install.php integration
 *
 * @package WPBulk
 */

(function($) {
    'use strict';

    // Global variables
    let selectedPlugins = new Set();
    let isProcessing = false;
    let currentModal = null;

    // Storage key for localStorage
    const STORAGE_KEY = 'wpbulk_selected_plugins';

    // Initialize when DOM is ready
    $(document).ready(function() {
        initializePluginInstallIntegration();
    });

    /**
     * Save selected plugins to localStorage
     */
    function saveSelectedPluginsToStorage() {
        try {
            const pluginsArray = Array.from(selectedPlugins);
            localStorage.setItem(STORAGE_KEY, JSON.stringify(pluginsArray));
        } catch (e) {
            console.warn('WPBulk: Failed to save to localStorage:', e);
        }
    }

    /**
     * Load selected plugins from localStorage
     */
    function loadSelectedPluginsFromStorage() {
        try {
            const stored = localStorage.getItem(STORAGE_KEY);
            if (stored) {
                const pluginsArray = JSON.parse(stored);
                selectedPlugins = new Set(pluginsArray);
                return true;
            }
        } catch (e) {
            console.warn('WPBulk: Failed to load from localStorage:', e);
        }
        return false;
    }

    /**
     * Clear selected plugins from localStorage
     */
    function clearSelectedPluginsFromStorage() {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {
            console.warn('WPBulk: Failed to clear localStorage:', e);
        }
    }

    /**
     * Restore UI state based on stored selected plugins
     */
    function restoreUIState() {
        if (selectedPlugins.size === 0) {
            return;
        }

        // Restore checkbox states and card styling
        selectedPlugins.forEach(function(pluginSlug) {
            const $checkbox = $(`.wpbulk-plugin-checkbox[data-plugin-slug="${pluginSlug}"]`);
            if ($checkbox.length > 0) {
                $checkbox.prop('checked', true);
                const $card = $checkbox.closest('.plugin-card');
                const $wrapper = $checkbox.closest('.wpbulk-checkbox-wrapper');

                $card.addClass('wpbulk-selected');
                $wrapper.addClass('wpbulk-checked');
            }
        });

        // Update UI elements
        updateToolbarVisibility();
        updateSelectedCount();

        console.log('WPBulk: Restored', selectedPlugins.size, 'selected plugins from storage');
    }

    /**
     * Initialize plugin install page integration
     */
    function initializePluginInstallIntegration() {
        // Add class to body to enable WPBulk styling
        $('body').addClass('wpbulk-active');

        // Load previously selected plugins from localStorage
        loadSelectedPluginsFromStorage();

        addCheckboxesToPluginCards();
        createToolbar();
        bindEvents();

        // Restore UI state after DOM is ready
        setTimeout(function() {
            restoreUIState();
        }, 100);
    }

    /**
     * Add toggle switches to plugin cards
     */
    function addCheckboxesToPluginCards() {
        $('.plugin-card').each(function(index) {
            const $card = $(this);
            const pluginSlug = extractPluginSlug($card);

            if (!pluginSlug || $card.find('.wpbulk-checkbox-wrapper').length > 0) {
                return;
            }

            // Check if plugin is already installed
            const isInstalled = isPluginInstalled($card);

            // Skip if plugin is already installed
            if (isInstalled) {
                return;
            }

            const toggleHtml = `
                <div class="wpbulk-checkbox-wrapper wpbulk-toggle-wrapper">
                    <input type="checkbox"
                           id="wpbulk-plugin-${index}"
                           class="wpbulk-plugin-checkbox"
                           data-plugin-slug="${pluginSlug}"
                           data-plugin-name="${getPluginName($card)}"
                           style="display: none;">
                    <label for="wpbulk-plugin-${index}" class="wpbulk-toggle-label">
                        <span class="wpbulk-toggle-slider"></span>
                    </label>
                </div>
            `;

            // Insert into action-links area
            const $actionLinks = $card.find('.plugin-card-top .action-links');
            if ($actionLinks.length > 0) {
                $actionLinks.prepend(toggleHtml);
            } else {
                // Fallback: create action-links if not exists
                const $cardTop = $card.find('.plugin-card-top');
                if ($cardTop.length > 0) {
                    $cardTop.append(`<div class="action-links">${toggleHtml}</div>`);
                }
            }
        });
    }

    /**
     * Extract plugin slug from card
     */
    function extractPluginSlug($card) {
        // Try multiple methods to get plugin slug
        let slug = $card.attr('data-slug');

        if (!slug) {
            const $link = $card.find('.plugin-card-top a, .more-details');
            if ($link.length) {
                const href = $link.attr('href');
                const match = href.match(/plugin=([^&]+)/);
                if (match) {
                    slug = match[1];
                }
            }
        }

        if (!slug) {
            const $installBtn = $card.find('.install-now');
            if ($installBtn.length) {
                slug = $installBtn.attr('data-slug');
            }
        }

        return slug || '';
    }

    /**
     * Get plugin name from card
     */
    function getPluginName($card) {
        const $title = $card.find('.plugin-card-top h3, .plugin-card-top h4');
        return $title.text().trim() || 'Unknown Plugin';
    }

    /**
     * Check if plugin is already installed
     */
    function isPluginInstalled($card) {
        // Check for "Active" or "Installed" status
        const $status = $card.find('.plugin-action-buttons .button');

        // Check if there's an "Activate" button (plugin installed but not active)
        if ($status.filter('[href*="action=activate"]').length > 0) {
            return true;
        }

        // Check if there's "Active" text or similar indicators
        const statusText = $card.find('.plugin-action-buttons').text().toLowerCase();
        if (statusText.includes('active') || statusText.includes('installed')) {
            return true;
        }

        // Check for disabled install button
        const $installBtn = $card.find('.install-now');
        if ($installBtn.length === 0 || $installBtn.is(':disabled') || $installBtn.hasClass('disabled')) {
            return true;
        }

        return false;
    }

    /**
     * Create floating toolbar
     */
    function createToolbar() {
        if ($('#wpbulk-toolbar').length > 0) {
            return;
        }

        const toolbarHtml = `
            <div id="wpbulk-toolbar" class="wpbulk-toolbar wpbulk-hidden">
                <div class="wpbulk-toolbar-content">
                    <div class="wpbulk-selected-count">
                        <span id="wpbulk-count">0</span> plugin(s) selected
                    </div>
                    <div class="wpbulk-toolbar-actions">
                        <label class="wpbulk-option">
                            <input type="checkbox" id="wpbulk-auto-activate" checked>
                            <span>Auto-activate</span>
                        </label>
                        <button type="button" class="button button-primary" id="wpbulk-install-selected">
                            Install Selected
                        </button>
                        <button type="button" class="button" id="wpbulk-save-preset">
                            Save as Preset
                        </button>
                        <button type="button" class="button wpbulk-close" id="wpbulk-clear-selection">
                            Clear
                        </button>
                    </div>
                </div>
            </div>
        `;

        $('body').append(toolbarHtml);
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Toggle switch change events
        $(document).on('change', '.wpbulk-plugin-checkbox', handleCheckboxChange);

        // Toggle label click events (for better UX)
        $(document).on('click', '.wpbulk-toggle-label', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $checkbox = $(this).siblings('.wpbulk-plugin-checkbox');
            $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
        });

        // Legacy checkbox label support
        $(document).on('click', '.wpbulk-checkbox-label', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $checkbox = $(this).siblings('.wpbulk-plugin-checkbox');
            $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
        });

        // Toolbar button events
        $(document).on('click', '#wpbulk-install-selected', handleInstallSelected);
        $(document).on('click', '#wpbulk-save-preset', handleSavePreset);
        $(document).on('click', '#wpbulk-clear-selection', handleClearSelection);

        // Modal events
        $(document).on('click', '.wpbulk-modal-overlay, .wpbulk-modal-close', handleModalClose);
        $(document).on('click', '.wpbulk-modal', function(e) {
            e.stopPropagation();
        });

        // ESC key to close modal
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCurrentModal();
            }
        });

        // Keyboard shortcuts
        $(document).on('keydown', handleKeyboardShortcuts);

        // Plugin card click (for selection)
        $(document).on('click', '.plugin-card', handleCardClick);
    }

    /**
     * Handle checkbox change
     */
    function handleCheckboxChange(e) {
        e.stopPropagation();
        const $checkbox = $(e.target);
        const pluginSlug = $checkbox.data('plugin-slug');
        const $card = $checkbox.closest('.plugin-card');
        const $wrapper = $checkbox.closest('.wpbulk-checkbox-wrapper');

        // Ensure we have valid plugin slug
        if (!pluginSlug) {
            console.warn('WPBulk: No plugin slug found for checkbox');
            return;
        }

        if ($checkbox.is(':checked')) {
            selectedPlugins.add(pluginSlug);
            $card.addClass('wpbulk-selected');
            $wrapper.addClass('wpbulk-checked');
        } else {
            selectedPlugins.delete(pluginSlug);
            $card.removeClass('wpbulk-selected');
            $wrapper.removeClass('wpbulk-checked');
        }

        // Save to localStorage
        saveSelectedPluginsToStorage();

        // Force update UI
        updateToolbarVisibility();
        updateSelectedCount();

        // Debug log
        console.log('WPBulk: Selected plugins count:', selectedPlugins.size);
    }

    /**
     * Handle card click for selection
     */
    function handleCardClick(e) {
        // Don't trigger if clicking on links, buttons, or checkbox area
        if ($(e.target).is('a, button, input, label') ||
            $(e.target).closest('a, button, .wpbulk-checkbox-wrapper, .wpbulk-toggle-wrapper, .wpbulk-toggle-label, .plugin-action-buttons, .action-links').length > 0) {
            return;
        }

        const $card = $(e.currentTarget);
        const $checkbox = $card.find('.wpbulk-plugin-checkbox');

        if ($checkbox.length > 0) {
            // Toggle checkbox state
            const newState = !$checkbox.is(':checked');
            $checkbox.prop('checked', newState).trigger('change');
        }
    }

    /**
     * Handle install selected plugins
     */
    function handleInstallSelected() {
        if (isProcessing || selectedPlugins.size === 0) {
            return;
        }

        const pluginData = Array.from(selectedPlugins).map(slug => {
            const $checkbox = $(`.wpbulk-plugin-checkbox[data-plugin-slug="${slug}"]`);
            return {
                slug: slug,
                name: $checkbox.data('plugin-name') || slug
            };
        });

        const autoActivate = $('#wpbulk-auto-activate').is(':checked');

        showInstallModal(pluginData, autoActivate);
    }

    /**
     * Show install progress modal
     */
    function showInstallModal(plugins, autoActivate) {
        // Generate plugin list HTML
        const pluginListHtml = plugins.map((plugin, index) => `
            <div class="wpbulk-plugin-item" data-plugin-slug="${plugin.slug}" data-index="${index}">
                <div class="wpbulk-plugin-info">
                    <div class="wpbulk-plugin-name">${plugin.name}</div>
                    <div class="wpbulk-plugin-slug">${plugin.slug}</div>
                </div>
                <div class="wpbulk-plugin-status">
                    <div class="wpbulk-plugin-progress">
                        <div class="wpbulk-plugin-progress-bar">
                            <div class="wpbulk-plugin-progress-fill"></div>
                        </div>
                        <div class="wpbulk-plugin-status-text">Waiting...</div>
                    </div>
                    <div class="wpbulk-plugin-icon">
                        <span class="wpbulk-status-icon wpbulk-waiting">⏳</span>
                    </div>
                </div>
            </div>
        `).join('');

        const modalHtml = `
            <div class="wpbulk-modal-overlay show">
                <div class="wpbulk-modal wpbulk-modal-modern" id="wpbulk-install-modal">
                    <div class="wpbulk-modal-header">
                        <div class="wpbulk-modal-title">
                            <h2>Installing Plugins</h2>
                            <p class="wpbulk-modal-subtitle">Installing ${plugins.length} plugin${plugins.length > 1 ? 's' : ''} ${autoActivate ? 'and activating them' : ''}</p>
                        </div>
                        <button type="button" class="wpbulk-modal-close">&times;</button>
                    </div>
                    <div class="wpbulk-modal-body">
                        <!-- Overall Progress -->
                        <div class="wpbulk-overall-progress">
                            <div class="wpbulk-progress-header">
                                <div class="wpbulk-progress-text">Preparing installation...</div>
                                <div class="wpbulk-progress-percentage">0%</div>
                            </div>
                            <div class="wpbulk-progress-bar wpbulk-progress-bar-large">
                                <div class="wpbulk-progress-fill"></div>
                            </div>
                        </div>

                        <!-- Plugin List -->
                        <div class="wpbulk-plugin-list">
                            <h3 class="wpbulk-section-title">Plugins to Lists</h3>
                            <div class="wpbulk-plugin-items">
                                ${pluginListHtml}
                            </div>
                        </div>

                        <!-- Installation Log -->
                        <div class="wpbulk-log-section">
                            <h3 class="wpbulk-section-title">Logs</h3>
                            <div class="wpbulk-progress-log"></div>
                        </div>
                    </div>
                    <div class="wpbulk-modal-footer">
                        <div class="wpbulk-modal-stats">
                            <span class="wpbulk-stat">Total: <strong>${plugins.length}</strong></span>
                            <span class="wpbulk-stat wpbulk-stat-success">Success: <strong id="wpbulk-success-count">0</strong></span>
                            <span class="wpbulk-stat wpbulk-stat-error">Failed: <strong id="wpbulk-error-count">0</strong></span>
                        </div>
                        <div class="wpbulk-modal-actions">
                            <button type="button" class="button wpbulk-modal-close" id="wpbulk-cancel-install">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('body').append(modalHtml);
        currentModal = $('.wpbulk-modal-overlay');

        // Start installation process
        startInstallation(plugins, autoActivate);
    }

    /**
     * Start plugin installation process
     */
    function startInstallation(plugins, autoActivate) {
        isProcessing = true;

        const data = {
            action: 'wpbulk_bulk_install_from_page',
            plugins: plugins.map(p => p.slug),
            auto_activate: autoActivate ? 1 : 0,
            nonce: wpbulk_install.nonce
        };

        updateProgress(0, 'Starting installation...');
        logMessage('Starting bulk installation process...');

        $.ajax({
            url: wpbulk_install.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                handleInstallResponse(response, plugins);
            },
            error: function(xhr, status, error) {
                handleInstallError(xhr, status, error);
            }
        });
    }

    /**
     * Handle installation response
     */
    function handleInstallResponse(response, plugins) {
        if (response.success && response.data.results) {
            updateProgress(100, 'Installation completed!');
            logMessage('Installation process completed successfully.');

            // Display detailed results
            displayInstallResults(response.data.results);

            // Update UI to reflect installed plugins
            plugins.forEach(plugin => {
                const $card = $(`.wpbulk-plugin-checkbox[data-plugin-slug="${plugin.slug}"]`).closest('.plugin-card');
                const $installBtn = $card.find('.install-now');
                if ($installBtn.length) {
                    $installBtn.removeClass('install-now').addClass('button-disabled').text('Installed');
                }
            });

            // Update modal footer to show close button
            const $footer = currentModal.find('.wpbulk-modal-footer');
            $footer.html('<button type="button" class="button button-primary wpbulk-modal-close">Close</button>');

        } else {
            handleInstallError(response.data || 'Installation failed');
        }

        isProcessing = false;
    }

    /**
     * Handle installation error
     */
    function handleInstallError(xhr, status, error) {
        isProcessing = false;
        updateProgress(0, 'Installation failed!');

        let errorMessage = 'Unknown error occurred';
        if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
            errorMessage = xhr.responseJSON.data.message;
        } else if (error) {
            errorMessage = error;
        }

        logMessage('Installation error: ' + errorMessage, 'error');

        // Update modal footer to show close button
        const $footer = currentModal.find('.wpbulk-modal-footer');
        $footer.html('<button type="button" class="button button-primary wpbulk-modal-close">Close</button>');
    }

    /**
     * Update progress bar and text
     */
    function updateProgress(percent, text) {
        if (currentModal) {
            currentModal.find('.wpbulk-progress-fill').css('width', percent + '%');
            currentModal.find('.wpbulk-progress-text').text(text);
            currentModal.find('.wpbulk-progress-percentage').text(Math.round(percent) + '%');
        }
    }

    /**
     * Update individual plugin progress
     */
    function updatePluginProgress(pluginSlug, status, message = '') {
        if (!currentModal) return;

        const $pluginItem = currentModal.find(`[data-plugin-slug="${pluginSlug}"]`);
        if ($pluginItem.length === 0) return;

        const $statusIcon = $pluginItem.find('.wpbulk-status-icon');
        const $statusText = $pluginItem.find('.wpbulk-plugin-status-text');
        const $progressFill = $pluginItem.find('.wpbulk-plugin-progress-fill');

        // Remove all status classes
        $statusIcon.removeClass('wpbulk-waiting wpbulk-installing wpbulk-success wpbulk-error wpbulk-warning');
        $pluginItem.removeClass('wpbulk-status-waiting wpbulk-status-installing wpbulk-status-success wpbulk-status-error wpbulk-status-warning');

        switch (status) {
            case 'installing':
                $statusIcon.addClass('wpbulk-installing').text('⚙️');
                $statusText.text(message || 'Installing...');
                $progressFill.css('width', '50%');
                $pluginItem.addClass('wpbulk-status-installing');
                break;
            case 'success':
            case 'installed':
            case 'activated':
                $statusIcon.addClass('wpbulk-success').text('✅');
                $statusText.text(message || 'Installed successfully');
                $progressFill.css('width', '100%');
                $pluginItem.addClass('wpbulk-status-success');
                updateStats('success');
                break;
            case 'error':
            case 'failed':
                $statusIcon.addClass('wpbulk-error').text('❌');
                $statusText.text(message || 'Installation failed');
                $progressFill.css('width', '100%');
                $pluginItem.addClass('wpbulk-status-error');
                updateStats('error');
                break;
            case 'warning':
            case 'skipped':
                $statusIcon.addClass('wpbulk-warning').text('⚠️');
                $statusText.text(message || 'Already installed');
                $progressFill.css('width', '100%');
                $pluginItem.addClass('wpbulk-status-warning');
                break;
        }
    }

    /**
     * Update statistics counters
     */
    function updateStats(type) {
        if (!currentModal) return;

        const $successCount = currentModal.find('#wpbulk-success-count');
        const $errorCount = currentModal.find('#wpbulk-error-count');

        if (type === 'success') {
            const current = parseInt($successCount.text()) || 0;
            $successCount.text(current + 1);
        } else if (type === 'error') {
            const current = parseInt($errorCount.text()) || 0;
            $errorCount.text(current + 1);
        }
    }

    /**
     * Log message to progress log
     */
    function logMessage(message, type = 'info') {
        if (currentModal) {
            const timestamp = new Date().toLocaleTimeString();
            const $log = currentModal.find('.wpbulk-progress-log');
            const className = type === 'error' ? 'error' : '';
            $log.append(`<div class="${className}">[${timestamp}] ${message}</div>`);
            $log.scrollTop($log[0].scrollHeight);
        }
    }

    /**
     * Display detailed installation results
     */
    function displayInstallResults(results) {
        const $log = $('.wpbulk-progress-log');
        $log.append('<div class="wpbulk-results-header"><strong>📊 Installation Results:</strong></div>');

        Object.keys(results).forEach(slug => {
            const result = results[slug];
            const statusClass = result.status === 'installed' || result.status === 'activated' ? 'success' :
                               result.status === 'skipped' ? 'warning' : 'error';

            const statusText = result.status === 'activated' ? 'Installed & Activated' :
                              result.status === 'installed' ? 'Installed' :
                              result.status === 'skipped' ? 'Already Installed' : 'Failed';

            const pluginInfo = result.name ? `${result.name} (${result.version || 'Unknown'})` : slug;

            // Update individual plugin progress
            updatePluginProgress(slug, result.status, statusText);

            $log.append(`
                <div class="wpbulk-result-item ${statusClass}">
                    <div class="wpbulk-result-status">${statusText}</div>
                    <div class="wpbulk-result-plugin">${pluginInfo}</div>
                    ${result.message ? `<div class="wpbulk-result-message">${result.message}</div>` : ''}
                </div>
            `);
        });

        $log.scrollTop($log[0].scrollHeight);
    }

    /**
     * Handle save preset
     */
    function handleSavePreset() {
        if (selectedPlugins.size === 0) {
            alert('Please select plugins first.');
            return;
        }

        const presetName = prompt('Enter preset name:');
        if (!presetName) {
            return;
        }

        const pluginData = Array.from(selectedPlugins).map(slug => {
            const $checkbox = $(`.wpbulk-plugin-checkbox[data-plugin-slug="${slug}"]`);
            return {
                slug: slug,
                name: $checkbox.data('plugin-name') || slug
            };
        });

        showSavePresetModal(presetName, pluginData);
    }

    /**
     * Show save preset modal
     */
    function showSavePresetModal(presetName, plugins) {
        const pluginsList = plugins.map(p => `• ${p.name} (${p.slug})`).join('\n');

        const modalHtml = `
            <div class="wpbulk-modal-overlay show">
                <div class="wpbulk-modal" id="wpbulk-preset-modal">
                    <div class="wpbulk-modal-header">
                        <h2>Save Preset</h2>
                        <button type="button" class="wpbulk-modal-close">&times;</button>
                    </div>
                    <div class="wpbulk-modal-body">
                        <div class="wpbulk-form-field">
                            <label for="wpbulk-preset-name">Preset Name:</label>
                            <input type="text" id="wpbulk-preset-name" value="${presetName}" required>
                        </div>
                        <div class="wpbulk-form-field">
                            <label for="wpbulk-preset-description">Description (optional):</label>
                            <textarea id="wpbulk-preset-description" rows="3" placeholder="Describe this preset..."></textarea>
                        </div>
                        <div class="wpbulk-form-field">
                            <label>Selected Plugins (${plugins.length}):</label>
                            <div class="wpbulk-preset-plugins">${pluginsList}</div>
                        </div>
                    </div>
                    <div class="wpbulk-modal-footer">
                        <button type="button" class="button wpbulk-modal-close">Cancel</button>
                        <button type="button" class="button button-primary" id="wpbulk-confirm-save-preset">Save Preset</button>
                    </div>
                </div>
            </div>
        `;

        $('body').append(modalHtml);
        currentModal = $('.wpbulk-modal-overlay');

        // Bind save preset confirmation
        $('#wpbulk-confirm-save-preset').on('click', function() {
            savePreset(plugins);
        });
    }

    /**
     * Save preset via AJAX
     */
    function savePreset(plugins) {
        const name = $('#wpbulk-preset-name').val().trim();
        const description = $('#wpbulk-preset-description').val().trim();

        if (!name) {
            alert('Please enter a preset name.');
            return;
        }

        const data = {
            action: 'wpbulk_save_preset',
            name: name,
            description: description,
            plugins: plugins.map(p => p.slug),
            nonce: wpbulk_install.nonce
        };

        $.ajax({
            url: wpbulk_install.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    alert('Preset saved successfully!');
                    closeCurrentModal();
                } else {
                    alert('Failed to save preset: ' + (response.data || 'Unknown error'));
                }
            },
            error: function() {
                alert('Failed to save preset. Please try again.');
            }
        });
    }

    /**
     * Handle clear selection
     */
    function handleClearSelection() {
        $('.wpbulk-plugin-checkbox:checked').prop('checked', false);
        $('.plugin-card').removeClass('wpbulk-selected');
        $('.wpbulk-checkbox-wrapper').removeClass('wpbulk-checked');
        selectedPlugins.clear();

        // Clear from localStorage
        clearSelectedPluginsFromStorage();

        updateToolbarVisibility();
        updateSelectedCount();
    }

    /**
     * Handle modal close
     */
    function handleModalClose(e) {
        // Close on overlay click or close button click
        if ($(e.target).hasClass('wpbulk-modal-overlay') || $(e.target).hasClass('wpbulk-modal-close')) {
            e.preventDefault();
            e.stopPropagation();
            closeCurrentModal();
        }
    }

    /**
     * Close current modal
     */
    function closeCurrentModal() {
        const $overlay = $('.wpbulk-modal-overlay');
        if ($overlay.length) {
            $overlay.removeClass('show');
            setTimeout(() => {
                $overlay.remove();
                currentModal = null;
            }, 300);
        }
    }

    /**
     * Handle keyboard shortcuts
     */
    function handleKeyboardShortcuts(e) {
        // Escape key to close modal or clear selection
        if (e.keyCode === 27) {
            if (currentModal) {
                closeCurrentModal();
            } else if (selectedPlugins.size > 0) {
                handleClearSelection();
            }
        }

        // Ctrl/Cmd + A to select all visible plugins
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 65 && !$(e.target).is('input, textarea')) {
            e.preventDefault();
            selectAllVisiblePlugins();
        }

        // Ctrl/Cmd + Enter to install selected
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 13 && selectedPlugins.size > 0) {
            e.preventDefault();
            handleInstallSelected();
        }
    }

    /**
     * Select all visible plugins
     */
    function selectAllVisiblePlugins() {
        $('.wpbulk-plugin-checkbox:visible').prop('checked', true).trigger('change');
    }

    /**
     * Update toolbar visibility
     */
    function updateToolbarVisibility() {
        const $toolbar = $('#wpbulk-toolbar');
        if (selectedPlugins.size > 0) {
            $toolbar.addClass('show').removeClass('wpbulk-hidden');
        } else {
            $toolbar.removeClass('show').addClass('wpbulk-hidden');
        }
    }

    /**
     * Update selected count display
     */
    function updateSelectedCount() {
        const count = selectedPlugins.size;
        const $countElement = $('#wpbulk-count');

        if ($countElement.length > 0) {
            $countElement.text(count);
        }

        // Update toolbar text
        const $toolbar = $('#wpbulk-toolbar');
        const $countText = $toolbar.find('.wpbulk-selected-count');
        if ($countText.length > 0) {
            const pluralText = count === 1 ? 'plugin' : 'plugins';
            $countText.html(`<span id="wpbulk-count">${count}</span> ${pluralText} selected`);
        }
    }

    /**
     * Refresh integration when new content is loaded
     */
    function refreshIntegration() {
        addCheckboxesToPluginCards();

        // Restore UI state after new content is loaded
        setTimeout(function() {
            restoreUIState();
        }, 100);
    }

    // Public API for external use
    window.WPBulkPluginInstall = {
        refresh: refreshIntegration,
        clearSelection: handleClearSelection,
        getSelectedPlugins: function() {
            return Array.from(selectedPlugins);
        }
    };

    // Create alias for backward compatibility
    window.wpbulkPluginInstall = window.WPBulkPluginInstall;

    // Auto-refresh when AJAX content is loaded (for pagination, search, etc.)
    $(document).ajaxComplete(function(event, xhr, settings) {
        // Check if this is a plugin search/pagination request
        if (settings.url && settings.url.includes('admin-ajax.php') &&
            (settings.data.includes('action=search-install-plugins') ||
             settings.data.includes('action=install-plugin-information'))) {
            setTimeout(refreshIntegration, 100);
        }
    });

})(jQuery);