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

/** Request enough real related products for a useful scrollable rail. */
function alipour_related_products_args( $args ) {
	$args['posts_per_page'] = 8;
	return $args;
}
add_filter( 'woocommerce_output_related_products_args', 'alipour_related_products_args' );
