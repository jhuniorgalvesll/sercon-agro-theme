<?php
/**
 * Botón flotante de WhatsApp (enlace directo, sin scripts de terceros).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_message = '';
if ( is_singular( 'product' ) ) {
	/* translators: %s: product name. */
	$sercon_agro_message = sprintf( __( 'Hola, quiero información sobre: %s', 'sercon-agro' ), get_the_title() );
}
?>
<a class="sa-whatsapp" href="<?php echo esc_url( sercon_agro_whatsapp_url( $sercon_agro_message ) ); ?>" rel="noopener" target="_blank">
	<?php sercon_agro_the_icon( 'whatsapp', 28 ); ?>
	<span class="screen-reader-text"><?php esc_html_e( 'Escríbenos por WhatsApp (se abre en una pestaña nueva)', 'sercon-agro' ); ?></span>
</a>
