<?php
/**
 * Settings Page Class
 *
 * @package WPBulk
 * @subpackage Admin
 */

namespace WPBulk\Admin;

use WPBulk\Core\Presets;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the settings page for WPBulk Installer
 */
class Settings_Page {

	/**
	 * Page slug
	 */
	const PAGE_SLUG = 'wpbulk-settings';

	/**
	 * Option group
	 */
	const OPTION_GROUP = 'wpbulk_settings';

	/**
	 * Initialize the settings page
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'wp_ajax_wpbulk_save_preset', [ $this, 'ajax_save_preset' ] );
		add_action( 'wp_ajax_wpbulk_delete_preset', [ $this, 'ajax_delete_preset' ] );
		add_action( 'wp_ajax_wpbulk_clear_cache', [ $this, 'ajax_clear_cache' ] );
		add_action( 'wp_ajax_wpbulk_export_preset', [ $this, 'ajax_export_preset' ] );
		add_action( 'wp_ajax_wpbulk_import_preset', [ $this, 'ajax_import_preset' ] );
		add_action( 'wp_ajax_wpbulk_save_settings', [ $this, 'ajax_save_settings' ] );
	}

	/**
	 * Add admin menu page - Disabled, using wpbulk-installer as main page
	 */
	public function add_admin_menu() {
		// Menu registration disabled - using wpbulk-installer as main page with tabs
		// add_submenu_page(
		//	'tools.php',
		//	__( 'WPBulk Settings', 'wpbulk-installer' ),
		//	__( 'WPBulk Settings', 'wpbulk-installer' ),
		//	'manage_options',
		//	self::PAGE_SLUG,
		//	[ $this, 'render_page' ]
		// );
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		// Register settings
		register_setting( self::OPTION_GROUP, 'wpbulk_auto_activate', [
			'type' => 'boolean',
			'default' => true,
			'sanitize_callback' => 'rest_sanitize_boolean'
		]);

		register_setting( self::OPTION_GROUP, 'wpbulk_show_progress', [
			'type' => 'boolean',
			'default' => true,
			'sanitize_callback' => 'rest_sanitize_boolean'
		]);

		register_setting( self::OPTION_GROUP, 'wpbulk_cache_duration', [
			'type' => 'integer',
			'default' => 3600,
			'sanitize_callback' => 'absint'
		]);

		register_setting( self::OPTION_GROUP, 'wpbulk_batch_size', [
			'type' => 'integer',
			'default' => 5,
			'sanitize_callback' => [ $this, 'sanitize_batch_size' ]
		]);

		register_setting( self::OPTION_GROUP, 'wpbulk_enable_logging', [
			'type' => 'boolean',
			'default' => false,
			'sanitize_callback' => 'rest_sanitize_boolean'
		]);

		// Add settings sections
		add_settings_section(
			'wpbulk_general',
			__( 'General Settings', 'wpbulk-installer' ),
			[ $this, 'general_section_callback' ],
			self::PAGE_SLUG
		);

		add_settings_section(
			'wpbulk_presets',
			__( 'Preset Management', 'wpbulk-installer' ),
			[ $this, 'presets_section_callback' ],
			self::PAGE_SLUG
		);

		add_settings_section(
			'wpbulk_advanced',
			__( 'Advanced Settings', 'wpbulk-installer' ),
			[ $this, 'advanced_section_callback' ],
			self::PAGE_SLUG
		);

		// Add settings fields
		add_settings_field(
			'wpbulk_auto_activate',
			__( 'Auto-activate plugins', 'wpbulk-installer' ),
			[ $this, 'auto_activate_field' ],
			self::PAGE_SLUG,
			'wpbulk_general'
		);

		add_settings_field(
			'wpbulk_show_progress',
			__( 'Show installation progress', 'wpbulk-installer' ),
			[ $this, 'show_progress_field' ],
			self::PAGE_SLUG,
			'wpbulk_general'
		);

		add_settings_field(
			'wpbulk_batch_size',
			__( 'Batch size', 'wpbulk-installer' ),
			[ $this, 'batch_size_field' ],
			self::PAGE_SLUG,
			'wpbulk_advanced'
		);

		add_settings_field(
			'wpbulk_cache_duration',
			__( 'Cache duration (seconds)', 'wpbulk-installer' ),
			[ $this, 'cache_duration_field' ],
			self::PAGE_SLUG,
			'wpbulk_advanced'
		);

		add_settings_field(
			'wpbulk_enable_logging',
			__( 'Enable debug logging', 'wpbulk-installer' ),
			[ $this, 'enable_logging_field' ],
			self::PAGE_SLUG,
			'wpbulk_advanced'
		);
	}

