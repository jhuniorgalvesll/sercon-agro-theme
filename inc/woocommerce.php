<?php
/**
 * Integración con WooCommerce mediante hooks y filtros oficiales.
 *
 * - No se accede a tablas de pedidos (compatible con HPOS).
 * - No se crean sistemas paralelos de productos, carrito ni pagos.
 * - Única plantilla propia: woocommerce.php (ver docs/compatibility.md,
 *   "Inventario de plantillas sobrescritas").
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Soportes de WooCommerce.
 *
 * @since 1.0.0
 */
function sercon_agro_woocommerce_setup() {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 480,
			'single_image_width'    => 800,
			'product_grid'          => array(
				'default_rows'    => 6,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 1,
				'max_columns'     => 6,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'sercon_agro_woocommerce_setup' );

/**
 * Carga los estilos de WooCommerce solo en contextos comerciales
 * (filtro oficial woocommerce_enqueue_styles). No toca sus scripts.
 *
 * @since 1.0.0
 * @param array $styles Estilos.
 * @return array
 */
function sercon_agro_woocommerce_styles( $styles ) {
	return sercon_agro_is_commerce_context() ? $styles : array();
}
add_filter( 'woocommerce_enqueue_styles', 'sercon_agro_woocommerce_styles' );

/*
 * -------------------------------------------------------------------------
 * Estructura (wrappers) mediante hooks
 * -------------------------------------------------------------------------
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * ¿Se muestra la barra de filtros en esta vista?
 *
 * @since 1.0.0
 * @return bool
 */
function sercon_agro_show_shop_sidebar() {
	$show = ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) && is_active_sidebar( 'sidebar-shop' );
	/**
	 * Filtra si se muestra la barra lateral de filtros del catálogo.
	 *
	 * @since 1.0.0
	 * @param bool $show Mostrar.
	 */
	return (bool) apply_filters( 'sercon_agro_show_shop_sidebar', $show );
}

/**
 * Apertura del contenedor de la tienda.
 *
 * @since 1.0.0
 */
function sercon_agro_wc_wrapper_start() {
	$classes = sercon_agro_show_shop_sidebar() ? 'sa-shop sa-shop--with-sidebar' : 'sa-shop';
	echo '<div class="sa-container ' . esc_attr( $classes ) . '"><div class="sa-shop__main">';
	/** Inicio del catálogo / ficha. @since 1.0.0 */
	do_action( 'sercon_agro_catalog_start' );
}
add_action( 'woocommerce_before_main_content', 'sercon_agro_wc_wrapper_start', 10 );

/**
 * Cierre del contenedor + barra de filtros (panel lateral en móviles).
 *
 * @since 1.0.0
 */
function sercon_agro_wc_wrapper_end() {
	/** Fin del catálogo / ficha. @since 1.0.0 */
	do_action( 'sercon_agro_catalog_end' );
	echo '</div>';
	if ( sercon_agro_show_shop_sidebar() ) {
		sercon_agro_part( 'ecommerce/shop-sidebar' );
	}
	echo '</div>';
}
add_action( 'woocommerce_after_main_content', 'sercon_agro_wc_wrapper_end', 10 );

/**
 * Botón "Filtrar" (solo visible en móviles) junto al ordenamiento.
 *
 * @since 1.0.0
 */
