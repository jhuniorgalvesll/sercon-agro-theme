<?php
/**
 * Validaciones de datos del checkout peruano (sin dependencias de WordPress;
 * cubiertas por pruebas unitarias en tests/unit/CheckoutValidatorTest.php).
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || defined( 'SERCON_UM_TESTS' ) || exit;

/**
 * Validador de documentos, RUC y teléfonos.
 */
final class Validator {

	const DOC_DNI = 'dni';
	const DOC_RUC = 'ruc';
	const DOC_CE  = 'ce';

	const RECEIPT_BOLETA  = 'boleta';
	const RECEIPT_FACTURA = 'factura';

	/**
	 * Tipos de documento admitidos.
	 *
	 * @return string[]
	 */
	public static function document_types() {
		return array( self::DOC_DNI, self::DOC_RUC, self::DOC_CE );
	}

	/**
	 * Quita espacios, puntos y guiones.
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public static function normalize( $value ) {
		return strtoupper( (string) preg_replace( '/[\s.\-]+/', '', (string) $value ) );
	}

	/**
	 * DNI: 8 dígitos.
	 *
	 * @param string $value Número.
	 * @return bool
	 */
	public static function is_valid_dni( $value ) {
		return (bool) preg_match( '/^\d{8}$/', self::normalize( $value ) );
	}

	/**
	 * Carné de Extranjería: de 8 a 12 caracteres alfanuméricos.
	 *
	 * @param string $value Número.
	 * @return bool
	 */
	public static function is_valid_ce( $value ) {
		return (bool) preg_match( '/^[A-Z0-9]{8,12}$/', self::normalize( $value ) );
	}

	/**
	 * RUC: 11 dígitos, prefijo válido (10, 15, 16, 17, 20) y dígito
	 * verificador según el algoritmo de módulo 11 de SUNAT.
	 *
	 * @param string $value Número.
	 * @return bool
	 */
	public static function is_valid_ruc( $value ) {
		$ruc = self::normalize( $value );
		if ( ! preg_match( '/^(10|15|16|17|20)\d{9}$/', $ruc ) ) {
			return false;
		}
		$weights = array( 5, 4, 3, 2, 7, 6, 5, 4, 3, 2 );
		$sum     = 0;
		foreach ( $weights as $i => $weight ) {
			$sum += (int) $ruc[ $i ] * $weight;
		}
		$check = 11 - ( $sum % 11 );
		if ( 10 === $check ) {
			$check = 0;
		} elseif ( 11 === $check ) {
			$check = 1;
		}
		return (int) $ruc[10] === $check;
	}

	/**
	 * Valida el número según el tipo de documento.
	 *
	 * @param string $type   dni|ruc|ce.
	 * @param string $number Número.
	 * @return string Código de error o '' si es válido.
	 */
	public static function document_error( $type, $number ) {
		if ( ! in_array( $type, self::document_types(), true ) ) {
			return 'document_type';
		}
		if ( '' === self::normalize( $number ) ) {
			return 'document_empty';
		}
		switch ( $type ) {
			case self::DOC_DNI:
				return self::is_valid_dni( $number ) ? '' : 'dni';
			case self::DOC_RUC:
				return self::is_valid_ruc( $number ) ? '' : 'ruc';
			default:
				return self::is_valid_ce( $number ) ? '' : 'ce';
		}
	}

	/**
	 * Teléfono o WhatsApp de Perú, con o sin +51:
	 * - celular: 9 dígitos que empiezan por 9;
	 * - fijo con código de ciudad (01 Lima, 041–084 regiones), con o sin el 0;
	 * - fijo local de 6 o 7 dígitos.
	 *
	 * @param string $value Teléfono.
	 * @return bool
	 */
	public static function is_valid_phone( $value ) {
		$phone = (string) preg_replace( '/[\s().\-]+/', '', (string) $value );
		$phone = (string) preg_replace( '/^(\+51|0051)/', '', $phone );
		if ( 11 === strlen( $phone ) && 0 === strpos( $phone, '51' ) ) {
			$phone = substr( $phone, 2 );
		}
		return (bool) preg_match( '/^(9\d{8}|0?1\d{7}|0?[4-8]\d{7}|\d{6,7})$/', $phone );
	}
}
