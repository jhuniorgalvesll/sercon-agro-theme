<?php
/**
 * Title: Navegación por necesidades agrícolas
 * Slug: sercon-agro/needs-navigation
 * Categories: sercon-agro, call-to-action
 * Keywords: nutrición vegetal, protección vegetal, cultivos, categorías
 * Description: Accesos a líneas de producto (nutrición, protección, semillas...). Enlaza cada botón a la categoría real correspondiente.
 *
 * @package SerconAgro
 */

$sercon_agro_needs = array(
	__( 'Nutrición vegetal', 'sercon-agro' ),
	__( 'Protección vegetal', 'sercon-agro' ),
	__( 'Semillas', 'sercon-agro' ),
	__( 'Bioestimulantes', 'sercon-agro' ),
);
?>
<!-- wp:group {"tagName":"section","align":"wide","layout":{"type":"constrained","contentSize":"100%"}} -->
<section class="wp-block-group alignwide">
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( '¿Qué necesita tu cultivo?', 'sercon-agro' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:columns -->
<div class="wp-block-columns">
<?php foreach ( $sercon_agro_needs as $sercon_agro_need ) : ?>
<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"is-style-sa-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-sa-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php echo esc_html( $sercon_agro_need ); ?></h3>
<!-- /wp:heading -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Ver productos', 'sercon-agro' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:column -->
<?php endforeach; ?>
</div>
<!-- /wp:columns -->
</section>
<!-- /wp:group -->
