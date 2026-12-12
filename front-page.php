<?php
/**
 * Portada.
 *
 * - Si la portada es una página estática con contenido (Gutenberg o
 *   Elementor), se muestra ese contenido; las secciones automáticas solo se
 *   añaden si se activa la opción correspondiente del Personalizador.
 * - Si la portada muestra las últimas entradas o la página está vacía, se
 *   muestran las secciones automáticas (acción sercon_agro_home_sections),
 *   construidas solo con datos reales de WooCommerce y del Personalizador.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

$sercon_agro_has_page = is_page() && '' !== trim( (string) get_post_field( 'post_content', get_queried_object_id() ) );

if ( $sercon_agro_has_page ) {
	while ( have_posts() ) {
		the_post();
		echo '<div class="sa-front-content entry-content">';
		the_content();
		echo '</div>';
	}
}

if ( ! $sercon_agro_has_page || sercon_agro_option( 'home_with_page_content' ) ) {
	echo '<div class="sa-home">';
	/**
	 * Secciones de la portada dinámica (ver sercon_agro_home_sections_config).
	 *
	 * @since 1.0.0
	 */
	do_action( 'sercon_agro_home_sections' );
	echo '</div>';
}

get_footer();
