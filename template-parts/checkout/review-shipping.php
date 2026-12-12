<?php
/**
 * Fila de envío del resumen del checkout de 5 pasos.
 *
 * La empresa de transporte se elige en el paso 3; aquí solo se muestra la
 * elegida (sin botones de opción duplicados).
 *
 * @package SerconAgro
 * @var array  $available_methods Tarifas.
 * @var string $chosen_method     Tarifa elegida.
 * @var string $package_name      Nombre del paquete.
 * @var int    $index             Índice del paquete.
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_rate = isset( $available_methods[ $chosen_method ] ) ? $available_methods[ $chosen_method ] : null;
?>
<tr class="woocommerce-shipping-totals shipping">
	<th><?php echo wp_kses_post( $package_name ); ?></th>
	<td data-title="<?php echo esc_attr( $package_name ); ?>">
		<?php if ( $sercon_agro_rate ) : ?>
			<?php echo wp_kses_post( wc_cart_totals_shipping_method_label( $sercon_agro_rate ) ); ?>
			<input type="hidden" class="sa-review-shipping" value="<?php echo esc_attr( $sercon_agro_rate->get_id() ); ?>" />
		<?php elseif ( empty( $available_methods ) ) : ?>
			<?php esc_html_e( 'Sin opciones de envío para la ubicación elegida.', 'sercon-agro' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Elige la empresa de transporte en el paso 3.', 'sercon-agro' ); ?>
		<?php endif; ?>
	</td>
</tr>
