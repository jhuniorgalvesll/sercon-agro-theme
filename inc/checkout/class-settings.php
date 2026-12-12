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
		return wp_parse_args(
			is_array( $stored ) ? $stored : array(),
			array(
				'multistep'     => true,
				'auto_shipping' => true,
			)
		);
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
	 * ¿Mostrar los transportistas aunque «Transportistas SERCON» no esté en
	 * ninguna zona de envío? (desde 1.4.1, activado por defecto).
	 *
	 * @return bool
	 */
	public static function auto_shipping() {
		$settings = self::all();

		/**
		 * Activa o desactiva el método global de transportistas, que se usa
		 * cuando el método no está agregado a ninguna zona de envío.
		 *
		 * @since 1.4.1
		 * @param bool $enabled Valor del ajuste.
		 */
		return (bool) apply_filters( 'sercon_agro_carriers_auto', ! empty( $settings['auto_shipping'] ) );
	}

	/**
	 * Guarda los ajustes.
	 *
	 * @param array $settings Ajustes.
	 */
	public static function save( array $settings ) {
		update_option(
			self::OPTION,
			array(
				'multistep'     => ! empty( $settings['multistep'] ),
				'auto_shipping' => ! empty( $settings['auto_shipping'] ),
			),
			false
		);
	}
}
