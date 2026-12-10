<?php
/** Shared footer.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$phone       = get_theme_mod( 'alipour_phone', '' );
$phone_href  = preg_replace( '/[^+0-9]/', '', $phone );
$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$shop_url    = $shop_url ? $shop_url : home_url( '/' );
$account_url = $account_url ? $account_url : wp_login_url();
$orders_url  = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $account_url;
?>
<footer class="site-footer">
	<div class="container site-footer__main">
		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav class="site-footer__nav-groups" aria-label="<?php esc_attr_e( 'منوی فوتر', 'alipour-store' ); ?>">
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__list', 'fallback_cb' => false, 'walker' => new Alipour_Menu_Walker() ) ); ?>
			</nav>
		<?php endif; ?>
		<?php if ( $phone && $phone_href ) : ?>
			<div class="site-footer__trust">
				<a href="<?php echo esc_url( 'tel:' . $phone_href ); ?>" class="site-footer__trust-badge tnum" aria-label="<?php esc_attr_e( 'تماس با پشتیبانی', 'alipour-store' ); ?>">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
					<span class="sr-only"><?php esc_html_e( 'پشتیبانی تلفنی', 'alipour-store' ); ?></span>
				</a>
			</div>
		<?php endif; ?>
	</div>
	<div class="site-footer__bottom"><div class="container site-footer__bottom-inner">
		<?php if ( $phone && $phone_href ) : ?><a href="<?php echo esc_url( 'tel:' . $phone_href ); ?>" class="site-footer__phone tnum"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg><?php echo esc_html( $phone ); ?></a><?php endif; ?>
		<p class="site-footer__copy"><?php printf( esc_html__( 'تمامی حقوق برای %s محفوظ است.', 'alipour-store' ), esc_html( get_bloginfo( 'name' ) ) ); ?></p>
	</div></div>
</footer>
<nav class="bottom-nav" aria-label="<?php esc_attr_e( 'منوی پایین موبایل', 'alipour-store' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="bottom-nav__item<?php echo is_front_page() ? ' is-active' : ''; ?>"><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 11 12 4l9 7v9H3z"/><path d="M9 20v-6h6v6"/></svg></span><span><?php esc_html_e( 'صفحه اصلی', 'alipour-store' ); ?></span></a>
	<a href="<?php echo esc_url( $shop_url ); ?>" class="bottom-nav__item"><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><span><?php esc_html_e( 'دسته‌بندی', 'alipour-store' ); ?></span></a>
	<a href="<?php echo esc_url( $shop_url ); ?>" class="bottom-nav__item"><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M13 2 4 14h7l-1 8 10-12h-7z"/></svg></span><span><?php esc_html_e( 'خرید سریع', 'alipour-store' ); ?></span></a>
	<a href="<?php echo esc_url( $orders_url ); ?>" class="bottom-nav__item"><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><span><?php esc_html_e( 'سفارش‌ها', 'alipour-store' ); ?></span></a>
	<a href="<?php echo esc_url( $account_url ); ?>" class="bottom-nav__item"><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span><?php esc_html_e( 'حساب کاربری', 'alipour-store' ); ?></span></a>
</nav>
