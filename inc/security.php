<?php
/**
 * Endurecimiento de seguridad a nivel de aplicación.
 *
 * Principios:
 * - No modifica .htaccess, php.ini, roles ni opciones del sitio.
 * - Cada medida puede desactivarse con el filtro sercon_agro_security_features.
 * - Si se detecta un plugin de seguridad dedicado, se cede el control del
 *   límite de intentos de acceso para no duplicar funciones.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Medidas de seguridad activas.
 *
 * @since 1.0.0
 * @return array<string,bool>
 */
function sercon_agro_security_features() {
	$features = array(
		'hide_version'        => true,
		'headers'             => true,
		'disable_xmlrpc'      => true,
		'block_user_enum'     => true,
		'generic_login_error' => true,
		'login_throttle'      => ! sercon_agro_has_security_plugin(),
		'disable_file_edit'   => true,
		'comment_honeypot'    => true,
	);
	/**
	 * Activa o desactiva medidas de seguridad del tema.
	 *
	 * Ejemplo: add_filter( 'sercon_agro_security_features', function ( $f ) { $f['disable_xmlrpc'] = false; return $f; } );
	 *
	 * @since 1.0.0
	 * @param array $features Medidas.
	 */
	return (array) apply_filters( 'sercon_agro_security_features', $features );
}

/**
 * ¿Está activa una medida?
 *
 * @since 1.0.0
 * @param string $feature Clave.
 * @return bool
 */
function sercon_agro_security_enabled( $feature ) {
	static $features = null;
	if ( null === $features ) {
		$features = sercon_agro_security_features();
	}
	return ! empty( $features[ $feature ] );
}

/**
 * Detecta plugins de seguridad que ya limitan intentos de acceso.
 *
 * @since 1.0.0
 * @return bool
 */
function sercon_agro_has_security_plugin() {
	return defined( 'WORDFENCE_VERSION' )
		|| class_exists( 'ITSEC_Core' )
		|| class_exists( 'AIO_WP_Security' )
		|| class_exists( 'Limit_Login_Attempts' )
		|| defined( 'LLA_PLUGIN_URL' )
		|| (bool) apply_filters( 'sercon_agro_has_security_plugin', false );
}

/**
 * Registra las medidas una vez cargados los plugins (para poder detectarlos).
 *
 * @since 1.0.0
 */
function sercon_agro_security_bootstrap() {
	if ( sercon_agro_security_enabled( 'hide_version' ) ) {
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'rsd_link' );
	}

	if ( sercon_agro_security_enabled( 'headers' ) ) {
		add_action( 'send_headers', 'sercon_agro_security_headers' );
	}

	if ( sercon_agro_security_enabled( 'disable_xmlrpc' ) ) {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', 'sercon_agro_remove_pingback_methods' );
		add_filter( 'wp_headers', 'sercon_agro_remove_pingback_header' );
		remove_action( 'wp_head', 'rsd_link' );
	}

	if ( sercon_agro_security_enabled( 'block_user_enum' ) ) {
		add_action( 'template_redirect', 'sercon_agro_block_author_query', 1 );
		add_filter( 'rest_endpoints', 'sercon_agro_restrict_user_endpoints' );
		add_filter( 'oembed_response_data', 'sercon_agro_oembed_hide_author' );
	}

	if ( sercon_agro_security_enabled( 'generic_login_error' ) ) {
		add_filter( 'login_errors', 'sercon_agro_generic_login_error' );
	}

	if ( sercon_agro_security_enabled( 'login_throttle' ) ) {
		add_filter( 'authenticate', 'sercon_agro_login_throttle_check', 30, 2 );
		add_action( 'wp_login_failed', 'sercon_agro_login_throttle_fail' );
		add_action( 'wp_login', 'sercon_agro_login_throttle_reset', 10, 1 );
	}

	if ( sercon_agro_security_enabled( 'disable_file_edit' ) ) {
		add_filter( 'map_meta_cap', 'sercon_agro_disable_file_editor', 10, 2 );
	}

	if ( sercon_agro_security_enabled( 'comment_honeypot' ) ) {
		add_action( 'comment_form_after_fields', 'sercon_agro_honeypot_field' );
		add_filter( 'preprocess_comment', 'sercon_agro_honeypot_check', 1 );
	}
}
add_action( 'after_setup_theme', 'sercon_agro_security_bootstrap', 20 );

