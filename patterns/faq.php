<?php
/**
 * Title: Preguntas frecuentes
 * Slug: sercon-agro/faq
 * Categories: sercon-agro, text
 * Keywords: faq, preguntas, respuestas, aeo
 * Description: Preguntas y respuestas visibles (bloque Detalles). Sustituye el texto por preguntas reales de tus clientes.
 *
 * @package SerconAgro
 */

?>
<!-- wp:group {"tagName":"section","layout":{"type":"constrained"}} -->
<section class="wp-block-group">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Preguntas frecuentes', 'sercon-agro' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:details {"className":"is-style-sa-faq"} -->
<details class="wp-block-details is-style-sa-faq"><summary><?php esc_html_e( 'Escribe una pregunta real de tus clientes', 'sercon-agro' ); ?></summary>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Escribe una respuesta breve y verificable. Enlaza a la política o documento que la respalde.', 'sercon-agro' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details {"className":"is-style-sa-faq"} -->
<details class="wp-block-details is-style-sa-faq"><summary><?php esc_html_e( 'Escribe otra pregunta frecuente', 'sercon-agro' ); ?></summary>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Respuesta directa en una o dos frases, con datos concretos (plazos, zonas, condiciones).', 'sercon-agro' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
</section>
<!-- /wp:group -->
