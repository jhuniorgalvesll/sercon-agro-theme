<?php
/**
 * Cabecera del sitio.
 *
 * Zonas extensibles: sercon_agro_before_header, sercon_agro_topbar,
 * sercon_agro_header, sercon_agro_navigation, sercon_agro_mobile_navigation,
 * sercon_agro_after_header, sercon_agro_before_content.
 * Si Elementor Pro tiene un header asignado, se usa en lugar del nativo.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="sa-page" class="sa-site">
	<?php
	/** Antes del header. @since 1.0.0 */
	do_action( 'sercon_agro_before_header' );

	if ( ! sercon_agro_elementor_location( 'header' ) ) :
		?>
		<header id="sa-header" class="sa-header">
			<?php
			/** Barra superior. @since 1.0.0 */
			do_action( 'sercon_agro_topbar' );
			?>
			<div class="sa-header__main">
				<div class="sa-container sa-header__inner">
					<button type="button" class="sa-icon-button sa-header__menu-toggle" aria-controls="sa-drawer" aria-expanded="false">
						<?php sercon_agro_the_icon( 'menu', 24 ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Abrir menú', 'sercon-agro' ); ?></span>
					</button>
					<?php
					/** Logotipo (10), buscador (20) y accesos (30). @since 1.0.0 */
					do_action( 'sercon_agro_header' );
					?>
				</div>
			</div>
			<nav class="sa-nav" aria-label="<?php esc_attr_e( 'Navegación principal', 'sercon-agro' ); ?>">
				<div class="sa-container sa-nav__inner">
					<?php
					/** Megamenú de categorías (10) y menú principal (20). @since 1.0.0 */
					do_action( 'sercon_agro_navigation' );
					?>
				</div>
			</nav>
		</header>
		<?php
		/** Panel lateral (10) y barra inferior (20) en móviles. @since 1.0.0 */
		do_action( 'sercon_agro_mobile_navigation' );
	endif;

	/** Después del header. @since 1.0.0 */
	do_action( 'sercon_agro_after_header' );
	?>
	<main id="sa-main" class="sa-main" tabindex="-1">
		<?php
		/** Antes del contenido (migas de pan en 10). @since 1.0.0 */
		do_action( 'sercon_agro_before_content' );
