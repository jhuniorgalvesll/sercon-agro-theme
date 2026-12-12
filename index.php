<?php
/**
 * Plantilla de respaldo de la jerarquía de WordPress.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

$sercon_agro_location = is_singular() ? 'single' : 'archive';

if ( ! sercon_agro_elementor_location( $sercon_agro_location ) ) :
	?>
	<div class="sa-container sa-layout<?php echo is_singular() ? ' sa-layout--narrow' : ''; ?>">
		<div class="sa-layout__main">
			<?php
			if ( is_singular() ) {
				while ( have_posts() ) {
					the_post();
					sercon_agro_part( is_page() ? 'content/page' : 'content/single' );
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
				}
			} else {
				sercon_agro_part( 'content/archive-header' );
				if ( have_posts() ) {
					echo '<div class="sa-posts-grid">';
					while ( have_posts() ) {
						the_post();
						sercon_agro_part( 'content/card' );
					}
					echo '</div>';
					the_posts_pagination(
						array(
							'mid_size'           => 1,
							'prev_text'          => __( 'Anterior', 'sercon-agro' ),
							'next_text'          => __( 'Siguiente', 'sercon-agro' ),
							'screen_reader_text' => __( 'Navegación de entradas', 'sercon-agro' ),
						)
					);
				} else {
					sercon_agro_part( 'content/none' );
				}
			}
			?>
		</div>
	</div>
	<?php
endif;

get_footer();
