<?php
/**
 * Barra de navegación inferior fija (solo móviles).
 * Ampliable con el filtro sercon_agro_bottom_bar_items.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_items = array(
	'home' => array(
		'url'   => home_url( '/' ),
		'icon'  => 'home',
		'label' => __( 'Inicio', 'sercon-agro' ),
	),
);

if ( sercon_agro_is_woocommerce_active() ) {
	$sercon_agro_items['shop']    = array(
		'url'   => wc_get_page_permalink( 'shop' ),
		'icon'  => 'grid',
		'label' => __( 'Tienda', 'sercon-agro' ),
	);
	$sercon_agro_items['account'] = array(
		'url'   => wc_get_page_permalink( 'myaccount' ),
		'icon'  => 'user',
		'label' => __( 'Cuenta', 'sercon-agro' ),
	);
	$sercon_agro_items['cart']    = array(
		'url'   => wc_get_cart_url(),
		'icon'  => 'cart',
		'label' => __( 'Carrito', 'sercon-agro' ),
	);
}

/**
 * Filtra los accesos de la barra inferior móvil.
 *
 * @since 1.0.0
 * @param array $items Accesos (url, icon, label).
 */
$sercon_agro_items = apply_filters( 'sercon_agro_bottom_bar_items', $sercon_agro_items );

if ( count( $sercon_agro_items ) < 2 ) {
	return;
}
?>
<nav class="sa-bottom-bar" aria-label="<?php esc_attr_e( 'Accesos rápidos', 'sercon-agro' ); ?>">
	<?php foreach ( $sercon_agro_items as $sercon_agro_key => $sercon_agro_item ) : ?>
		<a class="sa-bottom-bar__item" href="<?php echo esc_url( $sercon_agro_item['url'] ); ?>">
			<span class="sa-bottom-bar__icon">
				<?php sercon_agro_the_icon( $sercon_agro_item['icon'], 22 ); ?>
				<?php if ( 'cart' === $sercon_agro_key ) : ?>
					<?php $sercon_agro_count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0; ?>
					<span class="sa-cart-count" data-count="<?php echo esc_attr( $sercon_agro_count ); ?>"><?php echo esc_html( $sercon_agro_count ); ?></span>
				<?php endif; ?>
			</span>
			<span><?php echo esc_html( $sercon_agro_item['label'] ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
