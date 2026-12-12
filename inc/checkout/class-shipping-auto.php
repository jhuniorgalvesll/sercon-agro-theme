<?php
/**
 * Transportistas sin configurar zonas de envío (desde 1.4.1).
 *
 * WooCommerce solo calcula envíos si hay algún método de envío en una zona.
 * Si «Transportistas SERCON» no está en ninguna zona, el tema registra un
 * método global (sin zonas) que ofrece los mismos transportistas en todo el
 * Perú. En cuanto el administrador agrega el método a una zona, el método
 * global se apaga solo para no duplicar opciones. No modifica los ajustes de
 * WooCommerce.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Lógica del método global.
 */
final class Shipping_Auto {

	const METHOD_ID = 'sercon_carriers_auto';

	const SIGNATURE_OPTION = 'sercon_agro_shipping_auto_sig';

	/**
	 * Resultado en memoria de zone_has_method().
	 *
	 * @var bool|null
	 */
	private static $in_zone = null;

	/**
	 * Engancha los filtros.
	 */
	public static function register() {
		add_filter( 'woocommerce_shipping_methods', array( __CLASS__, 'register_method' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'refresh_method_count' ) );
	}

	/**
	 * Registra la clase del método global.
	 *
	 * @param array $methods Métodos.
	 * @return array
	 */
	public static function register_method( $methods ) {
		require_once __DIR__ . '/class-shipping-method.php';
		require_once __DIR__ . '/class-shipping-method-auto.php';
		$methods[ self::METHOD_ID ] = Shipping_Method_Auto::class;
		return $methods;
	}

	/**
	 * ¿Está «Transportistas SERCON» activo en alguna zona de envío?
	 * Lee el almacén de zonas de WooCommerce (sin instanciar métodos) y
	 * guarda el resultado hasta que cambie la configuración de envíos.
	 *
	 * @return bool
	 */
	public static function zone_has_method() {
		if ( null !== self::$in_zone ) {
			return self::$in_zone;
		}
		if ( ! class_exists( 'WC_Data_Store' ) || ! class_exists( 'WC_Cache_Helper' ) ) {
			return false;
		}
		$version = \WC_Cache_Helper::get_transient_version( 'shipping' );
		$cached  = get_transient( 'sercon_agro_zone_has_method' );
		if ( is_array( $cached ) && isset( $cached['version'], $cached['value'] ) && $cached['version'] === $version ) {
			self::$in_zone = (bool) $cached['value'];
			return self::$in_zone;
		}

		$found = false;
		try {
			$store = \WC_Data_Store::load( 'shipping-zone' );
			$ids   = array( 0 );
			foreach ( (array) $store->get_zones() as $zone ) {
				$ids[] = (int) $zone->zone_id;
			}
			foreach ( $ids as $zone_id ) {
				foreach ( (array) $store->get_methods( $zone_id, true ) as $method ) {
					if ( isset( $method->method_id ) && 'sercon_carriers' === $method->method_id ) {
						$found = true;
						break 2;
					}
				}
			}
		} catch ( \Exception $e ) {
			$found = false;
		}

		set_transient(
			'sercon_agro_zone_has_method',
			array(
				'version' => $version,
				'value'   => $found,
			),
			DAY_IN_SECONDS
		);
		self::$in_zone = $found;
		return $found;
	}

	/**
	 * ¿Debe ofrecerse el método global?
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::auto_shipping() && ! self::zone_has_method();
	}

	/**
	 * WooCommerce guarda 30 días cuántos métodos de envío hay. Si cambia la
	 * versión del tema o el estado del método global, se borra ese conteo
	 * para que lo vuelva a calcular.
	 */
	public static function refresh_method_count() {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}
		$signature = SERCON_AGRO_VERSION . '|' . ( self::active() ? '1' : '0' );
		if ( get_option( self::SIGNATURE_OPTION ) === $signature ) {
			return;
		}
		delete_transient( 'wc_shipping_method_count' );
		update_option( self::SIGNATURE_OPTION, $signature, true );
	}
}
