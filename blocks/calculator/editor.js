/**
 * Gutenberg Block Editor UI for Home Project Calculators & Remodel Tools – InstaBids.
 *
 * Pure utility block: reads only the locally bundled catalog localized via PHP.
 * Makes zero external HTTP requests in the WordPress editor unless the publisher
 * explicitly enables the opt-in Live Preview toggle in the block sidebar.
 *
 * @package InstaBids_Home_Calculators
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.blockEditor || ! wp.components || ! wp.element || ! wp.i18n ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useMemo = wp.element.useMemo;
	var __ = wp.i18n.__;

	var localized = window.instabidsHomeCalculatorsData || {};
	var origin = typeof localized.origin === 'string' && localized.origin ? localized.origin.replace( /\/+$/, '' ) : 'https://instabids.ai';
	var allWidgets = Array.isArray( localized.widgets ) ? localized.widgets : [];
	var allCategories = Array.isArray( localized.categories ) ? localized.categories : [];
	var catalogDate = typeof localized.dataVerifiedAt === 'string' ? localized.dataVerifiedAt : '';
	var IFRAME_SANDBOX = 'allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads';

	function findWidget( slug ) {
		for ( var i = 0; i < allWidgets.length; i++ ) {
			if ( allWidgets[ i ].slug === slug ) {
				return allWidgets[ i ];
			}
		}
		return allWidgets.length > 0 ? allWidgets[ 0 ] : null;
	}

	function clampWidth( value ) {
		var parsed = parseInt( value, 10 );
		if ( isNaN( parsed ) ) {
			return 720;
		}
		return Math.max( 320, Math.min( 1200, parsed ) );
	}

	function buildEmbedUrl( widget ) {
		if ( ! widget ) {
			return '';
		}
		var embedPath = widget.embedPath || widget.embed_path || '';
		if ( typeof embedPath !== 'string' || embedPath.indexOf( '/us/embed/' ) !== 0 ) {
			return '';
		}
		return origin + embedPath.split( '?' )[ 0 ].split( '#' )[ 0 ];
	}

	registerBlockType( 'instabids/home-calculator', {
		edit: function EditCalculatorBlock( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var slug = attributes.slug || 'paint';
			var maxWidth = clampWidth( attributes.maxWidth );
			var showCredit = Boolean( attributes.credit );

			var categoryState = useState( '' );
			var selectedCategory = categoryState[ 0 ];
			var setSelectedCategory = categoryState[ 1 ];

			var searchState = useState( '' );
			var searchQuery = searchState[ 0 ];
			var setSearchQuery = searchState[ 1 ];

			// Strictly opt-in editor live preview (OFF by default: zero editor network requests).
			var previewState = useState( false );
			var livePreview = previewState[ 0 ];
			var setLivePreview = previewState[ 1 ];

			var filteredWidgets = useMemo(
				function () {
					var q = searchQuery.trim().toLowerCase();
					return allWidgets.filter( function ( item ) {
						if ( selectedCategory && item.category !== selectedCategory ) {
							return false;
						}
						if ( ! q ) {
							return true;
						}
						return (
							item.name.toLowerCase().indexOf( q ) !== -1 ||
							item.slug.toLowerCase().indexOf( q ) !== -1 ||
							item.category.toLowerCase().indexOf( q ) !== -1
						);
					} );
				},
				[ selectedCategory, searchQuery ]
			);

			var currentWidget = findWidget( slug );
			var embedUrl = buildEmbedUrl( currentWidget );
			var widgetDate = ( currentWidget && ( currentWidget.dataVerifiedAt || currentWidget.data_verified_at ) ) || catalogDate;
			var widgetSources = currentWidget && Array.isArray( currentWidget.primarySources || currentWidget.primary_sources )
				? ( currentWidget.primarySources || currentWidget.primary_sources )
				: [];

			var categoryOptions = [ { label: __( 'All 9 trades', 'instabids-home-calculators' ), value: '' } ].concat(
				allCategories.map( function ( cat ) {
					return { label: cat, value: cat };
				} )
			);

			var widgetOptions = filteredWidgets.map( function ( item ) {
				return {
					label: item.name + ' (' + item.slug + ')',
					value: item.slug,
				};
			} );

			if ( currentWidget && ! filteredWidgets.some( function ( item ) { return item.slug === currentWidget.slug; } ) ) {
				widgetOptions.unshift( {
					label: currentWidget.name + ' (' + currentWidget.slug + ')',
					value: currentWidget.slug,
				} );
			}

			var blockProps = useBlockProps( {
				className: 'instabids-calc-editor-card',
			} );

			var shortcodePreview =
				'[instabids_calculator slug="' +
				( currentWidget ? currentWidget.slug : slug ) +
				'" max_width="' +
				maxWidth +
				'" credit="' +
				( showCredit ? 'on' : 'off' ) +
				'"]';

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{
							title: __( 'Calculator Settings', 'instabids-home-calculators' ),
							initialOpen: true,
						},
						el( TextControl, {
							label: __( 'Filter calculators', 'instabids-home-calculators' ),
							value: searchQuery,
							onChange: setSearchQuery,
							placeholder: __( 'Search by name or slug (e.g. roof, hvac, paint)', 'instabids-home-calculators' ),
						} ),
						el( SelectControl, {
							label: __( 'Trade category', 'instabids-home-calculators' ),
							value: selectedCategory,
							options: categoryOptions,
							onChange: setSelectedCategory,
						} ),
						el( SelectControl, {
							label: __( 'Calculator or tool', 'instabids-home-calculators' ),
							value: currentWidget ? currentWidget.slug : slug,
							options: widgetOptions,
							onChange: function ( nextSlug ) {
								setAttributes( { slug: nextSlug } );
							},
						} ),
						el( RangeControl, {
							label: __( 'Maximum width (px)', 'instabids-home-calculators' ),
							value: maxWidth,
							min: 320,
							max: 1200,
							step: 20,
							onChange: function ( nextWidth ) {
								setAttributes( { maxWidth: clampWidth( nextWidth ) } );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Preview live widget in editor', 'instabids-home-calculators' ),
							help: __( 'Off by default so the editor makes zero external requests. Enable to preview the sandboxed iframe here.', 'instabids-home-calculators' ),
							checked: livePreview, // ib-copy-allow (WordPress ToggleControl prop name)
							onChange: function ( nextPreview ) {
								setLivePreview( Boolean( nextPreview ) );
							},
						} ),
						el( ToggleControl, {
							label: __( 'Show optional brand credit link', 'instabids-home-calculators' ),
							help: __( 'Off by default. When enabled, displays a plain "Tool by InstaBids" link with rel="nofollow noopener".', 'instabids-home-calculators' ),
							checked: showCredit, // ib-copy-allow (WordPress ToggleControl prop name)
							onChange: function ( nextCredit ) {
								setAttributes( { credit: Boolean( nextCredit ) } );
							},
						} )
					),
					el(
						PanelBody,
						{
							title: __( 'Reference Data & Sources', 'instabids-home-calculators' ),
							initialOpen: false,
						},
						el(
							'p',
							{ className: 'instabids-calc-inspector-meta' },
							el( 'strong', null, __( 'Catalog date: ', 'instabids-home-calculators' ) ),
							widgetDate || __( 'Not set', 'instabids-home-calculators' )
						),
						widgetSources.length > 0
							? el(
								Fragment,
								null,
								el(
									'p',
									{ className: 'instabids-calc-inspector-meta' },
									el( 'strong', null, __( 'Primary sources:', 'instabids-home-calculators' ) )
								),
								el(
									'ul',
									{ className: 'instabids-calc-inspector-sources' },
									widgetSources.map( function ( src, idx ) {
										return el( 'li', { key: String( idx ) }, src );
									} )
								)
							)
							: null
					)
				),
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'instabids-calc-editor-header' },
						el( 'strong', null, __( 'Home Project Calculator (InstaBids)', 'instabids-home-calculators' ) ),
						el(
							'span',
							{ className: 'instabids-calc-editor-badge' },
							currentWidget ? currentWidget.category : __( 'Widget', 'instabids-home-calculators' )
						)
					),
					el(
						'p',
						{ className: 'instabids-calc-editor-title' },
						currentWidget ? currentWidget.title : slug
					),
					livePreview && embedUrl
						? el(
							'div',
							{
								className: 'instabids-calc-editor-preview-wrap',
								style: { maxWidth: maxWidth + 'px' },
							},
							el( 'iframe', {
								className: 'instabids-calc-editor-iframe',
								src: embedUrl,
								title: currentWidget ? currentWidget.title : slug,
								loading: 'lazy',
								sandbox: IFRAME_SANDBOX,
								style: {
									width: '100%',
									height: ( currentWidget && currentWidget.defaultHeight ? currentWidget.defaultHeight : 640 ) + 'px',
								},
							} )
						)
						: el(
							'p',
							{ className: 'instabids-calc-editor-meta' },
							__( 'Renders on the front end inside a sandboxed iframe (zero remote JS in host DOM, zero cookies). Enable "Preview live widget in editor" in the sidebar to load a live preview here.', 'instabids-home-calculators' )
						),
					el(
						'code',
						{ className: 'instabids-calc-editor-code' },
						shortcodePreview
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
