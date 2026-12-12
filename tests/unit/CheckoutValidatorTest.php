<?php
/**
 * Pruebas de SerconAgro\Checkout\Validator y SerconAgro\Checkout\Carriers.
 *
 * @package SerconAgro
 */

use PHPUnit\Framework\TestCase;
use SerconAgro\Checkout\Carriers;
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

	public function test_seeds_are_disabled_and_without_data() {
		$seeds = Carriers::seeds();
		$this->assertCount( 6, $seeds );
		foreach ( $seeds as $carrier ) {
			$this->assertFalse( $carrier['enabled'] );
			$this->assertSame( array(), $carrier['states'] );
			$this->assertSame( 'list', $carrier['coverage'] );
			foreach ( $carrier['modes'] as $mode ) {
				$this->assertFalse( $mode['enabled'] );
				$this->assertSame( '', $mode['cost'] );
				$this->assertSame( '', $mode['eta'] );
			}
		}
		$this->assertSame( array(), Carriers::options_for( $seeds, 'PE', 'LMA' ) );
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
