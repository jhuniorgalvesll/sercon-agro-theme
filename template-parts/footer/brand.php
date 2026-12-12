<?php
/**
 * Footer: identidad institucional.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_about = (string) sercon_agro_option( 'about_text' );
$sercon_agro_legal = (string) sercon_agro_option( 'company_legal_name' );
$sercon_agro_ruc   = (string) sercon_agro_option( 'company_ruc' );
?>
<div class="sa-footer__brand">
	<p class="sa-footer__site-name">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
	</p>
	<?php if ( '' !== $sercon_agro_about ) : ?>
		<p><?php echo esc_html( $sercon_agro_about ); ?></p>
	<?php elseif ( get_bloginfo( 'description' ) ) : ?>
		<p><?php bloginfo( 'description' ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $sercon_agro_legal || '' !== $sercon_agro_ruc ) : ?>
		<p class="sa-footer__legal">
			<?php echo esc_html( $sercon_agro_legal ); ?>
			<?php if ( '' !== $sercon_agro_ruc ) : ?>
				<br><?php echo esc_html( sprintf( /* translators: %s: RUC number. */ __( 'RUC: %s', 'sercon-agro' ), $sercon_agro_ruc ) ); ?>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</div>
