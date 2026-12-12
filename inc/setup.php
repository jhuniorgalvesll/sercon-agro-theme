<?php
/**
 * Configuración del tema: soportes, menús, áreas de widgets e imágenes.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registra los soportes nativos de WordPress.
 *
 * @since 1.0.0
 */
function sercon_agro_setup() {
	load_theme_textdomain( 'sercon-agro', SERCON_AGRO_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'               => 80,
			'width'                => 260,
			'flex-height'          => true,
			'flex-width'           => true,
			'unlink-homepage-logo' => false,
		)
	);

	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary'     => __( 'Menú principal', 'sercon-agro' ),
			'departments' => __( 'Menú de categorías (megamenú)', 'sercon-agro' ),
			'topbar'      => __( 'Enlaces de la barra superior', 'sercon-agro' ),
			'header_secondary' => __( 'Enlaces a la derecha del menú principal', 'sercon-agro' ),
			'footer'      => __( 'Footer: atención al cliente', 'sercon-agro' ),
			'legal'       => __( 'Footer: políticas y legales', 'sercon-agro' ),
		)
	);

	add_image_size( 'sercon-agro-hero', 1600, 600, true );
	add_image_size( 'sercon-agro-card', 480, 320, true );
}
add_action( 'after_setup_theme', 'sercon_agro_setup' );

/**
 * Ancho de contenido para incrustaciones.
 *
 * @since 1.0.0
 */
function sercon_agro_content_width() {
	$GLOBALS['content_width'] = (int) apply_filters( 'sercon_agro_content_width', 780 ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
}
add_action( 'after_setup_theme', 'sercon_agro_content_width', 0 );

/**
 * Áreas de widgets.
 *
 * @since 1.0.0
 */
function sercon_agro_widgets_init() {
	$common = array(
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="widget-title">',
		'after_title'   => '</h2>',
	);

	register_sidebar(
		array_merge(
			$common,
			array(
				'id'          => 'sidebar-shop',
				'name'        => __( 'Tienda: filtros', 'sercon-agro' ),
				'description' => __( 'Filtros del catálogo. En móviles se muestra como panel lateral.', 'sercon-agro' ),
			)
		)
	);
	register_sidebar(
		array_merge(
			$common,
			array(
				'id'          => 'sidebar-blog',
				'name'        => __( 'Blog y centro técnico', 'sercon-agro' ),
				'description' => __( 'Barra lateral de entradas y archivos del blog.', 'sercon-agro' ),
			)
		)
	);
	for ( $i = 1; $i <= 4; $i++ ) {
		register_sidebar(
			array_merge(
				$common,
				array(
					'id'            => 'footer-' . $i,
					/* translators: %d: column number. */
					'name'          => sprintf( __( 'Footer: columna %d', 'sercon-agro' ), $i ),
					'description'   => __( 'Si contiene widgets, sustituye al contenido automático de esta columna.', 'sercon-agro' ),
					'before_title'  => '<h2 class="sa-footer__title">',
					'after_title'   => '</h2>',
				)
			)
		);
	}
}
add_action( 'widgets_init', 'sercon_agro_widgets_init' );

/**
 * Clases del body según opciones y contexto.
 *
 * @since 1.0.0
 * @param string[] $classes Clases.
 * @return string[]
 */
function sercon_agro_body_classes( $classes ) {
	if ( sercon_agro_option( 'header_sticky' ) ) {
		$classes[] = 'sa-has-sticky-header';
	}
	$classes[] = 'sa-cards-' . sanitize_html_class( (string) sercon_agro_option( 'card_style' ) );
	if ( is_active_sidebar( 'sidebar-shop' ) && function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() ) ) {
		$classes[] = 'sa-has-shop-sidebar';
	}
	return $classes;
}
add_filter( 'body_class', 'sercon_agro_body_classes' );

/**
 * Extracto más corto y sin "[...]".
 *
 * @since 1.0.0
 */
add_filter(
	'excerpt_length',
	static function () {
		return 26;
	}
);
add_filter(
	'excerpt_more',
	static function () {
		return '…';
	}
);
