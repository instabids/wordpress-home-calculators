<?php
/**
 * Bundled calculator and reference widget catalog loader.
 *
 * Reads only the local JSON catalog shipped with the plugin (zero remote admin HTTP requests,
 * zero API keys, fail-closed slug allowlist).
 *
 * @package InstaBids_Home_Calculators
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure read-only catalog accessors for bundled InstaBids calculator widgets.
 */
class Instabids_Calc_Catalog {

	/**
	 * Cached decoded catalog payload.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $cache = null;

	/**
	 * Cached map of slug => widget record for live-embeddable widgets only.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $live_by_slug = null;

	/**
	 * Reset in-memory caches (used by unit tests).
	 *
	 * @return void
	 */
	public static function reset_cache() {
		self::$cache        = null;
		self::$live_by_slug = null;
	}

	/**
	 * Return the path to the bundled JSON catalog file.
	 *
	 * @return string
	 */
	public static function get_catalog_path() {
		return dirname( __DIR__ ) . '/data/catalog.json';
	}

	/**
	 * Load and decode the bundled catalog.json once per request.
	 *
	 * @return array<string, mixed>
	 */
	public static function load() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$path = self::get_catalog_path();
		if ( ! is_readable( $path ) ) {
			self::$cache = array(
				'counts'     => array(),
				'categories' => array(),
				'widgets'    => array(),
			);
			return self::$cache;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading local bundled read-only JSON catalog.
		$raw     = file_get_contents( $path );
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : null;

		if ( ! is_array( $decoded ) || ! isset( $decoded['widgets'] ) || ! is_array( $decoded['widgets'] ) ) {
			self::$cache = array(
				'counts'     => array(),
				'categories' => array(),
				'widgets'    => array(),
			);
			return self::$cache;
		}

		self::$cache = $decoded;
		return self::$cache;
	}

	/**
	 * Return catalog summary counts.
	 *
	 * @return array<string, int>
	 */
	public static function get_counts() {
		$data = self::load();
		return isset( $data['counts'] ) && is_array( $data['counts'] ) ? $data['counts'] : array();
	}

	/**
	 * Return catalog ISO reference date string.
	 *
	 * @return string
	 */
	public static function get_data_verified_at() {
		$data = self::load();
		return isset( $data['data_verified_at'] ) && is_string( $data['data_verified_at'] ) ? $data['data_verified_at'] : '';
	}

	/**
	 * Return catalog-wide primary reference sources list.
	 *
	 * @return array<int, string>
	 */
	public static function get_primary_sources() {
		$data = self::load();
		if ( ! isset( $data['primary_sources'] ) || ! is_array( $data['primary_sources'] ) ) {
			return array();
		}
		return array_values( array_filter( $data['primary_sources'], 'is_string' ) );
	}

	/**
	 * Return all bundled widget records (including full 165-calculator metadata).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_widgets() {
		$data = self::load();
		return isset( $data['widgets'] ) && is_array( $data['widgets'] ) ? $data['widgets'] : array();
	}

	/**
	 * Return map of live-embeddable widgets keyed by lowercase slug.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_live_map() {
		if ( null !== self::$live_by_slug ) {
			return self::$live_by_slug;
		}

		$map = array();
		foreach ( self::get_all_widgets() as $widget ) {
			if ( ! is_array( $widget ) || empty( $widget['embed_live'] ) || empty( $widget['slug'] ) ) {
				continue;
			}
			$slug = self::normalize_slug( $widget['slug'] );
			if ( '' === $slug ) {
				continue;
			}
			$map[ $slug ] = $widget;
		}

		self::$live_by_slug = $map;
		return self::$live_by_slug;
	}

	/**
	 * Return sorted list of live-embeddable widgets formatted for the Gutenberg block editor.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_live_widgets() {
		$items = array();
		foreach ( self::get_live_map() as $slug => $widget ) {
			$kind = isset( $widget['kind'] ) ? (string) $widget['kind'] : 'calculator';
			$items[] = array(
				'slug'           => $slug,
				'name'           => isset( $widget['name'] ) ? (string) $widget['name'] : $slug,
				'title'          => isset( $widget['title'] ) ? (string) $widget['title'] : $slug,
				'category'       => isset( $widget['category'] ) ? (string) $widget['category'] : 'Paint & Finishes',
				'kind'           => $kind,
				'embedPath'      => isset( $widget['embed_path'] ) ? (string) $widget['embed_path'] : ( 'calculator' === $kind ? '/us/embed/calculators/' . $slug : '/us/embed/' . $slug ),
				'canonicalPath'  => isset( $widget['canonical_path'] ) ? (string) $widget['canonical_path'] : '/us/calculators/' . $slug,
				'defaultHeight'  => isset( $widget['default_height'] ) ? (int) $widget['default_height'] : 760,
				'heightKey'      => isset( $widget['height_key'] ) ? (string) $widget['height_key'] : 'instabidsCalculatorHeight',
				'dataVerifiedAt' => isset( $widget['data_verified_at'] ) ? (string) $widget['data_verified_at'] : self::get_data_verified_at(),
				'primarySources' => isset( $widget['primary_sources'] ) && is_array( $widget['primary_sources'] )
					? array_values( array_filter( $widget['primary_sources'], 'is_string' ) )
					: array(),
			);
		}

		usort(
			$items,
			static function ( $a, $b ) {
				return strcmp( $a['name'], $b['name'] );
			}
		);

		return $items;
	}

	/**
	 * Return ordered unique trade categories across live-embeddable widgets.
	 *
	 * @return array<int, string>
	 */
	public static function get_live_categories() {
		$data = self::load();
		$seen = array();
		foreach ( self::get_live_map() as $widget ) {
			if ( ! empty( $widget['category'] ) && is_string( $widget['category'] ) ) {
				$seen[ $widget['category'] ] = true;
			}
		}

		$ordered = array();
		if ( isset( $data['categories'] ) && is_array( $data['categories'] ) ) {
			foreach ( $data['categories'] as $cat ) {
				if ( is_string( $cat ) && isset( $seen[ $cat ] ) ) {
					$ordered[] = $cat;
					unset( $seen[ $cat ] );
				}
			}
		}

		if ( ! empty( $seen ) ) {
			$remaining = array_keys( $seen );
			sort( $remaining, SORT_STRING );
			$ordered = array_merge( $ordered, $remaining );
		}

		return $ordered;
	}

	/**
	 * Look up a live-embeddable widget by slug (fail closed on unknown or non-embed slugs).
	 *
	 * @param mixed $raw_slug Raw slug input.
	 * @return array<string, mixed>|null
	 */
	public static function find_live_widget( $raw_slug ) {
		$slug = self::normalize_slug( $raw_slug );
		if ( '' === $slug ) {
			return null;
		}
		$map = self::get_live_map();
		return isset( $map[ $slug ] ) ? $map[ $slug ] : null;
	}

	/**
	 * Normalize and sanitize a widget slug to lowercase alphanumeric + hyphen characters.
	 *
	 * @param mixed $raw_slug Raw slug input.
	 * @return string
	 */
	public static function normalize_slug( $raw_slug ) {
		if ( ! is_string( $raw_slug ) ) {
			return '';
		}
		$clean = strtolower( trim( $raw_slug ) );
		if ( function_exists( 'sanitize_key' ) ) {
			$clean = sanitize_key( $clean );
		} else {
			$clean = preg_replace( '/[^a-z0-9_-]/', '', $clean );
		}
		if ( ! is_string( $clean ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{0,99}$/', $clean ) ) {
			return '';
		}
		return $clean;
	}
}