function sercon_agro_filter_button() {
	if ( ! sercon_agro_show_shop_sidebar() ) {
		return;
	}
	printf(
		'<button type="button" class="sa-button sa-button--outline sa-filter-toggle" aria-controls="sa-shop-filters" aria-expanded="false">%1$s<span>%2$s</span></button>',
		sercon_agro_icon( 'filter', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG saneado.
		esc_html__( 'Filtrar', 'sercon-agro' )
	);
}
add_action( 'woocommerce_before_shop_loop', 'sercon_agro_filter_button', 25 );

/*
 * -------------------------------------------------------------------------
 * Catálogo
 * -------------------------------------------------------------------------
 */

add_filter(
	'loop_shop_columns',
	static function () {
		return min( 6, max( 1, absint( sercon_agro_option( 'catalog_columns' ) ) ) );
	}
);

add_filter(
	'loop_shop_per_page',
	static function () {
		return min( 96, max( 4, absint( sercon_agro_option( 'catalog_per_page' ) ) ) );
	},
	20
);

/**
 * Productos relacionados, ventas dirigidas y cruzadas: 4 por fila.
 */
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);
add_filter(
	'woocommerce_upsell_display_args',
	static function ( $args ) {
		$args['columns'] = 4;
		return $args;
	}
);
add_filter(
	'woocommerce_cross_sells_columns',
	static function () {
		return 4;
	}
);

/**
 * Etiqueta de oferta con porcentaje real calculado desde los precios.
 *
 * @since 1.0.0
 * @param string     $html    HTML original.
 * @param WP_Post    $post    Entrada.
 * @param WC_Product $product Producto.
 * @return string
 */
function sercon_agro_sale_flash( $html, $post, $product ) {
	if ( ! $product instanceof WC_Product ) {
		return $html;
	}
	$percent = 0;
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices();
		foreach ( $prices['regular_price'] as $id => $regular ) {
			$sale = isset( $prices['sale_price'][ $id ] ) ? $prices['sale_price'][ $id ] : $regular;
			if ( (float) $regular > 0 && (float) $sale < (float) $regular ) {
				$percent = max( $percent, ( (float) $regular - (float) $sale ) / (float) $regular * 100 );
			}
		}
	} elseif ( $product->is_on_sale() && (float) $product->get_regular_price() > 0 ) {
		$percent = ( (float) $product->get_regular_price() - (float) $product->get_sale_price() ) / (float) $product->get_regular_price() * 100;
	}

	$label = __( 'Oferta', 'sercon-agro' );
	if ( $percent >= 1 ) {
		/* translators: %d: discount percentage. */
		$label = sprintf( __( '-%d%%', 'sercon-agro' ), (int) floor( $percent ) );
	}

	return '<span class="onsale sa-badge sa-badge--sale"><span class="screen-reader-text">' . esc_html__( 'En oferta:', 'sercon-agro' ) . ' </span>' . esc_html( $label ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'sercon_agro_sale_flash', 10, 3 );

/**
 * Etiqueta "Agotado" (texto, no solo color) en la tarjeta.
 *
 * @since 1.0.0
 */
function sercon_agro_loop_stock_badge() {
	global $product;
	if ( $product instanceof WC_Product && ! $product->is_in_stock() ) {
		echo '<span class="sa-badge sa-badge--out">' . esc_html__( 'Agotado', 'sercon-agro' ) . '</span>';
	}
}
add_action( 'woocommerce_before_shop_loop_item_title', 'sercon_agro_loop_stock_badge', 11 );

/**
 * Si el producto no tiene "Imagen del producto" pero sí imágenes en la galería,
 * las tarjetas del catálogo, el carrito y el minicarrito muestran la primera
 * imagen de la galería en lugar del marcador de posición (WooCommerce ya lo
 * hace en la ficha del producto). Solo afecta a la presentación: no cambia la
 * imagen principal guardada en el producto (la que leen Google Merchant
 * Center y los plugins SEO). Desactivable con el filtro
 * `sercon_agro_gallery_image_fallback`.
 *
 * @since 1.0.1
 * @param string     $image       HTML de la imagen.
 * @param WC_Product $product     Producto.
 * @param string     $size        Tamaño.
 * @param array      $attr        Atributos.
 * @return string
 */
