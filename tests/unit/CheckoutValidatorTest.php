<?php
/**
 * Pruebas de SerconAgro\Checkout\Validator y SerconAgro\Checkout\Carriers.
 *
 * @package SerconAgro
 */

use PHPUnit\Framework\TestCase;
use SerconAgro\Checkout\Carriers;
use SerconAgro\Checkout\Ubigeo;
use SerconAgro\Checkout\Validator;

/**
 * Validación de documentos peruanos, teléfonos y disponibilidad de transportistas.
 */
final class CheckoutValidatorTest extends TestCase {

	/**
	 * Genera un RUC válido a partir de sus 10 primeros dígitos.
	 *
	 * @param string $first10 Prefijo de 10 dígitos.
	 * @return string
	 */
	private function ruc( $first10 ) {
		$weights = array( 5, 4, 3, 2, 7, 6, 5, 4, 3, 2 );
		$sum     = 0;
		for ( $i = 0; $i < 10; $i++ ) {
			$sum += (int) $first10[ $i ] * $weights[ $i ];
		}
		$check = 11 - ( $sum % 11 );
		$check = 10 === $check ? 0 : ( 11 === $check ? 1 : $check );
		return $first10 . $check;
	}

	public function test_dni() {
		$this->assertTrue( Validator::is_valid_dni( '12345678' ) );
		$this->assertTrue( Validator::is_valid_dni( ' 1234 5678 ' ) );
		$this->assertFalse( Validator::is_valid_dni( '1234567' ) );
		$this->assertFalse( Validator::is_valid_dni( '123456789' ) );
		$this->assertFalse( Validator::is_valid_dni( '1234567A' ) );
	}

	public function test_ruc_check_digit() {
		foreach ( array( '2010007097', '1012345678', '1500000001', '1712345678', '2060000000' ) as $prefix ) {
			$valid = $this->ruc( $prefix );
			$this->assertTrue( Validator::is_valid_ruc( $valid ), $valid );
			$wrong = substr( $valid, 0, 10 ) . ( ( (int) substr( $valid, 10 ) + 1 ) % 10 );
			$this->assertFalse( Validator::is_valid_ruc( $wrong ), $wrong );
		}
		$this->assertFalse( Validator::is_valid_ruc( $this->ruc( '3012345678' ) ), 'prefijo no válido' );
		$this->assertFalse( Validator::is_valid_ruc( '2010007097' ), '10 dígitos' );
		$this->assertFalse( Validator::is_valid_ruc( '' ) );
	}

	public function test_ce() {
		$this->assertTrue( Validator::is_valid_ce( '001234567' ) );
		$this->assertTrue( Validator::is_valid_ce( 'ab123456' ) );
		$this->assertFalse( Validator::is_valid_ce( '1234567' ) );
		$this->assertFalse( Validator::is_valid_ce( '1234567890123' ) );
		$this->assertFalse( Validator::is_valid_ce( '12345#78' ) );
	}

	public function test_document_error() {
		$this->assertSame( 'document_type', Validator::document_error( 'pasaporte', '12345678' ) );
		$this->assertSame( 'document_empty', Validator::document_error( 'dni', '' ) );
		$this->assertSame( '', Validator::document_error( 'dni', '12345678' ) );
		$this->assertSame( 'dni', Validator::document_error( 'dni', '1234' ) );
		$this->assertSame( 'ruc', Validator::document_error( 'ruc', '12345678901' ) );
		$this->assertSame( '', Validator::document_error( 'ruc', $this->ruc( '2010007097' ) ) );
		$this->assertSame( 'ce', Validator::document_error( 'ce', '12' ) );
	}

	public function test_phone() {
		foreach ( array( '987654321', '987 654 321', '+51 987 654 321', '0051987654321', '51987654321', '014567890', '(01) 456-7890', '4567890', '044 123456', '44123456' ) as $ok ) {
			$this->assertTrue( Validator::is_valid_phone( $ok ), $ok );
		}
		foreach ( array( '', '12345', '887654321', '98765432', 'abcdefghi', '+1 555 123 4567' ) as $bad ) {
			$this->assertFalse( Validator::is_valid_phone( $bad ), $bad );
		}
	}

