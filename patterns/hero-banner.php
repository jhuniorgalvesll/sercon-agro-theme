<?php
/**
 * Title: Banner comercial principal
 * Slug: sercon-agro/hero-banner
 * Categories: sercon-agro, banner
 * Keywords: banner, portada, campaña
 * Description: Banner a ancho completo con título, texto y botón. Añade una imagen de fondo propia.
 *
 * @package SerconAgro
 */

?>
<!-- wp:cover {"customOverlayColor":"#2BBE4B","dimRatio":100,"minHeight":380,"align":"full","layout":{"type":"constrained"}} -->
<div class="wp-block-cover alignfull" style="min-height:380px"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#2BBE4B"></span><div class="wp-block-cover__inner-container">
<!-- wp:heading {"level":1,"textColor":"ink"} -->
<h1 class="wp-block-heading has-ink-color has-text-color"><?php esc_html_e( 'Escribe aquí el título de la campaña', 'sercon-agro' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"ink"} -->
<p class="has-ink-color has-text-color"><?php esc_html_e( 'Describe la oferta o la línea de productos con información real y vigente.', 'sercon-agro' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"accent","textColor":"ink"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-text-color-color has-accent-background-color has-text-color has-background wp-element-button"><?php esc_html_e( 'Ver productos', 'sercon-agro' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div></div>
<!-- /wp:cover -->
