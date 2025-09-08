<?php
/**
 * Bulk Installer Core Class
 *
 * @package WPBulk
 * @subpackage Core
 */

namespace WPBulk\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles bulk plugin installation functionality
 */
class Bulk_Installer {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpbulk_bulk_install', [ $this, 'ajax_bulk_install' ] );
	}

	/**
	 * AJAX handler for bulk installation
	 */
	public function ajax_bulk_install() {
		check_ajax_referer( 'wpbulk_bulk_install_nonce', 'nonce' );

		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( [ 'message' => __( 'Insufficient permissions.', 'wpbulk-installer' ) ], 403 );
		}

		$slugs = isset( $_POST['slugs'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['slugs'] ) ) : [];
		$auto_activate = isset( $_POST['auto_activate'] ) ? (bool) $_POST['auto_activate'] : false;

		if ( empty( $slugs ) ) {
			wp_send_json_error( [ 'message' => __( 'No plugins selected.', 'wpbulk-installer' ) ], 400 );
		}

		// Include required files
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$results = [];
		$current = 0;
		$total = count( $slugs );

		foreach ( $slugs as $slug ) {
			$current++;

			// Send progress update
			$this->send_progress_update( $slug, 'installing', $current, $total );

			// Get plugin info from WordPress.org
			$api = plugins_api( 'plugin_information', [
				'slug' => $slug,
				'fields' => [ 'sections' => false ]
			]);

			if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
				$results[ $slug ] = [
					'status' => 'error',
					'message' => __( 'Plugin not found in repository.', 'wpbulk-installer' )
				];
				$this->send_progress_update( $slug, 'error', $current, $total, $results[ $slug ]['message'] );
				continue;
			}

			// Check if already installed
			if ( $this->is_plugin_installed( $slug ) ) {
				$results[ $slug ] = [
					'status' => 'skipped',
					'message' => __( 'Plugin already installed.', 'wpbulk-installer' )
				];
				$this->send_progress_update( $slug, 'skipped', $current, $total, $results[ $slug ]['message'] );
				continue;
			}

			// Install plugin
			$upgrader = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
			$installed = $upgrader->install( $api->download_link );

			if ( is_wp_error( $installed ) || ! $installed ) {
				$error_msg = $installed instanceof \WP_Error ? $installed->get_error_message() : __( 'Installation failed.', 'wpbulk-installer' );
				$results[ $slug ] = [
					'status' => 'error',
					'message' => $error_msg
				];
				$this->send_progress_update( $slug, 'error', $current, $total, $error_msg );
				continue;
			}

			// Get plugin file for activation
			$plugin_file = $upgrader->plugin_info();

			if ( ! $plugin_file ) {
				$results[ $slug ] = [
					'status' => 'error',
					'message' => __( 'Could not determine plugin file.', 'wpbulk-installer' )
				];
				$this->send_progress_update( $slug, 'error', $current, $total, $results[ $slug ]['message'] );
				continue;
			}

			$results[ $slug ] = [
				'status' => 'installed',
				'plugin_file' => $plugin_file,
				'activated' => false
			];

			// Auto-activate if requested
			if ( $auto_activate && ! is_plugin_active( $plugin_file ) ) {
				$activated = activate_plugin( $plugin_file );
				if ( ! is_wp_error( $activated ) ) {
					$results[ $slug ]['activated'] = true;
					$results[ $slug ]['status'] = 'activated';
				}
			}

			$this->send_progress_update(
				$slug,
				$results[ $slug ]['status'],
				$current,
				$total
			);

			// Small delay untuk UX
			usleep( 250000 ); // 0.25 seconds
		}

		wp_send_json_success([
			'results' => $results,
			'summary' => $this->get_results_summary( $results )
		]);
	}

	/**
	 * Send progress update for streaming response
	 *
	 * @param string $slug Plugin slug
	 * @param string $status Current status
	 * @param int $current Current item number
	 * @param int $total Total items
	 * @param string $message Optional message
	 */
	private function send_progress_update( $slug, $status, $current, $total, $message = '' ) {
		// Untuk streaming response (opsional)
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/plain' );
		}

		$data = [
			'slug' => $slug,
			'status' => $status,
			'current' => $current,
			'total' => $total,
			'message' => $message,
			'progress' => round( ( $current / $total ) * 100, 2 )
		];

		echo wp_json_encode( $data ) . "\n";

		if ( ob_get_level() ) {
			ob_flush();
		}
		flush();
	}

	/**
	 * Check if plugin is already installed
	 *
	 * @param string $slug Plugin slug
	 * @return bool
	 */
	private function is_plugin_installed( $slug ) {
		$plugins = get_plugins();
		foreach ( $plugins as $plugin_file => $plugin_data ) {
			if ( strpos( $plugin_file, $slug . '/' ) === 0 ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Get results summary
	 *
	 * @param array $results Installation results
	 * @return array
	 */
	private function get_results_summary( $results ) {
		$summary = [
			'total' => count( $results ),
			'installed' => 0,
			'activated' => 0,
			'errors' => 0,
			'skipped' => 0
		];

		foreach ( $results as $result ) {
			switch ( $result['status'] ) {
				case 'installed':
				case 'activated':
					$summary['installed']++;
					if ( ! empty( $result['activated'] ) ) {
						$summary['activated']++;
					}
					break;
				case 'error':
					$summary['errors']++;
					break;
				case 'skipped':
					$summary['skipped']++;
					break;
			}
		}

		return $summary;
	}
}