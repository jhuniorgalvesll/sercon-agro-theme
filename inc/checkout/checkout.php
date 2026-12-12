<?php
/**
 * Módulo de checkout de SERCON Agro.
 *
 * - Datos del comprador (tipo y número de documento, razón social).
 * - Dirección peruana (departamento, provincia, distrito, referencia).
 * - Comprobante (boleta o factura con datos dinámicos).
 * - Transportistas configurables como método de envío nativo.
 *
 * Funciona con el checkout de bloques (API de campos adicionales de
 * WooCommerce) y con el checkout clásico ([woocommerce_checkout] o el widget
 * de Elementor Pro). No modifica archivos de WooCommerce ni su lógica de
 * negocio: solo usa hooks, filtros y APIs oficiales.
 *
 * Para desactivarlo (p. ej. si un plugin dedicado asume estas funciones):
 * add_filter( 'sercon_agro_checkout_enabled', '__return_false' );
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-validator.php';
require_once __DIR__ . '/class-carriers.php';

/**
 * Arranca el módulo cuando todos los plugins están cargados, para que
 * plugins y snippets puedan desactivarlo con el filtro.
 *
 * @since 1.1.0
 */
function sercon_agro_checkout_boot() {
	/**
	 * Activa o desactiva el módulo de checkout del tema.
	 *
	 * @since 1.1.0
	 * @param bool $enabled Por defecto true.
	 */
	if ( ! apply_filters( 'sercon_agro_checkout_enabled', true ) ) {
		return;
	}

	require_once __DIR__ . '/class-fields.php';
	\SerconAgro\Checkout\Fields::register();

	/**
	 * Activa o desactiva el método de envío de transportistas.
	 *
	 * @since 1.1.0
	 * @param bool $enabled Por defecto true.
	 */
	if ( apply_filters( 'sercon_agro_carriers_enabled', true ) ) {
		add_action( 'woocommerce_shipping_init', 'sercon_agro_checkout_load_shipping_method' );
		add_filter( 'woocommerce_shipping_methods', 'sercon_agro_checkout_register_shipping_method' );
		add_action( 'woocommerce_after_shipping_rate', 'sercon_agro_checkout_rate_details', 10, 1 );
		add_filter( 'woocommerce_hidden_order_itemmeta', 'sercon_agro_checkout_hidden_item_meta' );

		if ( is_admin() ) {
			require_once __DIR__ . '/class-carriers-admin.php';
			\SerconAgro\Checkout\Carriers_Admin::register();
		}
	}

	add_action( 'wp_enqueue_scripts', 'sercon_agro_checkout_styles', 20 );
	add_action( 'woocommerce_before_checkout_form', 'sercon_agro_checkout_classic_script', 5 );
}
add_action( 'after_setup_theme', 'sercon_agro_checkout_boot', 20 );

/**
 * Carga la clase del método de envío (necesita WC_Shipping_Method).
 *
 * @since 1.1.0
 */
function sercon_agro_checkout_load_shipping_method() {
	require_once __DIR__ . '/class-shipping-method.php';
}

/**
 * Registra el método de envío.
 *
 * @since 1.1.0
 * @param array $methods Métodos.
 * @return array
 */
function sercon_agro_checkout_register_shipping_method( $methods ) {
	sercon_agro_checkout_load_shipping_method();
	$methods[ \SerconAgro\Checkout\Shipping_Method::METHOD_ID ] = \SerconAgro\Checkout\Shipping_Method::class;
	return $methods;
}

/**
 * Oculta en el pedido (admin) las claves técnicas de la tarifa; los datos
 * legibles (transportista, modalidad, flete, tiempo) siguen visibles.
 *
 * @since 1.1.0
 * @param string[] $keys Claves ocultas.
 * @return string[]
 */
function sercon_agro_checkout_hidden_item_meta( $keys ) {
	return array_merge( (array) $keys, array( '_sercon_carrier', '_sercon_mode', '_sercon_freight' ) );
}

/**
 * Checkout y carrito clásicos: muestra tiempo estimado y condiciones del flete
 * debajo de cada tarifa de transportista (los bloques lo muestran de forma nativa).
 *
 * @since 1.1.0
 * @param WC_Shipping_Rate $rate Tarifa.
 */
function sercon_agro_checkout_rate_details( $rate ) {
	if ( ! $rate instanceof WC_Shipping_Rate || 'sercon_carriers' !== $rate->get_method_id() ) {
		return;
	}
	$eta  = (string) $rate->get_delivery_time();
	$desc = (string) $rate->get_description();
	if ( '' === $eta && '' === $desc ) {
		return;
	}
	echo '<span class="sa-rate-details">';
	if ( '' !== $eta ) {
		/* translators: %s: estimated delivery time. */
		echo '<span class="sa-rate-details__eta">' . esc_html( sprintf( __( 'Tiempo estimado: %s', 'sercon-agro' ), $eta ) ) . '</span>';
	}
	if ( '' !== $desc ) {
		echo '<span class="sa-rate-details__desc">' . esc_html( $desc ) . '</span>';
	}
	echo '</span>';
}

/**
 * Estilos del checkout (solo en la página de finalizar compra).
 *
 * @since 1.1.0
 */
function sercon_agro_checkout_styles() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	$asset = sercon_agro_asset( 'assets/css/checkout.css' );
	if ( $asset ) {
		wp_enqueue_style( 'sercon-agro-checkout', $asset['url'], array( 'sercon-agro-base' ), $asset['version'] );
	}
}

/**
 * Script del checkout clásico: muestra/oculta campos y valida en vivo.
 * El checkout de bloques no lo necesita (WooCommerce aplica las reglas).
 *
 * @since 1.1.0
 */
function sercon_agro_checkout_classic_script() {
	$asset = sercon_agro_asset( 'assets/js/checkout.js' );
	if ( ! $asset ) {
		return;
	}
	wp_enqueue_script(
		'sercon-agro-checkout',
		$asset['url'],
		array(),
		$asset['version'],
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'sercon-agro-checkout',
		'window.serconAgroCheckout=' . wp_json_encode(
			array(
				'dni'     => \SerconAgro\Checkout\Fields::message( 'dni' ),
				'ruc'     => \SerconAgro\Checkout\Fields::message( 'ruc' ),
				'ce'      => \SerconAgro\Checkout\Fields::message( 'ce' ),
				'phone'   => \SerconAgro\Checkout\Fields::message( 'phone' ),
				'invoice' => \SerconAgro\Checkout\Fields::message( 'invoice_ruc' ),
			)
		) . ';',
		'before'
	);
}
