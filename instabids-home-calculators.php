<?php
/**
 * Plugin Name:       Home Project Calculators & Remodel Tools – InstaBids
 * Plugin URI:        https://instabids.ai/us/calculators
 * Description:       Embed 104 interactive home project calculators and homeowner reference tools via Gutenberg block or shortcode using sandboxed iframes. No account or API key required.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            InstaBids
 * Author URI:        https://instabids.ai
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       instabids-home-calculators
 *
 * @package InstaBids_Home_Calculators
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'INSTABIDS_CALC_VERSION', '1.0.0' );
define( 'INSTABIDS_CALC_PLUGIN_FILE', __FILE__ );
define( 'INSTABIDS_CALC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'INSTABIDS_CALC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'INSTABIDS_CALC_ORIGIN', 'https://instabids.ai' );

require_once INSTABIDS_CALC_PLUGIN_DIR . 'includes/class-instabids-calc-catalog.php';
require_once INSTABIDS_CALC_PLUGIN_DIR . 'includes/class-instabids-calc-renderer.php';

/**
 * Register local front-end styles/scripts, block editor assets, Gutenberg block, and shortcode.
 *
 * @return void
 */
function instabids_calc_init() {
	wp_register_style(
		'instabids-home-calculators-style',
		INSTABIDS_CALC_PLUGIN_URL . 'blocks/calculator/style.css',
		array(),
		INSTABIDS_CALC_VERSION
	);

	wp_register_style(
		'instabids-home-calculators-editor-style',
		INSTABIDS_CALC_PLUGIN_URL . 'blocks/calculator/editor.css',
		array( 'wp-edit-blocks' ),
		INSTABIDS_CALC_VERSION
	);

	wp_register_script(
		'instabids-home-calculators-view',
		INSTABIDS_CALC_PLUGIN_URL . 'blocks/calculator/view.js',
		array(),
		INSTABIDS_CALC_VERSION,
		true
	);

	wp_register_script(
		'instabids-home-calculators-editor',
		INSTABIDS_CALC_PLUGIN_URL . 'blocks/calculator/editor.js',
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		INSTABIDS_CALC_VERSION,
		true
	);

	wp_localize_script(
		'instabids-home-calculators-editor',
		'instabidsHomeCalculatorsData',
		array(
			'version'        => INSTABIDS_CALC_VERSION,
			'origin'         => INSTABIDS_CALC_ORIGIN,
			'dataVerifiedAt' => Instabids_Calc_Catalog::get_data_verified_at(),
			'primarySources' => Instabids_Calc_Catalog::get_primary_sources(),
			'counts'         => Instabids_Calc_Catalog::get_counts(),
			'categories'     => Instabids_Calc_Catalog::get_live_categories(),
			'widgets'        => Instabids_Calc_Catalog::get_live_widgets(),
		)
	);

	if ( function_exists( 'register_block_type' ) ) {
		register_block_type( INSTABIDS_CALC_PLUGIN_DIR . 'blocks/calculator' );
	}

	add_shortcode( 'instabids_calculator', 'instabids_calc_shortcode_handler' );
}
add_action( 'init', 'instabids_calc_init' );

/**
 * Render handler for the [instabids_calculator] shortcode.
 *
 * Usage:
 *   [instabids_calculator slug="paint"]
 *   [instabids_calculator slug="roof-squares" max_width="720" credit="off"]
 *   [instabids_calculator slug="concrete" credit="on"]
 *
 * Credit is strictly opt-in ("off" by default) per WordPress.org Plugin Directory guidelines.
 *
 * @param array<string, mixed>|string $atts Shortcode attributes.
 * @return string Safe HTML output or empty string for unsupported slugs.
 */
function instabids_calc_shortcode_handler( $atts = array() ) {
	$defaults = array(
		'slug'      => 'paint',
		'max_width' => 720,
		'credit'    => 'off',
	);

	$parsed = shortcode_atts( $defaults, is_array( $atts ) ? $atts : array(), 'instabids_calculator' );

	$html = Instabids_Calc_Renderer::render(
		array(
			'slug'     => $parsed['slug'],
			'maxWidth' => $parsed['max_width'],
			'credit'   => $parsed['credit'],
		)
	);

	if ( '' !== $html ) {
		if ( function_exists( 'wp_enqueue_style' ) ) {
			wp_enqueue_style( 'instabids-home-calculators-style' );
		}
		if ( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script( 'instabids-home-calculators-view' );
		}
	}

	return $html;
}
