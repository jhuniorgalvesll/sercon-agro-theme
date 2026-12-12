<?php
/**
 * Botón "Categorías" y panel del megamenú (escritorio).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( ! has_nav_menu( 'departments' ) && ! sercon_agro_product_category_tree() ) {
	return;
}
?>
<div class="sa-departments">
	<button type="button" class="sa-departments__toggle" aria-expanded="false" aria-controls="sa-mega-menu">
		<?php sercon_agro_the_icon( 'lines', 20 ); ?>
		<span class="sa-departments__label"><?php esc_html_e( 'Todas las categorías', 'sercon-agro' ); ?></span>
		<?php sercon_agro_the_icon( 'chevron', 16 ); ?>
	</button>
	<div id="sa-mega-menu" class="sa-mega-menu" hidden>
		<div class="sa-mega-menu__inner">
			<?php
			/**
			 * Contenido del megamenú. Por defecto: menú "departments" o, si no
			 * existe, el árbol de categorías de WooCommerce.
			 *
			 * @since 1.0.0
			 */
			do_action( 'sercon_agro_mega_menu' );
			?>
		</div>
	</div>
</div>
