<?php
/** Trust bar: short reassurance points with icons.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block = $args['block'];
$items = $block['items'];
if ( ! $items ) {
	return;
}
$icons = alipour_home_icons();
?>
<section class="container trust-section" aria-label="<?php esc_attr_e( 'مزایای خرید از فروشگاه', 'alipour-store' ); ?>">
	<ul class="trust-bar" style="--trust-count:<?php echo esc_attr( count( $items ) ); ?>">
		<?php foreach ( $items as $item ) : ?>
			<li class="trust-bar__item">
				<span class="trust-bar__icon" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?php echo $icons[ $item['icon'] ]['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static allowlisted SVG paths. ?></svg>
				</span>
				<span class="trust-bar__body">
					<strong class="trust-bar__title"><?php echo esc_html( $item['title'] ); ?></strong>
					<?php if ( $item['text'] ) : ?><span class="trust-bar__text"><?php echo esc_html( $item['text'] ); ?></span><?php endif; ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
