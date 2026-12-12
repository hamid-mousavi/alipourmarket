<?php
/** Product-page benefits sourced from the editable home trust block.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Render the first configured trust block below the product purchase panel. */
function alipour_product_benefits() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'alipour_get_home_blocks' ) || ! function_exists( 'alipour_home_icons' ) ) {
		return;
	}

	$items = array();
	foreach ( alipour_get_home_blocks() as $block ) {
		if ( 'trust' === $block['type'] && ! empty( $block['items'] ) ) {
			$items = $block['items'];
			break;
		}
	}

	if ( ! $items ) {
		return;
	}

	$icons = alipour_home_icons();
	?>
	<section class="alipour-product-benefits" aria-label="<?php esc_attr_e( 'مزایای خرید از فروشگاه', 'alipour-store' ); ?>">
		<ul class="alipour-product-benefits__list">
			<?php foreach ( $items as $item ) : ?>
				<?php if ( ! isset( $icons[ $item['icon'] ] ) ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<li class="alipour-product-benefits__item">
					<span class="alipour-product-benefits__icon" aria-hidden="true">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?php echo $icons[ $item['icon'] ]['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static allowlisted SVG paths. ?></svg>
					</span>
					<span class="alipour-product-benefits__body">
						<strong class="alipour-product-benefits__title"><?php echo esc_html( $item['title'] ); ?></strong>
						<?php if ( $item['text'] ) : ?>
							<span class="alipour-product-benefits__text"><?php echo esc_html( $item['text'] ); ?></span>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'alipour_product_benefits', 32 );
