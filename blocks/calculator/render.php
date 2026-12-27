<?php
/**
 * Server-side render callback for the instabids/home-calculator Gutenberg block.
 *
 * @package InstaBids_Home_Calculators
 *
 * @var array<string, mixed> $attributes Block attributes.
 * @var string               $content    Block default content.
 * @var WP_Block             $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$instabids_calc_wrapper_attributes = function_exists( 'get_block_wrapper_attributes' )
	? get_block_wrapper_attributes( array( 'class' => 'instabids-calc-embed' ) )
	: 'class="wp-block-instabids-home-calculator instabids-calc-embed"';

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is strictly escaped inside Instabids_Calc_Renderer::render().
echo Instabids_Calc_Renderer::render(
	array(
		'slug'     => isset( $attributes['slug'] ) ? $attributes['slug'] : 'paint',
		'maxWidth' => isset( $attributes['maxWidth'] ) ? $attributes['maxWidth'] : Instabids_Calc_Renderer::DEFAULT_WIDTH,
		'credit'   => isset( $attributes['credit'] ) ? (bool) $attributes['credit'] : false,
	),
	$instabids_calc_wrapper_attributes
);
