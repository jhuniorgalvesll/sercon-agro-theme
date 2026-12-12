<?php
/**
 * Métodos de pago manuales: Yape y transferencia bancaria.
 *
 * Los datos (número de Yape, QR, titular, bancos, cuentas y CCI) se
 * configuran en WooCommerce → Ajustes → Pagos. Si faltan, el método no se
 * muestra: el tema no trae datos de pago.
 *
 * El pedido queda «En espera» hasta que la tienda verifique que el dinero
 * llegó: el tema nunca lo marca como pagado.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

use WC_Order;

defined( 'ABSPATH' ) || exit;

/**
 * Base común.
 */
abstract class Manual_Gateway extends \WC_Payment_Gateway {

	const META_OPERATION = Order_Display::META_OPERATION;

	/**
	 * Constructor común.
	 */
	public function __construct() {
		$this->has_fields        = true;
		$this->supports          = array( 'products' );
		$this->order_button_text = __( 'Confirmar pedido', 'sercon-agro' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'email_instructions' ), 10, 3 );
	}

	/**
	 * Ajustes comunes.
	 *
	 * @param string $title Título por defecto.
	 * @return array
	 */
	protected function common_fields( $title ) {
		return array(
			'enabled'     => array(
				'title'   => __( 'Activar', 'sercon-agro' ),
				'type'    => 'checkbox',
				/* translators: %s: payment method name. */
				'label'   => sprintf( __( 'Activar %s', 'sercon-agro' ), $title ),
				'default' => 'no',
			),
			'title'       => array(
				'title'   => __( 'Título', 'sercon-agro' ),
				'type'    => 'safe_text',
				'default' => $title,
			),
			'description' => array(
				'title'   => __( 'Descripción', 'sercon-agro' ),
				'type'    => 'textarea',
				'default' => __( 'Paga el importe total y registra el número de operación. Verificaremos el pago antes de despachar tu pedido.', 'sercon-agro' ),
			),
			'operation'   => array(
				'title'   => __( 'Número de operación', 'sercon-agro' ),
				'type'    => 'select',
				'default' => 'required',
				'options' => array(
					'required' => __( 'Obligatorio', 'sercon-agro' ),
					'optional' => __( 'Opcional', 'sercon-agro' ),
				),
			),
			'receipt'     => array(
				'title'       => __( 'Comprobante de pago (imagen o PDF)', 'sercon-agro' ),
				'type'        => 'select',
				'default'     => 'optional',
				'options'     => array(
					'optional' => __( 'Opcional', 'sercon-agro' ),
					'required' => __( 'Obligatorio', 'sercon-agro' ),
					'off'      => __( 'No pedir', 'sercon-agro' ),
				),
				'description' => __( 'Los archivos se guardan en una carpeta privada y solo los ven quienes gestionan pedidos.', 'sercon-agro' ),
			),
			'instructions' => array(
				'title'   => __( 'Instrucciones (página de confirmación y correo)', 'sercon-agro' ),
				'type'    => 'textarea',
				'default' => __( 'Recibimos tu pedido. Lo prepararemos cuando confirmemos la recepción del pago.', 'sercon-agro' ),
			),
		);
	}

	/**
	 * Filas de datos de pago: [ etiqueta, valor ].
	 *
	 * @return array[]
	 */
	abstract public function payment_rows();

	/**
	 * Contenido adicional (p. ej. el QR).
	 */
	protected function extra_html() {
		// Sin contenido adicional por defecto.
	}

	/**
	 * ¿Los datos de pago están configurados?
	 *
	 * @return bool
	 */
	abstract protected function is_configured();

	/**
	 * Solo disponible si está configurado.
	 *
	 * @return bool
	 */
	public function is_available() {
		return parent::is_available() && $this->is_configured();
	}

	/**
	 * Pinta una lista de datos.
	 *
	 * @param array[] $rows Filas.
	 */
	protected function render_rows( array $rows ) {
		echo '<dl class="sa-pay__data">';
		foreach ( $rows as $row ) {
			if ( '' === trim( (string) $row[1] ) ) {
				continue;
			}
			echo '<div class="sa-pay__row"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses_post( $row[1] ) . '</dd></div>';
		}
		echo '</dl>';
	}

	/**
	 * Campos en el checkout.
	 */
	public function payment_fields() {
		$id       = $this->id;
		$receipt  = $this->get_option( 'receipt', 'optional' );
		$required = 'required' === $this->get_option( 'operation', 'required' );

		if ( $this->description ) {
			echo wp_kses_post( wpautop( wptexturize( $this->description ) ) );
		}
		echo '<div class="sa-pay">';
		$total = WC()->cart ? WC()->cart->get_total() : '';
		$this->render_rows( array_merge( array( array( __( 'Importe total', 'sercon-agro' ), '<strong class="sa-pay__amount">' . $total . '</strong>' ) ), $this->payment_rows() ) );
		$this->extra_html();

		$op_id = $id . '_operation';
		?>
		<p class="form-row form-row-wide <?php echo $required ? 'validate-required' : ''; ?>">
			<label for="<?php echo esc_attr( $op_id ); ?>"><?php esc_html_e( 'Número de operación', 'sercon-agro' ); ?><?php echo $required ? ' <abbr class="required" title="' . esc_attr__( 'obligatorio', 'sercon-agro' ) . '">*</abbr>' : ' <span class="optional">' . esc_html__( '(opcional)', 'sercon-agro' ) . '</span>'; ?></label>
			<input type="text" class="input-text" id="<?php echo esc_attr( $op_id ); ?>" name="<?php echo esc_attr( $op_id ); ?>" maxlength="30" autocomplete="off" inputmode="text" aria-describedby="<?php echo esc_attr( $op_id . '-hint' ); ?>" <?php echo $required ? 'aria-required="true"' : ''; ?> />
			<span class="description" id="<?php echo esc_attr( $op_id . '-hint' ); ?>"><?php esc_html_e( 'Aparece en la constancia de tu pago (4 a 30 letras o números).', 'sercon-agro' ); ?></span>
		</p>
		<?php if ( 'off' !== $receipt ) : ?>
			<?php $file_id = $id . '_receipt_file'; ?>
			<div class="form-row form-row-wide sa-pay__receipt <?php echo 'required' === $receipt ? 'validate-required' : ''; ?>" data-sa-receipt data-nonce="<?php echo esc_attr( wp_create_nonce( Receipts::NONCE ) ); ?>">
				<label for="<?php echo esc_attr( $file_id ); ?>"><?php esc_html_e( 'Comprobante de pago', 'sercon-agro' ); ?><?php echo 'required' === $receipt ? ' <abbr class="required" title="' . esc_attr__( 'obligatorio', 'sercon-agro' ) . '">*</abbr>' : ' <span class="optional">' . esc_html__( '(opcional)', 'sercon-agro' ) . '</span>'; ?></label>
				<input type="file" id="<?php echo esc_attr( $file_id ); ?>" accept="image/jpeg,image/png,image/webp,application/pdf" aria-describedby="<?php echo esc_attr( $file_id . '-hint' ); ?>" />
				<input type="hidden" id="<?php echo esc_attr( $id . '_receipt_token' ); ?>" name="<?php echo esc_attr( $id . '_receipt_token' ); ?>" value="" />
				<input type="hidden" id="<?php echo esc_attr( $id . '_receipt_name' ); ?>" value="" />
				<span class="description" id="<?php echo esc_attr( $file_id . '-hint' ); ?>">
					<?php
					/* translators: %s: maximum size. */
					echo esc_html( sprintf( __( 'Captura o PDF de tu pago (JPG, PNG, WebP o PDF; máximo %s).', 'sercon-agro' ), size_format( Receipts::max_size() ) ) );
					?>
				</span>
				<span class="sa-pay__status" role="status"></span>
			</div>
		<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Lee un valor enviado en el formulario del checkout.
	 *
	 * WooCommerce ya verificó el nonce del checkout antes de llamar a
	 * validate_fields() y process_payment().
	 *
	 * @param string $key Clave.
	 * @return string
	 */
	protected function posted( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verificado por WooCommerce.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) : '';
	}

	/**
	 * Normaliza el número de operación.
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public static function normalize_operation( $value ) {
		return strtoupper( (string) preg_replace( '/[\s.]+/', '', (string) $value ) );
	}

	/**
	 * ¿Número de operación válido?
	 *
	 * @param string $value Valor normalizado.
	 * @return bool
	 */
	public static function is_valid_operation( $value ) {
		return (bool) preg_match( '/^[A-Z0-9-]{4,30}$/', (string) $value );
	}

	/**
	 * Valida los campos.
	 *
	 * @return bool
	 */
	public function validate_fields() {
		$ok        = true;
		$operation = self::normalize_operation( $this->posted( $this->id . '_operation' ) );
		$token     = $this->posted( $this->id . '_receipt_token' );

		if ( '' === $operation && 'required' === $this->get_option( 'operation', 'required' ) ) {
			wc_add_notice( __( 'Ingresa el número de operación de tu pago.', 'sercon-agro' ), 'error', array( 'id' => $this->id . '_operation' ) );
			$ok = false;
		} elseif ( '' !== $operation && ! self::is_valid_operation( $operation ) ) {
			wc_add_notice( __( 'El número de operación debe tener entre 4 y 30 letras o números.', 'sercon-agro' ), 'error', array( 'id' => $this->id . '_operation' ) );
			$ok = false;
		}
		if ( '' !== $token && ! Receipts::owns( $token ) ) {
			wc_add_notice( __( 'El comprobante adjunto ya no está disponible. Adjúntalo de nuevo.', 'sercon-agro' ), 'error', array( 'id' => $this->id . '_receipt_file' ) );
			$ok = false;
		} elseif ( '' === $token && 'required' === $this->get_option( 'receipt', 'optional' ) ) {
			wc_add_notice( __( 'Adjunta el comprobante de tu pago.', 'sercon-agro' ), 'error', array( 'id' => $this->id . '_receipt_file' ) );
			$ok = false;
		}
		return $ok;
	}

	/**
	 * Procesa el pedido: queda «En espera» hasta verificar el pago.
	 *
	 * @param int $order_id Pedido.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order     = wc_get_order( $order_id );
		$operation = self::normalize_operation( $this->posted( $this->id . '_operation' ) );
		$token     = $this->posted( $this->id . '_receipt_token' );

		if ( '' !== $operation ) {
			$order->update_meta_data( self::META_OPERATION, $operation );
		}
		$attached = '' !== $token && Receipts::attach( $order, $token );
		$order->save();

		$note = $attached
			? __( 'Pago por verificar: el cliente registró el número de operación y adjuntó un comprobante. Confirma que el dinero llegó antes de cambiar el estado a «Procesando».', 'sercon-agro' )
			: __( 'Pago por verificar: confirma que el dinero llegó antes de cambiar el estado a «Procesando».', 'sercon-agro' );

		/**
		 * Estado del pedido tras confirmar con un pago manual. Nunca se marca
		 * como pagado: «on-hold» (En espera) por defecto.
		 *
		 * @since 1.4.0
		 * @param string   $status Estado.
		 * @param WC_Order $order  Pedido.
		 */
		$status = (string) apply_filters( 'sercon_agro_manual_payment_status', 'on-hold', $order );
		$status = in_array( $status, array( 'on-hold', 'pending' ), true ) ? $status : 'on-hold';
		$order->update_status( $status, $note );

		wc_maybe_reduce_stock_levels( $order_id );
		WC()->cart->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Resumen de pago para el cliente (confirmación y correo).
	 *
	 * @param WC_Order $order Pedido.
	 */
	protected function customer_summary( WC_Order $order ) {
		$instructions = (string) $this->get_option( 'instructions' );
		if ( '' !== $instructions ) {
			echo wp_kses_post( wpautop( wptexturize( $instructions ) ) );
		}
		$rows   = array( array( __( 'Importe total', 'sercon-agro' ), $order->get_formatted_order_total() ) );
		$rows   = array_merge( $rows, $this->payment_rows() );
		$rows[] = array( __( 'Número de operación', 'sercon-agro' ), esc_html( (string) $order->get_meta( self::META_OPERATION ) ) );
		$rows[] = array( __( 'Estado del pago', 'sercon-agro' ), esc_html__( 'Por verificar', 'sercon-agro' ) );
		$this->render_rows( $rows );
	}

	/**
	 * Página de confirmación.
	 *
	 * @param int $order_id Pedido.
	 */
	public function thankyou_page( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			echo '<section class="sa-pay sa-pay--thankyou"><h2>' . esc_html( $this->title ) . '</h2>';
			$this->customer_summary( $order );
			echo '</section>';
		}
	}

	/**
	 * Instrucciones en el correo al cliente.
	 *
	 * @param WC_Order $order         Pedido.
	 * @param bool     $sent_to_admin Para el administrador.
	 * @param bool     $plain_text    Texto plano.
	 */
	public function email_instructions( $order, $sent_to_admin, $plain_text = false ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || $this->id !== $order->get_payment_method() || ! $order->has_status( array( 'on-hold', 'pending' ) ) ) {
			return;
		}
		if ( $plain_text ) {
			echo esc_html( wp_strip_all_tags( (string) $this->get_option( 'instructions' ) ) ) . "\n\n";
			foreach ( $this->payment_rows() as $row ) {
				if ( '' !== trim( (string) $row[1] ) ) {
					echo esc_html( $row[0] . ': ' . wp_strip_all_tags( (string) $row[1] ) ) . "\n";
				}
			}
			echo esc_html( __( 'Número de operación', 'sercon-agro' ) . ': ' . $order->get_meta( self::META_OPERATION ) ) . "\n\n";
			return;
		}
		$this->customer_summary( $order );
	}
}
