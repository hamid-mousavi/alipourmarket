<?php
/** Product carousel.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block    = $args['block'];
$ids      = alipour_home_product_ids( $block );
$products = array();
if ( function_exists( 'wc_get_product' ) ) {
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_visible() ) {
			$products[] = $product;
		}
	}
}
if ( ! $products && ! $block['show_empty'] ) {
	return;
}
$heading_id = wp_unique_id( 'home-products-' );
$button_url = alipour_home_products_link( $block );
?>
<section class="container product-section js-carousel" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
	<div class="product-section__header">
		<div class="product-section__title-group">
			<h2 id="<?php echo esc_attr( $heading_id ); ?>" class="section-title"><?php echo esc_html( $block['title'] ? $block['title'] : __( 'محصولات', 'alipour-store' ) ); ?></h2>
			<?php if ( $button_url && $block['link_label'] ) : ?><a class="btn btn--subtle btn--pill btn--sm" href="<?php echo esc_url( $button_url ); ?>"><?php echo esc_html( $block['link_label'] ); ?></a><?php endif; ?>
		</div>
		<?php if ( $products ) : ?>
		<div class="product-section__controls">
			<button type="button" class="btn btn--icon-circle js-carousel-prev" aria-label="<?php esc_attr_e( 'قبلی', 'alipour-store' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
			<button type="button" class="btn btn--icon-circle js-carousel-next" aria-label="<?php esc_attr_e( 'بعدی', 'alipour-store' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
		</div>
		<?php endif; ?>
	</div>
	<?php if ( $products ) : ?>
	<div class="product-carousel__track js-carousel-track">
		<?php foreach ( $products as $product ) : get_template_part( 'template-parts/product/card', null, array( 'product' => $product ) ); endforeach; ?>
	</div>
	<?php else : ?>
		<p class="home-empty-products"><?php esc_html_e( 'بخش محصولات در حال آماده‌سازی است.', 'alipour-store' ); ?></p>
	<?php endif; ?>
</section>
