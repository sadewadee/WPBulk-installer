<?php
/**
 * Presets Management Class
 *
 * @package WPBulk
 * @subpackage Core
 */

namespace WPBulk\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles preset CRUD operations
 */
class Presets {

	/**
	 * Option name for storing presets
	 */
	const OPTION_NAME = 'wpbulk_presets';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpbulk_save_preset', [ $this, 'ajax_save_preset' ] );
		add_action( 'wp_ajax_wpbulk_delete_preset', [ $this, 'ajax_delete_preset' ] );
		add_action( 'wp_ajax_wpbulk_export_preset', [ $this, 'ajax_export_preset' ] );
		add_action( 'wp_ajax_wpbulk_import_preset', [ $this, 'ajax_import_preset' ] );
	}

	/**
	 * Get all presets
	 *
	 * @return array
	 */
	public function get_presets() {
		$presets = get_option( self::OPTION_NAME, [] );
		return is_array( $presets ) ? $presets : [];
	}

	/**
	 * Get single preset by ID
	 *
	 * @param string $preset_id Preset ID
	 * @return array|null
	 */
	public function get_preset( $preset_id ) {
		$presets = $this->get_presets();
		return isset( $presets[ $preset_id ] ) ? $presets[ $preset_id ] : null;
	}

	/**
	 * Create new preset
	 *
	 * @param string $name Preset name
	 * @param string $description Optional description
	 * @param array $plugins Plugin data array
	 * @param array $tags Optional tags
	 * @return string|\WP_Error Preset ID on success, WP_Error on failure
	 */
	public function create_preset( $name, $description = '', $plugins = [], $tags = [] ) {
		if ( empty( $name ) ) {
			return new \WP_Error( 'invalid_name', __( 'Preset name is required.', 'wpbulk-installer' ) );
		}

		if ( ! is_array( $plugins ) ) {
			$plugins = [];
		}
		
		// Extract slugs from plugins array
		$slugs = [];
		foreach ( $plugins as $plugin ) {
			if ( is_array( $plugin ) && isset( $plugin['slug'] ) ) {
				$slugs[] = sanitize_key( $plugin['slug'] );
			} elseif ( is_string( $plugin ) ) {
				$slugs[] = sanitize_key( $plugin );
			}
		}

		// Generate unique ID
		$preset_id = 'preset_' . wp_generate_uuid4();

		$preset_data = [
			'name' => sanitize_text_field( $name ),
			'description' => sanitize_textarea_field( $description ),
			'slugs' => array_map( 'sanitize_key', $slugs ),
			'created_at' => current_time( 'mysql' ),
			'created_by' => get_current_user_id(),
			'tags' => array_map( 'sanitize_text_field', (array) $tags ),
			'version' => '1.0'
		];

		$presets = $this->get_presets();
		$presets[ $preset_id ] = $preset_data;

		if ( update_option( self::OPTION_NAME, $presets, false ) ) {
			return $preset_id;
		}

		return new \WP_Error( 'save_failed', __( 'Failed to save preset.', 'wpbulk-installer' ) );
	}

	/**
	 * Update existing preset
	 *
	 * @param string $preset_id Preset ID
	 * @param array $data Preset data
	 * @return bool|\WP_Error
	 */
	public function update_preset( $preset_id, $data ) {
		$presets = $this->get_presets();

		if ( ! isset( $presets[ $preset_id ] ) ) {
			return new \WP_Error( 'preset_not_found', __( 'Preset not found.', 'wpbulk-installer' ) );
		}

		// Merge with existing data
		$presets[ $preset_id ] = array_merge( $presets[ $preset_id ], [
			'name' => isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : $presets[ $preset_id ]['name'],
			'description' => isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : $presets[ $preset_id ]['description'],
			'slugs' => isset( $data['slugs'] ) ? array_map( 'sanitize_key', (array) $data['slugs'] ) : $presets[ $preset_id ]['slugs'],
			'tags' => isset( $data['tags'] ) ? array_map( 'sanitize_text_field', (array) $data['tags'] ) : $presets[ $preset_id ]['tags'],
			'updated_at' => current_time( 'mysql' )
		]);

		return update_option( self::OPTION_NAME, $presets, false );
	}

	/**
	 * Delete preset
	 *
	 * @param string $preset_id Preset ID
	 * @return bool|\WP_Error
	 */
	public function delete_preset( $preset_id ) {
		$presets = $this->get_presets();

		if ( ! isset( $presets[ $preset_id ] ) ) {
			return new \WP_Error( 'preset_not_found', __( 'Preset not found.', 'wpbulk-installer' ) );
		}

		unset( $presets[ $preset_id ] );
		return update_option( self::OPTION_NAME, $presets, false );
	}

	/**
	 * Add plugin to existing preset
	 *
	 * @param string $preset_id Preset ID
	 * @param string|array $plugin Plugin slug or plugin data array
	 * @return bool|\WP_Error
	 */
	public function add_plugin_to_preset( $preset_id, $plugin ) {
		$presets = $this->get_presets();

		if ( ! isset( $presets[ $preset_id ] ) ) {
			return new \WP_Error( 'preset_not_found', __( 'Preset not found.', 'wpbulk-installer' ) );
		}

		// Handle both string slug and array format
		if ( is_array( $plugin ) && isset( $plugin['slug'] ) ) {
			$slug = sanitize_key( $plugin['slug'] );
		} elseif ( is_string( $plugin ) ) {
			$slug = sanitize_key( $plugin );
		} else {
			return new \WP_Error( 'invalid_plugin', __( 'Invalid plugin data.', 'wpbulk-installer' ) );
		}
		
		if ( empty( $slug ) ) {
			return new \WP_Error( 'invalid_slug', __( 'Invalid plugin slug.', 'wpbulk-installer' ) );
		}

		// Add slug if not already present
		if ( ! in_array( $slug, $presets[ $preset_id ]['slugs'], true ) ) {
			$presets[ $preset_id ]['slugs'][] = $slug;
			$presets[ $preset_id ]['updated_at'] = current_time( 'mysql' );
			return update_option( self::OPTION_NAME, $presets, false );
		}

		return true; // Already exists
	}

	/**
	 * Create default presets
	 */
	public function create_default_presets() {
		$existing_presets = $this->get_presets();

		// Don't create if presets already exist
		if ( ! empty( $existing_presets ) ) {
			return;
		}

	$default_presets = [
		'starter_essentials' => [
			'name' => __( 'Starter Essentials', 'wpbulk-installer' ),
			'description' => __( 'Must-have plugins for new WordPress site', 'wpbulk-installer' ),
			'slugs' => [ 'yoast-seo', 'contact-form-7', 'akismet', 'classic-editor' ],
			'tags' => [ 'starter', 'essential' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'security_fortress' => [
			'name' => __( 'Security Fortress', 'wpbulk-installer' ),
			'description' => __( 'Complete security protection suite', 'wpbulk-installer' ),
			'slugs' => [ 'wordfence', 'akismet', 'all-in-one-wp-security-and-firewall', 'limit-login-attempts-reloaded' ],
			'tags' => [ 'security', 'protection', 'firewall' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'performance_boost' => [
			'name' => __( 'Performance Boost', 'wpbulk-installer' ),
			'description' => __( 'Speed optimization and caching plugins', 'wpbulk-installer' ),
			'slugs' => [ 'wp-optimize', 'wp-fastest-cache', 'shortpixel-image-optimiser', 'perfmatters' ],
			'tags' => [ 'performance', 'speed', 'optimization', 'cache' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'content_creator' => [
			'name' => __( 'Content Creator', 'wpbulk-installer' ),
			'description' => __( 'Page builders and content management tools', 'wpbulk-installer' ),
			'slugs' => [ 'elementor', 'wpforms-lite', 'duplicate-post', 'wp-media-folder' ],
			'tags' => [ 'content', 'pagebuilder', 'forms' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'seo_powerhouse' => [
			'name' => __( 'SEO Powerhouse', 'wpbulk-installer' ),
			'description' => __( 'Complete SEO optimization suite', 'wpbulk-installer' ),
			'slugs' => [ 'wordpress-seo', 'google-site-kit', 'redirection', 'xml-sitemaps' ],
			'tags' => [ 'seo', 'analytics', 'optimization' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'ecommerce_complete' => [
			'name' => __( 'E-Commerce Complete', 'wpbulk-installer' ),
			'description' => __( 'Full WooCommerce setup with extensions', 'wpbulk-installer' ),
			'slugs' => [ 'woocommerce', 'woocommerce-payments', 'mailchimp-for-woocommerce', 'woocommerce-pdf-invoices-packing-slips' ],
			'tags' => [ 'ecommerce', 'woocommerce', 'payments' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'backup_maintenance' => [
			'name' => __( 'Backup & Maintenance', 'wpbulk-installer' ),
			'description' => __( 'Site backup and maintenance tools', 'wpbulk-installer' ),
			'slugs' => [ 'all-in-one-wp-migration', 'updraftplus', 'wp-maintenance-mode', 'health-check' ],
			'tags' => [ 'backup', 'maintenance', 'migration' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'analytics_insights' => [
			'name' => __( 'Analytics & Insights', 'wpbulk-installer' ),
			'description' => __( 'Website analytics and tracking tools', 'wpbulk-installer' ),
			'slugs' => [ 'google-analytics-for-wordpress', 'google-site-kit', 'exactmetrics', 'wp-statistics' ],
			'tags' => [ 'analytics', 'tracking', 'insights' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'business_pro' => [
			'name' => __( 'Business Pro', 'wpbulk-installer' ),
			'description' => __( 'Professional business website essentials', 'wpbulk-installer' ),
			'slugs' => [ 'yoast-seo', 'wordfence', 'wp-optimize', 'wpforms-lite', 'all-in-one-wp-migration' ],
			'tags' => [ 'business', 'professional', 'complete' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		],

		'blogger_essentials' => [
			'name' => __( 'Blogger Essentials', 'wpbulk-installer' ),
			'description' => __( 'Perfect setup for bloggers and content creators', 'wpbulk-installer' ),
			'slugs' => [ 'yoast-seo', 'akismet', 'jetpack', 'social-warfare', 'tablepress' ],
			'tags' => [ 'blog', 'content', 'social' ],
			'created_at' => current_time( 'mysql' ),
			'created_by' => 0,
			'version' => '1.0'
		]
	];
		update_option( self::OPTION_NAME, $default_presets, false );
	}

	/**
	 * AJAX handler for saving preset
	 */
	public function ajax_save_preset() {
		// Check if POST data exists
		if ( ! isset( $_POST['nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			wp_die( __( 'Missing nonce', 'wpbulk-installer' ) );
		}
		
		// Verify nonce - use the same nonce as other install operations
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wpbulk_install_nonce' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			wp_die( __( 'Security check failed', 'wpbulk-installer' ) );
		}

		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wpbulk-installer' ) ], 403 );
		}

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		
		// Handle both 'slugs' and 'plugins' parameters for backward compatibility
		$plugins = [];
		if ( isset( $_POST['plugins'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$plugins = array_map( 'sanitize_key', (array) wp_unslash( $_POST['plugins'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		} elseif ( isset( $_POST['slugs'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			$plugins = array_map( 'sanitize_key', (array) wp_unslash( $_POST['slugs'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
		}

		if ( empty( $name ) ) {
			wp_send_json_error( [ 'message' => __( 'Preset name is required.', 'wpbulk-installer' ) ], 400 );
		}

		$result = $this->create_preset( $name, $description, $plugins );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ], 400 );
		}

		wp_send_json_success( [
			'message' => __( 'Preset saved successfully!', 'wpbulk-installer' ),
			'preset_id' => $result
		] );
	}

	/**
	 * AJAX handler for deleting preset
	 */
	public function ajax_delete_preset() {
		check_ajax_referer( 'wpbulk_delete_preset_nonce', 'nonce' );

		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wpbulk-installer' ) ], 403 );
		}

		$preset_id = isset( $_POST['preset_id'] ) ? sanitize_key( wp_unslash( $_POST['preset_id'] ) ) : '';

		if ( empty( $preset_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Preset ID is required.', 'wpbulk-installer' ) ], 400 );
		}

		$result = $this->delete_preset( $preset_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ], 400 );
		}

		wp_send_json_success( [ 'message' => __( 'Preset deleted successfully!', 'wpbulk-installer' ) ] );
	}

	/**
	 * AJAX handler for exporting preset
	 */
	public function ajax_export_preset() {
		check_ajax_referer( 'wpbulk_export_preset_nonce', 'nonce' );

		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wpbulk-installer' ) ], 403 );
		}

		$preset_id = isset( $_POST['preset_id'] ) ? sanitize_key( wp_unslash( $_POST['preset_id'] ) ) : '';

		if ( empty( $preset_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Preset ID is required.', 'wpbulk-installer' ) ], 400 );
		}

		$preset = $this->get_preset( $preset_id );

		if ( ! $preset ) {
			wp_send_json_error( [ 'message' => __( 'Preset not found.', 'wpbulk-installer' ) ], 404 );
		}

		wp_send_json_success( [
			'preset' => $preset,
			'filename' => sanitize_file_name( $preset['name'] . '.json' )
		] );
	}

	/**
	 * AJAX handler for importing preset
	 */
	public function ajax_import_preset() {
		check_ajax_referer( 'wpbulk_import_preset_nonce', 'nonce' );

		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wpbulk-installer' ) ], 403 );
		}

		$preset_data = isset( $_POST['preset_data'] ) ? wp_unslash( $_POST['preset_data'] ) : '';

		if ( empty( $preset_data ) ) {
			wp_send_json_error( [ 'message' => __( 'Preset data is required.', 'wpbulk-installer' ) ], 400 );
		}

		$decoded = json_decode( $preset_data, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			wp_send_json_error( [ 'message' => __( 'Invalid JSON format.', 'wpbulk-installer' ) ], 400 );
		}

		if ( ! isset( $decoded['name'] ) || ! isset( $decoded['slugs'] ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid preset format.', 'wpbulk-installer' ) ], 400 );
		}

		$result = $this->create_preset(
			$decoded['name'],
			$decoded['slugs'],
			$decoded['description'] ?? '',
			$decoded['tags'] ?? []
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ], 400 );
		}

		wp_send_json_success( [
			'message' => __( 'Preset imported successfully!', 'wpbulk-installer' ),
			'preset_id' => $result
		] );
	}
}