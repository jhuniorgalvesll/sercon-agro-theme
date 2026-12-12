<?php
/**
 * Comprobaciones de dependencias y compatibilidad general.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Aviso informativo en Apariencia → Temas si WooCommerce no está activo.
 * No bloquea nada: el tema funciona como sitio de contenidos sin WooCommerce.
 *
 * @since 1.0.0
 */
function sercon_agro_dependency_notice() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'themes' !== $screen->id || ! current_user_can( 'install_plugins' ) ) {
		return;
	}
	if ( ! sercon_agro_is_woocommerce_active() ) {
		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html__( 'SERCON Agro Theme está diseñado para WooCommerce. Instala y activa WooCommerce para habilitar la tienda; mientras tanto el tema funciona como sitio de contenidos.', 'sercon-agro' )
		);
	}
	if ( ! defined( 'SERCON_UM_VERSION' ) ) {
		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html__( 'Para recibir actualizaciones del tema desde GitHub, instala el plugin SERCON Update Manager (ver docs/update-system.md).', 'sercon-agro' )
		);
	}
}
add_action( 'admin_notices', 'sercon_agro_dependency_notice' );

/**
 * El tema no modifica roles, opciones globales ni el contenido al activarse.
 * Solo se limpia la caché propia de categorías.
 *
 * @since 1.0.0
 */
add_action( 'after_switch_theme', 'sercon_agro_flush_category_cache' );
