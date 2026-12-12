/**
 * SERCON Agro Theme — contador del carrito compatible con caché de página.
 *
 * El HTML puede servirse desde caché (LiteSpeed, WP Rocket, Cloudflare), así
 * que el contador se confirma en el navegador mediante la WooCommerce Store
 * API (GET /wc/store/v1/cart, sin datos privados en el HTML cacheado).
 * Solo se consulta si existe la cookie woocommerce_items_in_cart, es decir,
 * si el visitante tiene productos en el carrito.
 */
( function () {
	'use strict';

	var config = window.serconAgroCart || {};
	var pending = null;

	function hasCartCookie() {
		return /(?:^|;\s*)woocommerce_items_in_cart=1/.test( document.cookie );
	}

	function formatMoney( minor, totals ) {
		var decimals = parseInt( totals.currency_minor_unit, 10 ) || 0;
		var value = ( parseInt( minor, 10 ) || 0 ) / Math.pow( 10, decimals );
		var parts = value.toFixed( decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, totals.currency_thousand_separator || ',' );
		return ( totals.currency_prefix || '' ) + parts.join( totals.currency_decimal_separator || '.' ) + ( totals.currency_suffix || '' );
	}

	function render( count, totals ) {
		var items = 1 === count ? config.itemsOne : config.itemsMany;
		var minor;
		document.querySelectorAll( '.sa-cart-count' ).forEach( function ( badge ) {
			badge.textContent = String( count );
			badge.setAttribute( 'data-count', String( count ) );
		} );
		if ( items ) {
			document.querySelectorAll( '.sa-cart-summary__items' ).forEach( function ( el ) {
				el.textContent = items.replace( '%d', String( count ) );
			} );
		}
		if ( totals && 'undefined' !== typeof totals.total_items ) {
			minor = parseInt( totals.total_items, 10 ) + ( config.taxInTotal ? parseInt( totals.total_items_tax, 10 ) || 0 : 0 );
			document.querySelectorAll( '.sa-cart-summary__total' ).forEach( function ( el ) {
				el.textContent = formatMoney( minor, totals );
			} );
		}
	}

	function refresh() {
		if ( ! config.endpoint || ! window.fetch ) {
			return;
		}
		if ( ! hasCartCookie() ) {
			render( 0, null );
			return;
		}
		if ( pending ) {
			return;
		}
		pending = window.fetch( config.endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( data && 'number' === typeof data.items_count ) {
					render( data.items_count, data.totals );
				}
			} )
			.catch( function () {} )
			.then( function () {
				pending = null;
			} );
	}

	// Eventos del carrito clásico (jQuery de WooCommerce, si está presente).
	if ( window.jQuery ) {
		window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals wc_fragments_refreshed', refresh );
	}
	// Eventos de los bloques de WooCommerce.
	document.body.addEventListener( 'wc-blocks_added_to_cart', refresh );
	document.body.addEventListener( 'wc-blocks_removed_from_cart', refresh );
	// Volver con el botón "atrás" (bfcache).
	window.addEventListener( 'pageshow', function ( event ) {
		if ( event.persisted ) {
			refresh();
		}
	} );

	refresh();
}() );
