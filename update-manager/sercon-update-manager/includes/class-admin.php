<?php
/**
 * Pantalla ligera en Ajustes → SERCON Updates (Settings API) y página de
 * detalles de versión para el modal nativo de WordPress.
 *
 * @package SerconUpdateManager
 */

namespace SerconUM;

defined( 'ABSPATH' ) || exit;

/**
 * Administración.
 */
final class Admin {

	const PAGE = 'sercon-update-manager';

	/**
	 * Actualizador.
	 *
	 * @var Theme_Updater
	 */
	private $updater;

	/**
	 * Constructor.
	 *
	 * @param Theme_Updater $updater Actualizador.
	 */
	public function __construct( Theme_Updater $updater ) {
		$this->updater = $updater;
	}

	/**
	 * Registra los hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'admin_post_sercon_um_check', array( $this, 'handle_check' ) );
		add_action( 'admin_action_sercon_um_details', array( $this, 'details' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SERCON_UM_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Enlace "Ajustes" en la lista de plugins.
	 *
	 * @param array $links Enlaces.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Ajustes', 'sercon-update-manager' ) . '</a>' );
		return $links;
	}

	/**
	 * Menú.
	 */
	public function menu() {
		$hook = add_options_page(
			__( 'SERCON Updates', 'sercon-update-manager' ),
			__( 'SERCON Updates', 'sercon-update-manager' ),
			'update_themes',
			self::PAGE,
			array( $this, 'render' )
		);
		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'verify_restore_request' ) );
		}
	}

	/**
	 * Verifica nonce y permisos de una restauración antes de enviar la página
	 * (así una petición no válida recibe un 403 real, sin salida parcial).
	 */
	public function verify_restore_request() {
		if ( ! isset( $_POST['sercon_um_restore'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Se verifica a continuación.
			return;
		}
		check_admin_referer( 'sercon_um_restore' );
		if ( ! current_user_can( 'update_themes' ) || ! current_user_can( 'install_themes' ) ) {
			wp_die( esc_html__( 'No tienes permisos para esta acción.', 'sercon-update-manager' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Ajustes (Settings API).
	 */
	public function settings() {
		register_setting(
			'sercon_um',
			'sercon_um_repo',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_repo' ),
				'default'           => SERCON_UM_DEFAULT_REPO,
			)
		);
		register_setting(
			'sercon_um',
			'sercon_um_channel',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_channel' ),
				'default'           => 'stable',
			)
		);
		register_setting(
			'sercon_um',
			'sercon_um_auto_update',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
				'default'           => false,
			)
		);
		add_action( 'update_option_sercon_um_repo', array( $this, 'flush_after_save' ) );
		add_action( 'update_option_sercon_um_channel', array( $this, 'flush_after_save' ) );
	}

	/**
	 * Sanea el repositorio.
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public function sanitize_repo( $value ) {
		$value = trim( (string) $value );
		if ( Release_Selector::is_valid_repo( $value ) ) {
			return $value;
		}
		add_settings_error( 'sercon_um_repo', 'invalid', __( 'Formato de repositorio no válido. Usa propietario/repositorio.', 'sercon-update-manager' ) );
		return (string) get_option( 'sercon_um_repo', SERCON_UM_DEFAULT_REPO );
	}

	/**
	 * Sanea una casilla.
	 *
	 * @param mixed $value Valor.
	 * @return bool
	 */
	public function sanitize_checkbox( $value ) {
		return ! empty( $value ) && '0' !== $value;
	}

	/**
	 * Sanea el canal.
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public function sanitize_channel( $value ) {
		return in_array( $value, Release_Selector::CHANNELS, true ) ? $value : 'stable';
	}

	/**
	 * Limpia el estado al cambiar ajustes.
	 */
	public function flush_after_save() {
		delete_site_option( Theme_Updater::STATE_OPTION );
		delete_site_transient( 'update_themes' );
	}

	/**
	 * Acción "Buscar actualizaciones ahora".
	 */
	public function handle_check() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'No tienes permisos para esta acción.', 'sercon-update-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'sercon_um_check' );
		$this->updater->client()->flush();
		$state = $this->updater->check( true );
		delete_site_transient( 'update_themes' );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::PAGE,
					'checked' => empty( $state['error'] ) ? '1' : '0',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Página de ajustes, estado, registro y restauración.
	 */
	public function render() {
		if ( ! current_user_can( 'update_themes' ) ) {
			return;
		}

		// Restauración de una versión anterior (POST con nonce).
		if ( isset( $_POST['sercon_um_restore'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- restore() verifica el nonce con check_admin_referer().
			$this->restore();
			return;
		}

		$theme = $this->updater->theme();
		$state = Theme_Updater::state();
		$rate  = get_site_option( 'sercon_um_rate', array() );
		$last  = (int) get_site_option( 'sercon_um_last_check', 0 );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SERCON Update Manager', 'sercon-update-manager' ); ?></h1>
			<?php
			settings_errors();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo muestra un aviso.
			if ( isset( $_GET['checked'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$ok = '1' === $_GET['checked'];
				printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', $ok ? 'success' : 'error', $ok ? esc_html__( 'Comprobación completada.', 'sercon-update-manager' ) : esc_html__( 'La comprobación terminó con un error. Revisa el registro.', 'sercon-update-manager' ) );
			}
			?>

			<h2><?php esc_html_e( 'Estado', 'sercon-update-manager' ); ?></h2>
			<table class="widefat striped" style="max-width:880px">
				<tbody>
					<tr><th scope="row"><?php esc_html_e( 'Tema', 'sercon-update-manager' ); ?></th><td><?php echo $theme ? esc_html( $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( get_template() === $theme->get_stylesheet() ? ' — ' . __( 'activo', 'sercon-update-manager' ) : ' — ' . __( 'instalado, no activo', 'sercon-update-manager' ) ) ) : esc_html__( 'No instalado', 'sercon-update-manager' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Identidad verificada', 'sercon-update-manager' ); ?></th><td><?php echo $this->updater->theme_matches() ? esc_html__( 'Sí (Update URI y Text Domain coinciden)', 'sercon-update-manager' ) : esc_html__( 'No: el tema no declara el Update URI del repositorio configurado', 'sercon-update-manager' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Canal', 'sercon-update-manager' ); ?></th><td><?php echo esc_html( Theme_Updater::channel() ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Última versión disponible', 'sercon-update-manager' ); ?></th><td><?php echo ! empty( $state['available'] ) ? esc_html( $state['available']['version'] ) : '—'; ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Última comprobación', 'sercon-update-manager' ); ?></th><td><?php echo $last ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last ) ) : '—'; ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Último error', 'sercon-update-manager' ); ?></th><td><?php echo ! empty( $state['error'] ) ? esc_html( $state['error'] ) : '—'; ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Versiones descartadas', 'sercon-update-manager' ); ?></th><td>
					<?php
					echo ! empty( $state['skipped'] ) ? esc_html(
						implode(
							', ',
							array_map(
								static function ( $v, $r ) {
									return $v . ' (' . $r . ')';
								},
								array_keys( $state['skipped'] ),
								$state['skipped']
							)
						)
					) : '—';
					?>
										</td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Actualización automática', 'sercon-update-manager' ); ?></th><td><?php echo sercon_um_auto_update_enabled() ? esc_html__( 'Activada (versiones estables)', 'sercon-update-manager' ) : esc_html__( 'Desactivada: las actualizaciones se instalan con un clic en Escritorio → Actualizaciones', 'sercon-update-manager' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Token para repositorio privado', 'sercon-update-manager' ); ?></th><td><?php echo GitHub_Client::token() ? esc_html__( 'Definido en wp-config.php (no se muestra)', 'sercon-update-manager' ) : esc_html__( 'No definido (repositorio público)', 'sercon-update-manager' ); ?></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Límite de la API de GitHub', 'sercon-update-manager' ); ?></th><td><?php echo isset( $rate['remaining'] ) ? esc_html( (string) $rate['remaining'] ) : '—'; ?></td></tr>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1em">
				<input type="hidden" name="action" value="sercon_um_check">
				<?php wp_nonce_field( 'sercon_um_check' ); ?>
				<?php submit_button( __( 'Buscar actualizaciones ahora', 'sercon-update-manager' ), 'secondary', 'sercon_um_check_now', false ); ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Ir a Escritorio → Actualizaciones', 'sercon-update-manager' ); ?></a>
			</form>

			<h2><?php esc_html_e( 'Ajustes', 'sercon-update-manager' ); ?></h2>
			<form method="post" action="options.php">
				<?php settings_fields( 'sercon_um' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sercon_um_repo"><?php esc_html_e( 'Repositorio de GitHub', 'sercon-update-manager' ); ?></label></th>
						<td><input type="text" class="regular-text code" id="sercon_um_repo" name="sercon_um_repo" value="<?php echo esc_attr( get_option( 'sercon_um_repo', SERCON_UM_DEFAULT_REPO ) ); ?>" <?php disabled( defined( 'SERCON_UM_REPO' ) ); ?>>
						<p class="description"><?php esc_html_e( 'Formato propietario/repositorio. Debe coincidir con la cabecera Update URI del tema.', 'sercon-update-manager' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="sercon_um_channel"><?php esc_html_e( 'Canal', 'sercon-update-manager' ); ?></label></th>
						<td><select id="sercon_um_channel" name="sercon_um_channel">
							<?php
							foreach ( array(
								'stable' => __( 'Stable (producción)', 'sercon-update-manager' ),
								'beta' => __( 'Beta (solo staging)', 'sercon-update-manager' ),
								'development' => __( 'Development (solo staging)', 'sercon-update-manager' ),
							) as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( get_option( 'sercon_um_channel', 'stable' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'La tienda de producción debe usar solo el canal Stable.', 'sercon-update-manager' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Actualizaciones automáticas', 'sercon-update-manager' ); ?></th>
						<td>
							<input type="hidden" name="sercon_um_auto_update" value="0">
							<label for="sercon_um_auto_update"><input type="checkbox" id="sercon_um_auto_update" name="sercon_um_auto_update" value="1" <?php checked( (bool) get_option( 'sercon_um_auto_update', false ) ); ?>>
							<?php esc_html_e( 'Instalar automáticamente las nuevas versiones estables del tema', 'sercon-update-manager' ); ?></label>
							<p class="description"><?php esc_html_e( 'WordPress las instala en segundo plano (normalmente dos veces al día) con la misma verificación SHA-256 y de estructura; si algo falla, el tema actual no se toca. Solo funciona con el canal Stable. Puedes volver a una versión anterior desde esta misma página.', 'sercon-update-manager' ); ?></p>
							<?php if ( 'stable' !== Theme_Updater::channel() ) : ?>
								<p class="description"><strong><?php esc_html_e( 'El canal actual no es Stable: las actualizaciones automáticas están en pausa.', 'sercon-update-manager' ); ?></strong></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Restaurar una versión estable anterior', 'sercon-update-manager' ); ?></h2>
			<?php $versions = $this->updater->restorable_versions(); ?>
			<?php if ( $versions && $theme ) : ?>
				<p><?php esc_html_e( 'Haz una copia de seguridad antes de continuar. Se reinstalarán solo los archivos del tema; la base de datos, WooCommerce, Elementor y los ajustes no se modifican.', 'sercon-update-manager' ); ?></p>
				<form method="post">
					<?php wp_nonce_field( 'sercon_um_restore' ); ?>
					<select name="sercon_um_version">
						<?php foreach ( $versions as $item ) : ?>
							<option value="<?php echo esc_attr( $item['version'] ); ?>"><?php echo esc_html( $item['version'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php submit_button( __( 'Reinstalar esta versión', 'sercon-update-manager' ), 'secondary', 'sercon_um_restore', false ); ?>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'No hay versiones estables verificadas disponibles. Pulsa "Buscar actualizaciones ahora".', 'sercon-update-manager' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Registro', 'sercon-update-manager' ); ?></h2>
			<table class="widefat striped" style="max-width:880px">
				<tbody>
					<?php foreach ( array_slice( Logger::entries(), 0, 15 ) as $entry ) : ?>
						<tr><td style="width:180px"><?php echo esc_html( wp_date( 'Y-m-d H:i', $entry['time'] ) ); ?></td><td style="width:80px"><?php echo esc_html( $entry['level'] ); ?></td><td><?php echo esc_html( $entry['message'] ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Reinstala una versión estable verificada (Theme_Upgrader nativo).
	 */
	private function restore() {
		check_admin_referer( 'sercon_um_restore' );
		if ( ! current_user_can( 'update_themes' ) || ! current_user_can( 'install_themes' ) ) {
			wp_die( esc_html__( 'No tienes permisos para esta acción.', 'sercon-update-manager' ), '', array( 'response' => 403 ) );
		}
		$version = isset( $_POST['sercon_um_version'] ) ? sanitize_text_field( wp_unslash( $_POST['sercon_um_version'] ) ) : '';
		$target  = null;
		foreach ( $this->updater->restorable_versions() as $item ) {
			if ( $item['version'] === $version ) {
				$target = $item;
				break;
			}
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Restaurar versión del tema', 'sercon-update-manager' ) . '</h1>';
		if ( ! $target ) {
			echo '<p>' . esc_html__( 'La versión solicitada no está disponible o no es compatible.', 'sercon-update-manager' ) . '</p></div>';
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		Logger::log( 'info', sprintf( 'Restauración solicitada a la versión %s.', $target['version'] ) );
		$this->updater->expect( $target );
		$upgrader = new \Theme_Upgrader(
			new \Theme_Installer_Skin(
				array(
					'title' => '',
					'url'   => admin_url( 'options-general.php?page=' . self::PAGE ),
					'nonce' => 'sercon_um_restore',
					'type'  => 'upload',
				)
			)
		);
		$result = $upgrader->install( $target['package'], array( 'overwrite_package' => true ) );
		if ( true === $result ) {
			Logger::log( 'info', sprintf( 'Versión %s reinstalada.', $target['version'] ) );
		} elseif ( is_wp_error( $result ) ) {
			Logger::log( 'error', 'Restauración fallida: ' . $result->get_error_message() );
		}
		echo '<p><a class="button" href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Volver', 'sercon-update-manager' ) . '</a></p></div>';
	}

	/**
	 * Detalles de la versión (se abre en el modal nativo "Ver detalles").
	 */
	public function details() {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'sercon-update-manager' ), '', array( 'response' => 403 ) );
		}
		$state = Theme_Updater::state();
		if ( empty( $state['available'] ) ) {
			wp_die( esc_html__( 'No hay información de versión disponible.', 'sercon-update-manager' ) );
		}
		$available = $state['available'];
		$manifest  = $available['manifest'];
		$theme     = $this->updater->theme();
		$rows      = array(
			__( 'Versión instalada', 'sercon-update-manager' )     => $theme ? $theme->get( 'Version' ) : '—',
			__( 'Nueva versión', 'sercon-update-manager' )         => $available['version'],
			__( 'Fecha de publicación', 'sercon-update-manager' )  => $available['published_at'] ? wp_date( get_option( 'date_format' ), strtotime( $available['published_at'] ) ) : '—',
			__( 'Requiere WordPress', 'sercon-update-manager' )    => isset( $manifest['requires_wp'] ) ? $manifest['requires_wp'] : '—',
			__( 'Requiere PHP', 'sercon-update-manager' )          => isset( $manifest['requires_php'] ) ? $manifest['requires_php'] : '—',
			__( 'Probado con WordPress', 'sercon-update-manager' ) => isset( $manifest['tested_wp'] ) ? $manifest['tested_wp'] : '—',
			__( 'Probado con WooCommerce', 'sercon-update-manager' ) => isset( $manifest['tested_woocommerce'] ) ? $manifest['tested_woocommerce'] : '—',
			__( 'Probado con Elementor', 'sercon-update-manager' ) => isset( $manifest['tested_elementor'] ) ? $manifest['tested_elementor'] : '—',
			__( 'Incluye correcciones de seguridad', 'sercon-update-manager' ) => ! empty( $manifest['security'] ) ? __( 'Sí', 'sercon-update-manager' ) : __( 'No', 'sercon-update-manager' ),
			'SHA-256'                                              => $available['sha256'],
		);
		header( 'Content-Type: text/html; charset=utf-8' );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head><meta charset="utf-8"><title><?php echo esc_html( $available['version'] ); ?></title>
		<style>body{font:15px/1.6 system-ui,sans-serif;margin:24px;color:#202020}table{border-collapse:collapse;width:100%;margin-bottom:1.5em}th,td{border:1px solid #ddd;padding:6px 10px;text-align:left}th{width:40%;background:#f5f7f5}code{word-break:break-all}</style>
		</head>
		<body>
			<h1><?php echo esc_html( sprintf( /* translators: %s: version. */ __( 'SERCON Agro Theme %s', 'sercon-update-manager' ), $available['version'] ) ); ?></h1>
			<table><tbody>
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><code><?php echo esc_html( (string) $value ); ?></code></td></tr>
				<?php endforeach; ?>
			</tbody></table>
			<h2><?php esc_html_e( 'Registro de cambios', 'sercon-update-manager' ); ?></h2>
			<?php echo Release_Selector::markdown_to_html( isset( $manifest['changelog'] ) ? (string) $manifest['changelog'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markdown_to_html() escapa todo el texto. ?>
			<p>
				<?php if ( ! empty( $manifest['docs_url'] ) ) : ?>
					<a href="<?php echo esc_url( $manifest['docs_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Documentación', 'sercon-update-manager' ); ?></a> ·
				<?php endif; ?>
				<?php if ( ! empty( $available['html_url'] ) ) : ?>
					<a href="<?php echo esc_url( $available['html_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Release en GitHub', 'sercon-update-manager' ); ?></a>
				<?php endif; ?>
			</p>
		</body>
		</html>
		<?php
		exit;
	}
}
