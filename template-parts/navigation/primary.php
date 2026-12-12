<?php
/**
 * Menú principal (escritorio).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( ! has_nav_menu( 'primary' ) ) {
	return;
}

wp_nav_menu(
	array(
		'theme_location' => 'primary',
		'container'      => false,
		'menu_class'     => 'sa-menu',
		'menu_id'        => 'sa-primary-menu',
		'depth'          => 3,
		'fallback_cb'    => false,
	)
);
