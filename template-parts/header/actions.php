<?php
/**
 * Accesos del header: Mi cuenta y carrito.
 * Ampliable con el filtro sercon_agro_header_actions.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_actions = array();

if ( sercon_agro_is_woocommerce_active() ) {
	if ( sercon_agro_option( 'header_account' ) ) {
		$sercon_agro_actions['account'] = array(
			'url'   => wc_get_page_permalink( 'myaccount' ),
			'icon'  => 'user',
			'label' => __( 'Mi cuenta', 'sercon-agro' ),
		);
	}
	if ( sercon_agro_option( 'header_cart' ) ) {
		$sercon_agro_actions['cart'] = array(
			'url'   => wc_get_cart_url(),
			'icon'  => 'cart',
			'label' => __( 'Carrito', 'sercon-agro' ),
		);
	}
}

/**
 * Filtra los accesos del header. Cada elemento: url, icon, label.
 * Útil para añadir "Comparar", "Pedido rápido", etc.
 *
 * @since 1.0.0
 * @param array $actions Accesos.
 */
$sercon_agro_actions = apply_filters( 'sercon_agro_header_actions', $sercon_agro_actions );

if ( ! $sercon_agro_actions ) {
	return;
}
?>
<div class="sa-header__actions">
	<?php foreach ( $sercon_agro_actions as $sercon_agro_key => $sercon_agro_action ) : ?>
		<a class="sa-header__action sa-header__action--<?php echo esc_attr( $sercon_agro_key ); ?>" href="<?php echo esc_url( $sercon_agro_action['url'] ); ?>">
			<span class="sa-header__action-icon">
				<?php sercon_agro_the_icon( $sercon_agro_action['icon'], 24 ); ?>
				<?php if ( 'cart' === $sercon_agro_key ) : ?>
					<?php
					// Valor del servidor; cart.js lo actualiza con la Store API en páginas cacheadas.
					$sercon_agro_count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
					?>
					<span class="sa-cart-count" data-count="<?php echo esc_attr( $sercon_agro_count ); ?>"><?php echo esc_html( $sercon_agro_count ); ?></span>
				<?php endif; ?>
			</span>
			<span class="sa-header__action-label"><?php echo esc_html( $sercon_agro_action['label'] ); ?></span>
		</a>
	<?php endforeach; ?>
</div>
