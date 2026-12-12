<?php
/**
 * Transportistas: almacenamiento de la configuración y cálculo de coberturas.
 *
 * La configuración (nombre, cobertura por departamento, modalidades, tarifas
 * generales y por departamento, pago del flete, tiempos estimados, agencias y
 * condiciones) la define el administrador en WooCommerce → Transportistas.
 * El tema NO trae tarifas, agencias ni coberturas: los transportistas
 * sugeridos se crean desactivados, solo con sus modalidades, hasta que el
 * administrador confirme los datos con cada empresa.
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
			'costs'   => array(),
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
			'agencies' => array(),
			'order'    => 0,
		);
	}

	/**
	 * Agencia vacía.
	 *
	 * @return array
	 */
	public static function blank_agency() {
		return array(
			'id'       => '',
			'name'     => '',
			'address'  => '',
			'state'    => '',
			'province' => '',
			'district' => '',
			'hours'    => '',
			'enabled'  => true,
		);
	}

	/**
	 * Transportistas incluidos con sus modalidades habituales (desde 1.4.1
	 * vienen ACTIVOS). No traen tarifas, agencias ni tiempos inventados: el
	 * flete queda «A coordinar» y la nota avisa que la cobertura, la agencia
	 * y el costo se confirman con la empresa. El administrador puede cargar
	 * los datos reales cuando los confirme.
	 *
	 * @return array
	 */
	public static function seeds() {
		$list = self::seeds_140();
		foreach ( $list as $id => $carrier ) {
			$list[ $id ]['enabled']  = true;
			$list[ $id ]['coverage'] = 'all';
			$list[ $id ]['note']     = self::seed_note();
		}
		return $list;
	}

	/**
	 * Nota de los transportistas incluidos.
	 *
	 * @return string
	 */
	public static function seed_note() {
		$note = 'Cobertura y agencia sujetas a confirmación de la empresa de transporte.';
		return function_exists( '__' ) ? __( 'Cobertura y agencia sujetas a confirmación de la empresa de transporte.', 'sercon-agro' ) : $note;
	}

	/**
	 * Sugerencias tal como las creaba la versión 1.4.0 (desactivadas y sin
	 * datos). Se usa para reconocer las que nunca se editaron.
	 *
	 * @return array
	 */
	public static function seeds_140() {
		$names = array(
			'shalom'  => array( 'Shalom', array( self::MODE_AGENCY ) ),
			'olva'    => array( 'Olva Courier', array( self::MODE_HOME, self::MODE_AGENCY ) ),
			'mavisur' => array( 'Mavisur', array( self::MODE_AGENCY ) ),
			'flores'  => array( 'Transportes Flores', array( self::MODE_AGENCY ) ),
		);
		$list  = array();
		$order = 0;
		foreach ( $names as $id => $def ) {
			$order           += 10;
			$carrier          = self::blank( $id, $def[0] );
			$carrier['order'] = $order;
			foreach ( $def[1] as $mode ) {
				$carrier['modes'][ $mode ]['enabled'] = true;
			}
			$list[ $id ] = $carrier;
		}
		return $list;
	}

	/**
	 * Actualiza una lista guardada por la versión 1.1.0: agrega los
	 * transportistas sugeridos que falten y quita los marcadores genéricos de
	 * 1.1.0 («cobertura al norte/sur», «otra empresa») solo si nunca se
	 * configuraron. No toca nada que el administrador haya editado.
	 *
	 * @param array $stored Lista guardada.
	 * @return array
	 */
	public static function migrate( array $stored ) {
		foreach ( array( 'norte', 'sur', 'coordinacion' ) as $old ) {
			if ( ! isset( $stored[ $old ] ) ) {
				continue;
			}
			$c       = self::sanitize( (array) $stored[ $old ] );
			$touched = $c['enabled'] || $c['states'] || 'all' === $c['coverage'] || '' !== $c['note'];
			foreach ( $c['modes'] as $m ) {
				$touched = $touched || $m['enabled'] || '' !== $m['cost'] || '' !== $m['eta'];
			}
			if ( ! $touched ) {
				unset( $stored[ $old ] );
			}
		}
		$old_seeds = self::seeds_140();
		foreach ( self::seeds() as $id => $seed ) {
			if ( ! isset( $stored[ $id ] ) ) {
				$stored[ $id ] = $seed;
				continue;
			}
			// 1.4.1: una sugerencia de 1.4.0 que nunca se editó se activa.
			$current = self::sanitize( (array) $stored[ $id ] );
			$before  = self::sanitize( $old_seeds[ $id ] );
			unset( $current['order'], $before['order'] );
			if ( $current === $before ) {
				$seed['order'] = isset( $stored[ $id ]['order'] ) ? (int) $stored[ $id ]['order'] : $seed['order'];
				$stored[ $id ] = $seed;
			}
		}
		return $stored;
	}

	/**
	 * Lista guardada (o las sugerencias si nunca se guardó).
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		$stored = function_exists( 'get_option' ) ? get_option( self::OPTION, null ) : null;
		$list   = is_array( $stored ) ? self::migrate( $stored ) : self::seeds();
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
		if ( is_array( $value ) ) {
			return '';
		}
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
		$carrier['note']     = isset( $raw['note'] ) ? self::text( $raw['note'], 500 ) : '';
		$carrier['order']    = isset( $raw['order'] ) ? (int) $raw['order'] : 0;

		$carrier['agencies'] = array();
		if ( isset( $raw['agencies'] ) && is_array( $raw['agencies'] ) ) {
			foreach ( $raw['agencies'] as $agency ) {
				$agency = self::sanitize_agency( (array) $agency );
				if ( '' === $agency['name'] || ! empty( $agency['delete'] ) ) {
					continue;
				}
				unset( $agency['delete'] );
				if ( '' === $agency['id'] || isset( $carrier['agencies'][ $agency['id'] ] ) ) {
					$agency['id'] = substr( md5( $agency['name'] . '|' . $agency['address'] . '|' . count( $carrier['agencies'] ) ), 0, 10 );
				}
				$carrier['agencies'][ $agency['id'] ] = $agency;
			}
		}

		foreach ( self::modes() as $mode ) {
			$src = isset( $raw['modes'][ $mode ] ) && is_array( $raw['modes'][ $mode ] ) ? $raw['modes'][ $mode ] : array();

			$carrier['modes'][ $mode ] = array(
				'enabled' => ! empty( $src['enabled'] ),
				'cost'    => isset( $src['cost'] ) ? self::sanitize_cost( $src['cost'] ) : '',
				'costs'   => self::sanitize_costs( isset( $src['costs'] ) ? $src['costs'] : array() ),
				'freight' => isset( $src['freight'] ) && in_array( $src['freight'], self::freight_modes(), true ) ? $src['freight'] : self::FREIGHT_COORDINATE,
				'eta'     => isset( $src['eta'] ) ? self::text( $src['eta'], 60 ) : '',
			);
		}
		return $carrier;
	}

	/**
	 * Tarifas por departamento: solo códigos válidos con importe.
	 *
	 * @param mixed $raw Código => importe.
	 * @return array<string,string>
	 */
	public static function sanitize_costs( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( self::state_codes() as $code ) {
			$cost = isset( $raw[ $code ] ) ? self::sanitize_cost( $raw[ $code ] ) : '';
			if ( '' !== $cost ) {
				$out[ $code ] = $cost;
			}
		}
		return $out;
	}

	/**
	 * Sanea una agencia.
	 *
	 * @param array $raw Datos.
	 * @return array
	 */
	public static function sanitize_agency( array $raw ) {
		$agency             = self::blank_agency();
		$agency['id']       = isset( $raw['id'] ) ? substr( (string) preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $raw['id'] ) ), 0, 20 ) : '';
		$agency['name']     = isset( $raw['name'] ) ? self::text( $raw['name'], 120 ) : '';
		$agency['address']  = isset( $raw['address'] ) ? self::text( $raw['address'], 200 ) : '';
		$agency['state']    = isset( $raw['state'] ) && in_array( (string) $raw['state'], self::state_codes(), true ) ? (string) $raw['state'] : '';
		$agency['province'] = isset( $raw['province'] ) ? self::text( $raw['province'], 80 ) : '';
		$agency['district'] = isset( $raw['district'] ) ? self::text( $raw['district'], 80 ) : '';
		$agency['hours']    = isset( $raw['hours'] ) ? self::text( $raw['hours'], 120 ) : '';
		$agency['enabled']  = ! isset( $raw['enabled'] ) || ! empty( $raw['enabled'] );
		$agency['delete']   = ! empty( $raw['delete'] );
		return $agency;
	}

	/**
	 * Agencias activas de un transportista para un destino. Si se indica la
	 * provincia, primero las de esa provincia; luego las del departamento.
	 *
	 * @param array  $carrier  Transportista saneado.
	 * @param string $state    Departamento.
	 * @param string $province Provincia (opcional).
	 * @return array[]
	 */
	public static function agencies_for( array $carrier, $state, $province = '' ) {
		$same  = array();
		$other = array();
		$lower = function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower';
		foreach ( (array) $carrier['agencies'] as $agency ) {
			if ( empty( $agency['enabled'] ) || ( '' !== $agency['state'] && $agency['state'] !== $state ) ) {
				continue;
			}
			if ( '' !== $province && $lower( $agency['province'] ) === $lower( trim( (string) $province ) ) ) {
				$same[] = $agency;
			} else {
				$other[] = $agency;
			}
		}
		return array_merge( $same, $other );
	}

	/**
	 * Busca un transportista por id.
	 *
	 * @param string $id Id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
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
				$cost = isset( $cfg['costs'][ $state ] ) ? $cfg['costs'][ $state ] : $cfg['cost'];
				if ( self::FREIGHT_PREPAID === $cfg['freight'] && '' === $cost ) {
					continue;
				}
				$options[] = array(
					'carrier' => $carrier,
					'mode'    => $mode,
					'cost'    => self::FREIGHT_PREPAID === $cfg['freight'] ? (float) $cost : 0.0,
					'freight' => $cfg['freight'],
					'eta'     => $cfg['eta'],
					'note'    => $carrier['note'],
				);
			}
		}
		return $options;
	}
}
