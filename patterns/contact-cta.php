<?php
/**
 * Title: Asesoría y contacto
 * Slug: sercon-agro/contact-cta
 * Categories: sercon-agro, call-to-action
 * Keywords: contacto, asesoría, whatsapp
 * Description: Llamada a la acción para solicitar asesoría técnica.
 *
 * @package SerconAgro
 */

$sercon_agro_wa = function_exists( 'sercon_agro_whatsapp_url' ) ? sercon_agro_whatsapp_url() : '';
?>
<!-- wp:group {"tagName":"section","backgroundColor":"accent","className":"is-style-sa-card","layout":{"type":"constrained"}} -->
<section class="wp-block-group is-style-sa-card has-accent-background-color has-background">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( '¿Necesitas asesoría para elegir un producto?', 'sercon-agro' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Cuéntanos tu cultivo y el problema que quieres resolver.', 'sercon-agro' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"ink","textColor":"surface"} -->
<div class="wp-block-button"><a class="wp-block-button__link has-surface-color has-ink-background-color has-text-color has-background wp-element-button"<?php echo $sercon_agro_wa ? ' href="' . esc_url( $sercon_agro_wa ) . '"' : ''; ?>><?php esc_html_e( 'Escríbenos', 'sercon-agro' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</section>
<!-- /wp:group -->
