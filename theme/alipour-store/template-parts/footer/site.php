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
<?php
// The bar shrinks by one item when nobody is logged in: "سفارش‌ها" points at an
// endpoint that only exists for signed-in customers.
// This file renders on every page, including when WooCommerce is inactive, so
// each WooCommerce conditional is checked before it is called.
$show_orders   = function_exists( 'wc_get_page_permalink' ) && is_user_logged_in();
$is_shop_page  = function_exists( 'is_shop' ) && ( is_shop() || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) );
$is_order_page = function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'orders' ) || is_wc_endpoint_url( 'view-order' ) );
$is_acc_page   = function_exists( 'is_account_page' ) && is_account_page() && ! $is_order_page;

$nav_items = array(
	array(
		'href'   => home_url( '/' ),
		'label'  => __( 'صفحه اصلی', 'alipour-store' ),
		'active' => is_front_page(),
		'icon'   => '<path d="M3 11 12 4l9 7v9H3z"/><path d="M9 20v-6h6v6"/>',
	),
	array(
		'href'   => $shop_url,
		'label'  => __( 'دسته‌بندی', 'alipour-store' ),
		'active' => $is_shop_page,
		'icon'   => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
	),
);
if ( $show_orders ) {
	$nav_items[] = array(
		'href'   => $orders_url,
		'label'  => __( 'سفارش‌ها', 'alipour-store' ),
		'active' => $is_order_page,
		'icon'   => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
	);
}
$nav_items[] = array(
	'href'   => $account_url,
	'label'  => __( 'حساب کاربری', 'alipour-store' ),
	'active' => $is_acc_page,
	'icon'   => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
);
?>
<nav class="bottom-nav" aria-label="<?php esc_attr_e( 'منوی پایین موبایل', 'alipour-store' ); ?>" style="--bottom-nav-count: <?php echo esc_attr( count( $nav_items ) ); ?>">
	<?php foreach ( $nav_items as $item ) : ?>
		<a href="<?php echo esc_url( $item['href'] ); ?>" class="bottom-nav__item<?php echo $item['active'] ? ' is-active' : ''; ?>"<?php echo $item['active'] ? ' aria-current="page"' : ''; ?>>
			<span class="bottom-nav__icon-wrap" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><?php echo $item['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static inline SVG. ?></svg></span>
			<span><?php echo esc_html( $item['label'] ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
