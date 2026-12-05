<?php
/**
 * Not found template.
 *
 * @package Mobile_Store
 */
get_header();
?>
<main id="main-content" class="site-main">
	<div class="container">
		<section class="content-card">
			<h1><?php esc_html_e( 'صفحه پیدا نشد', 'mobile-store' ); ?></h1>
			<p><?php esc_html_e( 'نشانی را بررسی کنید یا از جست‌وجو کمک بگیرید.', 'mobile-store' ); ?></p>
			<?php mobile_store_header_search(); ?>
		</section>
	</div>
</main>
<?php
get_footer();
