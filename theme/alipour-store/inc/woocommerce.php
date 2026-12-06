<?php
/** Minimal WooCommerce page wrappers; detailed shop layouts are a later phase.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Keep WooCommerce templates and their hooks, but use the theme's container. */
function alipour_woocommerce_wrappers() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	add_action( 'woocommerce_before_main_content', 'alipour_woocommerce_wrapper_start', 10 );
	add_action( 'woocommerce_after_main_content', 'alipour_woocommerce_wrapper_end', 10 );
	// The theme has no shop sidebar yet. Avoid WordPress's unrelated fallback sidebar.
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
}
add_action( 'wp', 'alipour_woocommerce_wrappers' );

function alipour_woocommerce_wrapper_start() {
	echo '<main id="main-content" class="container alipour-content alipour-woocommerce-content">';
}

function alipour_woocommerce_wrapper_end() {
	echo '</main>';
}

/** Real category links, corresponding to the prototype's mobile shortcuts. */
function alipour_woocommerce_mobile_categories() {
	if ( ! ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'number' => 12 ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	?>
	<nav class="cat-mobile-tabs" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'alipour-store' ); ?>">
		<?php foreach ( $terms as $term ) : ?>
			<?php $url = get_term_link( $term ); if ( is_wp_error( $url ) ) { continue; } ?>
			<a class="cat-mobile-tabs__item<?php echo is_product_category( $term->term_id ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>" <?php echo is_product_category( $term->term_id ) ? 'aria-current="page"' : ''; ?>>
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
				<span><?php echo esc_html( $term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}
add_action( 'woocommerce_before_main_content', 'alipour_woocommerce_mobile_categories', 12 );

/** Keep stock states factual while retaining WooCommerce's normal loop hooks. */
function alipour_woocommerce_loop_stock() {
	global $product;
	if ( $product instanceof WC_Product && ! $product->is_in_stock() ) {
		echo '<span class="alipour-loop-stock">' . esc_html__( 'ناموجود', 'alipour-store' ) . '</span>';
	}
}
add_action( 'woocommerce_after_shop_loop_item_title', 'alipour_woocommerce_loop_stock', 11 );

/** Match the prototype's desktop grid without changing the page size. */
function alipour_woocommerce_loop_columns( $columns ) {
	return function_exists( 'is_woocommerce' ) && is_woocommerce() ? 6 : $columns;
}
add_filter( 'loop_shop_columns', 'alipour_woocommerce_loop_columns' );
