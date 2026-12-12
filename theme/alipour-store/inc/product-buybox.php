<?php
/** WooCommerce purchase panel and related-product presentation.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Move only WooCommerce's own price into the purchase panel, without replacing its templates. */
function alipour_setup_product_buybox() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'woocommerce_template_single_price' ) ) {
		return;
	}
	// If another extension moved or removed the default price, leave its behavior intact.
	if ( 10 === has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price' ) ) {
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 29 );
	}
	add_action( 'woocommerce_single_product_summary', 'alipour_buybox_start', 27 );
	add_action( 'woocommerce_single_product_summary', 'alipour_buybox_end', 31 );
}
add_action( 'wp', 'alipour_setup_product_buybox', 20 );

/** Open the panel immediately before the standard add-to-cart action. */
function alipour_buybox_start() {
	?>
	<aside class="alipour-buybox" aria-label="<?php esc_attr_e( 'اطلاعات خرید', 'alipour-store' ); ?>">
		<p class="alipour-buybox__heading"><?php esc_html_e( 'فروشگاه', 'alipour-store' ); ?></p>
		<p class="alipour-buybox__store"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	<?php
}

/** Close the panel after the standard add-to-cart action. */
function alipour_buybox_end() {
	echo '</aside>';
}

/** Show the real managed quantity as the number of items available to order. */
function alipour_product_stock_availability_text( $availability, $product ) {
	if ( ! ( $product instanceof WC_Product ) ) {
		return $availability;
	}

	$product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	$is_product_page = function_exists( 'is_product' ) && is_product() && (int) $product_id === (int) get_queried_object_id();
	$is_variation_request = wp_doing_ajax() && isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) && (int) $product_id === absint( wp_unslash( $_POST['product_id'] ) );
	if ( ( ! $is_product_page && ! $is_variation_request ) || ! $product->managing_stock() || ! $product->is_in_stock() || $product->is_on_backorder( 1 ) ) {
		return $availability;
	}

	$quantity = $product->get_stock_quantity();
	if ( ! is_numeric( $quantity ) || $quantity <= 0 ) {
		return $availability;
	}

	return sprintf(
		/* translators: %s: available product quantity. */
		__( '%s عدد قابل سفارش', 'alipour-store' ),
		number_format_i18n( $quantity )
	);
}
add_filter( 'woocommerce_get_availability_text', 'alipour_product_stock_availability_text', 20, 2 );

/** Request enough real related products for a useful scrollable rail. */
function alipour_related_products_args( $args ) {
	$args['posts_per_page'] = 8;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'alipour_related_products_args' );

/** Apply the card-only presentation while WooCommerce renders its related loop. */
function alipour_setup_related_product_cards() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || 20 !== has_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products' ) ) {
		return;
	}
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	add_action( 'woocommerce_after_single_product_summary', 'alipour_output_related_product_cards', 20 );
}
add_action( 'wp', 'alipour_setup_related_product_cards', 20 );

/** Hide only WooCommerce's standard loop button during the related-products output. */
function alipour_output_related_product_cards() {
	$priority = has_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart' );
	if ( false !== $priority ) {
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', $priority );
	}
	try {
		woocommerce_output_related_products();
	} finally {
		if ( false !== $priority ) {
			add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', $priority );
		}
	}
}
