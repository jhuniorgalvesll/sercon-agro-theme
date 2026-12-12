<?php
/**
 * Columnas del footer. Cada columna se sustituye por su área de widgets
 * (Footer: columna N) cuando ésta contiene widgets.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_columns = array();
$sercon_agro_index   = 0;

foreach ( sercon_agro_footer_components() as $sercon_agro_key => $sercon_agro_component ) {
	++$sercon_agro_index;
	$sercon_agro_sidebar = 'footer-' . $sercon_agro_index;

	ob_start();
	if ( is_active_sidebar( $sercon_agro_sidebar ) ) {
		dynamic_sidebar( $sercon_agro_sidebar );
	} elseif ( empty( $sercon_agro_component['option'] ) || sercon_agro_option( $sercon_agro_component['option'] ) ) {
		sercon_agro_part( $sercon_agro_component['part'] );
	}
	$sercon_agro_html = trim( (string) ob_get_clean() );

	if ( '' !== $sercon_agro_html ) {
		$sercon_agro_columns[ $sercon_agro_key ] = $sercon_agro_html;
	}
}

// Widgets en columnas adicionales sin componente asociado.
for ( $sercon_agro_i = $sercon_agro_index + 1; $sercon_agro_i <= 4; $sercon_agro_i++ ) {
	if ( is_active_sidebar( 'footer-' . $sercon_agro_i ) ) {
		ob_start();
		dynamic_sidebar( 'footer-' . $sercon_agro_i );
		$sercon_agro_columns[ 'widgets-' . $sercon_agro_i ] = (string) ob_get_clean();
	}
}

if ( ! $sercon_agro_columns ) {
	return;
}
?>
<div class="sa-footer__main">
	<div class="sa-container sa-footer__grid">
		<?php foreach ( $sercon_agro_columns as $sercon_agro_key => $sercon_agro_html ) : ?>
			<div class="sa-footer__col sa-footer__col--<?php echo esc_attr( $sercon_agro_key ); ?>">
				<?php echo $sercon_agro_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generado por plantillas del tema y widgets nativos, ya escapados. ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>
