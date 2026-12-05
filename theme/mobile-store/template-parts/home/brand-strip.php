<?php
/**
 * Home block: brand strip (logo tiles from product_brand terms).
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config: title, limit.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! taxonomy_exists( 'product_brand' ) ) {
	return;
}

$block  = isset( $args['block'] ) ? (array) $args['block'] : array();
$title  = isset( $block['title'] ) ? (string) $block['title'] : __( 'برندها', 'mobile-store' );
$limit  = isset( $block['limit'] ) ? absint( $block['limit'] ) : 18;

$brands = get_terms( array(
	'taxonomy'   => 'product_brand',
	'hide_empty' => true,
	'number'     => $limit,
) );

if ( is_wp_error( $brands ) || empty( $brands ) ) {
	return;
}
?>
<section class="ms-brandstrip" aria-label="<?php echo esc_attr( $title ); ?>">
	<div class="container">
		<?php if ( '' !== $title ) : ?>
			<h2 class="ms-row__title"><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>
	</div>
	<div class="ms-brandstrip__track">
		<?php foreach ( $brands as $brand ) : ?>
			<?php
			$brand_url = get_term_link( $brand );
			if ( is_wp_error( $brand_url ) ) {
				continue;
			}
			$logo = get_term_meta( $brand->term_id, 'mobile_store_logo', true );
			?>
			<a class="ms-brandstrip__item" href="<?php echo esc_url( $brand_url ); ?>">
				<span class="ms-tile__logo">
					<?php if ( $logo ) : ?>
						<img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( $brand->name ); ?>" loading="lazy" decoding="async">
					<?php else : ?>
						<span aria-hidden="true"><?php echo esc_html( mb_substr( $brand->name, 0, 1 ) ); ?></span>
					<?php endif; ?>
				</span>
				<span class="ms-tile__name"><?php echo esc_html( $brand->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
