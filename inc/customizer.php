<?php
/**
 * Opciones del tema mediante el Personalizador nativo de WordPress.
 * Se guardan como theme_mods (no se crean tablas ni opciones globales).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sanea una casilla.
 *
 * @param mixed $value Valor.
 * @return bool
 */
function sercon_agro_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Sanea un valor contra las opciones de su control.
 *
 * @param string               $value   Valor.
 * @param WP_Customize_Setting $setting Ajuste.
 * @return string
 */
function sercon_agro_sanitize_choice( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$choices = $control ? (array) $control->choices : array();
	return array_key_exists( $value, $choices ) ? $value : $setting->default;
}

/**
 * Sanea un entero dentro de los límites del control.
 *
 * @param mixed                $value   Valor.
 * @param WP_Customize_Setting $setting Ajuste.
 * @return int
 */
function sercon_agro_sanitize_range( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$attrs   = $control ? (array) $control->input_attrs : array();
	$value   = absint( $value );
	if ( isset( $attrs['min'] ) ) {
		$value = max( (int) $attrs['min'], $value );
	}
	if ( isset( $attrs['max'] ) ) {
		$value = min( (int) $attrs['max'], $value );
	}
	return $value;
}

/**
 * Registra paneles, secciones y controles.
 *
 * @since 1.0.0
 * @param WP_Customize_Manager $wp_customize Gestor.
 */