/**
 * Cabeceras HTTP de seguridad para el frontend.
 *
 * No se envía Content-Security-Policy ni HSTS: dependen de pasarelas de pago,
 * analítica y del certificado del dominio, y deben configurarse en el servidor
 * o en Cloudflare (ver docs/security.md).
 *
 * @since 1.0.0
 */
function sercon_agro_security_headers() {
	if ( headers_sent() || is_admin() ) {
		return;
	}
	$headers = array(
		'X-Content-Type-Options' => 'nosniff',
		'X-Frame-Options'        => 'SAMEORIGIN',
		'Referrer-Policy'        => 'strict-origin-when-cross-origin',
		'Permissions-Policy'     => 'camera=(), microphone=(), usb=()',
	);
	/**
	 * Filtra las cabeceras de seguridad enviadas por el tema.
	 *
	 * @since 1.0.0
	 * @param array $headers Cabeceras.
	 */
	$headers = (array) apply_filters( 'sercon_agro_security_headers', $headers );
	foreach ( $headers as $name => $value ) {
		if ( is_string( $name ) && is_string( $value ) && '' !== $value ) {
			header( $name . ': ' . str_replace( array( "\r", "\n" ), '', $value ) );
		}
	}
}

/**
 * Quita los métodos de pingback de XML-RPC.
 *
 * @param array $methods Métodos.
 * @return array
 */
function sercon_agro_remove_pingback_methods( $methods ) {
	unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
	return $methods;
}

/**
 * Elimina la cabecera X-Pingback.
 *
 * @param array $headers Cabeceras.
 * @return array
 */
function sercon_agro_remove_pingback_header( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}

/**
 * Bloquea la enumeración de usuarios mediante ?author=N para visitantes.
 * Los archivos de autor con URL amigable siguen funcionando (autoría visible).
 *
 * @since 1.0.0
 */
