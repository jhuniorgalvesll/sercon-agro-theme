<?php
/**
 * Integración con el sistema nativo de actualizaciones de temas.
 *
 * Flujo:
 * 1. Comprobación (cron, "Buscar actualizaciones" o filtro update_themes_{host}):
 *    se consultan las releases, se elige la última compatible del canal y se
 *    valida su manifiesto (slug, versión, SHA-256, requisitos).
 * 2. Aviso: la actualización se muestra en Escritorio → Actualizaciones y en
 *    Apariencia → Temas (lectura desde caché, sin peticiones remotas).
 * 3. Instalación (Theme_Upgrader): upgrader_pre_download descarga el ZIP desde
 *    una URL autorizada y verifica la suma SHA-256; upgrader_source_selection
 *    comprueba la carpeta raíz sercon-agro/, el Text Domain y la versión.
 *
 * Funciona aunque el tema esté instalado pero no activo.
 *
 * @package SerconUpdateManager
 */

namespace SerconUM;

defined( 'ABSPATH' ) || exit;

/**
 * Actualizador de temas.
 */
final class Theme_Updater {

	const STATE_OPTION = 'sercon_um_state';

	/**
	 * Configuración del paquete.
	 *
	 * @var array{slug:string,repo:string,text_domain:string}
	 */
	private $package;

	/**
	 * Cliente de GitHub.
	 *
	 * @var GitHub_Client
	 */
	private $client;

	/**
	 * Versión esperada durante una instalación en curso (actualización o restauración).
	 *
	 * @var array|null
	 */
	private $installing = null;

	/**
	 * Constructor.
	 *
	 * @param array $package Paquete.
	 */
	public function __construct( array $package ) {
		$this->package = $package;
		$this->client  = new GitHub_Client( $package['repo'] );
	}

	/**
	 * Cliente.
	 *
	 * @return GitHub_Client
	 */
	public function client() {
		return $this->client;
	}

	/**
	 * Paquete.
	 *
	 * @return array
	 */
	public function package() {
		return $this->package;
	}

