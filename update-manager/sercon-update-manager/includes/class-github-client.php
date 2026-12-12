<?php
/**
 * Cliente mínimo de GitHub Releases con caché, control de límites de la API
 * y descarga verificada. Solo se usa en procesos administrativos y en el
 * cron de comprobación: nunca en las visitas de clientes.
 *
 * @package SerconUpdateManager
 */

namespace SerconUM;

defined( 'ABSPATH' ) || exit;

/**
 * Cliente de GitHub.
 */
final class GitHub_Client {

	const CACHE_TTL   = 6 * HOUR_IN_SECONDS;
	const ERROR_TTL   = HOUR_IN_SECONDS;
	const TIMEOUT     = 10;
	const MAX_JSON    = 65536;
	const USER_AGENT  = 'SERCON-Update-Manager';

	/**
	 * Repositorio propietario/nombre.
	 *
	 * @var string
	 */
	private $repo;

	/**
	 * Constructor.
	 *
	 * @param string $repo Repositorio.
	 */
	public function __construct( $repo ) {
		$this->repo = (string) $repo;
	}

	/**
	 * URL base de la API (sustituible por un servidor de distribución propio
	 * que implemente el mismo formato de respuesta).
	 *
	 * @return string
	 */
	public static function api_base() {
		return untrailingslashit( (string) apply_filters( 'sercon_um_api_base', 'https://api.github.com' ) );
	}

	/**
	 * Token de solo lectura opcional (constante en wp-config.php).
	 * Nunca se guarda en la base de datos ni se muestra en pantalla.
	 *
	 * @return string
	 */
	public static function token() {
		return ( defined( 'SERCON_UM_GITHUB_TOKEN' ) && is_string( SERCON_UM_GITHUB_TOKEN ) ) ? trim( SERCON_UM_GITHUB_TOKEN ) : '';
	}

	/**
	 * Hosts autorizados para descargar paquetes y manifiestos.
	 *
	 * @return string[]
	 */
	public static function allowed_hosts() {
		$api_host = wp_parse_url( self::api_base(), PHP_URL_HOST );
		return array_values(
			array_unique(
				(array) apply_filters(
					'sercon_um_allowed_hosts',
					array( 'api.github.com', 'github.com', 'objects.githubusercontent.com', 'release-assets.githubusercontent.com', $api_host )
				)
			)
		);
	}

	/**
	 * ¿La URL es HTTPS (o permitida explícitamente) y de un host autorizado?
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_authorized_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		$https_only = (bool) apply_filters( 'sercon_um_require_https', true );
		if ( $https_only && 'https' !== $parts['scheme'] ) {
			return false;
		}
		return in_array( strtolower( $parts['host'] ), array_map( 'strtolower', self::allowed_hosts() ), true );
	}

	/**
	 * Cabeceras comunes.
	 *
	 * @param string $accept Cabecera Accept.
	 * @return array
	 */
	private function headers( $accept = 'application/vnd.github+json' ) {
		$headers = array(
			'Accept'               => $accept,
			'User-Agent'           => self::USER_AGENT . '/' . SERCON_UM_VERSION,
			'X-GitHub-Api-Version' => '2022-11-28',
		);
		if ( self::token() ) {
			$headers['Authorization'] = 'Bearer ' . self::token();
		}
		return $headers;
	}

	/**
	 * Clave de caché de este repositorio.
	 *
	 * @param string $suffix Sufijo.
	 * @return string
	 */
	private function key( $suffix ) {
		return 'sercon_um_' . $suffix . '_' . substr( md5( $this->repo . '|' . self::api_base() ), 0, 12 );
	}

	/**
	 * Borra la caché de este repositorio.
	 */
	public function flush() {
		delete_site_transient( $this->key( 'releases' ) );
		delete_site_transient( $this->key( 'error' ) );
	}

