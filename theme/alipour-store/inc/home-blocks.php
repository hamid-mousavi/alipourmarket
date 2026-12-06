<?php
/** Home block data, normalization and cache.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Normalize both ACF and the built-in editor through the same allowlist. */
function alipour_normalize_home_blocks( $rows ) {
	if ( ! is_array( $rows ) ) {
		return array();
	}
	$blocks = array();
	foreach ( array_slice( $rows, 0, 24 ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$type = sanitize_key( $row['acf_fc_layout'] ?? $row['type'] ?? '' );
		if ( ! in_array( $type, array( 'hero', 'categories', 'products' ), true ) ) {
			continue;
		}
		$block = array( 'type' => $type );
		foreach ( array( 'title', 'subtitle', 'badge', 'link_label' ) as $field ) {
			$block[ $field ] = sanitize_text_field( is_scalar( $row[ $field ] ?? null ) ? (string) $row[ $field ] : '' );
		}
		$block['link']     = esc_url_raw( is_scalar( $row['link'] ?? null ) ? (string) $row['link'] : '', array( 'http', 'https' ) );
		$block['image_id'] = absint( $row['image_id'] ?? 0 );
		$block['source']   = in_array( $row['source'] ?? '', array( 'sale', 'category', 'latest' ), true ) ? $row['source'] : 'latest';
		$block['category'] = absint( $row['category'] ?? 0 );
		$block['limit']    = max( 1, min( 12, absint( $row['limit'] ?? 8 ) ) );
		$ids               = is_array( $row['categories'] ?? null ) ? $row['categories'] : explode( ',', is_scalar( $row['categories'] ?? null ) ? (string) $row['categories'] : '' );
		$block['categories'] = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 24 );
		$blocks[] = $block;
	}
	return $blocks;
}

function alipour_get_home_blocks() {
	// Flexible Content is an ACF Pro feature. Its field takes precedence when registered.
	if ( function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'flexible_content' ) && function_exists( 'acf_get_field' ) && function_exists( 'get_field' ) && acf_get_field( 'field_alipour_home_blocks' ) ) {
		return alipour_normalize_home_blocks( get_field( 'home_blocks', 'option' ) );
	}
	return alipour_normalize_home_blocks( get_option( 'alipour_home_blocks', array() ) );
}

function alipour_acf_options_page() {
	if ( function_exists( 'acf_add_options_page' ) ) {
		acf_add_options_page( array( 'page_title' => __( 'بلوک‌های صفحه اول', 'alipour-store' ), 'menu_title' => __( 'صفحه اول (ACF)', 'alipour-store' ), 'menu_slug' => 'alipour-home-acf', 'capability' => 'manage_options', 'redirect' => false ) );
	}
}
add_action( 'acf/init', 'alipour_acf_options_page' );

function alipour_home_invalidate() {
	update_option( 'alipour_home_cache_version', wp_generate_uuid4(), false );
}
add_action( 'save_post_product', 'alipour_home_invalidate' );
add_action( 'save_post_product_variation', 'alipour_home_invalidate' );
add_action( 'woocommerce_product_set_stock', 'alipour_home_invalidate' );
add_action( 'woocommerce_variation_set_stock', 'alipour_home_invalidate' );
add_action( 'woocommerce_update_product', 'alipour_home_invalidate' );
add_action( 'woocommerce_update_product_variation', 'alipour_home_invalidate' );
add_action( 'deleted_post', 'alipour_home_invalidate' );
add_action( 'acf/save_post', 'alipour_home_invalidate', 20 );

function alipour_home_terms_changed( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( in_array( $taxonomy, array( 'product_cat', 'product_visibility' ), true ) ) {
		alipour_home_invalidate();
	}
}
add_action( 'set_object_terms', 'alipour_home_terms_changed', 10, 4 );

/** Cache only IDs, never rendered prices, customer data, or cart fragments. */
function alipour_home_product_ids( $block ) {
	if ( ! function_exists( 'wc_get_products' ) || ! class_exists( 'WooCommerce' ) ) {
		return array();
	}
	$cacheable = apply_filters( 'alipour_cache_home_product_ids', ! is_user_logged_in(), $block );
	$key       = 'alipour_hp_' . md5( wp_json_encode( array( get_locale(), get_option( 'alipour_home_cache_version', '1' ), $block ) ) );
	$ids       = $cacheable ? get_transient( $key ) : false;
	if ( false !== $ids ) {
		return is_array( $ids ) ? $ids : array();
	}
	$args = array( 'status' => 'publish', 'limit' => $block['limit'], 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC' );
	if ( 'sale' === $block['source'] ) {
		$sale_ids = wc_get_product_ids_on_sale();
		if ( empty( $sale_ids ) ) {
			return array();
		}
		$args['include'] = $sale_ids;
	} elseif ( 'category' === $block['source'] ) {
		$term = get_term( $block['category'], 'product_cat' );
		if ( ! $term || is_wp_error( $term ) ) {
			return array();
		}
		$args['category'] = array( $term->slug );
	}
	$ids = wc_get_products( $args );
	$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	if ( $cacheable ) {
		set_transient( $key, $ids, 5 * MINUTE_IN_SECONDS );
	}
	return $ids;
}
