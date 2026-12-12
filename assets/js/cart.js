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

	function render( count ) {
		document.querySelectorAll( '.sa-cart-count' ).forEach( function ( badge ) {
			badge.textContent = String( count );
			badge.setAttribute( 'data-count', String( count ) );
		} );
		if ( config.label ) {
			document.querySelectorAll( '.sa-header__action--cart' ).forEach( function ( link ) {
				link.setAttribute( 'aria-label', config.label.replace( '%d', String( count ) ) );
			} );
		}
	}

	function refresh() {
		if ( ! config.endpoint || ! window.fetch ) {
			return;
		}
		if ( ! hasCartCookie() ) {
			render( 0 );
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
					render( data.items_count );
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
