<?php
/**
 * Safe HTML renderer for the Home Project Calculators & Remodel Tools – InstaBids block and shortcode.
 *
 * Security and storefront behavior:
 * - Pure public utility: zero referral parameters, zero tracking attributes, zero ads, zero cookies.
 * - Strict allowlist lookup against bundled data/catalog.json (fails closed on unknown slugs).
 * - Renders a direct sandboxed <iframe> pointing to https://instabids.ai/us/embed/... with zero
 *   remote JavaScript executed in the WordPress host DOM (WordPress.org Guideline #8 compliant,
 *   zero PCP NonEnqueuedScript warnings, strict-CSP safe).
 * - Height resizing is handled exclusively by the local enqueued blocks/calculator/view.js script.
 * - Optional brand-only credit line is OFF by default (WordPress.org Guideline #10) and, when
 *   explicitly enabled by the site owner, emits rel="nofollow noopener" with a clean canonical URL.
 *
 * @package InstaBids_Home_Calculators
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders safe sandboxed iframe embed markup for validated InstaBids calculator widgets.
 */
class Instabids_Calc_Renderer {

	const MIN_WIDTH      = 320;
	const MAX_WIDTH      = 1200;
	const DEFAULT_WIDTH  = 720;
	const MIN_HEIGHT     = 280;
	const MAX_HEIGHT     = 3200;
	const DEFAULT_HEIGHT = 760;
	const IFRAME_SANDBOX = 'allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads';

	/**
	 * Parse an explicit opt-in credit flag. Defaults to false (off).
	 *
	 * @param mixed $raw_credit Raw credit input from block attributes or shortcode.
	 * @return bool
	 */
	public static function parse_credit_opt_in( $raw_credit ) {
		if ( is_bool( $raw_credit ) ) {
			return $raw_credit;
		}
		if ( is_string( $raw_credit ) ) {
			$normalized = strtolower( trim( $raw_credit ) );
			return in_array( $normalized, array( 'on', 'true', '1', 'yes' ), true );
		}
		if ( is_int( $raw_credit ) ) {
			return 1 === $raw_credit;
		}
		return false;
	}

	/**
	 * Sanitize and clamp max width in pixels to [320, 1200].
	 *
	 * @param mixed $raw_width Raw width value.
	 * @return int
	 */
	public static function sanitize_max_width( $raw_width ) {
		if ( '' === $raw_width || null === $raw_width ) {
			return self::DEFAULT_WIDTH;
		}
		$width = function_exists( 'absint' ) ? absint( $raw_width ) : abs( (int) $raw_width );
		if ( $width < self::MIN_WIDTH ) {
			return self::MIN_WIDTH;
		}
		if ( $width > self::MAX_WIDTH ) {
			return self::MAX_WIDTH;
		}
		return $width;
	}

	/**
	 * Sanitize initial iframe height in pixels to [280, 3200].
	 *
	 * @param mixed $raw_height Raw height value from catalog.
	 * @return int
	 */
	public static function sanitize_height( $raw_height ) {
		$height = function_exists( 'absint' ) ? absint( $raw_height ) : abs( (int) $raw_height );
		if ( $height < self::MIN_HEIGHT ) {
			return self::DEFAULT_HEIGHT;
		}
		if ( $height > self::MAX_HEIGHT ) {
			return self::MAX_HEIGHT;
		}
		return $height;
	}

