<?php
/**
 * Transportistas: almacenamiento de la configuración y cálculo de coberturas.
 *
 * La configuración (nombre, cobertura por departamento, modalidades, tarifas,
 * pago del flete y tiempos estimados) la define el administrador en
 * WooCommerce → Transportistas. El tema NO trae tarifas ni coberturas reales:
 * los transportistas sugeridos se crean desactivados y sin cobertura ni costo
 * hasta que el administrador los confirme.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || defined( 'SERCON_UM_TESTS' ) || exit;

/**
 * Repositorio de transportistas.
 */
final class Carriers {

	const OPTION = 'sercon_agro_carriers';

	const MODE_AGENCY = 'agency';
	const MODE_HOME   = 'home';

	const FREIGHT_PREPAID     = 'prepaid';
	const FREIGHT_DESTINATION = 'destination';
	const FREIGHT_COORDINATE  = 'coordinate';

	/**
	 * Departamentos del Perú (códigos de WooCommerce).
	 *
	 * @return string[]
	 */
	public static function state_codes() {
		return array( 'AMA', 'ANC', 'APU', 'ARE', 'AYA', 'CAJ', 'CAL', 'CUS', 'HUV', 'HUC', 'ICA', 'JUN', 'LAL', 'LAM', 'LIM', 'LMA', 'LOR', 'MDD', 'MOQ', 'PAS', 'PIU', 'PUN', 'SAM', 'TAC', 'TUM', 'UCA' );
	}

	/**
	 * Modalidades de entrega.
	 *
	 * @return string[]
	 */
	public static function modes() {
		return array( self::MODE_AGENCY, self::MODE_HOME );
	}

	/**
	 * Modalidades de pago del flete.
	 *
	 * @return string[]
	 */
	public static function freight_modes() {
		return array( self::FREIGHT_PREPAID, self::FREIGHT_DESTINATION, self::FREIGHT_COORDINATE );
	}

	/**
	 * Transportista vacío con valores por defecto (desactivado, sin cobertura).
	 *
	 * @param string $id   Identificador.
	 * @param string $name Nombre.
	 * @return array
	 */
	public static function blank( $id = '', $name = '' ) {
		$mode = array(
			'enabled' => false,
			'cost'    => '',
			'freight' => self::FREIGHT_COORDINATE,
			'eta'     => '',
		);
		return array(
			'id'       => (string) $id,
			'name'     => (string) $name,
			'enabled'  => false,
			'coverage' => 'list',
			'states'   => array(),
			'modes'    => array(
				self::MODE_AGENCY => $mode,
				self::MODE_HOME   => $mode,
			),
			'note'     => '',
			'order'    => 0,
		);
	}

	/**
	 * Transportistas sugeridos. Se crean DESACTIVADOS y sin cobertura,
	 * tarifas ni tiempos: el administrador debe confirmarlos.
	 *
	 * @return array
	 */
	public static function seeds() {
		$names = array(
			'shalom'      => 'Shalom',
			'olva'        => 'Olva Courier',
			'mavisur'     => 'Mavisur',
			'norte'       => 'Transporte con cobertura al norte',
			'sur'         => 'Transporte con cobertura al sur',
			'coordinacion' => 'Otra empresa (previa coordinación)',
		);
		$list  = array();
		$order = 0;
		foreach ( $names as $id => $name ) {
			$order           += 10;
			$carrier          = self::blank( $id, $name );
			$carrier['order'] = $order;
			$list[ $id ]      = $carrier;
		}
		return $list;
	}

