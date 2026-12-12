<?php
/**
 * Compatibilidad SEO.
 *
 * El tema NO genera meta tags, canonical, Open Graph, robots ni datos
 * estructurados: esa responsabilidad es del plugin SEO activo y de
 * WooCommerce. Aquí solo se delega la visualización de las migas de pan al
 * plugin SEO cuando las tiene activas, para no duplicarlas.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin SEO activo (o cadena vacía).
 *
 * @since 1.0.0
 * @return string yoast|rankmath|seopress|aioseo|''
 */
function sercon_agro_seo_plugin() {
	if ( defined( 'WPSEO_VERSION' ) ) {
		return 'yoast';
	}
	if ( defined( 'RANK_MATH_VERSION' ) ) {
		return 'rankmath';
	}
	if ( defined( 'SEOPRESS_VERSION' ) ) {
		return 'seopress';
	}
	if ( defined( 'AIOSEO_VERSION' ) ) {
		return 'aioseo';
	}
	return '';
}

/**
 * HTML de migas de pan del plugin SEO, si las tiene activadas.
 *
 * @since 1.0.0
 * @return string
 */
function sercon_agro_seo_breadcrumbs_html() {
	$html = '';
	switch ( sercon_agro_seo_plugin() ) {
		case 'yoast':
			$options = get_option( 'wpseo_titles' );
			if ( function_exists( 'yoast_breadcrumb' ) && ( ! is_array( $options ) || ! empty( $options['breadcrumbs-enable'] ) ) ) {
				$html = (string) yoast_breadcrumb( '', '', false );
			}
			break;
		case 'rankmath':
			if ( function_exists( 'rank_math_get_breadcrumbs' ) ) {
				$html = (string) rank_math_get_breadcrumbs();
			}
			break;
		case 'seopress':
			if ( function_exists( 'seopress_display_breadcrumbs' ) ) {
				ob_start();
				seopress_display_breadcrumbs();
				$html = (string) ob_get_clean();
			}
			break;
		case 'aioseo':
			if ( function_exists( 'aioseo_breadcrumbs' ) ) {
				ob_start();
				aioseo_breadcrumbs();
				$html = (string) ob_get_clean();
			}
			break;
	}
	return trim( $html );
}

/**
 * Imprime las migas de pan con la mejor fuente disponible:
 * 1) plugin SEO, 2) WooCommerce (en páginas de tienda), 3) ninguna.
 *
 * El tema no crea marcado Schema propio para las migas: el plugin SEO o
 * WooCommerce generan el BreadcrumbList cuando corresponde.
 *
 * @since 1.0.0
 */
function sercon_agro_breadcrumbs() {
	$html = sercon_agro_seo_breadcrumbs_html();

	if ( '' === $html && sercon_agro_is_woocommerce_active() && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) && function_exists( 'woocommerce_breadcrumb' ) ) {
		ob_start();
		woocommerce_breadcrumb(
			array(
				'delimiter'   => '<span class="sa-breadcrumb__sep" aria-hidden="true">/</span>',
				'wrap_before' => '<ol class="sa-breadcrumb__list">',
				'wrap_after'  => '</ol>',
				'before'      => '<li>',
				'after'       => '</li>',
			)
		);
		$html = (string) ob_get_clean();
	}

	/**
	 * Filtra el HTML de las migas de pan (devuelve '' para ocultarlas).
	 *
	 * @since 1.0.0
	 * @param string $html HTML.
	 */
	$html = apply_filters( 'sercon_agro_breadcrumb_html', $html );

	if ( '' !== trim( (string) $html ) ) {
		echo '<nav class="sa-breadcrumb" aria-label="' . esc_attr__( 'Migas de pan', 'sercon-agro' ) . '">' . wp_kses_post( $html ) . '</nav>';
	}
}

/**
 * Título principal (H1) de las vistas de archivo, sin prefijos "Categoría:".
 *
 * @since 1.0.0
 * @param string $title Título.
 * @return string
 */
function sercon_agro_archive_title( $title ) {
	if ( is_category() || is_tag() || is_tax() ) {
		return single_term_title( '', false );
	}
	if ( is_post_type_archive() ) {
		return post_type_archive_title( '', false );
	}
	if ( is_author() ) {
		return get_the_author();
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'sercon_agro_archive_title' );
