<?php
/**
 * Desinstalación: elimina solo los datos propios del plugin.
 *
 * @package SerconUpdateManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'sercon_um_repo', 'sercon_um_channel', 'sercon_um_auto_update', 'sercon_um_state', 'sercon_um_log', 'sercon_um_rate', 'sercon_um_last_check' ) as $sercon_um_option ) {
	delete_option( $sercon_um_option );
	delete_site_option( $sercon_um_option );
}
wp_clear_scheduled_hook( 'sercon_um_check' );
