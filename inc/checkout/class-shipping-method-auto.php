<?php
/**
 * Método de envío global «Transportistas SERCON (todo el Perú)».
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Igual que Shipping_Method, pero sin zonas: WooCommerce lo calcula para
 * cualquier dirección. Solo está activo cuando Shipping_Auto::active().
 */
class Shipping_Method_Auto extends Shipping_Method {

	const METHOD_ID = Shipping_Auto::METHOD_ID;

	/**
	 * Constructor.
	 *
	 * @param int $instance_id No se usa (método sin zonas).
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( 0 );
		$this->method_title       = __( 'Transportistas SERCON (todo el Perú)', 'sercon-agro' );
		$this->method_description = __( 'Se activa solo cuando «Transportistas SERCON» no está agregado a ninguna zona de envío, para que el checkout siempre muestre las empresas de transporte. Se configura en WooCommerce → Checkout y transportistas.', 'sercon-agro' );
		$this->supports           = array();
		$this->availability       = 'specific';
		$this->countries          = array( 'PE' );
		$this->enabled            = Shipping_Auto::active() ? 'yes' : 'no';
	}

	/**
	 * El estado no depende de un ajuste guardado del método, sino de
	 * Shipping_Auto::active().
	 */
	public function init_settings() {
		parent::init_settings();
		$this->enabled = Shipping_Auto::active() ? 'yes' : 'no';
	}
}
