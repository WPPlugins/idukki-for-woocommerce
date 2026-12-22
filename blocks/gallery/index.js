/**
 * Editor UI for the Idukki gallery block. Plain ES5 against the wp.* globals
 * so the plugin ships without a build step. The storefront markup is
 * rendered by PHP (idukki_wc_render_block); the editor shows a placeholder
 * because the widget itself only runs on the storefront.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var data = window.idukkiWcEditor || {};

	function describe( attributes ) {
		var guid = attributes.guid || data.defaultGuid || '';
		var lines = [];
		lines.push(
			guid
				? __( 'Gallery: ', 'idukki-for-woocommerce' ) + guid + ( attributes.guid ? '' : __( ' (store default)', 'idukki-for-woocommerce' ) )
				: __( 'No gallery ID yet: set one in the block settings or a default in WooCommerce > Settings > Idukki.', 'idukki-for-woocommerce' )
		);
		if ( attributes.productFilter === 'auto' ) {
			lines.push( __( 'On a product page it shows content tagged with that product.', 'idukki-for-woocommerce' ) );
		} else if ( attributes.productFilter === 'custom' ) {
			lines.push( __( 'Filtered to product ID ', 'idukki-for-woocommerce' ) + ( attributes.productId || '?' ) );
		}
		if ( ! data.hasBguid ) {
			lines.push( __( 'Business ID is not set yet, so nothing renders on the storefront.', 'idukki-for-woocommerce' ) );
		}
		lines.push( __( 'The gallery itself renders on the storefront, not in the editor.', 'idukki-for-woocommerce' ) );
		return lines;
	}

	blocks.registerBlockType( 'idukki/gallery', {
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = blockEditor.useBlockProps ? blockEditor.useBlockProps() : {};
			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Gallery', 'idukki-for-woocommerce' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Gallery ID (guid)', 'idukki-for-woocommerce' ),
							help: __( 'From the Idukki dashboard embed code (data-guid). Leave empty to use the store default.', 'idukki-for-woocommerce' ),
							value: a.guid,
							onChange: function ( v ) {
								props.setAttributes( { guid: ( v || '' ).trim() } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Product filter', 'idukki-for-woocommerce' ),
							value: a.productFilter,
							options: [
								{ label: __( 'Current product (on product pages)', 'idukki-for-woocommerce' ), value: 'auto' },
								{ label: __( 'No filter', 'idukki-for-woocommerce' ), value: 'none' },
								{ label: __( 'A specific product ID', 'idukki-for-woocommerce' ), value: 'custom' },
							],
							onChange: function ( v ) {
								props.setAttributes( { productFilter: v } );
							},
						} ),
						a.productFilter === 'custom'
							? el( components.TextControl, {
									label: __( 'WooCommerce product ID', 'idukki-for-woocommerce' ),
									value: a.productId,
									onChange: function ( v ) {
										props.setAttributes( { productId: ( v || '' ).replace( /[^0-9]/g, '' ) } );
									},
							  } )
							: null
					)
				),
				el(
					'div',
					blockProps,
					el(
						components.Placeholder,
						{
							icon: 'format-gallery',
							label: __( 'Idukki gallery', 'idukki-for-woocommerce' ),
						},
						el(
							'div',
							null,
							describe( a ).map( function ( line, i ) {
								return el( 'p', { key: i, style: { margin: '0 0 4px' } }, line );
							} ),
							data.settingsUrl
								? el( 'a', { href: data.settingsUrl, target: '_blank', rel: 'noopener noreferrer' }, __( 'Idukki settings', 'idukki-for-woocommerce' ) )
								: null
						)
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
