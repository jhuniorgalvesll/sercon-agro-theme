<?php
/**
 * Método de pago Yape.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Yape.
 */
class Gateway_Yape extends Manual_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'sercon_yape';
		$this->method_title       = __( 'Yape', 'sercon-agro' );
		$this->method_description = __( 'El cliente paga con Yape (número o QR), registra el número de operación y puede adjuntar la captura. El pedido queda «En espera» hasta que verifiques el pago.', 'sercon-agro' );
		parent::__construct();
	}

	/**
	 * Ajustes.
	 */
	public function init_form_fields() {
		$this->form_fields = array_merge(
			$this->common_fields( __( 'Yape', 'sercon-agro' ) ),
			array(
				'phone'  => array(
					'title'       => __( 'Número de Yape', 'sercon-agro' ),
					'type'        => 'text',
					'description' => __( 'Celular asociado a la cuenta de Yape de la tienda.', 'sercon-agro' ),
				),
				'holder' => array(
					'title' => __( 'Titular de la cuenta', 'sercon-agro' ),
					'type'  => 'text',
				),
				'qr'     => array(
					'title'       => __( 'Imagen del QR (URL)', 'sercon-agro' ),
					'type'        => 'url',
					'description' => __( 'Sube la imagen del QR en Medios → Añadir nuevo y pega aquí su URL. Debe estar en este sitio.', 'sercon-agro' ),
				),
			)
		);
	}

	/**
	 * URL del QR solo si pertenece a este sitio.
	 *
	 * @return string
	 */
	public function qr_url() {
		$url = esc_url_raw( (string) $this->get_option( 'qr' ) );
		if ( '' === $url ) {
			return '';
		}
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return wp_parse_url( $url, PHP_URL_HOST ) === $host ? $url : '';
	}

	/**
	 * ¿Configurado?
	 *
	 * @return bool
	 */
	protected function is_configured() {
		return '' !== trim( (string) $this->get_option( 'holder' ) ) && ( '' !== trim( (string) $this->get_option( 'phone' ) ) || '' !== $this->qr_url() );
	}

	/**
	 * Datos de pago.
	 *
	 * @return array[]
	 */
	public function payment_rows() {
		return array(
			array( __( 'Número de Yape', 'sercon-agro' ), esc_html( (string) $this->get_option( 'phone' ) ) ),
			array( __( 'Titular', 'sercon-agro' ), esc_html( (string) $this->get_option( 'holder' ) ) ),
		);
	}

	/**
	 * QR.
	 */
	protected function extra_html() {
		$qr = $this->qr_url();
		if ( '' !== $qr ) {
			echo '<figure class="sa-pay__qr"><img src="' . esc_url( $qr ) . '" alt="' . esc_attr__( 'Código QR de Yape de la tienda', 'sercon-agro' ) . '" width="200" height="200" loading="lazy" /><figcaption>' . esc_html__( 'Escanea el QR desde tu app Yape.', 'sercon-agro' ) . '</figcaption></figure>';
		}
	}
}