	/**
	 * Enqueue scripts and styles
	 *
	 * @param string $hook_suffix Current admin page hook suffix
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		// Get plugin URL
		$plugin_url = plugin_dir_url( dirname( dirname( __FILE__ ) ) );

		// Enqueue CSS
		wp_enqueue_style(
			'wpbulk-settings',
			$plugin_url . 'assets/css/settings.css',
			[],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0'
		);

		// Enqueue SVG Icons CSS
		wp_enqueue_style(
			'wpbulk-svg-icons-settings',
			$plugin_url . 'assets/css/svg-icons.css',
			[],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0'
		);

		// Enqueue JS
		wp_enqueue_script(
			'wpbulk-settings',
			$plugin_url . 'assets/js/settings.js',
			[ 'jquery', 'wp-util' ],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0',
			true
		);

		// Localize script
		wp_localize_script( 'wpbulk-settings', 'wpbulkSettings', [
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'wpbulk_nonce' ),
			'strings' => [
				'confirm_delete' => __( 'Are you sure you want to delete this preset?', 'wpbulk-installer' ),
				'preset_saved' => __( 'Preset saved successfully!', 'wpbulk-installer' ),
				'preset_deleted' => __( 'Preset deleted successfully!', 'wpbulk-installer' ),
				'cache_cleared' => __( 'Cache cleared successfully!', 'wpbulk-installer' ),
				'error' => __( 'An error occurred. Please try again.', 'wpbulk-installer' ),
				'loading' => __( 'Loading...', 'wpbulk-installer' )
			]
		]);
	}

	/**
	 * Render the settings page
	 */
	public function render_page() {
		// Check user capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'wpbulk-installer' ) );
		}

		// Get presets
		$presets_instance = new Presets();
		$presets = $presets_instance->get_presets();

