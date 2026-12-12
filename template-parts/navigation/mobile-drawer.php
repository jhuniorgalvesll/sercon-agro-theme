<?php
/**
 * Panel lateral de navegación para móviles (diálogo accesible).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_tree = sercon_agro_is_woocommerce_active() ? sercon_agro_product_category_tree() : array();
?>
<div id="sa-drawer" class="sa-drawer" role="dialog" aria-modal="true" aria-labelledby="sa-drawer-title" hidden>
	<div class="sa-drawer__backdrop" data-sa-close></div>
	<div class="sa-drawer__panel">
		<div class="sa-drawer__header">
			<p id="sa-drawer-title" class="sa-drawer__title"><?php esc_html_e( 'Menú', 'sercon-agro' ); ?></p>
			<button type="button" class="sa-icon-button" data-sa-close>
				<?php sercon_agro_the_icon( 'close', 22 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Cerrar menú', 'sercon-agro' ); ?></span>
			</button>
		</div>
		<div class="sa-drawer__body">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => 'nav',
						'container_aria_label' => __( 'Menú principal', 'sercon-agro' ),
						'menu_class'     => 'sa-drawer__menu',
						'menu_id'        => 'sa-drawer-menu',
						'depth'          => 2,
						'fallback_cb'    => false,
					)
				);
			}

			if ( has_nav_menu( 'departments' ) ) {
				echo '<p class="sa-drawer__heading">' . esc_html__( 'Categorías', 'sercon-agro' ) . '</p>';
				wp_nav_menu(
					array(
						'theme_location' => 'departments',
						'container'      => false,
						'menu_class'     => 'sa-drawer__menu',
						'menu_id'        => 'sa-drawer-departments',
						'depth'          => 2,
						'fallback_cb'    => false,
					)
				);
			} elseif ( $sercon_agro_tree ) {
				echo '<p class="sa-drawer__heading">' . esc_html__( 'Categorías', 'sercon-agro' ) . '</p><ul class="sa-drawer__menu">';
				foreach ( $sercon_agro_tree as $sercon_agro_node ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $sercon_agro_node['term'] ) ), esc_html( $sercon_agro_node['term']->name ) );
				}
				echo '</ul>';
			}

			/** Contenido adicional del panel móvil. @since 1.0.0 */
			do_action( 'sercon_agro_mobile_drawer_content' );
			?>
		</div>
	</div>
</div>
