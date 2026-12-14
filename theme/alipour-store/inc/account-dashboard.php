<?php
/** My Account: list-style navigation, profile card and cleaner address fields.
 *
 * Extension-friendly by design: no login/register template is overridden, every
 * WooCommerce hook keeps firing, and menu items added by other plugins (OTP,
 * wallet, etc.) are never removed or renamed.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Drop unused endpoints and use Persian labels for the core ones only. */
function alipour_account_menu_items( $items ) {
	unset( $items['downloads'] );
	$labels = array(
		'dashboard'       => __( 'حساب من', 'alipour-store' ),
		'orders'          => __( 'سفارش‌ها', 'alipour-store' ),
		'edit-address'    => __( 'آدرس‌ها', 'alipour-store' ),
		'edit-account'    => __( 'جزئیات حساب', 'alipour-store' ),
		'customer-logout' => __( 'خروج از حساب', 'alipour-store' ),
	);
	foreach ( $labels as $endpoint => $label ) {
		if ( isset( $items[ $endpoint ] ) ) {
			$items[ $endpoint ] = $label;
		}
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'alipour_account_menu_items', 20 );

/** Body classes let the stylesheet show a list on mobile and a sidebar on desktop. */
function alipour_account_body_class( $classes ) {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return $classes;
	}
	if ( ! is_user_logged_in() ) {
		$classes[] = 'alipour-account-guest';
		return $classes;
	}
	$endpoint  = function_exists( 'WC' ) && WC()->query ? WC()->query->get_current_endpoint() : '';
	$classes[] = 'alipour-account';
	$classes[] = '' === $endpoint ? 'alipour-account-home' : 'alipour-account-endpoint';
	if ( '' !== $endpoint ) {
		$classes[] = 'alipour-account-endpoint--' . sanitize_html_class( $endpoint );
	}
	return $classes;
}
add_filter( 'body_class', 'alipour_account_body_class' );

/** Profile card above the navigation (WooCommerce's own hook, so extensions keep working). */
function alipour_account_profile() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$user  = wp_get_current_user();
	$phone = get_user_meta( $user->ID, 'billing_phone', true );
	?>
	<section class="alipour-account-profile" aria-label="<?php esc_attr_e( 'پروفایل کاربری', 'alipour-store' ); ?>">
		<div class="alipour-account-profile__avatar" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="4"></circle><path d="M5 20a7 7 0 0 1 14 0"></path></svg></div>
		<div class="alipour-account-profile__body">
			<strong><?php echo esc_html( $user->display_name ); ?></strong>
			<?php if ( is_string( $phone ) && '' !== trim( $phone ) ) : ?>
				<span class="alipour-account-profile__phone" dir="auto"><?php echo esc_html( $phone ); ?></span>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
add_action( 'woocommerce_before_account_navigation', 'alipour_account_profile', 10 );

/** On mobile, inner pages replace the menu list, so give them a back link. */
function alipour_account_back_link() {
	if ( ! is_user_logged_in() || ! function_exists( 'WC' ) || ! WC()->query ) {
		return;
	}
	$endpoint = WC()->query->get_current_endpoint();
	if ( '' === $endpoint ) {
		return;
	}
	$items = wc_get_account_menu_items();
	$title = isset( $items[ $endpoint ] ) ? $items[ $endpoint ] : '';
	?>
	<div class="alipour-account-back">
		<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><span aria-hidden="true">&#8250;</span> <?php esc_html_e( 'حساب کاربری', 'alipour-store' ); ?></a>
		<?php if ( $title ) : ?><strong><?php echo esc_html( $title ); ?></strong><?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_account_content', 'alipour_account_back_link', 1 );

/** Recent orders on the dashboard. */
function alipour_account_dashboard_summary() {
	if ( ! is_user_logged_in() || ! function_exists( 'wc_get_orders' ) ) {
		return;
	}
	$items  = wc_get_account_menu_items();
	$orders = wc_get_orders( array( 'customer_id' => get_current_user_id(), 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
	?>
	<section class="alipour-account-orders" aria-labelledby="alipour-account-orders-title">
		<div class="alipour-account-orders__header"><h2 id="alipour-account-orders-title"><?php esc_html_e( 'سفارش‌های اخیر', 'alipour-store' ); ?></h2><?php if ( isset( $items['orders'] ) ) : ?><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'مشاهده همه', 'alipour-store' ); ?></a><?php endif; ?></div>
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

/** Iran-friendly address fields for the classic forms (account addresses, classic checkout). */
function alipour_address_fields( $fields ) {
	unset( $fields['company'], $fields['address_2'] );
	if ( isset( $fields['country'] ) ) {
		$fields['country']['priority'] = 25;
	}
	$layout = array( 'first_name' => 10, 'last_name' => 20, 'state' => 30, 'city' => 40, 'address_1' => 50, 'postcode' => 60 );
	foreach ( $layout as $key => $priority ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ]['priority'] = $priority;
		}
	}
	if ( isset( $fields['state'] ) ) {
		$fields['state']['label'] = __( 'استان', 'alipour-store' );
	}
	if ( isset( $fields['city'] ) ) {
		$fields['city']['label'] = __( 'شهر', 'alipour-store' );
	}
	if ( isset( $fields['address_1'] ) ) {
		$fields['address_1']['label']       = __( 'آدرس کامل', 'alipour-store' );
		$fields['address_1']['placeholder'] = __( 'خیابان، کوچه، پلاک، واحد', 'alipour-store' );
	}
	if ( isset( $fields['postcode'] ) ) {
		$fields['postcode']['label'] = __( 'کدپستی', 'alipour-store' );
	}
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'alipour_address_fields', 20 );

/** The mobile number is the identity for OTP login, so keep it required on billing forms. */
function alipour_billing_phone_required( $fields ) {
	if ( isset( $fields['billing_phone'] ) ) {
		$fields['billing_phone']['required'] = true;
	}
	return $fields;
}
add_filter( 'woocommerce_billing_fields', 'alipour_billing_phone_required', 20 );
