<?php
/**
 * Catálogo UBIGEO del Perú (INEI, Censos Nacionales 2025) guardado en el tema.
 *
 * Los datos están en assets/data/ubigeo-pe.json: departamentos con el código
 * de WooCommerce (LMA = provincia de Lima, LIM = resto del departamento),
 * provincias y distritos. No se consulta ninguna API externa.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || defined( 'SERCON_UM_TESTS' ) || exit;

/**
 * Consultas al catálogo.
 */
final class Ubigeo {

	/**
	 * Datos cargados.
	 *
	 * @var array|null
	 */
	private static $data = null;

	/**
	 * Ruta del archivo de datos.
	 *
	 * @return string
	 */
	public static function file() {
		$file = function_exists( 'get_theme_file_path' )
			? get_theme_file_path( 'assets/data/ubigeo-pe.json' )
			: dirname( __DIR__, 2 ) . '/assets/data/ubigeo-pe.json';

		/**
		 * Permite usar otro archivo de catálogo (mismo formato).
		 *
		 * @since 1.4.0
		 * @param string $file Ruta absoluta.
		 */
		return function_exists( 'apply_filters' ) ? (string) apply_filters( 'sercon_agro_ubigeo_file', $file ) : $file;
	}

	/**
	 * URL pública del archivo (para el navegador).
	 *
	 * @return string
	 */
	public static function url() {
		return function_exists( 'get_theme_file_uri' ) ? get_theme_file_uri( 'assets/data/ubigeo-pe.json' ) : '';
	}

	/**
	 * Carga los datos.
	 *
	 * @param array|null $override Datos de prueba (solo pruebas unitarias).
	 * @return array
	 */
	public static function data( $override = null ) {
		if ( is_array( $override ) ) {
			self::$data = $override;
		}
		if ( null === self::$data ) {
			$file = self::file();
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- archivo local del tema.
			$json       = is_readable( $file ) ? file_get_contents( $file ) : '';
			$decoded    = $json ? json_decode( $json, true ) : null;
			self::$data = is_array( $decoded ) && isset( $decoded['states'] ) ? $decoded : array( 'states' => array() );
		}
		return self::$data;
	}

	/**
	 * Provincias de un departamento.
	 *
	 * @param string $state Código de departamento de WooCommerce.
	 * @return array<string,string> código => nombre.
	 */
	public static function provinces( $state ) {
		$data = self::data();
		$out  = array();
		if ( isset( $data['states'][ $state ] ) ) {
			foreach ( $data['states'][ $state ] as $province ) {
				$out[ $province[0] ] = $province[1];
			}
		}
		return $out;
	}

	/**
	 * Distritos de una provincia (por nombre).
	 *
	 * @param string $state    Departamento.
	 * @param string $province Nombre de la provincia.
	 * @return array<string,string> código => nombre.
	 */
	public static function districts( $state, $province ) {
		$data = self::data();
		$out  = array();
		if ( ! isset( $data['states'][ $state ] ) ) {
			return $out;
		}
		foreach ( $data['states'][ $state ] as $item ) {
			if ( self::same( $item[1], $province ) ) {
				foreach ( $item[2] as $district ) {
					$out[ $district[0] ] = $district[1];
				}
			}
		}
		return $out;
	}

	/**
	 * Código UBIGEO del distrito o '' si la combinación no existe.
	 *
	 * @param string $state    Departamento.
	 * @param string $province Provincia.
	 * @param string $district Distrito.
	 * @return string
	 */
	public static function code( $state, $province, $district ) {
		foreach ( self::districts( $state, $province ) as $code => $name ) {
			if ( self::same( $name, $district ) ) {
				return (string) $code;
			}
		}
		return '';
	}

	/**
	 * Compara nombres sin distinguir mayúsculas ni espacios extremos.
	 *
	 * @param string $a Nombre.
	 * @param string $b Nombre.
	 * @return bool
	 */
	private static function same( $a, $b ) {
		$lower = function_exists( 'mb_strtolower' ) ? 'mb_strtolower' : 'strtolower';
		return $lower( trim( (string) $a ) ) === $lower( trim( (string) $b ) );
	}
}
