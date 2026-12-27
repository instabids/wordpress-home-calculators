<?php
/**
 * CLI unit & WordPress-shim integration test suite for Home Project Calculators & Remodel Tools – InstaBids.
 *
 * Run: php tests/test-plugin.php
 *
 * @package InstaBids_Home_Calculators
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$registered_styles     = array();
$registered_scripts    = array();
$localized_scripts     = array();
$registered_blocks     = array();
$registered_shortcodes = array();
$enqueued_styles       = array();
$enqueued_scripts      = array();
$registered_actions    = array();

function plugin_dir_path( string $file ): string {
	return rtrim( dirname( $file ), '/' ) . '/';
}

function plugin_dir_url( string $file ): string {
	return 'https://example.org/wp-content/plugins/' . basename( dirname( $file ) ) . '/';
}

function add_action( string $hook, callable $cb ): void {
	global $registered_actions;
	$registered_actions[ $hook ][] = $cb;
}

function wp_register_style( string $handle, string $src, array $deps = array(), string $ver = '' ): void {
	global $registered_styles;
	$registered_styles[ $handle ] = compact( 'src', 'deps', 'ver' );
}

function wp_enqueue_style( string $handle ): void {
	global $enqueued_styles;
	$enqueued_styles[] = $handle;
}

function wp_register_script( string $handle, string $src, array $deps = array(), string $ver = '', $args = false ): void {
	global $registered_scripts;
	$registered_scripts[ $handle ] = compact( 'src', 'deps', 'ver', 'args' );
}

function wp_enqueue_script( string $handle ): void {
	global $enqueued_scripts;
	$enqueued_scripts[] = $handle;
}

function wp_localize_script( string $handle, string $object_name, array $l10n ): void {
	global $localized_scripts;
	$localized_scripts[ $handle ] = compact( 'object_name', 'l10n' );
}

function register_block_type( string $block_dir ): void {
	global $registered_blocks;
	$registered_blocks[] = $block_dir;
}

function add_shortcode( string $tag, callable $cb ): void {
	global $registered_shortcodes;
	$registered_shortcodes[ $tag ] = $cb;
}

function shortcode_atts( array $pairs, array $atts, string $shortcode = '' ): array {
	$out = array();
	foreach ( $pairs as $name => $default ) {
		$out[ $name ] = array_key_exists( $name, $atts ) ? $atts[ $name ] : $default;
	}
	return $out;
}

function sanitize_key( string $key ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
}

function absint( $maybeint ): int {
	return abs( (int) $maybeint );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return esc_html( $text );
}

function esc_url( string $url ): string {
	$clean = filter_var( $url, FILTER_SANITIZE_URL );
	return htmlspecialchars( is_string( $clean ) ? $clean : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

function get_block_wrapper_attributes( array $extra = array() ): string {
	$cls = 'wp-block-instabids-home-calculator';
	if ( ! empty( $extra['class'] ) ) {
		$cls .= ' ' . $extra['class'];
	}
	return 'class="' . esc_attr( $cls ) . '"';
}

$assertions = 0;
function assert_true( bool $cond, string $msg ): void {
	global $assertions;
	++$assertions;
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

function assert_same( $expected, $actual, string $msg ): void {
	global $assertions;
	++$assertions;
	if ( $expected !== $actual ) {
		fwrite(
			STDERR,
			"FAIL: {$msg}\n  Expected: " . var_export( $expected, true ) . "\n  Actual:   " . var_export( $actual, true ) . "\n"
		);
		exit( 1 );
	}
}

require_once dirname( __DIR__ ) . '/instabids-home-calculators.php';

// 1. Plugin initialization hooks & local asset registrations (zero remote scripts).
assert_true( isset( $registered_actions['init'] ) && count( $registered_actions['init'] ) === 1, 'registers init action' );
instabids_calc_init();

assert_true( isset( $registered_styles['instabids-home-calculators-style'] ), 'registers front-end style' );
assert_true( isset( $registered_styles['instabids-home-calculators-editor-style'] ), 'registers editor style' );
assert_true( isset( $registered_scripts['instabids-home-calculators-view'] ), 'registers local front-end view script' );
assert_true(
	str_contains( $registered_scripts['instabids-home-calculators-view']['src'], 'blocks/calculator/view.js' ),
	'view script points to local blocks/calculator/view.js'
);
assert_true( isset( $registered_scripts['instabids-home-calculators-editor'] ), 'registers editor script' );
assert_true( isset( $localized_scripts['instabids-home-calculators-editor'] ), 'localizes catalog data for block editor' );
assert_same( 'instabidsHomeCalculatorsData', $localized_scripts['instabids-home-calculators-editor']['object_name'], 'localized JS global name' );
assert_same( '2026-12-26', $localized_scripts['instabids-home-calculators-editor']['l10n']['dataVerifiedAt'], 'localizes dataVerifiedAt ISO date' );
assert_true( count( $localized_scripts['instabids-home-calculators-editor']['l10n']['primarySources'] ) === 9, 'localizes 9 trade primary sources' );
assert_same( 1, count( $registered_blocks ), 'registers Gutenberg block directory' );
assert_true( isset( $registered_shortcodes['instabids_calculator'] ), 'registers [instabids_calculator] shortcode' );

// 2. Catalog counts, 9 clean trades, & metadata integrity.
$counts = Instabids_Calc_Catalog::get_counts();
assert_same( 165, $counts['total_calculators'], 'catalog includes all 165 calculators' );
assert_same( 97, $counts['live_calculator_embeds'], 'catalog includes 97 live calculator embeds' );
assert_same( 7, $counts['live_reference_embeds'], 'catalog includes 7 live reference embeds' );
assert_same( 104, $counts['total_live_embeds'], 'catalog includes 104 total live embeds' );

$expected_trades = array(
	'Roofing',
	'HVAC & Energy',
	'Concrete & Masonry',
	'Paint & Finishes',
	'Flooring & Tile',
	'Electrical & Solar',
	'Plumbing & Water',
	'Outdoor/Decks/Fences',
	'Homeowner Laws',
);
assert_same( $expected_trades, Instabids_Calc_Catalog::get_live_categories(), 'live categories collapsed to exact 9 trades' );

$live_widgets = Instabids_Calc_Catalog::get_live_widgets();
assert_same( 104, count( $live_widgets ), 'get_live_widgets returns exactly 104 live embeds' );

// 3. Default shortcode rendering: direct sandboxed <iframe>, ZERO <script> tags, credit OFF by default (WP.org Guidelines #8 & #10).
$default_html = instabids_calc_shortcode_handler( array( 'slug' => 'paint' ) );
assert_true( str_contains( $default_html, '<iframe ' ), 'renders direct <iframe>' );
assert_true( ! str_contains( $default_html, '<script' ), 'emits ZERO <script> tags in HTML (PCP & Guideline #8 compliant)' );
assert_true( ! str_contains( $default_html, 'w.js' ), 'zero remote w.js loader reference' );
assert_true( str_contains( $default_html, 'src="https://instabids.ai/us/embed/calculators/paint"' ), 'sets direct calculator iframe src' );
assert_true( str_contains( $default_html, 'loading="lazy"' ), 'uses native lazy loading on iframe' );
assert_true(
	str_contains( $default_html, 'sandbox="allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads"' ),
	'sets strict iframe sandbox without allow-same-origin'
);
assert_true( str_contains( $default_html, 'style="max-width:720px;"' ), 'defaults max width to 720px' );
assert_true( str_contains( $default_html, 'data-instabids-height-key="instabidsCalculatorHeight"' ), 'sets height key data attribute' );
assert_true( ! str_contains( $default_html, '<a ' ), 'default render emits ZERO outbound links (credit=off)' );
assert_true( ! str_contains( $default_html, 'data-partner' ), 'never emits data-partner' );
assert_true( ! str_contains( $default_html, '?ref=' ), 'never emits ?ref=' );
assert_true( ! str_contains( $default_html, 'utm_' ), 'never emits utm_ params' );
assert_true( in_array( 'instabids-home-calculators-style', $enqueued_styles, true ), 'enqueues front-end stylesheet on shortcode render' );
assert_true( in_array( 'instabids-home-calculators-view', $enqueued_scripts, true ), 'enqueues local view.js on shortcode render' );

// 4. Opt-in credit="on": brand-only anchor with strict rel="nofollow noopener" and clean canonical URL.
$credit_html = instabids_calc_shortcode_handler(
	array(
		'slug'      => 'roof-squares',
		'max_width' => '840',
		'credit'    => 'on',
	)
);
assert_true( str_contains( $credit_html, 'src="https://instabids.ai/us/embed/calculators/roof-squares"' ), 'renders roof-squares iframe' );
assert_true( ! str_contains( $credit_html, '<script' ), 'zero <script> tag on credit render' );
assert_true( str_contains( $credit_html, 'style="max-width:840px;"' ), 'honors custom max_width' );
assert_true(
	str_contains( $credit_html, 'Tool by <a href="https://instabids.ai/us/calculators/roof-squares" target="_blank" rel="nofollow noopener">InstaBids</a>' ),
	'opt-in credit emits clean canonical brand-only link with rel="nofollow noopener"'
);
assert_true( ! str_contains( $credit_html, '?ref=' ) && ! str_contains( $credit_html, 'utm_' ) && ! str_contains( $credit_html, 'partner' ), 'credit render has zero referral/tracking/partner params' );

// 5. Width clamping bounds.
assert_same( 320, Instabids_Calc_Renderer::sanitize_max_width( 100 ), 'clamps width floor to 320' );
assert_same( 1200, Instabids_Calc_Renderer::sanitize_max_width( 9999 ), 'clamps width ceiling to 1200' );
assert_same( 720, Instabids_Calc_Renderer::sanitize_max_width( '' ), 'defaults empty width to 720' );

// 6. Fail-closed slug allowlist & XSS resistance.
$enqueued_before = count( $enqueued_scripts );
$bad_slugs       = array(
	'',
	'nonexistent-calculator',
	'"><script>alert(1)</script>',
	'../etc/passwd',
	'paint?partner=evil',
	'board-foot', // in 165-calculator catalog but embed_live=false (must fail closed!)
);
foreach ( $bad_slugs as $bad ) {
	assert_same( '', instabids_calc_shortcode_handler( array( 'slug' => $bad ) ), "fails closed on unsupported/malicious slug: {$bad}" );
}
assert_same( $enqueued_before, count( $enqueued_scripts ), 'does not enqueue view.js when shortcode fails closed' );

// 7. Gutenberg dynamic render.php execution (credit=false default, credit=true opt-in).
$render_block = static function ( array $attributes ): string {
	$content = '';
	$block   = null;
	ob_start();
	require dirname( __DIR__ ) . '/blocks/calculator/render.php';
	return (string) ob_get_clean();
};

$block_default = $render_block( array( 'slug' => 'concrete', 'maxWidth' => 640, 'credit' => false ) );
assert_true( str_contains( $block_default, 'wp-block-instabids-home-calculator' ), 'block render uses block wrapper class' );
assert_true( str_contains( $block_default, 'src="https://instabids.ai/us/embed/calculators/concrete"' ), 'block render sets concrete iframe src' );
assert_true( str_contains( $block_default, 'style="max-width:640px;"' ), 'block render sets maxWidth' );
assert_true( ! str_contains( $block_default, '<script' ), 'block render emits zero <script> tags' );
assert_true( ! str_contains( $block_default, '<a ' ), 'block render emits zero links when credit=false' );

$block_credit = $render_block( array( 'slug' => 'deposit-limits', 'maxWidth' => 600, 'credit' => true ) );
assert_true( str_contains( $block_credit, 'src="https://instabids.ai/us/embed/deposit-limits"' ), 'block render supports static reference iframe' );
assert_true( str_contains( $block_credit, 'data-instabids-height-key="instabidsDepositHeight"' ), 'reference iframe carries specific height key' );
assert_true(
	str_contains( $block_credit, 'href="https://instabids.ai/us/contractor-deposit-limits" target="_blank" rel="nofollow noopener">InstaBids</a>' ),
	'reference embed credit uses canonical path with rel="nofollow noopener"'
);

// 8. Every single one of the 104 live embeds renders cleanly without <script>, partner/ref/utm, or default links.
foreach ( $live_widgets as $w ) {
	$html = Instabids_Calc_Renderer::render( array( 'slug' => $w['slug'] ) );
	assert_true( str_contains( $html, 'src="https://instabids.ai' . $w['embedPath'] . '"' ), "renders direct iframe for {$w['slug']}" );
	assert_true( str_contains( $html, 'data-instabids-height-key="' . $w['heightKey'] . '"' ), "sets height key for {$w['slug']}" );
	assert_true( ! str_contains( $html, '<script' ), "zero <script> tag for {$w['slug']}" );
	assert_true( ! str_contains( $html, '<a ' ), "no default link for {$w['slug']}" );
	assert_true( ! str_contains( $html, 'partner' ) && ! str_contains( $html, '?ref=' ) && ! str_contains( $html, 'utm_' ), "pure utility check for {$w['slug']}" );
}

echo "PASS: test-plugin.php ({$assertions} assertions passed across 104 live embeds)\n";
