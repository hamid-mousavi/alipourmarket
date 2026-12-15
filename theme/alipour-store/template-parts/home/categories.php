<?php
/** Category strip.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block = $args['block'];
if ( ! taxonomy_exists( 'product_cat' ) || ( empty( $block['categories'] ) && ! $block['automatic'] ) ) {
	return;
}
if ( $block['automatic'] ) {
	// Automatic mode follows WooCommerce category order (Products > Categories drag-drop or the Order field).
	$term_args = array( 'taxonomy' => 'product_cat', 'parent' => 0, 'number' => 12, 'orderby' => 'menu_order', 'order' => 'ASC', 'hide_empty' => true );
} else {
	$term_args = array( 'taxonomy' => 'product_cat', 'include' => $block['categories'], 'orderby' => 'include', 'hide_empty' => false );
}
$terms = get_terms( $term_args );
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
$track_id = wp_unique_id( 'home-category-strip-' );
?>
<section class="container category-strip-section" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'alipour-store' ); ?>">
	<div class="category-strip js-carousel">
		<button type="button" class="btn btn--icon-circle js-carousel-prev" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های قبلی', 'alipour-store' ); ?>" aria-controls="<?php echo esc_attr( $track_id ); ?>" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
		<div id="<?php echo esc_attr( $track_id ); ?>" class="category-strip__track js-carousel-track">
			<?php foreach ( $terms as $term ) : $link = get_term_link( $term ); if ( is_wp_error( $link ) ) { continue; } $thumbnail = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) ); ?>
			<a href="<?php echo esc_url( $link ); ?>" class="category-strip__item">
				<span class="category-strip__icon" aria-hidden="true">
					<?php if ( $thumbnail ) : ?>
						<?php echo wp_get_attachment_image( $thumbnail, 'thumbnail', false, array( 'width' => 36, 'height' => 36, 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
					<?php else : ?>
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
					<?php endif; ?>
				</span>
				<span><?php echo esc_html( $term->name ); ?></span>
			</a>
			<?php endforeach; ?>
		</div>
		<button type="button" class="btn btn--icon-circle js-carousel-next" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های بیشتر', 'alipour-store' ); ?>" aria-controls="<?php echo esc_attr( $track_id ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
	</div>
</section>
