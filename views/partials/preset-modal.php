<?php
/**
 * WPBulk Installer - Preset Selection Modal Template
 *
 * Template for displaying preset selection modal
 *
 * @package WPBulk
 * @subpackage Views
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get presets data (passed as $presets variable)
if (empty($presets)) {
    return;
}
?>

<div class="wpbulk-modal-presets">
    <div class="wpbulk-modal-intro">
        <h3><?php _e('Select a Preset', 'wpbulk'); ?></h3>
        <p><?php _e('Choose from your saved plugin collections to install multiple plugins at once:', 'wpbulk'); ?></p>
    </div>

    <div class="wpbulk-modal-preset-grid">
        <?php foreach ($presets as $preset_id => $preset) : ?>
            <div class="wpbulk-modal-preset-card"
                 data-preset-id="<?php echo esc_attr($preset_id); ?>"
                 role="button"
                 tabindex="0"
                 aria-describedby="preset-<?php echo esc_attr($preset_id); ?>-desc">

                <div class="wpbulk-preset-header">
                    <h4><?php echo esc_html($preset['name']); ?></h4>
                    <?php if (!empty($preset['category'])) : ?>
                        <span class="wpbulk-preset-category"><?php echo esc_html($preset['category']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="wpbulk-preset-description" id="preset-<?php echo esc_attr($preset_id); ?>-desc">
                    <p><?php echo esc_html($preset['description']); ?></p>
                </div>

                <div class="wpbulk-preset-plugins">
                    <div class="wpbulk-preset-plugin-list">
                        <?php
                        $plugin_names = array();
                        $display_limit = 3;
                        $plugin_count = count($preset['plugins']);

                        foreach (array_slice($preset['plugins'], 0, $display_limit) as $plugin_slug) {
                            // Try to get plugin name from WordPress.org API cache or use slug
                            $plugin_name = $this->get_plugin_display_name($plugin_slug);
                            $plugin_names[] = $plugin_name;
                        }

                        echo esc_html(implode(', ', $plugin_names));

                        if ($plugin_count > $display_limit) {
                            printf(
                                ' ' . _n('and %d more', 'and %d more', $plugin_count - $display_limit, 'wpbulk'),
                                $plugin_count - $display_limit
                            );
                        }
                        ?>
                    </div>
                </div>

                <div class="wpbulk-preset-meta">
                    <div class="wpbulk-preset-stats">
                        <span class="wpbulk-preset-plugin-count">
                            <?php echo \WPBulk\Core\SVG_Icons::get_icon('admin-plugins', ['size' => 'small', 'aria-hidden' => 'true']); ?>
                            <?php
                            printf(
                                _n('%d plugin', '%d plugins', $plugin_count, 'wpbulk'),
                                $plugin_count
                            );
                            ?>
                        </span>

                        <?php if (!empty($preset['created_at'])) : ?>
                            <span class="wpbulk-preset-date">
                                <?php echo \WPBulk\Core\SVG_Icons::get_icon('calendar-alt', ['size' => 'small', 'aria-hidden' => 'true']); ?>
                                <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($preset['created_at']))); ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($preset['author'])) : ?>
                        <div class="wpbulk-preset-author">
                            <small><?php printf(__('by %s', 'wpbulk'), esc_html($preset['author'])); ?></small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="wpbulk-preset-selection-indicator" aria-hidden="true">
                    <?php echo \WPBulk\Core\SVG_Icons::get_icon('yes-alt', ['size' => 'small']); ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="wpbulk-modal-options">
        <div class="wpbulk-option-group">
            <label class="wpbulk-checkbox-label">
                <input type="checkbox"
                       id="wpbulk-activate-after-install"
                       checked
                       aria-describedby="activate-help">
                <span class="wpbulk-checkbox-text">
                    <?php _e('Activate plugins after installation', 'wpbulk'); ?>
                </span>
            </label>
            <p class="wpbulk-help-text" id="activate-help">
                <?php _e('Automatically activate all successfully installed plugins.', 'wpbulk'); ?>
            </p>
        </div>

        <div class="wpbulk-option-group">
            <label class="wpbulk-checkbox-label">
                <input type="checkbox"
                       id="wpbulk-skip-existing"
                       checked
                       aria-describedby="skip-help">
                <span class="wpbulk-checkbox-text">
                    <?php _e('Skip already installed plugins', 'wpbulk'); ?>
                </span>
            </label>
            <p class="wpbulk-help-text" id="skip-help">
                <?php _e('Skip plugins that are already installed on this site.', 'wpbulk'); ?>
            </p>
        </div>
    </div>

    <div class="wpbulk-modal-actions">
        <div class="wpbulk-selected-info wpbulk-hidden">
            <span class="wpbulk-selected-preset-name"></span>
            <span class="wpbulk-selected-plugin-count"></span>
        </div>
    </div>
</div>

<script type="text/template" id="wpbulk-no-presets-template">
    <div class="wpbulk-no-presets">
        <div class="wpbulk-no-presets-icon">
            <?php echo \WPBulk\Core\SVG_Icons::get_icon('admin-plugins', ['size' => 'large']); ?>
        </div>
        <h3><?php _e('No Presets Available', 'wpbulk'); ?></h3>
        <p><?php _e('You haven\'t created any plugin presets yet.', 'wpbulk'); ?></p>
        <p>
            <a href="<?php echo esc_url(admin_url('admin.php?page=wpbulk-installer')); ?>" class="button button-primary">
                <?php _e('Create Your First Preset', 'wpbulk'); ?>
            </a>
        </p>
    </div>
</script>

<?php
/**
 * Helper method to get plugin display name
 * This would typically be part of the calling class
 */
if (!function_exists('get_plugin_display_name')) {
    function get_plugin_display_name($slug) {
        // Try to get from transient cache first
        $cache_key = 'wpbulk_plugin_name_' . $slug;
        $cached_name = get_transient($cache_key);

        if ($cached_name !== false) {
            return $cached_name;
        }

        // Check if plugin is already installed
        $plugins = get_plugins();
        foreach ($plugins as $plugin_file => $plugin_data) {
            if (strpos($plugin_file, $slug . '/') === 0) {
                $name = $plugin_data['Name'];
                set_transient($cache_key, $name, HOUR_IN_SECONDS);
                return $name;
            }
        }

        // Fallback to formatted slug
        $name = ucwords(str_replace(array('-', '_'), ' ', $slug));
        set_transient($cache_key, $name, HOUR_IN_SECONDS);
        return $name;
    }
}
?>