<?php
/**
 * Comentarios y reseñas de entradas.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="sa-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="sa-comments__title">
			<?php
			$sercon_agro_count = get_comments_number();
			/* translators: %s: number of comments. */
			echo esc_html( sprintf( _n( '%s comentario', '%s comentarios', $sercon_agro_count, 'sercon-agro' ), number_format_i18n( $sercon_agro_count ) ) );
			?>
		</h2>
		<ol class="sa-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>
		<?php
		the_comments_navigation();
	endif;

	if ( ! comments_open() && get_comments_number() ) :
		?>
		<p class="sa-comments__closed"><?php esc_html_e( 'Los comentarios están cerrados.', 'sercon-agro' ); ?></p>
		<?php
	endif;

	comment_form(
		array(
			'title_reply_before' => '<h2 id="reply-title" class="comment-reply-title">',
			'title_reply_after'  => '</h2>',
		)
	);
	?>
</section>
