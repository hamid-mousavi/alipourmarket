<?php
/**
 * Mobile bottom navigation (fixed bar under 768px).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mobile_store_current = '';
if ( is_front_page() ) {
	$mobile_store_current = 'home';
} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
	$mobile_store_current = 'account';
}
?>
<nav class="ms-bottomnav" aria-label="<?php esc_attr_e( 'ناوبری موبایل', 'mobile-store' ); ?>">
	<ul class="ms-bottomnav__list">
		<li>
			<a class="ms-bottomnav__link <?php echo 'home' === $mobile_store_current ? 'is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'home', 21 ), mobile_store_icon_allowed_html() ); ?>
				<span><?php esc_html_e( 'صفحهٔ اصلی', 'mobile-store' ); ?></span>
			</a>
		</li>
		<li>
			<button type="button" class="ms-bottomnav__btn" id="ms-megabtn-mobile"
				aria-expanded="false" aria-controls="ms-megamenu">
				<?php echo wp_kses( mobile_store_icon( 'grid', 21 ), mobile_store_icon_allowed_html() ); ?>
				<span><?php esc_html_e( 'دسته‌بندی‌ها', 'mobile-store' ); ?></span>
			</button>
		</li>
		<li>
			<a class="ms-bottomnav__link" href="<?php echo esc_url( mobile_store_quickbuy_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'bolt', 21 ), mobile_store_icon_allowed_html() ); ?>
				<span><?php echo esc_html( mobile_store_quickbuy_label() ); ?></span>
			</a>
		</li>
		<li>
			<a class="ms-bottomnav__link" href="<?php echo esc_url( mobile_store_orders_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'orders', 21 ), mobile_store_icon_allowed_html() ); ?>
				<span><?php esc_html_e( 'سفارش‌ها', 'mobile-store' ); ?></span>
				<?php if ( is_user_logged_in() ) : ?>
					<span class="ms-bottomnav__dot" aria-hidden="true"></span>
				<?php endif; ?>
			</a>
		</li>
		<li>
			<a class="ms-bottomnav__link <?php echo 'account' === $mobile_store_current ? 'is-active' : ''; ?>" href="<?php echo esc_url( mobile_store_account_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'user', 21 ), mobile_store_icon_allowed_html() ); ?>
				<span><?php esc_html_e( 'حساب کاربری', 'mobile-store' ); ?></span>
			</a>
		</li>
	</ul>
</nav>
<?php unset( $mobile_store_current ); ?>
