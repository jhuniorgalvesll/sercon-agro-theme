<?php
/**
 * Lógica pura de selección y validación de versiones (sin dependencias de
 * WordPress, cubierta por pruebas unitarias en tests/).
 *
 * @package SerconUpdateManager
 */

namespace SerconUM;

defined( 'ABSPATH' ) || defined( 'SERCON_UM_TESTS' ) || exit;

/**
 * Selecciona la versión adecuada según el canal y valida manifiestos.
 */
final class Release_Selector {

	const CHANNELS = array( 'stable', 'beta', 'development' );

	/**
	 * Normaliza una etiqueta Git (v1.2.3 → 1.2.3). Devuelve '' si no es SemVer.
	 *
	 * @param string $tag Etiqueta.
	 * @return string
	 */
	public static function version_from_tag( $tag ) {
		$tag = trim( (string) $tag );
		if ( preg_match( '/^v?(\d+\.\d+\.\d+(?:-[0-9A-Za-z.]+)?)$/', $tag, $m ) ) {
			return $m[1];
		}
		return '';
	}

	/**
	 * Canal al que pertenece una versión.
	 *
	 * @param string $version Versión SemVer.
	 * @return string stable|beta|development
	 */
	public static function channel_of( $version ) {
		if ( preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
			return 'stable';
		}
		if ( preg_match( '/^\d+\.\d+\.\d+-(beta|rc)(\.\d+)?$/i', $version ) ) {
			return 'beta';
		}
		return 'development';
	}

	/**
	 * ¿Una versión es aceptable para el canal configurado?
	 *
	 * @param string $version Versión.
	 * @param string $channel Canal configurado.
	 * @return bool
	 */
	public static function allowed_in_channel( $version, $channel ) {
		$of = self::channel_of( $version );
		switch ( $channel ) {
			case 'development':
				return true;
			case 'beta':
				return 'development' !== $of;
			default:
				return 'stable' === $of;
		}
	}

	/**
	 * Nombres de los recursos esperados en una release.
	 *
	 * @param string $slug    Slug del paquete.
	 * @param string $version Versión.
	 * @return array{zip:string,manifest:string}
	 */
	public static function asset_names( $slug, $version ) {
		return array(
			'zip'      => $slug . '-' . $version . '.zip',
			'manifest' => $slug . '-' . $version . '.json',
		);
	}

	/**
	 * Releases candidatas, ordenadas de mayor a menor versión.
	 *
	 * Se descartan borradores, etiquetas no SemVer, versiones de otro canal,
	 * releases marcadas como prerelease en el canal estable y releases sin
	 * ZIP y manifiesto con los nombres esperados.
	 *
	 * @param array  $releases Respuesta de la API (lista de releases).
	 * @param string $slug     Slug del paquete.
	 * @param string $channel  Canal.
	 * @return array<int,array{version:string,release:array,zip:array,manifest:array}>
	 */
	public static function candidates( array $releases, $slug, $channel ) {
		$channel = in_array( $channel, self::CHANNELS, true ) ? $channel : 'stable';
		$found   = array();

		foreach ( $releases as $release ) {
			if ( ! is_array( $release ) || ! empty( $release['draft'] ) ) {
				continue;
			}
			$version = self::version_from_tag( isset( $release['tag_name'] ) ? $release['tag_name'] : '' );
			if ( '' === $version || ! self::allowed_in_channel( $version, $channel ) ) {
				continue;
			}
			if ( 'stable' === $channel && ! empty( $release['prerelease'] ) ) {
				continue;
			}
			$names    = self::asset_names( $slug, $version );
			$zip      = null;
			$manifest = null;
			foreach ( isset( $release['assets'] ) ? (array) $release['assets'] : array() as $asset ) {
				if ( isset( $asset['name'] ) && $asset['name'] === $names['zip'] ) {
					$zip = $asset;
				} elseif ( isset( $asset['name'] ) && $asset['name'] === $names['manifest'] ) {
					$manifest = $asset;
				}
			}
			if ( ! $zip || ! $manifest ) {
				continue;
			}
			$found[] = array(
				'version'  => $version,
				'release'  => $release,
				'zip'      => $zip,
				'manifest' => $manifest,
			);
		}

		usort(
			$found,
			static function ( $a, $b ) {
				return version_compare( $b['version'], $a['version'] );
			}
		);

		return $found;
	}

