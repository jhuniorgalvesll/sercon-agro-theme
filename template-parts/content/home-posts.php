<?php
/**
 * Portada: últimas publicaciones del centro técnico / blog.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_query = new WP_Query(
	apply_filters(
		'sercon_agro_home_posts_query_args',
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	)
);

if ( ! $sercon_agro_query->have_posts() ) {
	return;
}

$sercon_agro_blog = (int) get_option( 'page_for_posts' );
?>
<section class="sa-section sa-home-posts">
	<div class="sa-container">
		<div class="sa-section__header">
			<h2 class="sa-section__title"><?php esc_html_e( 'Centro técnico', 'sercon-agro' ); ?></h2>
			<?php if ( $sercon_agro_blog ) : ?>
				<a class="sa-section__more" href="<?php echo esc_url( get_permalink( $sercon_agro_blog ) ); ?>"><?php esc_html_e( 'Ver todas las publicaciones', 'sercon-agro' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="sa-posts-grid">
			<?php
			while ( $sercon_agro_query->have_posts() ) {
				$sercon_agro_query->the_post();
				sercon_agro_part( 'content/card', array( 'heading' => 'h3' ) );
			}
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
