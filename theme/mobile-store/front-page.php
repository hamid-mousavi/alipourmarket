<?php
/**
 * Front page: renders home blocks (ACF flexible content, cached, with fallback).
 *
 * @package Mobile_Store
 */

get_header();
?>
<div class="ms-home">
	<?php mobile_store_render_home_blocks(); ?>
</div>
<?php
get_footer();