	/**
	 * Lista guardada (o las sugerencias si nunca se guardó).
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$stored = function_exists( 'get_option' ) ? get_option( self::OPTION, null ) : null;
		$list   = is_array( $stored ) ? $stored : self::seeds();
		$clean  = array();
		foreach ( $list as $carrier ) {
			$carrier = self::sanitize( (array) $carrier );
			if ( '' !== $carrier['id'] && '' !== $carrier['name'] ) {
				$clean[ $carrier['id'] ] = $carrier;
			}
		}
		uasort(
			$clean,
			static function ( $a, $b ) {
				return $a['order'] <=> $b['order'];
			}
		);

		/**
		 * Filtra la lista de transportistas (p. ej. desde un plugin propio).
		 *
		 * @since 1.1.0
		 * @param array $clean Transportistas saneados.
		 */
		return function_exists( 'apply_filters' ) ? (array) apply_filters( 'sercon_agro_carriers', $clean ) : $clean;
	}

	/**
	 * Guarda la lista.
	 *
	 * @param array $carriers Transportistas.
	 * @return void
	 */
	public static function save( array $carriers ) {
		$clean = array();
		foreach ( $carriers as $carrier ) {
			$carrier = self::sanitize( (array) $carrier );
			if ( '' !== $carrier['id'] && '' !== $carrier['name'] ) {
				$clean[ $carrier['id'] ] = $carrier;
			}
		}
		update_option( self::OPTION, $clean, false );
	}

	/**
	 * Normaliza un importe: '' si está vacío o no es un número ≥ 0.
	 *
	 * @param mixed $value Valor.
	 * @return string
	 */
	public static function sanitize_cost( $value ) {
		$value = str_replace( ',', '.', trim( (string) $value ) );
		if ( '' === $value || ! preg_match( '/^\d+(\.\d{1,2})?$/', $value ) ) {
			return '';
		}
		return $value;
	}

	/**
	 * Sanea un texto corto sin depender de WordPress (para pruebas unitarias).
	 *
	 * @param mixed $value Valor.
	 * @param int   $max   Longitud máxima.
	 * @return string
	 */
	private static function text( $value, $max = 200 ) {
		if ( function_exists( 'sanitize_text_field' ) ) {
			$value = sanitize_text_field( (string) $value );
		} else {
			$value = trim( strip_tags( (string) $value ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- solo sin WordPress (pruebas unitarias).
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * Sanea un transportista.
	 *
	 * @param array $raw Datos.
	 * @return array
	 */
	public static function sanitize( array $raw ) {
		$id      = isset( $raw['id'] ) ? strtolower( (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $raw['id'] ) ) : '';
		$carrier = self::blank( substr( $id, 0, 40 ), isset( $raw['name'] ) ? self::text( $raw['name'], 80 ) : '' );

		$carrier['enabled']  = ! empty( $raw['enabled'] );
		$carrier['coverage'] = isset( $raw['coverage'] ) && 'all' === $raw['coverage'] ? 'all' : 'list';
		$carrier['states']   = isset( $raw['states'] ) && is_array( $raw['states'] )
			? array_values( array_intersect( self::state_codes(), array_map( 'strval', $raw['states'] ) ) )
			: array();
		$carrier['note']     = isset( $raw['note'] ) ? self::text( $raw['note'], 200 ) : '';
		$carrier['order']    = isset( $raw['order'] ) ? (int) $raw['order'] : 0;

		foreach ( self::modes() as $mode ) {
			$src = isset( $raw['modes'][ $mode ] ) && is_array( $raw['modes'][ $mode ] ) ? $raw['modes'][ $mode ] : array();

			$carrier['modes'][ $mode ] = array(
				'enabled' => ! empty( $src['enabled'] ),
				'cost'    => isset( $src['cost'] ) ? self::sanitize_cost( $src['cost'] ) : '',
				'freight' => isset( $src['freight'] ) && in_array( $src['freight'], self::freight_modes(), true ) ? $src['freight'] : self::FREIGHT_COORDINATE,
				'eta'     => isset( $src['eta'] ) ? self::text( $src['eta'], 60 ) : '',
			);
		}
		return $carrier;
	}

	/**
	 * ¿El transportista cubre el departamento?
	 *
	 * @param array  $carrier Transportista saneado.
	 * @param string $country País de destino.
	 * @param string $state   Departamento de destino.
	 * @return bool
	 */
	public static function covers( array $carrier, $country, $state ) {
		if ( 'PE' !== $country ) {
			return false;
		}
		if ( 'all' === $carrier['coverage'] ) {
			return true;
		}
		return '' !== (string) $state && in_array( (string) $state, $carrier['states'], true );
	}

	/**
	 * Opciones disponibles para un destino.
	 *
	 * Reglas: transportista y modalidad activos, cubre el departamento y,
	 * si el flete es prepagado, tiene costo configurado (nunca se inventa).
	 *
	 * @param array  $carriers Transportistas.
	 * @param string $country  País.
	 * @param string $state    Departamento.
	 * @return array[] Lista de opciones: carrier, mode, cost (float), freight, eta, note.
	 */
	public static function options_for( array $carriers, $country, $state ) {
		$options = array();
		foreach ( $carriers as $carrier ) {
			if ( empty( $carrier['enabled'] ) || ! self::covers( $carrier, $country, $state ) ) {
				continue;
			}
			foreach ( self::modes() as $mode ) {
				$cfg = $carrier['modes'][ $mode ];
				if ( empty( $cfg['enabled'] ) ) {
					continue;
				}
				if ( self::FREIGHT_PREPAID === $cfg['freight'] && '' === $cfg['cost'] ) {
					continue;
				}
				$options[] = array(
					'carrier' => $carrier,
					'mode'    => $mode,
					'cost'    => self::FREIGHT_PREPAID === $cfg['freight'] ? (float) $cfg['cost'] : 0.0,
					'freight' => $cfg['freight'],
					'eta'     => $cfg['eta'],
					'note'    => $carrier['note'],
				);
			}
		}
		return $options;
	}
}
