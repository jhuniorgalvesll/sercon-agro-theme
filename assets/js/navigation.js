/**
 * SERCON Agro Theme — navegación accesible (sin dependencias).
 * - Panel lateral móvil (diálogo modal con gestión de foco y Escape).
 * - Megamenú de categorías (disclosure) con paneles por categoría.
 * - Desplegable de cuenta y acordeones del panel móvil.
 * - Botones de submenú del menú principal.
 * - Sombra del header fijo y variable --sa-header-height.
 */
( function () {
	'use strict';

	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
	var i18n = window.serconAgroI18n || {};

	/**
	 * Mantiene el foco dentro de un contenedor (Tab / Shift+Tab).
	 *
	 * @param {KeyboardEvent} event   Evento.
	 * @param {HTMLElement}   element Contenedor.
	 */
	function trapFocus( event, element ) {
		var nodes = Array.prototype.filter.call( element.querySelectorAll( FOCUSABLE ), function ( node ) {
			return node.offsetParent !== null;
		} );
		if ( ! nodes.length ) {
			return;
		}
		var first = nodes[ 0 ];
		var last = nodes[ nodes.length - 1 ];
		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		}
	}

	/* Panel lateral móvil ------------------------------------------------ */
	function initDrawer() {
		var drawer = document.getElementById( 'sa-drawer' );
		var toggles = document.querySelectorAll( '[aria-controls="sa-drawer"]' );
		if ( ! drawer || ! toggles.length ) {
			return;
		}
		var lastToggle = null;

		function close() {
			drawer.hidden = true;
			document.body.classList.remove( 'sa-lock' );
			toggles.forEach( function ( toggle ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
			} );
			document.removeEventListener( 'keydown', onKey );
			if ( lastToggle ) {
				lastToggle.focus();
			}
		}

		function onKey( event ) {
			if ( 'Escape' === event.key ) {
				close();
			} else if ( 'Tab' === event.key ) {
				trapFocus( event, drawer );
			}
		}

		function open( toggle ) {
			lastToggle = toggle;
			drawer.hidden = false;
			document.body.classList.add( 'sa-lock' );
			toggle.setAttribute( 'aria-expanded', 'true' );
			document.addEventListener( 'keydown', onKey );
			var target = drawer.querySelector( '[data-sa-close]:not(.sa-drawer__backdrop)' );
			if ( target ) {
				target.focus();
			}
		}

		toggles.forEach( function ( toggle ) {
			toggle.addEventListener( 'click', function () {
				if ( drawer.hidden ) {
					open( toggle );
				} else {
					close();
				}
			} );
		} );

		drawer.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-sa-close]' ) ) {
				close();
			}
		} );

		window.matchMedia( '(min-width: 1024px)' ).addEventListener( 'change', function ( mq ) {
			if ( mq.matches && ! drawer.hidden ) {
				close();
			}
		} );
	}

	/* Megamenú ----------------------------------------------------------- */
	function initDepartments() {
		var toggle = document.querySelector( '.sa-departments__toggle' );
		var panel = document.getElementById( 'sa-mega-menu' );
		if ( ! toggle || ! panel ) {
			return;
		}

		function set( expanded ) {
			toggle.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
			panel.hidden = ! expanded;
		}

		toggle.addEventListener( 'click', function () {
			set( 'true' !== toggle.getAttribute( 'aria-expanded' ) );
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! panel.hidden ) {
				set( false );
				toggle.focus();
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! panel.hidden && ! event.target.closest( '.sa-departments' ) ) {
				set( false );
			}
		} );

		panel.addEventListener( 'focusout', function ( event ) {
			if ( event.relatedTarget && ! event.relatedTarget.closest( '.sa-departments' ) ) {
				set( false );
			}
		} );

		// Megamenú vertical: el elemento activo muestra su panel de subcategorías.
		var items = panel.querySelectorAll( '.sa-mega__item' );
		var timer = null;

		function activate( item ) {
			items.forEach( function ( other ) {
				other.classList.toggle( 'is-active', other === item );
			} );
		}

		items.forEach( function ( item ) {
			item.addEventListener( 'mouseenter', function () {
				window.clearTimeout( timer );
				// Pequeña espera para no cambiar de panel al cruzar en diagonal.
				timer = window.setTimeout( function () {
					activate( item );
				}, 80 );
			} );
			var link = item.querySelector( '.sa-mega__link' );
			if ( link ) {
				link.addEventListener( 'focus', function () {
					activate( item );
				} );
			}
		} );
	}

	/* Desplegables (cuenta) --------------------------------------------- */
	function initDropdowns() {
		document.querySelectorAll( '[data-sa-dropdown]' ).forEach( function ( wrap ) {
			var button = wrap.querySelector( '[aria-controls]' );
			var menu = button ? document.getElementById( button.getAttribute( 'aria-controls' ) ) : null;
			if ( ! menu ) {
				return;
			}

			function set( open ) {
				button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				menu.hidden = ! open;
			}

			button.addEventListener( 'click', function () {
				set( menu.hidden );
			} );
			wrap.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key && ! menu.hidden ) {
					set( false );
					button.focus();
				}
			} );
			wrap.addEventListener( 'focusout', function ( event ) {
				if ( event.relatedTarget && ! wrap.contains( event.relatedTarget ) ) {
					set( false );
				}
			} );
			document.addEventListener( 'click', function ( event ) {
				if ( ! menu.hidden && ! wrap.contains( event.target ) ) {
					set( false );
				}
			} );
		} );
	}

	/* Acordeones (categorías del panel móvil) --------------------------- */
	function initAccordions() {
		document.querySelectorAll( '[data-sa-accordion]' ).forEach( function ( button ) {
			var target = document.getElementById( button.getAttribute( 'aria-controls' ) );
			if ( ! target ) {
				return;
			}
			button.addEventListener( 'click', function () {
				var open = 'true' !== button.getAttribute( 'aria-expanded' );
				button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				target.hidden = ! open;
			} );
		} );
	}

	/* Submenús ----------------------------------------------------------- */
	function initSubmenus() {
		document.querySelectorAll( '.sa-submenu-toggle' ).forEach( function ( button ) {
			var item = button.closest( 'li' );
			var label = button.getAttribute( 'aria-label' ) || '';
			button.addEventListener( 'click', function () {
				var open = 'true' !== button.getAttribute( 'aria-expanded' );
				button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				item.classList.toggle( 'is-open', open );
				if ( i18n.openSubmenu && i18n.closeSubmenu ) {
					button.setAttribute( 'aria-label', label.replace( open ? i18n.openSubmenu : i18n.closeSubmenu, open ? i18n.closeSubmenu : i18n.openSubmenu ) );
				}
			} );
			item.addEventListener( 'keydown', function ( event ) {
				if ( 'Escape' === event.key && item.classList.contains( 'is-open' ) ) {
					item.classList.remove( 'is-open' );
					button.setAttribute( 'aria-expanded', 'false' );
					button.focus();
				}
			} );
		} );
	}

	/* Header fijo -------------------------------------------------------- */
	function initStickyHeader() {
		var header = document.getElementById( 'sa-header' );
		if ( ! header ) {
			return;
		}
		var root = document.documentElement;

		function measure() {
			root.style.setProperty( '--sa-header-height', header.offsetHeight + 'px' );
		}
		measure();
		window.addEventListener( 'resize', measure, { passive: true } );

		if ( ! document.body.classList.contains( 'sa-has-sticky-header' ) || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var sentinel = document.createElement( 'div' );
		sentinel.setAttribute( 'aria-hidden', 'true' );
		sentinel.style.cssText = 'position:absolute;top:0;height:1px;width:1px;';
		document.body.prepend( sentinel );
		new window.IntersectionObserver( function ( entries ) {
			header.classList.toggle( 'is-stuck', ! entries[ 0 ].isIntersecting );
		} ).observe( sentinel );
	}

	function init() {
		initDrawer();
		initDepartments();
		initDropdowns();
		initAccordions();
		initSubmenus();
		initStickyHeader();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
