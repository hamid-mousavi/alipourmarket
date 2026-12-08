<?php
/** Customer dashboard additions, using WooCommerce's real account data.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Add real endpoint links above the account content, without changing endpoint handlers. */
function alipour_account_section_navigation() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_account_menu_items' ) ) {
		return;
	}

	$items = wc_get_account_menu_items();
	if ( ! isset( $items['dashboard'], $items['orders'] ) || ( is_wc_endpoint_url() && ! is_wc_endpoint_url( 'orders' ) ) ) {
		return;
	}
	$is_orders = is_wc_endpoint_url( 'orders' );
	?>
	<nav class="alipour-account-sections" aria-label="<?php esc_attr_e( 'بخش‌های حساب کاربری', 'alipour-store' ); ?>">
		<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"<?php if ( ! $is_orders ) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e( 'پروفایل کاربری', 'alipour-store' ); ?></a>
		<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"<?php if ( $is_orders ) : ?> aria-current="page"<?php endif; ?>><?php esc_html_e( 'سفارش‌ها', 'alipour-store' ); ?></a>
	</nav>
	<?php
}
add_action( 'woocommerce_account_content', 'alipour_account_section_navigation', 5 );

/** Add a profile summary and recent orders without removing WooCommerce or extension hooks. */
function alipour_account_dashboard_summary() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return;
	}
	$user   = wp_get_current_user();
	$phone  = get_user_meta( $user->ID, 'billing_phone', true );
	$items  = wc_get_account_menu_items();
	$orders = wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
	?>
	<section class="alipour-account-profile" aria-label="<?php esc_attr_e( 'پروفایل کاربری', 'alipour-store' ); ?>">
		<div class="alipour-account-profile__avatar" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg></div>
		<div>
			<strong><?php echo esc_html( $user->display_name ); ?></strong>
			<?php if ( is_string( $phone ) && '' !== trim( $phone ) ) : ?>
				<span class="alipour-account-profile__phone" dir="auto"><?php echo esc_html( $phone ); ?></span>
			<?php endif; ?>
			<?php if ( isset( $items['edit-account'] ) ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'ویرایش اطلاعات حساب', 'alipour-store' ); ?></a>
			<?php endif; ?>
		</div>
	</section>
	<?php if ( isset( $items['edit-account'] ) || isset( $items['edit-address'] ) ) : ?>
		<nav class="alipour-account-shortcuts" aria-label="<?php esc_attr_e( 'تنظیمات حساب', 'alipour-store' ); ?>">
			<?php if ( isset( $items['edit-account'] ) ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><span><?php esc_html_e( 'ویرایش حساب و تغییر رمز عبور', 'alipour-store' ); ?></span><span aria-hidden="true">&#8249;</span></a>
			<?php endif; ?>
			<?php if ( isset( $items['edit-address'] ) ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>"><span><?php esc_html_e( 'مدیریت آدرس‌ها', 'alipour-store' ); ?></span><span aria-hidden="true">&#8249;</span></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
	<section class="alipour-account-orders" aria-labelledby="alipour-account-orders-title">
		<div class="alipour-account-orders__header"><h2 id="alipour-account-orders-title"><?php esc_html_e( 'سفارش‌های اخیر', 'alipour-store' ); ?></h2><?php if ( isset( $items['orders'] ) ) : ?><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'مشاهده سفارش‌ها', 'alipour-store' ); ?></a><?php endif; ?></div>
		<?php if ( $orders ) : ?>
			<ul class="alipour-account-orders__list">
			<?php foreach ( $orders as $order ) : ?>
				<li><a href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php
				/* translators: %s: order number. */
				printf( esc_html__( 'سفارش %s', 'alipour-store' ), esc_html( $order->get_order_number() ) );
				?></a><span><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span><span><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span></li>
			<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'هنوز سفارشی ثبت نشده است.', 'alipour-store' ); ?></p>
			<a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات', 'alipour-store' ); ?></a>
		<?php endif; ?>
	</section>
	<?php
}
add_action( 'woocommerce_account_dashboard', 'alipour_account_dashboard_summary', 10 );
