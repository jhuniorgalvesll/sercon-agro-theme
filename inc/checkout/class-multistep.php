<?php
/**
 * Checkout de 5 pasos (checkout clásico de WooCommerce).
 *
 * 1. Datos del comprador y comprobante.
 * 2. Ubicación (UBIGEO local: departamento → provincia → distrito).
 * 3. Empresa de transporte, agencia o dirección de entrega y destinatario.
 * 4. Revisión del pedido.
 * 5. Método de pago y confirmación.
 *
 * Usa el formulario y el proceso nativos de WooCommerce (los mismos hooks,
 * la misma validación y el mismo envío por AJAX), por lo que los plugins de
 * pago, envío y campos siguen funcionando. Los pasos son una capa de
 * presentación: si JavaScript no carga, el formulario se muestra completo.
 *
 * Si la página de pago usa el bloque «Finalizar compra», se muestra este
 * checkout en su lugar sin modificar la página (se puede desactivar).
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Checkout multipaso.
 */
final class Multistep {

	const MODE_AGENCY = 'agency';
	const MODE_HOME   = 'home';
	const MODE_PICKUP = 'pickup';

	/**
	 * Campos de la ubicación (paso 2).
	 *
	 * @var string[]
	 */
	const LOCATION_FIELDS = array( 'billing_country', 'billing_state', 'billing_sercon_province', 'billing_city', 'billing_address_1', 'billing_address_2', 'billing_postcode' );

	/**
	 * Campos del comprobante (se muestran en el paso 1).
	 *
	 * @var string[]
	 */
	const RECEIPT_FIELDS = array( 'sercon_receipt_type', 'sercon_invoice_ruc', 'sercon_invoice_name', 'sercon_invoice_address' );

