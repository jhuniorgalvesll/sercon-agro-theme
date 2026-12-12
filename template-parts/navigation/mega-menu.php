<?php
/**
 * Contenido por defecto del megamenú: lista vertical (nivel 1) y, al pasar
 * el ratón o enfocar un elemento, su panel con columnas (nivel 2) y enlaces
 * (nivel 3). Las etiquetas («Nuevo», «Oferta») salen de la descripción del
 * elemento del menú.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_tree = sercon_agro_mega_menu_tree();
if ( ! $sercon_agro_tree ) {
	return;
}

$sercon_agro_badge = static function ( $text ) {
	if ( '' === $text ) {
		return '';
	}
	if ( function_exists( 'mb_substr' ) ) {
		$text = mb_substr( $text, 0, 12 );
	}
	return ' <span class="sa-mega__badge">' . esc_html( $text ) . '</span>';
};
?>
<ul class="sa-mega">
	<?php foreach ( $sercon_agro_tree as $sercon_agro_i => $sercon_agro_top ) : ?>
		<?php $sercon_agro_has_panel = ! empty( $sercon_agro_top['children'] ); ?>
		<li class="sa-mega__item<?php echo $sercon_agro_has_panel ? ' has-panel' : ''; ?><?php echo 0 === $sercon_agro_i ? ' is-active' : ''; ?>">
			<a class="sa-mega__link" href="<?php echo esc_url( $sercon_agro_top['url'] ); ?>">
				<span><?php echo esc_html( $sercon_agro_top['title'] ); ?><?php echo $sercon_agro_badge( $sercon_agro_top['badge'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?></span>
				<?php if ( $sercon_agro_has_panel ) : ?>
					<?php sercon_agro_the_icon( 'right', 16 ); ?>
				<?php endif; ?>
			</a>
			<?php if ( $sercon_agro_has_panel ) : ?>
				<div class="sa-mega__panel">
					<p class="sa-mega__panel-title">
						<a href="<?php echo esc_url( $sercon_agro_top['url'] ); ?>">
							<?php
							/* translators: %s: category name. */
							echo esc_html( sprintf( __( 'Ver todo en %s', 'sercon-agro' ), $sercon_agro_top['title'] ) );
							?>
						</a>
					</p>
					<div class="sa-mega__cols">
						<?php foreach ( $sercon_agro_top['children'] as $sercon_agro_col ) : ?>
							<div class="sa-mega__col">
								<a class="sa-mega__heading" href="<?php echo esc_url( $sercon_agro_col['url'] ); ?>"><?php echo esc_html( $sercon_agro_col['title'] ); ?><?php echo $sercon_agro_badge( $sercon_agro_col['badge'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?></a>
								<?php if ( ! empty( $sercon_agro_col['children'] ) ) : ?>
									<ul>
										<?php foreach ( $sercon_agro_col['children'] as $sercon_agro_leaf ) : ?>
											<li><a href="<?php echo esc_url( $sercon_agro_leaf['url'] ); ?>"><?php echo esc_html( $sercon_agro_leaf['title'] ); ?><?php echo $sercon_agro_badge( $sercon_agro_leaf['badge'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?></a></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
