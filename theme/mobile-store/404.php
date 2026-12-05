<?php
/**
 * Not found template.
 *
 * @package Mobile_Store
 */
get_header();
?>
	<div class="container">
		<section class="content-card">
			<h1><?php esc_html_e( 'صفحه پیدا نشد', 'mobile-store' ); ?></h1>
			<p><?php esc_html_e( 'نشانی را بررسی کنید یا از جست‌وجو کمک بگیرید.', 'mobile-store' ); ?></p>
			<?php mobile_store_header_search(); ?>
			<p class="ms-404__links">
				<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( mobile_store_shop_url() ); ?>"><?php esc_html_e( 'فروشگاه', 'mobile-store' ); ?></a>
				<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'صفحهٔ اصلی', 'mobile-store' ); ?></a>
				<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( mobile_store_account_url() ); ?>"><?php esc_html_e( 'حساب کاربری', 'mobile-store' ); ?></a>
			</p>
		</section>
	</div>
<?php
get_footer();