		// Include the settings page template
		$template_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'views/settings-page.php';
		if ( file_exists( $template_path ) ) {
			include $template_path;
		} else {
			echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Settings template not found.', 'wpbulk-installer' ) . '</p></div>';
			echo '</div>';
	}

	}

	/**
	 * Section callbacks
	 */
	public function general_section_callback() {
		echo '<p>' . esc_html__( 'Configure general behavior of the bulk installer.', 'wpbulk-installer' ) . '</p>';
	}

	public function presets_section_callback() {
		echo '<p>' . esc_html__( 'Manage plugin presets for quick installation.', 'wpbulk-installer' ) . '</p>';
	}

	public function advanced_section_callback() {
		echo '<p>' . esc_html__( 'Advanced settings for performance and debugging.', 'wpbulk-installer' ) . '</p>';
	}

	/**
	 * Field callbacks
	 */
	public function auto_activate_field() {
		$value = get_option( 'wpbulk_auto_activate', true );
		echo '<input type="checkbox" name="wpbulk_auto_activate" value="1" ' . checked( 1, $value, false ) . '>';
		echo '<p class="description">' . esc_html__( 'Automatically activate plugins after installation.', 'wpbulk-installer' ) . '</p>';
	}

	public function show_progress_field() {
		$value = get_option( 'wpbulk_show_progress', true );
		echo '<input type="checkbox" name="wpbulk_show_progress" value="1" ' . checked( 1, $value, false ) . '>';
		echo '<p class="description">' . esc_html__( 'Show real-time installation progress.', 'wpbulk-installer' ) . '</p>';
	}

	public function batch_size_field() {
		$value = get_option( 'wpbulk_batch_size', 5 );
		echo '<input type="number" name="wpbulk_batch_size" value="' . esc_attr( $value ) . '" min="1" max="20" class="small-text">';
		echo '<p class="description">' . esc_html__( 'Number of plugins to install simultaneously (1-20).', 'wpbulk-installer' ) . '</p>';
	}

	public function cache_duration_field() {
		$value = get_option( 'wpbulk_cache_duration', 3600 );
		echo '<input type="number" name="wpbulk_cache_duration" value="' . esc_attr( $value ) . '" min="300" class="regular-text">';
		echo '<p class="description">' . esc_html__( 'How long to cache plugin validation results (minimum 300 seconds).', 'wpbulk-installer' ) . '</p>';
	}

	public function enable_logging_field() {
		$value = get_option( 'wpbulk_enable_logging', false );
		echo '<input type="checkbox" name="wpbulk_enable_logging" value="1" ' . checked( 1, $value, false ) . '>';
		echo '<p class="description">' . esc_html__( 'Enable debug logging for troubleshooting.', 'wpbulk-installer' ) . '</p>';
	}

	/**
	 * Sanitize batch size
	 *
	 * @param int $value Input value
	 * @return int Sanitized value
	 */
	public function sanitize_batch_size( $value ) {
		$value = absint( $value );
		return max( 1, min( 20, $value ) );
	}

	/**
	 * AJAX handler to save preset
	 */
	public function ajax_save_preset() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$name = sanitize_text_field( $_POST['name'] ?? '' );
		$description = sanitize_textarea_field( $_POST['description'] ?? '' );
		$plugins_input = sanitize_textarea_field( $_POST['plugins'] ?? '' );

		if ( empty( $name ) || empty( $plugins_input ) ) {
			wp_send_json_error( __( 'Name and plugins are required.', 'wpbulk-installer' ) );
		}

		// Parse plugins
		$plugins = array_filter( array_map( 'trim', explode( "\n", $plugins_input ) ) );

		if ( empty( $plugins ) ) {
			wp_send_json_error( __( 'At least one plugin is required.', 'wpbulk-installer' ) );
		}

		$presets_instance = new Presets();
		$result = $presets_instance->create_preset( $name, $description, $plugins );

		if ( $result ) {
			wp_send_json_success( __( 'Preset saved successfully!', 'wpbulk-installer' ) );
		} else {
			wp_send_json_error( __( 'Failed to save preset.', 'wpbulk-installer' ) );
		}
	}

	/**
	 * AJAX handler to delete preset
	 */
	public function ajax_delete_preset() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$preset_id = sanitize_text_field( $_POST['preset_id'] ?? '' );

		if ( empty( $preset_id ) ) {
			wp_send_json_error( __( 'Preset ID is required.', 'wpbulk-installer' ) );
		}

		$presets_instance = new Presets();
		$result = $presets_instance->delete_preset( $preset_id );

		if ( $result ) {
			wp_send_json_success( __( 'Preset deleted successfully!', 'wpbulk-installer' ) );
		} else {
			wp_send_json_error( __( 'Failed to delete preset.', 'wpbulk-installer' ) );
		}
	}

	/**
	 * AJAX handler to clear cache
	 */
	public function ajax_clear_cache() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		\WPBulk\Core\Validator::clear_all_cache();

		wp_send_json_success( __( 'Cache cleared successfully!', 'wpbulk-installer' ) );
	}

	/**
	 * AJAX handler to export preset
	 */
	public function ajax_export_preset() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$preset_id = sanitize_text_field( $_POST['preset_id'] ?? '' );

		if ( empty( $preset_id ) ) {
			wp_send_json_error( __( 'Preset ID is required.', 'wpbulk-installer' ) );
		}

		$presets_instance = new Presets();
		$preset = $presets_instance->get_preset( $preset_id );

		if ( ! $preset ) {
			wp_send_json_error( __( 'Preset not found.', 'wpbulk-installer' ) );
		}

		$preset['export_date'] = current_time( 'mysql' );
		$preset['export_version'] = defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0';

		wp_send_json_success( $preset );
	}

	/**
	 * AJAX handler to import preset
	 */
	public function ajax_import_preset() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$preset_data = sanitize_textarea_field( $_POST['preset_data'] ?? '' );

		if ( empty( $preset_data ) ) {
			wp_send_json_error( __( 'No preset data provided.', 'wpbulk-installer' ) );
		}

		$preset = json_decode( $preset_data, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			wp_send_json_error( __( 'Invalid JSON format.', 'wpbulk-installer' ) );
		}

		// Validate required fields
		if ( ! isset( $preset['name'] ) || ! isset( $preset['plugins'] ) ) {
			wp_send_json_error( __( 'Invalid preset format. Missing required fields.', 'wpbulk-installer' ) );
		}

		// Sanitize preset data
		$clean_preset = array(
			'name' => sanitize_text_field( $preset['name'] ),
			'description' => sanitize_textarea_field( $preset['description'] ?? '' ),
			'plugins' => array_map( 'sanitize_text_field', $preset['plugins'] ),
			'created_at' => current_time( 'mysql' )
		);

		$presets_instance = new Presets();
		$result = $presets_instance->create_preset(
			$clean_preset['name'],
			$clean_preset['description'],
			$clean_preset['plugins']
		);

		if ( $result ) {
			wp_send_json_success( __( 'Preset imported successfully!', 'wpbulk-installer' ) );
		} else {
			wp_send_json_error( __( 'Failed to import preset.', 'wpbulk-installer' ) );
		}
	}

	/**
	 * AJAX handler to save settings
	 */
	public function ajax_save_settings() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$settings = $_POST['settings'] ?? array();

		// Sanitize and save each setting
		$valid_settings = array(
			'wpbulk_auto_activate' => 'boolean',
			'wpbulk_show_progress' => 'boolean',
			'wpbulk_batch_size' => 'integer',
			'wpbulk_cache_duration' => 'integer',
			'wpbulk_enable_logging' => 'boolean'
		);

		foreach ( $valid_settings as $setting => $type ) {
			if ( isset( $settings[ $setting ] ) ) {
				$value = $settings[ $setting ];

				switch ( $type ) {
					case 'boolean':
						$value = (bool) $value;
						break;
					case 'integer':
						$value = (int) $value;
						// Apply specific validation
						if ( $setting === 'wpbulk_batch_size' ) {
							$value = max( 1, min( 20, $value ) );
						} elseif ( $setting === 'wpbulk_cache_duration' ) {
							$value = max( 300, $value );
						}
						break;
					default:
						$value = sanitize_text_field( $value );
				}

				update_option( $setting, $value );
			}
		}

		wp_send_json_success( __( 'Settings saved successfully!', 'wpbulk-installer' ) );
	}
}