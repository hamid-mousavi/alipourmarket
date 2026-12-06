<?php
/**
 * Product loop card: theme card markup that fires the standard loop hooks,
 * so plugins hooked to these actions keep working (DECISIONS.md D-08).
 *
 * @package Mobile_Store
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

if ( empty( $product ) || ! $product instanceof WC_Product || ! $product->is_visible() ) {
	return;
}

$mobile_store_permalink = $product->get_permalink();
$mobile_store_in_stock  = $product->is_in_stock();
$mobile_store_swatches  = mobile_store_get_product_swatches( $product );
?>
<li <?php wc_product_class( 'product-card', $product ); ?>>
	<?php do_action( 'woocommerce_before_shop_loop_item' ); ?>

	<a class="product-card__image-link" href="<?php echo esc_url( $mobile_store_permalink ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php
		$mobile_store_discount = 0;
		if ( $product->is_on_sale() && $product->get_regular_price() && $product->get_sale_price() ) {
			$mobile_store_regular = (float) $product->get_regular_price();
			$mobile_store_sale    = (float) $product->get_sale_price();
			if ( $mobile_store_regular > 0 && $mobile_store_sale < $mobile_store_regular ) {
				$mobile_store_discount = (int) round( ( ( $mobile_store_regular - $mobile_store_sale ) / $mobile_store_regular ) * 100 );
			}
		}
		?>
		<?php if ( $mobile_store_discount > 0 ) : ?>
			<span class="product-card__badge product-card__badge--sale">
				<?php
				printf(
					/* translators: %s: discount percent. */
					esc_html__( '٪%s', 'mobile-store' ),
					esc_html( mobile_store_fa_number( $mobile_store_discount ) )
				);
				?>
			</span>
		<?php endif; ?>

		<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'product-card__image', 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>

		<?php if ( ! $mobile_store_in_stock ) : ?>
			<span class="product-card__outofstock"><?php esc_html_e( 'ناموجود', 'mobile-store' ); ?></span>
		<?php endif; ?>
	</a>

	<?php mobile_store_render_product_swatches( $mobile_store_swatches ); ?>

	<div class="product-card__body">
		<?php do_action( 'woocommerce_before_shop_loop_item_title' ); ?>

		<h2 class="woocommerce-loop-product__title product-card__title">
			<a href="<?php echo esc_url( $mobile_store_permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
		</h2>

		<?php do_action( 'woocommerce_shop_loop_item_title' ); ?>

		<div class="product-card__price">
			<?php if ( ! $mobile_store_in_stock ) : ?>
				<span class="product-card__price-out"><?php esc_html_e( 'ناموجود', 'mobile-store' ); ?></span>
			<?php elseif ( '' !== $product->get_price() ) : ?>
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			<?php else : ?>
				<span class="product-card__price-missing"><?php esc_html_e( 'قیمت در حال تکمیل است', 'mobile-store' ); ?></span>
			<?php endif; ?>
		</div>

		<?php do_action( 'woocommerce_after_shop_loop_item_title' ); ?>
	</div>

	<?php do_action( 'woocommerce_after_shop_loop_item' ); ?>
</li>
<?php
unset( $mobile_store_permalink, $mobile_store_in_stock, $mobile_store_swatches, $mobile_store_discount, $mobile_store_regular, $mobile_store_sale );
