<?php
/**
 * Pie del sitio.
 *
 * Zonas extensibles: sercon_agro_after_content, sercon_agro_before_footer,
 * sercon_agro_footer, sercon_agro_after_footer.
 * Si Elementor Pro tiene un footer asignado, se usa en lugar del nativo.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

		/** Después del contenido. @since 1.0.0 */
		do_action( 'sercon_agro_after_content' );
?>
	</main>
	<?php
	/** Antes del footer. @since 1.0.0 */
	do_action( 'sercon_agro_before_footer' );

	if ( ! sercon_agro_elementor_location( 'footer' ) ) :
		?>
		<footer id="sa-footer" class="sa-footer">
			<?php
			/** Columnas (10) y franja inferior (20). @since 1.0.0 */
			do_action( 'sercon_agro_footer' );
			?>
		</footer>
		<?php
	endif;

	/** Después del footer (botón de WhatsApp en 10). @since 1.0.0 */
	do_action( 'sercon_agro_after_footer' );
	?>
</div>
<?php wp_footer(); ?>
</body>
</html>
