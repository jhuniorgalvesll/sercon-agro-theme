<?php
/**
 * Portada: categorías destacadas (categorías reales de WooCommerce con
 * su imagen de categoría).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( ! sercon_agro_is_woocommerce_active() ) {
	return;
}

$sercon_agro_tree = sercon_agro_product_category_tree( 12 );
if ( ! $sercon_agro_tree ) {
	return;
}
?>
<section class="sa-section sa-home-cats">
	<div class="sa-container">
		<div class="sa-section__header">
			<h2 class="sa-section__title"><?php esc_html_e( 'Compra por categoría', 'sercon-agro' ); ?></h2>
			<a class="sa-section__more" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Ver todo el catálogo', 'sercon-agro' ); ?></a>
		</div>
		<ul class="sa-cat-grid">
			<?php foreach ( $sercon_agro_tree as $sercon_agro_node ) : ?>
				<?php
				$sercon_agro_term  = $sercon_agro_node['term'];
				$sercon_agro_thumb = absint( get_term_meta( $sercon_agro_term->term_id, 'thumbnail_id', true ) );
				?>
				<li class="sa-cat-grid__item">
					<a class="sa-cat-card" href="<?php echo esc_url( get_term_link( $sercon_agro_term ) ); ?>">
						<span class="sa-cat-card__media">
							<?php
							if ( $sercon_agro_thumb ) {
								echo sercon_agro_image( $sercon_agro_thumb, 'woocommerce_thumbnail', false, '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapa.
							} else {
								sercon_agro_the_icon( 'leaf', 40 );
							}
							?>
						</span>
						<span class="sa-cat-card__name"><?php echo esc_html( $sercon_agro_term->name ); ?></span>
						<span class="sa-cat-card__count">
							<?php
							/* translators: %s: number of products. */
							echo esc_html( sprintf( _n( '%s producto', '%s productos', $sercon_agro_term->count, 'sercon-agro' ), number_format_i18n( $sercon_agro_term->count ) ) );
							?>
						</span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
