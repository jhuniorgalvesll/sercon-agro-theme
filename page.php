<?php
/**
 * Páginas (incluye carrito, checkout y Mi cuenta de WooCommerce).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! sercon_agro_elementor_location( 'single' ) ) :
	$sercon_agro_wide = sercon_agro_is_built_with_elementor() || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) );
	?>
	<div class="sa-container sa-layout<?php echo $sercon_agro_wide ? '' : ' sa-layout--page'; ?>">
		<?php
		while ( have_posts() ) {
			the_post();
			sercon_agro_part( 'content/page' );
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		}
		?>
	</div>
	<?php
endif;

get_footer();
