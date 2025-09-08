<?php
/**
 * Plugin Slug Validator Class
 *
 * @package WPBulk
 * @subpackage Core
 */

namespace WPBulk\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin slug validation against WordPress.org repository
 */
class Validator {

	/**
	 * Cache expiration time (1 hour)
	 */
	const CACHE_EXPIRATION = HOUR_IN_SECONDS;

	/**
	 * Validate if plugin exists in WordPress.org repository
	 *
	 * @param string $slug Plugin slug
	 * @return bool
	 */
	public static function is_repo_plugin( $slug ) {
		$slug = sanitize_key( $slug );

		if ( empty( $slug ) ) {
			return false;
		}

		// Check cache first
		$cache_key = 'wpbulk_repo_check_' . $slug;
		$cached = get_transient( $cache_key );

		if ( false !== $cached ) {
			return (bool) $cached;
		}

		// Query plugins_api
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$api = plugins_api( 'plugin_information', [
			'slug' => $slug,
			'fields' => [ 'sections' => false, 'download_link' => true ]
		]);

		$is_valid = ! is_wp_error( $api ) && ! empty( $api->download_link );

		// Cache result
		set_transient( $cache_key, $is_valid, self::CACHE_EXPIRATION );

		return $is_valid;
	}

	/**
	 * Validate multiple plugin slugs
	 *
	 * @param array $slugs Array of plugin slugs
	 * @return array Array with slug as key and validation result as value
	 */
	public static function validate_slugs( $slugs ) {
		if ( ! is_array( $slugs ) ) {
			return [];
		}

		$results = [];

		foreach ( $slugs as $slug ) {
			$results[ $slug ] = self::is_repo_plugin( $slug );
		}

		return $results;
	}

	/**
	 * Get plugin information from WordPress.org
	 *
	 * @param string $slug Plugin slug
	 * @return array|\WP_Error Plugin information or WP_Error on failure
	 */
	public static function get_plugin_info( $slug ) {
		$slug = sanitize_key( $slug );

		if ( empty( $slug ) ) {
			return new \WP_Error( 'invalid_slug', __( 'Invalid plugin slug.', 'wpbulk-installer' ) );
		}

		// Check cache first
		$cache_key = 'wpbulk_plugin_info_' . $slug;
		$cached = get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		// Query plugins_api
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$api = plugins_api( 'plugin_information', [
			'slug' => $slug,
			'fields' => [
				'short_description' => true,
				'description' => false,
				'sections' => false,
				'tested' => true,
				'requires' => true,
				'rating' => true,
				'downloaded' => true,
				'download_link' => true,
				'last_updated' => true,
				'homepage' => true,
				'tags' => true,
				'screenshots' => false
			]
		]);

		if ( is_wp_error( $api ) ) {
			return $api;
		}

		// Cache result for 1 hour
		set_transient( $cache_key, $api, self::CACHE_EXPIRATION );

		return $api;
	}

	/**
	 * Clear validation cache for specific slug
	 *
	 * @param string $slug Plugin slug
	 */
	public static function clear_cache( $slug ) {
		$slug = sanitize_key( $slug );

		if ( empty( $slug ) ) {
			return;
		}

		delete_transient( 'wpbulk_repo_check_' . $slug );
		delete_transient( 'wpbulk_plugin_info_' . $slug );
	}

	/**
	 * Clear all validation cache
	 */
	public static function clear_all_cache() {
		global $wpdb;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				'_transient_wpbulk_repo_check_%',
				'_transient_wpbulk_plugin_info_%'
			)
		);
	}

	/**
	 * Sanitize and validate plugin slug format
	 *
	 * @param string $slug Plugin slug
	 * @return string|false Sanitized slug or false if invalid
	 */
	public static function sanitize_slug( $slug ) {
		$slug = sanitize_key( $slug );

		// Basic validation: slug should contain only lowercase letters, numbers, and hyphens
		if ( empty( $slug ) || ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			return false;
		}

		// Slug should not start or end with hyphen
		if ( strpos( $slug, '-' ) === 0 || strrpos( $slug, '-' ) === strlen( $slug ) - 1 ) {
			return false;
		}

		// Slug should not contain consecutive hyphens
		if ( strpos( $slug, '--' ) !== false ) {
			return false;
		}

		return $slug;
	}

	/**
	 * Extract plugin slug from plugin file path
	 *
	 * @param string $plugin_file Plugin file path (e.g., 'akismet/akismet.php')
	 * @return string|false Plugin slug or false if invalid
	 */
	public static function extract_slug_from_file( $plugin_file ) {
		if ( empty( $plugin_file ) || ! is_string( $plugin_file ) ) {
			return false;
		}

		$parts = explode( '/', $plugin_file );

		if ( empty( $parts[0] ) ) {
			return false;
		}

		return self::sanitize_slug( $parts[0] );
	}

	/**
	 * Check if plugin is already installed
	 *
	 * @param string $slug Plugin slug
	 * @return bool
	 */
	public static function is_plugin_installed( $slug ) {
		$slug = self::sanitize_slug( $slug );

		if ( ! $slug ) {
			return false;
		}

		$plugins = get_plugins();

		foreach ( $plugins as $plugin_file => $plugin_data ) {
			if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if plugin is active
	 *
	 * @param string $slug Plugin slug
	 * @return bool
	 */
	public static function is_plugin_active( $slug ) {
		$slug = self::sanitize_slug( $slug );

		if ( ! $slug ) {
			return false;
		}

		$plugins = get_plugins();

		foreach ( $plugins as $plugin_file => $plugin_data ) {
			if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
				return is_plugin_active( $plugin_file );
			}
		}

		return false;
	}
}