<?php
/**
 * Footer: contacto (solo datos configurados por el administrador).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_phone   = (string) sercon_agro_option( 'contact_phone' );
$sercon_agro_email   = (string) sercon_agro_option( 'contact_email' );
$sercon_agro_address = (string) sercon_agro_option( 'contact_address' );
$sercon_agro_hours   = (string) sercon_agro_option( 'contact_hours' );
$sercon_agro_wa      = sercon_agro_whatsapp_url();

if ( '' === $sercon_agro_phone . $sercon_agro_email . $sercon_agro_address . $sercon_agro_hours . $sercon_agro_wa ) {
	return;
}
?>
<div class="sa-footer__contact">
	<h2 class="sa-footer__title"><?php esc_html_e( 'Contacto', 'sercon-agro' ); ?></h2>
	<address>
		<ul class="sa-footer__contact-list">
			<?php if ( $sercon_agro_phone ) : ?>
				<li><?php sercon_agro_the_icon( 'phone', 18 ); ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $sercon_agro_phone ) ); ?>"><?php echo esc_html( $sercon_agro_phone ); ?></a></li>
			<?php endif; ?>
			<?php if ( $sercon_agro_wa ) : ?>
				<li><?php sercon_agro_the_icon( 'whatsapp', 18 ); ?><a href="<?php echo esc_url( $sercon_agro_wa ); ?>" rel="noopener" target="_blank"><?php esc_html_e( 'WhatsApp', 'sercon-agro' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span></a></li>
			<?php endif; ?>
			<?php if ( $sercon_agro_email && is_email( $sercon_agro_email ) ) : ?>
				<li><?php sercon_agro_the_icon( 'mail', 18 ); ?><a href="<?php echo esc_url( 'mailto:' . antispambot( $sercon_agro_email ) ); ?>"><?php echo esc_html( antispambot( $sercon_agro_email ) ); ?></a></li>
			<?php endif; ?>
			<?php if ( $sercon_agro_address ) : ?>
				<li><?php sercon_agro_the_icon( 'pin', 18 ); ?><span><?php echo nl2br( esc_html( $sercon_agro_address ) ); ?></span></li>
			<?php endif; ?>
			<?php if ( $sercon_agro_hours ) : ?>
				<li><?php sercon_agro_the_icon( 'clock', 18 ); ?><span><?php echo esc_html( $sercon_agro_hours ); ?></span></li>
			<?php endif; ?>
		</ul>
	</address>
</div>
