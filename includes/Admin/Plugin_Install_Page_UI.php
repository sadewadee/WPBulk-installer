<?php
/**
 * Plugin Install Page UI Integration
 *
 * Handles integration with WordPress plugin-install.php page
 * Adds checkbox/toggle functionality and bulk installer to plugin cards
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
 * Plugin Install Page UI Integration Class
 *
 * Integrates WPBulk functionality into WordPress plugin-install.php page
 * Provides checkbox selection and bulk installation capabilities
 *
 * @since 1.0.0
 */
class Plugin_Install_Page_UI {

    /**
     * Constructor
     *
     * Initialize the plugin install page integration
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
        // Add plugin row meta links
        add_filter('plugin_row_meta', array($this, 'add_preset_link'), 10, 4);

        // Only load on plugin-install page
        add_action('load-plugin-install.php', array($this, 'load_plugin_install_page'));

        // Load on plugins.php page for "Add to presets" functionality
        add_action('load-plugins.php', array($this, 'load_plugins_page'));

        // AJAX handlers
        add_action('wp_ajax_wpbulk_bulk_install_from_page', array($this, 'ajax_bulk_install_from_page'));
        add_action('wp_ajax_wpbulk_get_presets', array($this, 'ajax_get_presets'));
        add_action('wp_ajax_wpbulk_add_plugin_to_preset', array($this, 'ajax_add_plugin_to_preset'));
        add_action('wp_ajax_wpbulk_create_preset', array($this, 'ajax_create_preset'));
    }

    /**
     * Load plugin install page integration
     *
     * @since 1.0.0
     */
    public function load_plugin_install_page() {
        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            return;
        }

        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));

        // Add bulk installer UI
        add_action('admin_footer', array($this, 'add_bulk_installer_ui'));

        // Modify plugin cards to add checkboxes
        add_filter('plugins_api_result', array($this, 'modify_plugin_cards'), 10, 3);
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

        // Enqueue scripts and styles for plugins page
        add_action('admin_enqueue_scripts', array($this, 'enqueue_plugins_page_scripts'));
    }

    /**
     * Enqueue scripts and styles for plugins page
     *
     * @since 1.0.0
     */
    public function enqueue_plugins_page_scripts() {
        $plugin_url = plugin_dir_url(dirname(dirname(__FILE__)));

        // Enqueue styles
        wp_enqueue_style(
            'wpbulk-plugins-page',
            $plugin_url . 'assets/css/plugins-page.css',
            array(),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0'
        );

        // Enqueue SVG Icons CSS
        wp_enqueue_style(
            'wpbulk-svg-icons-plugins',
            $plugin_url . 'assets/css/svg-icons.css',
            array(),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0'
        );

        // Enqueue scripts
        wp_enqueue_script(
            'wpbulk-plugins-page',
            $plugin_url . 'assets/js/plugins-page.js',
            array('jquery', 'wp-util'),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0',
            true
        );

        // Localize script
        wp_localize_script('wpbulk-plugins-page', 'wpbulk_plugins', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'admin_url' => admin_url(),
            'nonce' => wp_create_nonce('wpbulk_plugins_nonce'),
            'strings' => array(
                'add_to_preset' => __('Add to Preset', 'wpbulk'),
                'create_new_preset' => __('Create New Preset', 'wpbulk'),
                'preset_name' => __('Preset Name', 'wpbulk'),
                'success' => __('Plugin added to preset successfully!', 'wpbulk'),
                'error' => __('Failed to add plugin to preset.', 'wpbulk'),
                'preset_created' => __('Preset created successfully!', 'wpbulk')
            )
        ));
    }

    /**
     * Enqueue scripts and styles for plugin install page
     *
     * @since 1.0.0
     */
    public function enqueue_scripts() {
        $plugin_url = plugin_dir_url(dirname(dirname(__FILE__)));

        // Enqueue styles
        wp_enqueue_style(
            'wpbulk-plugin-install',
            $plugin_url . 'assets/css/plugin-install.css',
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
            'wpbulk-plugin-install',
            $plugin_url . 'assets/js/plugin-install.js',
            array('jquery', 'wp-util'),
            defined('WPBULK_VERSION') ? WPBULK_VERSION : '1.0.0',
            true
        );

        // Localize script
        wp_localize_script('wpbulk-plugin-install', 'wpbulk_install', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpbulk_install_nonce'),
            'strings' => array(
                'select_plugins' => __('Select plugins to install', 'wpbulk'),
                'bulk_install' => __('Bulk Install Selected', 'wpbulk'),
                'installing' => __('Installing plugins...', 'wpbulk'),
                'success' => __('Installation completed successfully!', 'wpbulk'),
                'error' => __('Installation failed. Please try again.', 'wpbulk'),
                'no_plugins_selected' => __('Please select at least one plugin to install.', 'wpbulk'),
                'confirm_install' => __('Install {count} selected plugins?', 'wpbulk'),
                'activate_after_install' => __('Activate plugins after installation', 'wpbulk'),
                'save_as_preset' => __('Save selection as preset', 'wpbulk'),
                'preset_name' => __('Preset name', 'wpbulk'),
                'preset_saved' => __('Preset saved successfully!', 'wpbulk')
            )
        ));
    }

    /**
     * Add bulk installer UI to plugin install page footer
     *
     * @since 1.0.0
     */
    public function add_bulk_installer_ui() {
        ?>
        <!-- WPBulk Plugin Install Integration -->
        <div id="wpbulk-install-toolbar" class="wpbulk-toolbar wpbulk-hidden">
            <div class="wpbulk-toolbar-content">
                <div class="wpbulk-selected-count">
                    <span id="wpbulk-count">0</span> <?php _e('plugins selected', 'wpbulk'); ?>
                </div>

                <div class="wpbulk-toolbar-actions">
                    <label class="wpbulk-option">
                        <input type="checkbox" id="wpbulk-auto-activate" checked>
                        <?php _e('Auto-activate', 'wpbulk'); ?>
                    </label>

                    <button type="button" class="button" id="wpbulk-save-preset">
                        <?php _e('Save as Preset', 'wpbulk'); ?>
                    </button>

                    <button type="button" class="button button-primary" id="wpbulk-bulk-install">
                        <?php _e('Install Selected', 'wpbulk'); ?>
                    </button>

                    <button type="button" class="button wpbulk-close" id="wpbulk-clear-selection">
                        <?php _e('Clear', 'wpbulk'); ?>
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
                    <div class="wpbulk-progress-bar">
                        <div id="wpbulk-progress-fill" class="wpbulk-progress-fill"></div>
                    </div>

                    <div id="wpbulk-progress-text" class="wpbulk-progress-text">
                        <?php _e('Preparing installation...', 'wpbulk'); ?>
                    </div>

                    <div id="wpbulk-progress-log" class="wpbulk-progress-log"></div>
                </div>

                <div class="wpbulk-modal-footer">
                    <button type="button" class="button" id="wpbulk-progress-close" disabled>
                        <?php _e('Close', 'wpbulk'); ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Save Preset Modal -->
        <div id="wpbulk-preset-modal" class="wpbulk-modal wpbulk-hidden">
            <div class="wpbulk-modal-content">
                <div class="wpbulk-modal-header">
                    <h2><?php _e('Save as Preset', 'wpbulk'); ?></h2>
                    <button type="button" class="wpbulk-modal-close">&times;</button>
                </div>

                <div class="wpbulk-modal-body">
                    <form id="wpbulk-preset-form">
                        <div class="wpbulk-form-field">
                            <label for="wpbulk-preset-name"><?php _e('Preset Name', 'wpbulk'); ?></label>
                            <input type="text" id="wpbulk-preset-name" name="preset_name" required>
                        </div>

                        <div class="wpbulk-form-field">
                            <label for="wpbulk-preset-description"><?php _e('Description (optional)', 'wpbulk'); ?></label>
                            <textarea id="wpbulk-preset-description" name="preset_description" rows="3"></textarea>
                        </div>

                        <div id="wpbulk-preset-plugins" class="wpbulk-preset-plugins"></div>
                    </form>
                </div>

                <div class="wpbulk-modal-footer">
                    <button type="button" class="button" id="wpbulk-preset-cancel">
                        <?php _e('Cancel', 'wpbulk'); ?>
                    </button>
                    <button type="submit" class="button button-primary" form="wpbulk-preset-form">
                        <?php _e('Save Preset', 'wpbulk'); ?>
                    </button>
                </div>
            </div>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Add checkboxes to plugin cards
            $('.plugin-card').each(function() {
                var $card = $(this);
                var pluginSlug = $card.attr('data-slug');

                if (pluginSlug && !$card.find('.wpbulk-checkbox').length) {
                    var $checkbox = $('<div class="wpbulk-checkbox-wrapper">' +
                        '<input type="checkbox" class="wpbulk-plugin-checkbox" ' +
                        'data-slug="' + pluginSlug + '" id="wpbulk-' + pluginSlug + '">' +
                        '<label for="wpbulk-' + pluginSlug + '" class="wpbulk-checkbox-label">' +
                        '<span class="wpbulk-checkbox-icon"></span>' +
                        '</label>' +
                        '</div>');

                    $card.find('.plugin-card-top').prepend($checkbox);
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Modify plugin cards to ensure proper structure
     *
     * @param object $res Plugin API response
     * @param string $action API action
     * @param object $args API arguments
     * @return object Modified response
     * @since 1.0.0
     */
    public function modify_plugin_cards($res, $action, $args) {
        // Only modify on plugin search/browse
        if ($action !== 'query_plugins') {
            return $res;
        }

        return $res;
    }

    /**
     * Handle AJAX bulk installation from plugin install page
     *
     * @since 1.0.0
     */
    public function ajax_bulk_install_from_page() {
        // Verify nonce
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_REQUEST['nonce'] ?? '')), 'wpbulk_install_nonce')) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'wpbulk')
            ));
        }

        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to install plugins.', 'wpbulk')
            ));
        }

        // Get plugin slugs
        $plugin_slugs = isset($_REQUEST['plugins']) ? array_map('sanitize_text_field', (array) wp_unslash($_REQUEST['plugins'])) : array();
        $auto_activate = isset($_REQUEST['auto_activate']) ? (bool) $_REQUEST['auto_activate'] : false;

        if (empty($plugin_slugs)) {
            wp_send_json_error(array(
                'message' => __('No plugins selected for installation.', 'wpbulk')
            ));
        }

        // Simulate the bulk installer functionality
        // Include required files
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        $results = array();
        $success_count = 0;

        foreach ($plugin_slugs as $slug) {
            // Get plugin info from WordPress.org
            $api = plugins_api('plugin_information', array(
                'slug' => $slug,
                'fields' => array('sections' => false)
            ));

            if (is_wp_error($api) || empty($api->download_link)) {
                $results[$slug] = array(
                    'status' => 'error',
                    'message' => __('Plugin not found in repository.', 'wpbulk'),
                    'name' => $slug,
                    'slug' => $slug
                );
                continue;
            }

            // Check if already installed
            if (is_dir(WP_PLUGIN_DIR . '/' . $slug)) {
                $results[$slug] = array(
                    'status' => 'skipped',
                    'message' => __('Plugin already installed.', 'wpbulk'),
                    'name' => $api->name,
                    'slug' => $slug,
                    'version' => $api->version
                );
                continue;
            }

            // Install plugin
            $upgrader = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin());
            $installed = $upgrader->install($api->download_link);

            if (is_wp_error($installed) || !$installed) {
                $error_msg = $installed instanceof \WP_Error ? $installed->get_error_message() : __('Installation failed.', 'wpbulk');
                $results[$slug] = array(
                    'status' => 'error',
                    'message' => $error_msg,
                    'name' => $api->name,
                    'slug' => $slug,
                    'version' => $api->version
                );
                continue;
            }

            // Get plugin file for activation
            $plugin_file = $upgrader->plugin_info();

            $results[$slug] = array(
                'status' => 'installed',
                'plugin_file' => $plugin_file,
                'activated' => false,
                'name' => $api->name,
                'version' => $api->version,
                'author' => $api->author,
                'description' => $api->short_description,
                'homepage' => $api->homepage
            );

            // Auto-activate if requested
            if ($auto_activate && $plugin_file && !is_plugin_active($plugin_file)) {
                $activated = activate_plugin($plugin_file);
                if (!is_wp_error($activated)) {
                    $results[$slug]['activated'] = true;
                    $results[$slug]['status'] = 'activated';
                }
            }

            $success_count++;
        }

        wp_send_json_success(array(
            'message' => sprintf(__('%d plugins processed successfully!', 'wpbulk'), $success_count),
            'results' => $results
        ));
    }

    /**
     * Add "Add to presets" link to plugin row meta
     *
     * @since 1.0.0
     * @param array  $plugin_meta An array of the plugin's metadata
     * @param string $plugin_file Path to the plugin file relative to the plugins directory
     * @param array  $plugin_data An array of plugin data
     * @param string $status      Status filter currently applied to the plugin list
     * @return array Modified plugin meta array
     */
    public function add_preset_link($plugin_meta, $plugin_file, $plugin_data, $status) {
        // Only add link for active plugins on plugins.php page
        if (!is_admin() || !current_user_can('install_plugins')) {
            return $plugin_meta;
        }

        // Skip if not on plugins page
        $current_screen = get_current_screen();
        if (!$current_screen || $current_screen->id !== 'plugins') {
            return $plugin_meta;
        }

        // Skip our own plugin
        if (strpos($plugin_file, 'wpbulk-installer') !== false) {
            return $plugin_meta;
        }

        // Get plugin slug from directory name
        $plugin_slug = dirname($plugin_file);
        if ($plugin_slug === '.') {
            $plugin_slug = basename($plugin_file, '.php');
        }

        // Create nonce for security
        $nonce = wp_create_nonce('wpbulk_add_to_preset_' . $plugin_slug);

        // Add "Add to presets" link
        $preset_link = sprintf(
            '<a href="#" class="wpbulk-add-to-preset" data-plugin-slug="%s" data-plugin-name="%s" data-nonce="%s" title="%s">%s</a>',
            esc_attr($plugin_slug),
            esc_attr($plugin_data['Name']),
            esc_attr($nonce),
            esc_attr__('Add this plugin to a preset for bulk installation', 'wpbulk'),
            __('Add to presets', 'wpbulk')
        );

        $plugin_meta[] = $preset_link;

        return $plugin_meta;
    }

    /**
     * AJAX handler to get presets
     *
     * @since 1.0.0
     */
    public function ajax_get_presets() {
        // Check if POST data exists
        if (!isset($_POST['nonce'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Missing nonce', 'wpbulk'));
        }

        // Verify nonce
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wpbulk_plugins_nonce')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Security check failed', 'wpbulk'));
        }

        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            wp_die(__('Insufficient permissions', 'wpbulk'));
        }

        try {
            $presets_manager = new \WPBulk\Core\Presets();
            $presets = $presets_manager->get_presets();

            wp_send_json_success($presets);
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX handler to add plugin to preset
     *
     * @since 1.0.0
     */
    public function ajax_add_plugin_to_preset() {
        // Check if POST data exists
        if (!isset($_POST['nonce']) || !isset($_POST['preset_id']) || !isset($_POST['plugin_slug'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Missing required parameters', 'wpbulk'));
        }

        // Verify nonce
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wpbulk_plugins_nonce')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Security check failed', 'wpbulk'));
        }

        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            wp_die(__('Insufficient permissions', 'wpbulk'));
        }

        $preset_id = sanitize_text_field(wp_unslash($_POST['preset_id'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $plugin_slug = sanitize_text_field(wp_unslash($_POST['plugin_slug'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $plugin_name = isset($_POST['plugin_name']) ? sanitize_text_field(wp_unslash($_POST['plugin_name'])) : $plugin_slug; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated

        if (empty($preset_id) || empty($plugin_slug)) {
            wp_send_json_error(__('Missing required parameters', 'wpbulk'));
        }

        try {
            $presets_manager = new \WPBulk\Core\Presets();
            $result = $presets_manager->add_plugin_to_preset($preset_id, array(
                'slug' => $plugin_slug,
                'name' => $plugin_name
            ));

            if ($result) {
                wp_send_json_success(__('Plugin added to preset successfully', 'wpbulk'));
            } else {
                wp_send_json_error(__('Failed to add plugin to preset', 'wpbulk'));
            }
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }

    /**
     * AJAX handler to create new preset
     *
     * @since 1.0.0
     */
    public function ajax_create_preset() {
        // Check if POST data exists
        if (!isset($_POST['nonce']) || !isset($_POST['name'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Missing required parameters', 'wpbulk'));
        }

        // Verify nonce
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wpbulk_plugins_nonce')) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            wp_die(__('Security check failed', 'wpbulk'));
        }

        // Check user capabilities
        if (!current_user_can('install_plugins')) {
            wp_die(__('Insufficient permissions', 'wpbulk'));
        }

        $name = sanitize_text_field(wp_unslash($_POST['name'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $plugins = isset($_POST['plugins']) ? wp_unslash($_POST['plugins']) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated

        if (empty($name)) {
            wp_send_json_error(__('Preset name is required', 'wpbulk'));
        }

        // Sanitize plugins array
        $sanitized_plugins = array();
        if (is_array($plugins)) {
            foreach ($plugins as $plugin) {
                if (is_array($plugin) && isset($plugin['slug'])) {
                    $sanitized_plugins[] = array(
                        'slug' => sanitize_text_field($plugin['slug']),
                        'name' => isset($plugin['name']) ? sanitize_text_field($plugin['name']) : sanitize_text_field($plugin['slug'])
                    );
                }
            }
        }

        try {
            $presets_manager = new \WPBulk\Core\Presets();
            $preset_id = $presets_manager->create_preset($name, $description, $sanitized_plugins);

            if ($preset_id) {
                wp_send_json_success(array(
                    'preset_id' => $preset_id,
                    'message' => __('Preset created successfully', 'wpbulk')
                ));
            } else {
                wp_send_json_error(__('Failed to create preset', 'wpbulk'));
            }
        } catch (\Exception $e) {
            wp_send_json_error($e->getMessage());
        }
    }
}