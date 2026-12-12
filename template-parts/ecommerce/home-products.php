<?php
/**
 * Portada: fila de productos reales (destacados, ofertas, nuevos, más vendidos).
 * Usa el shortcode nativo [products] de WooCommerce (con su caché y tarjetas
 * estándar). La sección no se muestra si no hay productos que cumplan el criterio.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( ! sercon_agro_is_woocommerce_active() ) {
	return;
}

$sercon_agro_section = isset( $args['section'] ) ? $args['section'] : 'new';
$sercon_agro_limit   = min( 16, max( 4, absint( sercon_agro_option( 'home_products_limit' ) ) ) );

$sercon_agro_config = array(
	'featured' => array(
		'title' => __( 'Productos destacados', 'sercon-agro' ),
		'atts'  => array( 'visibility' => 'featured' ),
		'check' => array( 'featured' => true ),
	),
	'sale'     => array(
		'title' => __( 'Ofertas', 'sercon-agro' ),
		'atts'  => array(
			'on_sale' => 'true',
			'orderby' => 'popularity',
		),
		'check' => array( 'include' => array_slice( wc_get_product_ids_on_sale(), 0, 200 ) ),
	),
	'new'      => array(
		'title' => __( 'Novedades', 'sercon-agro' ),
		'atts'  => array(
			'orderby' => 'date',
			'order'   => 'DESC',
		),
		'check' => array(),
	),
	'best'     => array(
		'title' => __( 'Más vendidos', 'sercon-agro' ),
		'atts'  => array( 'best_selling' => 'true' ),
		'check' => array(),
	),
);

/**
 * Filtra la configuración de las filas de productos de la portada.
 *
 * @since 1.0.0
 * @param array $config Configuración por sección.
 */
$sercon_agro_config = apply_filters( 'sercon_agro_home_products_config', $sercon_agro_config );

if ( empty( $sercon_agro_config[ $sercon_agro_section ] ) ) {
	return;
}
$sercon_agro_conf = $sercon_agro_config[ $sercon_agro_section ];

// Comprobación ligera (1 ID) para no imprimir secciones vacías.
if ( 'sale' === $sercon_agro_section && empty( $sercon_agro_conf['check']['include'] ) ) {
	return;
}
$sercon_agro_found = wc_get_products(
	array_merge(
		array(
			'limit'      => 1,
			'return'     => 'ids',
			'status'     => 'publish',
			'visibility' => 'catalog',
		),
		$sercon_agro_conf['check']
	)
);
if ( empty( $sercon_agro_found ) ) {
	return;
}

$sercon_agro_atts = array_merge(
	array(
		'limit'   => $sercon_agro_limit,
		'columns' => 4,
	),
	$sercon_agro_conf['atts']
);
$sercon_agro_shortcode = '[products';
foreach ( $sercon_agro_atts as $sercon_agro_key => $sercon_agro_value ) {
	$sercon_agro_shortcode .= ' ' . sanitize_key( $sercon_agro_key ) . '="' . esc_attr( $sercon_agro_value ) . '"';
}
$sercon_agro_shortcode .= ']';

$sercon_agro_more = add_query_arg(
	'sale' === $sercon_agro_section ? array() : array( 'orderby' => 'best' === $sercon_agro_section ? 'popularity' : 'date' ),
	wc_get_page_permalink( 'shop' )
);
?>
<section class="sa-section sa-home-products sa-home-products--<?php echo esc_attr( $sercon_agro_section ); ?>">
	<div class="sa-container">
		<div class="sa-section__header">
			<h2 class="sa-section__title"><?php echo esc_html( $sercon_agro_conf['title'] ); ?></h2>
			<a class="sa-section__more" href="<?php echo esc_url( $sercon_agro_more ); ?>"><?php esc_html_e( 'Ver más', 'sercon-agro' ); ?><span class="screen-reader-text">: <?php echo esc_html( $sercon_agro_conf['title'] ); ?></span></a>
		</div>
		<?php echo do_shortcode( $sercon_agro_shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Salida de WooCommerce. ?>
	</div>
</section>
