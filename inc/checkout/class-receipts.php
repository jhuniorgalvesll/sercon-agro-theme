<?php
/**
 * Comprobantes de pago adjuntos (Yape y transferencia).
 *
 * Seguridad:
 * - Subida por AJAX con nonce; solo JPG, PNG, WebP o PDF verificados por su
 *   contenido real (no por la extensión) y con tamaño máximo.
 * - Se guardan fuera de la biblioteca de medios, con nombres aleatorios y sin
 *   extensión (nunca se ejecutan ni se listan) en una carpeta privada.
 * - El archivo queda ligado a la sesión de WooCommerce de quien lo subió: otra
 *   persona no puede adjuntarlo a su pedido.
 * - Solo quien puede gestionar pedidos lo ve, mediante un enlace con nonce
 *   que verifica permisos; la ruta real nunca se publica.
 * - Los archivos no usados se borran a las 48 horas; los de un pedido se
 *   borran al eliminar el pedido.
 *
 * El tema no crea ni modifica .htaccess ni reglas del servidor. Para mayor
 * protección se puede mover la carpeta fuera de public_html con el filtro
 * sercon_agro_receipts_dir (ver docs/checkout-multipaso.md).
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Gestión de comprobantes.
 */
final class Receipts {

	const NONCE       = 'sercon_agro_receipt';
	const AJAX_ACTION = 'sercon_agro_upload_receipt';
	const VIEW_ACTION = 'sercon_agro_view_receipt';
	const CRON        = 'sercon_agro_receipts_cleanup';
	const SESSION_KEY = 'sercon_agro_receipts';
	const META        = '_sercon_payment_receipt';

