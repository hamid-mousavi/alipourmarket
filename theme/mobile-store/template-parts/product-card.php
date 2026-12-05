<?php
/**
 * Product card used on the front page.
 *
 * @package Mobile_Store
 *
 * @var WC_Product|null $product Product object passed by get_template_part().
 */
$product = isset( $args['product'] ) ? $args['product'] : null;

if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
	return;
}
?>
<article class="product-card">
	<a class="product-card__image-link" href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php if ( $product->is_on_sale() ) : ?>
			<span class="product-card__badge"><?php esc_html_e( 'تخفیف', 'mobile-store' ); ?></span>
		<?php endif; ?>
		<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'product-card__image', 'loading' => 'lazy' ) ) ); ?>
	</a>
	<div class="product-card__body">
		<h3 class="product-card__title"><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<div class="product-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
		<a class="product-card__link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php esc_html_e( 'مشاهدهٔ محصول', 'mobile-store' ); ?><span aria-hidden="true">←</span>
		</a>
	</div>
</article>
