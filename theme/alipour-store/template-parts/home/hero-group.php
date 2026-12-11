<?php
/** Group consecutive banners into one accessible carousel.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$slides = $args['slides'];
$ids    = array();
foreach ( $slides as $slide ) {
	$ids[] = wp_unique_id( 'hero-slide-' );
}
$total = count( $slides );
?>
<section class="hero-section js-hero<?php echo $total > 1 ? ' is-slider' : ''; ?>" aria-label="<?php esc_attr_e( 'پیشنهاد ویژه', 'alipour-store' ); ?>" <?php echo $total > 1 ? 'aria-roledescription="carousel"' : ''; ?>>
	<div class="hero-banner__track">
		<?php foreach ( $slides as $index => $slide ) : ?>
			<?php get_template_part( 'template-parts/home/hero', null, array( 'block' => $slide, 'id' => $ids[ $index ], 'hidden' => $index > 0, 'priority' => 0 === $index && $args['priority'], 'index' => $index, 'total' => $total ) ); ?>
		<?php endforeach; ?>
	</div>
	<?php if ( $total > 1 ) : ?>
		<div class="hero-banner__dots" aria-label="<?php esc_attr_e( 'انتخاب بنر', 'alipour-store' ); ?>">
			<?php foreach ( $slides as $index => $slide ) : ?>
				<button type="button" class="hero-banner__dot js-hero-dot<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-controls="<?php echo esc_attr( $ids[ $index ] ); ?>" aria-pressed="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'نمایش بنر %s', 'alipour-store' ), number_format_i18n( $index + 1 ) ) ); ?>"></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
