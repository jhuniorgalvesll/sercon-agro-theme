<?php
/**
 * Funciones auxiliares del tema.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Valores por defecto de las opciones del tema (Personalizador).
 *
 * Ningún valor por defecto contiene datos comerciales ficticios: los textos
 * institucionales, contactos y beneficios quedan vacíos hasta que el
 * administrador los complete.
 *
 * @since 1.0.0
 * @return array<string,mixed>
 */
function sercon_agro_defaults() {
	$defaults = array(
		// Identidad.
		'color_primary'          => '#2BBE4B',
		'color_accent'           => '#FFC928',
		'color_text'             => '#202020',
		'color_background'       => '#F5F7F5',
		'color_surface'          => '#FFFFFF',
		'font_family'            => 'manrope',
		'container_width'        => 1320,
		// Barra superior y header.
		'topbar_enabled'         => true,
		'topbar_text'            => '',
		'header_sticky'          => true,
		'header_departments'     => true,
		'header_account'         => true,
		'header_cart'            => true,
		'header_orders'          => true,
		'topbar_contact'         => true,
		'topbar_social'          => true,
		'header_cta_label'       => '',
		'header_cta_url'         => '',
		// Contacto e institución.
		'company_legal_name'     => '',
		'company_ruc'            => '',
		'contact_phone'          => '',
		'contact_whatsapp'       => '',
		'contact_email'          => '',
		'contact_address'        => '',
		'contact_hours'          => '',
		'about_text'             => '',
		// Redes sociales.
		'social_facebook'        => '',
		'social_instagram'       => '',
		'social_tiktok'          => '',
		'social_youtube'         => '',
		'social_linkedin'        => '',
		'social_x'               => '',
		// Footer.
		'footer_brand'           => true,
		'footer_contact'         => true,
		'footer_menus'           => true,
		'footer_payments'        => true,
		'footer_social'          => true,
		'footer_reclamaciones'   => true,
		'reclamaciones_url'      => '',
		'footer_copyright'       => '',
		// Catálogo.
		'catalog_columns'        => 4,
		'catalog_columns_tablet' => 3,
		'catalog_columns_mobile' => 2,
		'catalog_per_page'       => 24,
		'card_style'             => 'bordered',
		'card_show_category'     => true,
		// Portada dinámica.
		'home_with_page_content' => false,
		'home_hero'              => true,
		'home_benefits'          => true,
		'home_categories'        => true,
		'home_featured'          => true,
		'home_sale'              => true,
		'home_new'               => true,
		'home_best'              => false,
		'home_brands'            => true,
		'home_crops'             => true,
		'home_posts'             => true,
		'home_institutional'     => true,
		'home_products_limit'    => 8,
		'whatsapp_button'        => true,
	);

	for ( $i = 1; $i <= 3; $i++ ) {
		$defaults[ "hero_{$i}_image" ]   = 0;
		$defaults[ "hero_{$i}_title" ]   = '';
		$defaults[ "hero_{$i}_text" ]    = '';
		$defaults[ "hero_{$i}_button" ]  = '';
		$defaults[ "hero_{$i}_url" ]     = '';
	}
	for ( $i = 1; $i <= 4; $i++ ) {
		$defaults[ "benefit_{$i}_title" ] = '';
		$defaults[ "benefit_{$i}_text" ]  = '';
	}

	/**
	 * Filtra los valores por defecto de las opciones del tema.
	 *
	 * @since 1.0.0
	 * @param array $defaults Valores por defecto.
	 */
	return apply_filters( 'sercon_agro_defaults', $defaults );
}

/**
 * Obtiene una opción del tema (theme_mod con prefijo sercon_agro_).
 *
 * @since 1.0.0
 * @param string $key Clave sin prefijo.
 * @return mixed
 */
function sercon_agro_option( $key ) {
	static $defaults = null;
	if ( null === $defaults ) {
		$defaults = sercon_agro_defaults();
	}
	$value = get_theme_mod( 'sercon_agro_' . $key, isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );

	/**
	 * Filtra el valor de una opción del tema.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Valor.
	 * @param string $key   Clave sin prefijo.
	 */
	return apply_filters( 'sercon_agro_option', $value, $key );
}

/**
 * ¿WooCommerce está activo y cargado?
 *
 * @since 1.0.0
 * @return bool
 */
function sercon_agro_is_woocommerce_active() {
	return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
}

/**
 * Carga una pieza de plantilla permitiendo sustituirla por filtro o tema hijo.
 *
 * @since 1.0.0
 * @param string $slug Ruta relativa dentro de template-parts/ (sin .php).
 * @param array  $args Argumentos para la plantilla.
 */
