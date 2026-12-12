<?php
/**
 * Pruebas de SerconUM\Release_Selector.
 *
 * @package SerconUpdateManager
 */

use PHPUnit\Framework\TestCase;
use SerconUM\Release_Selector as RS;

/**
 * Selección de versiones, canales, manifiestos y sumas de verificación.
 */
final class ReleaseSelectorTest extends TestCase {

	/**
	 * Release simulada con los recursos esperados.
	 *
	 * @param string $tag        Etiqueta.
	 * @param bool   $prerelease Prerelease.
	 * @param bool   $draft      Borrador.
	 * @param bool   $assets     Incluir recursos.
	 * @return array
	 */
	private function release( $tag, $prerelease = false, $draft = false, $assets = true ) {
		$v = ltrim( $tag, 'v' );
		return array(
			'tag_name'   => $tag,
			'prerelease' => $prerelease,
			'draft'      => $draft,
			'assets'     => $assets ? array(
				array( 'name' => "sercon-agro-$v.zip" ),
				array( 'name' => "sercon-agro-$v.json" ),
			) : array( array( 'name' => 'source.zip' ) ),
		);
	}

	public function test_version_from_tag() {
		$this->assertSame( '1.2.3', RS::version_from_tag( 'v1.2.3' ) );
		$this->assertSame( '1.2.3', RS::version_from_tag( '1.2.3' ) );
		$this->assertSame( '2.0.0-beta.1', RS::version_from_tag( 'v2.0.0-beta.1' ) );
		$this->assertSame( '', RS::version_from_tag( 'latest' ) );
		$this->assertSame( '', RS::version_from_tag( 'v1.2' ) );
		$this->assertSame( '', RS::version_from_tag( 'v1.2.3; rm -rf' ) );
	}

	public function test_channel_of() {
		$this->assertSame( 'stable', RS::channel_of( '1.0.0' ) );
		$this->assertSame( 'beta', RS::channel_of( '1.1.0-beta.2' ) );
		$this->assertSame( 'beta', RS::channel_of( '1.1.0-rc.1' ) );
		$this->assertSame( 'development', RS::channel_of( '1.1.0-dev.5' ) );
		$this->assertSame( 'development', RS::channel_of( '1.1.0-alpha' ) );
	}

	public function test_allowed_in_channel() {
		$this->assertTrue( RS::allowed_in_channel( '1.0.0', 'stable' ) );
		$this->assertFalse( RS::allowed_in_channel( '1.1.0-beta.1', 'stable' ) );
		$this->assertFalse( RS::allowed_in_channel( '1.1.0-dev.1', 'stable' ) );
		$this->assertTrue( RS::allowed_in_channel( '1.1.0-beta.1', 'beta' ) );
		$this->assertFalse( RS::allowed_in_channel( '1.1.0-dev.1', 'beta' ) );
		$this->assertTrue( RS::allowed_in_channel( '1.1.0-dev.1', 'development' ) );
		$this->assertFalse( RS::allowed_in_channel( '1.1.0-beta.1', 'canal-inventado' ) );
	}

	public function test_candidates_stable_filters_and_sorts() {
		$releases = array(
			$this->release( 'v1.0.0' ),
			$this->release( 'v1.2.0' ),
			$this->release( 'v1.10.0' ),
			$this->release( 'v2.0.0-beta.1', true ),
			$this->release( 'v3.0.0', false, true ),         // Borrador.
			$this->release( 'v1.11.0', true ),               // Marcada prerelease.
			$this->release( 'v1.12.0', false, false, false ), // Sin recursos.
			$this->release( 'nightly' ),
		);
		$found    = RS::candidates( $releases, 'sercon-agro', 'stable' );
		$this->assertSame( array( '1.10.0', '1.2.0', '1.0.0' ), array_column( $found, 'version' ) );
		$this->assertSame( 'sercon-agro-1.10.0.zip', $found[0]['zip']['name'] );
	}

