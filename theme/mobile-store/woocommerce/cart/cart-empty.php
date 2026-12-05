<?php
/**
 * Empty cart state (matches the reference empty state structurally).
 *
 * @package Mobile_Store
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

defined( 'ABSPATH' ) || exit;

wc_print_notice(
	sprintf(
		/* translators: %s: return to shop link. */
		__( 'سبد خرید شما در حال حاضر خالی است. %s', 'mobile-store' ),
		'<a href="' . esc_url( mobile_store_shop_url() ) . '" class="restore-item">' . esc_html__( 'مشاهدهٔ محصولات', 'mobile-store' ) . '</a>'
	),
	'notice'
);
?>
<div class="ms-empty ms-empty--cart">
	<span class="ms-empty__icon" aria-hidden="true">
		<?php echo wp_kses( mobile_store_icon( 'cart', 32 ), mobile_store_icon_allowed_html() ); ?>
	</span>
	<h2><?php esc_html_e( 'سبد خرید شما خالی است!', 'mobile-store' ); ?></h2>
	<p><?php esc_html_e( 'هنوز کالایی به سبد اضافه نکرده‌اید. از میان محصولات فروشگاه انتخاب کنید.', 'mobile-store' ); ?></p>
	<a class="ms-btn" href="<?php echo esc_url( mobile_store_shop_url() ); ?>">
		<?php esc_html_e( 'افزودن کالا به سبد خرید', 'mobile-store' ); ?>
	</a>
</div>
<?php do_action( 'woocommerce_cart_collaterals' ); ?>
