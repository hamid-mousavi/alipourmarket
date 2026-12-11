<?php
/** Side-by-side promotional banners (1 to 4 columns).
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block = $args['block'];
$items = array();
foreach ( $block['items'] as $item ) {
	if ( $item['image_id'] && wp_attachment_is_image( $item['image_id'] ) ) {
		$items[] = $item;
	}
}
if ( ! $items ) {
	return;
}
$columns = max( 1, min( (int) $block['columns'], count( $items ) ) );
?>
<section class="container banner-grid banner-grid--cols-<?php echo esc_attr( $columns ); ?>" aria-label="<?php esc_attr_e( 'بنرهای تبلیغاتی', 'alipour-store' ); ?>">
	<div class="banner-grid__list">
		<?php
		foreach ( $items as $item ) :
			$attributes = array( 'class' => 'banner-grid__img', 'loading' => 'lazy', 'decoding' => 'async' );
			if ( $item['title'] ) {
				$attributes['alt'] = $item['title'];
			}
			$image = wp_get_attachment_image( $item['image_id'], 'large', false, $attributes );
			if ( $item['link'] ) :
				?>
				<a class="banner-grid__item" href="<?php echo esc_url( $item['link'] ); ?>"<?php echo $item['title'] ? '' : ' aria-label="' . esc_attr__( 'مشاهده پیشنهاد', 'alipour-store' ) . '"'; ?>><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?></a>
			<?php else : ?>
				<div class="banner-grid__item"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?></div>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
</section>
