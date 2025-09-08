<?php
/**
 * WPBulk Installer - Installation Results Template
 *
 * Template for displaying installation results and summary
 *
 * @package WPBulk
 * @subpackage Views
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get results data (passed from controller)
$results = isset($results) ? $results : array();
$total_plugins = isset($total_plugins) ? $total_plugins : 0;
$successful_installs = isset($successful_installs) ? $successful_installs : 0;
$failed_installs = isset($failed_installs) ? $failed_installs : 0;
$skipped_plugins = isset($skipped_plugins) ? $skipped_plugins : 0;
$preset_name = isset($preset_name) ? $preset_name : '';
?>

<div class="wpbulk-results-container">
    <div class="wpbulk-results-header">
        <?php if ($failed_installs === 0): ?>
            <div class="wpbulk-results-icon wpbulk-success">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('yes-alt', ['size' => 'large', 'aria-hidden' => 'true']); ?>
            </div>
            <h3 class="wpbulk-results-title">
                <?php _e('Installation Completed Successfully!', 'wpbulk'); ?>
            </h3>
        <?php elseif ($successful_installs > 0): ?>
            <div class="wpbulk-results-icon wpbulk-partial">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('warning', ['size' => 'large', 'aria-hidden' => 'true']); ?>
            </div>
            <h3 class="wpbulk-results-title">
                <?php _e('Installation Completed with Issues', 'wpbulk'); ?>
            </h3>
        <?php else: ?>
            <div class="wpbulk-results-icon wpbulk-error">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('dismiss', ['size' => 'large', 'aria-hidden' => 'true']); ?>
            </div>
            <h3 class="wpbulk-results-title">
                <?php _e('Installation Failed', 'wpbulk'); ?>
            </h3>
        <?php endif; ?>

        <?php if (!empty($preset_name)): ?>
            <p class="wpbulk-preset-info">
                <?php printf(__('Preset: %s', 'wpbulk'), '<strong>' . esc_html($preset_name) . '</strong>'); ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="wpbulk-results-summary">
        <div class="wpbulk-summary-stats">
            <div class="wpbulk-stat-card wpbulk-stat-total">
                <div class="wpbulk-stat-number"><?php echo esc_html($total_plugins); ?></div>
                <div class="wpbulk-stat-label"><?php _e('Total Plugins', 'wpbulk'); ?></div>
            </div>

            <?php if ($successful_installs > 0): ?>
                <div class="wpbulk-stat-card wpbulk-stat-success">
                    <div class="wpbulk-stat-number"><?php echo esc_html($successful_installs); ?></div>
                    <div class="wpbulk-stat-label"><?php _e('Successfully Installed', 'wpbulk'); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($skipped_plugins > 0): ?>
                <div class="wpbulk-stat-card wpbulk-stat-skipped">
                    <div class="wpbulk-stat-number"><?php echo esc_html($skipped_plugins); ?></div>
                    <div class="wpbulk-stat-label"><?php _e('Already Installed', 'wpbulk'); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($failed_installs > 0): ?>
                <div class="wpbulk-stat-card wpbulk-stat-error">
                    <div class="wpbulk-stat-number"><?php echo esc_html($failed_installs); ?></div>
                    <div class="wpbulk-stat-label"><?php _e('Failed to Install', 'wpbulk'); ?></div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($total_plugins > 0): ?>
            <div class="wpbulk-success-rate">
                <?php
                $success_rate = round(($successful_installs / $total_plugins) * 100);
                $success_class = $success_rate >= 80 ? 'high' : ($success_rate >= 50 ? 'medium' : 'low');
                ?>
                <div class="wpbulk-success-rate-bar">
                    <div class="wpbulk-success-rate-fill wpbulk-success-<?php echo esc_attr($success_class); ?>"
                         style="width: <?php echo esc_attr($success_rate); ?>%"></div>
                </div>
                <div class="wpbulk-success-rate-text">
                    <?php printf(__('Success Rate: %d%%', 'wpbulk'), $success_rate); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($results)): ?>
        <div class="wpbulk-results-details">
            <div class="wpbulk-details-header">
                <h4><?php _e('Installation Details', 'wpbulk'); ?></h4>
                <div class="wpbulk-filter-tabs">
                    <button type="button" class="wpbulk-filter-tab active" data-filter="all">
                        <?php _e('All', 'wpbulk'); ?> (<?php echo esc_html($total_plugins); ?>)
                    </button>
                    <?php if ($successful_installs > 0): ?>
                        <button type="button" class="wpbulk-filter-tab" data-filter="success">
                            <?php _e('Success', 'wpbulk'); ?> (<?php echo esc_html($successful_installs); ?>)
                        </button>
                    <?php endif; ?>
                    <?php if ($skipped_plugins > 0): ?>
                        <button type="button" class="wpbulk-filter-tab" data-filter="skipped">
                            <?php _e('Skipped', 'wpbulk'); ?> (<?php echo esc_html($skipped_plugins); ?>)
                        </button>
                    <?php endif; ?>
                    <?php if ($failed_installs > 0): ?>
                        <button type="button" class="wpbulk-filter-tab" data-filter="error">
                            <?php _e('Errors', 'wpbulk'); ?> (<?php echo esc_html($failed_installs); ?>)
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="wpbulk-plugin-results">
                <?php foreach ($results as $plugin_slug => $result): ?>
                    <?php
                    $status = isset($result['status']) ? $result['status'] : 'unknown';
                    $message = isset($result['message']) ? $result['message'] : '';
                    $plugin_name = isset($result['name']) ? $result['name'] : $plugin_slug;
                    $version = isset($result['version']) ? $result['version'] : '';
                    $activated = isset($result['activated']) ? $result['activated'] : false;

                    $status_class = '';
                    $status_icon = '';
                    $status_label = '';

                    switch ($status) {
                        case 'success':
                            $status_class = 'wpbulk-plugin-success';
                            $status_icon = 'yes-alt';
                            $status_label = __('Installed', 'wpbulk');
                            break;
                        case 'skipped':
                            $status_class = 'wpbulk-plugin-skipped';
                            $status_icon = 'minus';
                            $status_label = __('Skipped', 'wpbulk');
                            break;
                        case 'error':
                            $status_class = 'wpbulk-plugin-error';
                            $status_icon = 'warning';
                            $status_label = __('Failed', 'wpbulk');
                            break;
                        default:
                            $status_class = 'wpbulk-plugin-unknown';
                            $status_icon = 'editor-help';
                            $status_label = __('Unknown', 'wpbulk');
                    }
                    ?>

                    <div class="wpbulk-plugin-result <?php echo esc_attr($status_class); ?>" data-status="<?php echo esc_attr($status); ?>">
                        <div class="wpbulk-plugin-info">
                            <div class="wpbulk-plugin-icon">
                                <?php echo \WPBulk\Core\SVG_Icons::get_icon($status_icon, ['size' => 'small', 'aria-hidden' => 'true']); ?>
                            </div>

                            <div class="wpbulk-plugin-details">
                                <div class="wpbulk-plugin-name">
                                    <?php echo esc_html($plugin_name); ?>
                                    <?php if (!empty($version)): ?>
                                        <span class="wpbulk-plugin-version">v<?php echo esc_html($version); ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="wpbulk-plugin-slug">
                                    <?php echo esc_html($plugin_slug); ?>
                                </div>

                                <?php if (!empty($message)): ?>
                                    <div class="wpbulk-plugin-message">
                                        <?php echo esc_html($message); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="wpbulk-plugin-status">
                            <span class="wpbulk-status-badge wpbulk-status-<?php echo esc_attr($status); ?>">
                                <?php echo esc_html($status_label); ?>
                            </span>

                            <?php if ($status === 'success' && $activated): ?>
                                <span class="wpbulk-activation-badge">
                                    <?php _e('Activated', 'wpbulk'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="wpbulk-results-actions">
        <?php if ($successful_installs > 0): ?>
            <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="button button-primary">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('admin-plugins', ['size' => 'small', 'aria-hidden' => 'true']); ?>
                <?php _e('View Installed Plugins', 'wpbulk'); ?>
            </a>
        <?php endif; ?>

        <?php if ($failed_installs > 0): ?>
            <button type="button" class="button button-secondary" id="wpbulk-retry-failed">
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('update', ['size' => 'small', 'aria-hidden' => 'true']); ?>
                <?php _e('Retry Failed Installations', 'wpbulk'); ?>
            </button>
        <?php endif; ?>

        <button type="button" class="button" id="wpbulk-close-results">
            <?php _e('Close', 'wpbulk'); ?>
        </button>

        <button type="button" class="button button-secondary" id="wpbulk-export-results">
            <?php echo \WPBulk\Core\SVG_Icons::get_icon('download', ['size' => 'small', 'aria-hidden' => 'true']); ?>
            <?php _e('Export Results', 'wpbulk'); ?>
        </button>
    </div>
</div>