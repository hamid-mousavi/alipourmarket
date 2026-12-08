<?php
/** Customer dashboard additions, using WooCommerce's real account data.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Add a profile summary and recent orders without removing WooCommerce or extension hooks. */
function alipour_account_dashboard_summary() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return;
	}
	$user   = wp_get_current_user();
	$orders = wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
	?>
	<section class="alipour-account-profile" aria-label="<?php esc_attr_e( 'پروفایل کاربری', 'alipour-store' ); ?>">
		<div class="alipour-account-profile__avatar" aria-hidden="true">&#9679;</div>
		<div><strong><?php echo esc_html( $user->display_name ); ?></strong><br><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'ویرایش اطلاعات حساب', 'alipour-store' ); ?></a></div>
	</section>
	<section class="alipour-account-orders" aria-labelledby="alipour-account-orders-title">
		<div class="alipour-account-orders__header"><h2 id="alipour-account-orders-title"><?php esc_html_e( 'سفارش‌های اخیر', 'alipour-store' ); ?></h2><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'مشاهده سفارش‌ها', 'alipour-store' ); ?></a></div>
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
