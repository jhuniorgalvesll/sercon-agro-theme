<?php
/**
 * Barra lateral del blog.
 *
 * @package SerconAgro
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_active_sidebar( 'sidebar-blog' ) ) {
	return;
}
?>
<aside class="sa-layout__sidebar" aria-label="<?php esc_attr_e( 'Barra lateral', 'sercon-agro' ); ?>">
	<?php dynamic_sidebar( 'sidebar-blog' ); ?>
</aside>
