<?php
/**
 * Template Name: Landing (header y footer mínimos)
 * Template Post Type: page
 *
 * Para campañas: muestra solo el logotipo y un footer legal mínimo, sin
 * menús, para centrar la atención en el contenido de la página.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header( 'landing' );

while ( have_posts() ) {
	the_post();
	echo '<article id="post-' . esc_attr( get_the_ID() ) . '" class="' . esc_attr( implode( ' ', get_post_class( 'sa-full-width entry-content' ) ) ) . '">';
	the_content();
	echo '</article>';
}

get_footer( 'landing' );
