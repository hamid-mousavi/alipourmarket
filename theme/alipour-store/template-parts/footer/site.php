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
$logged_in   = is_user_logged_in();
$quick_buy_url = $logged_in && function_exists( 'alipour_quick_buy_page_url' ) ? alipour_quick_buy_page_url() : '';
$on_shop     = ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() );
$on_quick_buy = function_exists( 'alipour_is_quick_buy_page' ) && alipour_is_quick_buy_page();
$on_orders   = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'orders' );
$on_account  = function_exists( 'is_account_page' ) && is_account_page() && ! $on_orders;
?>
<footer class="site-footer">
	<?php if ( has_nav_menu( 'footer' ) ) : ?>
	<div class="container site-footer__main"><nav class="site-footer__nav-groups" aria-label="<?php esc_attr_e( 'منوی فوتر', 'alipour-store' ); ?>">
		<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'site-footer__list', 'fallback_cb' => false, 'walker' => new Alipour_Menu_Walker() ) ); ?>
	</nav></div>
	<?php endif; ?>
	<div class="site-footer__bottom"><div class="container site-footer__bottom-inner">
		<?php if ( $phone && $phone_href ) : ?><a href="<?php echo esc_url( 'tel:' . $phone_href ); ?>" class="site-footer__phone tnum"><?php echo esc_html( $phone ); ?></a><?php endif; ?>
		<p class="site-footer__copy"><?php printf( esc_html__( 'تمامی حقوق برای %s محفوظ است.', 'alipour-store' ), esc_html( get_bloginfo( 'name' ) ) ); ?></p>
	</div></div>
</footer>
<nav class="bottom-nav <?php echo $logged_in ? ( $quick_buy_url ? 'bottom-nav--member' : 'bottom-nav--member-no-quick-buy' ) : 'bottom-nav--guest'; ?>" aria-label="<?php esc_attr_e( 'منوی پایین موبایل', 'alipour-store' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="bottom-nav__item<?php echo is_front_page() ? ' is-active' : ''; ?>"<?php echo is_front_page() ? '' : ' data-alipour-prefetch="true"'; ?><?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 11 12 4l9 7v9H3z"/><path d="M9 20v-6h6v6"/></svg></span><span><?php esc_html_e( 'صفحه اصلی', 'alipour-store' ); ?></span></a>
	<a href="<?php echo esc_url( $shop_url ); ?>" class="bottom-nav__item<?php echo $on_shop ? ' is-active' : ''; ?>"<?php echo function_exists( 'is_shop' ) && is_shop() && ! is_paged() ? '' : ' data-alipour-prefetch="true"'; ?><?php echo $on_shop ? ' aria-current="page"' : ''; ?>><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><span><?php esc_html_e( 'دسته‌بندی', 'alipour-store' ); ?></span></a>
	<?php if ( $logged_in ) : ?>
	<?php if ( $quick_buy_url ) : ?>
	<a href="<?php echo esc_url( $quick_buy_url ); ?>" class="bottom-nav__item<?php echo $on_quick_buy ? ' is-active' : ''; ?>"<?php echo $on_quick_buy ? ' aria-current="page"' : ''; ?>><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M13 2 4 14h7l-1 8 10-12h-7z"/></svg></span><span><?php esc_html_e( 'خرید سریع', 'alipour-store' ); ?></span></a>
	<?php endif; ?>
	<a href="<?php echo esc_url( $orders_url ); ?>" class="bottom-nav__item<?php echo $on_orders ? ' is-active' : ''; ?>"<?php echo $on_orders ? ' aria-current="page"' : ''; ?>><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span><span><?php esc_html_e( 'سفارش‌ها', 'alipour-store' ); ?></span></a>
	<?php endif; ?>
	<a href="<?php echo esc_url( $account_url ); ?>" class="bottom-nav__item<?php echo $on_account ? ' is-active' : ''; ?>"<?php echo $on_account ? ' aria-current="page"' : ''; ?>><span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span><?php echo $logged_in ? esc_html__( 'حساب کاربری', 'alipour-store' ) : esc_html__( 'ورود/حساب', 'alipour-store' ); ?></span></a>
</nav>
