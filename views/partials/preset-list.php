<?php
/**
 * WPBulk Installer - Preset List Template
 *
 * Template for displaying preset list in settings page
 *
 * @package WPBulk
 * @subpackage Views
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Ensure $presets variable is available
if (empty($presets) || !is_array($presets)) {
    return;
}
?>

<div class="wpbulk-preset-list-container">
    <?php foreach ($presets as $preset_id => $preset) : ?>
        <?php
        // A custom preset uses generated id starting with 'preset_'
        $is_custom = is_string($preset_id) && strpos($preset_id, 'preset_') === 0;
        // Normalize plugins list
        $plugins = isset($preset['plugins']) ? (array) $preset['plugins'] : (isset($preset['slugs']) ? (array) $preset['slugs'] : []);
        ?>
        <div class="wpbulk-preset-item" data-preset-id="<?php echo esc_attr($preset_id); ?>">
            <div class="wpbulk-preset-header">
                <h4 class="wpbulk-preset-name">
                    <?php echo esc_html($preset['name']); ?>
                    <?php if (isset($preset['is_default']) && $preset['is_default']) : ?>
                        <span class="wpbulk-preset-badge wpbulk-preset-default">
                            <?php _e('Default', 'wpbulk'); ?>
                        </span>
                    <?php endif; ?>
                </h4>

                <?php if ($is_custom) : ?>
                    <div class="wpbulk-preset-actions">
                        <button type="button"
                                class="button button-small wpbulk-export-preset"
                                data-preset-id="<?php echo esc_attr($preset_id); ?>"
                                title="<?php esc_attr_e('Export preset', 'wpbulk'); ?>">
                            <?php echo \WPBulk\Core\SVG_Icons::get_icon('download', ['size' => 'small']); ?>
                        </button>

                        <button type="button"
                                class="button button-small wpbulk-edit-preset"
                                data-preset-id="<?php echo esc_attr($preset_id); ?>"
                                title="<?php esc_attr_e('Edit preset', 'wpbulk'); ?>">
                            <?php echo \WPBulk\Core\SVG_Icons::get_icon('edit', ['size' => 'small']); ?>
                        </button>

                        <button type="button"
                                class="button button-small button-link-delete wpbulk-delete-preset"
                                data-preset-id="<?php echo esc_attr($preset_id); ?>"
                                title="<?php esc_attr_e('Delete preset', 'wpbulk'); ?>">
                            <?php echo \WPBulk\Core\SVG_Icons::get_icon('trash', ['size' => 'small']); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($preset['description'])) : ?>
                <div class="wpbulk-preset-description">
                    <p><?php echo esc_html($preset['description']); ?></p>
                </div>
            <?php endif; ?>

            <div class="wpbulk-preset-meta">
                <div class="wpbulk-preset-plugins">
                    <strong><?php _e('Plugins:', 'wpbulk'); ?></strong>
                    <span class="wpbulk-plugin-count">
                        <?php
                        $plugin_count = count($plugins);
                        printf(
                            _n('%d plugin', '%d plugins', $plugin_count, 'wpbulk'),
                            $plugin_count
                        );
                        ?>
                    </span>
                </div>

                <?php if (isset($preset['created_at'])) : ?>
                    <div class="wpbulk-preset-date">
                        <strong><?php _e('Created:', 'wpbulk'); ?></strong>
                        <span><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($preset['created_at']))); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($preset['tags'])) : ?>
                    <div class="wpbulk-preset-tags">
                        <strong><?php _e('Tags:', 'wpbulk'); ?></strong>
                        <?php foreach ($preset['tags'] as $tag) : ?>
                            <span class="wpbulk-preset-tag"><?php echo esc_html($tag); ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wpbulk-preset-plugins-list">
                <details>
                    <summary><?php _e('View plugin list', 'wpbulk'); ?></summary>
                    <div class="wpbulk-plugin-list">
                        <?php if (!empty($plugins)) : ?>
                            <ul>
                                <?php foreach ($plugins as $plugin_slug) : ?>
                                    <li>
                                        <code><?php echo esc_html($plugin_slug); ?></code>
                                        <?php
                                        // Try to get plugin name from WordPress.org API (cached)
                                        $plugin_info = get_transient('wpbulk_plugin_info_' . $plugin_slug);
                                        if ($plugin_info && isset($plugin_info['name'])) {
                                            echo ' - ' . esc_html($plugin_info['name']);
                                        }
                                        ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else : ?>
                            <p class="description"><?php _e('No plugins in this preset.', 'wpbulk'); ?></p>
                        <?php endif; ?>
                    </div>
                </details>
            </div>

            <div class="wpbulk-preset-actions-bottom">
                <button type="button"
                        class="button button-primary wpbulk-install-preset"
                        data-preset-id="<?php echo esc_attr($preset_id); ?>">
                    <?php echo \WPBulk\Core\SVG_Icons::get_icon('download', ['size' => 'small']); ?>
                    <?php _e('Install Plugins', 'wpbulk'); ?>
                </button>

                <?php if ($is_custom) : ?>
                <button type="button"
                        class="button wpbulk-duplicate-preset"
                        data-preset-id="<?php echo esc_attr($preset_id); ?>">
                    <?php echo \WPBulk\Core\SVG_Icons::get_icon('admin-page', ['size' => 'small']); ?>
                    <?php _e('Duplicate', 'wpbulk'); ?>
                </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>