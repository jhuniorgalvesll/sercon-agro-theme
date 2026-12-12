/**
 * SERCON Agro Theme — carrusel del banner principal.
 * Desplazamiento nativo con scroll-snap; los botones solo desplazan el
 * contenedor. Sin reproducción automática (WCAG 2.2.2).
 */
( function () {
	'use strict';

	document.querySelectorAll( '[data-sa-rail]' ).forEach( function ( track ) {
		var section = track.closest( 'section' );
		if ( ! section ) {
			return;
		}
		var prev = section.querySelector( '.sa-rail-prev' );
		var next = section.querySelector( '.sa-rail-next' );

		function go( direction ) {
			var width = track.clientWidth;
			var max = track.scrollWidth - width;
			var target = track.scrollLeft + direction * width;
			if ( target > max + 1 ) {
				target = 0;
			} else if ( target < -1 ) {
				target = max;
			}
			track.scrollTo( { left: target } );
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( -1 );
			} );
		}
		if ( next ) {
			next.addEventListener( 'click', function () {
				go( 1 );
			} );
		}
		track.addEventListener( 'keydown', function ( event ) {
			if ( 'ArrowRight' === event.key ) {
				event.preventDefault();
				go( 1 );
			} else if ( 'ArrowLeft' === event.key ) {
				event.preventDefault();
				go( -1 );
			}
		} );
	} );
}() );
