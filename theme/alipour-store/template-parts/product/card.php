<?php
/** Product card using live WooCommerce price and stock.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$product = $args['product'];
$image   = $product->get_image_id();
$discount_label = alipour_product_discount_label( $product );
?>
<article class="product-card<?php echo $product->is_in_stock() ? '' : ' is-out-of-stock'; ?>">
	<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="product-card__link">
		<div class="product-card__media">
			<?php if ( $image ) : ?>
				<?php echo wp_get_attachment_image( $image, 'woocommerce_thumbnail', false, array( 'class' => 'product-card__img', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(min-width: 1280px) 200px, (min-width: 640px) 33vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
			<?php else : ?>
				<svg class="product-card__img" width="160" height="160" viewBox="0 0 160 160" role="img" aria-label="<?php esc_attr_e( 'تصویر محصول موجود نیست', 'alipour-store' ); ?>"><rect width="160" height="160" fill="#f6f7f8"/><path d="M40 110l30-35 22 22 14-15 18 28z" fill="#cbd2d9"/><circle cx="108" cy="51" r="10" fill="#cbd2d9"/></svg>
			<?php endif; ?>
		</div>
		<div class="product-card__body">
			<h3 class="product-card__title"><?php echo esc_html( $product->get_name() ); ?></h3>
			<div class="product-card__footer">
				<?php if ( ! $product->is_in_stock() ) : ?><span class="product-card__status-oos"><?php esc_html_e( 'ناموجود', 'alipour-store' ); ?></span><?php else : ?>
					<div class="product-card__price-row tnum"><?php echo wp_kses_post( alipour_localize_price_digits( $product->get_price_html() ) ); ?></div>
					<?php if ( $discount_label ) : ?><span class="badge badge--discount"><?php echo esc_html( $discount_label ); ?></span><?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</a>
	<?php alipour_product_card_colour_swatches( $product ); ?>
</article>
