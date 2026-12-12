<?php
/**
 * Sistema de componentes y puntos de extensión.
 *
 * Cada zona visual del tema es una acción (do_action). Los componentes por
 * defecto se enganchan aquí con prioridades documentadas, de modo que un
 * plugin puede añadir, sustituir o retirar cualquiera sin editar el tema:
 *
 *     remove_action( 'sercon_agro_header', 'sercon_agro_header_search', 20 );
 *     add_action( 'sercon_agro_header', 'mi_plugin_buscador', 20 );
 *
 * Catálogo completo: docs/hooks-and-filters.md
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/*
 * -------------------------------------------------------------------------
 * Header
 * -------------------------------------------------------------------------
 */

/** Barra superior. @since 1.0.0 */
function sercon_agro_topbar() {
	if ( sercon_agro_option( 'topbar_enabled' ) ) {
		sercon_agro_part( 'header/topbar' );
	}
}
add_action( 'sercon_agro_topbar', 'sercon_agro_topbar', 10 );

/** Logotipo / nombre del sitio. @since 1.0.0 */
function sercon_agro_header_branding() {
	sercon_agro_part( 'header/branding' );
}
add_action( 'sercon_agro_header', 'sercon_agro_header_branding', 10 );

/** Contenedor del buscador (usa la acción sercon_agro_search_form). @since 1.0.0 */
function sercon_agro_header_search() {
	echo '<div class="sa-header__search">';
	/**
	 * Formulario de búsqueda del header.
	 * Por defecto: búsqueda nativa de productos de WooCommerce
	 * (o de entradas si WooCommerce no está activo).
	 *
	 * @since 1.0.0
	 */
	do_action( 'sercon_agro_search_form' );
	echo '</div>';
}
add_action( 'sercon_agro_header', 'sercon_agro_header_search', 20 );

/** Accesos de cuenta y carrito. @since 1.0.0 */
function sercon_agro_header_actions() {
	sercon_agro_part( 'header/actions' );
}
add_action( 'sercon_agro_header', 'sercon_agro_header_actions', 30 );

/** Buscador nativo. @since 1.0.0 */
function sercon_agro_native_search_form() {
	sercon_agro_part( 'header/search' );
}
add_action( 'sercon_agro_search_form', 'sercon_agro_native_search_form', 10 );

/*
 * -------------------------------------------------------------------------
 * Navegación
 * -------------------------------------------------------------------------
 */

/**
 * Botón y panel del megamenú de categorías.
 * Desde 1.3.0 se muestra en la franja principal, junto al logotipo
 * (acción sercon_agro_header, prioridad 15).
 *
 * @since 1.0.0
 */
function sercon_agro_navigation_departments() {
	if ( sercon_agro_option( 'header_departments' ) ) {
		sercon_agro_part( 'navigation/departments' );
	}
}
add_action( 'sercon_agro_header', 'sercon_agro_navigation_departments', 15 );

