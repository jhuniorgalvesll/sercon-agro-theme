<?php
/**
 * Método de envío "Transportistas SERCON" (zonas de envío de WooCommerce).
 *
 * Genera una tarifa por cada transportista y modalidad que cubra el
 * departamento de destino. Usa la API nativa (WC_Shipping_Method::add_rate),
 * por lo que funciona igual en el checkout de bloques y en el clásico.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Método de envío.
 */
class Shipping_Method extends \WC_Shipping_Method {

	const METHOD_ID = 'sercon_carriers';

	/**
	 * Constructor.
	 *
	 * @param int $instance_id Instancia.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = static::METHOD_ID;
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'Transportistas SERCON', 'sercon-agro' );
		$this->method_description = __( 'Muestra las empresas de transporte configuradas en WooCommerce → Transportistas que cubren el departamento de destino.', 'sercon-agro' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->init();
	}

	/**
	 * Inicializa los ajustes de la instancia.
	 */
	private function init() {
		$this->instance_form_fields = array(
			'title'      => array(
				'title'   => __( 'Nombre interno', 'sercon-agro' ),
				'type'    => 'text',
				'default' => __( 'Transportistas SERCON', 'sercon-agro' ),
			),
			'tax_status' => array(
				'title'   => __( 'Estado del impuesto', 'sercon-agro' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'none',
				'options' => array(
					'taxable' => __( 'Imponible', 'sercon-agro' ),
					'none'    => _x( 'Ninguno', 'Tax status', 'sercon-agro' ),
				),
			),
		);
		$this->title      = $this->get_option( 'title', $this->method_title );
		$this->tax_status = $this->get_option( 'tax_status', 'none' );
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Etiquetas de modalidad.
	 *
	 * @param string $mode Modalidad.
	 * @return string
	 */
	public static function mode_label( $mode ) {
		return Carriers::MODE_HOME === $mode ? __( 'Entrega a domicilio', 'sercon-agro' ) : __( 'Recojo en agencia', 'sercon-agro' );
	}

	/**
	 * Etiquetas de pago del flete.
	 *
	 * @param string $freight Modalidad de pago.
	 * @return string
	 */
	public static function freight_label( $freight ) {
		switch ( $freight ) {
			case Carriers::FREIGHT_PREPAID:
				return __( 'Pagado en la tienda', 'sercon-agro' );
			case Carriers::FREIGHT_DESTINATION:
				return __( 'Pago en destino', 'sercon-agro' );
			default:
				return __( 'A coordinar', 'sercon-agro' );
		}
	}

	/**
	 * Nombre de la tarifa. Si el flete no se cobra en la tienda se indica en
	 * el propio nombre, porque WooCommerce muestra «Gratis» en las tarifas de 0.
	 *
	 * @param string $name   Transportista.
	 * @param array  $option Opción calculada por Carriers::options_for().
	 * @return string
	 */
	public static function rate_label( $name, array $option ) {
		/* translators: 1: carrier name, 2: delivery mode. */
		$label = sprintf( __( '%1$s — %2$s', 'sercon-agro' ), $name, self::mode_label( $option['mode'] ) );
		if ( Carriers::FREIGHT_DESTINATION === $option['freight'] ) {
			/* translators: %s: rate label. */
			$label = sprintf( __( '%s (flete: pago en destino)', 'sercon-agro' ), $label );
		} elseif ( Carriers::FREIGHT_COORDINATE === $option['freight'] ) {
			/* translators: %s: rate label. */
			$label = sprintf( __( '%s (flete: a coordinar)', 'sercon-agro' ), $label );
		}
		return $label;
	}

	/**
	 * Texto descriptivo de la tarifa.
	 *
	 * @param array $option Opción calculada por Carriers::options_for().
	 * @return string
	 */
	public static function describe( array $option ) {
		$parts = array();
		if ( Carriers::FREIGHT_DESTINATION === $option['freight'] ) {
			$parts[] = __( 'El flete se paga al recoger o recibir el pedido.', 'sercon-agro' );
		} elseif ( Carriers::FREIGHT_COORDINATE === $option['freight'] ) {
			$parts[] = __( 'El costo del envío se coordina contigo después de la compra.', 'sercon-agro' );
		}
		if ( '' !== $option['note'] ) {
			$parts[] = $option['note'];
		}
		return implode( ' ', $parts );
	}

	/**
	 * Calcula las tarifas.
	 *
	 * @param array $package Paquete.
	 */
	public function calculate_shipping( $package = array() ) {
		$country = isset( $package['destination']['country'] ) ? (string) $package['destination']['country'] : '';
		$state   = isset( $package['destination']['state'] ) ? (string) $package['destination']['state'] : '';

		foreach ( Carriers::options_for( Carriers::all(), $country, $state ) as $option ) {
			$carrier = $option['carrier'];
			$rate_id = $this->get_rate_id( $carrier['id'] . '-' . $option['mode'] );

			$this->add_rate(
				array(
					'id'        => $rate_id,
					'label'     => self::rate_label( $carrier['name'], $option ),
					'cost'      => $option['cost'],
					'package'   => false,
					'meta_data' => array(
						__( 'Transportista', 'sercon-agro' )   => $carrier['name'],
						__( 'Modalidad', 'sercon-agro' )       => self::mode_label( $option['mode'] ),
						__( 'Pago del flete', 'sercon-agro' )  => self::freight_label( $option['freight'] ),
						__( 'Tiempo estimado', 'sercon-agro' ) => '' !== $option['eta'] ? $option['eta'] : __( 'A confirmar', 'sercon-agro' ),
						'_sercon_carrier'                      => $carrier['id'],
						'_sercon_mode'                         => $option['mode'],
						'_sercon_freight'                      => $option['freight'],
					),
				)
			);

			if ( isset( $this->rates[ $rate_id ] ) ) {
				$this->rates[ $rate_id ]->set_description( self::describe( $option ) );
				$this->rates[ $rate_id ]->set_delivery_time( $option['eta'] );
			}
		}
	}
}