	/**
	 * Registra los hooks.
	 */
	public function register() {
		$host = wp_parse_url( $this->update_uri(), PHP_URL_HOST );
		if ( $host ) {
			add_filter( 'update_themes_' . $host, array( $this, 'filter_update_themes' ), 10, 3 );
		}
		add_filter( 'site_transient_update_themes', array( $this, 'inject_update' ) );
		// Prioridad tardía: verifica también lo que entreguen filtros anteriores.
		add_filter( 'upgrader_pre_download', array( $this, 'pre_download' ), 999, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'verify_source' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'after_upgrade' ), 10, 2 );
		add_action( 'sercon_um_check', array( $this, 'check' ) );
		add_action( 'load-update-core.php', array( $this, 'on_force_check' ) );
		add_action( 'load-update-core.php', array( $this, 'maybe_refresh' ), 20 );
		add_action( 'load-themes.php', array( $this, 'maybe_refresh' ) );
		add_action( 'load-index.php', array( $this, 'maybe_refresh' ) );
	}

	/**
	 * URI de actualización esperada en la cabecera del tema.
	 *
	 * @return string
	 */
	public function update_uri() {
		return 'https://github.com/' . $this->package['repo'];
	}

	/**
	 * Tema instalado (o null).
	 *
	 * @return \WP_Theme|null
	 */
	public function theme() {
		$theme = wp_get_theme( $this->package['slug'] );
		return $theme->exists() ? $theme : null;
	}

	/**
	 * ¿La cabecera Update URI del tema instalado coincide con el repositorio
	 * configurado? Evita ofrecer paquetes a un tema distinto con el mismo slug.
	 *
	 * @return bool
	 */
	public function theme_matches() {
		$theme = $this->theme();
		if ( ! $theme ) {
			return false;
		}
		return untrailingslashit( strtolower( (string) $theme->get( 'UpdateURI' ) ) ) === strtolower( $this->update_uri() )
			&& $this->package['text_domain'] === $theme->get( 'TextDomain' );
	}

	/**
	 * Canal configurado.
	 *
	 * @return string
	 */
	public static function channel() {
		$channel = get_site_option( 'sercon_um_channel', 'stable' );
		return in_array( $channel, Release_Selector::CHANNELS, true ) ? $channel : 'stable';
	}

	/**
	 * Busca la mejor versión disponible y guarda el estado.
	 *
	 * @param bool $allow_remote Permitir consultar GitHub.
	 * @return array Estado.
	 */
	public function check( $allow_remote = true ) {
		global $wp_version;

		$state = array(
			'checked'   => time(),
			'channel'   => self::channel(),
			'available' => null,
			'skipped'   => array(),
			'error'     => '',
		);

		$releases = $this->client->releases( (bool) $allow_remote );
		if ( is_wp_error( $releases ) ) {
			$state['error'] = $releases->get_error_message();
			update_site_option( self::STATE_OPTION, $state );
			return $state;
		}

		foreach ( Release_Selector::candidates( $releases, $this->package['slug'], $state['channel'] ) as $candidate ) {
			$manifest = $this->client->manifest( $candidate['manifest'] );
			if ( is_wp_error( $manifest ) ) {
				$state['skipped'][ $candidate['version'] ] = $manifest->get_error_message();
				continue;
			}
			$valid = Release_Selector::validate_manifest( $manifest, $this->package['slug'], $candidate['version'] );
			if ( true !== $valid ) {
				$state['skipped'][ $candidate['version'] ] = $valid;
				continue;
			}
			$requirements = Release_Selector::check_requirements( $manifest, $wp_version, PHP_VERSION );
			if ( true !== $requirements ) {
				$state['skipped'][ $candidate['version'] ] = $requirements;
				continue;
			}
			$package_url = GitHub_Client::asset_url( $candidate['zip'] );
			if ( ! GitHub_Client::is_authorized_url( $package_url ) ) {
				$state['skipped'][ $candidate['version'] ] = 'unauthorized_url';
				continue;
			}
			$state['available'] = array(
				'version'      => $candidate['version'],
				'package'      => $package_url,
				'sha256'       => strtolower( $manifest['sha256'] ),
				'published_at' => $candidate['release']['published_at'],
				'html_url'     => $candidate['release']['html_url'],
				'manifest'     => $manifest,
			);
			break;
		}

		update_site_option( self::STATE_OPTION, $state );
		return $state;
	}

	/**
	 * Estado guardado.
	 *
	 * @return array
	 */
	public static function state() {
		$state = get_site_option( self::STATE_OPTION, array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Datos de actualización en el formato que espera WordPress.
	 *
	 * @param array $available Versión disponible.
	 * @return array
	 */
	private function update_payload( array $available ) {
		$manifest = $available['manifest'];
		return array(
			'theme'        => $this->package['slug'],
			'version'      => $available['version'],
			'new_version'  => $available['version'],
			'url'          => add_query_arg(
				array(
					'action' => 'sercon_um_details',
					'slug'   => $this->package['slug'],
				),
				admin_url( 'admin.php' )
			),
			'package'      => $available['package'],
			'requires'     => isset( $manifest['requires_wp'] ) ? (string) $manifest['requires_wp'] : '',
			'requires_php' => isset( $manifest['requires_php'] ) ? (string) $manifest['requires_php'] : '',
			'tested'       => isset( $manifest['tested_wp'] ) ? (string) $manifest['tested_wp'] : '',
			'autoupdate'   => false,
		);
	}

	/**
	 * Filtro nativo update_themes_{hostname} (WordPress 6.1+).
	 *
	 * @param array|false $update     Actualización.
	 * @param array       $theme_data Cabeceras.
	 * @param string      $stylesheet Tema.
	 * @return array|false
	 */
	public function filter_update_themes( $update, $theme_data, $stylesheet ) {
		if ( $stylesheet !== $this->package['slug'] || ! $this->theme_matches() ) {
			return $update;
		}
		$state = $this->check( true );
		return ! empty( $state['available'] ) ? $this->update_payload( $state['available'] ) : $update;
	}

	/**
	 * Inserta la actualización en el transient leído por las pantallas nativas,
	 * usando solo el estado en caché (sin peticiones remotas). Así el aviso
	 * aparece aunque WordPress.org no responda.
	 *
	 * @param mixed $transient Transient.
	 * @return mixed
	 */
	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$theme = $this->theme();
		$state = self::state();
		if ( ! $theme || empty( $state['available'] ) || ! $this->theme_matches() ) {
			return $transient;
		}
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( version_compare( $state['available']['version'], $theme->get( 'Version' ), '>' ) ) {
			$transient->response[ $this->package['slug'] ] = $this->update_payload( $state['available'] );
			if ( isset( $transient->no_update ) && is_array( $transient->no_update ) ) {
				unset( $transient->no_update[ $this->package['slug'] ] );
			}
		} else {
			unset( $transient->response[ $this->package['slug'] ] );
		}
		return $transient;
	}

	/**
	 * Al pulsar "Comprobar de nuevo" en Escritorio → Actualizaciones.
	 */
	public function on_force_check() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo dispara una consulta de lectura; WordPress protege la acción con su propia capacidad.
		if ( isset( $_GET['force-check'] ) && current_user_can( 'update_themes' ) ) {
			$this->client->flush();
			$this->check( true );
		}
	}

	/**
	 * Al entrar al Escritorio, a Temas o a Actualizaciones, consulta GitHub si
	 * la última consulta tiene más de una hora (así una release nueva aparece
	 * enseguida sin esperar al cron y sin gastar el límite de la API).
	 */
	public function maybe_refresh() {
		if ( ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$last = (int) get_site_option( 'sercon_um_last_check', 0 );
		if ( time() - $last < (int) apply_filters( 'sercon_um_refresh_interval', HOUR_IN_SECONDS ) ) {
			return;
		}
		$this->client->flush();
		$this->check( true );
	}

	/**
	 * Prepara una instalación de una versión concreta (restauración).
	 *
	 * @param array $available Datos (version, package, sha256).
	 */
	public function expect( array $available ) {
		$this->installing = $available;
	}

	/**
	 * Datos esperados para un paquete.
	 *
	 * @param string $package URL.
	 * @return array|null
	 */
	private function expected_for( $package ) {
		if ( $this->installing && $this->installing['package'] === $package ) {
			return $this->installing;
		}
		$state = self::state();
		if ( ! empty( $state['available'] ) && $state['available']['package'] === $package ) {
			return $state['available'];
		}
		return null;
	}

	/**
	 * Descarga y verifica el paquete antes de que WordPress lo instale.
	 *
	 * @param bool|string|\WP_Error $reply      Respuesta previa.
	 * @param string                $package    URL del paquete.
	 * @param \WP_Upgrader          $upgrader   Instalador.
	 * @return bool|string|\WP_Error
	 */
	public function pre_download( $reply, $package, $upgrader ) {
		$expected = $this->expected_for( (string) $package );
		if ( ! $expected || is_wp_error( $reply ) ) {
			return $reply;
		}
		$this->installing = $expected;

		// Otro componente (p. ej. una caché de descargas) ya entregó un archivo:
		// también se verifica, para que nada pueda saltarse la suma SHA-256.
		if ( false !== $reply ) {
			if ( is_string( $reply ) && Release_Selector::verify_checksum( $reply, $expected['sha256'] ) ) {
				Logger::log( 'info', sprintf( 'Paquete %s verificado (SHA-256).', $expected['version'] ) );
				return $reply;
			}
			Logger::log( 'error', sprintf( 'Suma SHA-256 incorrecta para la versión %s. Instalación cancelada.', $expected['version'] ) );
			return new \WP_Error( 'sercon_um_checksum', __( 'SERCON Update Manager: la suma de verificación SHA-256 del paquete no coincide. La actualización se canceló y el tema actual no se modificó.', 'sercon-update-manager' ) );
		}

		if ( ! GitHub_Client::is_authorized_url( $package ) ) {
			Logger::log( 'error', 'Paquete rechazado: ubicación no autorizada.' );
			return new \WP_Error( 'sercon_um_unauthorized', __( 'SERCON Update Manager: la ubicación del paquete no está autorizada.', 'sercon-update-manager' ) );
		}

		if ( $upgrader instanceof \WP_Upgrader && $upgrader->skin ) {
			$upgrader->skin->feedback( __( 'Descargando el paquete desde GitHub Releases…', 'sercon-update-manager' ) );
		}

		$file = $this->client->download( $package );
		if ( is_wp_error( $file ) ) {
			Logger::log( 'error', 'Descarga fallida: ' . $file->get_error_message() );
			return $file;
		}

		if ( ! Release_Selector::verify_checksum( $file, $expected['sha256'] ) ) {
			wp_delete_file( $file );
			Logger::log( 'error', sprintf( 'Suma SHA-256 incorrecta para la versión %s. Instalación cancelada.', $expected['version'] ) );
			return new \WP_Error( 'sercon_um_checksum', __( 'SERCON Update Manager: la suma de verificación SHA-256 del paquete no coincide. La actualización se canceló y el tema actual no se modificó.', 'sercon-update-manager' ) );
		}

		if ( $upgrader instanceof \WP_Upgrader && $upgrader->skin ) {
			$upgrader->skin->feedback( __( 'Suma de verificación SHA-256 correcta.', 'sercon-update-manager' ) );
		}
		Logger::log( 'info', sprintf( 'Paquete %s descargado y verificado (SHA-256).', $expected['version'] ) );
		return $file;
	}

	/**
	 * Verifica la estructura del paquete descomprimido.
	 *
	 * @param string|\WP_Error $source        Carpeta extraída.
	 * @param string           $remote_source Carpeta temporal.
	 * @param \WP_Upgrader     $upgrader      Instalador.
	 * @param array            $hook_extra    Datos.
	 * @return string|\WP_Error
	 */
	public function verify_source( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		if ( is_wp_error( $source ) || ! $this->installing ) {
			return $source;
		}
		$is_ours = ( isset( $hook_extra['theme'] ) && $hook_extra['theme'] === $this->package['slug'] )
			|| ( isset( $hook_extra['action'] ) && 'install' === $hook_extra['action'] && isset( $hook_extra['type'] ) && 'theme' === $hook_extra['type'] );
		if ( ! $is_ours ) {
			return $source;
		}

		$expected = $this->installing;
		$folder   = basename( untrailingslashit( $source ) );
		$style    = trailingslashit( $source ) . 'style.css';

		if ( $folder !== $this->package['slug'] || ! is_readable( $style ) ) {
			Logger::log( 'error', 'Paquete rechazado: la carpeta raíz no es ' . $this->package['slug'] . '/.' );
			return new \WP_Error( 'sercon_um_structure', __( 'SERCON Update Manager: el ZIP no contiene la carpeta raíz esperada del tema.', 'sercon-update-manager' ) );
		}

		$headers = get_file_data(
			$style,
			array(
				'Version'    => 'Version',
				'TextDomain' => 'Text Domain',
				'Template'   => 'Template',
			)
		);
		if ( $headers['TextDomain'] !== $this->package['text_domain'] || '' !== $headers['Template'] || $headers['Version'] !== $expected['version'] ) {
			Logger::log( 'error', 'Paquete rechazado: identidad o versión del tema incorrectas.' );
			return new \WP_Error( 'sercon_um_identity', __( 'SERCON Update Manager: la identidad o la versión del tema del paquete no coinciden con la release.', 'sercon-update-manager' ) );
		}

		return $source;
	}

	/**
	 * Tras actualizar: registro y limpieza de caché.
	 *
	 * @param \WP_Upgrader $upgrader Instalador.
	 * @param array        $options  Datos.
	 */
	public function after_upgrade( $upgrader, $options ) {
		if ( ! $this->installing || empty( $options['type'] ) || 'theme' !== $options['type'] ) {
			return;
		}
		$version          = $this->installing['version'];
		$this->installing = null;
		wp_clean_themes_cache();
		$theme = $this->theme();
		if ( $theme && $theme->get( 'Version' ) === $version ) {
			Logger::log( 'info', sprintf( 'Tema actualizado correctamente a la versión %s.', $version ) );
		} else {
			Logger::log( 'warning', sprintf( 'El proceso terminó, pero la versión instalada no es %s. Revisa el resultado.', $version ) );
		}
		delete_site_transient( 'update_themes' );
		$this->check( false );
	}

	/**
	 * Versiones disponibles para restaurar (todas las compatibles del canal estable).
	 *
	 * @return array<int,array>
	 */
	public function restorable_versions() {
		global $wp_version;
		$releases = $this->client->releases( false );
		if ( is_wp_error( $releases ) ) {
			return array();
		}
		$list = array();
		foreach ( Release_Selector::candidates( $releases, $this->package['slug'], 'stable' ) as $candidate ) {
			$manifest = $this->client->manifest( $candidate['manifest'] );
			if ( is_wp_error( $manifest ) || true !== Release_Selector::validate_manifest( $manifest, $this->package['slug'], $candidate['version'] ) ) {
				continue;
			}
			if ( true !== Release_Selector::check_requirements( $manifest, $wp_version, PHP_VERSION ) ) {
				continue;
			}
			$list[] = array(
				'version' => $candidate['version'],
				'package' => GitHub_Client::asset_url( $candidate['zip'] ),
				'sha256'  => strtolower( $manifest['sha256'] ),
			);
		}
		return $list;
	}
}
