<?php
/**
 * Botón «Categorías» y megamenú vertical (escritorio).
 *
 * Contenido: menú «Menú de categorías (megamenú)» o, si no existe, las
 * categorías de productos. Ver sercon_agro_mega_menu_tree().
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Muestra el botón «Categorías». Por defecto, solo si hay categorías o menú.
 * Devuelve true si un plugin rellena el megamenú con la acción sercon_agro_mega_menu.
 *
 * @since 1.3.0
 * @param bool $show Mostrar.
 */
if ( ! apply_filters( 'sercon_agro_show_departments', (bool) sercon_agro_mega_menu_tree() ) ) {
	return;
}
?>
<div class="sa-departments">
	<button type="button" class="sa-departments__toggle" aria-expanded="false" aria-controls="sa-mega-menu">
		<?php sercon_agro_the_icon( 'lines', 20 ); ?>
		<span class="sa-departments__label"><?php esc_html_e( 'Categorías', 'sercon-agro' ); ?></span>
		<?php sercon_agro_the_icon( 'chevron', 16 ); ?>
	</button>
	<div id="sa-mega-menu" class="sa-mega-menu" hidden>
		<div class="sa-mega-menu__inner">
			<?php
			/**
			 * Contenido del megamenú. Por defecto: lista vertical de categorías
			 * con su panel de subcategorías.
			 *
			 * @since 1.0.0
			 */
			do_action( 'sercon_agro_mega_menu' );
			?>
		</div>
	</div>
</div>
