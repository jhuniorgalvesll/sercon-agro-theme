<?php
/**
 * Campos del checkout: datos del comprador, provincia, comprobante de pago.
 *
 * - Checkout de bloques: API oficial de campos adicionales de WooCommerce
 *   (woocommerce_register_additional_checkout_field), con reglas de
 *   visibilidad/obligatoriedad. WooCommerce guarda los valores con CRUD
 *   (compatible con HPOS) y los muestra en el pedido, los correos, la
 *   confirmación y Mi cuenta.
 * - Checkout clásico (shortcode o widget de Elementor Pro): los mismos datos
 *   se piden con woocommerce_checkout_fields y se guardan en las MISMAS claves
 *   mediante el servicio CheckoutFields, así todo se muestra igual.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields;
use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Registro, validación y guardado de los campos.
 */
final class Fields {

	const DOC_TYPE    = 'sercon-agro/document-type';
	const DOC_NUMBER  = 'sercon-agro/document-number';
	const BUSINESS    = 'sercon-agro/business-name';
	const PROVINCE    = 'sercon-agro/province';
	const RECEIPT     = 'sercon-agro/receipt-type';
	const INV_RUC     = 'sercon-agro/invoice-ruc';
	const INV_NAME    = 'sercon-agro/invoice-name';
	const INV_ADDRESS = 'sercon-agro/invoice-address';

	/**
	 * ¿La petición actual a la Store API es parcial (PUT/PATCH)?
	 *
	 * El checkout de bloques guarda un borrador mientras el cliente escribe;
	 * en esas peticiones no se exige que el formulario esté completo.
	 *
	 * @var bool
	 */
	private static $partial_request = false;