function sercon_agro_part( $slug, $args = array() ) {
	/**
	 * Permite cambiar la pieza de plantilla que se carga.
	 * Devolver una cadena vacía la omite.
	 *
	 * @since 1.0.0
	 * @param string $slug Ruta relativa.
	 * @param array  $args Argumentos.
	 */
	$slug = apply_filters( 'sercon_agro_template_part', $slug, $args );
	if ( '' === $slug || ! is_string( $slug ) ) {
		return;
	}
	get_template_part( 'template-parts/' . $slug, null, $args );
}

/**
 * Devuelve la URL de un recurso, usando la versión .min si existe y
 * SCRIPT_DEBUG está desactivado.
 *
 * @since 1.0.0
 * @param string $path Ruta relativa, p. ej. assets/css/base.css.
 * @return array{url:string,version:string}|null
 */
function sercon_agro_asset( $path ) {
	$min = preg_replace( '/\.(css|js)$/', '.min.$1', $path );
	if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && is_readable( SERCON_AGRO_DIR . '/' . $min ) ) {
		$path = $min;
	}
	$file = SERCON_AGRO_DIR . '/' . $path;
	if ( ! is_readable( $file ) ) {
		return null;
	}
	return array(
		'url'     => SERCON_AGRO_URI . '/' . $path,
		'version' => SERCON_AGRO_VERSION . '.' . filemtime( $file ),
	);
}

/**
 * Iconos SVG propios en línea (sin peticiones adicionales).
 *
 * @since 1.0.0
 * @param string $name  Nombre del icono.
 * @param int    $size  Tamaño en píxeles.
 * @return string SVG seguro.
 */
function sercon_agro_icon( $name, $size = 22 ) {
	$icons = array(
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
		'cart'      => '<path d="M3 4h2l2.3 10.6a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L20.6 8H6.1"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/>',
		'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.4-3.7 4.3-5.5 7.5-5.5s6.1 1.8 7.5 5.5"/>',
		'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'     => '<path d="m6 6 12 12M18 6 6 18"/>',
		'chevron'   => '<path d="m6 9 6 6 6-6"/>',
		'left'      => '<path d="m15 6-6 6 6 6"/>',
		'right'     => '<path d="m9 6 6 6-6 6"/>',
		'grid'      => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
		'home'      => '<path d="m4 11 8-6.5 8 6.5v8.5a1 1 0 0 1-1 1h-4.5v-6h-5v6H5a1 1 0 0 1-1-1z"/>',
		'filter'    => '<path d="M4 6h16M7 12h10M10 18h4"/>',
		'phone'     => '<path d="M6.5 3.5h3l1.6 4.2-2 1.3a11.5 11.5 0 0 0 5.9 5.9l1.3-2 4.2 1.6v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.7a2 2 0 0 1 2-2.2z"/>',
		'mail'      => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4 7 8 6 8-6"/>',
		'pin'       => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
		'clock'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		'leaf'      => '<path d="M5 19.5C5 10.5 11 5 20 5c0 9-5.5 15-14.5 15"/><path d="m5 19.5 8.5-8.5"/>',
		'package'   => '<path d="M12 3.5 20 7.8v8.4L12 20.5 4 16.2V7.8z"/><path d="m4 7.8 8 4.3 8-4.3M12 12.1v8.4M8 5.6l8 4.4"/>',
		'lines'     => '<path d="M4 6.5h16M4 12h11M4 17.5h7"/>',
		'chat'      => '<path d="M4.5 6.5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H10l-4 3.5v-3.5h0a2 2 0 0 1-1.5-2z"/><path d="M8.5 9.5h7M8.5 12.5h4.5"/>',
		'truck'     => '<path d="M2.5 6.5h11v9h-11zM13.5 10h4l3.5 3v2.5h-7.5"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'shield'    => '<path d="M12 3.5 5 6.2v5.6c0 4.4 3 7.6 7 8.7 4-1.1 7-4.3 7-8.7V6.2z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
		'headset'   => '<path d="M4.5 14v-2a7.5 7.5 0 0 1 15 0v2"/><rect x="3.5" y="13.5" width="4" height="6" rx="1.5"/><rect x="16.5" y="13.5" width="4" height="6" rx="1.5"/>',
		'card'      => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>',
		'book'      => '<path d="M5 4.5h10a3 3 0 0 1 3 3v12H8a3 3 0 0 1-3-3z"/><path d="M5 16.5a3 3 0 0 1 3-3h10M9 8h5"/>',
		'document'  => '<path d="M7 3.5h7l4 4v13H7z"/><path d="M14 3.5v4h4M9.5 12h5M9.5 15.5h5"/>',
		'whatsapp'  => '<path d="M4.5 19.5 5.6 16A7.8 7.8 0 1 1 8.3 18.6z"/><path d="M9.4 8.8c-.2 2.9 2.9 6 5.8 5.8l.8-1.5-1.8-.9-.9.7a3.6 3.6 0 0 1-1.9-1.9l.7-.9-.9-1.8z"/>',
		'facebook'  => '<path d="M14 8.5h2.5V5H14a3.5 3.5 0 0 0-3.5 3.5V11H8v3.5h2.5V21H14v-6.5h2.5l.5-3.5h-3V9a.5.5 0 0 1 .5-.5z"/>',
		'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.8"/><circle cx="16.8" cy="7.2" r=".6"/>',
		'tiktok'    => '<path d="M14 4v10.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 4c.4 2.6 2.1 4.2 4.5 4.5"/>',
		'youtube'   => '<rect x="3" y="6" width="18" height="12" rx="3.5"/><path d="m10.5 9.5 4 2.5-4 2.5z"/>',
		'linkedin'  => '<rect x="4" y="4" width="16" height="16" rx="2.5"/><path d="M8 10.5V16M8 7.8v.1M11.5 16v-3.2a2 2 0 0 1 4 0V16M11.5 10.5V16"/>',
		'x'         => '<path d="m5 4.5 14 15M19 4.5l-14 15"/>',
	);

	/**
	 * Permite añadir o sustituir iconos SVG del tema.
	 * Los valores deben ser contenido SVG interno seguro (paths, circles...).
	 *
	 * @since 1.0.0
	 * @param array $icons Iconos.
	 */
	$icons = apply_filters( 'sercon_agro_icons', $icons );

	if ( empty( $icons[ $name ] ) ) {
		return '';
	}

	$svg = sprintf(
		'<svg class="sa-icon sa-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		absint( $size ),
		$icons[ $name ]
	);

	return wp_kses( $svg, sercon_agro_svg_allowed_html() );
}

