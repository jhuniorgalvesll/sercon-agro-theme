<?php
/**
 * Footer: redes, métodos de pago/envío reales, Libro de Reclamaciones y copyright.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_social   = sercon_agro_option( 'footer_social' ) ? sercon_agro_social_links() : array();
$sercon_agro_payments = ( sercon_agro_option( 'footer_payments' ) && function_exists( 'sercon_agro_enabled_payment_methods' ) ) ? sercon_agro_enabled_payment_methods() : array();
$sercon_agro_shipping = ( sercon_agro_option( 'footer_payments' ) && function_exists( 'sercon_agro_enabled_shipping_methods' ) ) ? sercon_agro_enabled_shipping_methods() : array();
$sercon_agro_libro    = sercon_agro_option( 'footer_reclamaciones' ) ? (string) sercon_agro_option( 'reclamaciones_url' ) : '';
$sercon_agro_text     = (string) sercon_agro_option( 'footer_copyright' );
$sercon_agro_text     = '' !== $sercon_agro_text ? $sercon_agro_text : get_bloginfo( 'name' );
?>
<div class="sa-footer__bottom">
	<div class="sa-container sa-footer__bottom-inner">
		<?php if ( $sercon_agro_payments || $sercon_agro_shipping ) : ?>
			<div class="sa-footer__methods">
				<?php if ( $sercon_agro_payments ) : ?>
					<p><strong><?php esc_html_e( 'Medios de pago:', 'sercon-agro' ); ?></strong> <?php echo esc_html( implode( ' · ', $sercon_agro_payments ) ); ?></p>
				<?php endif; ?>
				<?php if ( $sercon_agro_shipping ) : ?>
					<p><strong><?php esc_html_e( 'Envíos:', 'sercon-agro' ); ?></strong> <?php echo esc_html( implode( ' · ', $sercon_agro_shipping ) ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $sercon_agro_social ) : ?>
			<ul class="sa-social" aria-label="<?php esc_attr_e( 'Redes sociales', 'sercon-agro' ); ?>">
				<?php foreach ( $sercon_agro_social as $sercon_agro_key => $sercon_agro_network ) : ?>
					<li>
						<a href="<?php echo esc_url( $sercon_agro_network['url'] ); ?>" rel="noopener me" target="_blank">
							<?php sercon_agro_the_icon( $sercon_agro_key, 20 ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $sercon_agro_network['label'] ); ?> <?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( '' !== $sercon_agro_libro ) : ?>
			<a class="sa-reclamaciones" href="<?php echo esc_url( $sercon_agro_libro ); ?>">
				<?php sercon_agro_the_icon( 'book', 22 ); ?>
				<span><?php esc_html_e( 'Libro de Reclamaciones', 'sercon-agro' ); ?></span>
			</a>
		<?php endif; ?>

		<p class="sa-footer__copyright">
			&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $sercon_agro_text ); ?>
		</p>
		<?php
		/** Contenido adicional en la franja inferior del footer. @since 1.0.0 */
		do_action( 'sercon_agro_footer_bottom' );
		?>
	</div>
</div>
