<?php
/**
 * Compatibilidad con Elementor y Elementor Pro (Theme Builder).
 *
 * Se usan únicamente APIs públicas documentadas:
 * - Acción elementor/theme/register_locations.
 * - Método register_all_core_location() del gestor de ubicaciones.
 * - Función elementor_theme_do_location() (la define Elementor Pro).
 *
 * Si Elementor Pro tiene una plantilla asignada a la ubicación, se respeta;
 * si no, se usa la plantilla nativa del tema. Sin Elementor no se carga nada.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registra las ubicaciones del núcleo (header, footer, single, archive).
 *
 * @since 1.0.0
 * @param object $elementor_theme_manager Gestor de ubicaciones de Elementor Pro.
 */
function sercon_agro_elementor_locations( $elementor_theme_manager ) {
	if ( is_object( $elementor_theme_manager ) && method_exists( $elementor_theme_manager, 'register_all_core_location' ) ) {
		$elementor_theme_manager->register_all_core_location();
	}
}
add_action( 'elementor/theme/register_locations', 'sercon_agro_elementor_locations' );

/**
 * Intenta renderizar una ubicación de Elementor Pro.
 *
 * @since 1.0.0
 * @param string $location header|footer|single|archive.
 * @return bool true si Elementor renderizó la ubicación (el tema no debe imprimir la suya).
 */
function sercon_agro_elementor_location( $location ) {
	if ( ! function_exists( 'elementor_theme_do_location' ) ) {
		return false;
	}
	return (bool) elementor_theme_do_location( $location );
}

/**
 * ¿La entrada actual está construida con Elementor?
 *
 * @since 1.0.0
 * @param int|null $post_id ID.
 * @return bool
 */
function sercon_agro_is_built_with_elementor( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( ! $post_id || ! did_action( 'elementor/loaded' ) ) {
		return false;
	}
	return 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true );
}