function sercon_agro_gallery_image_fallback( $image, $product, $size = 'woocommerce_thumbnail', $attr = array() ) {
	if ( ! $product instanceof WC_Product || $product->get_image_id() || ! apply_filters( 'sercon_agro_gallery_image_fallback', true, $product ) ) {
		return $image;
	}
	$source = $product;
	if ( ! $source->get_gallery_image_ids() && $product->get_parent_id() ) {
		$parent = wc_get_product( $product->get_parent_id() );
		if ( $parent && ! $parent->get_image_id() ) {
			$source = $parent;
		}
	}
	$gallery = $source->get_gallery_image_ids();
	if ( empty( $gallery ) ) {
		return $image;
	}
	$image_id = absint( reset( $gallery ) );
	$alt      = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
	$attr     = wp_parse_args( (array) $attr, array( 'alt' => $alt ? $alt : $product->get_name() ) );
	$html     = wp_get_attachment_image( $image_id, $size, false, $attr );
	return $html ? $html : $image;
}
add_filter( 'woocommerce_product_get_image', 'sercon_agro_gallery_image_fallback', 10, 4 );

/**
 * Categoría principal sobre el título de la tarjeta.
 *
 * @since 1.0.0
 */
function sercon_agro_loop_category() {
	if ( ! sercon_agro_option( 'card_show_category' ) ) {
		return;
	}
	$terms = get_the_terms( get_the_ID(), 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$term = reset( $terms );
		echo '<span class="sa-card__category">' . esc_html( $term->name ) . '</span>';
	}
}
add_action( 'woocommerce_shop_loop_item_title', 'sercon_agro_loop_category', 5 );

/*
 * -------------------------------------------------------------------------
 * Ficha de producto
 * -------------------------------------------------------------------------
 */

/**
 * Datos técnicos leídos de metadatos guardados por plugins o ACF.
 * El tema no crea estos campos ni guarda información: solo la muestra.
 *
 * Claves por defecto (filtrables):
 * - _sercon_registro: número de registro agrícola (p. ej. SENASA).
 * - _sercon_ficha_tecnica: ID de adjunto o URL de la ficha técnica.
 * - _sercon_hoja_seguridad: ID de adjunto o URL de la hoja de seguridad.
 *
 * @since 1.0.0
 * @param WC_Product $product Producto.
 * @return array{registro:string,documents:array<int,array{label:string,url:string}>}
 */
function sercon_agro_product_technical_data( $product ) {
	$keys = apply_filters(
		'sercon_agro_product_meta_keys',
		array(
			'registro'       => '_sercon_registro',
			'ficha_tecnica'  => '_sercon_ficha_tecnica',
			'hoja_seguridad' => '_sercon_hoja_seguridad',
		)
	);

	$resolve = static function ( $value ) {
		if ( is_numeric( $value ) && (int) $value > 0 ) {
			$url = wp_get_attachment_url( (int) $value );
			return $url ? $url : '';
		}
		return is_string( $value ) ? esc_url_raw( $value ) : '';
	};

	$documents = array();
	$ficha     = $resolve( $product->get_meta( $keys['ficha_tecnica'] ) );
	$hoja      = $resolve( $product->get_meta( $keys['hoja_seguridad'] ) );
	if ( $ficha ) {
		$documents[] = array(
			'label' => __( 'Ficha técnica', 'sercon-agro' ),
			'url'   => $ficha,
		);
	}
	if ( $hoja ) {
		$documents[] = array(
			'label' => __( 'Hoja de datos de seguridad', 'sercon-agro' ),
			'url'   => $hoja,
		);
	}

	$data = array(
		'registro'  => sanitize_text_field( (string) $product->get_meta( $keys['registro'] ) ),
		'documents' => $documents,
	);

	/**
	 * Filtra los datos técnicos mostrados en la pestaña "Documentos técnicos".
	 * Pensado para SERCON Agro Core / SERCON Technical Center.
	 *
	 * @since 1.0.0
	 * @param array      $data    Datos.
	 * @param WC_Product $product Producto.
	 */
	return apply_filters( 'sercon_agro_product_technical_data', $data, $product );
}