	public function test_candidates_beta_includes_prerelease() {
		$releases = array( $this->release( 'v1.0.0' ), $this->release( 'v1.1.0-beta.1', true ), $this->release( 'v1.1.0-dev.1', true ) );
		$this->assertSame( array( '1.1.0-beta.1', '1.0.0' ), array_column( RS::candidates( $releases, 'sercon-agro', 'beta' ), 'version' ) );
		$this->assertSame( array( '1.1.0-beta.1', '1.1.0-dev.1', '1.0.0' ), array_column( RS::candidates( $releases, 'sercon-agro', 'development' ), 'version' ) );
	}

	public function test_candidates_ignores_other_slug() {
		$this->assertSame( array(), RS::candidates( array( $this->release( 'v1.0.0' ) ), 'otro-tema', 'stable' ) );
	}

	public function test_validate_manifest() {
		$ok = array(
			'slug'    => 'sercon-agro',
			'version' => '1.2.0',
			'sha256'  => str_repeat( 'a', 64 ),
			'package' => 'sercon-agro-1.2.0.zip',
		);
		$this->assertTrue( RS::validate_manifest( $ok, 'sercon-agro', '1.2.0' ) );
		$this->assertSame( 'manifest_invalid', RS::validate_manifest( 'x', 'sercon-agro', '1.2.0' ) );
		$this->assertSame( 'manifest_slug_mismatch', RS::validate_manifest( array_merge( $ok, array( 'slug' => 'x' ) ), 'sercon-agro', '1.2.0' ) );
		$this->assertSame( 'manifest_version_mismatch', RS::validate_manifest( $ok, 'sercon-agro', '1.3.0' ) );
		$this->assertSame( 'manifest_checksum_missing', RS::validate_manifest( array_merge( $ok, array( 'sha256' => 'abc' ) ), 'sercon-agro', '1.2.0' ) );
		$this->assertSame( 'manifest_package_mismatch', RS::validate_manifest( array_merge( $ok, array( 'package' => 'evil.zip' ) ), 'sercon-agro', '1.2.0' ) );
	}

	public function test_check_requirements() {
		$m = array(
			'requires_wp'  => '6.6',
			'requires_php' => '7.4',
		);
		$this->assertTrue( RS::check_requirements( $m, '7.2', '8.3.6' ) );
		$this->assertSame( 'requires_wp', RS::check_requirements( $m, '6.5', '8.3.6' ) );
		$this->assertSame( 'requires_php', RS::check_requirements( $m, '7.2', '7.3.0' ) );
		$this->assertTrue( RS::check_requirements( array(), '5.0', '7.0' ) );
	}

	public function test_verify_checksum() {
		$file = tempnam( sys_get_temp_dir(), 'sum' );
		file_put_contents( $file, 'paquete' );
		$hash = hash( 'sha256', 'paquete' );
		$this->assertTrue( RS::verify_checksum( $file, $hash ) );
		$this->assertFalse( RS::verify_checksum( $file, str_repeat( '0', 64 ) ) );
		$this->assertFalse( RS::verify_checksum( $file, 'no-es-hash' ) );
		file_put_contents( $file, 'paquete alterado' );
		$this->assertFalse( RS::verify_checksum( $file, $hash ) );
		unlink( $file );
		$this->assertFalse( RS::verify_checksum( $file, $hash ) );
	}

	public function test_is_valid_repo() {
		$this->assertTrue( RS::is_valid_repo( 'jhuniorgalvesll/sercon-agro-theme' ) );
		$this->assertFalse( RS::is_valid_repo( 'https://github.com/a/b' ) );
		$this->assertFalse( RS::is_valid_repo( '../../etc' ) );
		$this->assertFalse( RS::is_valid_repo( 'solo-usuario' ) );
	}

	public function test_markdown_is_escaped() {
		$html = RS::markdown_to_html( "## Cambios\n- <script>alert(1)</script>\n\nTexto & más" );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '<h3>Cambios</h3>', $html );
		$this->assertStringContainsString( '<li>&lt;script&gt;', $html );
		$this->assertStringContainsString( '<p>Texto &amp; más</p>', $html );
	}
}
