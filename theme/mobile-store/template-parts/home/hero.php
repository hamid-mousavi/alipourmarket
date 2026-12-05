<?php
/**
 * Home block: hero banner / slider (CSS scroll-snap, first image is LCP).
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config with a `slides` array.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block  = isset( $args['block'] ) ? (array) $args['block'] : array();
$slides = isset( $block['slides'] ) ? array_values( array_filter( (array) $block['slides'] ) ) : array();

if ( empty( $slides ) ) {
	return;
}

$slides = array_slice( $slides, 0, 3 );
?>
<section class="ms-hero" aria-label="<?php esc_attr_e( 'پیشنهادهای ویژه', 'mobile-store' ); ?>">
	<div class="ms-hero__track" id="ms-hero-track">
		<?php foreach ( $slides as $index => $slide ) : ?>
			<div class="ms-hero__slide">
				<?php if ( ! empty( $slide['link'] ) ) : ?>
					<a class="ms-hero__link" href="<?php echo esc_url( $slide['link'] ); ?>">
				<?php endif; ?>
					<img
						class="ms-hero__image"
						src="<?php echo esc_url( $slide['image'] ); ?>"
						alt="<?php echo esc_attr( $slide['title'] ); ?>"
						width="1440"
						height="480"
						<?php echo 0 === $index ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"'; ?>
					>
					<?php if ( ! empty( $slide['title'] ) || ! empty( $slide['subtitle'] ) ) : ?>
						<span class="ms-hero__copy">
							<?php if ( ! empty( $slide['title'] ) ) : ?>
								<strong class="ms-hero__title"><?php echo esc_html( $slide['title'] ); ?></strong>
							<?php endif; ?>
							<?php if ( ! empty( $slide['subtitle'] ) ) : ?>
								<span class="ms-hero__subtitle"><?php echo esc_html( $slide['subtitle'] ); ?></span>
							<?php endif; ?>
						</span>
					<?php endif; ?>
				<?php if ( ! empty( $slide['link'] ) ) : ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>

	<?php if ( count( $slides ) > 1 ) : ?>
		<div class="ms-hero__dots" role="tablist" aria-label="<?php esc_attr_e( 'انتخاب اسلاید', 'mobile-store' ); ?>">
			<?php foreach ( $slides as $index => $slide ) : ?>
				<button
					type="button"
					class="ms-hero__dot<?php echo 0 === $index ? ' is-active' : ''; ?>"
					data-hero-dot="<?php echo esc_attr( (string) $index ); ?>"
					aria-label="<?php echo esc_attr( sprintf( __( 'اسلاید %s', 'mobile-store' ), mobile_store_fa_number( $index + 1 ) ) ); ?>"
				></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
