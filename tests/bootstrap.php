<?php
/**
 * Bootstrap de pruebas unitarias (sin WordPress).
 *
 * @package SerconUpdateManager
 */

define( 'SERCON_UM_TESTS', true );

require dirname( __DIR__ ) . '/vendor/autoload.php';
require dirname( __DIR__ ) . '/update-manager/sercon-update-manager/includes/class-release-selector.php';
require dirname( __DIR__ ) . '/inc/checkout/class-validator.php';
require dirname( __DIR__ ) . '/inc/checkout/class-carriers.php';
require dirname( __DIR__ ) . '/inc/checkout/class-ubigeo.php';
