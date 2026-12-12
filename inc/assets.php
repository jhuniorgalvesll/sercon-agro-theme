<?php
/**
 * Carga condicional de estilos y scripts.
 *
 * Reglas:
 * - Todos los recursos son locales. El tema no hace peticiones externas.
 * - No se desregistra jQuery ni scripts de WooCommerce, Gutenberg o Elementor.
 * - Los scripts propios no dependen de jQuery y se cargan con defer.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿La vista actual es un contexto comercial que necesita estilos de tienda?
 *
 * @since 1.0.0
 * @return bool
 */
function sercon_agro_is_commerce_context() {
	if ( ! sercon_agro_is_woocommerce_active() ) {
		return false;
	}
	$is = is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_front_page() || is_search();

	if ( ! $is && is_singular() ) {
		$post = get_post();
		if ( $post ) {
			$is = has_shortcode( $post->post_content, 'products' )
				|| has_shortcode( $post->post_content, 'product_page' )
				|| has_shortcode( $post->post_content, 'product_category' )
				|| has_shortcode( $post->post_content, 'add_to_cart' )
				|| false !== strpos( $post->post_content, '<!-- wp:woocommerce/' )
				|| 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true );
		}
	}

	/**
	 * Filtra si se cargan los estilos/scripts comerciales del tema.
	 *
	 * @since 1.0.0
	 * @param bool $is ¿Contexto comercial?
	 */
	return (bool) apply_filters( 'sercon_agro_is_commerce_context', $is );
}

/**
 * Registra y encola los recursos del frontend.
 *
 * @since 1.0.0
 */