	public function test_seeds_are_enabled_without_invented_data() {
		$seeds = Carriers::seeds();
		$this->assertSame( array( 'shalom', 'olva', 'mavisur', 'flores' ), array_keys( $seeds ) );
		$this->assertSame( 'Transportes Flores', $seeds['flores']['name'] );
		$this->assertTrue( $seeds['olva']['modes']['home']['enabled'] );
		$this->assertTrue( $seeds['olva']['modes']['agency']['enabled'] );
		$this->assertFalse( $seeds['shalom']['modes']['home']['enabled'] );
		foreach ( $seeds as $carrier ) {
			$this->assertTrue( $carrier['enabled'] );
			$this->assertSame( 'all', $carrier['coverage'] );
			$this->assertSame( array(), $carrier['agencies'] );
			$this->assertNotSame( '', $carrier['note'] );
			foreach ( $carrier['modes'] as $mode ) {
				$this->assertSame( '', $mode['cost'] );
				$this->assertSame( array(), $mode['costs'] );
				$this->assertSame( '', $mode['eta'] );
				$this->assertSame( Carriers::FREIGHT_COORDINATE, $mode['freight'] );
			}
		}
		// 5 opciones (Olva tiene dos modalidades), todas sin costo cobrado.
		$options = Carriers::options_for( $seeds, 'PE', 'LMA' );
		$this->assertCount( 5, $options );
		foreach ( $options as $option ) {
			$this->assertSame( 0.0, $option['cost'] );
		}
		$this->assertSame( array(), Carriers::options_for( $seeds, 'US', 'CA' ) );
	}

	public function test_migrate_enables_untouched_140_seeds_only() {
		$stored                       = Carriers::seeds_140();
		$stored['shalom']['agencies'] = array(
			array(
				'id'      => 'a1',
				'name'    => 'Agencia',
				'address' => 'Calle 1',
				'state'   => 'ARE',
			),
		);
		$stored['mavisur']['note']    = 'Editado';
		$new                          = Carriers::migrate( $stored );
		$this->assertTrue( $new['olva']['enabled'] );
		$this->assertTrue( $new['flores']['enabled'] );
		$this->assertFalse( Carriers::sanitize( $new['shalom'] )['enabled'] );
		$this->assertFalse( Carriers::sanitize( $new['mavisur'] )['enabled'] );
	}

	public function test_migrate_keeps_edited_and_adds_missing() {
		$old            = array(
			'norte'  => Carriers::blank( 'norte', 'Transporte con cobertura al norte' ),
			'sur'    => Carriers::blank( 'sur', 'Transporte con cobertura al sur' ),
			'shalom' => Carriers::blank( 'shalom', 'Shalom editado' ),
		);
		$old['sur']['states'] = array( 'ARE' );
		$new            = Carriers::migrate( $old );
		$this->assertArrayNotHasKey( 'norte', $new );
		$this->assertArrayHasKey( 'sur', $new );
		$this->assertSame( 'Shalom editado', $new['shalom']['name'] );
		$this->assertArrayHasKey( 'flores', $new );
		$this->assertArrayHasKey( 'olva', $new );
	}

	public function test_state_costs_and_agencies() {
		$c = Carriers::sanitize(
			array(
				'id'       => 'olva',
				'name'     => 'Olva',
				'enabled'  => '1',
				'coverage' => 'all',
				'modes'    => array(
					'home' => array(
						'enabled' => '1',
						'cost'    => '20',
						'freight' => 'prepaid',
						'costs'   => array(
							'LMA' => '10,50',
							'XXX' => '5',
							'ARE' => 'abc',
						),
					),
				),
				'agencies' => array(
					array(
						'name'    => 'Agencia <b>Centro</b>',
						'address' => 'Calle 1',
						'state'   => 'ARE',
						'province' => 'Arequipa',
					),
					array(
						'name'    => 'Agencia Cayma',
						'state'   => 'ARE',
						'province' => 'Caylloma',
						'enabled' => '0',
					),
					array(
						'name'    => 'Borrar',
						'delete'  => '1',
					),
					array( 'name' => '' ),
				),
			)
		);
		$this->assertSame( array( 'LMA' => '10.50' ), $c['modes']['home']['costs'] );
		$this->assertCount( 2, $c['agencies'] );
		$first = reset( $c['agencies'] );
		$this->assertSame( 'Agencia Centro', $first['name'] );
		$this->assertArrayNotHasKey( 'delete', $first );

		$options = Carriers::options_for( array( $c ), 'PE', 'LMA' );
		$this->assertSame( 10.5, $options[0]['cost'] );
		$options = Carriers::options_for( array( $c ), 'PE', 'CUS' );
		$this->assertSame( 20.0, $options[0]['cost'] );

		$this->assertCount( 1, Carriers::agencies_for( $c, 'ARE', 'Arequipa' ) );
		$this->assertCount( 0, Carriers::agencies_for( $c, 'LMA' ) );
	}

