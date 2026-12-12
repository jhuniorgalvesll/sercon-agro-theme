<?php
/**
 * Metadatos visibles de una entrada: autor, fecha de publicación y de
 * actualización (señales de autoría y vigencia útiles para GEO/AEO).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_published = get_the_date( DATE_W3C );
$sercon_agro_modified  = get_the_modified_date( DATE_W3C );
?>
<div class="sa-entry-meta">
	<span class="sa-entry-meta__author">
		<?php esc_html_e( 'Por', 'sercon-agro' ); ?>
		<a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" rel="author"><?php the_author(); ?></a>
	</span>
	<span class="sa-entry-meta__date">
		<?php esc_html_e( 'Publicado:', 'sercon-agro' ); ?>
		<time datetime="<?php echo esc_attr( $sercon_agro_published ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
	</span>
	<?php if ( get_the_modified_date( 'Ymd' ) > get_the_date( 'Ymd' ) ) : ?>
		<span class="sa-entry-meta__updated">
			<?php esc_html_e( 'Actualizado:', 'sercon-agro' ); ?>
			<time datetime="<?php echo esc_attr( $sercon_agro_modified ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>
		</span>
	<?php endif; ?>
</div>
