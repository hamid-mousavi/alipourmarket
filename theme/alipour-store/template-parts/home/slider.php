<?php
/** Image banner slider: one slide is a static banner, two or more become a swipeable slider.
 *
 * Works without JavaScript (CSS scroll-snap); home.js adds arrows, dots and autoplay.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block  = $args['block'];
$slides = array();
foreach ( $block['items'] as $item ) {
	if ( $item['image_id'] && wp_attachment_is_image( $item['image_id'] ) ) {
		$slides[] = $item;
	}
}
if ( ! $slides ) {
	return;
}
$count    = count( $slides );
$multi    = $count > 1;
$is_full  = 'full' === $block['width'];
$priority = ! empty( $args['priority'] );
$sizes    = apply_filters( 'alipour_home_slider_image_sizes', $is_full ? '100vw' : '(min-width: 1440px) 1376px, calc(100vw - 32px)', $block );
$classes  = 'home-slider home-slider--' . ( $is_full ? 'full' : 'container' ) . ( $is_full ? '' : ' container' ) . ( $multi ? ' js-slider' : '' );
$style    = '--slider-h:' . (int) $block['height_desktop'] . 'px;--slider-h-m:' . (int) $block['height_mobile'] . 'px';
?>
<section class="<?php echo esc_attr( $classes ); ?>" style="<?php echo esc_attr( $style ); ?>" aria-roledescription="<?php esc_attr_e( 'اسلایدر', 'alipour-store' ); ?>" aria-label="<?php esc_attr_e( 'بنرهای تبلیغاتی', 'alipour-store' ); ?>"<?php if ( $multi ) : ?> data-autoplay="<?php echo $block['autoplay'] ? '1' : '0'; ?>" data-interval="<?php echo esc_attr( (int) $block['interval'] * 1000 ); ?>"<?php endif; ?>>
	<div class="home-slider__frame">
		<div class="home-slider__track">
			<?php
			foreach ( $slides as $index => $slide ) :
				$attributes = array( 'class' => 'home-slider__img', 'decoding' => 'async', 'sizes' => $sizes );
				if ( 0 === $index && $priority ) {
					$attributes['loading']       = 'eager';
					$attributes['fetchpriority'] = 'high';
				} else {
					$attributes['loading'] = 'lazy';
				}
				if ( $slide['title'] ) {
					$attributes['alt'] = $slide['title'];
				}
				$mobile = $slide['image_mobile_id'] && wp_attachment_is_image( $slide['image_mobile_id'] ) ? wp_get_attachment_image_src( $slide['image_mobile_id'], 'large' ) : false;
				?>
				<div class="home-slider__slide" role="group" aria-roledescription="<?php esc_attr_e( 'اسلاید', 'alipour-store' ); ?>" aria-label="<?php
				/* translators: 1: slide number, 2: total slides. */
				echo esc_attr( sprintf( __( '%1$s از %2$s', 'alipour-store' ), number_format_i18n( $index + 1 ), number_format_i18n( $count ) ) );
				?>">
					<?php if ( $slide['link'] ) : ?><a href="<?php echo esc_url( $slide['link'] ); ?>"<?php echo $slide['title'] ? '' : ' aria-label="' . esc_attr__( 'مشاهده پیشنهاد', 'alipour-store' ) . '"'; ?>><?php endif; ?>
					<picture>
						<?php if ( $mobile ) : ?><source media="(max-width: 767px)" srcset="<?php echo esc_url( $mobile[0] ); ?>" width="<?php echo esc_attr( $mobile[1] ); ?>" height="<?php echo esc_attr( $mobile[2] ); ?>"><?php endif; ?>
						<?php echo wp_get_attachment_image( $slide['image_id'], 'full', false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders escaped attachment markup. ?>
					</picture>
					<?php if ( $slide['link'] ) : ?></a><?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $multi ) : ?>
			<?php if ( $block['arrows'] ) : ?>
				<button type="button" class="home-slider__arrow home-slider__arrow--prev js-slider-prev" aria-label="<?php esc_attr_e( 'اسلاید قبلی', 'alipour-store' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
				<button type="button" class="home-slider__arrow home-slider__arrow--next js-slider-next" aria-label="<?php esc_attr_e( 'اسلاید بعدی', 'alipour-store' ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></button>
			<?php endif; ?>
			<?php if ( $block['dots'] ) : ?>
				<div class="home-slider__dots">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<button type="button" class="home-slider__dot js-slider-dot"<?php echo 0 === $index ? ' aria-current="true"' : ''; ?> aria-label="<?php
						/* translators: %s: slide number. */
						echo esc_attr( sprintf( __( 'رفتن به اسلاید %s', 'alipour-store' ), number_format_i18n( $index + 1 ) ) );
						?>"></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $block['autoplay'] ) : ?>
				<button type="button" class="home-slider__toggle js-slider-toggle" aria-label="<?php esc_attr_e( 'توقف نمایش خودکار', 'alipour-store' ); ?>">
					<svg class="home-slider__icon-pause" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
					<svg class="home-slider__icon-play" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
				</button>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