/** Mensaje con icono de ubicación a la izquierda de la franja de navegación. @since 1.3.0 */
function sercon_agro_navigation_message() {
	$text = (string) sercon_agro_option( 'topbar_text' );
	if ( '' !== $text ) {
		echo '<p class="sa-nav__message">' . sercon_agro_icon( 'pin', 18 ) . '<span>' . esc_html( $text ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icono saneado en sercon_agro_icon().
	}
}
add_action( 'sercon_agro_navigation', 'sercon_agro_navigation_message', 10 );

/** Menú principal. @since 1.0.0 */
function sercon_agro_navigation_primary() {
	sercon_agro_part( 'navigation/primary' );
}
add_action( 'sercon_agro_navigation', 'sercon_agro_navigation_primary', 20 );

/** Enlaces a la derecha y botón destacado. @since 1.2.0 */
function sercon_agro_navigation_secondary() {
	sercon_agro_part( 'navigation/secondary' );
}
add_action( 'sercon_agro_navigation', 'sercon_agro_navigation_secondary', 30 );

/**
 * Etiqueta destacada en el menú principal (p. ej. "Nuevo", "-20%").
 * Se toma del campo "Descripción" del elemento de menú
 * (*Apariencia → Menús → Opciones de pantalla → Descripción*).
 *
 * @since 1.2.0
 * @param string   $title Título del elemento.
 * @param WP_Post  $item  Elemento de menú.
 * @param stdClass $args  Argumentos de wp_nav_menu().
 * @param int      $depth Profundidad.
 * @return string
 */
function sercon_agro_menu_badge( $title, $item, $args, $depth ) {
	if ( 0 !== (int) $depth || ! isset( $args->theme_location ) || 'primary' !== $args->theme_location ) {
		return $title;
	}
	$badge = isset( $item->description ) ? trim( wp_strip_all_tags( (string) $item->description ) ) : '';
	if ( '' === $badge ) {
		return $title;
	}
	if ( function_exists( 'mb_substr' ) ) {
		$badge = mb_substr( $badge, 0, 12 );
	}
	return $title . ' <span class="sa-menu-badge">' . esc_html( $badge ) . '</span>';
}
add_filter( 'nav_menu_item_title', 'sercon_agro_menu_badge', 10, 4 );

/** Contenido por defecto del megamenú. @since 1.0.0 */
function sercon_agro_mega_menu_default() {
	sercon_agro_part( 'navigation/mega-menu' );
}
add_action( 'sercon_agro_mega_menu', 'sercon_agro_mega_menu_default', 10 );

/** Panel lateral móvil. @since 1.0.0 */
function sercon_agro_mobile_drawer() {
	sercon_agro_part( 'navigation/mobile-drawer' );
}
add_action( 'sercon_agro_mobile_navigation', 'sercon_agro_mobile_drawer', 10 );

/** Barra inferior móvil. @since 1.0.0 */
function sercon_agro_mobile_bottom_bar() {
	sercon_agro_part( 'navigation/bottom-bar' );
}
add_action( 'sercon_agro_mobile_navigation', 'sercon_agro_mobile_bottom_bar', 20 );

/*
 * -------------------------------------------------------------------------
 * Contenido
 * -------------------------------------------------------------------------
 */

/** Migas de pan antes del contenido (excepto portada). @since 1.0.0 */
function sercon_agro_content_breadcrumbs() {
	if ( ! is_front_page() ) {
		ob_start();
		sercon_agro_breadcrumbs();
		$html = ob_get_clean();
		if ( '' !== $html ) {
			echo '<div class="sa-container sa-breadcrumb-wrap">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en sercon_agro_breadcrumbs().
		}
	}
}
add_action( 'sercon_agro_before_content', 'sercon_agro_content_breadcrumbs', 10 );

/*
 * -------------------------------------------------------------------------
 * Portada dinámica (cuando no se usa una página estática con contenido)
 * -------------------------------------------------------------------------
 */

/**
 * Secciones de la portada dinámica: clave => [prioridad, pieza, opción].
 *
 * @since 1.0.0
 * @return array
 */
function sercon_agro_home_sections() {
	$sections = array(
		'hero'          => array( 10, 'content/home-hero', 'home_hero' ),
		'benefits'      => array( 20, 'content/home-benefits', 'home_benefits' ),
		'categories'    => array( 30, 'ecommerce/home-categories', 'home_categories' ),
		'featured'      => array( 40, 'ecommerce/home-products', 'home_featured' ),
		'sale'          => array( 50, 'ecommerce/home-products', 'home_sale' ),
		'new'           => array( 60, 'ecommerce/home-products', 'home_new' ),
		'best'          => array( 70, 'ecommerce/home-products', 'home_best' ),
		'brands'        => array( 80, 'ecommerce/home-terms', 'home_brands' ),
		'crops'         => array( 90, 'ecommerce/home-terms', 'home_crops' ),
		'posts'         => array( 100, 'content/home-posts', 'home_posts' ),
		'institutional' => array( 110, 'content/home-institutional', 'home_institutional' ),
	);
	/**
	 * Filtra las secciones de la portada dinámica.
	 * Cada elemento: array( prioridad, pieza de plantilla, opción que la activa ).
	 *
	 * @since 1.0.0
	 * @param array $sections Secciones.
	 */
	return apply_filters( 'sercon_agro_home_sections_config', $sections );
}

/**
 * Engancha las secciones activas en la acción sercon_agro_home_sections.
 *
 * @since 1.0.0
 */
function sercon_agro_register_home_sections() {
	foreach ( sercon_agro_home_sections() as $key => $section ) {
		list( $priority, $part, $option ) = $section;
		add_action(
			'sercon_agro_home_sections',
			static function () use ( $key, $part, $option ) {
				if ( $option && ! sercon_agro_option( $option ) ) {
					return;
				}
				sercon_agro_part( $part, array( 'section' => $key ) );
			},
			$priority
		);
	}
}
add_action( 'wp', 'sercon_agro_register_home_sections' );

/*
 * -------------------------------------------------------------------------
 * Footer
 * -------------------------------------------------------------------------
 */

/**
 * Componentes del footer en orden. El administrador los activa o desactiva
 * desde el Personalizador; los plugins pueden reordenarlos con el filtro.
 *
 * @since 1.0.0
 * @return array<string,array{part:string,option:string}>
 */
function sercon_agro_footer_components() {
	$components = array(
		'brand'   => array(
			'part'   => 'footer/brand',
			'option' => 'footer_brand',
		),
		'menus'   => array(
			'part'   => 'footer/menus',
			'option' => 'footer_menus',
		),
		'contact' => array(
			'part'   => 'footer/contact',
			'option' => 'footer_contact',
		),
	);
	/**
	 * Filtra (añadir, quitar, reordenar) las columnas del footer.
	 *
	 * @since 1.0.0
	 * @param array $components Componentes.
	 */
	return apply_filters( 'sercon_agro_footer_components', $components );
}

/** Columnas del footer. @since 1.0.0 */
function sercon_agro_footer_columns() {
	sercon_agro_part( 'footer/columns' );
}
add_action( 'sercon_agro_footer', 'sercon_agro_footer_columns', 10 );

/** Franja inferior: pagos, envíos, libro de reclamaciones, copyright. @since 1.0.0 */
function sercon_agro_footer_bottom() {
	sercon_agro_part( 'footer/bottom' );
}
add_action( 'sercon_agro_footer', 'sercon_agro_footer_bottom', 20 );

/** Botón flotante de WhatsApp. @since 1.0.0 */
function sercon_agro_whatsapp_button() {
	if ( sercon_agro_option( 'whatsapp_button' ) && sercon_agro_whatsapp_url() ) {
		sercon_agro_part( 'footer/whatsapp' );
	}
}
add_action( 'sercon_agro_after_footer', 'sercon_agro_whatsapp_button', 10 );

/**
 * Menú principal: un elemento cuyo submenú tiene a su vez submenús se
 * muestra como megamenú en columnas (clase sa-menu-item--mega). Con un
 * solo nivel de submenú se muestra como desplegable normal.
 *
 * @since 1.3.0
 * @param WP_Post[] $items Elementos ordenados.
 * @param stdClass  $args  Argumentos de wp_nav_menu().
 * @return WP_Post[]
 */
function sercon_agro_mark_mega_items( $items, $args ) {
	if ( empty( $args->theme_location ) || ! in_array( $args->theme_location, array( 'primary', 'header_secondary' ), true ) ) {
		return $items;
	}
	$parent_of = array();
	foreach ( $items as $item ) {
		$parent_of[ (int) $item->ID ] = (int) $item->menu_item_parent;
	}
	$mega = array();
	foreach ( $items as $item ) {
		$parent = (int) $item->menu_item_parent;
		if ( $parent && isset( $parent_of[ $parent ] ) && $parent_of[ $parent ] ) {
			// $item es nieto: su abuelo es megamenú.
			$mega[ $parent_of[ $parent ] ] = true;
		}
	}
	foreach ( $items as $item ) {
		if ( isset( $mega[ (int) $item->ID ] ) && 0 === (int) $item->menu_item_parent ) {
			$item->classes[] = 'sa-menu-item--mega';
		}
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'sercon_agro_mark_mega_items', 10, 2 );
