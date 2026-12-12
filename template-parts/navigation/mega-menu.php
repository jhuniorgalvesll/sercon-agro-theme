<?php
/**
 * Contenido por defecto del megamenú.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( has_nav_menu( 'departments' ) ) {
	wp_nav_menu(
		array(
			'theme_location' => 'departments',
			'container'      => false,
			'menu_class'     => 'sa-mega-menu__list',
			'depth'          => 3,
			'fallback_cb'    => false,
		)
	);
	return;
}

$sercon_agro_tree = sercon_agro_product_category_tree();
if ( ! $sercon_agro_tree ) {
	return;
}
?>
<ul class="sa-mega-menu__list sa-mega-menu__list--auto">
	<?php foreach ( $sercon_agro_tree as $sercon_agro_node ) : ?>
		<li class="sa-mega-menu__item">
			<a class="sa-mega-menu__link" href="<?php echo esc_url( get_term_link( $sercon_agro_node['term'] ) ); ?>"><?php echo esc_html( $sercon_agro_node['term']->name ); ?></a>
			<?php if ( $sercon_agro_node['children'] ) : ?>
				<ul class="sa-mega-menu__sub">
					<?php foreach ( array_slice( $sercon_agro_node['children'], 0, 8 ) as $sercon_agro_child ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $sercon_agro_child ) ); ?>"><?php echo esc_html( $sercon_agro_child->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
