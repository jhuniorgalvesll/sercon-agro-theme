<?php
/**
 * Logotipo o nombre del sitio.
 * El H1 de cada vista lo define su plantilla, no el logotipo.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sa-header__brand">
	<?php if ( has_custom_logo() ) : ?>
		<?php the_custom_logo(); ?>
	<?php else : ?>
		<a class="sa-header__site-name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php sercon_agro_the_icon( 'leaf', 28 ); ?>
			<span><?php bloginfo( 'name' ); ?></span>
		</a>
	<?php endif; ?>
</div>