	/**
	 * Engancha todo.
	 */
	public static function register() {
		add_filter( 'woocommerce_locate_template', array( __CLASS__, 'locate_template' ), 20, 2 );
		add_filter( 'pre_render_block', array( __CLASS__, 'replace_checkout_block' ), 10, 2 );
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'fields' ), 30 );
		add_filter( 'woocommerce_cart_needs_shipping_address', array( __CLASS__, 'needs_shipping_address' ), 20 );
		add_action( 'woocommerce_before_order_notes', array( __CLASS__, 'render_shipping_options' ), 5 );
		add_filter( 'woocommerce_update_order_review_fragments', array( __CLASS__, 'fragments' ) );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save' ), 20, 2 );
		add_filter( 'woocommerce_order_button_text', array( __CLASS__, 'button_text' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_filter( 'woocommerce_form_field', array( __CLASS__, 'mark_conditional_required' ), 10, 2 );
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'phone_locale' ), 20 );
	}

	/**
	 * Celular obligatorio en Perú (WooCommerce también lo aplica desde el
	 * JavaScript de direcciones, por eso se define en la configuración regional).
	 *
	 * @param array $locale Configuración por país.
	 * @return array
	 */
	public static function phone_locale( $locale ) {
		if ( ! self::is_checkout_form() && ! wp_doing_ajax() ) {
			return $locale;
		}
		$locale['PE']          = isset( $locale['PE'] ) && is_array( $locale['PE'] ) ? $locale['PE'] : array();
		$locale['PE']['phone'] = array_merge(
			isset( $locale['PE']['phone'] ) ? (array) $locale['PE']['phone'] : array(),
			array(
				'label'    => __( 'Celular', 'sercon-agro' ),
				'required' => true,
			)
		);
		return $locale;
	}

	/**
	 * Campos obligatorios solo cuando se muestran (según documento,
	 * comprobante o modalidad de envío). Se validan en el servidor.
	 *
	 * @return string[]
	 */
	public static function conditional_required() {
		return array( 'billing_sercon_business_name', 'sercon_invoice_ruc', 'sercon_invoice_name', 'sercon_invoice_address', 'sercon_agency_id', 'sercon_agency_name', 'sercon_agency_address', 'sercon_delivery_address', 'sercon_delivery_reference', 'sercon_recipient_name', 'sercon_recipient_doc_type', 'sercon_recipient_doc', 'sercon_recipient_phone' );
	}

	/**
	 * Cambia «(opcional)» por el asterisco de obligatorio en los campos
	 * condicionales: cuando están visibles, son obligatorios.
	 *
	 * @param string $html HTML del campo.
	 * @param string $key  Clave.
	 * @return string
	 */
	public static function mark_conditional_required( $html, $key ) {
		if ( 'sercon_recipient_self' === $key ) {
			return (string) preg_replace( '#\s*(&nbsp;)?<span class="optional">[^<]*</span>#', '', (string) $html, 1 );
		}
		if ( ! in_array( $key, self::conditional_required(), true ) ) {
			return $html;
		}
		return (string) preg_replace(
			'#<span class="optional">[^<]*</span>#',
			'<abbr class="required" title="' . esc_attr__( 'obligatorio', 'sercon-agro' ) . '">*</abbr>',
			(string) $html,
			1
		);
	}

	/**
	 * ¿Estamos en el formulario de pago (no en «pedido recibido» ni «pagar pedido»)?
	 *
	 * @return bool
	 */
	public static function is_checkout_form() {
		return function_exists( 'is_checkout' ) && is_checkout()
			&& ! is_wc_endpoint_url( 'order-received' ) && ! is_wc_endpoint_url( 'order-pay' );
	}

	/**
	 * Usa las plantillas del tema para el formulario y la fila de envío del resumen.
	 *
	 * @param string $template      Ruta encontrada.
	 * @param string $template_name Plantilla pedida.
	 * @return string
	 */
	public static function locate_template( $template, $template_name ) {
		$map = array(
			'checkout/form-checkout.php' => 'template-parts/checkout/form-checkout.php',
			'cart/cart-shipping.php'     => 'template-parts/checkout/review-shipping.php',
		);
		if ( ! isset( $map[ $template_name ] ) ) {
			return $template;
		}
		if ( 'cart/cart-shipping.php' === $template_name && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
			return $template;
		}
		$own = get_theme_file_path( $map[ $template_name ] );
		return is_readable( $own ) ? $own : $template;
	}

	/**
	 * Bloque «Finalizar compra»: muestra el checkout de 5 pasos en su lugar.
	 * No modifica el contenido de la página; al desactivar la opción vuelve el bloque.
	 *
	 * @param string|null $pre   Contenido previo.
	 * @param array       $block Bloque.
	 * @return string|null
	 */
	public static function replace_checkout_block( $pre, $block ) {
		if ( null !== $pre || empty( $block['blockName'] ) || 'woocommerce/checkout' !== $block['blockName'] ) {
			return $pre;
		}
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! function_exists( 'WC' ) ) {
			return $pre;
		}

		/**
		 * Permite conservar el checkout de bloques (p. ej. si se usa un método
		 * de pago que solo existe para bloques).
		 *
		 * @since 1.4.0
		 * @param bool $replace Por defecto true.
		 */
		if ( ! apply_filters( 'sercon_agro_checkout_replace_block', true ) ) {
			return $pre;
		}
		return '<div class="woocommerce">' . do_shortcode( '[woocommerce_checkout]' ) . '</div>';
	}

	/**
	 * La dirección de envío se arma en el paso 3 (agencia o domicilio), no con
	 * el bloque «¿Enviar a otra dirección?» de WooCommerce.
	 *
	 * @param bool $needs Valor original.
	 * @return bool
	 */
	public static function needs_shipping_address( $needs ) {
		if ( ! $needs || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $needs;
		}
		return ( function_exists( 'is_checkout' ) && is_checkout() ) ? false : $needs;
	}

	/**
	 * Tipos de documento del destinatario.
	 *
	 * @return array<string,string>
	 */
	public static function recipient_document_options() {
		return array(
			Validator::DOC_DNI => __( 'DNI', 'sercon-agro' ),
			Validator::DOC_CE  => __( 'Carné de Extranjería', 'sercon-agro' ),
		);
	}

	/**
	 * Valor actual del cliente (para preparar los selectores).
	 *
	 * @param string $prop Propiedad (country, state, city).
	 * @return string
	 */
	private static function customer( $prop ) {
		if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
			return '';
		}
		$getter = 'get_billing_' . $prop;
		return is_callable( array( WC()->customer, $getter ) ) ? (string) WC()->customer->$getter() : '';
	}

	/**
	 * Reorganiza los campos por paso.
	 *
	 * @param array $fields Campos.
	 * @return array
	 */
	public static function fields( $fields ) {
		if ( ! isset( $fields['billing'] ) ) {
			return $fields;
		}
		$fields['order'] = isset( $fields['order'] ) ? $fields['order'] : array();

		// El comprobante se pide con los datos del comprador (paso 1).
		$priority = 200;
		foreach ( self::RECEIPT_FIELDS as $key ) {
			if ( isset( $fields['order'][ $key ] ) ) {
				$fields['billing'][ $key ]             = $fields['order'][ $key ];
				$fields['billing'][ $key ]['priority'] = $priority;
				unset( $fields['order'][ $key ] );
			}
			$priority += 2;
		}

		$labels = array(
			'billing_first_name' => __( 'Nombres', 'sercon-agro' ),
			'billing_last_name'  => __( 'Apellidos', 'sercon-agro' ),
			'billing_email'      => __( 'Correo electrónico', 'sercon-agro' ),
			'billing_phone'      => __( 'Celular', 'sercon-agro' ),
		);
		foreach ( $labels as $key => $label ) {
			if ( isset( $fields['billing'][ $key ] ) ) {
				$fields['billing'][ $key ]['label'] = $label;
			}
		}
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required']          = true;
			$fields['billing']['billing_phone']['custom_attributes'] = array( 'inputmode' => 'tel' );
		}

		// Selectores UBIGEO (solo Perú; con otro país quedan como texto).
		$country = self::customer( 'country' );
		$country = '' !== $country ? $country : 'PE';
		if ( 'PE' === $country ) {
			$state    = self::customer( 'state' );
			$province = isset( $fields['billing']['billing_sercon_province']['default'] ) ? (string) $fields['billing']['billing_sercon_province']['default'] : '';
			$city     = self::customer( 'city' );

			if ( isset( $fields['billing']['billing_sercon_province'] ) ) {
				$options = array( '' => __( 'Selecciona la provincia', 'sercon-agro' ) );
				foreach ( Ubigeo::provinces( $state ) as $name ) {
					$options[ $name ] = $name;
				}
				if ( '' !== $province && ! isset( $options[ $province ] ) ) {
					$province = '';
				}
				$fields['billing']['billing_sercon_province'] = array_merge(
					$fields['billing']['billing_sercon_province'],
					array(
						'type'    => 'select',
						'options' => $options,
						'default' => $province,
					)
				);
			}
			if ( isset( $fields['billing']['billing_city'] ) ) {
				$options = array( '' => __( 'Selecciona el distrito', 'sercon-agro' ) );
				foreach ( Ubigeo::districts( $state, $province ) as $name ) {
					$options[ $name ] = $name;
				}
				$fields['billing']['billing_city']['type']    = 'select';
				$fields['billing']['billing_city']['options'] = $options;
				if ( '' !== $city && ! isset( $options[ $city ] ) ) {
					$fields['billing']['billing_city']['default'] = '';
				}
			}
		}

		foreach ( $fields['billing'] as $key => $field ) {
			$step    = in_array( $key, self::LOCATION_FIELDS, true ) ? 2 : 1;
			$classes = isset( $field['class'] ) ? (array) $field['class'] : array();

			$classes[] = 'sa-step-' . $step;
			if ( in_array( $key, array( 'billing_sercon_province', 'billing_city' ), true ) ) {
				$classes[] = 'address-field';
				$classes[] = 'update_totals_on_change';
			}
			$fields['billing'][ $key ]['class'] = array_values( array_unique( $classes ) );
		}
		if ( isset( $fields['billing']['billing_address_1'] ) ) {
			$fields['billing']['billing_address_1']['placeholder'] = __( 'Av., calle o jirón, número, interior', 'sercon-agro' );
		}
		if ( isset( $fields['billing']['billing_address_2'] ) ) {
			$fields['billing']['billing_address_2']['label']       = __( 'Referencia', 'sercon-agro' );
			$fields['billing']['billing_address_2']['placeholder'] = __( 'Ej.: frente al mercado, puerta verde', 'sercon-agro' );
		}

		// Paso 3: agencia, entrega a domicilio y destinatario.
		$doc_options = array( '' => __( 'Selecciona…', 'sercon-agro' ) ) + self::recipient_document_options();
		$step3       = array(
			'sercon_agency_id'          => array(
				'type'     => 'select',
				'label'    => __( 'Agencia de destino', 'sercon-agro' ),
				'options'  => array( '' => __( 'Selecciona la agencia', 'sercon-agro' ) ),
				'class'    => array( 'form-row-wide', 'sa-mode-agency', 'sa-agency-select' ),
				'priority' => 10,
			),
			'sercon_agency_name'        => array(
				'type'              => 'text',
				'label'             => __( 'Nombre de la agencia de destino', 'sercon-agro' ),
				'class'             => array( 'form-row-first', 'sa-mode-agency', 'sa-agency-manual' ),
				'priority'          => 11,
				'custom_attributes' => array( 'maxlength' => '120' ),
			),
			'sercon_agency_address'     => array(
				'type'              => 'text',
				'label'             => __( 'Dirección de la agencia', 'sercon-agro' ),
				'class'             => array( 'form-row-last', 'sa-mode-agency', 'sa-agency-manual' ),
				'priority'          => 12,
				'custom_attributes' => array( 'maxlength' => '200' ),
			),
			'sercon_delivery_address'   => array(
				'type'              => 'text',
				'label'             => __( 'Dirección exacta del domicilio', 'sercon-agro' ),
				'placeholder'       => __( 'Calle o avenida, número, Mz., Lt., interior', 'sercon-agro' ),
				'class'             => array( 'form-row-wide', 'sa-mode-home' ),
				'priority'          => 13,
				'autocomplete'      => 'shipping address-line1',
				'custom_attributes' => array( 'maxlength' => '200' ),
			),
			'sercon_delivery_reference' => array(
				'type'              => 'text',
				'label'             => __( 'Referencia 1', 'sercon-agro' ),
				'placeholder'       => __( 'Ej.: frente al parque, a una cuadra del mercado', 'sercon-agro' ),
				'class'             => array( 'form-row-wide', 'sa-mode-home' ),
				'priority'          => 14,
				'custom_attributes' => array( 'maxlength' => '200' ),
			),
			'sercon_delivery_reference_2' => array(
				'type'              => 'text',
				'label'             => __( 'Referencia 2', 'sercon-agro' ),
				'placeholder'       => __( 'Ej.: casa de dos pisos, puerta verde', 'sercon-agro' ),
				'class'             => array( 'form-row-wide', 'sa-mode-home' ),
				'priority'          => 15,
				'custom_attributes' => array( 'maxlength' => '200' ),
			),
			'sercon_recipient_self'     => array(
				'type'     => 'checkbox',
				'label'    => __( 'Yo recibiré el pedido', 'sercon-agro' ),
				'class'    => array( 'form-row-wide', 'sa-recipient-self' ),
				'default'  => 1,
				'priority' => 20,
			),
			'sercon_recipient_name'     => array(
				'type'              => 'text',
				'label'             => __( 'Nombres y apellidos completos de quien recibe o recoge', 'sercon-agro' ),
				'class'             => array( 'form-row-wide', 'sa-recipient' ),
				'priority'          => 21,
				'custom_attributes' => array( 'maxlength' => '120' ),
			),
			'sercon_recipient_doc_type' => array(
				'type'     => 'select',
				'label'    => __( 'Tipo de documento', 'sercon-agro' ),
				'options'  => $doc_options,
				'class'    => array( 'form-row-first', 'sa-recipient' ),
				'priority' => 22,
			),
			'sercon_recipient_doc'      => array(
				'type'              => 'text',
				'label'             => __( 'DNI (o CE) de quien recibe o recoge', 'sercon-agro' ),
				'class'             => array( 'form-row-last', 'sa-recipient' ),
				'priority'          => 23,
				'custom_attributes' => array(
					'maxlength'    => '12',
					'autocomplete' => 'off',
				),
			),
			'sercon_recipient_phone'    => array(
				'type'              => 'tel',
				'label'             => __( 'Celular de quien recibe o recoge', 'sercon-agro' ),
				'class'             => array( 'form-row-wide', 'sa-recipient' ),
				'priority'          => 24,
				'custom_attributes' => array( 'inputmode' => 'tel' ),
			),
		);
		foreach ( $step3 as $key => $field ) {
			$field['required'] = false;
			$field['class'][]  = 'sa-step-3';
			$step3[ $key ]     = $field;
		}

		/**
		 * Filtra los campos del paso 3 (transporte y destinatario).
		 *
		 * @since 1.4.0
		 * @param array $step3 Definiciones para woocommerce_form_field().
		 */
		$step3 = (array) apply_filters( 'sercon_agro_checkout_shipping_fields', $step3 );

		$fields['order'] = $step3 + $fields['order'];
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['class']   = array_merge( (array) ( isset( $fields['order']['order_comments']['class'] ) ? $fields['order']['order_comments']['class'] : array() ), array( 'sa-step-3' ) );
			$fields['order']['order_comments']['label']   = __( 'Observaciones para el envío', 'sercon-agro' );
			$fields['order']['order_comments']['priority'] = 90;
		}
		return $fields;
	}

	/**
	 * Modalidad de una tarifa de envío.
	 *
	 * @param \WC_Shipping_Rate $rate Tarifa.
	 * @return string agency|home|pickup
	 */
	public static function rate_mode( $rate ) {
		if ( ! $rate instanceof \WC_Shipping_Rate ) {
			return self::MODE_HOME;
		}
		$meta = $rate->get_meta_data();
		if ( isset( $meta['_sercon_mode'] ) ) {
			return Carriers::MODE_AGENCY === $meta['_sercon_mode'] ? self::MODE_AGENCY : self::MODE_HOME;
		}
		if ( in_array( $rate->get_method_id(), array( 'local_pickup', 'pickup_location' ), true ) ) {
			return self::MODE_PICKUP;
		}

		/**
		 * Modalidad (agency|home|pickup) de una tarifa de otro método de envío.
		 *
		 * @since 1.4.0
		 * @param string            $mode Por defecto home.
		 * @param \WC_Shipping_Rate $rate Tarifa.
		 */
		return (string) apply_filters( 'sercon_agro_checkout_rate_mode', self::MODE_HOME, $rate );
	}

	/**
	 * Tarifa elegida del primer paquete.
	 *
	 * @param array|null $chosen Métodos elegidos (por defecto, los de la sesión).
	 * @return \WC_Shipping_Rate|null
	 */
	public static function chosen_rate( $chosen = null ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->cart->needs_shipping() ) {
			return null;
		}
		$chosen   = is_array( $chosen ) ? $chosen : (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$packages = WC()->shipping()->get_packages();
		if ( empty( $packages[0]['rates'] ) || empty( $chosen[0] ) ) {
			return null;
		}
		return isset( $packages[0]['rates'][ $chosen[0] ] ) ? $packages[0]['rates'][ $chosen[0] ] : null;
	}

	/**
	 * HTML de las opciones de transporte (paso 3). También se devuelve como
	 * fragmento cada vez que WooCommerce recalcula el pedido.
	 *
	 * @return string
	 */
	public static function shipping_options_html() {
		ob_start();
		echo '<div class="sa-msc-rates" aria-live="polite">';
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->cart->needs_shipping() ) {
			echo '<p class="sa-msc-rates__empty" data-sa-no-shipping="1">' . esc_html__( 'Tu pedido no necesita envío.', 'sercon-agro' ) . '</p>';
			echo '</div>';
			return (string) ob_get_clean();
		}

		$packages = WC()->shipping()->get_packages();
		$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$state    = WC()->customer ? (string) WC()->customer->get_shipping_state() : '';

		foreach ( $packages as $index => $package ) {
			$rates = isset( $package['rates'] ) ? $package['rates'] : array();
			if ( ! $rates ) {
				echo '<p class="sa-msc-rates__empty">';
				if ( '' === $state ) {
					esc_html_e( 'Elige primero tu departamento, provincia y distrito (paso 2) para ver las empresas de transporte disponibles.', 'sercon-agro' );
				} else {
					esc_html_e( 'No hay empresas de transporte configuradas para tu ubicación. Revisa el paso 2 o escríbenos para coordinar el envío.', 'sercon-agro' );
				}
				echo '</p>';
				continue;
			}
			$current = isset( $chosen[ $index ] ) && isset( $rates[ $chosen[ $index ] ] ) ? $chosen[ $index ] : '';
			if ( '' === $current && 1 === count( $rates ) ) {
				$current = (string) key( $rates );
			}
			echo '<fieldset class="sa-msc-rates__list"><legend class="sa-msc-rates__legend">' . esc_html__( 'Elige la empresa de transporte y la modalidad', 'sercon-agro' ) . '</legend>';
			foreach ( $rates as $rate ) {
				$id      = 'sa-rate-' . $index . '-' . sanitize_title( $rate->get_id() );
				$meta    = $rate->get_meta_data();
				$mode    = self::rate_mode( $rate );
				$carrier = isset( $meta['_sercon_carrier'] ) ? (string) $meta['_sercon_carrier'] : '';
				$freight = isset( $meta['_sercon_freight'] ) ? (string) $meta['_sercon_freight'] : '';
				$cost    = (float) $rate->get_cost();
				$paid    = $cost > 0 && ! in_array( $freight, array( Carriers::FREIGHT_DESTINATION, Carriers::FREIGHT_COORDINATE ), true );

				if ( Carriers::FREIGHT_DESTINATION === $freight ) {
					$price = __( 'Pago en destino', 'sercon-agro' );
				} elseif ( Carriers::FREIGHT_COORDINATE === $freight ) {
					$price = __( 'Costo a coordinar', 'sercon-agro' );
				} else {
					$price = $cost > 0 ? wp_strip_all_tags( wc_price( $cost + array_sum( (array) $rate->get_taxes() ) ) ) : __( 'Sin costo', 'sercon-agro' );
				}
				$name = isset( $meta[ __( 'Transportista', 'sercon-agro' ) ] ) ? (string) $meta[ __( 'Transportista', 'sercon-agro' ) ] : $rate->get_label();
				$sub  = self::MODE_AGENCY === $mode ? Shipping_Method::mode_label( Carriers::MODE_AGENCY ) : ( self::MODE_PICKUP === $mode ? __( 'Recojo en tienda', 'sercon-agro' ) : Shipping_Method::mode_label( Carriers::MODE_HOME ) );
				?>
				<label class="sa-rate" for="<?php echo esc_attr( $id ); ?>">
					<input type="radio" class="shipping_method sa-rate__input" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( 'shipping_method[' . $index . ']' ); ?>" data-index="<?php echo esc_attr( (string) $index ); ?>" value="<?php echo esc_attr( $rate->get_id() ); ?>" data-sa-mode="<?php echo esc_attr( $mode ); ?>" data-sa-carrier="<?php echo esc_attr( $carrier ); ?>" data-sa-paid="<?php echo esc_attr( $paid ? '1' : '0' ); ?>" <?php checked( $rate->get_id(), $current ); ?> />
					<span class="sa-rate__body">
						<span class="sa-rate__name"><?php echo esc_html( $name ); ?></span>
						<span class="sa-rate__mode"><?php echo esc_html( $sub ); ?></span>
						<?php if ( '' !== (string) $rate->get_delivery_time() ) : ?>
							<span class="sa-rate__eta">
								<?php
								/* translators: %s: estimated delivery time. */
								echo esc_html( sprintf( __( 'Tiempo estimado: %s', 'sercon-agro' ), $rate->get_delivery_time() ) );
								?>
							</span>
						<?php endif; ?>
						<?php if ( '' !== (string) $rate->get_description() ) : ?>
							<span class="sa-rate__desc"><?php echo esc_html( $rate->get_description() ); ?></span>
						<?php endif; ?>
					</span>
					<span class="sa-rate__price"><?php echo esc_html( $price ); ?></span>
				</label>
				<?php
			}
			echo '</fieldset>';
		}
		echo '</div>';
		return (string) ob_get_clean();
	}

	/**
	 * Pinta las opciones de transporte al inicio del paso 3.
	 */
	public static function render_shipping_options() {
		echo '<h3 class="sa-msc-subtitle sa-step-3">' . esc_html__( 'Empresa de transporte', 'sercon-agro' ) . '</h3>';
		echo self::shipping_options_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado al generarse.
	}

	/**
	 * Fragmento actualizado de las opciones de transporte.
	 *
	 * @param array $fragments Fragmentos.
	 * @return array
	 */
	public static function fragments( $fragments ) {
		$fragments['.sa-msc-rates'] = self::shipping_options_html();
		return $fragments;
	}

	/**
	 * Datos de transportistas y agencias para el navegador (información
	 * pública: nombres, direcciones y horarios de agencias).
	 *
	 * @return array
	 */
	public static function carriers_for_js() {
		$out = array();
		foreach ( Carriers::all() as $carrier ) {
			if ( empty( $carrier['enabled'] ) ) {
				continue;
			}
			$agencies = array();
			foreach ( (array) $carrier['agencies'] as $agency ) {
				if ( empty( $agency['enabled'] ) ) {
					continue;
				}
				$agencies[] = array(
					'id'       => $agency['id'],
					'name'     => $agency['name'],
					'address'  => $agency['address'],
					'state'    => $agency['state'],
					'province' => $agency['province'],
					'district' => $agency['district'],
					'hours'    => $agency['hours'],
				);
			}
			$out[ $carrier['id'] ] = array(
				'name'     => $carrier['name'],
				'note'     => $carrier['note'],
				'agencies' => $agencies,
			);
		}
		return $out;
	}

	/**
	 * Scripts del checkout de 5 pasos.
	 */
	public static function assets() {
		if ( ! self::is_checkout_form() ) {
			return;
		}
		$utils = sercon_agro_asset( 'assets/js/checkout.js' );
		$asset = sercon_agro_asset( 'assets/js/checkout-steps.js' );
		if ( ! $utils || ! $asset ) {
			return;
		}
		// El script base (validaciones) se encola antes del formulario; aquí se asegura.
		sercon_agro_checkout_classic_script();
		wp_enqueue_script(
			'sercon-agro-checkout-steps',
			$asset['url'],
			array( 'sercon-agro-checkout', 'wc-checkout' ),
			$asset['version'],
			array( 'in_footer' => true )
		);
		wp_add_inline_script(
			'sercon-agro-checkout-steps',
			'window.serconAgroSteps=' . wp_json_encode(
				array(
					'ubigeoUrl' => Ubigeo::url(),
					'carriers'  => self::carriers_for_js(),
					'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
					'i18n'      => array(
						/* translators: 1: current step number, 2: total steps, 3: step name. */
						'step'         => __( 'Paso %1$s de %2$s: %3$s', 'sercon-agro' ),
						'required'     => __( 'Completa este campo.', 'sercon-agro' ),
						'email'        => __( 'Ingresa un correo electrónico válido.', 'sercon-agro' ),
						'fixErrors'    => __( 'Revisa los campos marcados para continuar.', 'sercon-agro' ),
						'chooseRate'   => __( 'Elige una empresa de transporte.', 'sercon-agro' ),
						'chooseProv'   => __( 'Selecciona la provincia', 'sercon-agro' ),
						'chooseDist'   => __( 'Selecciona el distrito', 'sercon-agro' ),
						'chooseAgency' => __( 'Selecciona la agencia', 'sercon-agro' ),
						'otherAgency'  => __( 'Otra agencia (escribir los datos)', 'sercon-agro' ),
						'edit'         => __( 'Editar', 'sercon-agro' ),
						'yes'          => __( 'Sí', 'sercon-agro' ),
						'current'      => __( 'paso actual', 'sercon-agro' ),
						'cost'         => __( 'Costo de envío', 'sercon-agro' ),
						'total'        => __( 'Total a pagar', 'sercon-agro' ),
						'none'         => __( '—', 'sercon-agro' ),
						'hours'        => __( 'Horario', 'sercon-agro' ),
						'loadError'    => __( 'No se pudo cargar la lista de distritos. Recarga la página.', 'sercon-agro' ),
						'uploading'    => __( 'Subiendo comprobante…', 'sercon-agro' ),
						/* translators: %s: file name. */
						'uploaded'     => __( 'Comprobante adjuntado: %s', 'sercon-agro' ),
						'uploadError'  => __( 'No se pudo adjuntar el archivo.', 'sercon-agro' ),
						'remove'       => __( 'Quitar', 'sercon-agro' ),
						/* translators: %s: carrier name. */
						'dialogIntro'  => __( 'Completa los datos para enviar tu pedido con %s.', 'sercon-agro' ),
						'howTitle'     => __( '¿Dónde quieres recibir tu pedido?', 'sercon-agro' ),
						'modeHome'     => __( 'A domicilio', 'sercon-agro' ),
						'modeHomeHint' => __( 'La empresa lleva el pedido a tu dirección.', 'sercon-agro' ),
						'modeAgency'   => __( 'A provincia: recojo en agencia', 'sercon-agro' ),
						'modeAgHint'   => __( 'Recoges el pedido en una agencia de la empresa.', 'sercon-agro' ),
						'modePickup'   => __( 'Recojo en tienda', 'sercon-agro' ),
						'modeHomeShort' => __( 'Domicilio', 'sercon-agro' ),
						'modeAgShort'  => __( 'Provincia (recojo en agencia)', 'sercon-agro' ),
						'chooseMode'   => __( 'Elige dónde quieres recibir tu pedido.', 'sercon-agro' ),
						'save'         => __( 'Guardar datos', 'sercon-agro' ),
						'cancel'       => __( 'Cancelar', 'sercon-agro' ),
						'close'        => __( 'Cerrar', 'sercon-agro' ),
						'choose'       => __( 'Elegir', 'sercon-agro' ),
						'fillData'     => __( 'Completar datos', 'sercon-agro' ),
						'editData'     => __( 'Editar datos', 'sercon-agro' ),
						'dataSaved'    => __( 'Datos del envío guardados.', 'sercon-agro' ),
						'receiver'     => __( 'Recibe', 'sercon-agro' ),
						'carriersList' => __( 'Empresas de transporte', 'sercon-agro' ),
						'titles'       => array(
							1 => __( 'Datos del comprador', 'sercon-agro' ),
							2 => __( 'Ubicación del comprador', 'sercon-agro' ),
							3 => __( 'Empresa de transporte', 'sercon-agro' ),
							4 => __( 'Revisión del pedido', 'sercon-agro' ),
							5 => __( 'Método de pago', 'sercon-agro' ),
						),
						'sections'     => array(
							'buyer'     => __( 'Datos del comprador', 'sercon-agro' ),
							'receipt'   => __( 'Comprobante', 'sercon-agro' ),
							'location'  => __( 'Ubicación', 'sercon-agro' ),
							'carrier'   => __( 'Empresa de transporte', 'sercon-agro' ),
							'place'     => __( 'Agencia o dirección de entrega', 'sercon-agro' ),
							'recipient' => __( 'Destinatario', 'sercon-agro' ),
						),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Texto del botón final.
	 *
	 * @param string $text Texto.
	 * @return string
	 */
	public static function button_text( $text ) {
		return self::is_checkout_form() || wp_doing_ajax() ? __( 'Confirmar pedido', 'sercon-agro' ) : $text;
	}

	/**
	 * Datos del paso 3 resueltos a partir de lo enviado y la tarifa elegida.
	 * Los datos de agencias configuradas se toman del administrador, no del navegador.
	 *
	 * @param array $data Datos enviados (saneados por WooCommerce).
	 * @return array
	 */
	public static function shipping_details( array $data ) {
		$get = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';
		};

		$chosen  = isset( $data['shipping_method'] ) ? (array) $data['shipping_method'] : null;
		$rate    = self::chosen_rate( $chosen );
		$meta    = $rate ? $rate->get_meta_data() : array();
		$mode    = $rate ? self::rate_mode( $rate ) : '';
		$carrier = isset( $meta['_sercon_carrier'] ) ? Carriers::get( (string) $meta['_sercon_carrier'] ) : null;

		$details = array(
			'needs_shipping' => function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping(),
			'rate'           => $rate,
			'mode'           => $mode,
			'carrier_id'     => $carrier ? $carrier['id'] : '',
			'carrier_name'   => $carrier ? $carrier['name'] : ( $rate ? $rate->get_label() : '' ),
			'agency_id'      => '',
			'agency_name'    => '',
			'agency_address' => '',
			'agency_hours'   => '',
			'address'        => '',
			'reference'      => '',
			'reference_2'    => '',
			'is_buyer'       => '' !== $get( 'sercon_recipient_self' ),
			'name'           => $get( 'sercon_recipient_name' ),
			'doc_type'       => $get( 'sercon_recipient_doc_type' ),
			'doc'            => Validator::normalize( $get( 'sercon_recipient_doc' ) ),
			'phone'          => $get( 'sercon_recipient_phone' ),
		);

		if ( self::MODE_AGENCY === $mode ) {
			$agency_id = $get( 'sercon_agency_id' );
			if ( '' !== $agency_id && '__other' !== $agency_id && $carrier && isset( $carrier['agencies'][ $agency_id ] ) && ! empty( $carrier['agencies'][ $agency_id ]['enabled'] ) ) {
				$agency                    = $carrier['agencies'][ $agency_id ];
				$details['agency_id']      = $agency_id;
				$details['agency_name']    = $agency['name'];
				$details['agency_address'] = trim( $agency['address'] . ( '' !== $agency['district'] ? ', ' . $agency['district'] : '' ) . ( '' !== $agency['province'] ? ', ' . $agency['province'] : '' ) );
				$details['agency_hours']   = $agency['hours'];
			} else {
				$details['agency_name']    = $get( 'sercon_agency_name' );
				$details['agency_address'] = $get( 'sercon_agency_address' );
			}
		} elseif ( self::MODE_HOME === $mode ) {
			$details['address']   = $get( 'sercon_delivery_address' );
			$details['reference']   = $get( 'sercon_delivery_reference' );
			$details['reference_2'] = $get( 'sercon_delivery_reference_2' );
		}

		if ( $details['is_buyer'] ) {
			$details['name']  = trim( $get( 'billing_first_name' ) . ' ' . $get( 'billing_last_name' ) );
			$details['phone'] = $get( 'billing_phone' );
			// Con RUC el comprador es una empresa: quien recoge se identifica con su DNI o CE.
			if ( Validator::DOC_RUC !== $get( 'billing_sercon_document_type' ) ) {
				$details['doc_type'] = $get( 'billing_sercon_document_type' );
				$details['doc']      = Validator::normalize( $get( 'billing_sercon_document_number' ) );
			}
		}
		return $details;
	}

	/**
	 * Mensajes de error del paso 2 y 3.
	 *
	 * @param string $code Código.
	 * @return string
	 */
	public static function message( $code ) {
		$messages = array(
			'province'        => __( 'Selecciona una provincia válida del departamento elegido.', 'sercon-agro' ),
			'district'        => __( 'Selecciona un distrito válido de la provincia elegida.', 'sercon-agro' ),
			'rate'            => __( 'Elige una empresa de transporte.', 'sercon-agro' ),
			'agency_name'     => __( 'Indica el nombre de la agencia de destino.', 'sercon-agro' ),
			'agency_address'  => __( 'Indica la dirección de la agencia de destino.', 'sercon-agro' ),
			'address'         => __( 'Indica la dirección exacta del domicilio.', 'sercon-agro' ),
			'reference'       => __( 'Indica una referencia para encontrar el domicilio.', 'sercon-agro' ),
			'recipient_name'  => __( 'Indica los nombres y apellidos de quien recibirá o recogerá el pedido.', 'sercon-agro' ),
			'recipient_doc'   => __( 'Indica un documento de identidad válido del destinatario (DNI de 8 dígitos o Carné de Extranjería).', 'sercon-agro' ),
			'recipient_phone' => __( 'Indica un celular válido del destinatario.', 'sercon-agro' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : $code;
	}

	/**
	 * Códigos de error del paso 3.
	 *
	 * @param array $details Datos de shipping_details().
	 * @return string[]
	 */
	public static function shipping_errors( array $details ) {
		if ( empty( $details['needs_shipping'] ) ) {
			return array();
		}
		if ( ! $details['rate'] ) {
			return array( 'rate' );
		}
		$errors = array();
		if ( self::MODE_AGENCY === $details['mode'] ) {
			if ( '' === $details['agency_name'] ) {
				$errors[] = 'agency_name';
			}
			if ( '' === $details['agency_address'] ) {
				$errors[] = 'agency_address';
			}
		} elseif ( self::MODE_HOME === $details['mode'] ) {
			if ( '' === $details['address'] ) {
				$errors[] = 'address';
			}
			if ( '' === $details['reference'] ) {
				$errors[] = 'reference';
			}
		}
		if ( self::MODE_PICKUP === $details['mode'] ) {
			return $errors;
		}
		if ( '' === $details['name'] ) {
			$errors[] = 'recipient_name';
		}
		if ( ! in_array( $details['doc_type'], array( Validator::DOC_DNI, Validator::DOC_CE ), true ) || '' !== Validator::document_error( $details['doc_type'], $details['doc'] ) || '' === $details['doc'] ) {
			$errors[] = 'recipient_doc';
		}
		if ( ! Validator::is_valid_phone( $details['phone'] ) ) {
			$errors[] = 'recipient_phone';
		}
		return $errors;
	}

	/**
	 * Validación en el servidor (además de la de WooCommerce y la del módulo base).
	 *
	 * @param array    $data   Datos enviados.
	 * @param WP_Error $errors Errores.
	 */
	public static function validate( $data, $errors ) {
		$data = (array) $data;
		if ( isset( $data['billing_country'] ) && 'PE' === $data['billing_country'] && ! empty( $data['billing_state'] ) ) {
			$state    = (string) $data['billing_state'];
			$province = isset( $data['billing_sercon_province'] ) ? (string) $data['billing_sercon_province'] : '';
			$district = isset( $data['billing_city'] ) ? (string) $data['billing_city'] : '';
			if ( '' !== $province && ! in_array( $province, Ubigeo::provinces( $state ), true ) ) {
				$errors->add( 'sercon_province', self::message( 'province' ), array( 'id' => 'billing_sercon_province' ) );
			} elseif ( '' !== $province && '' !== $district && '' === Ubigeo::code( $state, $province, $district ) ) {
				$errors->add( 'sercon_district', self::message( 'district' ), array( 'id' => 'billing_city' ) );
			}
		}

		$ids = array(
			'rate'            => 'shipping_method',
			'agency_name'     => 'sercon_agency_name',
			'agency_address'  => 'sercon_agency_address',
			'address'         => 'sercon_delivery_address',
			'reference'       => 'sercon_delivery_reference',
			'recipient_name'  => 'sercon_recipient_name',
			'recipient_doc'   => 'sercon_recipient_doc',
			'recipient_phone' => 'sercon_recipient_phone',
		);
		foreach ( self::shipping_errors( self::shipping_details( $data ) ) as $code ) {
			if ( 'rate' === $code ) {
				continue; // WooCommerce ya informa que falta el método de envío.
			}
			$errors->add( 'sercon_' . $code, self::message( $code ), array( 'id' => $ids[ $code ] ) );
		}
	}

	/**
	 * Guarda los datos del paso 3 con CRUD y arma la dirección de envío del
	 * pedido (agencia o domicilio) para que WooCommerce la muestre de forma nativa.
	 *
	 * @param WC_Order $order Pedido.
	 * @param array    $data  Datos enviados.
	 */
	public static function save( $order, $data ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$data    = (array) $data;
		$details = self::shipping_details( $data );

		$state    = isset( $data['billing_state'] ) ? (string) $data['billing_state'] : '';
		$province = isset( $data['billing_sercon_province'] ) ? (string) $data['billing_sercon_province'] : '';
		$district = isset( $data['billing_city'] ) ? (string) $data['billing_city'] : '';
		$ubigeo   = Ubigeo::code( $state, $province, $district );
		if ( '' !== $ubigeo ) {
			$order->update_meta_data( '_sercon_ubigeo', $ubigeo );
		}

		if ( empty( $details['needs_shipping'] ) || ! $details['rate'] ) {
			return;
		}

		$meta = array(
			'_sercon_shipping_mode'      => $details['mode'],
			'_sercon_carrier_name'       => $details['carrier_name'],
			'_sercon_agency_id'          => $details['agency_id'],
			'_sercon_agency_name'        => $details['agency_name'],
			'_sercon_agency_address'     => $details['agency_address'],
			'_sercon_agency_hours'       => $details['agency_hours'],
			'_sercon_delivery_address'   => $details['address'],
			'_sercon_delivery_reference' => $details['reference'],
			'_sercon_delivery_reference_2' => $details['reference_2'],
			'_sercon_recipient_is_buyer' => $details['is_buyer'] ? 'yes' : 'no',
			'_sercon_recipient_name'     => $details['name'],
			'_sercon_recipient_doc_type' => $details['doc_type'],
			'_sercon_recipient_doc'      => $details['doc'],
			'_sercon_recipient_phone'    => $details['phone'],
		);
		foreach ( $meta as $key => $value ) {
			if ( '' === (string) $value ) {
				$order->delete_meta_data( $key );
			} else {
				$order->update_meta_data( $key, $value );
			}
		}

		if ( self::MODE_PICKUP === $details['mode'] ) {
			return;
		}

		$order->set_shipping_first_name( $details['name'] );
		$order->set_shipping_last_name( '' );
		$order->set_shipping_country( isset( $data['billing_country'] ) ? (string) $data['billing_country'] : 'PE' );
		$order->set_shipping_state( $state );
		$order->set_shipping_city( $district );
		$order->set_shipping_postcode( isset( $data['billing_postcode'] ) ? (string) $data['billing_postcode'] : '' );
		$order->set_shipping_phone( $details['phone'] );
		if ( self::MODE_AGENCY === $details['mode'] ) {
			$order->set_shipping_company( trim( $details['carrier_name'] . ' — ' . $details['agency_name'], ' —' ) );
			$order->set_shipping_address_1( $details['agency_address'] );
			$order->set_shipping_address_2( __( 'Recojo en agencia', 'sercon-agro' ) );
		} else {
			$order->set_shipping_company( '' );
			$order->set_shipping_address_1( $details['address'] );
			$order->set_shipping_address_2( implode( ' / ', array_filter( array( $details['reference'], $details['reference_2'] ), 'strlen' ) ) );
		}

		$storage = Fields::storage();
		if ( $storage && '' !== $province ) {
			$storage->persist_field_for_order( Fields::PROVINCE, $province, $order, 'shipping' );
		}
	}
}
