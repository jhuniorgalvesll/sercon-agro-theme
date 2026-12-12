<?php
/**
 * Encabezado (H1) de vistas de listado.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( is_search() ) {
	/* translators: %s: search query. */
	$sercon_agro_title = sprintf( __( 'Resultados para "%s"', 'sercon-agro' ), get_search_query() );
	$sercon_agro_desc  = '';
} elseif ( is_home() && ! is_front_page() ) {
	$sercon_agro_title = get_the_title( (int) get_option( 'page_for_posts' ) );
	$sercon_agro_desc  = '';
} elseif ( is_home() ) {
	$sercon_agro_title = __( 'Blog', 'sercon-agro' );
	$sercon_agro_desc  = '';
} else {
	$sercon_agro_title = get_the_archive_title();
	$sercon_agro_desc  = get_the_archive_description();
}
?>
<header class="sa-archive-header">
	<h1 class="sa-archive-header__title"><?php echo esc_html( wp_strip_all_tags( $sercon_agro_title ) ); ?></h1>
	<?php if ( $sercon_agro_desc ) : ?>
		<div class="sa-archive-header__desc"><?php echo wp_kses_post( $sercon_agro_desc ); ?></div>
	<?php endif; ?>
</header>
