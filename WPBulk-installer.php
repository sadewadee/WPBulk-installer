<?php
/**
 * Plugin Name: WPBulk Installer
 * Plugin URI: https://github.com/mordenhost/WPBulk-installer
 * Description: Bulk install + presets langsung dari plugin-install.php dengan UI Neumorphism.
 * Version: 1.0.1
 * Author: Mordenhost
 * Author URI: https://mordenhost.com
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: wpbulk-installer
 * Domain Path: /languages
 * Requires at least: 6.4
 * Tested up to: 6.8.2
 * Requires PHP: 7.4
 * Network: true
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants
define( 'WPBULK_VERSION', '1.0.1' );
define( 'WPBULK_FILE', __FILE__ );
define( 'WPBULK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPBULK_URL', plugin_dir_url( __FILE__ ) );
define( 'WPBULK_BASENAME', plugin_basename( __FILE__ ) );
define( 'WPBULK_INSTALLER_PATH', WPBULK_DIR );
define( 'WPBULK_INSTALLER_URL', WPBULK_URL );

// Autoloader
spl_autoload_register( 'wpbulk_autoloader' );

/**
 * Autoloader function
 *
 * @param string $class Class name
 */
function wpbulk_autoloader( $class ) {
	if ( strpos( $class, 'WPBulk\\' ) === 0 ) {
		$file = WPBULK_DIR . 'includes/' . str_replace( [ 'WPBulk\\', '\\' ], [ '', '/' ], $class ) . '.php';
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}

// Initialize plugin
add_action( 'plugins_loaded', 'wpbulk_init_plugin' );

/**
 * Initialize plugin
 */
function wpbulk_init_plugin() {
	load_plugin_textdomain( 'wpbulk-installer', false, dirname( WPBULK_BASENAME ) . '/languages' );

	if ( is_admin() ) {
		// Enqueue SVG icons CSS
		add_action( 'admin_enqueue_scripts', 'wpbulk_enqueue_svg_icons' );

		new WPBulk\Admin\Install_Page_UI();
		new WPBulk\Admin\Plugins_Page_UI();
		new WPBulk\Admin\Plugin_Install_Page_UI();
		new WPBulk\Admin\Settings_Page();
		new WPBulk\Core\Bulk_Installer();
		new WPBulk\Core\Presets();
	}
}

/**
 * Enqueue SVG icons CSS
 */
function wpbulk_enqueue_svg_icons() {
	wp_enqueue_style(
		'wpbulk-svg-icons',
		WPBULK_URL . 'assets/css/svg-icons.css',
		[],
		WPBULK_VERSION
	);
}

// Activation hook
register_activation_hook( __FILE__, 'wpbulk_activate_plugin' );

/**
 * Plugin activation callback
 */
function wpbulk_activate_plugin() {
	// Create default presets
	$presets = new WPBulk\Core\Presets();
	$presets->create_default_presets();
}

// Uninstall hook
register_uninstall_hook( __FILE__, 'wpbulk_uninstall_plugin' );

/**
 * Plugin uninstall callback
 */
function wpbulk_uninstall_plugin() {
	delete_option( 'wpbulk_presets' );
	delete_option( 'wpbulk_settings' );
	// Clean transients
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wpbulk_%'" );
}