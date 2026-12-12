<?php
/**
 * Buscador nativo del header.
 * Con WooCommerce busca productos (post_type=product) y permite filtrar por
 * categoría. Sustituible mediante la acción sercon_agro_search_form
 * (p. ej. por SERCON Smart Search).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_is_shop = sercon_agro_is_woocommerce_active();
$sercon_agro_tree    = $sercon_agro_is_shop ? sercon_agro_product_category_tree( 20 ) : array();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Solo lectura para rellenar el formulario.
$sercon_agro_current = isset( $_GET['sa_cat'] ) ? sanitize_title( wp_unslash( $_GET['sa_cat'] ) ) : '';
$sercon_agro_id      = wp_unique_id( 'sa-search-' );
?>
<form role="search" method="get" class="sa-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<?php if ( $sercon_agro_tree ) : ?>
		<label class="screen-reader-text" for="<?php echo esc_attr( $sercon_agro_id ); ?>-cat"><?php esc_html_e( 'Categoría', 'sercon-agro' ); ?></label>
		<select class="sa-search__cat" id="<?php echo esc_attr( $sercon_agro_id ); ?>-cat" name="sa_cat">
			<option value=""><?php esc_html_e( 'Todas', 'sercon-agro' ); ?></option>
			<?php foreach ( $sercon_agro_tree as $sercon_agro_node ) : ?>
				<option value="<?php echo esc_attr( $sercon_agro_node['term']->slug ); ?>" <?php selected( $sercon_agro_current, $sercon_agro_node['term']->slug ); ?>><?php echo esc_html( $sercon_agro_node['term']->name ); ?></option>
			<?php endforeach; ?>
		</select>
	<?php endif; ?>
	<label class="screen-reader-text" for="<?php echo esc_attr( $sercon_agro_id ); ?>"><?php echo $sercon_agro_is_shop ? esc_html__( 'Buscar productos', 'sercon-agro' ) : esc_html__( 'Buscar', 'sercon-agro' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $sercon_agro_id ); ?>" class="sa-search__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo $sercon_agro_is_shop ? esc_attr__( 'Buscar productos, cultivos o ingredientes…', 'sercon-agro' ) : esc_attr__( 'Buscar…', 'sercon-agro' ); ?>" autocomplete="off">
	<?php if ( $sercon_agro_is_shop ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button type="submit" class="sa-search__submit">
		<?php sercon_agro_the_icon( 'search', 20 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Buscar', 'sercon-agro' ); ?></span>
	</button>
</form>
