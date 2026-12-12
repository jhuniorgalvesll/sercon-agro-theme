<?php
/**
 * Barra superior: contacto y enlaces (izquierda), mensaje (centro) y redes
 * sociales (derecha). Cada elemento aparece solo si está configurado: el tema
 * no muestra teléfonos, cifras de seguidores ni datos de ejemplo.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_text     = (string) sercon_agro_option( 'topbar_text' );
$sercon_agro_contact  = (bool) sercon_agro_option( 'topbar_contact' );
$sercon_agro_phone    = $sercon_agro_contact ? (string) sercon_agro_option( 'contact_phone' ) : '';
$sercon_agro_email    = $sercon_agro_contact ? (string) sercon_agro_option( 'contact_email' ) : '';
$sercon_agro_whatsapp = $sercon_agro_contact ? sercon_agro_whatsapp_url() : '';
$sercon_agro_social   = sercon_agro_option( 'topbar_social' ) ? sercon_agro_social_links() : array();
$sercon_agro_has_menu = has_nav_menu( 'topbar' );

if ( '' === $sercon_agro_text && '' === $sercon_agro_phone && '' === $sercon_agro_email && '' === $sercon_agro_whatsapp && ! $sercon_agro_social && ! $sercon_agro_has_menu && ! has_action( 'sercon_agro_topbar_links' ) ) {
	return;
}
?>
<div class="sa-topbar">
	<div class="sa-container sa-topbar__inner">
		<div class="sa-topbar__links">
			<?php if ( '' !== $sercon_agro_phone ) : ?>
				<a class="sa-topbar__link" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $sercon_agro_phone ) ); ?>">
					<?php sercon_agro_the_icon( 'phone', 16 ); ?>
					<span><?php echo esc_html( $sercon_agro_phone ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( '' !== $sercon_agro_whatsapp ) : ?>
				<a class="sa-topbar__link" href="<?php echo esc_url( $sercon_agro_whatsapp ); ?>" target="_blank" rel="noopener">
					<?php sercon_agro_the_icon( 'whatsapp', 16 ); ?>
					<span><?php esc_html_e( 'WhatsApp', 'sercon-agro' ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( '' !== $sercon_agro_email ) : ?>
				<a class="sa-topbar__link sa-topbar__link--email" href="<?php echo esc_url( 'mailto:' . antispambot( $sercon_agro_email ) ); ?>">
					<?php sercon_agro_the_icon( 'mail', 16 ); ?>
					<span><?php echo esc_html( antispambot( $sercon_agro_email ) ); ?></span>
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

		<?php if ( '' !== $sercon_agro_text ) : ?>
			<p class="sa-topbar__text"><?php echo esc_html( $sercon_agro_text ); ?></p>
		<?php endif; ?>

		<?php if ( $sercon_agro_social ) : ?>
			<ul class="sa-topbar__social">
				<?php foreach ( $sercon_agro_social as $sercon_agro_key => $sercon_agro_network ) : ?>
					<li>
						<a href="<?php echo esc_url( $sercon_agro_network['url'] ); ?>" target="_blank" rel="noopener">
							<?php sercon_agro_the_icon( $sercon_agro_key, 16 ); ?>
							<span class="screen-reader-text">
								<?php
								/* translators: %s: social network name. */
								echo esc_html( sprintf( __( '%s (se abre en una pestaña nueva)', 'sercon-agro' ), $sercon_agro_network['label'] ) );
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</div>
