<?php
/**
 * Footer: menús de atención al cliente y políticas.
 * Las políticas (privacidad, términos, envíos, devoluciones) se enlazan desde
 * el menú "Footer: políticas y legales". Si no existe, se usa la página de
 * privacidad y la de términos de WooCommerce cuando estén configuradas.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_menus = array(
	'footer' => __( 'Atención al cliente', 'sercon-agro' ),
	'legal'  => __( 'Políticas', 'sercon-agro' ),
);

foreach ( $sercon_agro_menus as $sercon_agro_location => $sercon_agro_title ) :
	if ( has_nav_menu( $sercon_agro_location ) ) :
		?>
		<nav class="sa-footer__nav" aria-label="<?php echo esc_attr( $sercon_agro_title ); ?>">
			<h2 class="sa-footer__title"><?php echo esc_html( $sercon_agro_title ); ?></h2>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => $sercon_agro_location,
					'container'      => false,
					'menu_class'     => 'sa-footer__menu',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>
		<?php
	elseif ( 'legal' === $sercon_agro_location ) :
		$sercon_agro_links = array();
		$sercon_agro_privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $sercon_agro_privacy && 'publish' === get_post_status( $sercon_agro_privacy ) ) {
			$sercon_agro_links[] = array( get_permalink( $sercon_agro_privacy ), get_the_title( $sercon_agro_privacy ) );
		}
		if ( function_exists( 'wc_terms_and_conditions_page_id' ) ) {
			$sercon_agro_terms = (int) wc_terms_and_conditions_page_id();
			if ( $sercon_agro_terms && 'publish' === get_post_status( $sercon_agro_terms ) ) {
				$sercon_agro_links[] = array( get_permalink( $sercon_agro_terms ), get_the_title( $sercon_agro_terms ) );
			}
		}
		if ( $sercon_agro_links ) :
			?>
			<nav class="sa-footer__nav" aria-label="<?php echo esc_attr( $sercon_agro_title ); ?>">
				<h2 class="sa-footer__title"><?php echo esc_html( $sercon_agro_title ); ?></h2>
				<ul class="sa-footer__menu">
					<?php foreach ( $sercon_agro_links as $sercon_agro_link ) : ?>
						<li><a href="<?php echo esc_url( $sercon_agro_link[0] ); ?>"><?php echo esc_html( $sercon_agro_link[1] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<?php
		endif;
	endif;
endforeach;
