<?php
/** Group consecutive banners into one accessible carousel.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$slides = $args['slides'];
$ids    = array();
$full   = false;
foreach ( $slides as $slide ) {
	$ids[] = wp_unique_id( 'hero-slide-' );
	if ( 'full' === $slide['layout'] && $slide['image_id'] && wp_attachment_is_image( $slide['image_id'] ) ) {
		$full = true;
	}
}
?>
<section class="container hero-section js-hero<?php echo $full ? ' hero-section--full' : ''; ?>" aria-label="<?php esc_attr_e( 'پیشنهاد ویژه', 'alipour-store' ); ?>" <?php echo count( $slides ) > 1 ? 'aria-roledescription="carousel"' : ''; ?>>
	<?php foreach ( $slides as $index => $slide ) : ?>
		<?php get_template_part( 'template-parts/home/hero', null, array( 'block' => $slide, 'id' => $ids[ $index ], 'hidden' => $index > 0, 'priority' => 0 === $index && $args['priority'] ) ); ?>
	<?php endforeach; ?>
	<?php if ( count( $slides ) > 1 ) : ?>
		<div class="hero-banner__dots" aria-label="<?php esc_attr_e( 'انتخاب بنر', 'alipour-store' ); ?>">
			<?php foreach ( $slides as $index => $slide ) : ?>
				<button type="button" class="hero-banner__dot js-hero-dot<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-controls="<?php echo esc_attr( $ids[ $index ] ); ?>" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'نمایش بنر %s', 'alipour-store' ), number_format_i18n( $index + 1 ) ) ); ?>"></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
