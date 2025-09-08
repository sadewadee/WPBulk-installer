<?php
/**
 * SVG Icons Helper Class
 *
 * @package WPBulk
 * @subpackage Core
 */

namespace WPBulk\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles SVG icons rendering
 */
class SVG_Icons {

	/**
	 * Get SVG icon content
	 *
	 * @param string $icon_name Icon name without .svg extension
	 * @param array $attributes Additional attributes for the SVG
	 * @return string SVG content or empty string if not found
	 */
	public static function get_icon( $icon_name, $attributes = [] ) {
		$icon_path = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'assets/icons/' . $icon_name . '.svg';

		if ( ! file_exists( $icon_path ) ) {
			return '';
		}

		$svg_content = file_get_contents( $icon_path );

		if ( ! empty( $attributes ) ) {
			// Add attributes to SVG tag
			$svg_content = preg_replace(
				'/<svg([^>]*)>/',
				'<svg$1 ' . self::build_attributes( $attributes ) . '>',
				$svg_content
			);
		}

		return $svg_content;
	}

	/**
	 * Render SVG icon with wrapper
	 *
	 * @param string $icon_name Icon name without .svg extension
	 * @param array $args Arguments for icon rendering
	 * @return string HTML with SVG icon
	 */
	public static function render_icon( $icon_name, $args = [] ) {
		$defaults = [
			'class' => 'wpbulk-icon',
			'size' => 'medium', // small, medium, large
			'color' => '', // success, warning, error, info
			'wrapper' => true,
			'attributes' => []
		];

		$args = wp_parse_args( $args, $defaults );

		$svg_content = self::get_icon( $icon_name, $args['attributes'] );

		if ( empty( $svg_content ) ) {
			return '';
		}

		if ( ! $args['wrapper'] ) {
			return $svg_content;
		}

		$classes = [ $args['class'] ];

		if ( $args['size'] && $args['size'] !== 'medium' ) {
			$classes[] = $args['size'];
		}

		if ( $args['color'] ) {
			$classes[] = $args['color'];
		}

		return sprintf(
			'<span class="%s">%s</span>',
			esc_attr( implode( ' ', $classes ) ),
			$svg_content
		);
	}

	/**
	 * Build attributes string
	 *
	 * @param array $attributes
	 * @return string
	 */
	private static function build_attributes( $attributes ) {
		$attr_string = '';

		foreach ( $attributes as $key => $value ) {
			$attr_string .= sprintf( '%s="%s" ', esc_attr( $key ), esc_attr( $value ) );
		}

		return trim( $attr_string );
	}

	/**
	 * Get available icons list
	 *
	 * @return array List of available icon names
	 */
	public static function get_available_icons() {
		$icons_dir = plugin_dir_path( dirname( dirname( __FILE__ ) ) ) . 'assets/icons/';
		$icons = [];

		if ( is_dir( $icons_dir ) ) {
			$files = scandir( $icons_dir );
			foreach ( $files as $file ) {
				if ( pathinfo( $file, PATHINFO_EXTENSION ) === 'svg' ) {
					$icons[] = pathinfo( $file, PATHINFO_FILENAME );
				}
			}
		}

		return $icons;
	}
}

/**
 * Helper function to render SVG icon
 *
 * @param string $icon_name Icon name
 * @param array $args Arguments
 * @return string
 */
function wpbulk_icon( $icon_name, $args = [] ) {
	return SVG_Icons::render_icon( $icon_name, $args );
}

/**
 * Helper function to echo SVG icon
 *
 * @param string $icon_name Icon name
 * @param array $args Arguments
 */
function wpbulk_icon_e( $icon_name, $args = [] ) {
	echo wpbulk_icon( $icon_name, $args );
}