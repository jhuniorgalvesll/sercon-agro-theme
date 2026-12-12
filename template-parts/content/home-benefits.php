<?php
/**
 * Portada: beneficios comerciales (solo los que el administrador configure).
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

$sercon_agro_icons    = array( 'truck', 'shield', 'headset', 'card' );
$sercon_agro_benefits = array();
for ( $sercon_agro_i = 1; $sercon_agro_i <= 4; $sercon_agro_i++ ) {
	$sercon_agro_title = (string) sercon_agro_option( "benefit_{$sercon_agro_i}_title" );
	if ( '' !== $sercon_agro_title ) {
		$sercon_agro_benefits[] = array(
			'icon'  => $sercon_agro_icons[ $sercon_agro_i - 1 ],
			'title' => $sercon_agro_title,
			'text'  => (string) sercon_agro_option( "benefit_{$sercon_agro_i}_text" ),
		);
	}
}

if ( ! $sercon_agro_benefits ) {
	return;
}
?>
<section class="sa-section sa-benefits" aria-label="<?php esc_attr_e( 'Beneficios de comprar en la tienda', 'sercon-agro' ); ?>">
	<div class="sa-container">
		<ul class="sa-benefits__list">
			<?php foreach ( $sercon_agro_benefits as $sercon_agro_benefit ) : ?>
				<li class="sa-benefits__item">
					<span class="sa-benefits__icon"><?php sercon_agro_the_icon( $sercon_agro_benefit['icon'], 28 ); ?></span>
					<span>
						<strong><?php echo esc_html( $sercon_agro_benefit['title'] ); ?></strong>
						<?php if ( '' !== $sercon_agro_benefit['text'] ) : ?>
							<span class="sa-benefits__text"><?php echo esc_html( $sercon_agro_benefit['text'] ); ?></span>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