function sercon_agro_enqueue_assets() {
	$styles = array(
		'sercon-agro-base' => array( 'assets/css/base.css', array(), true ),
		'sercon-agro-shop' => array( 'assets/css/woocommerce.css', array( 'sercon-agro-base' ), sercon_agro_is_commerce_context() ),
		'sercon-agro-home' => array( 'assets/css/home.css', array( 'sercon-agro-base' ), is_front_page() ),
	);

	foreach ( $styles as $handle => $style ) {
		list( $path, $deps, $load ) = $style;
		$asset = sercon_agro_asset( $path );
		if ( $asset && $load ) {
			wp_enqueue_style( $handle, $asset['url'], $deps, $asset['version'] );
		}
	}

	$inline = sercon_agro_inline_custom_properties();
	if ( '' !== $inline ) {
		wp_add_inline_style( 'sercon-agro-base', $inline );
	}

	$scripts = array(
		'sercon-agro-navigation' => array( 'assets/js/navigation.js', true ),
		'sercon-agro-cart'       => array( 'assets/js/cart.js', sercon_agro_is_woocommerce_active() && sercon_agro_option( 'header_cart' ) ),
		'sercon-agro-shop'       => array( 'assets/js/shop.js', sercon_agro_is_commerce_context() ),
		'sercon-agro-home'       => array( 'assets/js/home.js', is_front_page() ),
	);

	foreach ( $scripts as $handle => $script ) {
		list( $path, $load ) = $script;
		$asset = sercon_agro_asset( $path );
		if ( $asset && $load ) {
			wp_enqueue_script(
				$handle,
				$asset['url'],
				array(),
				$asset['version'],
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	if ( wp_script_is( 'sercon-agro-cart', 'enqueued' ) ) {
		wp_add_inline_script(
			'sercon-agro-cart',
			'window.serconAgroCart=' . wp_json_encode(
				array(
					'endpoint' => esc_url_raw( rest_url( 'wc/store/v1/cart' ) ),
					/* translators: %d: number of items in the cart (singular). */
					'itemsOne'   => __( '%d artículo', 'sercon-agro' ),
					/* translators: %d: number of items in the cart (plural). */
					'itemsMany'  => __( '%d artículos', 'sercon-agro' ),
					'taxInTotal' => wc_tax_enabled() && 'incl' === get_option( 'woocommerce_tax_display_cart' ),
				)
			) . ';',
			'before'
		);
	}

	if ( wp_script_is( 'sercon-agro-navigation', 'enqueued' ) ) {
		wp_add_inline_script(
			'sercon-agro-navigation',
			'window.serconAgroI18n=' . wp_json_encode(
				array(
					'openSubmenu'  => __( 'Mostrar submenú', 'sercon-agro' ),
					'closeSubmenu' => __( 'Ocultar submenú', 'sercon-agro' ),
				)
			) . ';',
			'before'
		);
	}

	if ( wp_script_is( 'sercon-agro-shop', 'enqueued' ) ) {
		wp_add_inline_script(
			'sercon-agro-shop',
			'window.serconAgroShop=' . wp_json_encode(
				array(
					'decrease' => __( 'Disminuir cantidad', 'sercon-agro' ),
					'increase' => __( 'Aumentar cantidad', 'sercon-agro' ),
				)
			) . ';',
			'before'
		);
	}

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'sercon_agro_enqueue_assets', 20 );

/**
 * Variables CSS generadas a partir del Personalizador (solo las que difieren
 * de los valores por defecto, para no repetir CSS innecesario).
 *
 * @since 1.0.0
 * @return string
 */
function sercon_agro_inline_custom_properties() {
	$defaults = sercon_agro_defaults();
	$map      = array(
		'color_primary'    => '--sa-color-primary',
		'color_accent'     => '--sa-color-accent',
		'color_text'       => '--sa-color-text',
		'color_background' => '--sa-color-background',
		'color_surface'    => '--sa-color-surface',
	);
	$vars     = array();
	foreach ( $map as $key => $property ) {
		$value = sanitize_hex_color( (string) sercon_agro_option( $key ) );
		if ( $value && strtolower( $value ) !== strtolower( $defaults[ $key ] ) ) {
			$vars[] = $property . ':' . $value;
		}
	}

	$width = absint( sercon_agro_option( 'container_width' ) );
	if ( $width && $width !== (int) $defaults['container_width'] ) {
		$vars[] = '--sa-container:' . min( 1920, max( 960, $width ) ) . 'px';
	}

	if ( 'system' === sercon_agro_option( 'font_family' ) ) {
		$vars[] = '--sa-font:var(--sa-font-system)';
	}

	foreach ( array(
		'catalog_columns' => '--sa-cols',
		'catalog_columns_tablet' => '--sa-cols-md',
		'catalog_columns_mobile' => '--sa-cols-sm',
	) as $key => $property ) {
		$value = absint( sercon_agro_option( $key ) );
		if ( $value && $value !== (int) $defaults[ $key ] ) {
			$vars[] = $property . ':' . min( 6, max( 1, $value ) );
		}
	}

	return $vars ? ':root{' . implode( ';', $vars ) . '}' : '';
}

/**
 * Precarga la fuente local Manrope (recurso LCP de texto) cuando está activa.
 *
 * @since 1.0.0
 */
function sercon_agro_preload_font() {
	if ( 'manrope' !== sercon_agro_option( 'font_family' ) ) {
		return;
	}
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( SERCON_AGRO_URI . '/assets/fonts/manrope/manrope-latin-variable.woff2' )
	);
}
add_action( 'wp_head', 'sercon_agro_preload_font', 1 );

/**
 * Elimina el script y estilos de emojis (peticiones y CSS innecesarios).
 * No afecta a la visualización de emojis nativos del sistema.
 *
 * @since 1.0.0
 */
function sercon_agro_disable_emojis() {
	if ( ! apply_filters( 'sercon_agro_disable_emojis', true ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'sercon_agro_disable_emojis' );

/**
 * Prioridad de carga alta para la primera imagen del banner principal (LCP).
 *
 * @since 1.0.0
 * @param int    $image_id ID del adjunto.
 * @param string $size Tamaño.
 * @param bool   $priority Si es la imagen prioritaria (LCP).
 * @param string $alt Texto alternativo (null usa el del adjunto).
 * @return string
 */
function sercon_agro_image( $image_id, $size, $priority = false, $alt = null ) {
	$attr = array(
		'loading'  => $priority ? 'eager' : 'lazy',
		'decoding' => $priority ? 'sync' : 'async',
	);
	if ( $priority ) {
		$attr['fetchpriority'] = 'high';
	}
	if ( null !== $alt ) {
		$attr['alt'] = $alt;
	}
	return wp_get_attachment_image( absint( $image_id ), $size, false, $attr );
}
