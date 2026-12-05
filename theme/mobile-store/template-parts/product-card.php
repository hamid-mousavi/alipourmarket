<?php
/**
 * Product card used on home rows and archives.
 *
 * @package Mobile_Store
 *
 * @var WC_Product|null $product Product object passed by get_template_part().
 */
$product = isset( $args['product'] ) ? $args['product'] : null;

if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
	return;
}

$permalink  = $product->get_permalink();
$on_sale    = $product->is_on_sale();
$in_stock   = $product->is_in_stock();
$discount   = 0;

if ( $on_sale && $product->get_regular_price() && $product->get_sale_price() ) {
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular > 0 && $sale < $regular ) {
		$discount = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}
}

// Color-like attribute swatches (visual dots; real swatch colors can be wired later).
$swatches = array();
foreach ( $product->get_attributes() as $attribute ) {
	$attr_label = $attribute->get_name();
	$attr_slug  = is_a( $attribute, 'WC_Product_Attribute_Taxonomy' ) ? $attribute->get_taxonomy() : sanitize_title( $attr_label );
	if ( false === stripos( $attr_slug, 'color' ) && false === stripos( $attr_label, 'color' )
		&& false === stripos( $attr_label, 'رنگ' ) ) {
		continue;
	}
	foreach ( $attribute->get_options() as $option ) {
		$term = is_numeric( $option ) ? get_term( (int) $option ) : null;
		$swatches[] = array(
			'name' => $term instanceof WP_Term ? $term->name : (string) $option,
			'color' => $term instanceof WP_Term ? (string) get_term_meta( $term->term_id, 'color', true ) : '',
		);
	}
	break;
}
?>
<article class="product-card">
	<a class="product-card__image-link" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php if ( $discount > 0 ) : ?>
			<span class="product-card__badge product-card__badge--sale">
				<?php
				printf(
					/* translators: %s: discount percent. */
					esc_html__( '٪%s', 'mobile-store' ),
					esc_html( mobile_store_fa_number( $discount ) )
				);
				?>
			</span>
		<?php endif; ?>
		<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'product-card__image', 'loading' => 'lazy', 'decoding' => 'async' ) ) ); ?>
		<?php if ( ! $in_stock ) : ?>
			<span class="product-card__outofstock"><?php esc_html_e( 'ناموجود', 'mobile-store' ); ?></span>
		<?php endif; ?>
	</a>

	<?php if ( $swatches ) : ?>
		<div class="product-card__swatches" aria-label="<?php esc_attr_e( 'رنگ‌های موجود', 'mobile-store' ); ?>">
			<?php foreach ( array_slice( $swatches, 0, 4 ) as $swatch ) : ?>
				<span class="product-card__swatch<?php echo $swatch['color'] ? ' has-color' : ''; ?>"
					<?php echo $swatch['color'] ? 'style="background-color:' . esc_attr( $swatch['color'] ) . ';"' : ''; ?>
					title="<?php echo esc_attr( $swatch['name'] ); ?>"></span>
			<?php endforeach; ?>
			<?php if ( count( $swatches ) > 4 ) : ?>
				<span class="product-card__swatch-more"><?php echo esc_html( mobile_store_fa_number( '+' . ( count( $swatches ) - 4 ) ) ); ?></span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="product-card__body">
		<h3 class="product-card__title"><a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
		<div class="product-card__price">
			<?php if ( ! $in_stock ) : ?>
				<span class="product-card__price-out"><?php esc_html_e( 'ناموجود', 'mobile-store' ); ?></span>
			<?php else : ?>
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			<?php endif; ?>
		</div>
	</div>
</article>
