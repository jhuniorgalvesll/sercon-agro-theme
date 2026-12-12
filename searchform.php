<?php
/**
 * Formulario de búsqueda de contenidos (get_search_form()).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_id = wp_unique_id( 'sa-s-' );
?>
<form role="search" method="get" class="sa-search sa-search--simple" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $sercon_agro_id ); ?>"><?php esc_html_e( 'Buscar', 'sercon-agro' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $sercon_agro_id ); ?>" class="sa-search__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Buscar…', 'sercon-agro' ); ?>">
	<button type="submit" class="sa-search__submit">
		<?php sercon_agro_the_icon( 'search', 20 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Buscar', 'sercon-agro' ); ?></span>
	</button>
</form>
