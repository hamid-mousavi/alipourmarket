<?php
/** One banner slide.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block = $args['block'];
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
		$attributes = array( 'class' => 'hero-banner__img', 'decoding' => 'async', 'loading' => $args['priority'] ? 'eager' : 'lazy', 'sizes' => '(min-width: 768px) 340px, calc(100vw - 64px)' );
		if ( $args['priority'] ) {
			$attributes['fetchpriority'] = 'high';
		}
		echo wp_get_attachment_image( $block['image_id'], 'large', false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders escaped attachment markup.
		?>
	</div>
	<?php endif; ?>
</div>
