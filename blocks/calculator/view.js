/**
 * Local front-end height-resize listener for InstaBids Home Calculators.
 *
 * Strictly listens to height-only postMessage payloads sent by sandboxed
 * https://instabids.ai/us/embed/* iframes rendered by this plugin. Makes zero
 * network requests, loads zero remote scripts, and sets zero cookies or storage.
 *
 * @package InstaBids_Home_Calculators
 */
( function () {
	'use strict';

	if ( typeof window === 'undefined' || typeof document === 'undefined' ) {
		return;
	}

	if ( window.__instabidsCalcHeightListener ) {
		return;
	}
	window.__instabidsCalcHeightListener = true;

	var EXPECTED_ORIGIN = 'https://instabids.ai';
	var EXPECTED_PREFIX = EXPECTED_ORIGIN + '/us/embed/';
	var MIN_HEIGHT = 180;
	var MAX_HEIGHT = 3200;

	function findMatchingIframe( sourceWindow ) {
		if ( ! sourceWindow ) {
			return null;
		}
		var frames = document.querySelectorAll( 'iframe.instabids-calc-iframe' );
		for ( var i = 0; i < frames.length; i++ ) {
			var frame = frames[ i ];
			var src = frame.getAttribute( 'src' ) || '';
			if ( src.indexOf( EXPECTED_PREFIX ) === 0 && frame.contentWindow === sourceWindow ) {
				return frame;
			}
		}
		return null;
	}

	window.addEventListener( 'message', function ( event ) {
		if ( ! event || ! event.source ) {
			return;
		}
		// Sandboxed iframes without allow-same-origin report opaque origin "null";
		// pairing with exact contentWindow match against our /us/embed/ iframe enforces origin isolation.
		if ( event.origin !== EXPECTED_ORIGIN && event.origin !== 'null' ) {
			return;
		}
		if ( ! event.data || typeof event.data !== 'object' ) {
			return;
		}

		var frame = findMatchingIframe( event.source );
		if ( ! frame ) {
			return;
		}

		var heightKey = frame.getAttribute( 'data-instabids-height-key' ) || 'instabidsCalculatorHeight';
		var rawHeight = event.data.type === 'ib-embed-height' ? event.data.height : event.data[ heightKey ];
		if ( typeof rawHeight !== 'number' && typeof rawHeight !== 'string' ) {
			return;
		}

		var height = Number( rawHeight );
		if ( isFinite( height ) && height >= MIN_HEIGHT && height <= MAX_HEIGHT ) {
			frame.style.height = Math.round( height ) + 'px';
		}
	} );
} )();