	/**
	 * Engancha todo.
	 */
	public static function register() {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'upload' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'upload' ) );
		add_action( 'admin_post_' . self::VIEW_ACTION, array( __CLASS__, 'view' ) );
		add_action( self::CRON, array( __CLASS__, 'cleanup' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'switch_theme', array( __CLASS__, 'unschedule' ) );
		add_action( 'woocommerce_before_delete_order', array( __CLASS__, 'delete_for_order' ), 10, 1 );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_for_order' ), 10, 1 );
	}

	/**
	 * Tipos permitidos: tipo MIME real => extensión.
	 *
	 * @return array<string,string>
	 */
	public static function allowed() {
		return array(
			'image/jpeg'      => 'jpg',
			'image/png'       => 'png',
			'image/webp'      => 'webp',
			'application/pdf' => 'pdf',
		);
	}

	/**
	 * Tamaño máximo en bytes (5 MB por defecto).
	 *
	 * @return int
	 */
	public static function max_size() {
		/**
		 * Tamaño máximo de un comprobante, en bytes.
		 *
		 * @since 1.4.0
		 * @param int $bytes Por defecto 5 MB.
		 */
		return (int) apply_filters( 'sercon_agro_receipt_max_size', 5 * MB_IN_BYTES );
	}

	/**
	 * Carpeta privada (se crea si no existe, con un index.php vacío).
	 *
	 * @param string $sub Subcarpeta (tmp u orders).
	 * @return string Ruta sin barra final, o '' si no se pudo crear.
	 */
	public static function dir( $sub = '' ) {
		$uploads = wp_upload_dir( null, false );
		$base    = trailingslashit( $uploads['basedir'] ) . 'sercon-agro-private';

		/**
		 * Carpeta donde se guardan los comprobantes. Puede estar fuera de la
		 * raíz pública del sitio (recomendado si el hosting lo permite).
		 *
		 * @since 1.4.0
		 * @param string $base Ruta absoluta.
		 */
		$base = untrailingslashit( (string) apply_filters( 'sercon_agro_receipts_dir', $base ) );
		$dir  = '' !== $sub ? $base . '/' . $sub : $base;

		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		foreach ( array( $base, $dir ) as $folder ) {
			if ( ! file_exists( $folder . '/index.php' ) ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- archivo vacío que evita listar la carpeta.
				file_put_contents( $folder . '/index.php', "<?php\n// Silence is golden.\n" );
			}
		}
		return $dir;
	}

	/**
	 * Comprueba el contenido real de un archivo subido.
	 *
	 * @param string $path Ruta temporal.
	 * @return string Tipo MIME permitido o ''.
	 */
	public static function detect_mime( $path ) {
		if ( ! is_readable( $path ) ) {
			return '';
		}
		$mime = '';
		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime  = $finfo ? (string) finfo_file( $finfo, $path ) : '';
		}
		if ( ! isset( self::allowed()[ $mime ] ) ) {
			return '';
		}
		if ( 'application/pdf' === $mime ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lectura de la cabecera de un archivo local.
			$head = (string) file_get_contents( $path, false, null, 0, 5 );
			return '%PDF-' === $head ? $mime : '';
		}
		$info = function_exists( 'getimagesize' ) ? getimagesize( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return ( is_array( $info ) && isset( $info['mime'] ) && $info['mime'] === $mime ) ? $mime : '';
	}

	/**
	 * Comprobantes guardados en la sesión del cliente.
	 *
	 * @return array
	 */
	private static function session_items() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}
		$items = WC()->session->get( self::SESSION_KEY, array() );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * AJAX: recibe un comprobante.
	 */
	public static function upload() {
		if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'La sesión expiró. Recarga la página e inténtalo de nuevo.', 'sercon-agro' ) ), 403 );
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->cart || WC()->cart->is_empty() ) {
			wp_send_json_error( array( 'message' => __( 'Tu carrito está vacío.', 'sercon-agro' ) ), 400 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- se valida campo por campo.
		$file = isset( $_FILES['file'] ) && is_array( $_FILES['file'] ) ? $_FILES['file'] : null;
		if ( ! $file || ! isset( $file['error'], $file['tmp_name'], $file['size'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No se recibió el archivo.', 'sercon-agro' ) ), 400 );
		}
		if ( (int) $file['size'] <= 0 || (int) $file['size'] > self::max_size() ) {
			/* translators: %s: maximum size, e.g. 5 MB. */
			wp_send_json_error( array( 'message' => sprintf( __( 'El archivo supera el tamaño máximo de %s.', 'sercon-agro' ), size_format( self::max_size() ) ) ), 400 );
		}
		$mime = self::detect_mime( (string) $file['tmp_name'] );
		if ( '' === $mime ) {
			wp_send_json_error( array( 'message' => __( 'Formato no permitido. Adjunta una imagen JPG, PNG o WebP, o un PDF.', 'sercon-agro' ) ), 400 );
		}

		$dir = self::dir( 'tmp' );
		if ( '' === $dir ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo guardar el archivo. Envía el comprobante por WhatsApp o correo.', 'sercon-agro' ) ), 500 );
		}
		$token = bin2hex( random_bytes( 20 ) );
		$dest  = $dir . '/' . $token;
		// phpcs:ignore Generic.PHP.ForbiddenFunctions.Found,WordPress.WP.AlternativeFunctions -- archivo ya validado; destino privado.
		if ( ! move_uploaded_file( (string) $file['tmp_name'], $dest ) ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo guardar el archivo.', 'sercon-agro' ) ), 500 );
		}
		chmod( $dest, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod

		$name = isset( $file['name'] ) ? sanitize_file_name( wp_basename( (string) $file['name'] ) ) : '';
		$name = '' !== $name ? substr( $name, 0, 80 ) : 'comprobante.' . self::allowed()[ $mime ];

		$items           = self::session_items();
		$items[ $token ] = array(
			'file' => 'tmp/' . $token,
			'mime' => $mime,
			'name' => $name,
			'size' => (int) $file['size'],
			'time' => time(),
		);
		// Máximo 3 archivos pendientes por sesión: se borran los más antiguos.
		foreach ( array_slice( array_keys( $items ), 0, max( 0, count( $items ) - 3 ) ) as $old ) {
			self::delete_file( $items[ $old ]['file'] );
			unset( $items[ $old ] );
		}
		WC()->session->set_customer_session_cookie( true );
		WC()->session->set( self::SESSION_KEY, $items );

		wp_send_json_success(
			array(
				'token' => $token,
				'name'  => $name,
			)
		);
	}

	/**
	 * ¿El token pertenece a la sesión actual?
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	public static function owns( $token ) {
		$items = self::session_items();
		return '' !== (string) $token && isset( $items[ (string) $token ] );
	}

	/**
	 * Mueve el comprobante de la sesión al pedido.
	 *
	 * @param WC_Order $order Pedido.
	 * @param string   $token Token.
	 * @return bool
	 */
	public static function attach( WC_Order $order, $token ) {
		$items = self::session_items();
		$token = (string) $token;
		if ( '' === $token || ! isset( $items[ $token ] ) ) {
			return false;
		}
		$item = $items[ $token ];
		$dir  = self::dir( 'orders' );
		$base = self::dir();
		if ( '' === $dir || '' === $base ) {
			return false;
		}
		$target = 'orders/' . $order->get_id() . '-' . $token;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- movimiento dentro de la carpeta privada.
		if ( ! rename( $base . '/' . $item['file'], $base . '/' . $target ) ) {
			return false;
		}
		unset( $items[ $token ] );
		WC()->session->set( self::SESSION_KEY, $items );

		self::delete_for_order( $order->get_id(), false );
		$order->update_meta_data(
			self::META,
			array(
				'file' => $target,
				'mime' => $item['mime'],
				'name' => $item['name'],
				'size' => $item['size'],
			)
		);
		return true;
	}

	/**
	 * Enlace (solo administración) para ver el comprobante.
	 *
	 * @param WC_Order $order Pedido.
	 * @return string
	 */
	public static function admin_url( WC_Order $order ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::VIEW_ACTION,
					'order'  => $order->get_id(),
				),
				admin_url( 'admin-post.php' )
			),
			self::VIEW_ACTION . '_' . $order->get_id()
		);
	}

	/**
	 * Ruta absoluta segura de un archivo guardado.
	 *
	 * @param string $relative Ruta relativa.
	 * @return string
	 */
	private static function path( $relative ) {
		$base = self::dir();
		if ( '' === $base || ! preg_match( '#^(tmp|orders)/[0-9a-z-]+$#', (string) $relative ) ) {
			return '';
		}
		$path = realpath( $base . '/' . $relative );
		$root = realpath( $base );
		return ( $path && $root && 0 === strpos( $path, $root . DIRECTORY_SEPARATOR ) && is_file( $path ) ) ? $path : '';
	}

	/**
	 * Borra un archivo guardado.
	 *
	 * @param string $relative Ruta relativa.
	 */
	private static function delete_file( $relative ) {
		$path = self::path( $relative );
		if ( '' !== $path ) {
			wp_delete_file( $path );
		}
	}

	/**
	 * Administración: muestra el comprobante (requiere permisos y nonce).
	 */
	public static function view() {
		$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- se verifica abajo.
		if ( ! $order_id || ! check_admin_referer( self::VIEW_ACTION . '_' . $order_id ) ) {
			wp_die( esc_html__( 'Enlace no válido.', 'sercon-agro' ), 403 );
		}
		if ( ! current_user_can( 'edit_shop_orders' ) && ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'No tienes permisos para ver este comprobante.', 'sercon-agro' ), 403 );
		}
		$order = wc_get_order( $order_id );
		$item  = $order ? $order->get_meta( self::META ) : null;
		$path  = is_array( $item ) && isset( $item['file'] ) ? self::path( $item['file'] ) : '';
		if ( '' === $path || ! isset( self::allowed()[ $item['mime'] ] ) ) {
			wp_die( esc_html__( 'El comprobante no existe.', 'sercon-agro' ), 404 );
		}

		nocache_headers();
		header( 'Content-Type: ' . $item['mime'] );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: inline; filename="' . sanitize_file_name( $item['name'] ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Programa la limpieza diaria.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	/**
	 * Quita la tarea programada al cambiar de tema.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Borra comprobantes no usados con más de 48 horas.
	 */
	public static function cleanup() {
		$dir = self::dir( 'tmp' );
		if ( '' === $dir ) {
			return;
		}
		foreach ( (array) glob( $dir . '/*' ) as $file ) {
			if ( is_file( $file ) && 'index.php' !== basename( $file ) && filemtime( $file ) < time() - 2 * DAY_IN_SECONDS ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Borra el comprobante de un pedido (al eliminar el pedido o reemplazarlo).
	 *
	 * @param int  $order_id Pedido.
	 * @param bool $is_hook  true si viene de un hook de borrado.
	 */
	public static function delete_for_order( $order_id, $is_hook = true ) {
		$order = $is_hook && 'shop_order' !== get_post_type( (int) $order_id ) && ! doing_action( 'woocommerce_before_delete_order' ) ? null : wc_get_order( (int) $order_id );
		if ( ! $order ) {
			return;
		}
		$item = $order->get_meta( self::META );
		if ( is_array( $item ) && isset( $item['file'] ) ) {
			self::delete_file( $item['file'] );
		}
	}
}
