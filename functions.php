<?php
/**
 * SERCON Agro Theme — arranque.
 *
 * El tema solo gestiona presentación y experiencia de usuario. Los datos
 * comerciales permanecen en WooCommerce y en plugins independientes.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

define( 'SERCON_AGRO_VERSION', '1.4.1' );
define( 'SERCON_AGRO_MIN_PHP', '7.4' );
define( 'SERCON_AGRO_MIN_WP', '6.6' );
define( 'SERCON_AGRO_DIR', get_template_directory() );
define( 'SERCON_AGRO_URI', get_template_directory_uri() );

/*
 * Degradación segura: con un PHP o WordPress anterior al mínimo no se carga
 * ningún módulo (se evita un error fatal) y se avisa a los administradores.
 */
if ( version_compare( PHP_VERSION, SERCON_AGRO_MIN_PHP, '<' ) || version_compare( get_bloginfo( 'version' ), SERCON_AGRO_MIN_WP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'switch_themes' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: PHP version, 2: WordPress version. */
						__( 'SERCON Agro Theme requiere PHP %1$s y WordPress %2$s o superiores. Actualiza tu alojamiento o activa otro tema.', 'sercon-agro' ),
						SERCON_AGRO_MIN_PHP,
						SERCON_AGRO_MIN_WP
					)
				)
			);
		}
	);
	return;
}

$sercon_agro_modules = array(
	'helpers',
	'setup',
	'hooks',
	'assets',
	'security',
	'accessibility',
	'customizer',
	'gutenberg',
	'seo-compatibility',
	'compatibility',
	'elementor',
);

/*
 * El módulo de WooCommerce solo se carga si el plugin está activo, de modo
 * que el tema funciona sin errores fatales con WooCommerce desactivado.
 */
if ( class_exists( 'WooCommerce' ) ) {
	$sercon_agro_modules[] = 'woocommerce';
	$sercon_agro_modules[] = 'checkout/checkout';
}

foreach ( $sercon_agro_modules as $sercon_agro_module ) {
	require_once SERCON_AGRO_DIR . '/inc/' . $sercon_agro_module . '.php';
}
unset( $sercon_agro_modules, $sercon_agro_module );

/**
 * Se dispara cuando todos los módulos del tema están cargados.
 * Punto de enganche recomendado para plugins de SERCON Agro.
 *
 * @since 1.0.0
 */
do_action( 'sercon_agro_loaded' );