	public function test_ubigeo_catalog() {
		$data = Ubigeo::data();
		$this->assertSame( 25, $data['counts']['departments'] );
		$this->assertSame( 196, $data['counts']['provinces'] );
		$this->assertSame( 1892, $data['counts']['districts'] );
		$this->assertCount( 26, $data['states'] ); // 25 departamentos; Lima se divide en LMA y LIM.
		$this->assertSame( array( '1501' => 'Lima' ), Ubigeo::provinces( 'LMA' ) );
		$this->assertArrayNotHasKey( '1501', Ubigeo::provinces( 'LIM' ) );
		$this->assertCount( 43, Ubigeo::districts( 'LMA', 'Lima' ) );
		$this->assertSame( '150122', Ubigeo::code( 'LMA', 'Lima', 'Miraflores' ) );
		$this->assertSame( '040103', Ubigeo::code( 'ARE', 'arequipa', 'CAYMA' ) );
		$this->assertSame( '', Ubigeo::code( 'ARE', 'Arequipa', 'Miraflores de Lima' ) );
		$this->assertSame( '', Ubigeo::code( 'LMA', 'Arequipa', 'Cayma' ) );
		$this->assertSame( '160405', Ubigeo::code( 'LOR', 'Mariscal Ramón Castilla', 'Santa Rosa de Loreto' ) );
	}

	public function test_sanitize() {
		$c = Carriers::sanitize(
			array(
				'id'       => 'Shalom<script>',
				'name'     => '<b>Shalom</b>',
				'enabled'  => '1',
				'coverage' => 'otra',
				'states'   => array( 'LMA', 'XXX', 'ARE' ),
				'modes'    => array(
					'agency' => array(
						'enabled' => '1',
						'cost'    => '12,50',
						'freight' => 'prepaid',
						'eta'     => '2 días',
					),
					'home'   => array(
						'enabled' => '1',
						'cost'    => '-3',
						'freight' => 'gratis',
					),
				),
			)
		);
		$this->assertSame( 'shalomscript', $c['id'] );
		$this->assertSame( 'Shalom', $c['name'] );
		$this->assertTrue( $c['enabled'] );
		$this->assertSame( 'list', $c['coverage'] );
		$this->assertSame( array( 'ARE', 'LMA' ), $c['states'] );
		$this->assertSame( '12.50', $c['modes']['agency']['cost'] );
		$this->assertSame( '', $c['modes']['home']['cost'] );
		$this->assertSame( 'coordinate', $c['modes']['home']['freight'] );
	}

	public function test_options_for_destination() {
		$a = Carriers::sanitize(
			array(
				'id'       => 'a',
				'name'     => 'A',
				'enabled'  => 1,
				'coverage' => 'list',
				'states'   => array( 'ARE', 'PUN' ),
				'modes'    => array(
					'agency' => array(
						'enabled' => 1,
						'cost'    => '15',
						'freight' => 'prepaid',
					),
					'home'   => array(
						'enabled' => 1,
						'cost'    => '',
						'freight' => 'prepaid',
					),
				),
			)
		);
		$b = Carriers::sanitize(
			array(
				'id'       => 'b',
				'name'     => 'B',
				'enabled'  => 1,
				'coverage' => 'all',
				'modes'    => array(
					'agency' => array(
						'enabled' => 1,
						'cost'    => '30',
						'freight' => 'destination',
					),
				),
			)
		);
		$off = Carriers::sanitize(
			array(
				'id'       => 'c',
				'name'     => 'C',
				'enabled'  => 0,
				'coverage' => 'all',
				'modes'    => array(
					'agency' => array(
						'enabled' => 1,
						'freight' => 'coordinate',
					),
				),
			)
		);
		$all = array( $a, $b, $off );

		$are = Carriers::options_for( $all, 'PE', 'ARE' );
		$this->assertCount( 2, $are, 'A agencia (con tarifa) + B; A domicilio sin tarifa no se muestra; C desactivado' );
		$this->assertSame( 'a', $are[0]['carrier']['id'] );
		$this->assertSame( 15.0, $are[0]['cost'] );
		$this->assertSame( 'b', $are[1]['carrier']['id'] );
		$this->assertSame( 0.0, $are[1]['cost'], 'flete en destino: no se cobra en la tienda' );

		$lima = Carriers::options_for( $all, 'PE', 'LMA' );
		$this->assertCount( 1, $lima );
		$this->assertSame( 'b', $lima[0]['carrier']['id'] );

		$this->assertSame( array(), Carriers::options_for( $all, 'CL', 'ARE' ) );
		$this->assertCount( 1, Carriers::options_for( $all, 'PE', '' ), 'sin departamento solo aplica cobertura total' );
	}
}