	/**
	 * Engancha todo.
	 */
	public static function register() {
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_fields' ) );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'detect_partial_request' ), 10, 3 );
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'peru_locale' ) );

		// Validación en el servidor del checkout de bloques (Store API).
		add_action( 'woocommerce_blocks_validate_location_contact_fields', array( __CLASS__, 'validate_contact_location' ), 10, 3 );
		add_action( 'woocommerce_blocks_validate_location_order_fields', array( __CLASS__, 'validate_order_location' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'validate_store_api_request' ), 10, 2 );

		// Checkout clásico.
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'classic_fields' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'classic_validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'classic_save' ), 10, 2 );
	}

	/**
	 * Textos de error.
	 *
	 * @param string $code Código.
	 * @return string
	 */
	public static function message( $code ) {
		$messages = array(
			'document_type'  => __( 'Selecciona el tipo de documento.', 'sercon-agro' ),
			'document_empty' => __( 'Ingresa el número de documento.', 'sercon-agro' ),
			'dni'            => __( 'El DNI debe tener 8 dígitos.', 'sercon-agro' ),
			'ruc'            => __( 'El RUC no es válido: debe tener 11 dígitos, empezar por 10, 15, 16, 17 o 20 y su dígito verificador debe ser correcto.', 'sercon-agro' ),
			'ce'             => __( 'El Carné de Extranjería debe tener entre 8 y 12 letras o números.', 'sercon-agro' ),
			'business'       => __( 'Ingresa la razón social asociada al RUC.', 'sercon-agro' ),
			'phone'          => __( 'Ingresa un teléfono o WhatsApp válido de Perú (celular de 9 dígitos que empieza por 9, o teléfono fijo).', 'sercon-agro' ),
			'province'       => __( 'Ingresa la provincia.', 'sercon-agro' ),
			'receipt'        => __( 'Elige el tipo de comprobante: boleta o factura.', 'sercon-agro' ),
			'invoice_ruc'    => __( 'Para emitir factura ingresa un RUC válido de 11 dígitos.', 'sercon-agro' ),
			'invoice_name'   => __( 'Para emitir factura ingresa la razón social.', 'sercon-agro' ),
			'invoice_addr'   => __( 'Para emitir factura ingresa la dirección fiscal.', 'sercon-agro' ),
		);
		return isset( $messages[ $code ] ) ? $messages[ $code ] : $code;
	}

	/**
	 * Opciones de tipo de documento.
	 *
	 * @return array<string,string>
	 */
	public static function document_options() {
		return array(
			Validator::DOC_DNI => __( 'DNI', 'sercon-agro' ),
			Validator::DOC_RUC => __( 'RUC', 'sercon-agro' ),
			Validator::DOC_CE  => __( 'Carné de Extranjería', 'sercon-agro' ),
		);
	}

	/**
	 * Opciones de comprobante.
	 *
	 * @return array<string,string>
	 */
	public static function receipt_options() {
		return array(
			Validator::RECEIPT_BOLETA  => __( 'Boleta', 'sercon-agro' ),
			Validator::RECEIPT_FACTURA => __( 'Factura', 'sercon-agro' ),
		);
	}

	/**
	 * Convierte array valor => etiqueta al formato de la API de bloques.
	 *
	 * @param array $options Opciones.
	 * @return array
	 */
	private static function block_options( array $options ) {
		$out = array();
		foreach ( $options as $value => $label ) {
			$out[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		return $out;
	}

	/**
	 * Regla JSON Schema: "el campo $field de $where vale $value".
	 *
	 * @param string $where  contact|order|address.
	 * @param string $field  Clave.
	 * @param string $value  Valor.
	 * @param bool   $equals true = es igual; false = no es igual (o está vacío).
	 * @return array
	 */
	private static function rule( $where, $field, $value, $equals ) {
		$condition = $equals ? array( 'const' => $value ) : array( 'not' => array( 'const' => $value ) );
		if ( 'address' === $where ) {
			$inner = array(
				'address' => array(
					'properties' => array( $field => $condition ),
				),
			);
			if ( $equals ) {
				$inner['address']['required'] = array( $field );
			}
			return array( 'customer' => array( 'properties' => $inner ) );
		}
		$primary   = 'contact' === $where ? 'customer' : 'checkout';
		$secondary = array( 'properties' => array( $field => $condition ) );
		if ( $equals ) {
			$secondary['required'] = array( $field );
		}
		return array(
			$primary => array(
				'properties' => array( 'additional_fields' => $secondary ),
			),
		);
	}

	/**
	 * Saneado común de números de documento.
	 *
	 * @param mixed $value Valor.
	 * @return string
	 */
	public static function sanitize_document( $value ) {
		return Validator::normalize( sanitize_text_field( (string) $value ) );
	}

	/**
	 * Registra los campos del checkout de bloques.
	 */
	public static function register_block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		$sanitize_doc = array( __CLASS__, 'sanitize_document' );

		$fields = array(
			array(
				'id'       => self::DOC_TYPE,
				'label'    => __( 'Tipo de documento', 'sercon-agro' ),
				'location' => 'contact',
				'type'     => 'select',
				'required' => true,
				'options'  => self::block_options( self::document_options() ),
			),
			array(
				'id'                => self::DOC_NUMBER,
				'label'             => __( 'Número de documento', 'sercon-agro' ),
				'location'          => 'contact',
				'type'              => 'text',
				'required'          => true,
				'sanitize_callback' => $sanitize_doc,
				'attributes'        => array(
					'autocomplete' => 'off',
					'maxLength'    => 12,
					'pattern'      => '[A-Za-z0-9]{8,12}',
					'title'        => __( 'DNI: 8 dígitos · RUC: 11 dígitos · Carné de Extranjería: 8 a 12 caracteres', 'sercon-agro' ),
				),
			),
			array(
				'id'       => self::BUSINESS,
				'label'    => __( 'Razón social', 'sercon-agro' ),
				'location' => 'contact',
				'type'     => 'text',
				'required' => self::rule( 'contact', self::DOC_TYPE, Validator::DOC_RUC, true ),
				'hidden'   => self::rule( 'contact', self::DOC_TYPE, Validator::DOC_RUC, false ),
			),
			array(
				'id'       => self::PROVINCE,
				'label'    => __( 'Provincia', 'sercon-agro' ),
				'location' => 'address',
				'type'     => 'text',
				'required' => self::rule( 'address', 'country', 'PE', true ),
				'hidden'   => self::rule( 'address', 'country', 'PE', false ),
				'attributes' => array( 'autocomplete' => 'address-level2' ),
			),
			array(
				'id'       => self::RECEIPT,
				'label'    => __( 'Comprobante de pago', 'sercon-agro' ),
				'location' => 'order',
				'type'     => 'select',
				'required' => true,
				'options'  => self::block_options( self::receipt_options() ),
			),
			array(
				'id'                => self::INV_RUC,
				'label'             => __( 'RUC para la factura', 'sercon-agro' ),
				'location'          => 'order',
				'type'              => 'text',
				'required'          => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, true ),
				'hidden'            => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, false ),
				'sanitize_callback' => $sanitize_doc,
				'validate_callback' => array( __CLASS__, 'validate_invoice_ruc_value' ),
				'attributes'        => array(
					'autocomplete' => 'off',
					'maxLength'    => 11,
					'pattern'      => '(10|15|16|17|20)[0-9]{9}',
					'title'        => __( '11 dígitos; empieza por 10, 15, 16, 17 o 20', 'sercon-agro' ),
				),
			),
			array(
				'id'       => self::INV_NAME,
				'label'    => __( 'Razón social para la factura', 'sercon-agro' ),
				'location' => 'order',
				'type'     => 'text',
				'required' => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, true ),
				'hidden'   => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, false ),
			),
			array(
				'id'       => self::INV_ADDRESS,
				'label'    => __( 'Dirección fiscal', 'sercon-agro' ),
				'location' => 'order',
				'type'     => 'text',
				'required' => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, true ),
				'hidden'   => self::rule( 'order', self::RECEIPT, Validator::RECEIPT_FACTURA, false ),
			),
		);

		/**
		 * Permite ajustar o quitar campos antes de registrarlos.
		 *
		 * @since 1.1.0
		 * @param array $fields Definiciones para woocommerce_register_additional_checkout_field().
		 */
		$fields = (array) apply_filters( 'sercon_agro_checkout_block_fields', $fields );

		foreach ( $fields as $field ) {
			woocommerce_register_additional_checkout_field( $field );
		}
	}

	/**
	 * Etiquetas y orden de la dirección peruana (bloques y clásico).
	 *
	 * @param array $locale Configuración por país.
	 * @return array
	 */
	public static function peru_locale( $locale ) {
		$pe = isset( $locale['PE'] ) && is_array( $locale['PE'] ) ? $locale['PE'] : array();

		$locale['PE'] = array_replace_recursive(
			$pe,
			array(
				'state'     => array(
					'label'    => __( 'Departamento', 'sercon-agro' ),
					'required' => true,
					'priority' => 42,
				),
				'city'      => array(
					'label'    => __( 'Distrito', 'sercon-agro' ),
					'required' => true,
					'priority' => 46,
				),
				'address_1' => array(
					'label'    => __( 'Dirección', 'sercon-agro' ),
					'priority' => 50,
				),
				'address_2' => array(
					'label'    => __( 'Referencia', 'sercon-agro' ),
					'hidden'   => false,
					'required' => false,
					'priority' => 60,
				),
				'postcode'  => array(
					'required' => false,
					'priority' => 90,
				),
				// Checkout de bloques: ubica la provincia entre departamento y distrito.
				self::PROVINCE => array(
					'priority' => 44,
				),
			)
		);
		return $locale;
	}

	/**
	 * Validación de campo: RUC de factura.
	 *
	 * @param mixed $value Valor.
	 * @return true|WP_Error
	 */
	public static function validate_invoice_ruc_value( $value ) {
		if ( '' === (string) $value || Validator::is_valid_ruc( (string) $value ) ) {
			return true;
		}
		return new WP_Error( 'sercon_agro_invoice_ruc', self::message( 'invoice_ruc' ) );
	}

	/**
	 * Comprueba el documento y la razón social.
	 *
	 * @param string $type     Tipo.
	 * @param string $number   Número.
	 * @param string $business Razón social.
	 * @return string[] Códigos de error.
	 */
	public static function buyer_errors( $type, $number, $business ) {
		$errors = array();
		$code   = Validator::document_error( (string) $type, (string) $number );
		if ( '' !== $code ) {
			$errors[] = $code;
		}
		if ( Validator::DOC_RUC === $type && '' === trim( (string) $business ) ) {
			$errors[] = 'business';
		}
		return $errors;
	}

	/**
	 * Comprueba los datos del comprobante.
	 *
	 * @param string $receipt Tipo de comprobante.
	 * @param string $ruc     RUC de factura.
	 * @param string $name    Razón social de factura.
	 * @param string $address Dirección fiscal.
	 * @return string[] Códigos de error.
	 */
	public static function receipt_errors( $receipt, $ruc, $name, $address ) {
		if ( ! in_array( $receipt, array( Validator::RECEIPT_BOLETA, Validator::RECEIPT_FACTURA ), true ) ) {
			return array( 'receipt' );
		}
		if ( Validator::RECEIPT_FACTURA !== $receipt ) {
			return array();
		}
		$errors = array();
		if ( ! Validator::is_valid_ruc( (string) $ruc ) ) {
			$errors[] = 'invoice_ruc';
		}
		if ( '' === trim( (string) $name ) ) {
			$errors[] = 'invoice_name';
		}
		if ( '' === trim( (string) $address ) ) {
			$errors[] = 'invoice_addr';
		}
		return $errors;
	}

	/**
	 * Registra si la petición REST en curso es parcial.
	 *
	 * @param mixed            $response Respuesta (sin cambios).
	 * @param array            $handler  Manejador.
	 * @param \WP_REST_Request $request  Petición.
	 * @return mixed
	 */
	public static function detect_partial_request( $response, $handler, $request ) {
		if ( $request instanceof \WP_REST_Request ) {
			self::$partial_request = in_array( $request->get_method(), array( 'PUT', 'PATCH' ), true );
		}
		return $response;
	}

	/**
	 * Bloques: validación cruzada de los datos del comprador.
	 *
	 * @param WP_Error $errors Errores.
	 * @param array    $fields Valores de la ubicación.
	 */
	public static function validate_contact_location( WP_Error $errors, $fields ) {
		if ( self::$partial_request ) {
			return;
		}
		$fields = (array) $fields;
		$codes  = self::buyer_errors(
			isset( $fields[ self::DOC_TYPE ] ) ? (string) $fields[ self::DOC_TYPE ] : '',
			isset( $fields[ self::DOC_NUMBER ] ) ? (string) $fields[ self::DOC_NUMBER ] : '',
			isset( $fields[ self::BUSINESS ] ) ? (string) $fields[ self::BUSINESS ] : ''
		);
		foreach ( $codes as $code ) {
			$errors->add( 'sercon_agro_' . $code, self::message( $code ) );
		}
	}

	/**
	 * Bloques: validación del comprobante.
	 *
	 * @param WP_Error $errors Errores.
	 * @param array    $fields Valores de la ubicación.
	 */
	public static function validate_order_location( WP_Error $errors, $fields ) {
		if ( self::$partial_request ) {
			return;
		}
		$fields = (array) $fields;
		$codes  = self::receipt_errors(
			isset( $fields[ self::RECEIPT ] ) ? (string) $fields[ self::RECEIPT ] : '',
			isset( $fields[ self::INV_RUC ] ) ? (string) $fields[ self::INV_RUC ] : '',
			isset( $fields[ self::INV_NAME ] ) ? (string) $fields[ self::INV_NAME ] : '',
			isset( $fields[ self::INV_ADDRESS ] ) ? (string) $fields[ self::INV_ADDRESS ] : ''
		);
		foreach ( $codes as $code ) {
			$errors->add( 'sercon_agro_' . $code, self::message( $code ) );
		}
	}

	/**
	 * Bloques: teléfono (campo nativo) con formato peruano, si se ingresó.
	 *
	 * @param WC_Order         $order   Pedido.
	 * @param \WP_REST_Request $request Petición.
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Si el teléfono no es válido.
	 */
	public static function validate_store_api_request( $order, $request ) {
		$billing = $request['billing_address'];
		$phone   = is_array( $billing ) && isset( $billing['phone'] ) ? trim( (string) $billing['phone'] ) : '';
		if ( '' !== $phone && ! Validator::is_valid_phone( $phone ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'sercon_agro_phone', esc_html( self::message( 'phone' ) ), 400 );
		}
	}

	/**
	 * Servicio oficial de campos adicionales de WooCommerce.
	 *
	 * @return CheckoutFields|null
	 */
	public static function storage() {
		if ( ! class_exists( Package::class ) ) {
			return null;
		}
		try {
			return Package::container()->get( CheckoutFields::class );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Valor guardado en el cliente (para rellenar el checkout clásico).
	 *
	 * @param string $key   Clave.
	 * @param string $group billing|shipping|other.
	 * @return string
	 */
	private static function customer_value( $key, $group ) {
		$storage = self::storage();
		if ( ! $storage || ! function_exists( 'WC' ) || ! WC()->customer ) {
			return '';
		}
		$value = $storage->get_field_from_object( $key, WC()->customer, $group );
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Checkout clásico: añade los campos.
	 *
	 * @param array $fields Campos.
	 * @return array
	 */
	public static function classic_fields( $fields ) {
		$doc_options = array( '' => __( 'Selecciona…', 'sercon-agro' ) ) + self::document_options();

		$fields['billing']['billing_sercon_document_type'] = array(
			'type'     => 'select',
			'label'    => __( 'Tipo de documento', 'sercon-agro' ),
			'required' => true,
			'options'  => $doc_options,
			'class'    => array( 'form-row-first', 'sa-field-doc-type' ),
			'priority' => 22,
			'default'  => self::customer_value( self::DOC_TYPE, 'other' ),
		);
		$fields['billing']['billing_sercon_document_number'] = array(
			'type'              => 'text',
			'label'             => __( 'Número de documento', 'sercon-agro' ),
			'required'          => true,
			'class'             => array( 'form-row-last', 'sa-field-doc-number' ),
			'priority'          => 24,
			'default'           => self::customer_value( self::DOC_NUMBER, 'other' ),
			'custom_attributes' => array(
				'maxlength'    => '12',
				'autocomplete' => 'off',
			),
		);
		$fields['billing']['billing_sercon_business_name'] = array(
			'type'     => 'text',
			'label'    => __( 'Razón social', 'sercon-agro' ),
			'required' => false,
			'class'    => array( 'form-row-wide', 'sa-field-business', 'sa-ruc-only' ),
			'priority' => 26,
			'default'  => self::customer_value( self::BUSINESS, 'other' ),
		);

		foreach ( array( 'billing', 'shipping' ) as $group ) {
			if ( ! isset( $fields[ $group ] ) ) {
				continue;
			}
			$fields[ $group ][ $group . '_sercon_province' ] = array(
				'type'         => 'text',
				'label'        => __( 'Provincia', 'sercon-agro' ),
				'required'     => true,
				'class'        => array( 'form-row-wide', 'sa-field-province' ),
				'priority'     => 44,
				'autocomplete' => 'address-level2',
				'default'      => self::customer_value( self::PROVINCE, $group ),
			);
		}

		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['label'] = __( 'Teléfono o WhatsApp', 'sercon-agro' );
		}

		$fields['order'] = isset( $fields['order'] ) ? $fields['order'] : array();

		$fields['order']['sercon_receipt_type']    = array(
			'type'     => 'radio',
			'label'    => __( 'Comprobante de pago', 'sercon-agro' ),
			'required' => true,
			'options'  => self::receipt_options(),
			'default'  => Validator::RECEIPT_BOLETA,
			'class'    => array( 'form-row-wide', 'sa-field-receipt' ),
			'priority' => 5,
		);
		$fields['order']['sercon_invoice_ruc']     = array(
			'type'              => 'text',
			'label'             => __( 'RUC para la factura', 'sercon-agro' ),
			'required'          => false,
			'class'             => array( 'form-row-first', 'sa-factura-only' ),
			'priority'          => 6,
			'custom_attributes' => array(
				'maxlength'    => '11',
				'inputmode'    => 'numeric',
				'autocomplete' => 'off',
			),
		);
		$fields['order']['sercon_invoice_name']    = array(
			'type'     => 'text',
			'label'    => __( 'Razón social para la factura', 'sercon-agro' ),
			'required' => false,
			'class'    => array( 'form-row-last', 'sa-factura-only' ),
			'priority' => 7,
		);
		$fields['order']['sercon_invoice_address'] = array(
			'type'     => 'text',
			'label'    => __( 'Dirección fiscal', 'sercon-agro' ),
			'required' => false,
			'class'    => array( 'form-row-wide', 'sa-factura-only' ),
			'priority' => 8,
		);
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']    = __( 'Observaciones adicionales', 'sercon-agro' );
			$fields['order']['order_comments']['priority'] = 90;
		}

		return $fields;
	}

	/**
	 * Checkout clásico: validación en el servidor.
	 *
	 * @param array    $data   Datos enviados (ya saneados por WooCommerce).
	 * @param WP_Error $errors Errores.
	 */
	public static function classic_validate( $data, $errors ) {
		$get = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) ? (string) $data[ $key ] : '';
		};

		$codes = array_merge(
			self::buyer_errors( $get( 'billing_sercon_document_type' ), $get( 'billing_sercon_document_number' ), $get( 'billing_sercon_business_name' ) ),
			self::receipt_errors( $get( 'sercon_receipt_type' ), $get( 'sercon_invoice_ruc' ), $get( 'sercon_invoice_name' ), $get( 'sercon_invoice_address' ) )
		);
		$phone = trim( $get( 'billing_phone' ) );
		if ( '' !== $phone && ! Validator::is_valid_phone( $phone ) ) {
			$codes[] = 'phone';
		}
		foreach ( array_unique( $codes ) as $code ) {
			// "document_empty"/"document_type" ya los informa WooCommerce como campos obligatorios.
			if ( in_array( $code, array( 'document_empty', 'document_type' ), true ) ) {
				continue;
			}
			$errors->add( 'validation', self::message( $code ) );
		}
	}

	/**
	 * Checkout clásico: guarda los valores con CRUD en las mismas claves que
	 * el checkout de bloques (y retira las copias automáticas de WooCommerce).
	 *
	 * @param WC_Order $order Pedido.
	 * @param array    $data  Datos enviados.
	 */
	public static function classic_save( $order, $data ) {
		$storage = self::storage();
		if ( ! $order instanceof WC_Order || ! $storage ) {
			return;
		}
		$get = static function ( $key ) use ( $data ) {
			return isset( $data[ $key ] ) ? (string) $data[ $key ] : '';
		};

		$receipt = $get( 'sercon_receipt_type' );
		$values  = array(
			array( self::DOC_TYPE, $get( 'billing_sercon_document_type' ), 'other' ),
			array( self::DOC_NUMBER, self::sanitize_document( $get( 'billing_sercon_document_number' ) ), 'other' ),
			array( self::BUSINESS, Validator::DOC_RUC === $get( 'billing_sercon_document_type' ) ? $get( 'billing_sercon_business_name' ) : '', 'other' ),
			array( self::PROVINCE, $get( 'billing_sercon_province' ), 'billing' ),
			array( self::PROVINCE, $get( 'shipping_sercon_province' ), 'shipping' ),
			array( self::RECEIPT, $receipt, 'other' ),
		);
		if ( Validator::RECEIPT_FACTURA === $receipt ) {
			$values[] = array( self::INV_RUC, self::sanitize_document( $get( 'sercon_invoice_ruc' ) ), 'other' );
			$values[] = array( self::INV_NAME, $get( 'sercon_invoice_name' ), 'other' );
			$values[] = array( self::INV_ADDRESS, $get( 'sercon_invoice_address' ), 'other' );
		}

		foreach ( $values as $item ) {
			if ( '' === $item[1] ) {
				continue;
			}
			$storage->persist_field_for_order( $item[0], $item[1], $order, $item[2] );
		}

		foreach ( array( '_billing_sercon_document_type', '_billing_sercon_document_number', '_billing_sercon_business_name', '_billing_sercon_province', '_shipping_sercon_province' ) as $meta_key ) {
			$order->delete_meta_data( $meta_key );
		}
	}
}
