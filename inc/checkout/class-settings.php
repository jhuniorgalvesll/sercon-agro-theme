<?php
/**
 * Ajustes del checkout de SERCON Agro.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Lectura y guardado de ajustes.
 */
final class Settings {

	const OPTION = 'sercon_agro_checkout_settings';

	/**
	 * Ajustes con valores por defecto.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), array( 'multistep' => true ) );
	}

	/**
	 * ¿Está activo el checkout de 5 pasos?
	 *
	 * @return bool
	 */
	public static function multistep() {
		$settings = self::all();

		/**
		 * Activa o desactiva el checkout de 5 pasos (p. ej. desde un snippet).
		 *
		 * @since 1.4.0
		 * @param bool $enabled Valor del ajuste.
		 */
		return (bool) apply_filters( 'sercon_agro_checkout_multistep', ! empty( $settings['multistep'] ) );
	}

	/**
	 * Guarda los ajustes.
	 *
	 * @param array $settings Ajustes.
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, array( 'multistep' => ! empty( $settings['multistep'] ) ), false );
	}
}
