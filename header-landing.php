<?php
/**
 * Cabecera mínima para la plantilla Landing.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'sa-landing' ); ?>>
<?php wp_body_open(); ?>
<div id="sa-page" class="sa-site">
	<header class="sa-header sa-header--minimal">
		<div class="sa-container sa-header__inner">
			<?php sercon_agro_part( 'header/branding' ); ?>
		</div>
	</header>
	<main id="sa-main" class="sa-main" tabindex="-1">
