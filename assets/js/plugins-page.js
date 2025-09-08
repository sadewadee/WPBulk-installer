/**
 * WPBulk Plugins Page JavaScript
 * Handles "Add to presets" functionality on plugins.php
 *
 * @package WPBulk
 */

(function($) {
    'use strict';

    // Global variables
    let wpbulkModal = null;
    let wpbulkPresets = [];
    let currentPluginSlug = '';
    let currentPluginName = '';

    /**
     * Initialize plugins page functionality
     */
    function init() {
        // Wait for DOM to be ready
        $(document).ready(function() {
            bindEvents();
            createModal();
            loadPresets();
        });
    }

    /**
     * Bind event handlers
     */
    function bindEvents() {
        // Handle "Add to presets" link clicks
        $(document).on('click', '.wpbulk-add-to-preset', handleAddToPreset);
        
        // Handle modal close
        $(document).on('click', '.wpbulk-preset-modal-close', closeModal);
        $(document).on('click', '.wpbulk-preset-modal', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        // Handle preset selection
        $(document).on('click', '.wpbulk-preset-item', handlePresetSelection);
        
        // Handle form submission
        $(document).on('click', '.wpbulk-add-plugin-btn', handleAddPlugin);
        $(document).on('click', '.wpbulk-create-preset-btn', handleCreatePreset);
        
        // Handle escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && wpbulkModal && !wpbulkModal.hasClass('wpbulk-hidden')) {
                closeModal();
            }
        });
    }

    /**
     * Handle "Add to presets" link click
     */
    function handleAddToPreset(e) {
        e.preventDefault();
        
        const $link = $(this);
        const pluginSlug = $link.data('plugin-slug');
        const pluginName = $link.data('plugin-name') || pluginSlug;
        
        if (!pluginSlug) {
            showNotification('Error: Plugin slug not found', 'error');
            return;
        }
        
        currentPluginSlug = pluginSlug;
        currentPluginName = pluginName;
        
        // Show loading state
        $link.addClass('wpbulk-loading');
        
        // Load fresh presets and show modal
        loadPresets().then(function() {
            $link.removeClass('wpbulk-loading');
            showModal();
        }).catch(function() {
            $link.removeClass('wpbulk-loading');
            showNotification('Failed to load presets', 'error');
        });
    }

    /**
     * Load presets from server
     */
    function loadPresets() {
        return new Promise(function(resolve, reject) {
            $.ajax({
                url: wpbulk_plugins.ajax_url,
                type: 'POST',
                data: {
                    action: 'wpbulk_get_presets',
                    nonce: wpbulk_plugins.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        wpbulkPresets = response.data;
                        updatePresetsList();
                        resolve(response.data);
                    } else {
                        reject(response.data || 'Failed to load presets');
                    }
                },
                error: function() {
                    reject('AJAX request failed');
                }
            });
        });
    }

    /**
     * Update presets list in modal
     */
    function updatePresetsList() {
        const $presetsList = $('.wpbulk-preset-list');
        
        if (!$presetsList.length) {
            return;
        }
        
        // Handle both array and object format
        let presets = [];
        if (Array.isArray(wpbulkPresets)) {
            presets = wpbulkPresets;
        } else if (typeof wpbulkPresets === 'object' && wpbulkPresets !== null) {
            presets = Object.keys(wpbulkPresets).map(key => ({
                id: key,
                ...wpbulkPresets[key]
            }));
        }
        
        if (!presets.length) {
            $presetsList.html('<p class="wpbulk-text-center">No presets found. <a href="#" class="wpbulk-create-preset-btn">Create your first preset</a></p>');
            return;
        }
        
        let html = '';
        presets.forEach(function(preset) {
            const pluginCount = preset.slugs ? preset.slugs.length : (preset.plugins ? preset.plugins.length : 0);
            const createdDate = preset.created_at ? new Date(preset.created_at).toLocaleDateString() : 'Unknown';
            
            html += `
                <div class="wpbulk-preset-item" data-preset-id="${preset.id}">
                    <h4 class="wpbulk-preset-name">${escapeHtml(preset.name)}</h4>
                    <p class="wpbulk-preset-description">${escapeHtml(preset.description || 'No description')}</p>
                    <div class="wpbulk-preset-meta">
                        <span>Created: ${createdDate}</span>
                        <span class="wpbulk-preset-plugin-count">${pluginCount} plugins</span>
                    </div>
                </div>
            `;
        });
        
        $presetsList.html(html);
    }

    /**
     * Handle preset selection
     */
    function handlePresetSelection(e) {
        e.preventDefault();
        
        const $item = $(this);
        const presetId = $item.data('preset-id');
        
        // Remove previous selection
        $('.wpbulk-preset-item').removeClass('wpbulk-selected');
        
        // Add selection to clicked item
        $item.addClass('wpbulk-selected');
        
        // Enable add button
        $('.wpbulk-add-plugin-btn').prop('disabled', false);
    }

    /**
     * Handle add plugin to preset
     */
    function handleAddPlugin(e) {
        e.preventDefault();
        
        const $btn = $(this);
        const $selectedPreset = $('.wpbulk-preset-item.wpbulk-selected');
        
        if (!$selectedPreset.length) {
            showNotification('Please select a preset first', 'warning');
            return;
        }
        
        const presetId = $selectedPreset.data('preset-id');
        
        // Show loading state
        $btn.addClass('wpbulk-loading').prop('disabled', true);
        
        // Add plugin to preset
        $.ajax({
            url: wpbulk_plugins.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbulk_add_plugin_to_preset',
                nonce: wpbulk_plugins.nonce,
                preset_id: presetId,
                plugin_slug: currentPluginSlug,
                plugin_name: currentPluginName
            },
            success: function(response) {
                $btn.removeClass('wpbulk-loading').prop('disabled', false);
                
                if (response.success) {
                    showNotification(`Plugin "${currentPluginName}" added to preset successfully!`, 'success');
                    closeModal();
                    
                    // Update the original link to show success
                    $(`.wpbulk-add-to-preset[data-plugin-slug="${currentPluginSlug}"]`)
                        .addClass('wpbulk-success')
                        .text('Added to preset');
                    
                    // Reset after 3 seconds
                    setTimeout(function() {
                        $(`.wpbulk-add-to-preset[data-plugin-slug="${currentPluginSlug}"]`)
                            .removeClass('wpbulk-success')
                            .text('Add to presets');
                    }, 3000);
                } else {
                    showNotification(response.data || 'Failed to add plugin to preset', 'error');
                }
            },
            error: function() {
                $btn.removeClass('wpbulk-loading').prop('disabled', false);
                showNotification('AJAX request failed', 'error');
            }
        });
    }

    /**
     * Handle create new preset
     */
    function handleCreatePreset(e) {
        e.preventDefault();
        
        const presetName = prompt('Enter preset name:');
        if (!presetName || !presetName.trim()) {
            return;
        }
        
        const presetDescription = prompt('Enter preset description (optional):') || '';
        
        // Create new preset
        $.ajax({
            url: wpbulk_plugins.ajax_url,
            type: 'POST',
            data: {
                action: 'wpbulk_create_preset',
                nonce: wpbulk_plugins.nonce,
                name: presetName.trim(),
                description: presetDescription.trim(),
                plugins: [{
                    slug: currentPluginSlug,
                    name: currentPluginName
                }]
            },
            success: function(response) {
                if (response.success) {
                    showNotification(`Preset "${presetName}" created successfully!`, 'success');
                    loadPresets(); // Refresh presets list
                    closeModal();
                    
                    // Update the original link to show success
                    $(`.wpbulk-add-to-preset[data-plugin-slug="${currentPluginSlug}"]`)
                        .addClass('wpbulk-success')
                        .text('Added to new preset');
                    
                    // Reset after 3 seconds
                    setTimeout(function() {
                        $(`.wpbulk-add-to-preset[data-plugin-slug="${currentPluginSlug}"]`)
                            .removeClass('wpbulk-success')
                            .text('Add to presets');
                    }, 3000);
                } else {
                    showNotification(response.data || 'Failed to create preset', 'error');
                }
            },
            error: function() {
                showNotification('AJAX request failed', 'error');
            }
        });
    }

    /**
     * Create modal HTML
     */
    function createModal() {
        const modalHtml = `
            <div class="wpbulk-preset-modal wpbulk-hidden">
                <div class="wpbulk-preset-modal-content">
                    <div class="wpbulk-preset-modal-header">
                        <h2>Add Plugin to Preset</h2>
                        <button class="wpbulk-preset-modal-close" type="button">&times;</button>
                    </div>
                    <div class="wpbulk-preset-modal-body">
                        <p>Select a preset to add <strong class="wpbulk-current-plugin-name"></strong> to:</p>
                        <div class="wpbulk-preset-list"></div>
                        <div class="wpbulk-text-center wpbulk-mt-16">
                            <button class="wpbulk-create-preset-btn" type="button">Create New Preset</button>
                        </div>
                    </div>
                    <div class="wpbulk-preset-modal-footer">
                        <button class="wpbulk-add-plugin-btn" type="button" disabled>Add to Selected Preset</button>
                        <button class="wpbulk-preset-modal-close" type="button">Cancel</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        wpbulkModal = $('.wpbulk-preset-modal');
    }

    /**
     * Show modal
     */
    function showModal() {
        if (!wpbulkModal) return;
        
        // Update current plugin name in modal
        $('.wpbulk-current-plugin-name').text(currentPluginName);
        
        // Reset form state
        $('.wpbulk-preset-item').removeClass('wpbulk-selected');
        $('.wpbulk-add-plugin-btn').prop('disabled', true);
        
        // Load presets before showing modal
        loadPresets().then(function() {
            // Show modal
            wpbulkModal.removeClass('wpbulk-hidden');
            
            // Focus first preset item for accessibility
            setTimeout(function() {
                $('.wpbulk-preset-item:first').focus();
            }, 100);
        }).catch(function(error) {
            console.error('Failed to load presets:', error);
            // Show modal anyway with error message
            $('.wpbulk-preset-list').html('<p class="wpbulk-text-center wpbulk-error">Failed to load presets. Please try again.</p>');
            wpbulkModal.removeClass('wpbulk-hidden');
        });
    }

    /**
     * Close modal
     */
    function closeModal() {
        if (!wpbulkModal) return;
        
        wpbulkModal.addClass('wpbulk-hidden');
        
        // Reset variables
        currentPluginSlug = '';
        currentPluginName = '';
    }

    /**
     * Show notification
     */
    function showNotification(message, type = 'info') {
        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ'
        };
        
        const notificationHtml = `
            <div class="wpbulk-notification wpbulk-${type} wpbulk-hidden">
                <div class="wpbulk-notification-content">
                    <span class="wpbulk-notification-icon">${icons[type] || icons.info}</span>
                    <span class="wpbulk-notification-message">${escapeHtml(message)}</span>
                    <button class="wpbulk-notification-close" type="button">&times;</button>
                </div>
            </div>
        `;
        
        const $notification = $(notificationHtml);
        $('body').append($notification);
        
        // Show notification
        setTimeout(function() {
            $notification.removeClass('wpbulk-hidden');
        }, 100);
        
        // Auto hide after 5 seconds
        setTimeout(function() {
            hideNotification($notification);
        }, 5000);
        
        // Handle close button
        $notification.find('.wpbulk-notification-close').on('click', function() {
            hideNotification($notification);
        });
    }

    /**
     * Hide notification
     */
    function hideNotification($notification) {
        $notification.addClass('wpbulk-hidden');
        setTimeout(function() {
            $notification.remove();
        }, 300);
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Add bulk installer button to plugins page header
     */
    function addBulkInstallerButton() {
        const $pageTitle = $('.wp-header-end').prev('h1');
        if ($pageTitle.length && !$('.wpbulk-bulk-installer-btn').length) {
            const bulkInstallerUrl = wpbulk_plugins.admin_url + 'admin.php?page=wpbulk-installer';
            const buttonHtml = `<a href="${bulkInstallerUrl}" class="wpbulk-bulk-installer-btn">Bulk Installer</a>`;
            $pageTitle.append(buttonHtml);
        }
    }

    /**
     * Initialize everything when DOM is ready
     */
    $(document).ready(function() {
        // Only run on plugins.php page
        if (window.pagenow === 'plugins' || window.location.href.indexOf('plugins.php') > -1) {
            addBulkInstallerButton();
        }
    });

    // Initialize the module
    init();

})(jQuery);