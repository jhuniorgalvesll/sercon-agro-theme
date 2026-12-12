<?php
/**
 * Método de pago Transferencia bancaria (hasta 3 cuentas).
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Transferencia bancaria (hasta 3 cuentas).
 */
class Gateway_Transfer extends Manual_Gateway {

	const ACCOUNTS = 3;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id                 = 'sercon_transfer';
		$this->method_title       = __( 'Transferencia bancaria (SERCON)', 'sercon-agro' );
		$this->method_description = __( 'Muestra tus cuentas bancarias con CCI; el cliente registra el número de operación y puede adjuntar la constancia. El pedido queda «En espera» hasta que verifiques el pago.', 'sercon-agro' );
		parent::__construct();
	}

	/**
	 * Ajustes.
	 */
	public function init_form_fields() {
		$fields = $this->common_fields( __( 'Transferencia bancaria', 'sercon-agro' ) );
		for ( $i = 1; $i <= self::ACCOUNTS; $i++ ) {
			$fields[ 'account_' . $i ] = array(
				/* translators: %d: account number (1-3). */
				'title' => sprintf( __( 'Cuenta %d', 'sercon-agro' ), $i ),
				'type'  => 'title',
			);
			$fields[ 'bank_' . $i ]   = array(
				'title' => __( 'Banco', 'sercon-agro' ),
				'type'  => 'text',
			);
			$fields[ 'holder_' . $i ] = array(
				'title' => __( 'Titular de la cuenta', 'sercon-agro' ),
				'type'  => 'text',
			);
			$fields[ 'number_' . $i ] = array(
				'title' => __( 'Número de cuenta', 'sercon-agro' ),
				'type'  => 'text',
			);
			$fields[ 'cci_' . $i ]    = array(
				'title' => __( 'CCI (código de cuenta interbancario)', 'sercon-agro' ),
				'type'  => 'text',
			);
		}
		$this->form_fields = $fields;
	}

	/**
	 * Cuentas completas.
	 *
	 * @return array[]
	 */
	public function accounts() {
		$out = array();
		for ( $i = 1; $i <= self::ACCOUNTS; $i++ ) {
			$account = array(
				'bank'   => trim( (string) $this->get_option( 'bank_' . $i ) ),
				'holder' => trim( (string) $this->get_option( 'holder_' . $i ) ),
				'number' => trim( (string) $this->get_option( 'number_' . $i ) ),
				'cci'    => trim( (string) $this->get_option( 'cci_' . $i ) ),
			);
			if ( '' !== $account['bank'] && ( '' !== $account['number'] || '' !== $account['cci'] ) ) {
				$out[] = $account;
			}
		}
		return $out;
	}

	/**
	 * ¿Configurado?
	 *
	 * @return bool
	 */
	protected function is_configured() {
		return (bool) $this->accounts();
	}

	/**
	 * Datos de pago.
	 *
	 * @return array[]
	 */
	public function payment_rows() {
		$rows = array();
		foreach ( $this->accounts() as $account ) {
			$rows[] = array( __( 'Banco', 'sercon-agro' ), '<strong>' . esc_html( $account['bank'] ) . '</strong>' );
			$rows[] = array( __( 'Titular', 'sercon-agro' ), esc_html( $account['holder'] ) );
			$rows[] = array( __( 'Número de cuenta', 'sercon-agro' ), esc_html( $account['number'] ) );
			$rows[] = array( __( 'CCI', 'sercon-agro' ), esc_html( $account['cci'] ) );
		}
		return $rows;
	}
}
