<?php
/** Public product search endpoint.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_search_products() {
	check_ajax_referer( 'alipour_search', 'nonce' );
	if ( ! function_exists( 'wc_get_product' ) ) {
		wp_send_json_error( array( 'message' => __( 'جستجوی محصولات در دسترس نیست.', 'alipour-store' ) ), 503 );
	}
	$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
	$query = trim( $query );
	$length = preg_match_all( '/./us', $query );
	if ( false === $length || $length < 2 || $length > 80 ) {
		wp_send_json_error( array( 'message' => __( 'عبارت جستجو باید بین ۲ تا ۸۰ نویسه باشد.', 'alipour-store' ) ), 400 );
	}
	$version = get_option( 'alipour_search_version', '1' );
	$key     = 'alipour_s_' . md5( get_locale() . '|' . $version . '|' . $query );
	$ids     = is_user_logged_in() ? false : get_transient( $key );
	if ( false === $ids ) {
		$visibility = wc_get_product_visibility_term_ids();
		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'has_password'        => false,
			's'                   => $query,
			'posts_per_page'      => 6,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		if ( ! empty( $visibility['exclude-from-search'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- WooCommerce search visibility.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => array( $visibility['exclude-from-search'] ),
					'operator' => 'NOT IN',
				),
			);
		}
		$posts = new WP_Query( $args );
		$ids   = $posts->posts;
		if ( ! is_user_logged_in() ) {
			set_transient( $key, $ids, 5 * MINUTE_IN_SECONDS );
		}
	}
	$items = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product || post_password_required( $id ) ) {
			continue;
		}
		// AJAX is not a search page, so is_visible() would wrongly hide
		// products configured to appear in search results only.
		$visible = in_array( $product->get_catalog_visibility(), array( 'visible', 'search' ), true );
		if ( ! apply_filters( 'woocommerce_product_is_visible', $visible, $id ) ) {
			continue;
		}
		$items[] = array(
			'title' => wp_strip_all_tags( $product->get_name() ),
			'url'   => esc_url_raw( get_permalink( $id ) ),
			'image' => esc_url_raw( get_the_post_thumbnail_url( $id, 'thumbnail' ) ?: '' ),
		);
	}
	wp_send_json_success( array( 'items' => $items ) );
}
add_action( 'wp_ajax_alipour_search', 'alipour_search_products' );
add_action( 'wp_ajax_nopriv_alipour_search', 'alipour_search_products' );

/** Invalidate the short-lived ID cache on product and stock changes. */
function alipour_invalidate_search() {
	update_option( 'alipour_search_version', wp_generate_uuid4(), false );
}
add_action( 'save_post_product', 'alipour_invalidate_search' );
add_action( 'save_post_product_variation', 'alipour_invalidate_search' );
add_action( 'woocommerce_product_set_stock', 'alipour_invalidate_search' );
add_action( 'woocommerce_variation_set_stock', 'alipour_invalidate_search' );
add_action( 'deleted_post', 'alipour_invalidate_search' );

/** Invalidate when product visibility or categories change independently. */
function alipour_invalidate_search_terms( $object_id, $terms, $term_taxonomy_ids, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'product_visibility', 'product_cat' ), true ) && 'product' === get_post_type( $object_id ) ) {
		alipour_invalidate_search();
	}
}
add_action( 'set_object_terms', 'alipour_invalidate_search_terms', 10, 4 );