function sercon_agro_block_author_query() {
	if ( is_user_logged_in() || is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo lectura.
	$author = isset( $_GET['author'] ) ? sanitize_text_field( wp_unslash( $_GET['author'] ) ) : '';
	if ( '' !== $author && ctype_digit( $author ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}

/**
 * Oculta los endpoints REST de usuarios a visitantes anónimos.
 * El editor (usuarios autenticados) sigue funcionando.
 *
 * @param array $endpoints Endpoints.
 * @return array
 */
function sercon_agro_restrict_user_endpoints( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	return $endpoints;
}

/**
 * Quita el nombre de usuario de las respuestas oEmbed.
 *
 * @param array $data Datos.
 * @return array
 */
function sercon_agro_oembed_hide_author( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
}

/**
 * Mensaje de error de acceso genérico (no revela si el usuario existe).
 *
 * @param string $error Mensaje.
 * @return string
 */
function sercon_agro_generic_login_error( $error ) {
	global $errors;
	if ( is_wp_error( $errors ) ) {
		$codes = $errors->get_error_codes();
		if ( in_array( 'sercon_agro_locked', $codes, true ) ) {
			return $error;
		}
		if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password', 'invalidcombo' ) ) ) {
			return esc_html__( 'Los datos de acceso no son correctos.', 'sercon-agro' );
		}
	}
	return $error;
}

/**
 * Clave del contador de intentos (IP + usuario, en hash; no guarda la IP).
 *
 * @param string $username Usuario.
 * @return string
 */
function sercon_agro_login_throttle_key( $username ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	/**
	 * Filtra la IP del cliente usada por el límite de intentos.
	 * Úsalo solo si el servidor está detrás de un proxy de confianza (p. ej. Cloudflare).
	 *
	 * @since 1.0.0
	 * @param string $ip IP.
	 */
	$ip = (string) apply_filters( 'sercon_agro_client_ip', $ip );
	return 'sercon_agro_login_' . md5( $ip . '|' . strtolower( (string) $username ) . '|' . wp_salt( 'auth' ) );
}

/**
 * Límites configurables del bloqueo.
 *
 * @return array{attempts:int,window:int}
 */
function sercon_agro_login_throttle_limits() {
	return (array) apply_filters(
		'sercon_agro_login_throttle_limits',
		array(
			'attempts' => 5,
			'window'   => 15 * MINUTE_IN_SECONDS,
		)
	);
}

/**
 * Rechaza el acceso si se superó el número de intentos.
 *
 * @param WP_User|WP_Error|null $user     Resultado previo.
 * @param string                $username Usuario.
 * @return WP_User|WP_Error|null
 */
function sercon_agro_login_throttle_check( $user, $username ) {
	if ( empty( $username ) ) {
		return $user;
	}
	$limits   = sercon_agro_login_throttle_limits();
	$attempts = (int) get_transient( sercon_agro_login_throttle_key( $username ) );
	if ( $attempts >= (int) $limits['attempts'] ) {
		return new WP_Error(
			'sercon_agro_locked',
			sprintf(
				/* translators: %d: minutes. */
				esc_html__( 'Demasiados intentos fallidos. Inténtalo de nuevo en %d minutos.', 'sercon-agro' ),
				(int) ceil( $limits['window'] / MINUTE_IN_SECONDS )
			)
		);
	}
	return $user;
}

/**
 * Suma un intento fallido.
 *
 * @param string $username Usuario.
 */
function sercon_agro_login_throttle_fail( $username ) {
	$limits = sercon_agro_login_throttle_limits();
	$key    = sercon_agro_login_throttle_key( $username );
	set_transient( $key, (int) get_transient( $key ) + 1, (int) $limits['window'] );
}

/**
 * Reinicia el contador tras un acceso correcto.
 *
 * @param string $username Usuario.
 */
function sercon_agro_login_throttle_reset( $username ) {
	delete_transient( sercon_agro_login_throttle_key( $username ) );
}

/**
 * Desactiva el editor de archivos de temas y plugins del panel
 * (equivalente en tiempo de ejecución a DISALLOW_FILE_EDIT; no altera roles).
 *
 * @param string[] $caps Capacidades requeridas.
 * @param string   $cap  Capacidad solicitada.
 * @return string[]
 */
function sercon_agro_disable_file_editor( $caps, $cap ) {
	if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
		$caps[] = 'do_not_allow';
	}
	return $caps;
}

/**
 * Campo trampa invisible para comentarios y reseñas de visitantes.
 *
 * @since 1.0.0
 */
function sercon_agro_honeypot_field() {
	echo '<p class="sa-hp" aria-hidden="true"><label for="sa-hp-field">' . esc_html__( 'No completar este campo', 'sercon-agro' ) . '</label><input type="text" id="sa-hp-field" name="sa_hp_field" value="" tabindex="-1" autocomplete="off"></p>';
}

/**
 * Descarta comentarios que completan el campo trampa.
 *
 * @param array $commentdata Datos.
 * @return array
 */
function sercon_agro_honeypot_check( $commentdata ) {
	if ( is_user_logged_in() ) {
		return $commentdata;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- El formulario de comentarios del núcleo no usa nonce para visitantes.
	if ( ! empty( $_POST['sa_hp_field'] ) ) {
		wp_die( esc_html__( 'No se pudo enviar el comentario.', 'sercon-agro' ), '', array( 'response' => 400 ) );
	}
	return $commentdata;
}