	/**
	 * Valida el manifiesto de una release.
	 *
	 * @param mixed  $manifest Manifiesto decodificado.
	 * @param string $slug     Slug esperado.
	 * @param string $version  Versión esperada.
	 * @return true|string true o el motivo del rechazo.
	 */
	public static function validate_manifest( $manifest, $slug, $version ) {
		if ( ! is_array( $manifest ) ) {
			return 'manifest_invalid';
		}
		if ( ! isset( $manifest['slug'] ) || $manifest['slug'] !== $slug ) {
			return 'manifest_slug_mismatch';
		}
		if ( ! isset( $manifest['version'] ) || $manifest['version'] !== $version ) {
			return 'manifest_version_mismatch';
		}
		if ( ! isset( $manifest['sha256'] ) || ! preg_match( '/^[a-f0-9]{64}$/', (string) $manifest['sha256'] ) ) {
			return 'manifest_checksum_missing';
		}
		$names = self::asset_names( $slug, $version );
		if ( ! isset( $manifest['package'] ) || $manifest['package'] !== $names['zip'] ) {
			return 'manifest_package_mismatch';
		}
		return true;
	}

	/**
	 * Comprueba los requisitos mínimos del manifiesto.
	 *
	 * @param array  $manifest    Manifiesto.
	 * @param string $wp_version  Versión de WordPress instalada.
	 * @param string $php_version Versión de PHP.
	 * @return true|string true o el motivo.
	 */
	public static function check_requirements( array $manifest, $wp_version, $php_version ) {
		if ( ! empty( $manifest['requires_wp'] ) && version_compare( $wp_version, $manifest['requires_wp'], '<' ) ) {
			return 'requires_wp';
		}
		if ( ! empty( $manifest['requires_php'] ) && version_compare( $php_version, $manifest['requires_php'], '<' ) ) {
			return 'requires_php';
		}
		return true;
	}

	/**
	 * Verifica la suma SHA-256 de un archivo.
	 *
	 * @param string $file     Ruta.
	 * @param string $expected Hash esperado (hex).
	 * @return bool
	 */
	public static function verify_checksum( $file, $expected ) {
		if ( ! is_readable( $file ) || ! preg_match( '/^[a-f0-9]{64}$/', (string) $expected ) ) {
			return false;
		}
		return hash_equals( strtolower( $expected ), hash_file( 'sha256', $file ) );
	}

	/**
	 * Valida el formato "propietario/repositorio".
	 *
	 * @param string $repo Repositorio.
	 * @return bool
	 */
	public static function is_valid_repo( $repo ) {
		return (bool) preg_match( '#^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})/[A-Za-z0-9._-]{1,100}$#', (string) $repo );
	}

	/**
	 * Convierte un subconjunto de Markdown (títulos, listas, párrafos) en
	 * texto HTML seguro. El resultado ya está escapado.
	 *
	 * @param string $markdown Texto.
	 * @return string
	 */
	public static function markdown_to_html( $markdown ) {
		$lines   = preg_split( '/\r\n|\r|\n/', (string) $markdown );
		$html    = '';
		$in_list = false;
		foreach ( $lines as $line ) {
			$line = rtrim( $line );
			if ( preg_match( '/^\s*[-*]\s+(.*)$/', $line, $m ) ) {
				if ( ! $in_list ) {
					$html   .= '<ul>';
					$in_list = true;
				}
				$html .= '<li>' . htmlspecialchars( $m[1], ENT_QUOTES, 'UTF-8' ) . '</li>';
				continue;
			}
			if ( $in_list ) {
				$html   .= '</ul>';
				$in_list = false;
			}
			if ( preg_match( '/^(#{1,4})\s+(.*)$/', $line, $m ) ) {
				$level = min( 4, strlen( $m[1] ) + 1 );
				$html .= '<h' . $level . '>' . htmlspecialchars( $m[2], ENT_QUOTES, 'UTF-8' ) . '</h' . $level . '>';
			} elseif ( '' !== trim( $line ) ) {
				$html .= '<p>' . htmlspecialchars( $line, ENT_QUOTES, 'UTF-8' ) . '</p>';
			}
		}
		if ( $in_list ) {
			$html .= '</ul>';
		}
		return $html;
	}
}
