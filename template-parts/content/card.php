<?php
/**
 * Tarjeta de entrada para listados (blog, centro técnico, búsqueda).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_heading = isset( $args['heading'] ) ? $args['heading'] : 'h2';
$sercon_agro_heading = in_array( $sercon_agro_heading, array( 'h2', 'h3' ), true ) ? $sercon_agro_heading : 'h2';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'sa-post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="sa-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'sercon-agro-card', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>
	<div class="sa-post-card__body">
		<<?php echo esc_html( $sercon_agro_heading ); ?> class="sa-post-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $sercon_agro_heading ); ?>>
		<p class="sa-post-card__date"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
		<div class="sa-post-card__excerpt"><?php the_excerpt(); ?></div>
	</div>
</article>
