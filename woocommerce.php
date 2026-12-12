<?php
/**
 * Plantilla de integración de WooCommerce (tienda, categorías, etiquetas,
 * marcas, búsqueda de productos y ficha de producto).
 *
 * Motivo: permite delegar en Elementor Pro (ubicaciones single/archive) y,
 * si no hay plantilla asignada, reproduce fielmente la estructura y TODOS los
 * hooks de las plantillas originales de WooCommerce:
 * - templates/archive-product.php (WooCommerce 8.6.0)
 * - templates/single-product.php (WooCommerce 1.6.4)
 * Revisar tras cada actualización mayor de WooCommerce (docs/compatibility.md).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hooks oficiales de WooCommerce, reproducidos de sus plantillas.

get_header( 'shop' );

if ( is_singular( 'product' ) ) {

	if ( ! sercon_agro_elementor_location( 'single' ) ) {
		/** Hook: woocommerce_before_main_content. */
		do_action( 'woocommerce_before_main_content' );

		while ( have_posts() ) {
			the_post();
			wc_get_template_part( 'content', 'single-product' );
		}

		/** Hook: woocommerce_after_main_content. */
		do_action( 'woocommerce_after_main_content' );

		/** Hook: woocommerce_sidebar. */
		do_action( 'woocommerce_sidebar' );
	}
} elseif ( ! sercon_agro_elementor_location( 'archive' ) ) {

	/** Hook: woocommerce_before_main_content. */
	do_action( 'woocommerce_before_main_content' );

	/**
	 * Hook: woocommerce_shop_loop_header.
	 *
	 * @hooked woocommerce_product_taxonomy_archive_header - 10
	 */
	do_action( 'woocommerce_shop_loop_header' );

	if ( woocommerce_product_loop() ) {

		/**
		 * Hook: woocommerce_before_shop_loop.
		 *
		 * @hooked woocommerce_output_all_notices - 10
		 * @hooked woocommerce_result_count - 20
		 * @hooked woocommerce_catalog_ordering - 30
		 */
		do_action( 'woocommerce_before_shop_loop' );

		woocommerce_product_loop_start();

		if ( wc_get_loop_prop( 'total' ) ) {
			while ( have_posts() ) {
				the_post();

				/** Hook: woocommerce_shop_loop. */
				do_action( 'woocommerce_shop_loop' );

				wc_get_template_part( 'content', 'product' );
			}
		}

		woocommerce_product_loop_end();

		/**
		 * Hook: woocommerce_after_shop_loop.
		 *
		 * @hooked woocommerce_pagination - 10
		 */
		do_action( 'woocommerce_after_shop_loop' );
	} else {
		/**
		 * Hook: woocommerce_no_products_found.
		 *
		 * @hooked wc_no_products_found - 10
		 */
		do_action( 'woocommerce_no_products_found' );
	}

	/** Hook: woocommerce_after_main_content. */
	do_action( 'woocommerce_after_main_content' );

	/** Hook: woocommerce_sidebar. */
	do_action( 'woocommerce_sidebar' );
}

get_footer( 'shop' );