/**
 * Etiquetas SVG permitidas para wp_kses.
 *
 * @since 1.0.0
 * @return array
 */
function sercon_agro_svg_allowed_html() {
	$common = array(
		'd'            => true,
		'cx'           => true,
		'cy'           => true,
		'r'            => true,
		'x'            => true,
		'y'            => true,
		'rx'           => true,
		'width'        => true,
		'height'       => true,
		'fill'         => true,
		'stroke'       => true,
		'stroke-width' => true,
	);
	return array(
		'svg'    => array(
			'class'           => true,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'role'            => true,
		),
		'path'   => $common,
		'circle' => $common,
		'rect'   => $common,
		'g'      => $common,
	);
}

/**
 * Imprime un icono.
 *
 * @since 1.0.0
 * @param string $name Nombre.
 * @param int    $size Tamaño.
 */
function sercon_agro_the_icon( $name, $size = 22 ) {
	echo sercon_agro_icon( $name, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Saneado con wp_kses en sercon_agro_icon().
}

/**
 * Enlace de WhatsApp (wa.me) para el número configurado.
 *
 * @since 1.0.0
 * @param string $message Mensaje opcional.
 * @return string URL o cadena vacía.
 */
function sercon_agro_whatsapp_url( $message = '' ) {
	$number = preg_replace( '/\D+/', '', (string) sercon_agro_option( 'contact_whatsapp' ) );
	if ( strlen( $number ) < 8 ) {
		return '';
	}
	$url = 'https://wa.me/' . $number;
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * Redes sociales configuradas.
 *
 * @since 1.0.0
 * @return array<string,array{label:string,url:string}>
 */
function sercon_agro_social_links() {
	$networks = array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'tiktok'    => 'TikTok',
		'youtube'   => 'YouTube',
		'linkedin'  => 'LinkedIn',
		'x'         => 'X',
	);
	$links    = array();
	foreach ( $networks as $key => $label ) {
		$url = (string) sercon_agro_option( 'social_' . $key );
		if ( '' !== $url ) {
			$links[ $key ] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	/**
	 * Filtra las redes sociales mostradas por el tema.
	 *
	 * @since 1.0.0
	 * @param array $links Redes.
	 */
	return apply_filters( 'sercon_agro_social_links', $links );
}

/**
 * Árbol de categorías de producto (dos niveles) con caché por transient.
 * La caché se invalida al crear, editar o eliminar categorías.
 *
 * @since 1.0.0
 * @param int $limit Máximo de categorías raíz.
 * @return array<int,array{term:WP_Term,children:WP_Term[]}>
 */
function sercon_agro_product_category_tree( $limit = 14 ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$cache_key = 'sercon_agro_cat_tree_' . absint( get_option( 'sercon_agro_cache_version', 1 ) ) . '_' . absint( $limit );
	$tree      = get_transient( $cache_key );
	if ( is_array( $tree ) ) {
		return $tree;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'orderby'    => 'name',
			'exclude'    => array( absint( get_option( 'default_product_cat' ) ) ),
		)
	);
	$tree  = array();
	if ( ! is_wp_error( $terms ) ) {
		$children = array();
		foreach ( $terms as $term ) {
			if ( 0 === (int) $term->parent ) {
				$tree[ $term->term_id ] = array(
					'term'     => $term,
					'children' => array(),
				);
			} else {
				$children[] = $term;
			}
		}
		foreach ( $children as $child ) {
			if ( isset( $tree[ $child->parent ] ) ) {
				$tree[ $child->parent ]['children'][] = $child;
			}
		}
		$tree = array_slice( array_values( $tree ), 0, $limit );
	}

	set_transient( $cache_key, $tree, DAY_IN_SECONDS );
	return $tree;
}

/**
 * Invalida la caché de categorías incrementando la versión de la clave.
 * Funciona igual con transients en base de datos o en caché de objetos
 * (Redis), sin consultas SQL directas.
 *
 * @since 1.0.0
 */
function sercon_agro_flush_category_cache() {
	update_option( 'sercon_agro_cache_version', absint( get_option( 'sercon_agro_cache_version', 1 ) ) + 1, false );
}
add_action( 'created_product_cat', 'sercon_agro_flush_category_cache' );
add_action( 'edited_product_cat', 'sercon_agro_flush_category_cache' );
add_action( 'delete_product_cat', 'sercon_agro_flush_category_cache' );
add_action( 'woocommerce_product_set_visibility', 'sercon_agro_flush_category_cache' );
add_action( 'switch_theme', 'sercon_agro_flush_category_cache' );

/**
 * Árbol normalizado del megamenú de categorías (hasta 3 niveles).
 *
 * Origen: el menú «Menú de categorías (megamenú)» si está asignado; si no,
 * las categorías de productos de WooCommerce (con productos). Cada nodo:
 * title, url, badge (texto de la descripción del elemento de menú) y children.
 *
 * Nivel 1: lista vertical. Nivel 2: títulos de columna. Nivel 3: enlaces.
 *
 * @since 1.3.0
 * @return array<int,array{title:string,url:string,badge:string,children:array}>
 */
function sercon_agro_mega_menu_tree() {
	static $tree = null;
	if ( null !== $tree ) {
		return $tree;
	}
	$tree = array();

	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['departments'] ) ) {
		$items = wp_get_nav_menu_items( $locations['departments'], array( 'update_post_term_cache' => false ) );
		if ( is_array( $items ) && $items ) {
			$nodes = array();
			foreach ( $items as $item ) {
				$nodes[ (int) $item->ID ] = array(
					'title'    => wp_strip_all_tags( (string) $item->title ),
					'url'      => (string) $item->url,
					'badge'    => trim( wp_strip_all_tags( (string) $item->description ) ),
					'parent'   => (int) $item->menu_item_parent,
					'children' => array(),
				);
			}
			// Construye de abajo hacia arriba respetando el orden del menú.
			$build = static function ( $parent_id, $depth ) use ( &$build, $nodes ) {
				$out = array();
				if ( $depth > 3 ) {
					return $out;
				}
				foreach ( $nodes as $id => $node ) {
					if ( $node['parent'] === $parent_id ) {
						$node['children'] = $build( $id, $depth + 1 );
						unset( $node['parent'] );
						$out[] = $node;
					}
				}
				return $out;
			};
			$tree = $build( 0, 1 );
		}
	} elseif ( taxonomy_exists( 'product_cat' ) ) {
		$cache_key = 'sercon_agro_mega_tree_' . absint( get_option( 'sercon_agro_cache_version', 1 ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			$tree = $cached;
		} else {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'orderby'    => 'name',
					'exclude'    => array( absint( get_option( 'default_product_cat' ) ) ),
				)
			);
			if ( ! is_wp_error( $terms ) ) {
				$by_parent = array();
				foreach ( $terms as $term ) {
					$by_parent[ (int) $term->parent ][] = $term;
				}
				$build = static function ( $parent_id, $depth ) use ( &$build, $by_parent ) {
					$out = array();
					if ( $depth > 3 || empty( $by_parent[ $parent_id ] ) ) {
						return $out;
					}
					foreach ( $by_parent[ $parent_id ] as $term ) {
						$link  = get_term_link( $term );
						$out[] = array(
							'title'    => $term->name,
							'url'      => is_wp_error( $link ) ? '' : $link,
							'badge'    => '',
							'children' => $build( (int) $term->term_id, $depth + 1 ),
						);
					}
					return $out;
				};
				$tree = array_slice( $build( 0, 1 ), 0, 20 );
			}
			set_transient( $cache_key, $tree, DAY_IN_SECONDS );
		}
	}

	/**
	 * Filtra el árbol del megamenú de categorías.
	 *
	 * @since 1.3.0
	 * @param array $tree Nodos con title, url, badge y children.
	 */
	$tree = (array) apply_filters( 'sercon_agro_mega_menu_tree', $tree );
	return $tree;
}
