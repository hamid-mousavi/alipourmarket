<?php
/** Brand logo strip.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block = $args['block'];
$items = array();
foreach ( $block['items'] as $item ) {
	$has_image = $item['image_id'] && wp_attachment_is_image( $item['image_id'] );
	if ( $has_image || $item['title'] ) {
		$item['has_image'] = $has_image;
		$items[]           = $item;
	}
}
if ( ! $items ) {
	return;
}
$heading_id = wp_unique_id( 'home-brands-' );
?>
<section class="container brands-section" <?php echo $block['title'] ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : 'aria-label="' . esc_attr__( 'برندها', 'alipour-store' ) . '"'; ?>>
	<?php if ( $block['title'] ) : ?>
		<h2 id="<?php echo esc_attr( $heading_id ); ?>" class="section-title brands-section__title"><?php echo esc_html( $block['title'] ); ?></h2>
	<?php endif; ?>
	<div class="brands__track">
		<?php
		foreach ( $items as $item ) :
			if ( $item['has_image'] ) {
				$attributes = array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $item['title'] );
				$inner      = wp_get_attachment_image( $item['image_id'], 'medium', false, $attributes );
			} else {
				$inner = esc_html( $item['title'] );
			}
			if ( $item['link'] ) :
				?>
				<a class="brands__item" href="<?php echo esc_url( $item['link'] ); ?>"><?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment markup or escaped text. ?></a>
			<?php else : ?>
				<span class="brands__item"><?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attachment markup or escaped text. ?></span>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
</section>
