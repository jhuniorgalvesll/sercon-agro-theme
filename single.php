<?php
/**
 * Entradas individuales (blog / centro técnico).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! sercon_agro_elementor_location( 'single' ) ) :
	?>
	<div class="sa-container sa-layout<?php echo is_active_sidebar( 'sidebar-blog' ) ? ' sa-layout--sidebar' : ' sa-layout--narrow'; ?>">
		<div class="sa-layout__main">
			<?php
			while ( have_posts() ) {
				the_post();
				sercon_agro_part( 'content/single' );
				the_post_navigation(
					array(
						'prev_text' => '<span class="sa-post-nav__label">' . esc_html__( 'Anterior', 'sercon-agro' ) . '</span> %title',
						'next_text' => '<span class="sa-post-nav__label">' . esc_html__( 'Siguiente', 'sercon-agro' ) . '</span> %title',
					)
				);
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
			}
			?>
		</div>
		<?php get_sidebar(); ?>
	</div>
	<?php
endif;

get_footer();
