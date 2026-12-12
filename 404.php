<?php
/**
 * Página no encontrada (404). Sin redirecciones automáticas: estas se
 * administran desde el plugin SEO o de redirecciones.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! sercon_agro_elementor_location( 'single' ) ) :
	?>
	<div class="sa-container sa-layout sa-layout--narrow">
		<section class="sa-404">
			<p class="sa-404__code" aria-hidden="true">404</p>
			<h1 class="sa-404__title"><?php esc_html_e( 'No encontramos esta página', 'sercon-agro' ); ?></h1>
			<p><?php esc_html_e( 'Es posible que el enlace haya cambiado o que el producto ya no esté disponible. Prueba a buscarlo:', 'sercon-agro' ); ?></p>
			<?php
			/** Buscador (sustituible). @since 1.0.0 */
			do_action( 'sercon_agro_search_form' );
			?>
			<p class="sa-404__links">
				<a class="sa-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir al inicio', 'sercon-agro' ); ?></a>
				<?php if ( sercon_agro_is_woocommerce_active() ) : ?>
					<a class="sa-button sa-button--outline" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Ver la tienda', 'sercon-agro' ); ?></a>
				<?php endif; ?>
			</p>
		</section>
	</div>
	<?php
endif;

get_footer();
