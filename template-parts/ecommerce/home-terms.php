<?php
/**
 * Portada: navegación por marcas o por cultivos.
 *
 * - Marcas: taxonomía nativa product_brand de WooCommerce (9.6+).
 * - Cultivos: atributo global de WooCommerce (por defecto pa_cultivo) o la
 *   taxonomía que registre un plugin (filtro sercon_agro_crop_taxonomy).
 *
 * Solo se muestra si la taxonomía existe y tiene términos con productos.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_section = isset( $args['section'] ) ? $args['section'] : 'brands';

if ( 'crops' === $sercon_agro_section ) {
	/**
	 * Taxonomía usada para "Compra por cultivo".
	 *
	 * @since 1.0.0
	 * @param string $taxonomy Taxonomía.
	 */
	$sercon_agro_taxonomy = apply_filters( 'sercon_agro_crop_taxonomy', 'pa_cultivo' );
	$sercon_agro_title    = __( 'Compra por cultivo', 'sercon-agro' );
} else {
	/**
	 * Taxonomía usada para "Marcas".
	 *
	 * @since 1.0.0
	 * @param string $taxonomy Taxonomía.
	 */
	$sercon_agro_taxonomy = apply_filters( 'sercon_agro_brand_taxonomy', 'product_brand' );
	$sercon_agro_title    = __( 'Marcas', 'sercon-agro' );
}

if ( ! taxonomy_exists( $sercon_agro_taxonomy ) ) {
	return;
}

$sercon_agro_terms = get_terms(
	array(
		'taxonomy'   => $sercon_agro_taxonomy,
		'hide_empty' => true,
		'number'     => 18,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);

if ( is_wp_error( $sercon_agro_terms ) || ! $sercon_agro_terms ) {
	return;
}

$sercon_agro_public = is_taxonomy_viewable( $sercon_agro_taxonomy );
?>
<section class="sa-section sa-home-terms sa-home-terms--<?php echo esc_attr( $sercon_agro_section ); ?>">
	<div class="sa-container">
		<div class="sa-section__header">
			<h2 class="sa-section__title"><?php echo esc_html( $sercon_agro_title ); ?></h2>
		</div>
		<ul class="sa-term-list">
			<?php foreach ( $sercon_agro_terms as $sercon_agro_term ) : ?>
				<?php
				$sercon_agro_thumb = absint( get_term_meta( $sercon_agro_term->term_id, 'thumbnail_id', true ) );
				if ( $sercon_agro_public ) {
					$sercon_agro_link = get_term_link( $sercon_agro_term );
				} else {
					// Atributo no público: enlace al filtro nativo del catálogo.
					$sercon_agro_link = add_query_arg( 'filter_' . wc_attribute_taxonomy_slug( $sercon_agro_taxonomy ), $sercon_agro_term->slug, wc_get_page_permalink( 'shop' ) );
				}
				if ( is_wp_error( $sercon_agro_link ) ) {
					continue;
				}
				?>
				<li>
					<a class="sa-term-chip<?php echo $sercon_agro_thumb ? ' has-image' : ''; ?>" href="<?php echo esc_url( $sercon_agro_link ); ?>">
						<?php
						if ( $sercon_agro_thumb ) {
							echo sercon_agro_image( $sercon_agro_thumb, 'thumbnail', false, $sercon_agro_term->name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapa.
							echo '<span class="screen-reader-text">' . esc_html( $sercon_agro_term->name ) . '</span>';
						} else {
							echo esc_html( $sercon_agro_term->name );
						}
						?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
