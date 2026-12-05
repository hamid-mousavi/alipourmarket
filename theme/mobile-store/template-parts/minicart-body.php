<?php
/**
 * Mini-cart panel content (also refreshed via cart fragments).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mobile_store_cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
$mobile_store_items = $mobile_store_cart ? $mobile_store_cart->get_cart() : array();
?>
<?php if ( empty( $mobile_store_items ) ) : ?>
	<div class="ms-minicart__empty">
		<?php echo wp_kses( mobile_store_icon( 'cart', 34 ), mobile_store_icon_allowed_html() ); ?>
		<p><?php esc_html_e( 'سبد خرید شما خالی است!', 'mobile-store' ); ?></p>
		<a class="ms-btn" href="<?php echo esc_url( mobile_store_shop_url() ); ?>">
			<?php esc_html_e( 'افزودن کالا به سبد خرید', 'mobile-store' ); ?>
		</a>
	</div>
<?php else : ?>
	<?php foreach ( $mobile_store_items as $mobile_store_item ) : ?>
		<?php
		$mobile_store_product = $mobile_store_item['data'];
		if ( ! $mobile_store_product instanceof WC_Product ) {
			continue;
		}
		?>
		<div class="ms-minicart__item">
			<?php echo wp_kses_post( $mobile_store_product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
			<div>
				<a class="ms-minicart__item-name" href="<?php echo esc_url( $mobile_store_product->get_permalink() ); ?>">
					<?php echo esc_html( $mobile_store_product->get_name() ); ?>
				</a>
				<span class="ms-minicart__item-meta">
					<?php
					printf(
						/* translators: 1: quantity, 2: line price. */
						esc_html__( '%1$s × %2$s', 'mobile-store' ),
						esc_html( mobile_store_fa_number( $mobile_store_item['quantity'] ) ),
						wp_kses_post( WC()->cart->get_product_price( $mobile_store_product ) )
					);
					?>
				</span>
			</div>
		</div>
	<?php endforeach; ?>

	<div class="ms-minicart__total">
		<span><?php esc_html_e( 'جمع سبد', 'mobile-store' ); ?></span>
		<span><?php echo wp_kses_post( WC()->cart->get_cart_subtotal() ); ?></span>
	</div>

	<div class="ms-minicart__actions">
		<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( mobile_store_cart_url() ); ?>">
			<?php esc_html_e( 'مشاهدهٔ سبد', 'mobile-store' ); ?>
		</a>
		<?php if ( function_exists( 'wc_get_checkout_url' ) ) : ?>
			<a class="ms-btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
				<?php esc_html_e( 'تسویه‌حساب', 'mobile-store' ); ?>
			</a>
		<?php endif; ?>
	</div>
<?php endif; ?>
<?php unset( $mobile_store_cart, $mobile_store_items, $mobile_store_item, $mobile_store_product ); ?>
