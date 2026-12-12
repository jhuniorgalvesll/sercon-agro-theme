<?php
/**
 * Contenido de una página.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_show_title = ! empty( $args['show_title'] ) || ! isset( $args['show_title'] );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'sa-entry sa-entry--page' ); ?>>
	<?php if ( $sercon_agro_show_title ) : ?>
		<header class="sa-entry__header">
			<?php the_title( '<h1 class="sa-entry__title entry-title">', '</h1>' ); ?>
		</header>
	<?php endif; ?>
	<div class="sa-entry__content entry-content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<nav class="sa-page-links" aria-label="' . esc_attr__( 'Páginas', 'sercon-agro' ) . '">',
				'after'  => '</nav>',
			)
		);
		?>
	</div>
</article>
