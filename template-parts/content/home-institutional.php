<?php
/**
 * Portada: información institucional verificable (datos del Personalizador).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_about   = (string) sercon_agro_option( 'about_text' );
$sercon_agro_legal   = (string) sercon_agro_option( 'company_legal_name' );
$sercon_agro_ruc     = (string) sercon_agro_option( 'company_ruc' );
$sercon_agro_address = (string) sercon_agro_option( 'contact_address' );
$sercon_agro_hours   = (string) sercon_agro_option( 'contact_hours' );

if ( '' === $sercon_agro_about && '' === $sercon_agro_legal ) {
	return;
}
?>
<section class="sa-section sa-institutional">
	<div class="sa-container sa-institutional__inner">
		<div>
			<h2 class="sa-section__title">
				<?php
				/* translators: %s: site name. */
				echo esc_html( sprintf( __( 'Sobre %s', 'sercon-agro' ), get_bloginfo( 'name' ) ) );
				?>
			</h2>
			<?php if ( '' !== $sercon_agro_about ) : ?>
				<p><?php echo esc_html( $sercon_agro_about ); ?></p>
			<?php endif; ?>
		</div>
		<dl class="sa-institutional__facts">
			<?php if ( '' !== $sercon_agro_legal ) : ?>
				<div><dt><?php esc_html_e( 'Razón social', 'sercon-agro' ); ?></dt><dd><?php echo esc_html( $sercon_agro_legal ); ?></dd></div>
			<?php endif; ?>
			<?php if ( '' !== $sercon_agro_ruc ) : ?>
				<div><dt><?php esc_html_e( 'RUC', 'sercon-agro' ); ?></dt><dd><?php echo esc_html( $sercon_agro_ruc ); ?></dd></div>
			<?php endif; ?>
			<?php if ( '' !== $sercon_agro_address ) : ?>
				<div><dt><?php esc_html_e( 'Dirección', 'sercon-agro' ); ?></dt><dd><?php echo nl2br( esc_html( $sercon_agro_address ) ); ?></dd></div>
			<?php endif; ?>
			<?php if ( '' !== $sercon_agro_hours ) : ?>
				<div><dt><?php esc_html_e( 'Horario', 'sercon-agro' ); ?></dt><dd><?php echo esc_html( $sercon_agro_hours ); ?></dd></div>
			<?php endif; ?>
		</dl>
	</div>
</section>
