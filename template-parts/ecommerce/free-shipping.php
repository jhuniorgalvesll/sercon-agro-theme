<?php
/**
 * Progreso hacia el envío gratuito (importe real configurado en WooCommerce).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_remaining = isset( $args['remaining'] ) ? (float) $args['remaining'] : 0;
$sercon_agro_percent   = isset( $args['percent'] ) ? absint( $args['percent'] ) : 0;
?>
<div class="sa-free-shipping">
	<p class="sa-free-shipping__text">
		<?php
		if ( $sercon_agro_remaining > 0 ) {
			printf(
				/* translators: %s: remaining amount. */
				esc_html__( 'Te faltan %s para obtener envío gratis.', 'sercon-agro' ),
				wp_kses_post( wc_price( $sercon_agro_remaining ) )
			);
		} else {
			esc_html_e( '¡Tu pedido califica para envío gratis!', 'sercon-agro' );
		}
		?>
	</p>
	<div class="sa-free-shipping__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $sercon_agro_percent ); ?>" aria-label="<?php esc_attr_e( 'Progreso hacia el envío gratis', 'sercon-agro' ); ?>">
		<span style="width:<?php echo esc_attr( $sercon_agro_percent ); ?>%"></span>
	</div>
</div>
