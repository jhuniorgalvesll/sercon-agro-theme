<?php
/**
 * Contenido de una entrada individual.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'sa-entry' ); ?>>
	<header class="sa-entry__header">
		<?php
		$sercon_agro_cats = get_the_category_list( ', ' );
		if ( $sercon_agro_cats ) {
			echo '<p class="sa-entry__cats">' . wp_kses_post( $sercon_agro_cats ) . '</p>';
		}
		the_title( '<h1 class="sa-entry__title entry-title">', '</h1>' );
		sercon_agro_part( 'content/entry-meta' );
		?>
	</header>

	<?php if ( has_post_thumbnail() ) : ?>
		<figure class="sa-entry__media">
			<?php
			the_post_thumbnail(
				'large',
				array(
					'fetchpriority' => 'high',
					'loading' => 'eager',
				)
			);
			?>
		</figure>
	<?php endif; ?>

	<div class="sa-entry__content entry-content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<nav class="sa-page-links" aria-label="' . esc_attr__( 'Páginas de la entrada', 'sercon-agro' ) . '">',
				'after'  => '</nav>',
			)
		);
		?>
	</div>

	<footer class="sa-entry__footer">
		<?php
		$sercon_agro_tags = get_the_tag_list( '<ul class="sa-tags"><li>', '</li><li>', '</li></ul>' );
		if ( $sercon_agro_tags && ! is_wp_error( $sercon_agro_tags ) ) {
			echo wp_kses_post( $sercon_agro_tags );
		}
		?>
	</footer>
</article>
