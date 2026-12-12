<?php
/**
 * Barra superior: mensaje, contacto y enlaces configurables.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_text  = (string) sercon_agro_option( 'topbar_text' );
$sercon_agro_phone = (string) sercon_agro_option( 'contact_phone' );
$sercon_agro_has_menu = has_nav_menu( 'topbar' );

if ( '' === $sercon_agro_text && '' === $sercon_agro_phone && ! $sercon_agro_has_menu ) {
	return;
}
?>
<div class="sa-topbar">
	<div class="sa-container sa-topbar__inner">
		<?php if ( '' !== $sercon_agro_text ) : ?>
			<p class="sa-topbar__text"><?php echo esc_html( $sercon_agro_text ); ?></p>
		<?php endif; ?>
		<div class="sa-topbar__links">
			<?php if ( '' !== $sercon_agro_phone ) : ?>
				<a class="sa-topbar__phone" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $sercon_agro_phone ) ); ?>">
					<?php sercon_agro_the_icon( 'phone', 16 ); ?>
					<span><?php echo esc_html( $sercon_agro_phone ); ?></span>
				</a>
			<?php endif; ?>
			<?php
			if ( $sercon_agro_has_menu ) {
				wp_nav_menu(
					array(
						'theme_location' => 'topbar',
						'container'      => false,
						'menu_class'     => 'sa-topbar__menu',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			}
			/** Contenido adicional de la barra superior. @since 1.0.0 */
			do_action( 'sercon_agro_topbar_links' );
			?>
		</div>
	</div>
</div>
