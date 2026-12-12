<?php
/**
 * Registro breve de eventos (últimos 30) sin datos sensibles.
 *
 * @package SerconUpdateManager
 */

namespace SerconUM;

defined( 'ABSPATH' ) || exit;

/**
 * Registro de eventos.
 */
final class Logger {

	const OPTION = 'sercon_um_log';
	const MAX    = 30;

	/**
	 * Añade una entrada.
	 *
	 * @param string $level   info|warning|error.
	 * @param string $message Mensaje (sin tokens ni rutas privadas).
	 */
	public static function log( $level, $message ) {
		$log = get_site_option( self::OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'    => time(),
				'level'   => sanitize_key( $level ),
				'message' => sanitize_text_field( $message ),
			)
		);
		update_site_option( self::OPTION, array_slice( $log, 0, self::MAX ) );
	}

	/**
	 * Entradas registradas.
	 *
	 * @return array
	 */
	public static function entries() {
		$log = get_site_option( self::OPTION, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Guarda el estado del límite de la API de GitHub.
	 *
	 * @param string $remaining Restantes.
	 * @param string $reset     Marca de tiempo de reinicio.
	 */
	public static function set_rate( $remaining, $reset ) {
		if ( '' === (string) $remaining ) {
			return;
		}
		update_site_option(
			'sercon_um_rate',
			array(
				'remaining' => (int) $remaining,
				'reset'     => (int) $reset,
			)
		);
	}
}
