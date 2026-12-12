<?php
/**
 * Template Name: Ancho completo
 * Template Post Type: page, post
 *
 * Contenido a todo el ancho, sin título ni contenedor (ideal para páginas
 * construidas con bloques o Elementor). Conserva header y footer.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! sercon_agro_elementor_location( 'single' ) ) {
	while ( have_posts() ) {
		the_post();
		echo '<article id="post-' . esc_attr( get_the_ID() ) . '" class="' . esc_attr( implode( ' ', get_post_class( 'sa-full-width entry-content' ) ) ) . '">';
		the_content();
		echo '</article>';
	}
}

get_footer();
