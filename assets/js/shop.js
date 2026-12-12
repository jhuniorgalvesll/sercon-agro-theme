/**
 * SERCON Agro Theme — mejoras de la tienda (sin dependencias).
 * - Botones +/- para los campos de cantidad nativos de WooCommerce.
 * - Panel de filtros en móviles.
 */
( function () {
	'use strict';

	var i18n = window.serconAgroShop || { decrease: 'Disminuir cantidad', increase: 'Aumentar cantidad' };

	/* Cantidad ------------------------------------------------------------ */
	function enhanceQuantity( wrapper ) {
		var input = wrapper.querySelector( 'input.qty' );
		if ( ! input || 'hidden' === input.type || wrapper.classList.contains( 'sa-has-qty-buttons' ) ) {
			return;
		}
		wrapper.classList.add( 'sa-has-qty-buttons' );

		function button( text, label, delta ) {
			var el = document.createElement( 'button' );
			el.type = 'button';
			el.className = 'sa-qty-button';
			el.textContent = text;
			el.setAttribute( 'aria-label', label );
			el.addEventListener( 'click', function () {
				var step = parseFloat( input.step ) || 1;
				var min = '' !== input.min ? parseFloat( input.min ) : 0;
				var max = '' !== input.max ? parseFloat( input.max ) : Infinity;
				var value = ( parseFloat( input.value ) || 0 ) + delta * step;
				value = Math.min( max, Math.max( min, value ) );
				input.value = String( Math.round( value * 1000 ) / 1000 );
				input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} );
			return el;
		}

		wrapper.insertBefore( button( '−', i18n.decrease, -1 ), input );
		wrapper.appendChild( button( '+', i18n.increase, 1 ) );
	}

	function enhanceAll() {
		document.querySelectorAll( '.woocommerce .quantity' ).forEach( enhanceQuantity );
	}

	/* Filtros en móviles ---------------------------------------------------- */
	function initFilters() {
		var panel = document.getElementById( 'sa-shop-filters' );
		var toggle = document.querySelector( '.sa-filter-toggle' );
		if ( ! panel || ! toggle ) {
			return;
		}
		var closeButton = panel.querySelector( '.sa-filter-close' );

		function set( open ) {
			panel.classList.toggle( 'is-open', open );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			document.body.classList.toggle( 'sa-lock', open );
			if ( open && closeButton ) {
				closeButton.focus();
			} else if ( ! open ) {
				toggle.focus();
			}
		}

		toggle.addEventListener( 'click', function () {
			set( true );
		} );
		if ( closeButton ) {
			closeButton.addEventListener( 'click', function () {
				set( false );
			} );
		}
		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && panel.classList.contains( 'is-open' ) ) {
				set( false );
			}
		} );
	}

	function init() {
		enhanceAll();
		initFilters();
		// El carrito clásico vuelve a pintar la tabla tras actualizarla.
		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'updated_cart_totals updated_wc_div', enhanceAll );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
