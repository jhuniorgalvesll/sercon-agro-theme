<?php
/**
 * Pantalla WooCommerce → Transportistas.
 *
 * Permite agregar, editar, activar/desactivar y eliminar transportistas,
 * y configurar cobertura, modalidades, tarifas (generales y por
 * departamento), pago del flete, tiempos, agencias y condiciones de envío.
 * También activa o desactiva el checkout en 5 pasos.
 * Requiere la capacidad manage_woocommerce y un nonce.
 *
 * @package SerconAgro
 */

namespace SerconAgro\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * Administración de transportistas.
 */
final class Carriers_Admin {

	const SLUG   = 'sercon-agro-carriers';
	const NONCE  = 'sercon_agro_carriers_save';
	const ACTION = 'sercon_agro_save_carriers';

	/**
	 * Engancha la pantalla.
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) );
		add_action( 'admin_notices', array( __CLASS__, 'zone_notice' ) );
	}

	/**
	 * Submenú dentro de WooCommerce.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Checkout y transportistas', 'sercon-agro' ),
			__( 'Checkout y transportistas', 'sercon-agro' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * ¿Algún transportista activo pero el método no está en ninguna zona?
	 *
	 * @return bool
	 */
	public static function method_in_zones() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return false;
		}
		$zones   = \WC_Shipping_Zones::get_zones( 'admin' );
		$zones[] = array( 'zone_id' => 0 );
		foreach ( $zones as $zone_data ) {
			$zone = \WC_Shipping_Zones::get_zone( (int) $zone_data['zone_id'] );
			if ( ! $zone ) {
				continue;
			}
			foreach ( $zone->get_shipping_methods( true ) as $method ) {
				if ( Shipping_Method::METHOD_ID === $method->id ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Aviso en la pantalla de transportistas si falta agregar el método a una zona.
	 */
	public static function zone_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, self::SLUG ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( self::method_in_zones() || Shipping_Auto::active() ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Los transportistas no se muestran en el checkout: agrega el método de envío «Transportistas SERCON» a una zona de envío (por ejemplo, «Perú») o marca «Transportistas en todo el Perú».', 'sercon-agro' ),
			esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ),
			esc_html__( 'Ir a Zonas de envío', 'sercon-agro' )
		);
	}

	/**
	 * Nombres de departamentos (de WooCommerce).
	 *
	 * @return array<string,string>
	 */
	private static function state_names() {
		$states = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_states( 'PE' ) : array();
		$out    = array();
		foreach ( Carriers::state_codes() as $code ) {
			$out[ $code ] = isset( $states[ $code ] ) ? $states[ $code ] : $code;
		}
		asort( $out );
		return $out;
	}

	/**
	 * Pinta un transportista (fila editable).
	 *
	 * @param string $key     Índice del formulario.
	 * @param array  $carrier Datos.
	 * @param bool   $is_new  Si es la fila de alta.
	 */
	private static function render_carrier( $key, array $carrier, $is_new ) {
		$base   = 'carriers[' . $key . ']';
		$states = self::state_names();
		$title  = $is_new ? __( 'Agregar transportista', 'sercon-agro' ) : $carrier['name'];
		?>
		<details class="sa-carrier" <?php echo $is_new ? '' : 'open'; ?>>
			<summary>
				<strong><?php echo esc_html( $title ); ?></strong>
				<?php if ( ! $is_new ) : ?>
					<span class="sa-carrier__status"><?php echo $carrier['enabled'] ? esc_html__( 'Activo', 'sercon-agro' ) : esc_html__( 'Desactivado', 'sercon-agro' ); ?></span>
				<?php endif; ?>
			</summary>
			<input type="hidden" name="<?php echo esc_attr( $base ); ?>[id]" value="<?php echo esc_attr( $carrier['id'] ); ?>" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( 'sa-name-' . $key ); ?>"><?php esc_html_e( 'Nombre', 'sercon-agro' ); ?></label></th>
					<td><input type="text" class="regular-text" id="<?php echo esc_attr( 'sa-name-' . $key ); ?>" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $carrier['name'] ); ?>" maxlength="80" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Estado', 'sercon-agro' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[enabled]" value="1" <?php checked( $carrier['enabled'] ); ?> /> <?php esc_html_e( 'Mostrar en el checkout', 'sercon-agro' ); ?></label>
						<?php if ( ! $is_new ) : ?>
							<br /><label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[delete]" value="1" /> <?php esc_html_e( 'Eliminar este transportista', 'sercon-agro' ); ?></label>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( 'sa-order-' . $key ); ?>"><?php esc_html_e( 'Orden', 'sercon-agro' ); ?></label></th>
					<td><input type="number" class="small-text" id="<?php echo esc_attr( 'sa-order-' . $key ); ?>" name="<?php echo esc_attr( $base ); ?>[order]" value="<?php echo esc_attr( (string) $carrier['order'] ); ?>" step="1" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Cobertura', 'sercon-agro' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Cobertura', 'sercon-agro' ); ?></legend>
							<label><input type="radio" name="<?php echo esc_attr( $base ); ?>[coverage]" value="all" <?php checked( 'all', $carrier['coverage'] ); ?> /> <?php esc_html_e( 'Todos los departamentos', 'sercon-agro' ); ?></label><br />
							<label><input type="radio" name="<?php echo esc_attr( $base ); ?>[coverage]" value="list" <?php checked( 'list', $carrier['coverage'] ); ?> /> <?php esc_html_e( 'Solo los departamentos marcados:', 'sercon-agro' ); ?></label>
							<div class="sa-carrier__states">
								<?php foreach ( $states as $code => $name ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $base ); ?>[states][]" value="<?php echo esc_attr( $code ); ?>" <?php checked( in_array( $code, $carrier['states'], true ) ); ?> /> <?php echo esc_html( $name ); ?></label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					</td>
				</tr>
				<?php foreach ( Carriers::modes() as $mode ) : ?>
					<?php
					$cfg = $carrier['modes'][ $mode ];
					$mb  = $base . '[modes][' . $mode . ']';
					$mid = 'sa-' . $mode . '-' . $key;
					?>
					<tr>
						<th scope="row"><?php echo esc_html( Shipping_Method::mode_label( $mode ) ); ?></th>
						<td>
							<fieldset class="sa-carrier__mode">
								<legend class="screen-reader-text"><?php echo esc_html( Shipping_Method::mode_label( $mode ) ); ?></legend>
								<label><input type="checkbox" name="<?php echo esc_attr( $mb ); ?>[enabled]" value="1" <?php checked( $cfg['enabled'] ); ?> /> <?php esc_html_e( 'Disponible', 'sercon-agro' ); ?></label>
								<label for="<?php echo esc_attr( $mid . '-freight' ); ?>"><?php esc_html_e( 'Pago del flete', 'sercon-agro' ); ?></label>
								<select id="<?php echo esc_attr( $mid . '-freight' ); ?>" name="<?php echo esc_attr( $mb ); ?>[freight]">
									<?php foreach ( Carriers::freight_modes() as $freight ) : ?>
										<option value="<?php echo esc_attr( $freight ); ?>" <?php selected( $freight, $cfg['freight'] ); ?>><?php echo esc_html( Shipping_Method::freight_label( $freight ) ); ?></option>
									<?php endforeach; ?>
								</select>
								<label for="<?php echo esc_attr( $mid . '-cost' ); ?>">
									<?php
									/* translators: %s: currency symbol. */
									echo esc_html( sprintf( __( 'Tarifa (%s)', 'sercon-agro' ), function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '' ) );
									?>
								</label>
								<input type="text" inputmode="decimal" class="small-text" id="<?php echo esc_attr( $mid . '-cost' ); ?>" name="<?php echo esc_attr( $mb ); ?>[cost]" value="<?php echo esc_attr( $cfg['cost'] ); ?>" placeholder="0.00" />
								<label for="<?php echo esc_attr( $mid . '-eta' ); ?>"><?php esc_html_e( 'Tiempo estimado', 'sercon-agro' ); ?></label>
								<input type="text" class="regular-text" id="<?php echo esc_attr( $mid . '-eta' ); ?>" name="<?php echo esc_attr( $mb ); ?>[eta]" value="<?php echo esc_attr( $cfg['eta'] ); ?>" maxlength="60" placeholder="<?php esc_attr_e( 'Ej.: 2 a 4 días hábiles', 'sercon-agro' ); ?>" />
							</fieldset>
							<details class="sa-carrier__costs" <?php echo $cfg['costs'] ? 'open' : ''; ?>>
								<summary><?php esc_html_e( 'Tarifas por departamento (opcional)', 'sercon-agro' ); ?></summary>
								<p class="description"><?php esc_html_e( 'Si un departamento tiene tarifa propia, se usa en lugar de la tarifa general. Déjalo vacío para usar la general.', 'sercon-agro' ); ?></p>
								<div class="sa-carrier__states">
									<?php foreach ( $states as $code => $name ) : ?>
										<label><span><?php echo esc_html( $name ); ?></span> <input type="text" inputmode="decimal" class="small-text" name="<?php echo esc_attr( $mb ); ?>[costs][<?php echo esc_attr( $code ); ?>]" value="<?php echo esc_attr( isset( $cfg['costs'][ $code ] ) ? $cfg['costs'][ $code ] : '' ); ?>" placeholder="—" /></label>
									<?php endforeach; ?>
								</div>
							</details>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( 'sa-note-' . $key ); ?>"><?php esc_html_e( 'Condiciones de envío', 'sercon-agro' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="2" id="<?php echo esc_attr( 'sa-note-' . $key ); ?>" name="<?php echo esc_attr( $base ); ?>[note]" maxlength="500"><?php echo esc_textarea( $carrier['note'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Se muestran al cliente al elegir este transportista (p. ej. horarios, documentos para recoger, embalaje).', 'sercon-agro' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Agencias', 'sercon-agro' ); ?></th>
					<td>
						<p class="description"><?php esc_html_e( 'Agencias de destino para «Recojo en agencia». El cliente ve las del departamento elegido; si no hay ninguna, escribe el nombre y la dirección de la agencia.', 'sercon-agro' ); ?></p>
						<table class="widefat striped sa-agencies">
							<thead><tr>
								<th scope="col"><?php esc_html_e( 'Nombre', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Dirección', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Departamento', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Provincia', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Distrito', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Horario', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Activa', 'sercon-agro' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Eliminar', 'sercon-agro' ); ?></th>
							</tr></thead>
							<tbody>
								<?php
								$rows   = array_values( (array) $carrier['agencies'] );
								$rows[] = Carriers::blank_agency();
								$rows[] = Carriers::blank_agency();
								foreach ( $rows as $j => $agency ) :
									$ab    = $base . '[agencies][' . $j . ']';
									$blank = '' === $agency['name'];
									?>
									<tr>
										<td><input type="hidden" name="<?php echo esc_attr( $ab ); ?>[id]" value="<?php echo esc_attr( $agency['id'] ); ?>" /><input type="text" name="<?php echo esc_attr( $ab ); ?>[name]" value="<?php echo esc_attr( $agency['name'] ); ?>" maxlength="120" aria-label="<?php esc_attr_e( 'Nombre de la agencia', 'sercon-agro' ); ?>" <?php echo $blank ? 'placeholder="' . esc_attr__( 'Nueva agencia', 'sercon-agro' ) . '"' : ''; ?> /></td>
										<td><input type="text" name="<?php echo esc_attr( $ab ); ?>[address]" value="<?php echo esc_attr( $agency['address'] ); ?>" maxlength="200" aria-label="<?php esc_attr_e( 'Dirección de la agencia', 'sercon-agro' ); ?>" /></td>
										<td><select name="<?php echo esc_attr( $ab ); ?>[state]" aria-label="<?php esc_attr_e( 'Departamento de la agencia', 'sercon-agro' ); ?>">
											<option value=""><?php esc_html_e( 'Cualquiera', 'sercon-agro' ); ?></option>
											<?php foreach ( $states as $code => $name ) : ?>
												<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $agency['state'] ); ?>><?php echo esc_html( $name ); ?></option>
											<?php endforeach; ?>
										</select></td>
										<td><input type="text" name="<?php echo esc_attr( $ab ); ?>[province]" value="<?php echo esc_attr( $agency['province'] ); ?>" maxlength="80" aria-label="<?php esc_attr_e( 'Provincia de la agencia', 'sercon-agro' ); ?>" /></td>
										<td><input type="text" name="<?php echo esc_attr( $ab ); ?>[district]" value="<?php echo esc_attr( $agency['district'] ); ?>" maxlength="80" aria-label="<?php esc_attr_e( 'Distrito de la agencia', 'sercon-agro' ); ?>" /></td>
										<td><input type="text" name="<?php echo esc_attr( $ab ); ?>[hours]" value="<?php echo esc_attr( $agency['hours'] ); ?>" maxlength="120" aria-label="<?php esc_attr_e( 'Horario de la agencia', 'sercon-agro' ); ?>" /></td>
										<td><input type="hidden" name="<?php echo esc_attr( $ab ); ?>[enabled]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $ab ); ?>[enabled]" value="1" <?php checked( $blank || $agency['enabled'] ); ?> aria-label="<?php esc_attr_e( 'Agencia activa', 'sercon-agro' ); ?>" /></td>
										<td>
										<?php
										if ( ! $blank ) :
											?>
											<input type="checkbox" name="<?php echo esc_attr( $ab ); ?>[delete]" value="1" aria-label="<?php esc_attr_e( 'Eliminar agencia', 'sercon-agro' ); ?>" /><?php endif; ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p class="description"><?php esc_html_e( 'Guarda para obtener más filas vacías.', 'sercon-agro' ); ?></p>
					</td>
				</tr>
			</table>
		</details>
		<?php
	}

	/**
	 * Pinta la pantalla.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'No tienes permisos para ver esta página.', 'sercon-agro' ), 403 );
		}
		$carriers = Carriers::all();
		$blank    = Carriers::blank();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo lectura de un aviso.
		$updated = isset( $_GET['updated'] ) && '1' === $_GET['updated'];
		?>
		<div class="wrap sa-carriers-admin">
			<h1><?php esc_html_e( 'Checkout y transportistas', 'sercon-agro' ); ?></h1>
			<?php if ( $updated ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Transportistas guardados.', 'sercon-agro' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Configura las empresas de transporte que se ofrecen en el checkout. Solo se muestran al cliente los transportistas activos que cubren el departamento de destino. Una modalidad con flete «Pagado en la tienda» solo se muestra si tiene tarifa.', 'sercon-agro' ); ?></p>
			<p><?php esc_html_e( 'Shalom, Olva Courier, Mavisur y Transportes Flores vienen activos en todo el Perú con el flete «A coordinar»: el cliente elige la empresa y la agencia o domicilio, y el costo del envío se le confirma después de la compra. Cuando confirmes con cada empresa sus tarifas, agencias y cobertura, cárgalas aquí. Puedes agregar otras empresas al final. Para «Recojo en tienda» usa el método nativo «Recogida local» de WooCommerce.', 'sercon-agro' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::NONCE ); ?>
				<h2><?php esc_html_e( 'Checkout', 'sercon-agro' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Checkout en 5 pasos', 'sercon-agro' ); ?></th>
						<td>
							<input type="hidden" name="sercon_checkout[multistep]" value="0" />
							<label><input type="checkbox" name="sercon_checkout[multistep]" value="1" <?php checked( Settings::multistep() ); ?> /> <?php esc_html_e( 'Usar el checkout de 5 pasos (comprador, ubicación, transporte, revisión y pago)', 'sercon-agro' ); ?></label>
							<p class="description"><?php esc_html_e( 'Si la página de pago usa el bloque «Finalizar compra», el tema muestra en su lugar el checkout de 5 pasos sin modificar la página. Desmárcalo para volver al checkout original.', 'sercon-agro' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Transportistas en todo el Perú', 'sercon-agro' ); ?></th>
						<td>
							<input type="hidden" name="sercon_checkout[auto_shipping]" value="0" />
							<label><input type="checkbox" name="sercon_checkout[auto_shipping]" value="1" <?php checked( Settings::auto_shipping() ); ?> /> <?php esc_html_e( 'Mostrar los transportistas aunque «Transportistas SERCON» no esté agregado a una zona de envío', 'sercon-agro' ); ?></label>
							<p class="description"><?php esc_html_e( 'WooCommerce solo calcula envíos cuando hay métodos en sus zonas de envío. Con esta opción el checkout muestra los transportistas activos sin configurar zonas. Si agregas el método a una zona, se usa la zona y esta opción deja de aplicarse.', 'sercon-agro' ); ?></p>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Transportistas', 'sercon-agro' ); ?></h2>
				<?php
				$i = 0;
				foreach ( $carriers as $carrier ) {
					self::render_carrier( (string) $i, $carrier, false );
					++$i;
				}
				self::render_carrier( 'new', $blank, true );
				submit_button( __( 'Guardar transportistas', 'sercon-agro' ) );
				?>
			</form>
		</div>
		<style>
			.sa-carrier{background:#fff;border:1px solid #c3c4c7;margin:0 0 12px;padding:0 16px}
			.sa-carrier summary{cursor:pointer;padding:12px 0;font-size:14px}
			.sa-carrier__status{margin-left:8px;color:#50575e}
			.sa-carrier__states{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:4px 12px;margin-top:8px}
			.sa-carrier__mode{display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center}
			.sa-carrier__costs{margin-top:8px}.sa-carrier__costs summary{cursor:pointer}
			.sa-carrier__costs label{display:flex;justify-content:space-between;gap:6px;align-items:center}
			.sa-agencies input[type=text]{width:100%}
		</style>
		<?php
	}

	/**
	 * Guarda el formulario.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'No tienes permisos para realizar esta acción.', 'sercon-agro' ), 403 );
		}
		check_admin_referer( self::NONCE );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cada valor se sanea en Carriers::sanitize().
		$raw  = isset( $_POST['carriers'] ) && is_array( $_POST['carriers'] ) ? wp_unslash( $_POST['carriers'] ) : array();
		$list = array();
		$used = array();

		foreach ( $raw as $key => $item ) {
			if ( ! is_array( $item ) || ! empty( $item['delete'] ) ) {
				continue;
			}
			$name = isset( $item['name'] ) ? trim( sanitize_text_field( (string) $item['name'] ) ) : '';
			if ( '' === $name ) {
				continue;
			}
			if ( 'new' === $key || empty( $item['id'] ) ) {
				$base = sanitize_title( $name );
				$base = '' !== $base ? substr( $base, 0, 32 ) : 'transportista';
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n;
					++$n;
				}
				$item['id'] = $id;
			}
			$carrier = Carriers::sanitize( $item );
			if ( isset( $used[ $carrier['id'] ] ) ) {
				continue;
			}
			$used[ $carrier['id'] ] = true;
			$list[]                 = $carrier;
		}

		Carriers::save( $list );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se lee como booleano.
		$settings = isset( $_POST['sercon_checkout'] ) && is_array( $_POST['sercon_checkout'] ) ? wp_unslash( $_POST['sercon_checkout'] ) : array();
		Settings::save(
			array(
				'multistep'     => ! empty( $settings['multistep'] ),
				'auto_shipping' => ! empty( $settings['auto_shipping'] ),
			)
		);

		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}
}
