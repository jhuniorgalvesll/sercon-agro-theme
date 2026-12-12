<?php
/**
 * Accesibilidad (objetivo WCAG 2.2 AA).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enlace para saltar al contenido, justo tras <body>.
 *
 * @since 1.0.0
 */
function sercon_agro_skip_link() {
	echo '<a class="sa-skip-link screen-reader-text" href="#sa-main">' . esc_html__( 'Saltar al contenido', 'sercon-agro' ) . '</a>';
}
add_action( 'wp_body_open', 'sercon_agro_skip_link', 5 );

/**
 * Añade un botón accesible (disclosure) a los elementos de menú con submenú.
 * Sin JavaScript los submenús siguen abriéndose con :hover y :focus-within.
 *
 * @since 1.0.0
 * @param string   $item_output HTML del elemento.
 * @param WP_Post  $item        Elemento.
 * @param int      $depth       Profundidad.
 * @param stdClass $args        Argumentos de wp_nav_menu().
 * @return string
 */
function sercon_agro_submenu_toggle( $item_output, $item, $depth, $args ) {
	$locations = apply_filters( 'sercon_agro_submenu_toggle_locations', array( 'primary', 'departments', 'header_secondary' ) );
	if ( empty( $args->theme_location ) || ! in_array( $args->theme_location, $locations, true ) ) {
		return $item_output;
	}
	if ( ! in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
		return $item_output;
	}
	$button = sprintf(
		'<button type="button" class="sa-submenu-toggle" aria-expanded="false" aria-label="%1$s">%2$s</button>',
		/* translators: %s: menu item title. */
		esc_attr( sprintf( __( 'Mostrar submenú de %s', 'sercon-agro' ), wp_strip_all_tags( $item->title ) ) ),
		sercon_agro_icon( 'chevron', 16 )
	);
	return $item_output . $button;
}
add_filter( 'walker_nav_menu_start_el', 'sercon_agro_submenu_toggle', 10, 4 );

/**
 * Atributo aria-label en la paginación de entradas.
 *
 * @since 1.0.0
 * @param string $template Plantilla.
 * @return string
 */
function sercon_agro_navigation_markup( $template ) {
	return str_replace( '<nav class="navigation %1$s"', '<nav class="navigation sa-pagination %1$s"', $template );
}
add_filter( 'navigation_markup_template', 'sercon_agro_navigation_markup' );
