<?php
/**
 * Lado derecho de la barra de navegación: menú "Enlaces a la derecha del
 * menú principal" y botón destacado (Personalizador → Barra superior y header).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_cta_url   = (string) sercon_agro_option( 'header_cta_url' );
$sercon_agro_cta_label = (string) sercon_agro_option( 'header_cta_label' );
$sercon_agro_cta_icon  = 'chat';
$sercon_agro_external  = false;

if ( '' === $sercon_agro_cta_url ) {
	$sercon_agro_cta_url  = sercon_agro_whatsapp_url();
	$sercon_agro_cta_icon = 'whatsapp';
	$sercon_agro_external = '' !== $sercon_agro_cta_url;
}
if ( '' === $sercon_agro_cta_label ) {
	$sercon_agro_cta_label = __( 'Contáctanos', 'sercon-agro' );
}

$sercon_agro_has_menu = has_nav_menu( 'header_secondary' );

if ( ! $sercon_agro_has_menu && '' === $sercon_agro_cta_url ) {
	return;
}
?>
<div class="sa-nav__end">
	<?php
	if ( $sercon_agro_has_menu ) {
		wp_nav_menu(
			array(
				'theme_location' => 'header_secondary',
				'container'      => false,
				'menu_class'     => 'sa-menu sa-menu--secondary',
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
	}
	?>
	<?php if ( '' !== $sercon_agro_cta_url ) : ?>
		<a class="sa-nav__cta" href="<?php echo esc_url( $sercon_agro_cta_url ); ?>"<?php echo $sercon_agro_external ? ' target="_blank" rel="noopener"' : ''; ?>>
			<?php sercon_agro_the_icon( $sercon_agro_cta_icon, 20 ); ?>
			<span><?php echo esc_html( $sercon_agro_cta_label ); ?></span>
			<?php if ( $sercon_agro_external ) : ?>
				<span class="screen-reader-text"><?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span>
			<?php endif; ?>
		</a>
	<?php endif; ?>
</div>
