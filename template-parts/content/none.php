<?php
/**
 * Mensaje cuando no hay resultados.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sa-empty">
	<h2 class="sa-empty__title"><?php esc_html_e( 'No encontramos resultados', 'sercon-agro' ); ?></h2>
	<p><?php is_search() ? esc_html_e( 'Prueba con otras palabras o revisa la ortografía.', 'sercon-agro' ) : esc_html_e( 'Todavía no hay contenido publicado en esta sección.', 'sercon-agro' ); ?></p>
	<?php get_search_form(); ?>
</section>
