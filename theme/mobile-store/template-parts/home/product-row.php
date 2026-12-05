<?php
/**
 * Home block: product carousel row (CSS scroll-snap + arrow buttons).
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config: title, collection, category, brand, limit.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block       = isset( $args['block'] ) ? (array) $args['block'] : array();
$title       = isset( $block['title'] ) ? (string) $block['title'] : '';
$collection  = isset( $block['collection'] ) ? sanitize_key( $block['collection'] ) : 'newest';
$limit       = isset( $block['limit'] ) ? absint( $block['limit'] ) : 10;

$products = mobile_store_query_products(
	$collection,
	array(
		'limit'    => $limit,
		'category' => isset( $block['category'] ) ? (string) $block['category'] : '',
		'brand'    => isset( $block['brand'] ) ? (string) $block['brand'] : '',
	)
);

// Empty rows are skipped entirely (keeps fallback home tight with a small catalog).
if ( empty( $products ) ) {
	return;
}

$row_id = 'ms-row-' . substr( md5( $title . $collection . ( $block['category'] ?? '' ) . ( $block['brand'] ?? '' ) ), 0, 8 );
?>
<section class="ms-row" aria-labelledby="<?php echo esc_attr( $row_id . '-title' ); ?>">
	<div class="container">
		<div class="ms-row__head">
			<div class="ms-row__heading">
				<h2 class="ms-row__title" id="<?php echo esc_attr( $row_id . '-title' ); ?>"><?php echo esc_html( $title ); ?></h2>
				<a class="ms-row__more" href="<?php echo esc_url( mobile_store_shop_url() ); ?>">
					<?php esc_html_e( 'مشاهدهٔ لیست', 'mobile-store' ); ?>
					<?php echo wp_kses( mobile_store_icon( 'arrow-l', 15 ), mobile_store_icon_allowed_html() ); ?>
				</a>
			</div>
			<div class="ms-row__nav">
				<button type="button" class="ms-row__arrow" data-row-prev="<?php echo esc_attr( $row_id ); ?>" aria-label="<?php esc_attr_e( 'قبلی', 'mobile-store' ); ?>">
					<?php echo wp_kses( mobile_store_icon( 'chevron-r', 18 ), mobile_store_icon_allowed_html() ); ?>
				</button>
				<button type="button" class="ms-row__arrow" data-row-next="<?php echo esc_attr( $row_id ); ?>" aria-label="<?php esc_attr_e( 'بعدی', 'mobile-store' ); ?>">
					<?php echo wp_kses( mobile_store_icon( 'chevron-l', 18 ), mobile_store_icon_allowed_html() ); ?>
				</button>
			</div>
		</div>
	</div>

	<div class="ms-row__track" id="<?php echo esc_attr( $row_id ); ?>" tabindex="0" role="group" aria-label="<?php echo esc_attr( $title ); ?>">
		<?php foreach ( $products as $product ) : ?>
			<?php get_template_part( 'template-parts/product-card', null, array( 'product' => $product ) ); ?>
		<?php endforeach; ?>
	</div>
</section>
