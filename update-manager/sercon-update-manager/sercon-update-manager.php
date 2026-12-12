<?php
/**
 * Plugin Name:       SERCON Update Manager
 * Plugin URI:        https://github.com/jhuniorgalvesll/sercon-agro-theme
 * Description:       Actualizaciones verificadas (SHA-256) de SERCON Agro Theme desde GitHub Releases, integradas en las pantallas nativas de WordPress. Canales Stable/Beta/Development y restauración de versiones.
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Lliuya
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sercon-update-manager
 * Domain Path:       /languages
 * Update URI:        false
 *
 * @package SerconUpdateManager
 */

defined( 'ABSPATH' ) || exit;

define( 'SERCON_UM_VERSION', '1.1.0' );
define( 'SERCON_UM_FILE', __FILE__ );
define( 'SERCON_UM_DEFAULT_REPO', 'jhuniorgalvesll/sercon-agro-theme' );

require_once __DIR__ . '/includes/class-release-selector.php';
require_once __DIR__ . '/includes/class-logger.php';
require_once __DIR__ . '/includes/class-github-client.php';
require_once __DIR__ . '/includes/class-theme-updater.php';
require_once __DIR__ . '/includes/class-admin.php';

/**
 * Paquetes gestionados. Preparado para añadir futuros desarrollos de
 * SERCON Agro mediante el filtro sercon_um_packages (hoy: temas).
 *
 * @return array<int,array{slug:string,repo:string,text_domain:string}>
 */
function sercon_um_packages() {
	$repo = defined( 'SERCON_UM_REPO' ) ? (string) SERCON_UM_REPO : (string) get_option( 'sercon_um_repo', SERCON_UM_DEFAULT_REPO );
	return (array) apply_filters(
		'sercon_um_packages',
		array(
			array(
				'slug'        => 'sercon-agro',
				'repo'        => $repo,
				'text_domain' => 'sercon-agro',
			),
		)
	);
}

/**
 * Arranque.
 */
function sercon_um_boot() {
	load_plugin_textdomain( 'sercon-update-manager', false, dirname( plugin_basename( SERCON_UM_FILE ) ) . '/languages' );
	foreach ( sercon_um_packages() as $package ) {
		if ( empty( $package['slug'] ) || empty( $package['repo'] ) || ! SerconUM\Release_Selector::is_valid_repo( $package['repo'] ) ) {
			continue;
		}
		$updater = new SerconUM\Theme_Updater( $package );
		$updater->register();
		if ( is_admin() ) {
			( new SerconUM\Admin( $updater ) )->register();
		}
		break; // La interfaz administra el tema principal; más paquetes en versiones futuras.
	}
}
add_action( 'plugins_loaded', 'sercon_um_boot' );

/**
 * Comprobación programada dos veces al día (nunca en visitas de clientes).
 */
function sercon_um_activate() {
	if ( ! wp_next_scheduled( 'sercon_um_check' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'sercon_um_check' );
	}
}
register_activation_hook( __FILE__, 'sercon_um_activate' );

/**
 * Limpieza al desactivar.
 */
function sercon_um_deactivate() {
	wp_clear_scheduled_hook( 'sercon_um_check' );
}
register_deactivation_hook( __FILE__, 'sercon_um_deactivate' );

/**
 * ¿El administrador activó las actualizaciones automáticas (solo canal Stable)?
 *
 * @return bool
 */
function sercon_um_auto_update_enabled() {
	return (bool) get_option( 'sercon_um_auto_update', false ) && 'stable' === SerconUM\Theme_Updater::channel();
}

/**
 * Actualizaciones automáticas de los paquetes administrados:
 * - Ajustes → SERCON Updates → "Actualizaciones automáticas" (canal Stable):
 *   se instalan solas las nuevas versiones estables.
 * - Sin esa opción, quedan desactivadas (cada actualización con un clic),
 *   salvo que se defina SERCON_UM_ALLOW_AUTO_UPDATE en wp-config.php, que
 *   respeta lo elegido en Apariencia → Temas.
 * Nunca se instala nada que no sea una release publicada y verificada.
 *
 * @param bool|null $update Decisión actual.
 * @param object    $item   Elemento a actualizar.
 * @return bool|null
 */
function sercon_um_auto_update_theme( $update, $item ) {
	$slug = is_object( $item ) && isset( $item->theme ) ? $item->theme : '';
	foreach ( sercon_um_packages() as $package ) {
		if ( isset( $package['slug'] ) && $package['slug'] === $slug ) {
			if ( sercon_um_auto_update_enabled() ) {
				return true;
			}
			return ( defined( 'SERCON_UM_ALLOW_AUTO_UPDATE' ) && SERCON_UM_ALLOW_AUTO_UPDATE ) ? $update : false;
		}
	}
	return $update;
}
add_filter( 'auto_update_theme', 'sercon_um_auto_update_theme', 20, 2 );
