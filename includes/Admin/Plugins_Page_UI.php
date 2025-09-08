<?php
/**
 * WPBulk Installer - Plugins Page Integration UI
 *
 * Handles integration with WordPress plugins.php page
 * Adds bulk installer functionality to existing plugins page
 *
 * @package WPBulk
 * @subpackage Admin
 * @since 1.0.0
 */

namespace WPBulk\Admin;

use WPBulk\Core\Presets;
use WPBulk\Core\Bulk_Installer;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugins Page UI Integration Class
 *
 * Integrates WPBulk functionality into WordPress plugins.php page
 * Provides modal interface for bulk installation from plugins page
 *
 * @since 1.0.0
 */
class Plugins_Page_UI {



    /**
     * Constructor
     *
     * Initialize the plugins page integration
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize WordPress hooks
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        // Only load on plugins page
        add_action('load-plugins.php', array($this, 'load_plugins_page'));

        // AJAX handlers
        add_action('wp_ajax_wpbulk_get_presets_modal', array($this, 'ajax_get_presets_modal'));
        add_action('wp_ajax_wpbulk_install_from_modal', array($this, 'ajax_install_from_modal'));
    }

    /**
     * Load plugins page integration
     *
     * @since 1.0.0
     */
    public function load_plugins_page() {
        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            return;
        }

        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));

        // Add bulk installer link
        add_action('admin_notices', array($this, 'add_bulk_installer_notice'));

        // Add modal HTML
        add_action('admin_footer', array($this, 'add_modal_html'));
    }

    /**
     * Enqueue scripts and styles for plugins page
     *
     * @since 1.0.0
     */
    public function enqueue_scripts() {
        $plugin_url = plugin_dir_url(dirname(dirname(__FILE__)));

        // Enqueue styles
        wp_enqueue_style(
            'wpbulk-plugins-integration',
            $plugin_url . 'assets/css/plugins-integration.css',
            array(),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0'
        );

        // Enqueue SVG Icons CSS
        wp_enqueue_style(
            'wpbulk-svg-icons',
            $plugin_url . 'assets/css/svg-icons.css',
            array(),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0'
        );

        // Enqueue scripts
        wp_enqueue_script(
            'wpbulk-plugins-integration',
            $plugin_url . 'assets/js/plugins-integration.js',
            array('jquery'),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0',
            true
        );

        // Localize script
        wp_localize_script('wpbulk-plugins-integration', 'wpbulk_plugins', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpbulk_plugins_nonce'),
            'strings' => array(
                'bulk_installer' => __('Bulk Installer', 'wpbulk'),
                'install_plugins' => __('Install Multiple Plugins', 'wpbulk'),
                'select_preset' => __('Select Preset', 'wpbulk'),
                'install_selected' => __('Install Selected', 'wpbulk'),
                'installing' => __('Installing...', 'wpbulk'),
                'success' => __('Installation completed successfully!', 'wpbulk'),
                'error' => __('Installation failed. Please try again.', 'wpbulk'),
                'close' => __('Close', 'wpbulk'),
                'cancel' => __('Cancel', 'wpbulk'),
                'loading' => __('Loading presets...', 'wpbulk'),
                'no_presets' => __('No presets available.', 'wpbulk'),
                'activate_after_install' => __('Activate plugins after installation', 'wpbulk')
            )
        ));
    }

    /**
     * Add bulk installer notice to plugins page
     *
     * @since 1.0.0
     */
    public function add_bulk_installer_notice() {
        ?>
        <div class="notice notice-info is-dismissible wpbulk-plugins-notice">
            <p>
                <strong><?php _e('WPBulk Installer', 'wpbulk'); ?></strong> -
                <?php _e('Need to install multiple plugins?', 'wpbulk'); ?>
                <a href="#" id="wpbulk-open-modal" class="wpbulk-trigger">
                    <?php _e('Use Bulk Installer', 'wpbulk'); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /**
     * Add modal HTML to plugins page footer
     *
     * @since 1.0.0
     */
    public function add_modal_html() {
        ?>
        <!-- WPBulk Installer Modal -->
        <div id="wpbulk-plugins-modal" class="wpbulk-modal wpbulk-hidden">
            <div class="wpbulk-modal-content">
                <div class="wpbulk-modal-header">
                    <h2><?php _e('Bulk Plugin Installer', 'wpbulk'); ?></h2>
                    <button type="button" class="wpbulk-modal-close" aria-label="<?php esc_attr_e('Close', 'wpbulk'); ?>">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="wpbulk-modal-body">
                    <div id="wpbulk-modal-content">
                        <div class="wpbulk-loading">
                            <?php _e('Loading presets...', 'wpbulk'); ?>
                        </div>
                    </div>
                </div>

                <div class="wpbulk-modal-footer">
                    <button type="button" class="button" id="wpbulk-modal-cancel">
                        <?php _e('Cancel', 'wpbulk'); ?>
                    </button>
                    <button type="button" class="button button-primary" id="wpbulk-modal-install" disabled>
                        <?php _e('Install Selected', 'wpbulk'); ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Progress Modal -->
        <div id="wpbulk-progress-modal" class="wpbulk-modal wpbulk-hidden">
            <div class="wpbulk-modal-content">
                <div class="wpbulk-modal-header">
                    <h2><?php _e('Installing Plugins', 'wpbulk'); ?></h2>
                </div>

                <div class="wpbulk-modal-body">
                    <div id="wpbulk-modal-progress-text">
                        <?php _e('Preparing installation...', 'wpbulk'); ?>
                    </div>

                    <div class="wpbulk-progress-bar">
                        <div id="wpbulk-modal-progress-fill"></div>
                    </div>

                    <div id="wpbulk-modal-progress-log"></div>
                </div>

                <div class="wpbulk-modal-footer">
                    <button type="button" class="button button-primary wpbulk-hidden" id="wpbulk-modal-close-progress">
                        <?php _e('Close', 'wpbulk'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler to get presets for modal
     *
     * @since 1.0.0
     */
    public function ajax_get_presets_modal() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_plugins_nonce')) {
            wp_die(__('Security check failed.', 'wpbulk'));
        }

        // Check capabilities
        if (!current_user_can('install_plugins')) {
            wp_die(__('You do not have permission to install plugins.', 'wpbulk'));
        }

        // Get presets
        $presets_instance = new Presets();
        $presets = $presets_instance->get_presets();

        // Ensure presets is always an array
        if (!is_array($presets)) {
            $presets = array();
        }

        if (empty($presets)) {
            wp_send_json_error(array(
                'message' => __('No presets available.', 'wpbulk')
            ));
        }

        // Generate HTML for presets
        ob_start();
        ?>
        <div class="wpbulk-modal-presets">
            <p><?php _e('Select a preset to install multiple plugins at once:', 'wpbulk'); ?></p>

            <div class="wpbulk-modal-preset-grid">
                <?php foreach ($presets as $preset_id => $preset) :
                    // Ensure preset is an array and has required keys
                    if (!is_array($preset)) {
                        continue;
                    }

                    $preset_name = isset($preset['name']) ? $preset['name'] : __('Unnamed Preset', 'wpbulk');
                    $preset_description = isset($preset['description']) ? $preset['description'] : '';
                    $preset_plugins = isset($preset['slugs']) && is_array($preset['slugs']) ? $preset['slugs'] : array();
                    $preset_created = isset($preset['created_at']) ? $preset['created_at'] : current_time('mysql');
                ?>
                    <div class="wpbulk-modal-preset-card" data-preset-id="<?php echo esc_attr($preset_id); ?>">
                        <h4><?php echo esc_html($preset_name); ?></h4>
                        <p><?php echo esc_html($preset_description); ?></p>

                        <div class="wpbulk-preset-meta">
                            <span class="wpbulk-preset-plugin-count">
                                <?php
                                $plugin_count = count($preset_plugins);
                                printf(
                                    _n('%d plugin', '%d plugins', $plugin_count, 'wpbulk'),
                                    $plugin_count
                                );
                                ?>
                            </span>
                            <span class="wpbulk-preset-date">
                                <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($preset_created))); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="wpbulk-modal-options">
                <label>
                    <input type="checkbox" id="wpbulk-activate-after-install" checked>
                    <?php _e('Activate plugins after installation', 'wpbulk'); ?>
                </label>
            </div>
        </div>
        <?php
        $html = ob_get_clean();

        wp_send_json_success(array(
            'html' => $html
        ));
    }

    /**
     * AJAX handler for installing plugins from modal
     *
     * @since 1.0.0
     */
    public function ajax_install_from_modal() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_plugins_nonce')) {
            wp_die(__('Security check failed.', 'wpbulk'));
        }

        // Check capabilities
        if (!current_user_can('install_plugins')) {
            wp_die(__('You do not have permission to install plugins.', 'wpbulk'));
        }

        // Get parameters
        $preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
        $activate_after = isset($_POST['activate_after']) && $_POST['activate_after'] === 'true';

        // Get preset
        $presets_instance = new Presets();
        $presets = $presets_instance->get_presets();

        if (!isset($presets[$preset_id])) {
            wp_send_json_error(array(
                'message' => __('Preset not found.', 'wpbulk')
            ));
        }

        $preset = $presets[$preset_id];
        $plugins = isset($preset['plugins']) && is_array($preset['plugins']) ? $preset['plugins'] : array();

        if (empty($plugins)) {
            wp_send_json_error(array(
                'message' => __('No plugins found in preset.', 'wpbulk')
            ));
        }

        // Process installation by setting up global $_POST data
        global $_POST;

        // Store original $_POST if it exists
        $original_post = isset($_POST) ? $_POST : array();

        // Set up $_POST data for AJAX handler
        $_POST = array(
            'slugs' => $plugins,
            'auto_activate' => $activate_after,
            'nonce' => wp_create_nonce('wpbulk_bulk_install_nonce')
        );

        // Call the bulk installer AJAX method
        $bulk_installer = new \WPBulk\Core\Bulk_Installer();
        ob_start();
        $bulk_installer->ajax_bulk_install();
        $output = ob_get_clean();

        // Restore original $_POST
        $_POST = $original_post;

        // Send response
        if (!empty($output)) {
            echo $output;
        } else {
            wp_send_json_success(array(
                'message' => __('Plugins installation completed.', 'wpbulk')
            ));
        }
    }
}