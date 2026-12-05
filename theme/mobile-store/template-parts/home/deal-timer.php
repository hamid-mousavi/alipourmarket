<?php
/**
 * Home block: limited-time deals with a CLS-safe countdown timer.
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config: title, end, limit.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block   = isset( $args['block'] ) ? (array) $args['block'] : array();
$title   = isset( $block['title'] ) ? (string) $block['title'] : __( 'تخفیف‌های محدود', 'mobile-store' );
$limit   = isset( $block['limit'] ) ? absint( $block['limit'] ) : 4;
$end     = mobile_store_deal_end_timestamp( $block );
$now     = current_time( 'timestamp', true );
$show_timer = $end > $now;

$products = mobile_store_query_products( 'on_sale', array( 'limit' => $limit ) );

if ( empty( $products ) ) {
	return;
}

// Timer boxes render server-side with real values so the layout never shifts.
$remaining = $show_timer ? max( 0, $end - $now ) : 0;
$days      = (int) floor( $remaining / DAY_IN_SECONDS );
$hours     = (int) floor( ( $remaining % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
$minutes   = (int) floor( ( $remaining % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
$seconds   = (int) ( $remaining % MINUTE_IN_SECONDS );
?>
<section class="ms-deal" aria-label="<?php echo esc_attr( $title ); ?>">
	<div class="container">
		<div class="ms-row__head">
			<div class="ms-row__heading">
				<h2 class="ms-row__title"><?php echo esc_html( $title ); ?></h2>
				<?php if ( $show_timer ) : ?>
					<p class="ms-deal__hint"><?php esc_html_e( 'فرصت محدود', 'mobile-store' ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $show_timer ) : ?>
				<div class="ms-timer" data-countdown="<?php echo esc_attr( (string) $end ); ?>" role="timer" aria-live="off">
					<div class="ms-timer__box">
						<span class="ms-timer__num" data-timer-unit="days"><?php echo esc_html( mobile_store_fa_number( sprintf( '%02d', $days ) ) ); ?></span>
						<span class="ms-timer__label"><?php esc_html_e( 'روز', 'mobile-store' ); ?></span>
					</div>
					<div class="ms-timer__box">
						<span class="ms-timer__num" data-timer-unit="hours"><?php echo esc_html( mobile_store_fa_number( sprintf( '%02d', $hours ) ) ); ?></span>
						<span class="ms-timer__label"><?php esc_html_e( 'ساعت', 'mobile-store' ); ?></span>
					</div>
					<div class="ms-timer__box">
						<span class="ms-timer__num" data-timer-unit="minutes"><?php echo esc_html( mobile_store_fa_number( sprintf( '%02d', $minutes ) ) ); ?></span>
						<span class="ms-timer__label"><?php esc_html_e( 'دقیقه', 'mobile-store' ); ?></span>
					</div>
					<div class="ms-timer__box">
						<span class="ms-timer__num" data-timer-unit="seconds"><?php echo esc_html( mobile_store_fa_number( sprintf( '%02d', $seconds ) ) ); ?></span>
						<span class="ms-timer__label"><?php esc_html_e( 'ثانیه', 'mobile-store' ); ?></span>
					</div>
				</div>
			<?php endif; ?>
		</div>

		<div class="ms-deal__grid">
			<?php foreach ( $products as $product ) : ?>
				<?php get_template_part( 'template-parts/product-card', null, array( 'product' => $product ) ); ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
