/**
 * SERCON Agro Theme — checkout de 5 pasos (JavaScript nativo).
 *
 * Capa de presentación sobre el formulario nativo de WooCommerce: muestra un
 * paso a la vez, valida cada paso antes de avanzar y conserva lo ingresado
 * (los campos nunca se borran, solo se ocultan). La validación definitiva la
 * hace el servidor al confirmar el pedido.
 *
 * Se usa jQuery solo para escuchar los eventos que emite WooCommerce
 * (updated_checkout, checkout_error) y pedirle que recalcule (update_checkout).
 */
( function () {
	'use strict';

	var cfg = window.serconAgroSteps || {};
	var i18n = cfg.i18n || {};
	var base = window.serconAgroCheckout || {};
	var U = window.serconAgroCheckoutUtils || {};
	var $ = window.jQuery;
	var TOTAL = 5;
	var REQUIRED_STEP3 = [ 'sercon_agency_id', 'sercon_agency_name', 'sercon_agency_address', 'sercon_delivery_address', 'sercon_recipient_name', 'sercon_recipient_doc_type', 'sercon_recipient_doc', 'sercon_recipient_phone' ];

	var form;
	var title;
	var status;
	var titles = {};
	var current = 1;
	var reached = 1;
	var ubigeo = null;

	function qs( sel, root ) {
		return ( root || document ).querySelector( sel );
	}

	function qsa( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}

	function byId( id ) {
		return document.getElementById( id );
	}

	function fmt( str ) {
		var args = arguments;
		var next = 1;
		return String( str || '' ).replace( /%(\d)\$s|%s/g, function ( m, n ) {
			return String( n ? args[ parseInt( n, 10 ) ] : args[ next++ ] );
		} );
	}

	function value( id ) {
		var el = byId( id );
		return el ? String( el.value || '' ).trim() : '';
	}

	function optionText( id ) {
		var el = byId( id );
		if ( el && 'SELECT' === el.tagName && el.selectedIndex >= 0 && '' !== el.value ) {
			return el.options[ el.selectedIndex ].text.trim();
		}
		return el ? String( el.value || '' ).trim() : '';
	}

	function isShown( el ) {
		return !! ( el && ( el.offsetWidth || el.offsetHeight || el.getClientRects().length ) );
	}

	function trigger( name ) {
		if ( $ ) {
			$( document.body ).trigger( name );
		}
	}

	function stepOf( el ) {
		var row = el && el.closest ? el.closest( '[class*="sa-step-"]' ) : null;
		var match = row ? row.className.match( /\bsa-step-(\d)\b/ ) : null;
		return match ? parseInt( match[ 1 ], 10 ) : 0;
	}

	function announce( text ) {
		if ( status ) {
			status.textContent = '';
			window.setTimeout( function () {
				status.textContent = text;
			}, 50 );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Pasos                                                               */
	/* ------------------------------------------------------------------ */

	function tagRows() {
		qsa( '.sa-msc__billing .form-row, .woocommerce-account-fields .form-row', form ).forEach( function ( row ) {
			if ( ! /\bsa-step-\d\b/.test( row.className ) ) {
				row.classList.add( 'sa-step-1' );
			}
		} );
		qsa( '.sa-msc__shipping .form-row', form ).forEach( function ( row ) {
			if ( ! /\bsa-step-\d\b/.test( row.className ) ) {
				row.classList.add( 'sa-step-3' );
			}
		} );
	}

	function go( n, focus ) {
		n = Math.max( 1, Math.min( TOTAL, n ) );
		current = n;
		reached = Math.max( reached, n );
		form.setAttribute( 'data-sa-step', String( n ) );

		qsa( '.sa-msc__progress-item', form ).forEach( function ( item ) {
			var i = parseInt( item.getAttribute( 'data-sa-step-item' ), 10 );
			var button = qs( 'button', item );
			var state = qs( '.sa-msc__progress-state', item );
			item.classList.toggle( 'is-current', i === n );
			item.classList.toggle( 'is-done', i < n || ( i <= reached && i !== n ) );
			button.disabled = i > reached;
			if ( i === n ) {
				button.setAttribute( 'aria-current', 'step' );
			} else {
				button.removeAttribute( 'aria-current' );
			}
			if ( state ) {
				state.textContent = i === n ? ' (' + ( i18n.current || 'actual' ) + ')' : '';
			}
		} );

		title.textContent = fmt( i18n.step, n, TOTAL, titles[ n ] || '' );
		qs( '.sa-msc__prev', form ).hidden = 1 === n;
		qs( '.sa-msc__next', form ).hidden = TOTAL === n;

		if ( 3 === n ) {
			refreshShipping();
		}
		if ( 4 === n ) {
			buildSummary();
		}
		if ( 5 === n ) {
			updateTotal();
		}
		if ( false !== focus ) {
			title.focus( { preventScroll: true } );
			title.scrollIntoView( { block: 'start', behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Validación por paso                                                 */
	/* ------------------------------------------------------------------ */

	function fieldValue( row, input ) {
		var checked;
		if ( 'checkbox' === input.type ) {
			return input.checked ? '1' : '';
		}
		if ( 'radio' === input.type ) {
			checked = qs( 'input[type="radio"]:checked', row );
			return checked ? checked.value : '';
		}
		return String( input.value || '' ).trim();
	}

	function customError( id, val ) {
		var docType = value( 'billing_sercon_document_type' );
		switch ( id ) {
			case 'billing_sercon_document_number':
				return U.documentError ? U.documentError( docType, val ) : '';
			case 'billing_phone':
			case 'sercon_recipient_phone':
				return '' !== val && U.isValidPhone && ! U.isValidPhone( val ) ? base.phone : '';
			case 'billing_sercon_business_name':
				return 'ruc' === docType && '' === val ? i18n.required : '';
			case 'sercon_invoice_ruc':
				if ( '' === val ) {
					return i18n.required;
				}
				return U.isValidRuc && ! U.isValidRuc( val ) ? base.invoice : '';
			case 'sercon_invoice_name':
			case 'sercon_invoice_address':
				return '' === val ? i18n.required : '';
			case 'sercon_recipient_doc':
				if ( '' === val ) {
					return i18n.required;
				}
				return U.documentError ? U.documentError( value( 'sercon_recipient_doc_type' ), val ) : '';
		}
		if ( REQUIRED_STEP3.indexOf( id ) > -1 && '' === val ) {
			return i18n.required;
		}
		return '';
	}

	function validateStep( n ) {
		var invalid = [];
		var ratesBox;
		var hasRates;

		qsa( '.form-row.sa-step-' + n, form ).forEach( function ( row ) {
			var input = qs( 'input:not([type="hidden"]), select, textarea', row );
			var val;
			var msg = '';
			if ( ! input || row.hidden || ! isShown( row ) || input.disabled ) {
				return;
			}
			val = fieldValue( row, input );
			if ( row.classList.contains( 'validate-required' ) && '' === val ) {
				msg = i18n.required;
			} else if ( '' !== val && row.classList.contains( 'validate-email' ) && ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( val ) ) {
				msg = i18n.email;
			} else {
				msg = customError( input.id, val );
			}
			if ( U.setError ) {
				U.setError( input, msg );
			}
			if ( msg ) {
				invalid.push( input );
			}
		} );

		if ( 3 === n ) {
			ratesBox = qs( '.sa-msc-rates', form );
			hasRates = ratesBox && qs( 'input[name^="shipping_method"]', ratesBox );
			ratesBox.classList.remove( 'is-invalid' );
			if ( ratesBox && ! qs( '[data-sa-no-shipping]', ratesBox ) && ( ! hasRates || ! qs( 'input[name^="shipping_method"]:checked', ratesBox ) ) ) {
				ratesBox.classList.add( 'is-invalid' );
				invalid.unshift( hasRates ? qs( 'input[name^="shipping_method"]', ratesBox ) : ratesBox );
			}
		}

		if ( invalid.length ) {
			announce( 3 === n && invalid[ 0 ].closest( '.sa-msc-rates' ) ? i18n.chooseRate : i18n.fixErrors );
			if ( invalid[ 0 ].classList.contains( 'sa-msc-rates' ) ) {
				invalid[ 0 ].setAttribute( 'tabindex', '-1' );
			}
			invalid[ 0 ].focus();
			return false;
		}
		return true;
	}

	function next() {
		if ( ! validateStep( current ) ) {
			return;
		}
		if ( 2 === current ) {
			trigger( 'update_checkout' );
		}
		go( current + 1 );
	}

	/* ------------------------------------------------------------------ */
	/* Paso 2: UBIGEO (catálogo local)                                     */
	/* ------------------------------------------------------------------ */

	function swapControl( id, toSelect ) {
		var el = byId( id );
		var repl;
		if ( ! el || ( toSelect && 'SELECT' === el.tagName ) || ( ! toSelect && 'INPUT' === el.tagName ) ) {
			return el;
		}
		repl = document.createElement( toSelect ? 'select' : 'input' );
		if ( ! toSelect ) {
			repl.type = 'text';
			repl.className = 'input-text';
		} else {
			repl.className = 'select';
		}
		[ 'id', 'name', 'autocomplete', 'aria-required', 'data-placeholder' ].forEach( function ( attr ) {
			if ( el.hasAttribute( attr ) ) {
				repl.setAttribute( attr, el.getAttribute( attr ) );
			}
		} );
		repl.value = toSelect ? '' : el.value;
		el.parentNode.replaceChild( repl, el );
		return repl;
	}

	function fillSelect( select, placeholder, names, keep ) {
		var frag = document.createDocumentFragment();
		var first = document.createElement( 'option' );
		first.value = '';
		first.textContent = placeholder;
		frag.appendChild( first );
		names.forEach( function ( name ) {
			var opt = document.createElement( 'option' );
			opt.value = name;
			opt.textContent = name;
			if ( name === keep ) {
				opt.selected = true;
			}
			frag.appendChild( opt );
		} );
		select.innerHTML = '';
		select.appendChild( frag );
		if ( names.indexOf( keep ) < 0 ) {
			select.value = '';
		}
	}

	function provincesOf( state ) {
		return ubigeo && ubigeo.states && ubigeo.states[ state ] ? ubigeo.states[ state ] : [];
	}

	function refreshLocation( changed ) {
		var country = value( 'billing_country' ) || 'PE';
		var state = value( 'billing_state' );
		var province;
		var city;
		var provinces;
		var match;

		if ( 'PE' !== country ) {
			swapControl( 'billing_sercon_province', false );
			swapControl( 'billing_city', false );
			return;
		}
		if ( ! ubigeo ) {
			return;
		}
		province = swapControl( 'billing_sercon_province', true );
		city = swapControl( 'billing_city', true );
		if ( ! province || ! city ) {
			return;
		}
		provinces = provincesOf( state );

		if ( 'district' !== changed ) {
			fillSelect( province, i18n.chooseProv, provinces.map( function ( p ) {
				return p[ 1 ];
			} ), 'state' === changed ? '' : province.getAttribute( 'data-sa-value' ) || province.value );
			if ( 1 === provinces.length ) {
				province.value = provinces[ 0 ][ 1 ];
			}
		}
		match = provinces.filter( function ( p ) {
			return p[ 1 ] === province.value;
		} )[ 0 ];
		fillSelect( city, i18n.chooseDist, match ? match[ 2 ].map( function ( d ) {
			return d[ 1 ];
		} ) : [], 'state' === changed || 'province' === changed ? '' : city.getAttribute( 'data-sa-value' ) || city.value );
		province.removeAttribute( 'data-sa-value' );
		city.removeAttribute( 'data-sa-value' );
	}

	function loadUbigeo() {
		[ 'billing_sercon_province', 'billing_city' ].forEach( function ( id ) {
			var el = byId( id );
			if ( el ) {
				el.setAttribute( 'data-sa-value', el.value );
			}
		} );
		if ( ! cfg.ubigeoUrl || ! window.fetch ) {
			return;
		}
		window.fetch( cfg.ubigeoUrl, { credentials: 'same-origin' } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( String( r.status ) );
				}
				return r.json();
			} )
			.then( function ( data ) {
				ubigeo = data;
				refreshLocation( '' );
			} )
			.catch( function () {
				announce( i18n.loadError );
			} );
	}

	/* ------------------------------------------------------------------ */
	/* Paso 3: transporte, agencia y destinatario                          */
	/* ------------------------------------------------------------------ */

	function chosenRate() {
		return qs( '.sa-msc-rates input[name^="shipping_method"]:checked', form );
	}

	function rowOf( id ) {
		var el = byId( id );
		return el ? el.closest( '.form-row' ) : null;
	}

	function show( id, visible ) {
		var row = rowOf( id );
		if ( row ) {
			row.hidden = ! visible;
		}
	}

	function agenciesFor( carrier ) {
		var data = cfg.carriers && cfg.carriers[ carrier ] ? cfg.carriers[ carrier ].agencies : [];
		var state = value( 'billing_state' );
		var province = value( 'billing_sercon_province' ).toLowerCase();
		var list = data.filter( function ( a ) {
			return '' === a.state || a.state === state;
		} );
		return list.sort( function ( a, b ) {
			var pa = a.province.toLowerCase() === province ? 0 : 1;
			var pb = b.province.toLowerCase() === province ? 0 : 1;
			return pa - pb;
		} );
	}

	function fillAgencies( carrier ) {
		var select = byId( 'sercon_agency_id' );
		var list = agenciesFor( carrier );
		var keep;
		if ( ! select ) {
			return list;
		}
		keep = select.value;
		select.innerHTML = '';
		[ { id: '', label: i18n.chooseAgency } ].concat( list.map( function ( a ) {
			return { id: a.id, label: a.name + ( a.address ? ' — ' + a.address : '' ) + ( a.district ? ', ' + a.district : '' ) };
		} ) ).concat( [ { id: '__other', label: i18n.otherAgency } ] ).forEach( function ( o ) {
			var opt = document.createElement( 'option' );
			opt.value = o.id;
			opt.textContent = o.label;
			select.appendChild( opt );
		} );
		select.value = keep && qs( 'option[value="' + keep.replace( /"/g, '' ) + '"]', select ) ? keep : '';
		return list;
	}

	function carrierNote( carrier ) {
		var box = qs( '.sa-msc-carrier-note', form );
		var data = cfg.carriers && cfg.carriers[ carrier ];
		var agencyId = value( 'sercon_agency_id' );
		var agency = data ? data.agencies.filter( function ( a ) {
			return a.id === agencyId;
		} )[ 0 ] : null;
		var text = [];
		var rates = qs( '.sa-msc-rates', form );
		if ( ! box && rates ) {
			box = document.createElement( 'p' );
			box.className = 'sa-msc-carrier-note';
			rates.insertAdjacentElement( 'afterend', box );
		}
		if ( ! box ) {
			return;
		}
		if ( data && data.note ) {
			text.push( data.note );
		}
		if ( agency && agency.hours ) {
			text.push( i18n.hours + ': ' + agency.hours );
		}
		box.textContent = text.join( ' · ' );
		box.hidden = ! text.length;
	}

	function fillRecipientFromBuyer() {
		var self = byId( 'sercon_recipient_self' );
		var buyerDoc = value( 'billing_sercon_document_type' );
		var isSelf = self && self.checked;
		var fields = {
			sercon_recipient_name: ( value( 'billing_first_name' ) + ' ' + value( 'billing_last_name' ) ).trim(),
			sercon_recipient_phone: value( 'billing_phone' ),
		};
		if ( 'ruc' !== buyerDoc ) {
			fields.sercon_recipient_doc_type = buyerDoc;
			fields.sercon_recipient_doc = value( 'billing_sercon_document_number' );
		}
		[ 'sercon_recipient_name', 'sercon_recipient_phone', 'sercon_recipient_doc_type', 'sercon_recipient_doc' ].forEach( function ( id ) {
			var el = byId( id );
			if ( ! el ) {
				return;
			}
			if ( isSelf && Object.prototype.hasOwnProperty.call( fields, id ) ) {
				el.value = fields[ id ];
				el.setAttribute( 'aria-readonly', 'true' );
				if ( 'SELECT' === el.tagName ) {
					el.classList.add( 'is-locked' );
				} else {
					el.readOnly = true;
				}
			} else {
				el.removeAttribute( 'aria-readonly' );
				el.classList.remove( 'is-locked' );
				el.readOnly = false;
			}
		} );
	}

	function refreshShipping() {
		var rate = chosenRate();
		var mode = rate ? rate.getAttribute( 'data-sa-mode' ) : '';
		var carrier = rate ? rate.getAttribute( 'data-sa-carrier' ) : '';
		var agencies = 'agency' === mode ? fillAgencies( carrier ) : [];
		var manual = 'agency' === mode && ( ! agencies.length || '__other' === value( 'sercon_agency_id' ) );
		var needsRecipient = !! rate && 'pickup' !== mode;

		show( 'sercon_agency_id', 'agency' === mode && agencies.length > 0 );
		show( 'sercon_agency_name', manual );
		show( 'sercon_agency_address', manual );
		show( 'sercon_delivery_address', 'home' === mode );
		show( 'sercon_delivery_reference', 'home' === mode );
		show( 'sercon_recipient_self', needsRecipient );
		[ 'sercon_recipient_name', 'sercon_recipient_doc_type', 'sercon_recipient_doc', 'sercon_recipient_phone' ].forEach( function ( id ) {
			show( id, needsRecipient );
		} );

		if ( 'home' === mode && '' === value( 'sercon_delivery_address' ) && byId( 'sercon_delivery_address' ) ) {
			byId( 'sercon_delivery_address' ).value = value( 'billing_address_1' );
			if ( byId( 'sercon_delivery_reference' ) && '' === value( 'sercon_delivery_reference' ) ) {
				byId( 'sercon_delivery_reference' ).value = value( 'billing_address_2' );
			}
		}
		fillRecipientFromBuyer();
		carrierNote( 'agency' === mode ? carrier : ( rate ? carrier : '' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Paso 4: resumen                                                     */
	/* ------------------------------------------------------------------ */

	function section( titleText, step, rows ) {
		var box = document.createElement( 'section' );
		var head = document.createElement( 'div' );
		var h = document.createElement( 'h4' );
		var edit = document.createElement( 'button' );
		var dl = document.createElement( 'dl' );
		box.className = 'sa-sum';
		head.className = 'sa-sum__head';
		h.textContent = titleText;
		edit.type = 'button';
		edit.className = 'sa-sum__edit';
		edit.setAttribute( 'data-sa-goto', String( step ) );
		edit.textContent = i18n.edit;
		edit.setAttribute( 'aria-label', i18n.edit + ': ' + titleText );
		head.appendChild( h );
		head.appendChild( edit );
		rows.forEach( function ( r ) {
			var dt;
			var dd;
			if ( ! r[ 1 ] ) {
				return;
			}
			dt = document.createElement( 'dt' );
			dd = document.createElement( 'dd' );
			dt.textContent = r[ 0 ];
			dd.textContent = r[ 1 ];
			dl.appendChild( dt );
			dl.appendChild( dd );
		} );
		box.appendChild( head );
		box.appendChild( dl );
		return box;
	}

	function labelOf( id ) {
		var row = rowOf( id ) || byId( id + '_field' );
		var label = row ? qs( 'label:not(.radio)', row ) : null;
		var copy;
		if ( ! label ) {
			return id;
		}
		copy = label.cloneNode( true );
		qsa( '.optional, .required, abbr', copy ).forEach( function ( el ) {
			el.remove();
		} );
		return copy.textContent.replace( /\s+/g, ' ' ).trim();
	}

	function receiptValue() {
		var checked = qs( 'input[name="sercon_receipt_type"]:checked', form );
		var label = checked ? qs( 'label.radio[for="' + checked.id + '"]', form ) || checked.nextElementSibling : null;
		var copy = label ? label.cloneNode( true ) : null;
		if ( ! copy ) {
			return '';
		}
		qsa( '.required, .optional, abbr', copy ).forEach( function ( el ) {
			el.remove();
		} );
		return copy.textContent.replace( /\*/g, '' ).trim();
	}

	function buildSummary() {
		var box = qs( '[data-sa-summary]', form );
		var s = i18n.sections || {};
		var rate = chosenRate();
		var mode = rate ? rate.getAttribute( 'data-sa-mode' ) : '';
		var rateLabel = rate ? rate.closest( '.sa-rate' ) : null;
		var isFactura = 'factura' === ( qs( 'input[name="sercon_receipt_type"]:checked', form ) || {} ).value;
		var place = [];
		var self = byId( 'sercon_recipient_self' );
		var buyerRows = [];

		if ( ! box ) {
			return;
		}
		[ 'billing_first_name', 'billing_last_name', 'billing_sercon_document_type', 'billing_sercon_document_number', 'billing_sercon_business_name', 'billing_company', 'billing_email', 'billing_phone' ].forEach( function ( id ) {
			var row = rowOf( id );
			if ( row && ! row.hidden ) {
				buyerRows.push( [ labelOf( id ), optionText( id ) ] );
			}
		} );

		if ( 'agency' === mode ) {
			if ( '' !== value( 'sercon_agency_id' ) && '__other' !== value( 'sercon_agency_id' ) ) {
				place.push( [ labelOf( 'sercon_agency_id' ), optionText( 'sercon_agency_id' ) ] );
			} else {
				place.push( [ labelOf( 'sercon_agency_name' ), value( 'sercon_agency_name' ) ] );
				place.push( [ labelOf( 'sercon_agency_address' ), value( 'sercon_agency_address' ) ] );
			}
		} else if ( 'home' === mode ) {
			place.push( [ labelOf( 'sercon_delivery_address' ), value( 'sercon_delivery_address' ) ] );
			place.push( [ labelOf( 'sercon_delivery_reference' ), value( 'sercon_delivery_reference' ) ] );
		}

		box.innerHTML = '';
		box.appendChild( section( s.buyer, 1, buyerRows ) );
		box.appendChild( section( s.receipt, 1, [
			[ labelOf( 'sercon_receipt_type' ) || s.receipt, receiptValue() ],
			[ labelOf( 'sercon_invoice_ruc' ), isFactura ? value( 'sercon_invoice_ruc' ) : '' ],
			[ labelOf( 'sercon_invoice_name' ), isFactura ? value( 'sercon_invoice_name' ) : '' ],
			[ labelOf( 'sercon_invoice_address' ), isFactura ? value( 'sercon_invoice_address' ) : '' ],
		] ) );
		box.appendChild( section( s.location, 2, [ 'billing_country', 'billing_state', 'billing_sercon_province', 'billing_city', 'billing_address_1', 'billing_address_2', 'billing_postcode' ].map( function ( id ) {
			return [ labelOf( id ), rowOf( id ) && ! rowOf( id ).hidden ? optionText( id ) : '' ];
		} ) ) );
		if ( rateLabel ) {
			box.appendChild( section( s.carrier, 3, [
				[ s.carrier, qs( '.sa-rate__name', rateLabel ).textContent + ' — ' + qs( '.sa-rate__mode', rateLabel ).textContent ],
				[ i18n.cost || 'Costo', qs( '.sa-rate__price', rateLabel ).textContent ],
			] ) );
			if ( place.length ) {
				box.appendChild( section( s.place, 3, place ) );
			}
			if ( 'pickup' !== mode ) {
				box.appendChild( section( s.recipient, 3, [
					[ labelOf( 'sercon_recipient_name' ), value( 'sercon_recipient_name' ) ],
					[ labelOf( 'sercon_recipient_doc' ), ( optionText( 'sercon_recipient_doc_type' ) + ' ' + value( 'sercon_recipient_doc' ) ).trim() ],
					[ labelOf( 'sercon_recipient_phone' ), value( 'sercon_recipient_phone' ) ],
					[ labelOf( 'sercon_recipient_self' ), self && self.checked ? i18n.yes : '' ],
				] ) );
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/* Paso 5: pago                                                        */
	/* ------------------------------------------------------------------ */

	function updateTotal() {
		var target = qs( '[data-sa-total]', form );
		var total = qs( '.order-total .woocommerce-Price-amount', form );
		if ( target ) {
			target.textContent = total ? ( i18n.total || 'Total a pagar' ) + ': ' + total.textContent.trim() : '';
		}
	}

	function receiptStatus( box ) {
		var gateway = qs( 'input[type="file"]', box ).id.replace( /_receipt_file$/, '' );
		var name = byId( gateway + '_receipt_name' );
		var out = qs( '.sa-pay__status', box );
		var btn;
		out.textContent = '';
		if ( name && name.value ) {
			out.textContent = fmt( i18n.uploaded, name.value ) + ' ';
			btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'sa-pay__remove';
			btn.textContent = i18n.remove;
			btn.addEventListener( 'click', function () {
				byId( gateway + '_receipt_token' ).value = '';
				name.value = '';
				qs( 'input[type="file"]', box ).value = '';
				receiptStatus( box );
			} );
			out.appendChild( btn );
		}
	}

	function uploadReceipt( input ) {
		var box = input.closest( '[data-sa-receipt]' );
		var gateway = input.id.replace( /_receipt_file$/, '' );
		var out = qs( '.sa-pay__status', box );
		var data = new window.FormData();
		if ( ! input.files || ! input.files[ 0 ] ) {
			return;
		}
		data.append( 'action', 'sercon_agro_upload_receipt' );
		data.append( 'nonce', box.getAttribute( 'data-nonce' ) );
		data.append( 'file', input.files[ 0 ] );
		out.textContent = i18n.uploading;
		window.fetch( cfg.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					throw new Error( res && res.data && res.data.message ? res.data.message : i18n.uploadError );
				}
				byId( gateway + '_receipt_token' ).value = res.data.token;
				byId( gateway + '_receipt_name' ).value = res.data.name;
				receiptStatus( box );
			} )
			.catch( function ( err ) {
				input.value = '';
				out.textContent = err && err.message ? err.message : i18n.uploadError;
			} );
	}

	/* ------------------------------------------------------------------ */
	/* Arranque                                                            */
	/* ------------------------------------------------------------------ */

	function onServerError() {
		var item = qs( '.woocommerce-NoticeGroup-checkout [data-id], .woocommerce-error [data-id]' );
		var field = item ? byId( item.getAttribute( 'data-id' ) ) : null;
		var step = field ? stepOf( field ) : 0;
		if ( 'shipping_method' === ( item && item.getAttribute( 'data-id' ) ) ) {
			step = 3;
		}
		if ( step && step !== current ) {
			go( step, false );
		}
		if ( field && isShown( field ) ) {
			field.focus();
		}
	}

	function init() {
		form = qs( 'form.woocommerce-checkout.sa-msc' );
		if ( ! form ) {
			return;
		}
		titles = i18n.titles || {};
		title = qs( '.sa-msc__title', form );
		status = document.createElement( 'p' );
		status.className = 'screen-reader-text';
		status.setAttribute( 'role', 'status' );
		form.insertBefore( status, form.firstChild );

		form.classList.add( 'is-enhanced' );
		qs( '.sa-msc__nav', form ).hidden = false;
		qs( '.sa-msc__actions', form ).hidden = false;
		title.hidden = false;
		tagRows();

		qs( '.sa-msc__next', form ).addEventListener( 'click', next );
		qs( '.sa-msc__prev', form ).addEventListener( 'click', function () {
			go( current - 1 );
		} );

		form.addEventListener( 'click', function ( e ) {
			var target = e.target.closest( '[data-sa-goto]' );
			var to;
			var i;
			if ( ! target ) {
				return;
			}
			to = parseInt( target.getAttribute( 'data-sa-goto' ), 10 );
			if ( to > current ) {
				for ( i = current; i < to; i++ ) {
					if ( ! validateStep( i ) ) {
						go( i, false );
						return;
					}
				}
			}
			if ( to <= reached || to <= current + 1 ) {
				go( to );
			}
		} );

		// Enter en un campo no envía el pedido antes del paso 5: avanza de paso.
		document.addEventListener( 'submit', function ( e ) {
			if ( e.target === form && current < TOTAL ) {
				e.preventDefault();
				e.stopPropagation();
				next();
			}
		}, true );

		// Al corregir un campo marcado, se quita el aviso de error.
		form.addEventListener( 'input', function ( e ) {
			if ( 'true' === e.target.getAttribute( 'aria-invalid' ) && U.setError ) {
				U.setError( e.target, '' );
				e.target.closest( '.form-row' ).classList.remove( 'woocommerce-invalid' );
			}
		} );

		form.addEventListener( 'change', function ( e ) {
			var id = e.target.id || '';
			if ( 'billing_sercon_province' === id ) {
				refreshLocation( 'province' );
				trigger( 'update_checkout' );
			} else if ( 'billing_city' === id ) {
				trigger( 'update_checkout' );
			} else if ( /^shipping_method/.test( e.target.name || '' ) || 'sercon_agency_id' === id || 'sercon_recipient_self' === id ) {
				refreshShipping();
			} else if ( 'file' === e.target.type && e.target.closest( '[data-sa-receipt]' ) ) {
				uploadReceipt( e.target );
			}
		} );

		if ( $ ) {
			$( document.body ).on( 'change', '#billing_state', function () {
				refreshLocation( 'state' );
			} );
			$( document.body ).on( 'change', '#billing_country', function () {
				window.setTimeout( function () {
					refreshLocation( 'state' );
				}, 0 );
			} );
			$( document.body ).on( 'updated_checkout', function () {
				var focusedRate = document.activeElement && document.activeElement.name && /^shipping_method/.test( document.activeElement.name );
				refreshShipping();
				updateTotal();
				qsa( '[data-sa-receipt]', form ).forEach( receiptStatus );
				if ( focusedRate && chosenRate() ) {
					chosenRate().focus();
				}
				if ( 4 === current ) {
					buildSummary();
				}
			} );
			$( document.body ).on( 'checkout_error', onServerError );
		}

		loadUbigeo();
		go( 1, false );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