/**
 * Pestañas de producto: renombra "Información adicional" a
 * "Información técnica" y añade "Documentos técnicos" solo si hay datos.
 *
 * @since 1.0.0
 * @param array $tabs Pestañas.
 * @return array
 */
function sercon_agro_product_tabs( $tabs ) {
	global $product;
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['title'] = __( 'Información técnica', 'sercon-agro' );
	}
	if ( $product instanceof WC_Product ) {
		$data = sercon_agro_product_technical_data( $product );
		if ( $data['registro'] || $data['documents'] ) {
			$tabs['sercon_documents'] = array(
				'title'    => __( 'Documentos técnicos', 'sercon-agro' ),
				'priority' => 25,
				'callback' => 'sercon_agro_product_documents_tab',
			);
		}
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'sercon_agro_product_tabs', 20 );

/**
 * Contenido de la pestaña "Documentos técnicos".
 *
 * @since 1.0.0
 */
function sercon_agro_product_documents_tab() {
	global $product;
	sercon_agro_part( 'ecommerce/product-documents', array( 'data' => sercon_agro_product_technical_data( $product ) ) );
}

/**
 * Título H2 de la pestaña "Información técnica" coherente con el nombre.
 */
add_filter(
	'woocommerce_product_additional_information_heading',
	static function () {
		return __( 'Información técnica', 'sercon-agro' );
	}
);

/*
 * -------------------------------------------------------------------------
 * Carrito
 * -------------------------------------------------------------------------
 */

/**
 * Contador del header incluido en los fragmentos AJAX del carrito clásico.
 *
 * @since 1.0.0
 * @param array $fragments Fragmentos.
 * @return array
 */
function sercon_agro_cart_fragment( $fragments ) {
	$count                              = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	$fragments['span.sa-cart-count']   = '<span class="sa-cart-count" data-count="' . esc_attr( $count ) . '" aria-hidden="true">' . esc_html( $count ) . '</span>';
	$fragments['span.sa-cart-summary'] = sercon_agro_cart_summary_html();
	return $fragments;
}

/**
 * Resumen del carrito para el header: "Carrito" y "N artículos · S/ total".
 * El total es el subtotal de productos, tal como lo muestra WooCommerce
 * (con o sin IGV según *Ajustes → Impuestos*).
 *
 * @since 1.2.0
 * @return string HTML escapado.
 */
function sercon_agro_cart_summary_html() {
	$cart  = function_exists( 'WC' ) ? WC()->cart : null;
	$count = $cart ? (int) $cart->get_cart_contents_count() : 0;
	$total = $cart ? $cart->get_cart_subtotal() : wc_price( 0 );

	return '<span class="sa-cart-summary">'
		. '<span class="sa-cart-summary__label">' . esc_html__( 'Carrito', 'sercon-agro' ) . '</span> '
		. '<span class="sa-cart-summary__value">'
		/* translators: %d: number of items in the cart. */
		. '<span class="sa-cart-summary__items">' . esc_html( sprintf( _n( '%d artículo', '%d artículos', $count, 'sercon-agro' ), $count ) ) . '</span>'
		. '<span class="sa-cart-summary__sep" aria-hidden="true"> · </span>'
		. '<span class="sa-cart-summary__total">' . wp_kses_post( $total ) . '</span>'
		. '</span></span>';
}
add_filter( 'woocommerce_add_to_cart_fragments', 'sercon_agro_cart_fragment' );

/**
 * Importe mínimo de envío gratuito configurado en la zona de envío que
 * corresponde al carrito (dato real de WooCommerce). 0 si no aplica.
 *
 * @since 1.0.0
 * @return float
 */
