/**
 * SERCON Agro Theme — checkout clásico (sin dependencias).
 * - Muestra la razón social solo con RUC y los datos de factura solo con factura.
 * - Valida DNI, RUC (dígito verificador), Carné de Extranjería y teléfono al salir del campo.
 * - Propone el RUC y la razón social del comprador para la factura.
 * La validación definitiva siempre la hace el servidor.
 */
( function () {
	'use strict';

	var i18n = window.serconAgroCheckout || {};

	function normalize( value ) {
		return String( value || '' ).replace( /[\s.-]+/g, '' ).toUpperCase();
	}

	function isValidRuc( value ) {
		var ruc = normalize( value );
		var weights = [ 5, 4, 3, 2, 7, 6, 5, 4, 3, 2 ];
		var sum = 0;
		var check;
		var i;
		if ( ! /^(10|15|16|17|20)\d{9}$/.test( ruc ) ) {
			return false;
		}
		for ( i = 0; i < 10; i++ ) {
			sum += parseInt( ruc.charAt( i ), 10 ) * weights[ i ];
		}
		check = 11 - ( sum % 11 );
		if ( 10 === check ) {
			check = 0;
		} else if ( 11 === check ) {
			check = 1;
		}
		return check === parseInt( ruc.charAt( 10 ), 10 );
	}

	function documentError( type, value ) {
		var number = normalize( value );
		if ( '' === number || '' === type ) {
			return '';
		}
		if ( 'dni' === type && ! /^\d{8}$/.test( number ) ) {
			return i18n.dni || '';
		}
		if ( 'ruc' === type && ! isValidRuc( number ) ) {
			return i18n.ruc || '';
		}
		if ( 'ce' === type && ! /^[A-Z0-9]{8,12}$/.test( number ) ) {
			return i18n.ce || '';
		}
		return '';
	}

	function isValidPhone( value ) {
		var phone = String( value || '' ).replace( /[\s().-]+/g, '' );
		phone = phone.replace( /^(\+51|0051)/, '' );
		if ( 11 === phone.length && 0 === phone.indexOf( '51' ) ) {
			phone = phone.slice( 2 );
		}
		return /^(9\d{8}|0?1\d{7}|0?[4-8]\d{7}|\d{6,7})$/.test( phone );
	}

	function row( input ) {
		return input ? input.closest( '.form-row' ) : null;
	}

	function setError( input, message ) {
		var wrapper = row( input );
		var id;
		var hint;
		if ( ! input || ! wrapper ) {
			return;
		}
		id = input.id + '-sa-error';
		hint = document.getElementById( id );
		if ( message ) {
			if ( ! hint ) {
				hint = document.createElement( 'p' );
				hint.id = id;
				hint.className = 'sa-field-error';
				hint.setAttribute( 'role', 'alert' );
				wrapper.appendChild( hint );
			}
			hint.textContent = message;
			input.setAttribute( 'aria-invalid', 'true' );
			input.setAttribute( 'aria-describedby', id );
			wrapper.classList.add( 'woocommerce-invalid' );
		} else {
			if ( hint ) {
				hint.remove();
			}
			input.removeAttribute( 'aria-invalid' );
			if ( id === input.getAttribute( 'aria-describedby' ) ) {
				input.removeAttribute( 'aria-describedby' );
			}
		}
	}

	function toggle( selector, visible ) {
		document.querySelectorAll( selector ).forEach( function ( el ) {
			var field = el.querySelector( 'input, select, textarea' );
			el.hidden = ! visible;
			if ( field ) {
				if ( visible ) {
					field.setAttribute( 'aria-required', 'true' );
				} else {
					field.removeAttribute( 'aria-required' );
				}
			}
		} );
	}

	// Utilidades compartidas con el checkout de 5 pasos (checkout-steps.js).
	window.serconAgroCheckoutUtils = {
		normalize: normalize,
		isValidRuc: isValidRuc,
		documentError: documentError,
		isValidPhone: isValidPhone,
		setError: setError,
		refresh: function () {},
	};

	function init() {
		var form = document.querySelector( 'form.woocommerce-checkout' );
		var docType = document.getElementById( 'billing_sercon_document_type' );
		var docNumber = document.getElementById( 'billing_sercon_document_number' );
		var business = document.getElementById( 'billing_sercon_business_name' );
		var phone = document.getElementById( 'billing_phone' );
		var invoiceRuc = document.getElementById( 'sercon_invoice_ruc' );
		var invoiceName = document.getElementById( 'sercon_invoice_name' );

		if ( ! form || ! docType ) {
			return;
		}

		function currentReceipt() {
			var checked = form.querySelector( 'input[name="sercon_receipt_type"]:checked' );
			return checked ? checked.value : '';
		}

		function refresh() {
			var isRuc = 'ruc' === docType.value;
			var isFactura = 'factura' === currentReceipt();
			toggle( '.sa-ruc-only', isRuc );
			toggle( '.sa-factura-only', isFactura );

			if ( isFactura && isRuc ) {
				if ( invoiceRuc && '' === invoiceRuc.value && docNumber ) {
					invoiceRuc.value = normalize( docNumber.value );
				}
				if ( invoiceName && '' === invoiceName.value && business ) {
					invoiceName.value = business.value;
				}
			}
		}

		docType.addEventListener( 'change', function () {
			refresh();
			if ( docNumber && '' !== docNumber.value ) {
				setError( docNumber, documentError( docType.value, docNumber.value ) );
			}
		} );

		if ( docNumber ) {
			docNumber.addEventListener( 'blur', function () {
				setError( docNumber, documentError( docType.value, docNumber.value ) );
			} );
		}

		if ( phone ) {
			phone.addEventListener( 'blur', function () {
				setError( phone, '' === phone.value.trim() || isValidPhone( phone.value ) ? '' : i18n.phone );
			} );
		}

		if ( invoiceRuc ) {
			invoiceRuc.addEventListener( 'blur', function () {
				setError( invoiceRuc, '' === invoiceRuc.value || isValidRuc( invoiceRuc.value ) ? '' : i18n.invoice );
			} );
		}

		form.querySelectorAll( 'input[name="sercon_receipt_type"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', refresh );
		} );

		window.serconAgroCheckoutUtils.refresh = refresh;
		refresh();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
