<?php
/**
 * WPBulk Installer - Progress Modal Template
 *
 * Template for displaying installation progress modal
 *
 * @package WPBulk
 * @subpackage Views
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wpbulk-progress-container">
    <div class="wpbulk-progress-header">
        <div class="wpbulk-progress-icon">
            <div class="wpbulk-spinner" aria-hidden="true">
                <div class="wpbulk-spinner-inner"></div>
            </div>
        </div>

        <div class="wpbulk-progress-info">
            <h3 id="wpbulk-modal-progress-title">
                <?php _e('Installing Plugins', 'wpbulk'); ?>
            </h3>
            <p id="wpbulk-modal-progress-text" class="wpbulk-progress-description">
                <?php _e('Preparing installation...', 'wpbulk'); ?>
            </p>
        </div>
    </div>

    <div class="wpbulk-progress-bar-container">
        <div class="wpbulk-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <div id="wpbulk-modal-progress-fill" class="wpbulk-progress-fill"></div>
            <div class="wpbulk-progress-text-overlay">
                <span id="wpbulk-progress-percentage">0%</span>
            </div>
        </div>
    </div>

    <div class="wpbulk-progress-details">
        <div class="wpbulk-progress-stats wpbulk-hidden" id="wpbulk-progress-stats">
            <div class="wpbulk-stat-item">
                <span class="wpbulk-stat-label"><?php _e('Total:', 'wpbulk'); ?></span>
                <span class="wpbulk-stat-value" id="wpbulk-stat-total">0</span>
            </div>
            <div class="wpbulk-stat-item wpbulk-stat-success">
                <span class="wpbulk-stat-label"><?php _e('Installed:', 'wpbulk'); ?></span>
                <span class="wpbulk-stat-value" id="wpbulk-stat-installed">0</span>
            </div>
            <div class="wpbulk-stat-item wpbulk-stat-warning">
                <span class="wpbulk-stat-label"><?php _e('Skipped:', 'wpbulk'); ?></span>
                <span class="wpbulk-stat-value" id="wpbulk-stat-skipped">0</span>
            </div>
            <div class="wpbulk-stat-item wpbulk-stat-error">
                <span class="wpbulk-stat-label"><?php _e('Errors:', 'wpbulk'); ?></span>
                <span class="wpbulk-stat-value" id="wpbulk-stat-errors">0</span>
            </div>
        </div>
    </div>

    <div class="wpbulk-progress-log-container">
        <div class="wpbulk-progress-log-header">
            <h4><?php _e('Installation Log', 'wpbulk'); ?></h4>
            <button type="button" class="wpbulk-log-toggle" id="wpbulk-log-toggle" aria-expanded="false">
                <span class="wpbulk-log-toggle-text"><?php _e('Show Details', 'wpbulk'); ?></span>
                <?php echo \WPBulk\Core\SVG_Icons::get_icon('arrow-down-alt2', ['size' => 'small', 'aria-hidden' => 'true']); ?>
            </button>
        </div>

        <div class="wpbulk-progress-log wpbulk-hidden" id="wpbulk-modal-progress-log">
            <div class="wpbulk-log-content">
                <!-- Log entries will be populated here -->
            </div>
        </div>
    </div>

    <div class="wpbulk-progress-actions">
        <button type="button"
                class="button"
                id="wpbulk-modal-cancel-progress"
                class="wpbulk-hidden">
            <?php _e('Cancel Installation', 'wpbulk'); ?>
        </button>

        <button type="button"
                class="button button-primary"
                id="wpbulk-modal-close-progress"
                class="wpbulk-hidden">
            <?php _e('Close', 'wpbulk'); ?>
        </button>

        <button type="button"
                class="button button-secondary"
                id="wpbulk-modal-view-plugins"
                class="wpbulk-hidden">
            <?php _e('View Installed Plugins', 'wpbulk'); ?>
        </button>
    </div>
</div>

<!-- Success State Template -->
<script type="text/template" id="wpbulk-success-template">
    <div class="wpbulk-result-success">
        <div class="wpbulk-result-icon">
            <?php echo \WPBulk\Core\SVG_Icons::get_icon('yes-alt', ['size' => 'large', 'aria-hidden' => 'true']); ?>
        </div>
        <h3><?php _e('Installation Completed!', 'wpbulk'); ?></h3>
        <p class="wpbulk-result-summary"></p>

        <div class="wpbulk-result-actions">
            <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="button button-primary">
                <?php _e('View Plugins', 'wpbulk'); ?>
            </a>
            <button type="button" class="button" id="wpbulk-close-success">
                <?php _e('Close', 'wpbulk'); ?>
            </button>
        </div>
    </div>
</script>

<!-- Error State Template -->
<script type="text/template" id="wpbulk-error-template">
    <div class="wpbulk-result-error">
        <div class="wpbulk-result-icon">
            <?php echo \WPBulk\Core\SVG_Icons::get_icon('warning', ['size' => 'large', 'aria-hidden' => 'true']); ?>
        </div>
        <h3><?php _e('Installation Failed', 'wpbulk'); ?></h3>
        <p class="wpbulk-error-message"></p>

        <div class="wpbulk-result-actions">
            <button type="button" class="button button-primary" id="wpbulk-retry-installation">
                <?php _e('Retry Installation', 'wpbulk'); ?>
            </button>
            <button type="button" class="button" id="wpbulk-close-error">
                <?php _e('Close', 'wpbulk'); ?>
            </button>
        </div>
    </div>
</script>

<!-- Individual Plugin Status Template -->
<script type="text/template" id="wpbulk-plugin-status-template">
    <div class="wpbulk-plugin-status {{status}}">
        <div class="wpbulk-plugin-info">
            <div class="wpbulk-plugin-icon">
                <i class="dashicons {{icon}}" aria-hidden="true"></i>
            </div>
            <div class="wpbulk-plugin-details">
                <strong class="wpbulk-plugin-name">{{name}}</strong>
                <span class="wpbulk-plugin-slug">{{slug}}</span>
            </div>
        </div>
        <div class="wpbulk-plugin-result">
            <span class="wpbulk-status-text">{{message}}</span>
            <span class="wpbulk-status-badge">{{status_label}}</span>
        </div>
    </div>
</script>