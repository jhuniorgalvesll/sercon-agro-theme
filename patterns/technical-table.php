<?php
/**
 * Title: Tabla técnica de producto
 * Slug: sercon-agro/technical-table
 * Categories: sercon-agro, text
 * Keywords: ficha técnica, ingrediente activo, dosis, cultivo
 * Description: Tabla de datos técnicos legible por personas y buscadores. Completa solo con datos de la etiqueta o ficha técnica oficial.
 *
 * @package SerconAgro
 */

$sercon_agro_rows = array(
	__( 'Ingrediente activo', 'sercon-agro' ),
	__( 'Concentración', 'sercon-agro' ),
	__( 'Formulación', 'sercon-agro' ),
	__( 'Cultivos autorizados', 'sercon-agro' ),
	__( 'Plagas o enfermedades', 'sercon-agro' ),
	__( 'Registro agrícola', 'sercon-agro' ),
);
?>
<!-- wp:table {"className":"is-style-sa-technical"} -->
<figure class="wp-block-table is-style-sa-technical"><table><tbody>
<?php foreach ( $sercon_agro_rows as $sercon_agro_row ) : ?>
<tr><th><?php echo esc_html( $sercon_agro_row ); ?></th><td>—</td></tr>
<?php endforeach; ?>
</tbody></table><figcaption class="wp-element-caption"><?php esc_html_e( 'Fuente: etiqueta y ficha técnica del fabricante.', 'sercon-agro' ); ?></figcaption></figure>
<!-- /wp:table -->
