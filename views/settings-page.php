<?php
/**
 * WPBulk Installer - Settings Page Template
 *
 * Main template for the settings page
 *
 * @package WPBulk
 * @subpackage Views
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current settings
$auto_activate = get_option('wpbulk_auto_activate', true);
$show_progress = get_option('wpbulk_show_progress', true);
$batch_size = get_option('wpbulk_batch_size', 5);
$cache_duration = get_option('wpbulk_cache_duration', 3600);
$enable_logging = get_option('wpbulk_enable_logging', false);

// Get presets
$presets_instance = new \WPBulk\Core\Presets();
$presets = $presets_instance->get_presets();
?>

<div class="wrap wpbulk-settings-wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

    <div class="wpbulk-settings-container">
        <div class="wpbulk-settings-main">
            <form method="post" action="options.php">
                <?php
                settings_fields('wpbulk_settings');
                do_settings_sections('wpbulk-settings');
                ?>

                <div class="wpbulk-settings-section">
                    <h2><?php _e('General Settings', 'wpbulk'); ?></h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="wpbulk_auto_activate"><?php _e('Auto-activate plugins', 'wpbulk'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox"
                                       id="wpbulk_auto_activate"
                                       name="wpbulk_auto_activate"
                                       value="1"
                                       <?php checked(1, $auto_activate); ?>>
                                <p class="description">
                                    <?php _e('Automatically activate plugins after successful installation.', 'wpbulk'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="wpbulk_show_progress"><?php _e('Show installation progress', 'wpbulk'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox"
                                       id="wpbulk_show_progress"
                                       name="wpbulk_show_progress"
                                       value="1"
                                       <?php checked(1, $show_progress); ?>>
                                <p class="description">
                                    <?php _e('Display real-time progress during bulk installation.', 'wpbulk'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="wpbulk-settings-section">
                    <h2><?php _e('Advanced Settings', 'wpbulk'); ?></h2>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="wpbulk_batch_size"><?php _e('Batch size', 'wpbulk'); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="wpbulk_batch_size"
                                       name="wpbulk_batch_size"
                                       value="<?php echo esc_attr($batch_size); ?>"
                                       min="1"
                                       max="10"
                                       class="small-text">
                                <p class="description">
                                    <?php _e('Number of plugins to install simultaneously (1-10).', 'wpbulk'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="wpbulk_cache_duration"><?php _e('Cache duration', 'wpbulk'); ?></label>
                            </th>
                            <td>
                                <input type="number"
                                       id="wpbulk_cache_duration"
                                       name="wpbulk_cache_duration"
                                       value="<?php echo esc_attr($cache_duration); ?>"
                                       min="300"
                                       step="300"
                                       class="regular-text">
                                <p class="description">
                                    <?php _e('How long to cache plugin information (in seconds).', 'wpbulk'); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="wpbulk_enable_logging"><?php _e('Debug logging', 'wpbulk'); ?></label>
                            </th>
                            <td>
                                <input type="checkbox"
                                       id="wpbulk_enable_logging"
                                       name="wpbulk_enable_logging"
                                       value="1"
                                       <?php checked(1, $enable_logging); ?>>
                                <p class="description">
                                    <?php _e('Enable debug logging for troubleshooting (may affect performance).', 'wpbulk'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="wpbulk-settings-section">
                    <h2><?php _e('Manual Plugin Installation', 'wpbulk'); ?></h2>
                    <p class="description">
                        <?php _e('Install plugins by entering their slugs manually. One plugin slug per line.', 'wpbulk'); ?>
                    </p>

                    <div class="wpbulk-manual-install-form">
                        <div class="wpbulk-form-group">
                            <label for="wpbulk-manual-plugins"><?php _e('Plugin Slugs', 'wpbulk'); ?></label>
                            <textarea id="wpbulk-manual-plugins" 
                                      class="large-text" 
                                      rows="8" 
                                      placeholder="<?php esc_attr_e('contact-form-7\nyoast-seo\nakismet\nwordpress-seo', 'wpbulk'); ?>"></textarea>
                            <p class="description">
                                <?php _e('Enter plugin slugs from WordPress.org repository, one per line. Example: contact-form-7, yoast-seo, akismet', 'wpbulk'); ?>
                            </p>
                        </div>

                        <div class="wpbulk-manual-install-actions">
                            <button type="button" class="button button-primary wpbulk-install-manual-plugins">
                                <?php echo \WPBulk\Core\SVG_Icons::get_icon('download', ['size' => 'small']); ?>
                                <?php _e('Install Plugins', 'wpbulk'); ?>
                            </button>
                            <button type="button" class="button wpbulk-validate-plugins">
                                <?php echo \WPBulk\Core\SVG_Icons::get_icon('yes', ['size' => 'small']); ?>
                                <?php _e('Validate Plugins', 'wpbulk'); ?>
                            </button>
                        </div>

                        <div id="wpbulk-manual-install-progress" class="wpbulk-progress-container" style="display: none;">
                            <div class="wpbulk-progress-bar">
                                <div class="wpbulk-progress-fill"></div>
                            </div>
                            <div class="wpbulk-progress-text">0%</div>
                        </div>

                        <div id="wpbulk-manual-install-results" class="wpbulk-install-results" style="display: none;">
                            <!-- Results will be populated here -->
                        </div>
                    </div>
                </div>

                <?php submit_button(); ?>
            </form>
        </div>

        <div class="wpbulk-settings-sidebar">
            <div class="wpbulk-preset-management">
                <h3><?php _e('Preset Management', 'wpbulk'); ?></h3>

                <div class="wpbulk-preset-actions">
                    <button type="button" class="button button-primary wpbulk-create-preset">
                        <?php echo \WPBulk\Core\SVG_Icons::get_icon('plus-alt', ['size' => 'small']); ?>
                        <?php _e('Create New Preset', 'wpbulk'); ?>
                    </button>

                    <button type="button" class="button wpbulk-import-preset">
                        <?php echo \WPBulk\Core\SVG_Icons::get_icon('upload', ['size' => 'small']); ?>
                        <?php _e('Import Preset', 'wpbulk'); ?>
                    </button>
                </div>

                <?php if (!empty($presets)) : ?>
                    <div class="wpbulk-preset-list">
                        <h4><?php _e('Existing Presets', 'wpbulk'); ?></h4>
                        <?php include 'partials/preset-list.php'; ?>
                    </div>
                <?php else : ?>
                    <div class="wpbulk-no-presets">
                        <p><?php _e('No presets created yet.', 'wpbulk'); ?></p>
                        <p class="description">
                            <?php _e('Create your first preset to quickly install groups of plugins.', 'wpbulk'); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wpbulk-cache-management">
                <h3><?php _e('Cache Management', 'wpbulk'); ?></h3>
                <p class="description">
                    <?php _e('Clear cached plugin information to refresh data from WordPress.org.', 'wpbulk'); ?>
                </p>
                <button type="button" class="button wpbulk-clear-cache">
                    <?php echo \WPBulk\Core\SVG_Icons::get_icon('update', ['size' => 'small']); ?>
                    <?php _e('Clear Cache', 'wpbulk'); ?>
                </button>
            </div>

            <div class="wpbulk-help">
                <h3><?php _e('Need Help?', 'wpbulk'); ?></h3>
                <ul>
                    <li>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=wpbulk-installer')); ?>">
                            <?php _e('Bulk Installer', 'wpbulk'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="wpbulk-help-docs">
                            <?php _e('Documentation', 'wpbulk'); ?>
                        </a>
                    </li>
                    <li>
                        <a href="#" class="wpbulk-help-support">
                            <?php _e('Support', 'wpbulk'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Create Preset Modal -->
<div id="wpbulk-create-preset-modal" class="wpbulk-modal" style="display: none;">
    <div class="wpbulk-modal-content">
        <div class="wpbulk-modal-header">
            <h3><?php _e('Create New Preset', 'wpbulk'); ?></h3>
            <button type="button" class="wpbulk-modal-close">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('no', ['size' => 'small']); ?>
            </button>
        </div>

        <div class="wpbulk-modal-body">
            <form id="wpbulk-preset-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="preset-name"><?php _e('Preset Name', 'wpbulk'); ?></label>
                        </th>
                        <td>
                            <input type="text"
                                   id="preset-name"
                                   name="preset_name"
                                   class="regular-text"
                                   required>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="preset-description"><?php _e('Description', 'wpbulk'); ?></label>
                        </th>
                        <td>
                            <textarea id="preset-description"
                                      name="preset_description"
                                      class="large-text"
                                      rows="3"></textarea>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="preset-plugins"><?php _e('Plugin Slugs', 'wpbulk'); ?></label>
                        </th>
                        <td>
                            <textarea id="preset-plugins"
                                      name="preset_plugins"
                                      class="large-text"
                                      rows="5"
                                      placeholder="<?php esc_attr_e('Enter plugin slugs, one per line (e.g., akismet, jetpack)', 'wpbulk'); ?>"
                                      required></textarea>
                            <p class="description">
                                <?php _e('Enter plugin slugs from WordPress.org repository, one per line.', 'wpbulk'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>

        <div class="wpbulk-modal-footer">
            <button type="button" class="button button-primary wpbulk-save-preset">
                <?php _e('Save Preset', 'wpbulk'); ?>
            </button>
            <button type="button" class="button wpbulk-modal-close">
                <?php _e('Cancel', 'wpbulk'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Import Preset Modal -->
<div id="wpbulk-import-preset-modal" class="wpbulk-modal" style="display: none;">
    <div class="wpbulk-modal-content">
        <div class="wpbulk-modal-header">
            <h3><?php _e('Import Preset', 'wpbulk'); ?></h3>
            <button type="button" class="wpbulk-modal-close">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('no', ['size' => 'small']); ?>
            </button>
        </div>

        <div class="wpbulk-modal-body">
            <form id="wpbulk-import-form" enctype="multipart/form-data">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="preset-file"><?php _e('Preset File', 'wpbulk'); ?></label>
                        </th>
                        <td>
                            <input type="file"
                                   id="preset-file"
                                   name="preset_file"
                                   accept=".json"
                                   required>
                            <p class="description">
                                <?php _e('Select a JSON preset file to import.', 'wpbulk'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </form>
        </div>

        <div class="wpbulk-modal-footer">
            <button type="button" class="button button-primary wpbulk-import-preset-file">
                <?php _e('Import Preset', 'wpbulk'); ?>
            </button>
            <button type="button" class="button wpbulk-modal-close">
                <?php _e('Cancel', 'wpbulk'); ?>
            </button>
        </div>
    </div>
</div>