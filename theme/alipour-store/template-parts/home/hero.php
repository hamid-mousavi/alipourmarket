<?php
/** One banner slide.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block     = $args['block'];
$has_image = $block['image_id'] && wp_attachment_is_image( $block['image_id'] );
if ( 'full' === $block['layout'] && $has_image ) :
	// Full-width banner: the image carries the message, the whole banner is the link.
	$attributes = array( 'decoding' => 'async', 'loading' => $args['priority'] ? 'eager' : 'lazy', 'sizes' => apply_filters( 'alipour_hero_full_image_sizes', '(min-width: 1440px) 1376px, calc(100vw - 32px)', $block['image_id'] ) );
	if ( $args['priority'] ) {
		$attributes['fetchpriority'] = 'high';
	}
	if ( $block['title'] ) {
		$attributes['alt'] = $block['title'];
	}
	$mobile = $block['image_mobile_id'] && wp_attachment_is_image( $block['image_mobile_id'] ) ? wp_get_attachment_image_src( $block['image_mobile_id'], 'large' ) : false;
	$label  = $block['title'] ? $block['title'] : ( $block['link_label'] ? $block['link_label'] : __( 'مشاهده پیشنهاد', 'alipour-store' ) );
	?>
<div class="hero-banner hero-banner--full js-hero-slide" id="<?php echo esc_attr( $args['id'] ); ?>" <?php echo $args['hidden'] ? 'hidden' : ''; ?>>
	<?php if ( $block['link'] ) : ?><a class="hero-banner__link" href="<?php echo esc_url( $block['link'] ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><?php endif; ?>
	<picture>
		<?php if ( $mobile ) : ?><source media="(max-width: 767px)" srcset="<?php echo esc_url( $mobile[0] ); ?>" width="<?php echo esc_attr( $mobile[1] ); ?>" height="<?php echo esc_attr( $mobile[2] ); ?>"><?php endif; ?>
		<?php echo wp_get_attachment_image( $block['image_id'], 'full', false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders escaped attachment markup. ?>
	</picture>
	<?php if ( $block['link'] ) : ?></a><?php endif; ?>
</div>
	<?php
	return;
endif;
?>
<div class="hero-banner js-hero-slide" id="<?php echo esc_attr( $args['id'] ); ?>" <?php echo $args['hidden'] ? 'hidden' : ''; ?>>
	<div class="hero-banner__content">
		<?php if ( $block['badge'] ) : ?><span class="badge badge--available"><?php echo esc_html( $block['badge'] ); ?></span><?php endif; ?>
		<?php if ( $block['title'] ) : ?><h2 class="hero-banner__title"><?php echo esc_html( $block['title'] ); ?></h2><?php endif; ?>
		<?php if ( $block['subtitle'] ) : ?><p class="hero-banner__subtitle"><?php echo esc_html( $block['subtitle'] ); ?></p><?php endif; ?>
		<?php if ( $block['link'] && $block['link_label'] ) : ?><a href="<?php echo esc_url( $block['link'] ); ?>" class="btn btn--accent btn--sm"><?php echo esc_html( $block['link_label'] ); ?></a><?php endif; ?>
	</div>
	<?php if ( $block['image_id'] && wp_attachment_is_image( $block['image_id'] ) ) : ?>
	<div class="hero-banner__visual">
		<?php
		// Match the 340px cap on mobile as well as the narrower two-column
		// layout immediately above 768px; otherwise srcset can overfetch.
		$sizes      = apply_filters( 'alipour_hero_image_sizes', '(min-width: 900px) 340px, (min-width: 768px) calc(45vw - 64.8px), (min-width: 404px) 340px, calc(100vw - 64px)', $block['image_id'] );
		$attributes = array( 'class' => 'hero-banner__img', 'decoding' => 'async', 'loading' => $args['priority'] ? 'eager' : 'lazy', 'sizes' => $sizes );
		if ( $args['priority'] ) {
			$attributes['fetchpriority'] = 'high';
		}
		echo wp_get_attachment_image( $block['image_id'], 'large', false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders escaped attachment markup.
		?>
	</div>
	<?php elseif ( $block['placeholder'] ) : ?>
	<div class="hero-banner__visual">
		<img class="hero-banner__img" src="<?php echo esc_url( get_theme_file_uri( '/assets/images/hero-placeholder.svg' ) ); ?>" width="340" height="191" alt="" decoding="async" loading="<?php echo $args['priority'] ? 'eager' : 'lazy'; ?>" <?php echo $args['priority'] ? 'fetchpriority="high"' : ''; ?>>
	</div>
	<?php endif; ?>
</div>