	/**
	 * Render safe sandboxed iframe HTML for a validated calculator or reference widget.
	 *
	 * @param array<string, mixed> $args {
	 *     Widget rendering arguments.
	 *
	 *     @type string      $slug     Live widget slug from data/catalog.json.
	 *     @type int|string  $maxWidth Optional max width in pixels (320-1200, default 720).
	 *     @type bool|string $credit   Optional explicit opt-in brand credit flag (default false / "off").
	 * }
	 * @param string               $wrapper_attributes Optional pre-escaped block wrapper attributes string.
	 * @return string Safe HTML or empty string when the slug is not in the live allowlist.
	 */
	public static function render( $args = array(), $wrapper_attributes = '' ) {
		$raw_slug = isset( $args['slug'] ) ? $args['slug'] : '';
		$widget   = Instabids_Calc_Catalog::find_live_widget( $raw_slug );

		if ( null === $widget ) {
			return '';
		}

		$slug        = (string) $widget['slug'];
		$kind        = isset( $widget['kind'] ) && is_string( $widget['kind'] ) ? $widget['kind'] : 'calculator';
		$max_width   = self::sanitize_max_width( isset( $args['maxWidth'] ) ? $args['maxWidth'] : self::DEFAULT_WIDTH );
		$show_credit = self::parse_credit_opt_in( isset( $args['credit'] ) ? $args['credit'] : false );
		$height      = self::sanitize_height( isset( $widget['default_height'] ) ? $widget['default_height'] : self::DEFAULT_HEIGHT );

		$origin = defined( 'INSTABIDS_CALC_ORIGIN' ) ? INSTABIDS_CALC_ORIGIN : 'https://instabids.ai';
		$origin = rtrim( $origin, '/' );

		$embed_path = isset( $widget['embed_path'] ) && is_string( $widget['embed_path'] )
			? $widget['embed_path']
			: ( 'calculator' === $kind ? '/us/embed/calculators/' . $slug : '/us/embed/' . $slug );
		$embed_path = '/' . ltrim( strtok( $embed_path, '?#' ), '/' );

		// Enforce strict /us/embed/ path prefix (fail closed).
		if ( 0 !== strpos( $embed_path, '/us/embed/' ) ) {
			return '';
		}
		$embed_url = $origin . $embed_path;

		$canonical_path = isset( $widget['canonical_path'] ) && is_string( $widget['canonical_path'] )
			? $widget['canonical_path']
			: '/us/calculators/' . $slug;
		$canonical_path = '/' . ltrim( strtok( $canonical_path, '?#' ), '/' );
		$canonical_url  = $origin . $canonical_path;

		$raw_height_key = isset( $widget['height_key'] ) && is_string( $widget['height_key'] )
			? $widget['height_key']
			: 'instabidsCalculatorHeight';
		$height_key     = preg_replace( '/[^a-zA-Z0-9_-]/', '', $raw_height_key );
		if ( ! is_string( $height_key ) || '' === $height_key ) {
			$height_key = 'instabidsCalculatorHeight';
		}

		$frame_title = isset( $widget['title'] ) && is_string( $widget['title'] ) && '' !== trim( $widget['title'] )
			? trim( $widget['title'] )
			: ( isset( $widget['name'] ) ? (string) $widget['name'] : $slug );

		$iframe_html = sprintf(
			'<div class="instabids-calc-frame-wrap" style="max-width:%1$dpx;"><iframe class="instabids-calc-iframe" src="%2$s" title="%3$s" loading="lazy" sandbox="%4$s" data-instabids-widget="%5$s" data-instabids-height-key="%6$s" style="width:100%%;height:%7$dpx;min-height:%8$dpx;border:1px solid #cbd5e1;border-radius:12px;background:#fff;"></iframe></div>',
			$max_width,
			esc_url( $embed_url ),
			esc_attr( $frame_title ),
			esc_attr( self::IFRAME_SANDBOX ),
			esc_attr( $slug ),
			esc_attr( $height_key ),
			$height,
			self::MIN_HEIGHT
		);

		$credit_html = '';
		if ( $show_credit ) {
			$prefix_text = function_exists( 'esc_html__' )
				? esc_html__( 'Tool by', 'instabids-home-calculators' )
				: esc_html( 'Tool by' );

			$credit_html = sprintf(
				'<p class="instabids-calc-credit">%s <a href="%s" target="_blank" rel="nofollow noopener">InstaBids</a></p>',
				$prefix_text,
				esc_url( $canonical_url )
			);
		}

		$open_div = '' !== $wrapper_attributes
			? '<div ' . $wrapper_attributes . '>'
			: '<div class="wp-block-instabids-home-calculator instabids-calc-embed">';

		return sprintf(
			'%s%s%s</div>',
			$open_div,
			$iframe_html,
			$credit_html
		);
	}
}
