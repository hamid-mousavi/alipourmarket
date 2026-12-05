<?php
/**
 * Home block: mid-page promo banner.
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config: image, link, title.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block = isset( $args['block'] ) ? (array) $args['block'] : array();
$image = isset( $block['image'] ) ? (string) $block['image'] : '';
$link  = isset( $block['link'] ) ? (string) $block['link'] : '';
$title = isset( $block['title'] ) ? (string) $block['title'] : '';

if ( '' === $image ) {
	return;
}
?>
<section class="ms-promo">
	<div class="container">
		<?php if ( '' !== $link ) : ?>
			<a class="ms-promo__link" href="<?php echo esc_url( $link ); ?>">
		<?php endif; ?>
			<img
				class="ms-promo__image"
				src="<?php echo esc_url( $image ); ?>"
				alt="<?php echo esc_attr( $title ); ?>"
				width="1320"
				height="240"
				loading="lazy"
				decoding="async"
			>
		<?php if ( '' !== $link ) : ?>
			</a>
		<?php endif; ?>
	</div>
</section>
