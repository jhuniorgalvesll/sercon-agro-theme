<?php
/**
 * Muestra los datos de transporte, destinatario y pago en el pedido
 * (administración), en la confirmación, en «Mi cuenta» y en los correos.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Presentación de datos del pedido.
 */
final class Order_Display {

	const META_OPERATION = '_sercon_payment_operation';

	/**
	 * Engancha todo.
	 */
	public static function register() {
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'admin' ) );
		add_action( 'woocommerce_order_details_after_customer_details', array( __CLASS__, 'customer' ) );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email' ), 15, 3 );
	}

	/**
	 * Filas de transporte y destinatario.
	 *
	 * @param WC_Order $order Pedido.
	 * @return array[] [ etiqueta, valor ].
	 */
	public static function shipping_rows( WC_Order $order ) {
		$mode = (string) $order->get_meta( '_sercon_shipping_mode' );
		if ( '' === $mode ) {
			return array();
		}
		$doc_types = Multistep::recipient_document_options() + Fields::document_options();
		$doc_type  = (string) $order->get_meta( '_sercon_recipient_doc_type' );
		$doc       = (string) $order->get_meta( '_sercon_recipient_doc' );
		$labels    = array(
			Multistep::MODE_AGENCY => __( 'Recojo en agencia', 'sercon-agro' ),
			Multistep::MODE_HOME   => __( 'Entrega a domicilio', 'sercon-agro' ),
			Multistep::MODE_PICKUP => __( 'Recojo en tienda', 'sercon-agro' ),
		);

		$rows = array(
			array( __( 'Empresa de transporte', 'sercon-agro' ), (string) $order->get_meta( '_sercon_carrier_name' ) ),
			array( __( 'Modalidad', 'sercon-agro' ), isset( $labels[ $mode ] ) ? $labels[ $mode ] : $mode ),
		);
		if ( Multistep::MODE_AGENCY === $mode ) {
			$rows[] = array( __( 'Agencia de destino', 'sercon-agro' ), (string) $order->get_meta( '_sercon_agency_name' ) );
			$rows[] = array( __( 'Dirección de la agencia', 'sercon-agro' ), (string) $order->get_meta( '_sercon_agency_address' ) );
			$rows[] = array( __( 'Horario de la agencia', 'sercon-agro' ), (string) $order->get_meta( '_sercon_agency_hours' ) );
		} elseif ( Multistep::MODE_HOME === $mode ) {
			$rows[] = array( __( 'Dirección exacta del domicilio', 'sercon-agro' ), (string) $order->get_meta( '_sercon_delivery_address' ) );
			$rows[] = array( __( 'Referencia 1', 'sercon-agro' ), (string) $order->get_meta( '_sercon_delivery_reference' ) );
			$rows[] = array( __( 'Referencia 2', 'sercon-agro' ), (string) $order->get_meta( '_sercon_delivery_reference_2' ) );
		}
		if ( Multistep::MODE_PICKUP !== $mode ) {
			$rows[] = array( __( 'Destinatario', 'sercon-agro' ), (string) $order->get_meta( '_sercon_recipient_name' ) . ( 'yes' === $order->get_meta( '_sercon_recipient_is_buyer' ) ? ' ' . __( '(el comprador)', 'sercon-agro' ) : '' ) );
			$rows[] = array( __( 'Documento del destinatario', 'sercon-agro' ), '' !== $doc ? ( isset( $doc_types[ $doc_type ] ) ? $doc_types[ $doc_type ] . ' ' : '' ) . $doc : '' );
			$rows[] = array( __( 'Celular del destinatario', 'sercon-agro' ), (string) $order->get_meta( '_sercon_recipient_phone' ) );
		}
		$rows[] = array( __( 'UBIGEO', 'sercon-agro' ), (string) $order->get_meta( '_sercon_ubigeo' ) );

		return array_values(
			array_filter(
				$rows,
				static function ( $row ) {
					return '' !== trim( (string) $row[1] );
				}
			)
		);
	}

	/**
	 * Filas de pago manual.
	 *
	 * @param WC_Order $order Pedido.
	 * @return array[]
	 */
	public static function payment_rows( WC_Order $order ) {
		$rows      = array();
		$operation = (string) $order->get_meta( self::META_OPERATION );
		if ( '' !== $operation ) {
			$rows[] = array( __( 'Número de operación', 'sercon-agro' ), $operation );
		}
		return $rows;
	}

	/**
	 * Lista HTML.
	 *
	 * @param array[] $rows Filas.
	 * @return string
	 */
	private static function html( array $rows ) {
		$out = '<dl class="sa-order-data">';
		foreach ( $rows as $row ) {
			$out .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd>';
		}
		return $out . '</dl>';
	}

	/**
	 * Administración del pedido.
	 *
	 * @param WC_Order $order Pedido.
	 */
	public static function admin( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$shipping = self::shipping_rows( $order );
		$payment  = self::payment_rows( $order );
		$receipt  = $order->get_meta( Receipts::META );
		if ( ! $shipping && ! $payment && ! $receipt ) {
			return;
		}
		echo '<div class="sa-order-admin" style="clear:both">';
		if ( $shipping ) {
			echo '<h3>' . esc_html__( 'Transporte y destinatario', 'sercon-agro' ) . '</h3>';
			echo self::html( $shipping ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en html().
		}
		if ( $payment || $receipt ) {
			echo '<h3>' . esc_html__( 'Pago por verificar', 'sercon-agro' ) . '</h3>';
			echo self::html( $payment ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en html().
			if ( is_array( $receipt ) && ! empty( $receipt['name'] ) ) {
				printf(
					'<p><a class="button" href="%1$s" target="_blank" rel="noopener">%2$s</a> <span class="description">%3$s</span></p>',
					esc_url( Receipts::admin_url( $order ) ),
					esc_html__( 'Ver comprobante adjunto', 'sercon-agro' ),
					esc_html( $receipt['name'] . ' · ' . size_format( (int) $receipt['size'] ) )
				);
			}
			echo '<p class="description">' . esc_html__( 'Cambia el estado a «Procesando» solo después de confirmar en tu banco o en Yape que el dinero llegó.', 'sercon-agro' ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Confirmación del pedido y «Mi cuenta → Pedidos».
	 *
	 * @param WC_Order $order Pedido.
	 */
	public static function customer( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$rows = self::shipping_rows( $order );
		if ( ! $rows ) {
			return;
		}
		echo '<section class="woocommerce-customer-details sa-order-shipping"><h2 class="woocommerce-column__title">' . esc_html__( 'Envío y destinatario', 'sercon-agro' ) . '</h2>';
		echo self::html( $rows ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en html().
		echo '</section>';
	}

	/**
	 * Correos de WooCommerce (cliente y tienda).
	 *
	 * @param WC_Order $order         Pedido.
	 * @param bool     $sent_to_admin Para la tienda.
	 * @param bool     $plain_text    Texto plano.
	 */
	public static function email( $order, $sent_to_admin = false, $plain_text = false ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$rows = self::shipping_rows( $order );
		if ( $sent_to_admin ) {
			$rows = array_merge( $rows, self::payment_rows( $order ) );
			if ( $order->get_meta( Receipts::META ) ) {
				$rows[] = array( __( 'Comprobante de pago', 'sercon-agro' ), __( 'Adjunto: revísalo en la pantalla del pedido.', 'sercon-agro' ) );
			}
		}
		if ( ! $rows ) {
			return;
		}
		if ( $plain_text ) {
			echo "\n" . esc_html( mb_strtoupper( __( 'Envío y destinatario', 'sercon-agro' ) ) ) . "\n";
			foreach ( $rows as $row ) {
				echo esc_html( $row[0] . ': ' . $row[1] ) . "\n";
			}
			echo "\n";
			return;
		}
		echo '<h2>' . esc_html__( 'Envío y destinatario', 'sercon-agro' ) . '</h2>';
		echo '<table cellspacing="0" cellpadding="6" border="1" style="width:100%;border-collapse:collapse;margin-bottom:24px" role="presentation">';
		foreach ( $rows as $row ) {
			echo '<tr><th scope="row" style="text-align:left;width:40%">' . esc_html( $row[0] ) . '</th><td style="text-align:left">' . esc_html( $row[1] ) . '</td></tr>';
		}
		echo '</table>';
	}
}