	/**
	 * Lista de releases (con caché y retroceso ante errores o límite de API).
	 *
	 * @param bool $allow_remote Permitir consultar GitHub si no hay caché.
	 * @return array|\WP_Error
	 */
	public function releases( $allow_remote = true ) {
		$cached = get_site_transient( $this->key( 'releases' ) );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$error = get_site_transient( $this->key( 'error' ) );
		if ( $error ) {
			return new \WP_Error( 'sercon_um_backoff', (string) $error );
		}
		if ( ! $allow_remote ) {
			return new \WP_Error( 'sercon_um_no_cache', __( 'Todavía no se han consultado las versiones.', 'sercon-update-manager' ) );
		}
		if ( ! Release_Selector::is_valid_repo( $this->repo ) ) {
			return new \WP_Error( 'sercon_um_repo', __( 'El repositorio configurado no es válido.', 'sercon-update-manager' ) );
		}

		$response = wp_remote_get(
			self::api_base() . '/repos/' . $this->repo . '/releases?per_page=30',
			array(
				'timeout'   => self::TIMEOUT,
				'headers'   => $this->headers(),
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->fail( $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		Logger::set_rate( wp_remote_retrieve_header( $response, 'x-ratelimit-remaining' ), wp_remote_retrieve_header( $response, 'x-ratelimit-reset' ) );

		if ( 403 === $code || 429 === $code ) {
			$reset = (int) wp_remote_retrieve_header( $response, 'x-ratelimit-reset' );
			$wait  = $reset > time() ? min( 6 * HOUR_IN_SECONDS, $reset - time() + 60 ) : self::ERROR_TTL;
			return $this->fail( __( 'GitHub limitó temporalmente las consultas (límite de la API).', 'sercon-update-manager' ), $wait );
		}
		if ( 404 === $code ) {
			return $this->fail( __( 'Repositorio no encontrado. Si es privado, define SERCON_UM_GITHUB_TOKEN en wp-config.php.', 'sercon-update-manager' ) );
		}
		if ( 200 !== $code ) {
			/* translators: %d: HTTP status code. */
			return $this->fail( sprintf( __( 'Respuesta inesperada de GitHub (HTTP %d).', 'sercon-update-manager' ), $code ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) ) {
			return $this->fail( __( 'La respuesta de GitHub no es válida.', 'sercon-update-manager' ) );
		}

		// Se guardan solo los campos necesarios.
		$releases = array();
		foreach ( $data as $release ) {
			if ( ! is_array( $release ) ) {
				continue;
			}
			$assets = array();
			foreach ( isset( $release['assets'] ) ? (array) $release['assets'] : array() as $asset ) {
				$assets[] = array(
					'name'                 => isset( $asset['name'] ) ? (string) $asset['name'] : '',
					'url'                  => isset( $asset['url'] ) ? (string) $asset['url'] : '',
					'browser_download_url' => isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '',
					'size'                 => isset( $asset['size'] ) ? (int) $asset['size'] : 0,
				);
			}
			$releases[] = array(
				'tag_name'     => isset( $release['tag_name'] ) ? (string) $release['tag_name'] : '',
				'name'         => isset( $release['name'] ) ? (string) $release['name'] : '',
				'draft'        => ! empty( $release['draft'] ),
				'prerelease'   => ! empty( $release['prerelease'] ),
				'published_at' => isset( $release['published_at'] ) ? (string) $release['published_at'] : '',
				'html_url'     => isset( $release['html_url'] ) ? (string) $release['html_url'] : '',
				'assets'       => $assets,
			);
		}

		set_site_transient( $this->key( 'releases' ), $releases, self::CACHE_TTL );
		update_site_option( 'sercon_um_last_check', time() );
		Logger::log( 'info', sprintf( 'Consulta a GitHub correcta: %d releases.', count( $releases ) ) );
		return $releases;
	}

	/**
	 * Registra un error y activa el retroceso.
	 *
	 * @param string $message Mensaje.
	 * @param int    $ttl     Espera.
	 * @return \WP_Error
	 */
	private function fail( $message, $ttl = self::ERROR_TTL ) {
		set_site_transient( $this->key( 'error' ), $message, $ttl );
		update_site_option( 'sercon_um_last_check', time() );
		Logger::log( 'error', $message );
		return new \WP_Error( 'sercon_um_github', $message );
	}

	/**
	 * URL de descarga de un recurso (pública o API para repositorios privados).
	 *
	 * @param array $asset Recurso.
	 * @return string
	 */
	public static function asset_url( array $asset ) {
		return ( self::token() && ! empty( $asset['url'] ) ) ? $asset['url'] : ( isset( $asset['browser_download_url'] ) ? $asset['browser_download_url'] : '' );
	}

	/**
	 * Descarga un recurso a un archivo temporal.
	 * Con token, la petición a la API devuelve una redirección firmada que se
	 * sigue SIN reenviar el token (el token nunca sale hacia otros hosts).
	 *
	 * @param string $url URL del recurso.
	 * @return string|\WP_Error Ruta temporal.
	 */
	public function download( $url ) {
		if ( ! self::is_authorized_url( $url ) ) {
			return new \WP_Error( 'sercon_um_unauthorized_url', __( 'La ubicación del paquete no está autorizada.', 'sercon-update-manager' ) );
		}
		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$api_base = self::api_base();
		if ( self::token() && 0 === strpos( $url, $api_base . '/repos/' . $this->repo . '/' ) ) {
			$response = wp_remote_get(
				$url,
				array(
					'timeout'     => self::TIMEOUT,
					'redirection' => 0,
					'headers'     => $this->headers( 'application/octet-stream' ),
				)
			);
			if ( is_wp_error( $response ) ) {
				return $response;
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( $code >= 300 && $code < 400 ) {
				$url = (string) wp_remote_retrieve_header( $response, 'location' );
				if ( ! self::is_authorized_url( $url ) ) {
					return new \WP_Error( 'sercon_um_unauthorized_redirect', __( 'La redirección de descarga no está autorizada.', 'sercon-update-manager' ) );
				}
			} elseif ( 200 === $code ) {
				$tmp = wp_tempnam( 'sercon-um' );
				file_put_contents( $tmp, wp_remote_retrieve_body( $response ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				return $tmp;
			} else {
				/* translators: %d: HTTP status code. */
				return new \WP_Error( 'sercon_um_download', sprintf( __( 'No se pudo descargar el paquete (HTTP %d).', 'sercon-update-manager' ), $code ) );
			}
		}

		return download_url( $url, 300 );
	}

	/**
	 * Descarga y decodifica el manifiesto JSON de una release (con caché).
	 *
	 * @param array $asset Recurso del manifiesto.
	 * @return array|\WP_Error
	 */
	public function manifest( array $asset ) {
		$key    = $this->key( 'manifest_' . md5( isset( $asset['browser_download_url'] ) ? $asset['browser_download_url'] : '' ) );
		$cached = get_site_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		if ( ! empty( $asset['size'] ) && $asset['size'] > self::MAX_JSON ) {
			return new \WP_Error( 'sercon_um_manifest_size', __( 'El manifiesto es demasiado grande.', 'sercon-update-manager' ) );
		}
		$file = $this->download( self::asset_url( $asset ) );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		$body = file_get_contents( $file, false, null, 0, self::MAX_JSON ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_delete_file( $file );
		$data = json_decode( (string) $body, true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'sercon_um_manifest', __( 'El manifiesto no es un JSON válido.', 'sercon-update-manager' ) );
		}
		set_site_transient( $key, $data, self::CACHE_TTL );
		return $data;
	}
}
