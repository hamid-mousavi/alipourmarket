<?php
/**
 * Front page: renders home blocks (ACF flexible content, cached, with fallback).
 *
 * @package Mobile_Store
 */

get_header();
?>
<div class="ms-home">
	<h1 class="screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) . ' — ' . get_bloginfo( 'description' ) ); ?></h1>
	<?php mobile_store_render_home_blocks(); ?>
</div>
<?php
get_footer();
