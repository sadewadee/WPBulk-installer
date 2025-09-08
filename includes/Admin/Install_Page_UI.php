<?php
/**
 * Install Page UI Class
 *
 * @package WPBulk
 * @subpackage Admin
 */

namespace WPBulk\Admin;

use WPBulk\Core\Presets;
use WPBulk\Core\Validator;
use WPBulk\Core\SVG_Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the main bulk installer admin page UI
 */
class Install_Page_UI {

	/**
	 * Page slug
	 */
	const PAGE_SLUG = 'wpbulk-installer';

	/**
	 * Initialize the install page UI
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'wp_ajax_wpbulk_validate_plugins', [ $this, 'ajax_validate_plugins' ] );
		add_action( 'wp_ajax_wpbulk_install_plugin', [ $this, 'ajax_install_plugin' ] );
		add_action( 'wp_ajax_wpbulk_save_settings', [ $this, 'ajax_save_settings' ] );
		add_action( 'wp_ajax_wpbulk_clear_cache', [ $this, 'ajax_clear_cache' ] );
		add_action( 'wp_ajax_wpbulk_create_preset', [ $this, 'ajax_create_preset' ] );
		add_action( 'wp_ajax_wpbulk_edit_preset', [ $this, 'ajax_edit_preset' ] );
		add_action( 'wp_ajax_wpbulk_update_preset', [ $this, 'ajax_update_preset' ] );
		add_action( 'wp_ajax_wpbulk_delete_preset', [ $this, 'ajax_delete_preset' ] );
		add_action( 'wp_ajax_wpbulk_duplicate_preset', [ $this, 'ajax_duplicate_preset' ] );
		add_action( 'wp_ajax_wpbulk_export_preset', [ $this, 'ajax_export_preset' ] );
		add_action( 'wp_ajax_wpbulk_import_preset', [ $this, 'ajax_import_preset' ] );
	}

	/**
	 * Add admin menu page
	 */
	public function add_admin_menu() {
		add_management_page(
			__( 'Bulk Plugin Installer', 'wpbulk-installer' ),
			__( 'Bulk Installer', 'wpbulk-installer' ),
			'install_plugins',
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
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
			'wpbulk-installer-admin',
			$plugin_url . 'assets/css/admin.css',
			[],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0'
		);

		// Enqueue SVG Icons CSS
		wp_enqueue_style(
			'wpbulk-svg-icons',
			$plugin_url . 'assets/css/svg-icons.css',
			[],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0'
		);

		// Enqueue JS
		wp_enqueue_script(
			'wpbulk-installer-admin',
			$plugin_url . 'assets/js/admin.js',
			[ 'jquery', 'wp-util' ],
			defined( 'WPBULK_VERSION' ) ? WPBULK_VERSION : '1.0.0',
			true
		);

		// Localize script
        wp_localize_script( 'wpbulk-installer-admin', 'wpbulkAjax', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'wpbulk_nonce' ),
            'strings' => [
                'select_preset'           => __('Select a preset', 'wpbulk-installer'),
                'preset_selected'         => __('Preset selected', 'wpbulk-installer'),
                'no_plugins_in_preset'    => __('No plugins found in this preset', 'wpbulk-installer'),
                'preset_loaded'           => __('Preset loaded successfully', 'wpbulk-installer'),
                'no_plugins_specified'    => __('No plugins specified for installation', 'wpbulk-installer'),
                'validating'              => __('Validating plugins...', 'wpbulk-installer'),
                'validation_error'        => __('Validation error occurred', 'wpbulk-installer'),
                'ajax_error'              => __('AJAX error occurred', 'wpbulk-installer'),
                'installation_in_progress' => __('Installation already in progress', 'wpbulk-installer'),
                'confirm_install'         => __('Are you sure you want to install these plugins?', 'wpbulk-installer'),
                'starting_installation'   => __('Starting installation...', 'wpbulk-installer'),
                'installing'              => __('Installing', 'wpbulk-installer'),
                'installed_successfully'  => __('installed successfully', 'wpbulk-installer'),
                'installation_failed'     => __('installation failed', 'wpbulk-installer'),
                'installation_complete'   => __('Installation complete!', 'wpbulk-installer'),
                'installation_error'      => __('Installation error occurred', 'wpbulk-installer'),
                'validation_summary'      => __('Validation Summary', 'wpbulk-installer'),
                'ready_to_install'        => __('Ready to install', 'wpbulk-installer'),
                'already_installed'       => __('Already installed', 'wpbulk-installer'),
                'invalid_or_not_found'    => __('Invalid or not found', 'wpbulk-installer'),
                'total_plugins'           => __('Total plugins', 'wpbulk-installer'),
                'successful'              => __('Successful', 'wpbulk-installer'),
                'failed'                  => __('Failed', 'wpbulk-installer'),
                'plugin'                  => __('plugin', 'wpbulk-installer'),
                'plugins'                 => __('plugins', 'wpbulk-installer'),
                'completed' => __( 'Installation completed!', 'wpbulk-installer' ),
                'error' => __( 'An error occurred. Please try again.', 'wpbulk-installer' ),
                'invalid_slug' => __( 'Invalid plugin slug:', 'wpbulk-installer' ),
                'not_found' => __( 'Plugin not found in repository:', 'wpbulk-installer' )
            ]
        ]);
	}

	/**
	 * Render the main page
	 */
	public function render_page() {
		// Check user capabilities
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( __( 'You do not have sufficient permissions to access this page.', 'wpbulk-installer' ) );
		}

		// Get presets
		$presets_instance = new Presets();
		$presets = $presets_instance->get_presets();

		// Get current settings for settings tab
		$auto_activate = get_option('wpbulk_auto_activate', true);
		$show_progress = get_option('wpbulk_show_progress', true);
		$batch_size = get_option('wpbulk_batch_size', 5);
		$cache_duration = get_option('wpbulk_cache_duration', 3600);
		$enable_logging = get_option('wpbulk_enable_logging', false);

		?>
		<div class="wrap wpbulk-main-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<!-- Tab Navigation -->
			<nav class="wpbulk-nav-tabs">
				<a href="#installer" class="wpbulk-tab wpbulk-tab-active" data-tab="installer">
					<?php echo SVG_Icons::render_icon( 'download' ); ?>
					<?php esc_html_e( 'Quick Presets', 'wpbulk-installer' ); ?>
				</a>
				<a href="#settings" class="wpbulk-tab" data-tab="settings">
					<?php echo SVG_Icons::render_icon( 'admin-settings' ); ?>
					<?php esc_html_e( 'Settings', 'wpbulk-installer' ); ?>
				</a>
			</nav>

			<div class="wpbulk-container">
				<!-- Installer Tab -->
			<div id="wpbulk-tab-installer" class="wpbulk-tab-content active">
				<!-- Presets Section -->
				<div class="wpbulk-section wpbulk-presets">
					<h1><?php esc_html_e( 'Quick Install Presets', 'wpbulk-installer' ); ?></h1>
					<p class="description">
						<?php esc_html_e( 'Choose from predefined plugin collections for common use cases.', 'wpbulk-installer' ); ?>
					</p>

					<?php
			// Include preset list template
			$preset_list_template = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'views/partials/preset-list.php';
			if ( file_exists( $preset_list_template ) ) {
				include $preset_list_template;
			} else {
				echo '<p>' . esc_html__( 'Preset list template not found.', 'wpbulk-installer' ) . '</p>';
			}
			?>
				</div>

				<!-- Manual Input Section -->
				<div class="wpbulk-section wpbulk-manual">
					<h2><?php esc_html_e( 'Manual Plugin Installation', 'wpbulk-installer' ); ?></h2>
					<div class="wpbulk-manual-explanation">
						<div class="wpbulk-info-box">
							<h3><?php echo SVG_Icons::render_icon( 'info' ); ?> <?php esc_html_e( 'What is Manual Plugin Installation?', 'wpbulk-installer' ); ?></h3>
							<p><?php esc_html_e( 'Manual Plugin Installation allows you to install multiple WordPress plugins at once by entering their plugin slugs. This is perfect when you know exactly which plugins you need and want to install them quickly without browsing through the WordPress plugin directory.', 'wpbulk-installer' ); ?></p>

							<h4><?php esc_html_e( 'How to find Plugin Slugs:', 'wpbulk-installer' ); ?></h4>
							<ol>
								<li><?php esc_html_e( 'Visit any plugin page on WordPress.org (e.g., wordpress.org/plugins/contact-form-7/)', 'wpbulk-installer' ); ?></li>
								<li><?php esc_html_e( 'The plugin slug is the last part of the URL after "/plugins/" (e.g., "contact-form-7")', 'wpbulk-installer' ); ?></li>
								<li><?php esc_html_e( 'Plugin slugs are always lowercase and use hyphens instead of spaces', 'wpbulk-installer' ); ?></li>
							</ol>

							<h4><?php esc_html_e( 'Popular Plugin Examples:', 'wpbulk-installer' ); ?></h4>
							<div class="wpbulk-examples">
								<div class="wpbulk-example-item">
									<strong>Yoast SEO:</strong> <code>wordpress-seo</code>
								</div>
								<div class="wpbulk-example-item">
									<strong>Contact Form 7:</strong> <code>contact-form-7</code>
								</div>
								<div class="wpbulk-example-item">
									<strong>WooCommerce:</strong> <code>woocommerce</code>
								</div>
								<div class="wpbulk-example-item">
									<strong>Akismet:</strong> <code>akismet</code>
								</div>
							</div>

							<div class="wpbulk-benefits">
								<h4><?php esc_html_e( 'Benefits of Manual Installation:', 'wpbulk-installer' ); ?></h4>
								<ul>
									<li><?php echo SVG_Icons::render_icon( 'yes' ); ?> <?php esc_html_e( 'Install multiple plugins simultaneously', 'wpbulk-installer' ); ?></li>
								<li><?php echo SVG_Icons::render_icon( 'yes' ); ?> <?php esc_html_e( 'Save time compared to individual installations', 'wpbulk-installer' ); ?></li>
								<li><?php echo SVG_Icons::render_icon( 'yes' ); ?> <?php esc_html_e( 'Validate plugins before installation', 'wpbulk-installer' ); ?></li>
								<li><?php echo SVG_Icons::render_icon( 'yes' ); ?> <?php esc_html_e( 'Automatically activate plugins after installation', 'wpbulk-installer' ); ?></li>
								<li><?php echo SVG_Icons::render_icon( 'yes' ); ?> <?php esc_html_e( 'Real-time progress tracking', 'wpbulk-installer' ); ?></li>
								</ul>
							</div>
						</div>
					</div>

					<form id="wpbulk-install-form" method="post">
						<?php wp_nonce_field( 'wpbulk_install', 'wpbulk_nonce' ); ?>

						<div class="wpbulk-input-section">
							<label for="wpbulk-plugins">
								<?php esc_html_e( 'Plugin Slugs:', 'wpbulk-installer' ); ?>
							</label>
							<textarea
								id="wpbulk-plugins"
								name="plugins"
								rows="10"
								cols="50"
								placeholder="<?php esc_attr_e( 'akismet\nwordpress-seo\ncontact-form-7\nwoocommerce', 'wpbulk-installer' ); ?>"
								required
							></textarea>
							<p class="description">
								<?php esc_html_e( 'Example: For the plugin at wordpress.org/plugins/contact-form-7/, use "contact-form-7"', 'wpbulk-installer' ); ?>
							</p>
						</div>

						<div class="wpbulk-options">
							<label>
								<input type="checkbox" name="activate_plugins" id="wpbulk-activate" value="1" checked>
								<?php esc_html_e( 'Activate plugins after installation', 'wpbulk-installer' ); ?>
							</label>
						</div>

						<div class="wpbulk-actions">
							<button type="button" id="wpbulk-validate" class="button">
								<?php esc_html_e( 'Validate Plugins', 'wpbulk-installer' ); ?>
							</button>
							<button type="submit" id="wpbulk-install" class="button button-primary" disabled>
								<?php esc_html_e( 'Install Plugins', 'wpbulk-installer' ); ?>
							</button>
						</div>
					</form>
				</div>

				<!-- Validation Results -->
				<div id="wpbulk-validation-results" class="wpbulk-section wpbulk-hidden">
					<h3><?php esc_html_e( 'Validation Results', 'wpbulk-installer' ); ?></h3>
					<div id="wpbulk-validation-content"></div>
				</div>

				<!-- Progress Section -->
				<div id="wpbulk-progress" class="wpbulk-section wpbulk-hidden">
					<h3><?php esc_html_e( 'Installation Progress', 'wpbulk-installer' ); ?></h3>
					<div class="wpbulk-progress-bar">
						<div id="wpbulk-progress-fill"></div>
					</div>
					<div id="wpbulk-progress-text"></div>
					<div id="wpbulk-progress-log"></div>
				</div>

				<!-- Results Section -->
				<div id="wpbulk-results" class="wpbulk-section wpbulk-hidden">
					<h3><?php esc_html_e( 'Installation Results', 'wpbulk-installer' ); ?></h3>
					<div id="wpbulk-results-content"></div>
				</div>
				</div>
				<!-- End Installer Tab -->



				<!-- Settings Tab -->
				<div id="wpbulk-tab-settings" class="wpbulk-tab-content">
					<form method="post" action="options.php" class="wpbulk-settings-form">
						<?php settings_fields('wpbulk_settings'); ?>

						<div class="wpbulk-section">
							<h2><?php esc_html_e( 'General Settings', 'wpbulk-installer' ); ?></h2>
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="wpbulk_auto_activate"><?php esc_html_e( 'Auto-activate plugins', 'wpbulk-installer' ); ?></label>
									</th>
									<td>
										<input type="checkbox" id="wpbulk_auto_activate" name="wpbulk_auto_activate" value="1" <?php checked(1, $auto_activate); ?>>
										<p class="description"><?php esc_html_e( 'Automatically activate plugins after successful installation.', 'wpbulk-installer' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="wpbulk_show_progress"><?php esc_html_e( 'Show installation progress', 'wpbulk-installer' ); ?></label>
									</th>
									<td>
										<input type="checkbox" id="wpbulk_show_progress" name="wpbulk_show_progress" value="1" <?php checked(1, $show_progress); ?>>
										<p class="description"><?php esc_html_e( 'Display real-time progress during bulk installation.', 'wpbulk-installer' ); ?></p>
									</td>
								</tr>
							</table>
						</div>

						<div class="wpbulk-section">
							<h2><?php esc_html_e( 'Advanced Settings', 'wpbulk-installer' ); ?></h2>
							<table class="form-table">
								<tr>
									<th scope="row">
										<label for="wpbulk_batch_size"><?php esc_html_e( 'Batch size', 'wpbulk-installer' ); ?></label>
									</th>
									<td>
										<input type="number" id="wpbulk_batch_size" name="wpbulk_batch_size" value="<?php echo esc_attr($batch_size); ?>" min="1" max="10" class="small-text">
										<p class="description"><?php esc_html_e( 'Number of plugins to install simultaneously (1-10).', 'wpbulk-installer' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="wpbulk_cache_duration"><?php esc_html_e( 'Cache duration', 'wpbulk-installer' ); ?></label>
									</th>
									<td>
										<input type="number" id="wpbulk_cache_duration" name="wpbulk_cache_duration" value="<?php echo esc_attr($cache_duration); ?>" min="300" class="regular-text">
										<p class="description"><?php esc_html_e( 'How long to cache plugin validation results (minimum 300 seconds).', 'wpbulk-installer' ); ?></p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										<label for="wpbulk_enable_logging"><?php esc_html_e( 'Enable debug logging', 'wpbulk-installer' ); ?></label>
									</th>
									<td>
										<input type="checkbox" id="wpbulk_enable_logging" name="wpbulk_enable_logging" value="1" <?php checked(1, $enable_logging); ?>>
										<p class="description"><?php esc_html_e( 'Enable debug logging for troubleshooting.', 'wpbulk-installer' ); ?></p>
									</td>
								</tr>
							</table>
						</div>

						<div class="wpbulk-section">
							<h2><?php esc_html_e( 'Cache Management', 'wpbulk-installer' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Clear cached plugin validation data to force fresh lookups.', 'wpbulk-installer' ); ?></p>
							<button type="button" class="button wpbulk-clear-cache">
								<?php echo SVG_Icons::render_icon( 'update' ); ?>
								<?php esc_html_e( 'Clear Cache', 'wpbulk-installer' ); ?>
							</button>
						</div>

						<?php submit_button(); ?>
					</form>
				</div>
				<!-- End Settings Tab -->
			</div>
		</div>

		<!-- Create Preset Modal -->
		<div id="wpbulk-create-preset-modal" class="wpbulk-modal" style="display: none;">
			<div class="wpbulk-modal-content">
				<div class="wpbulk-modal-header">
					<h3><?php _e('Create New Preset', 'wpbulk-installer'); ?></h3>
					<button type="button" class="wpbulk-modal-close">&times;</button>
				</div>
				<div class="wpbulk-modal-body">
					<form id="wpbulk-create-preset-form">
						<div class="wpbulk-form-group">
							<label for="preset-name"><?php _e('Preset Name', 'wpbulk-installer'); ?></label>
							<input type="text" id="preset-name" name="preset_name" required>
						</div>
						<div class="wpbulk-form-group">
							<label for="preset-description"><?php _e('Description', 'wpbulk-installer'); ?></label>
							<textarea id="preset-description" name="preset_description" rows="3"></textarea>
						</div>
						<div class="wpbulk-form-group">
							<label for="preset-plugins"><?php _e('Plugin Slugs', 'wpbulk-installer'); ?></label>
							<textarea id="preset-plugins" name="preset_plugins" rows="5" placeholder="<?php esc_attr_e('Enter plugin slugs, one per line', 'wpbulk-installer'); ?>"></textarea>
							<p class="description"><?php _e('Enter WordPress plugin slugs, one per line (e.g., contact-form-7)', 'wpbulk-installer'); ?></p>
						</div>
						<div class="wpbulk-form-group">
							<label for="preset-tags"><?php _e('Tags', 'wpbulk-installer'); ?></label>
							<input type="text" id="preset-tags" name="preset_tags" placeholder="<?php esc_attr_e('Comma-separated tags', 'wpbulk-installer'); ?>">
						</div>
					</form>
				</div>
				<div class="wpbulk-modal-footer">
					<button type="button" class="button" id="wpbulk-cancel-create-preset"><?php _e('Cancel', 'wpbulk-installer'); ?></button>
					<button type="button" class="button button-primary" id="wpbulk-save-preset"><?php _e('Create Preset', 'wpbulk-installer'); ?></button>
				</div>
			</div>
		</div>

		<!-- Edit Preset Modal -->
		<div id="wpbulk-edit-preset-modal" class="wpbulk-modal" style="display: none;">
			<div class="wpbulk-modal-content">
				<div class="wpbulk-modal-header">
					<h3><?php _e('Edit Preset', 'wpbulk-installer'); ?></h3>
					<button type="button" class="wpbulk-modal-close">&times;</button>
				</div>
				<div class="wpbulk-modal-body">
					<form id="wpbulk-edit-preset-form">
						<input type="hidden" id="edit-preset-id" name="preset_id">
						<div class="wpbulk-form-group">
							<label for="edit-preset-name"><?php _e('Preset Name', 'wpbulk-installer'); ?></label>
							<input type="text" id="edit-preset-name" name="preset_name" required>
						</div>
						<div class="wpbulk-form-group">
							<label for="edit-preset-description"><?php _e('Description', 'wpbulk-installer'); ?></label>
							<textarea id="edit-preset-description" name="preset_description" rows="3"></textarea>
						</div>
						<div class="wpbulk-form-group">
							<label for="edit-preset-plugins"><?php _e('Plugin Slugs', 'wpbulk-installer'); ?></label>
							<textarea id="edit-preset-plugins" name="preset_plugins" rows="5" placeholder="<?php esc_attr_e('Enter plugin slugs, one per line', 'wpbulk-installer'); ?>"></textarea>
							<p class="description"><?php _e('Enter WordPress plugin slugs, one per line (e.g., contact-form-7)', 'wpbulk-installer'); ?></p>
						</div>
						<div class="wpbulk-form-group">
							<label for="edit-preset-tags"><?php _e('Tags', 'wpbulk-installer'); ?></label>
							<input type="text" id="edit-preset-tags" name="preset_tags" placeholder="<?php esc_attr_e('Comma-separated tags', 'wpbulk-installer'); ?>">
						</div>
					</form>
				</div>
				<div class="wpbulk-modal-footer">
					<button type="button" class="button" id="wpbulk-cancel-edit-preset"><?php _e('Cancel', 'wpbulk-installer'); ?></button>
					<button type="button" class="button button-primary" id="wpbulk-update-preset"><?php _e('Update Preset', 'wpbulk-installer'); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler for plugin validation
	 */
	public function ajax_validate_plugins() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$plugins_input = sanitize_textarea_field( $_POST['plugins'] ?? '' );

		if ( empty( $plugins_input ) ) {
			wp_send_json_error( __( 'No plugins specified.', 'wpbulk-installer' ) );
		}

		// Parse plugin slugs
		$slugs = array_filter( array_map( 'trim', explode( "\n", $plugins_input ) ) );

		if ( empty( $slugs ) ) {
			wp_send_json_error( __( 'No valid plugin slugs found.', 'wpbulk-installer' ) );
		}

		$results = [];

		foreach ( $slugs as $slug ) {
			$sanitized_slug = Validator::sanitize_slug( $slug );

			if ( ! $sanitized_slug ) {
				$results[] = [
					'slug' => $slug,
					'status' => 'invalid',
					'message' => __( 'Invalid slug format', 'wpbulk-installer' )
				];
				continue;
			}

			// Check if already installed
			if ( Validator::is_plugin_installed( $sanitized_slug ) ) {
				$is_active = Validator::is_plugin_active( $sanitized_slug );
				$results[] = [
					'slug' => $sanitized_slug,
					'status' => 'installed',
					'message' => $is_active ? __( 'Already installed and active', 'wpbulk-installer' ) : __( 'Already installed', 'wpbulk-installer' )
				];
				continue;
			}

			// Check if exists in repository
			if ( Validator::is_repo_plugin( $sanitized_slug ) ) {
				$results[] = [
					'slug' => $sanitized_slug,
					'status' => 'valid',
					'message' => __( 'Ready to install', 'wpbulk-installer' )
				];
			} else {
				$results[] = [
					'slug' => $sanitized_slug,
					'status' => 'not_found',
					'message' => __( 'Plugin not found in WordPress.org repository', 'wpbulk-installer' )
				];
			}
		}

		wp_send_json_success( $results );
	}

	/**
	 * AJAX handler for plugin installation
	 */
	public function ajax_install_plugin() {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'wpbulk_nonce' ) ) {
			wp_die( __( 'Security check failed.', 'wpbulk-installer' ) );
		}

		// Check capabilities
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_die( __( 'Insufficient permissions.', 'wpbulk-installer' ) );
		}

		$plugin_slug = sanitize_text_field( $_POST['plugin_slug'] ?? '' );
		$activate = (bool) ( $_POST['activate'] ?? false );

		if ( empty( $plugin_slug ) ) {
			wp_send_json_error( __( 'No plugin slug specified.', 'wpbulk-installer' ) );
		}

		// Check if already installed
		if ( Validator::is_plugin_installed( $plugin_slug ) ) {
			wp_send_json_error( __( 'Plugin is already installed.', 'wpbulk-installer' ) );
		}

		// Include necessary WordPress files
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}
		if ( ! class_exists( 'WP_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		// Get plugin info
		$api = plugins_api( 'plugin_information', [
			'slug' => $plugin_slug,
			'fields' => [
				'short_description' => false,
				'sections' => false,
				'requires' => false,
				'rating' => false,
				'ratings' => false,
				'downloaded' => false,
				'last_updated' => false,
				'added' => false,
				'tags' => false,
				'compatibility' => false,
				'homepage' => false,
				'donate_link' => false,
			],
		] );

		if ( is_wp_error( $api ) ) {
			wp_send_json_error( sprintf( __( 'Plugin information could not be retrieved: %s', 'wpbulk-installer' ), $api->get_error_message() ) );
		}

		// Install plugin
		$upgrader = new \Plugin_Upgrader( new \WP_Ajax_Upgrader_Skin() );
		$install_result = $upgrader->install( $api->download_link );

		if ( is_wp_error( $install_result ) ) {
			wp_send_json_error( sprintf( __( 'Plugin installation failed: %s', 'wpbulk-installer' ), $install_result->get_error_message() ) );
		}

		if ( ! $install_result ) {
			wp_send_json_error( __( 'Plugin installation failed for unknown reason.', 'wpbulk-installer' ) );
		}

		$plugin_file = $upgrader->plugin_info();
		$success_message = __( 'Plugin installed successfully.', 'wpbulk-installer' );

		// Activate if requested
		if ( $activate && $plugin_file ) {
			$activate_result = activate_plugin( $plugin_file );
			if ( is_wp_error( $activate_result ) ) {
				wp_send_json_success( [
					'message' => $success_message . ' ' . sprintf( __( 'However, activation failed: %s', 'wpbulk-installer' ), $activate_result->get_error_message() ),
					'activated' => false
				] );
			} else {
				$success_message .= ' ' . __( 'Plugin activated.', 'wpbulk-installer' );
			}
		}

		wp_send_json_success( [
			'message' => $success_message,
			'activated' => $activate && $plugin_file
		] );
	}

	/**
	 * AJAX handler for saving settings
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

		$settings = $_POST['settings'] ?? [];

		// Sanitize and save settings
		$auto_activate = isset( $settings['wpbulk_auto_activate'] ) ? 1 : 0;
		$show_progress = isset( $settings['wpbulk_show_progress'] ) ? 1 : 0;
		$batch_size = absint( $settings['wpbulk_batch_size'] ?? 5 );
		$cache_duration = absint( $settings['wpbulk_cache_duration'] ?? 3600 );
		$enable_logging = isset( $settings['wpbulk_enable_logging'] ) ? 1 : 0;

		// Validate batch size
		if ( $batch_size < 1 || $batch_size > 10 ) {
			$batch_size = 5;
		}

		// Validate cache duration
		if ( $cache_duration < 300 ) {
			$cache_duration = 300;
		}

		// Update options
		update_option( 'wpbulk_auto_activate', $auto_activate );
		update_option( 'wpbulk_show_progress', $show_progress );
		update_option( 'wpbulk_batch_size', $batch_size );
		update_option( 'wpbulk_cache_duration', $cache_duration );
		update_option( 'wpbulk_enable_logging', $enable_logging );

		wp_send_json_success( __( 'Settings saved successfully.', 'wpbulk-installer' ) );
	}

	/**
	 * AJAX handler for clearing cache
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

		// Clear validation cache
		delete_transient( 'wpbulk_validation_cache' );

		// Clear any other plugin-related transients
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wpbulk_%' OR option_name LIKE '_transient_timeout_wpbulk_%'" );

		wp_send_json_success( __( 'Cache cleared successfully.', 'wpbulk-installer' ) );
	}

	/**
	 * Handle create preset AJAX request
	 */
	public function ajax_create_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		// Sanitize input data
		$preset_name = isset($_POST['preset_name']) ? sanitize_text_field($_POST['preset_name']) : '';
		$preset_description = isset($_POST['preset_description']) ? sanitize_textarea_field($_POST['preset_description']) : '';
		$preset_plugins = isset($_POST['preset_plugins']) ? sanitize_textarea_field($_POST['preset_plugins']) : '';
		$preset_tags = isset($_POST['preset_tags']) ? sanitize_text_field($_POST['preset_tags']) : '';

		if (empty($preset_name)) {
			wp_send_json_error(__('Preset name is required', 'wpbulk-installer'));
		}

		// Process plugins
		$plugins = array_filter(array_map('trim', explode("\n", $preset_plugins)));
		$tags = array_filter(array_map('trim', explode(',', $preset_tags)));

		// Create preset data
		$preset_data = [
			'name' => $preset_name,
			'description' => $preset_description,
			'plugins' => $plugins,
			'tags' => $tags,
			'created_at' => current_time('mysql'),
			'is_default' => false
		];

		// Get existing presets
		$presets = get_option('wpbulk_presets', []);
		$preset_id = 'preset_' . time();
		$presets[$preset_id] = $preset_data;

		// Save presets
		update_option('wpbulk_presets', $presets);

		wp_send_json_success([
			'message' => __('Preset created successfully', 'wpbulk-installer'),
			'preset_id' => $preset_id
		]);
	}

	/**
	 * Handle edit preset AJAX request
	 */
	public function ajax_edit_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
		$presets = get_option('wpbulk_presets', []);

		if (!isset($presets[$preset_id])) {
			wp_send_json_error(__('Preset not found', 'wpbulk-installer'));
		}

		$preset = $presets[$preset_id];

		// Normalize arrays defensively (accept array or string)
		$plugins = [];
		if ( isset( $preset['plugins'] ) ) {
			if ( is_array( $preset['plugins'] ) ) {
				$plugins = $preset['plugins'];
			} elseif ( is_string( $preset['plugins'] ) ) {
				$plugins = array_filter( array_map( 'trim', preg_split( "/\r\n|\r|\n|[,;]+/", $preset['plugins'] ) ) );
			}
		} elseif ( isset( $preset['slugs'] ) ) {
			if ( is_array( $preset['slugs'] ) ) {
				$plugins = $preset['slugs'];
			} elseif ( is_string( $preset['slugs'] ) ) {
				$plugins = array_filter( array_map( 'trim', preg_split( "/\r\n|\r|\n|[,;]+/", $preset['slugs'] ) ) );
			}
		}

		$tags = [];
		if ( isset( $preset['tags'] ) ) {
			if ( is_array( $preset['tags'] ) ) {
				$tags = $preset['tags'];
			} elseif ( is_string( $preset['tags'] ) ) {
				$tags = array_filter( array_map( 'trim', explode( ',', $preset['tags'] ) ) );
			}
		}

		$preset['plugins_text'] = implode( "\n", $plugins );
		$preset['tags_text'] = implode( ', ', $tags );

		wp_send_json_success($preset);
	}

	/**
	 * Handle update preset AJAX request
	 */
	public function ajax_update_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
		$preset_name = isset($_POST['preset_name']) ? sanitize_text_field($_POST['preset_name']) : '';
		$preset_description = isset($_POST['preset_description']) ? sanitize_textarea_field($_POST['preset_description']) : '';
		$preset_plugins = isset($_POST['preset_plugins']) ? sanitize_textarea_field($_POST['preset_plugins']) : '';
		$preset_tags = isset($_POST['preset_tags']) ? sanitize_text_field($_POST['preset_tags']) : '';

		if (empty($preset_name)) {
			wp_send_json_error(__('Preset name is required', 'wpbulk-installer'));
		}

		$presets = get_option('wpbulk_presets', []);

		if (!isset($presets[$preset_id])) {
			wp_send_json_error(__('Preset not found', 'wpbulk-installer'));
		}

		// Process plugins and tags
		$plugins = array_filter(array_map('trim', explode("\n", $preset_plugins)));
		$tags = array_filter(array_map('trim', explode(',', $preset_tags)));

		// Update preset data (keep both 'plugins' and 'slugs' for compatibility)
		$presets[$preset_id]['name'] = $preset_name;
		$presets[$preset_id]['description'] = $preset_description;
		$presets[$preset_id]['plugins'] = $plugins;
		$presets[$preset_id]['slugs'] = $plugins;
		$presets[$preset_id]['tags'] = $tags;
		$presets[$preset_id]['updated_at'] = current_time('mysql');

		// Save presets
		update_option('wpbulk_presets', $presets);

		wp_send_json_success(__('Preset updated successfully', 'wpbulk-installer'));
	}

	/**
	 * Handle delete preset AJAX request
	 */
	public function ajax_delete_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
		$presets = get_option('wpbulk_presets', []);

		if (!isset($presets[$preset_id])) {
			wp_send_json_error(__('Preset not found', 'wpbulk-installer'));
		}

		// Don't allow deleting default presets
		if (isset($presets[$preset_id]['is_default']) && $presets[$preset_id]['is_default']) {
			wp_send_json_error(__('Cannot delete default preset', 'wpbulk-installer'));
		}

		unset($presets[$preset_id]);
		update_option('wpbulk_presets', $presets);

		wp_send_json_success(__('Preset deleted successfully', 'wpbulk-installer'));
	}

	/**
	 * Handle duplicate preset AJAX request
	 */
	public function ajax_duplicate_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
		$new_name = isset($_POST['new_name']) ? sanitize_text_field($_POST['new_name']) : '';
		$presets = get_option('wpbulk_presets', []);

		if (!isset($presets[$preset_id])) {
			wp_send_json_error(__('Preset not found', 'wpbulk-installer'));
		}

		// Create duplicate
		$new_preset_id = 'preset_' . time();
		$new_preset = $presets[$preset_id];
		$new_preset['name'] = $new_name;
		$new_preset['created_at'] = current_time('mysql');
		$new_preset['is_default'] = false;
		unset($new_preset['updated_at']);

		$presets[$new_preset_id] = $new_preset;
		update_option('wpbulk_presets', $presets);

		wp_send_json_success([
			'message' => __('Preset duplicated successfully', 'wpbulk-installer'),
			'preset_id' => $new_preset_id
		]);
	}

	/**
	 * Handle export preset AJAX request
	 */
	public function ajax_export_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_id = isset($_POST['preset_id']) ? sanitize_text_field($_POST['preset_id']) : '';
		$presets = get_option('wpbulk_presets', []);

		if (!isset($presets[$preset_id])) {
			wp_send_json_error(__('Preset not found', 'wpbulk-installer'));
		}

		$preset = $presets[$preset_id];
		// Remove internal fields
		unset($preset['created_at'], $preset['updated_at'], $preset['is_default']);

		wp_send_json_success($preset);
	}

	/**
	 * Handle import preset AJAX request
	 */
	public function ajax_import_preset() {
		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wpbulk_nonce')) {
			wp_send_json_error(__('Security check failed', 'wpbulk-installer'));
		}

		// Check user capabilities
		if (!current_user_can('manage_options')) {
			wp_send_json_error(__('Insufficient permissions', 'wpbulk-installer'));
		}

		$preset_data = isset($_POST['preset_data']) ? json_decode(stripslashes($_POST['preset_data']), true) : null;

		if (!$preset_data || !isset($preset_data['name']) || !isset($preset_data['plugins'])) {
			wp_send_json_error(__('Invalid preset data', 'wpbulk-installer'));
		}

		// Sanitize imported data
		$preset_data['name'] = sanitize_text_field($preset_data['name']);
		$preset_data['description'] = isset($preset_data['description']) ? sanitize_textarea_field($preset_data['description']) : '';
		$preset_data['plugins'] = array_map('sanitize_text_field', $preset_data['plugins']);
		$preset_data['tags'] = isset($preset_data['tags']) ? array_map('sanitize_text_field', $preset_data['tags']) : [];
		$preset_data['created_at'] = current_time('mysql');
		$preset_data['is_default'] = false;

		// Get existing presets
		$presets = get_option('wpbulk_presets', []);
		$preset_id = 'preset_' . time();
		$presets[$preset_id] = $preset_data;

		update_option('wpbulk_presets', $presets);

		wp_send_json_success([
			'message' => __('Preset imported successfully', 'wpbulk-installer'),
			'preset_id' => $preset_id
		]);
	}
}