function sercon_agro_customize_register( $wp_customize ) {
	$defaults = sercon_agro_defaults();

	$wp_customize->add_panel(
		'sercon_agro',
		array(
			'title'    => __( 'SERCON Agro', 'sercon-agro' ),
			'priority' => 25,
		)
	);

	$sections = array(
		'sercon_agro_identity' => __( 'Identidad visual', 'sercon-agro' ),
		'sercon_agro_header'   => __( 'Barra superior y header', 'sercon-agro' ),
		'sercon_agro_contact'  => __( 'Empresa y contacto', 'sercon-agro' ),
		'sercon_agro_social'   => __( 'Redes sociales', 'sercon-agro' ),
		'sercon_agro_home'     => __( 'Portada', 'sercon-agro' ),
		'sercon_agro_hero'     => __( 'Portada: banner principal', 'sercon-agro' ),
		'sercon_agro_benefits' => __( 'Portada: beneficios comerciales', 'sercon-agro' ),
		'sercon_agro_catalog'  => __( 'Catálogo', 'sercon-agro' ),
		'sercon_agro_footer'   => __( 'Footer', 'sercon-agro' ),
	);
	$priority = 10;
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			$id,
			array(
				'title'    => $title,
				'panel'    => 'sercon_agro',
				'priority' => $priority,
			)
		);
		$priority += 10;
	}

	$add = static function ( $key, $section, $type, $label, $extra = array() ) use ( $wp_customize, $defaults ) {
		$sanitize = array(
			'checkbox' => 'sercon_agro_sanitize_checkbox',
			'color'    => 'sanitize_hex_color',
			'text'     => 'sanitize_text_field',
			'textarea' => 'sanitize_textarea_field',
			'url'      => 'esc_url_raw',
			'email'    => 'sanitize_email',
			'select'   => 'sercon_agro_sanitize_choice',
			'radio'    => 'sercon_agro_sanitize_choice',
			'number'   => 'sercon_agro_sanitize_range',
			'image'    => 'absint',
		);
		$wp_customize->add_setting(
			'sercon_agro_' . $key,
			array(
				'default'           => isset( $defaults[ $key ] ) ? $defaults[ $key ] : '',
				'sanitize_callback' => isset( $extra['sanitize'] ) ? $extra['sanitize'] : $sanitize[ $type ],
				'transport'         => 'refresh',
			)
		);
		$args = array_merge(
			array(
				'label'   => $label,
				'section' => $section,
			),
			array_diff_key( $extra, array( 'sanitize' => true ) )
		);
		if ( 'color' === $type ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'sercon_agro_' . $key, $args ) );
		} elseif ( 'image' === $type ) {
			$args['mime_type'] = 'image';
			$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'sercon_agro_' . $key, $args ) );
		} else {
			$args['type'] = $type;
			$wp_customize->add_control( 'sercon_agro_' . $key, $args );
		}
	};

	// Identidad visual.
	$add( 'color_primary', 'sercon_agro_identity', 'color', __( 'Verde corporativo', 'sercon-agro' ) );
	$add( 'color_accent', 'sercon_agro_identity', 'color', __( 'Amarillo corporativo', 'sercon-agro' ) );
	$add( 'color_text', 'sercon_agro_identity', 'color', __( 'Texto principal', 'sercon-agro' ) );
	$add( 'color_background', 'sercon_agro_identity', 'color', __( 'Fondo claro', 'sercon-agro' ) );
	$add( 'color_surface', 'sercon_agro_identity', 'color', __( 'Superficies (tarjetas, header)', 'sercon-agro' ) );
	$add(
		'font_family',
		'sercon_agro_identity',
		'radio',
		__( 'Tipografía', 'sercon-agro' ),
		array(
			'choices' => array(
				'manrope' => __( 'Manrope (local, incluida)', 'sercon-agro' ),
				'system'  => __( 'Fuentes del sistema (máximo rendimiento)', 'sercon-agro' ),
			),
		)
	);
	$add(
		'container_width',
		'sercon_agro_identity',
		'number',
		__( 'Ancho máximo del contenido (px)', 'sercon-agro' ),
		array(
			'input_attrs' => array(
				'min'  => 960,
				'max'  => 1920,
				'step' => 10,
			),
		)
	);

	// Header.
	$add( 'topbar_enabled', 'sercon_agro_header', 'checkbox', __( 'Mostrar barra superior', 'sercon-agro' ) );
	$add( 'topbar_text', 'sercon_agro_header', 'text', __( 'Mensaje de la barra superior', 'sercon-agro' ), array( 'description' => __( 'Usa solo información real y vigente (p. ej. zonas de envío).', 'sercon-agro' ) ) );
	$add( 'header_sticky', 'sercon_agro_header', 'checkbox', __( 'Header fijo al desplazarse', 'sercon-agro' ) );
	$add( 'header_departments', 'sercon_agro_header', 'checkbox', __( 'Mostrar botón "Categorías" (megamenú)', 'sercon-agro' ) );
	$add( 'header_account', 'sercon_agro_header', 'checkbox', __( 'Mostrar acceso a Mi cuenta', 'sercon-agro' ) );
	$add( 'header_cart', 'sercon_agro_header', 'checkbox', __( 'Mostrar carrito', 'sercon-agro' ) );
	$add( 'header_orders', 'sercon_agro_header', 'checkbox', __( 'Mostrar acceso a Mis pedidos', 'sercon-agro' ) );
	$add( 'topbar_contact', 'sercon_agro_header', 'checkbox', __( 'Barra superior: mostrar teléfono, WhatsApp y correo', 'sercon-agro' ), array( 'description' => __( 'Se toman de la sección "Contacto e institución".', 'sercon-agro' ) ) );
	$add( 'topbar_social', 'sercon_agro_header', 'checkbox', __( 'Barra superior: mostrar redes sociales', 'sercon-agro' ), array( 'description' => __( 'Se muestran solo las redes con enlace configurado.', 'sercon-agro' ) ) );
	$add( 'header_cta_label', 'sercon_agro_header', 'text', __( 'Botón destacado del menú: texto', 'sercon-agro' ), array( 'description' => __( 'Por defecto: "Contáctanos".', 'sercon-agro' ) ) );
	$add( 'header_cta_url', 'sercon_agro_header', 'url', __( 'Botón destacado del menú: enlace', 'sercon-agro' ), array( 'description' => __( 'Si se deja vacío y hay WhatsApp configurado, abre WhatsApp. Sin enlace ni WhatsApp, el botón no se muestra.', 'sercon-agro' ) ) );

	// Empresa y contacto.
	$add( 'company_legal_name', 'sercon_agro_contact', 'text', __( 'Razón social', 'sercon-agro' ) );
	$add( 'company_ruc', 'sercon_agro_contact', 'text', __( 'RUC', 'sercon-agro' ), array( 'sanitize' => 'sercon_agro_sanitize_ruc' ) );
	$add( 'contact_phone', 'sercon_agro_contact', 'text', __( 'Teléfono', 'sercon-agro' ) );
	$add( 'contact_whatsapp', 'sercon_agro_contact', 'text', __( 'WhatsApp (con código de país, p. ej. 51987654321)', 'sercon-agro' ) );
	$add( 'contact_email', 'sercon_agro_contact', 'email', __( 'Correo de atención', 'sercon-agro' ) );
	$add( 'contact_address', 'sercon_agro_contact', 'textarea', __( 'Dirección', 'sercon-agro' ) );
	$add( 'contact_hours', 'sercon_agro_contact', 'text', __( 'Horario de atención', 'sercon-agro' ) );
	$add( 'about_text', 'sercon_agro_contact', 'textarea', __( 'Descripción institucional breve', 'sercon-agro' ) );
	$add( 'whatsapp_button', 'sercon_agro_contact', 'checkbox', __( 'Botón flotante de WhatsApp', 'sercon-agro' ) );

	// Redes.
	foreach ( array(
		'facebook' => 'Facebook',
		'instagram' => 'Instagram',
		'tiktok' => 'TikTok',
		'youtube' => 'YouTube',
		'linkedin' => 'LinkedIn',
		'x' => 'X',
	) as $key => $label ) {
		$add( 'social_' . $key, 'sercon_agro_social', 'url', $label );
	}

	// Portada.
	$add(
		'home_with_page_content',
		'sercon_agro_home',
		'checkbox',
		__( 'Mostrar también las secciones automáticas debajo del contenido de la página de inicio', 'sercon-agro' ),
		array( 'description' => __( 'Si la portada es una página estática (Gutenberg o Elementor), por defecto solo se muestra su contenido.', 'sercon-agro' ) )
	);
	$home_toggles = array(
		'home_hero'          => __( 'Banner principal', 'sercon-agro' ),
		'home_benefits'      => __( 'Beneficios comerciales', 'sercon-agro' ),
		'home_categories'    => __( 'Categorías destacadas', 'sercon-agro' ),
		'home_featured'      => __( 'Productos destacados', 'sercon-agro' ),
		'home_sale'          => __( 'Ofertas', 'sercon-agro' ),
		'home_new'           => __( 'Productos nuevos', 'sercon-agro' ),
		'home_best'          => __( 'Más vendidos', 'sercon-agro' ),
		'home_brands'        => __( 'Marcas', 'sercon-agro' ),
		'home_crops'         => __( 'Navegación por cultivos', 'sercon-agro' ),
		'home_posts'         => __( 'Centro técnico / blog', 'sercon-agro' ),
		'home_institutional' => __( 'Información institucional', 'sercon-agro' ),
	);
	foreach ( $home_toggles as $key => $label ) {
		$add( $key, 'sercon_agro_home', 'checkbox', $label );
	}
	$add(
		'home_products_limit',
		'sercon_agro_home',
		'number',
		__( 'Productos por sección', 'sercon-agro' ),
		array(
			'input_attrs' => array(
				'min' => 4,
				'max' => 16,
			),
		)
	);

	// Banner principal.
	for ( $i = 1; $i <= 3; $i++ ) {
		/* translators: %d: slide number. */
		$prefix = sprintf( __( 'Banner %d:', 'sercon-agro' ), $i );
		$add( "hero_{$i}_image", 'sercon_agro_hero', 'image', $prefix . ' ' . __( 'imagen (1600×600 recomendado)', 'sercon-agro' ) );
		$add( "hero_{$i}_title", 'sercon_agro_hero', 'text', $prefix . ' ' . __( 'título', 'sercon-agro' ) );
		$add( "hero_{$i}_text", 'sercon_agro_hero', 'textarea', $prefix . ' ' . __( 'texto', 'sercon-agro' ) );
		$add( "hero_{$i}_button", 'sercon_agro_hero', 'text', $prefix . ' ' . __( 'texto del botón', 'sercon-agro' ) );
		$add( "hero_{$i}_url", 'sercon_agro_hero', 'url', $prefix . ' ' . __( 'enlace del botón', 'sercon-agro' ) );
	}

	// Beneficios.
	$wp_customize->get_section( 'sercon_agro_benefits' )->description = __( 'Incluye solo beneficios verificables (envíos, medios de pago, asesoría) que la tienda ofrece realmente.', 'sercon-agro' );
	for ( $i = 1; $i <= 4; $i++ ) {
		/* translators: %d: benefit number. */
		$prefix = sprintf( __( 'Beneficio %d:', 'sercon-agro' ), $i );
		$add( "benefit_{$i}_title", 'sercon_agro_benefits', 'text', $prefix . ' ' . __( 'título', 'sercon-agro' ) );
		$add( "benefit_{$i}_text", 'sercon_agro_benefits', 'text', $prefix . ' ' . __( 'descripción', 'sercon-agro' ) );
	}

	// Catálogo.
	$columns = array(
		'catalog_columns'        => array( __( 'Columnas en escritorio', 'sercon-agro' ), 2, 6 ),
		'catalog_columns_tablet' => array( __( 'Columnas en tablet', 'sercon-agro' ), 2, 4 ),
		'catalog_columns_mobile' => array( __( 'Columnas en móvil', 'sercon-agro' ), 1, 2 ),
		'catalog_per_page'       => array( __( 'Productos por página', 'sercon-agro' ), 8, 96 ),
	);
	foreach ( $columns as $key => $conf ) {
		$add(
			$key,
			'sercon_agro_catalog',
			'number',
			$conf[0],
			array(
				'input_attrs' => array(
					'min' => $conf[1],
					'max' => $conf[2],
				),
			)
		);
	}
	$add(
		'card_style',
		'sercon_agro_catalog',
		'select',
		__( 'Estilo de tarjetas de producto', 'sercon-agro' ),
		array(
			'choices' => array(
				'bordered' => __( 'Con borde', 'sercon-agro' ),
				'elevated' => __( 'Con sombra', 'sercon-agro' ),
				'flat'     => __( 'Plano', 'sercon-agro' ),
			),
		)
	);
	$add( 'card_show_category', 'sercon_agro_catalog', 'checkbox', __( 'Mostrar la categoría en la tarjeta', 'sercon-agro' ) );

	// Footer.
	$footer_toggles = array(
		'footer_brand'         => __( 'Columna: identidad institucional', 'sercon-agro' ),
		'footer_menus'         => __( 'Columnas: menús (atención al cliente y políticas)', 'sercon-agro' ),
		'footer_contact'       => __( 'Columna: contacto', 'sercon-agro' ),
		'footer_social'        => __( 'Redes sociales', 'sercon-agro' ),
		'footer_payments'      => __( 'Métodos de pago y envío activos en WooCommerce', 'sercon-agro' ),
		'footer_reclamaciones' => __( 'Enlace al Libro de Reclamaciones', 'sercon-agro' ),
	);
	foreach ( $footer_toggles as $key => $label ) {
		$add( $key, 'sercon_agro_footer', 'checkbox', $label );
	}
	$add( 'reclamaciones_url', 'sercon_agro_footer', 'url', __( 'URL del Libro de Reclamaciones', 'sercon-agro' ) );
	$add( 'footer_copyright', 'sercon_agro_footer', 'text', __( 'Texto de copyright (el año se añade automáticamente)', 'sercon-agro' ) );
}
add_action( 'customize_register', 'sercon_agro_customize_register' );

/**
 * Sanea un RUC peruano (11 dígitos).
 *
 * @param string $value Valor.
 * @return string
 */
function sercon_agro_sanitize_ruc( $value ) {
	$value = preg_replace( '/\D+/', '', (string) $value );
	return 11 === strlen( $value ) ? $value : '';
}
