<?php
/**
 * Panel lateral izquierdo (móvil y tablet): saludo y cuenta, categorías en
 * acordeón de tres niveles, menús del sitio y contacto. Diálogo accesible.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_tree     = sercon_agro_option( 'header_departments' ) ? sercon_agro_mega_menu_tree() : array();
$sercon_agro_user     = wp_get_current_user();
$sercon_agro_shop     = sercon_agro_is_woocommerce_active();
$sercon_agro_account  = $sercon_agro_shop ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$sercon_agro_name     = $sercon_agro_user->exists() ? ( '' !== $sercon_agro_user->first_name ? $sercon_agro_user->first_name : $sercon_agro_user->display_name ) : '';
$sercon_agro_whatsapp = sercon_agro_whatsapp_url();
$sercon_agro_phone    = (string) sercon_agro_option( 'contact_phone' );
?>
<div id="sa-drawer" class="sa-drawer" role="dialog" aria-modal="true" aria-labelledby="sa-drawer-title" hidden>
	<div class="sa-drawer__backdrop" data-sa-close></div>
	<div class="sa-drawer__panel">
		<div class="sa-drawer__header">
			<div class="sa-drawer__user">
				<?php sercon_agro_the_icon( 'user', 28 ); ?>
				<div>
					<p id="sa-drawer-title" class="sa-drawer__title">
						<?php
						if ( '' !== $sercon_agro_name ) {
							/* translators: %s: customer first name. */
							echo esc_html( sprintf( __( 'Hola, %s', 'sercon-agro' ), $sercon_agro_name ) );
						} else {
							esc_html_e( 'Hola,', 'sercon-agro' );
						}
						?>
					</p>
					<a class="sa-drawer__account" href="<?php echo esc_url( $sercon_agro_account ); ?>">
						<?php echo '' !== $sercon_agro_name ? esc_html__( 'Ir a Mi cuenta', 'sercon-agro' ) : esc_html__( 'Ingresa a tu cuenta', 'sercon-agro' ); ?>
					</a>
				</div>
			</div>
			<button type="button" class="sa-icon-button sa-drawer__close" data-sa-close>
				<?php sercon_agro_the_icon( 'close', 22 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Cerrar menú', 'sercon-agro' ); ?></span>
			</button>
		</div>
		<div class="sa-drawer__body">
			<?php if ( $sercon_agro_tree ) : ?>
				<p class="sa-drawer__heading"><?php esc_html_e( 'Categorías', 'sercon-agro' ); ?></p>
				<ul class="sa-drawer__tree">
					<?php foreach ( $sercon_agro_tree as $sercon_agro_i => $sercon_agro_top ) : ?>
						<li>
							<?php if ( empty( $sercon_agro_top['children'] ) ) : ?>
								<a class="sa-drawer__row" href="<?php echo esc_url( $sercon_agro_top['url'] ); ?>"><?php echo esc_html( $sercon_agro_top['title'] ); ?></a>
							<?php else : ?>
								<?php $sercon_agro_id = 'sa-drawer-cat-' . $sercon_agro_i; ?>
								<button type="button" class="sa-drawer__row" aria-expanded="false" aria-controls="<?php echo esc_attr( $sercon_agro_id ); ?>" data-sa-accordion>
									<span><?php echo esc_html( $sercon_agro_top['title'] ); ?></span>
									<?php sercon_agro_the_icon( 'chevron', 18 ); ?>
								</button>
								<ul id="<?php echo esc_attr( $sercon_agro_id ); ?>" class="sa-drawer__sub" hidden>
									<li>
										<a class="sa-drawer__row sa-drawer__row--all" href="<?php echo esc_url( $sercon_agro_top['url'] ); ?>">
											<?php
											/* translators: %s: category name. */
											echo esc_html( sprintf( __( 'Ver todo en %s', 'sercon-agro' ), $sercon_agro_top['title'] ) );
											?>
										</a>
									</li>
									<?php foreach ( $sercon_agro_top['children'] as $sercon_agro_j => $sercon_agro_col ) : ?>
										<li>
											<?php if ( empty( $sercon_agro_col['children'] ) ) : ?>
												<a class="sa-drawer__row" href="<?php echo esc_url( $sercon_agro_col['url'] ); ?>"><?php echo esc_html( $sercon_agro_col['title'] ); ?></a>
											<?php else : ?>
												<?php $sercon_agro_sub_id = $sercon_agro_id . '-' . $sercon_agro_j; ?>
												<button type="button" class="sa-drawer__row" aria-expanded="false" aria-controls="<?php echo esc_attr( $sercon_agro_sub_id ); ?>" data-sa-accordion>
													<span><?php echo esc_html( $sercon_agro_col['title'] ); ?></span>
													<?php sercon_agro_the_icon( 'chevron', 16 ); ?>
												</button>
												<ul id="<?php echo esc_attr( $sercon_agro_sub_id ); ?>" class="sa-drawer__sub" hidden>
													<li><a class="sa-drawer__row sa-drawer__row--all" href="<?php echo esc_url( $sercon_agro_col['url'] ); ?>"><?php esc_html_e( 'Ver todo', 'sercon-agro' ); ?></a></li>
													<?php foreach ( $sercon_agro_col['children'] as $sercon_agro_leaf ) : ?>
														<li><a class="sa-drawer__row" href="<?php echo esc_url( $sercon_agro_leaf['url'] ); ?>"><?php echo esc_html( $sercon_agro_leaf['title'] ); ?></a></li>
													<?php endforeach; ?>
												</ul>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php
			foreach ( array( 'primary', 'header_secondary' ) as $sercon_agro_location ) {
				if ( has_nav_menu( $sercon_agro_location ) ) {
					if ( 'primary' === $sercon_agro_location ) {
						echo '<p class="sa-drawer__heading">' . esc_html__( 'Menú', 'sercon-agro' ) . '</p>';
					}
					wp_nav_menu(
						array(
							'theme_location'       => $sercon_agro_location,
							'container'            => 'nav',
							'container_aria_label' => 'primary' === $sercon_agro_location ? __( 'Menú principal', 'sercon-agro' ) : __( 'Enlaces', 'sercon-agro' ),
							'menu_class'           => 'sa-drawer__menu',
							'menu_id'              => 'sa-drawer-' . $sercon_agro_location,
							'depth'                => 3,
							'fallback_cb'          => false,
						)
					);
				}
			}
			?>

			<?php if ( '' !== $sercon_agro_whatsapp || '' !== $sercon_agro_phone ) : ?>
				<p class="sa-drawer__heading"><?php esc_html_e( 'Atención al cliente', 'sercon-agro' ); ?></p>
				<ul class="sa-drawer__menu sa-drawer__contact">
					<?php if ( '' !== $sercon_agro_whatsapp ) : ?>
						<li><a href="<?php echo esc_url( $sercon_agro_whatsapp ); ?>" target="_blank" rel="noopener"><?php sercon_agro_the_icon( 'whatsapp', 20 ); ?> <?php esc_html_e( 'Escríbenos por WhatsApp', 'sercon-agro' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'sercon-agro' ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( '' !== $sercon_agro_phone ) : ?>
						<li><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $sercon_agro_phone ) ); ?>"><?php sercon_agro_the_icon( 'phone', 20 ); ?> <?php echo esc_html( $sercon_agro_phone ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>

			<?php
			/** Contenido adicional del panel móvil. @since 1.0.0 */
			do_action( 'sercon_agro_mobile_drawer_content' );
			?>
		</div>
	</div>
</div>
