<?php
/**
 * Portada: banner comercial principal (hasta 3 diapositivas configurables).
 * Sin diapositivas configuradas se muestra un encabezado sencillo con el
 * nombre y la descripción del sitio (el H1 de la portada siempre es visible).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_slides = array();
for ( $sercon_agro_i = 1; $sercon_agro_i <= 3; $sercon_agro_i++ ) {
	$sercon_agro_slide = array(
		'image'  => absint( sercon_agro_option( "hero_{$sercon_agro_i}_image" ) ),
		'title'  => (string) sercon_agro_option( "hero_{$sercon_agro_i}_title" ),
		'text'   => (string) sercon_agro_option( "hero_{$sercon_agro_i}_text" ),
		'button' => (string) sercon_agro_option( "hero_{$sercon_agro_i}_button" ),
		'url'    => (string) sercon_agro_option( "hero_{$sercon_agro_i}_url" ),
	);
	if ( $sercon_agro_slide['image'] || '' !== $sercon_agro_slide['title'] ) {
		$sercon_agro_slides[] = $sercon_agro_slide;
	}
}

/**
 * Filtra las diapositivas del banner principal.
 *
 * @since 1.0.0
 * @param array $slides Diapositivas (image, title, text, button, url).
 */
$sercon_agro_slides = apply_filters( 'sercon_agro_hero_slides', $sercon_agro_slides );

if ( ! $sercon_agro_slides ) :
	?>
	<section class="sa-home-intro">
		<div class="sa-container">
			<h1 class="sa-home-intro__title"><?php bloginfo( 'name' ); ?></h1>
			<?php if ( get_bloginfo( 'description' ) ) : ?>
				<p class="sa-home-intro__text"><?php bloginfo( 'description' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return;
endif;

$sercon_agro_multi = count( $sercon_agro_slides ) > 1;
?>
<section class="sa-hero" aria-roledescription="<?php echo $sercon_agro_multi ? esc_attr__( 'carrusel', 'sercon-agro' ) : ''; ?>" aria-label="<?php esc_attr_e( 'Destacados', 'sercon-agro' ); ?>">
	<div class="sa-container">
		<div class="sa-hero__track" data-sa-rail tabindex="0">
			<?php foreach ( $sercon_agro_slides as $sercon_agro_index => $sercon_agro_slide ) : ?>
				<?php $sercon_agro_tag = 0 === $sercon_agro_index ? 'h1' : 'h2'; ?>
				<div class="sa-hero__slide<?php echo $sercon_agro_slide['image'] ? ' has-image' : ''; ?>" <?php echo $sercon_agro_multi ? 'role="group" aria-roledescription="' . esc_attr__( 'diapositiva', 'sercon-agro' ) . '" aria-label="' . esc_attr( ( $sercon_agro_index + 1 ) . ' / ' . count( $sercon_agro_slides ) ) . '"' : ''; ?>>
					<?php if ( $sercon_agro_slide['image'] ) : ?>
						<div class="sa-hero__media">
							<?php echo sercon_agro_image( $sercon_agro_slide['image'], 'sercon-agro-hero', 0 === $sercon_agro_index ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapa. ?>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $sercon_agro_slide['title'] || '' !== $sercon_agro_slide['text'] ) : ?>
						<div class="sa-hero__content">
							<?php if ( '' !== $sercon_agro_slide['title'] ) : ?>
								<<?php echo esc_html( $sercon_agro_tag ); ?> class="sa-hero__title"><?php echo esc_html( $sercon_agro_slide['title'] ); ?></<?php echo esc_html( $sercon_agro_tag ); ?>>
							<?php endif; ?>
							<?php if ( '' !== $sercon_agro_slide['text'] ) : ?>
								<p class="sa-hero__text"><?php echo esc_html( $sercon_agro_slide['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $sercon_agro_slide['button'] && '' !== $sercon_agro_slide['url'] ) : ?>
								<a class="sa-button sa-button--accent" href="<?php echo esc_url( $sercon_agro_slide['url'] ); ?>"><?php echo esc_html( $sercon_agro_slide['button'] ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( 0 === count( array_filter( wp_list_pluck( $sercon_agro_slides, 'title' ) ) ) ) : ?>
			<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
		<?php endif; ?>
		<?php if ( $sercon_agro_multi ) : ?>
			<div class="sa-rail-controls">
				<button type="button" class="sa-icon-button sa-rail-prev" aria-label="<?php esc_attr_e( 'Anterior', 'sercon-agro' ); ?>"><?php sercon_agro_the_icon( 'left', 22 ); ?></button>
				<button type="button" class="sa-icon-button sa-rail-next" aria-label="<?php esc_attr_e( 'Siguiente', 'sercon-agro' ); ?>"><?php sercon_agro_the_icon( 'right', 22 ); ?></button>
			</div>
		<?php endif; ?>
	</div>
</section>