function sercon_agro_free_shipping_threshold() {
	if ( ! WC()->cart || ! class_exists( 'WC_Shipping_Zones' ) ) {
		return 0.0;
	}
	$packages = WC()->cart->get_shipping_packages();
	if ( empty( $packages ) ) {
		return 0.0;
	}
	$zone = WC_Shipping_Zones::get_zone_matching_package( reset( $packages ) );
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' === $method->id && in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either' ), true ) ) {
			return (float) $method->get_option( 'min_amount' );
		}
	}
	return 0.0;
}

/**
 * Barra de progreso de envío gratuito en el carrito clásico.
 *
 * @since 1.0.0
 */
function sercon_agro_free_shipping_progress() {
	$threshold = sercon_agro_free_shipping_threshold();
	if ( $threshold <= 0 || ! WC()->cart ) {
		return;
	}
	$total     = (float) WC()->cart->get_displayed_subtotal();
	$remaining = max( 0, $threshold - $total );
	$percent   = min( 100, (int) round( $total / $threshold * 100 ) );
	sercon_agro_part(
		'ecommerce/free-shipping',
		array(
			'remaining' => $remaining,
			'percent'   => $percent,
		)
	);
}
add_action( 'woocommerce_before_cart_table', 'sercon_agro_free_shipping_progress', 5 );

/*
 * -------------------------------------------------------------------------
 * Métodos de pago y envío (footer)
 * -------------------------------------------------------------------------
 */

/**
 * Nombres de los métodos de pago habilitados realmente en WooCommerce.
 *
 * @since 1.0.0
 * @return string[]
 */
function sercon_agro_enabled_payment_methods() {
	$names = array();
	if ( WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( 'yes' === $gateway->enabled ) {
				$names[] = wp_strip_all_tags( $gateway->get_title() );
			}
		}
	}
	return array_values( array_unique( array_filter( apply_filters( 'sercon_agro_payment_methods', $names ) ) ) );
}

/**
 * Nombres de los métodos de envío habilitados en las zonas configuradas.
 *
 * @since 1.0.0
 * @return string[]
 */
function sercon_agro_enabled_shipping_methods() {
	$names = get_transient( 'sercon_agro_shipping_names' );
	if ( ! is_array( $names ) ) {
		$names = array();
		if ( class_exists( 'WC_Shipping_Zones' ) ) {
			foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
				foreach ( $zone['shipping_methods'] as $method ) {
					if ( 'yes' === $method->enabled ) {
						$names[] = wp_strip_all_tags( $method->get_title() );
					}
				}
			}
		}
		$names = array_values( array_unique( $names ) );
		set_transient( 'sercon_agro_shipping_names', $names, HOUR_IN_SECONDS );
	}
	return array_values( array_filter( apply_filters( 'sercon_agro_shipping_methods', $names ) ) );
}
add_action(
	'woocommerce_update_options_shipping',
	static function () {
		delete_transient( 'sercon_agro_shipping_names' );
	}
);
add_action(
	'woocommerce_shipping_zone_method_status_toggled',
	static function () {
		delete_transient( 'sercon_agro_shipping_names' );
	}
);

/*
 * -------------------------------------------------------------------------
 * Búsqueda
 * -------------------------------------------------------------------------
 */

/**
 * Plantilla de resultados de WooCommerce para búsquedas de productos.
 * (WooCommerce ya lo hace cuando post_type=product; aquí se garantiza que
 * el filtro por categoría del buscador funcione con el slug recibido.)
 *
 * @since 1.0.0
 * @param WP_Query $query Consulta.
 */
function sercon_agro_product_search_category( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Búsqueda pública de solo lectura.
	$cat = isset( $_GET['sa_cat'] ) ? sanitize_title( wp_unslash( $_GET['sa_cat'] ) ) : '';
	if ( '' !== $cat && term_exists( $cat, 'product_cat' ) ) {
		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => $cat,
		);
		$query->set( 'tax_query', $tax_query );
	}
}
add_action( 'pre_get_posts', 'sercon_agro_product_search_category' );
