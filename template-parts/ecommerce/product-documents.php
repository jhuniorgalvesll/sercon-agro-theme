<?php
/**
 * Pestaña "Documentos técnicos" de la ficha de producto.
 * Los datos provienen de metadatos gestionados por plugins (ver
 * sercon_agro_product_technical_data()); el tema no los almacena.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_data = isset( $args['data'] ) ? $args['data'] : array();
?>
<h2><?php esc_html_e( 'Documentos técnicos', 'sercon-agro' ); ?></h2>
<?php if ( ! empty( $sercon_agro_data['registro'] ) ) : ?>
	<table class="sa-tech-table">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Registro agrícola', 'sercon-agro' ); ?></th>
				<td><?php echo esc_html( $sercon_agro_data['registro'] ); ?></td>
			</tr>
		</tbody>
	</table>
<?php endif; ?>
<?php if ( ! empty( $sercon_agro_data['documents'] ) ) : ?>
	<ul class="sa-documents">
		<?php foreach ( $sercon_agro_data['documents'] as $sercon_agro_doc ) : ?>
			<li>
				<a class="sa-documents__link" href="<?php echo esc_url( $sercon_agro_doc['url'] ); ?>" target="_blank" rel="noopener">
					<?php sercon_agro_the_icon( 'document', 22 ); ?>
					<span><?php echo esc_html( $sercon_agro_doc['label'] ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
