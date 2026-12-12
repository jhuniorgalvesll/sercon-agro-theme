<?php
/**
 * Barra de filtros del catálogo. En móviles se convierte en panel lateral.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?>
<aside id="sa-shop-filters" class="sa-shop__sidebar" aria-labelledby="sa-shop-filters-title">
	<div class="sa-shop__sidebar-header">
		<h2 id="sa-shop-filters-title" class="sa-shop__sidebar-title"><?php esc_html_e( 'Filtros', 'sercon-agro' ); ?></h2>
		<button type="button" class="sa-icon-button sa-filter-close">
			<?php sercon_agro_the_icon( 'close', 22 ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Cerrar filtros', 'sercon-agro' ); ?></span>
		</button>
	</div>
	<div class="sa-shop__sidebar-body">
		<?php dynamic_sidebar( 'sidebar-shop' ); ?>
	</div>
</aside>
