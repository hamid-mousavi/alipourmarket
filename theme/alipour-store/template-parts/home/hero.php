<?php
/** One banner slide.
 *
 * The `<img>` is plain markup (no gallery/fancybox hooks) so clicking a banner
 * never opens the attachment file; the surrounding link is the only action.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$block    = $args['block'];
$has_image = $block['image_id'] && wp_attachment_is_image( $block['image_id'] );
$has_text  = $block['badge'] || $block['title'] || $block['subtitle'];
$wrap      = ( $block['link'] && $block['link_label'] && $has_text ) ? 'a' : 'div';
$overlay   = $has_image && $has_text;
$slide_total = (int) ( $args['total'] ?? 1 );
$slide_label = $slide_total > 1
	? ' role="group" aria-roledescription="slide" aria-label="' . esc_attr( sprintf( __( 'اسلاید %1$s از %2$s', 'alipour-store' ), number_format_i18n( (int) ( $args['index'] ?? 0 ) + 1 ), number_format_i18n( $slide_total ) ) ) . '"'
	: '';
?>
<div class="hero-banner js-hero-slide<?php echo $overlay ? ' hero-banner--overlay' : ''; ?><?php echo $has_image && ! $has_text ? ' hero-banner--image-only' : ''; ?>" id="<?php echo esc_attr( $args['id'] ); ?>"<?php echo $args['hidden'] ? ' hidden' : ''; ?><?php echo $slide_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
	<<?php echo $wrap; ?> class="hero-banner__inner"<?php echo 'a' === $wrap ? ' href="' . esc_url( $block['link'] ) . '"' : ''; ?>>
		<?php if ( $has_image ) : ?>
			<div class="hero-banner__visual">
				<?php
				// Full-bleed banners want the widest useful source; the `sizes`
				// attribute matches the 100vw presentation.
				$attributes = array(
					'class'    => 'hero-banner__img',
					'decoding' => 'async',
					'loading'  => $args['priority'] ? 'eager' : 'lazy',
					'sizes'    => '100vw',
					'alt'      => $block['title'] ? $block['title'] : '',
				);
				if ( $args['priority'] ) {
					$attributes['fetchpriority'] = 'high';
				}
				echo wp_get_attachment_image( $block['image_id'], 'full', false, $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress renders escaped attachment markup.
				?>
			</div>
		<?php elseif ( $block['placeholder'] ) : ?>
			<div class="hero-banner__visual">
				<img class="hero-banner__img" src="<?php echo esc_url( get_theme_file_uri( '/assets/images/hero-placeholder.svg' ) ); ?>" width="1600" height="540" alt="" decoding="async" loading="<?php echo $args['priority'] ? 'eager' : 'lazy'; ?>" <?php echo $args['priority'] ? 'fetchpriority="high"' : ''; ?>>
			</div>
		<?php endif; ?>
		<?php if ( $has_text ) : ?>
			<div class="hero-banner__content">
				<?php if ( $block['badge'] ) : ?><span class="badge badge--available"><?php echo esc_html( $block['badge'] ); ?></span><?php endif; ?>
				<?php if ( $block['title'] ) : ?><h2 class="hero-banner__title"><?php echo esc_html( $block['title'] ); ?></h2><?php endif; ?>
				<?php if ( $block['subtitle'] ) : ?><p class="hero-banner__subtitle"><?php echo esc_html( $block['subtitle'] ); ?></p><?php endif; ?>
				<?php if ( 'a' !== $wrap && $block['link'] && $block['link_label'] ) : ?><a href="<?php echo esc_url( $block['link'] ); ?>" class="btn btn--accent btn--sm"><?php echo esc_html( $block['link_label'] ); ?></a><?php endif; ?>
			</div>
		<?php endif; ?>
	</<?php echo $wrap; ?>>
</div>
