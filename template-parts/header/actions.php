<?php
/**
 * Accesos del header: Mi cuenta, Mis pedidos y carrito (cantidad y total).
 * Ampliable con el filtro sercon_agro_header_actions (p. ej. "Favoritos" o
 * "Comparar" si se instala un plugin que los ofrezca).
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
			'label' => is_user_logged_in() ? __( 'Mi cuenta', 'sercon-agro' ) : __( 'Ingresar', 'sercon-agro' ),
		);
	}
	if ( sercon_agro_option( 'header_orders' ) ) {
		$sercon_agro_actions['orders'] = array(
			'url'   => wc_get_account_endpoint_url( 'orders' ),
			'icon'  => 'package',
			'label' => __( 'Mis pedidos', 'sercon-agro' ),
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
 * La clave "cart" se muestra con cantidad y total.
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
		<?php if ( 'cart' === $sercon_agro_key ) : ?>
			<a class="sa-header__cart sa-header__action--cart" href="<?php echo esc_url( $sercon_agro_action['url'] ); ?>">
				<?php
				// Resumen del servidor; cart.js y los fragmentos de WooCommerce lo actualizan en páginas cacheadas.
				if ( function_exists( 'sercon_agro_cart_summary_html' ) ) {
					echo sercon_agro_cart_summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en la función.
				}
				$sercon_agro_count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
				?>
				<span class="sa-header__cart-icon">
					<?php sercon_agro_the_icon( 'cart', 24 ); ?>
					<span class="sa-cart-count" data-count="<?php echo esc_attr( $sercon_agro_count ); ?>" aria-hidden="true"><?php echo esc_html( $sercon_agro_count ); ?></span>
				</span>
			</a>
		<?php else : ?>
			<a class="sa-header__action sa-header__action--<?php echo esc_attr( $sercon_agro_key ); ?>" href="<?php echo esc_url( $sercon_agro_action['url'] ); ?>">
				<span class="sa-header__action-icon"><?php sercon_agro_the_icon( $sercon_agro_action['icon'], 24 ); ?></span>
				<span class="sa-header__action-label"><?php echo esc_html( $sercon_agro_action['label'] ); ?></span>
			</a>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
