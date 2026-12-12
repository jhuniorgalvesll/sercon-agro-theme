<?php
/**
 * Checkout de 5 pasos de SERCON Agro.
 *
 * Reemplaza (solo con el checkout de 5 pasos activo) a la plantilla
 * checkout/form-checkout.php de WooCommerce. Conserva todos sus hooks para
 * que plugins de pago, envío y campos sigan funcionando.
 *
 * Sin JavaScript se ve el formulario completo, de arriba abajo.
 *
 * @package SerconAgro
 * @var WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hooks nativos de WooCommerce.

do_action( 'woocommerce_before_checkout_form', $checkout );

// Si el registro está desactivado y se exige cuenta, no se puede comprar sin iniciar sesión.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'Debes iniciar sesión para finalizar la compra.', 'sercon-agro' ) ) );
	return;
}

$sercon_agro_steps = array(
	1 => __( 'Comprador', 'sercon-agro' ),
	2 => __( 'Ubicación', 'sercon-agro' ),
	3 => __( 'Transporte', 'sercon-agro' ),
	4 => __( 'Revisión', 'sercon-agro' ),
	5 => __( 'Pago', 'sercon-agro' ),
);
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout sa-msc" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Finalizar compra', 'sercon-agro' ); ?>" data-sa-step="1">

	<nav class="sa-msc__nav" aria-label="<?php esc_attr_e( 'Pasos de la compra', 'sercon-agro' ); ?>" hidden>
		<ol class="sa-msc__progress">
			<?php foreach ( $sercon_agro_steps as $sercon_agro_n => $sercon_agro_label ) : ?>
				<li class="sa-msc__progress-item" data-sa-step-item="<?php echo esc_attr( (string) $sercon_agro_n ); ?>">
					<button type="button" class="sa-msc__progress-button" data-sa-goto="<?php echo esc_attr( (string) $sercon_agro_n ); ?>" disabled>
						<span class="sa-msc__progress-number" aria-hidden="true"><?php echo esc_html( (string) $sercon_agro_n ); ?></span>
						<span class="sa-msc__progress-label"><?php echo esc_html( $sercon_agro_label ); ?></span>
						<span class="screen-reader-text sa-msc__progress-state"></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>

	<h2 class="sa-msc__title" tabindex="-1" hidden></h2>

	<?php if ( $checkout->get_checkout_fields() ) : ?>

		<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

		<div class="col2-set sa-msc__customer" id="customer_details">
			<div class="col-1 sa-msc__billing">
				<?php do_action( 'woocommerce_checkout_billing' ); ?>
			</div>

			<div class="col-2 sa-msc__shipping">
				<?php do_action( 'woocommerce_checkout_shipping' ); ?>
			</div>
		</div>

		<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

	<?php endif; ?>

	<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

	<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

	<div id="order_review" class="woocommerce-checkout-review-order sa-msc__review">
		<section class="sa-msc__panel sa-step-4" aria-labelledby="sa-msc-review-heading">
			<h3 id="sa-msc-review-heading" class="sa-msc-subtitle"><?php esc_html_e( 'Revisa tu pedido', 'sercon-agro' ); ?></h3>
			<div class="sa-msc-summary" data-sa-summary></div>
			<h3 class="sa-msc-subtitle"><?php esc_html_e( 'Productos', 'sercon-agro' ); ?></h3>
			<?php woocommerce_order_review(); ?>
		</section>

		<section class="sa-msc__panel sa-step-5" aria-labelledby="sa-msc-payment-heading">
			<h3 id="sa-msc-payment-heading" class="sa-msc-subtitle"><?php esc_html_e( 'Elige cómo pagar', 'sercon-agro' ); ?></h3>
			<p class="sa-msc__total" data-sa-total></p>
			<?php
			// El resumen ya se muestra en el paso 4: aquí solo el pago (y lo que agreguen otros plugins).
			$sercon_agro_review_priority = has_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review' );
			if ( false !== $sercon_agro_review_priority ) {
				remove_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review', $sercon_agro_review_priority );
			}
			do_action( 'woocommerce_checkout_order_review' );
			if ( false !== $sercon_agro_review_priority ) {
				add_action( 'woocommerce_checkout_order_review', 'woocommerce_order_review', $sercon_agro_review_priority );
			}
			?>
		</section>
	</div>

	<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

	<div class="sa-msc__actions" hidden>
		<button type="button" class="button sa-msc__prev"><?php esc_html_e( 'Anterior', 'sercon-agro' ); ?></button>
		<button type="button" class="button alt sa-msc__next"><?php esc_html_e( 'Continuar', 'sercon-agro' ); ?></button>
	</div>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
