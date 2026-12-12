<?php
/**
 * Integración con el editor de bloques (Gutenberg).
 * La paleta, tipografía, espaciados y botones están en theme.json.
 * Los patrones sin dependencias viven en /patterns (registro automático).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categoría de patrones y estilos de bloque.
 *
 * @since 1.0.0
 */
function sercon_agro_register_block_extras() {
	register_block_pattern_category(
		'sercon-agro',
		array(
			'label'       => __( 'SERCON Agro', 'sercon-agro' ),
			'description' => __( 'Secciones comerciales y técnicas de SERCON Agro.', 'sercon-agro' ),
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'  => 'sa-card',
			'label' => __( 'Tarjeta', 'sercon-agro' ),
		)
	);
	register_block_style(
		'core/table',
		array(
			'name'  => 'sa-technical',
			'label' => __( 'Tabla técnica', 'sercon-agro' ),
		)
	);
	register_block_style(
		'core/details',
		array(
			'name'  => 'sa-faq',
			'label' => __( 'Pregunta frecuente', 'sercon-agro' ),
		)
	);

	if ( sercon_agro_is_woocommerce_active() ) {
		sercon_agro_register_commerce_patterns();
	}
}
add_action( 'init', 'sercon_agro_register_block_extras' );

/**
 * Patrones comerciales: solo se registran si WooCommerce está activo,
 * porque usan sus shortcodes. Muestran productos reales del catálogo.
 *
 * @since 1.0.0
 */
function sercon_agro_register_commerce_patterns() {
	$sections = array(
		'products-sale'     => array( __( 'Productos en oferta', 'sercon-agro' ), '[products limit="8" columns="4" on_sale="true" orderby="popularity"]' ),
		'products-featured' => array( __( 'Productos destacados', 'sercon-agro' ), '[products limit="8" columns="4" visibility="featured"]' ),
		'products-new'      => array( __( 'Productos nuevos', 'sercon-agro' ), '[products limit="8" columns="4" orderby="date" order="DESC"]' ),
		'product-cats'      => array( __( 'Categorías de productos', 'sercon-agro' ), '[product_categories number="8" columns="4" parent="0" hide_empty="1"]' ),
	);
	foreach ( $sections as $slug => $section ) {
		register_block_pattern(
			'sercon-agro/' . $slug,
			array(
				'title'      => $section[0],
				'categories' => array( 'sercon-agro' ),
				'content'    => '<!-- wp:group {"align":"wide","layout":{"type":"constrained","contentSize":"100%"}} --><div class="wp-block-group alignwide"><!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $section[0] ) . '</h2><!-- /wp:heading --><!-- wp:shortcode -->' . $section[1] . '<!-- /wp:shortcode --></div><!-- /wp:group -->',
			)
		);
	}
}
