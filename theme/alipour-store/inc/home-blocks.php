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
		// Legacy single image (ACF fields and saved options keep using it).
		$legacy_image      = alipour_home_attachment_ids( $row['image_id'] ?? 0, 1 );
		$block['image_id'] = $legacy_image ? $legacy_image[0] : 0;
		// Ordered banner images; a banner slot with more than one becomes a
		// slider, so this CSV field mirrors the categories field above.
		$block['image_ids'] = alipour_home_attachment_ids( $row['image_ids'] ?? array(), 12 );
		$block['source']    = in_array( $row['source'] ?? '', array( 'sale', 'category', 'latest' ), true ) ? $row['source'] : 'latest';
		$block['category']  = absint( $row['category'] ?? 0 );
		$block['limit']     = max( 1, min( 12, absint( $row['limit'] ?? 8 ) ) );
		foreach ( array( 'placeholder', 'automatic', 'show_empty' ) as $flag ) {
			$block[ $flag ] = in_array( $row[ $flag ] ?? false, array( true, 1, '1' ), true );
		}
		$ids               = is_array( $row['categories'] ?? null ) ? $row['categories'] : explode( ',', is_scalar( $row['categories'] ?? null ) ? (string) $row['categories'] : '' );
		$block['categories'] = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 24 );
		$blocks[] = $block;
	}
	return $blocks;
}

/**
 * Turn any saved shape into a list of attachment IDs.
 *
 * ACF galleries return plain IDs, ACF image fields may return an array or an
 * attachment array, and the built-in editor posts a CSV string. All three end
 * up here so one code path owns the parsing.
 */
function alipour_home_attachment_ids( $value, $max = 24 ) {
	if ( is_scalar( $value ) ) {
		$value = explode( ',', (string) $value );
	} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
		$value = array( $value['ID'] );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$ids = array();
	foreach ( $value as $item ) {
		if ( is_array( $item ) ) {
			$item = $item['ID'] ?? ( $item['id'] ?? 0 );
		}
		$id = absint( $item );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return array_slice( array_values( array_unique( $ids ) ), 0, $max );
}

/** Ordered banner images of one block; the legacy single image is included. */
function alipour_home_banner_images( $block ) {
	$images = isset( $block['image_ids'] ) && is_array( $block['image_ids'] ) ? $block['image_ids'] : array();
	if ( ! empty( $block['image_id'] ) && ! in_array( (int) $block['image_id'], $images, true ) ) {
		array_unshift( $images, (int) $block['image_id'] );
	}
	$valid = array();
	foreach ( $images as $image_id ) {
		if ( $image_id && wp_attachment_is_image( $image_id ) ) {
			$valid[] = (int) $image_id;
		}
	}
	return array_slice( $valid, 0, 12 );
}

/**
 * Expand one banner block into carousel slides.
 *
 * Overlay copy belongs to a single banner: repeating one headline over several
 * photos reads as a mistake, so a block with two or more images renders them
 * as image-only slides that share the block's link. Per-slide text stays
 * available by adding one banner block per slide.
 */
function alipour_home_hero_slides( $block ) {
	$images = alipour_home_banner_images( $block );
	if ( count( $images ) < 2 ) {
		$single             = $block;
		$single['image_id'] = $images ? $images[0] : 0;
		return array( $single );
	}
	$slides = array();
	foreach ( $images as $image_id ) {
		$slides[] = array_merge(
			$block,
			array(
				'image_id'    => $image_id,
				'title'       => '',
				'subtitle'    => '',
				'badge'       => '',
				'placeholder' => false,
			)
		);
	}
	return $slides;
}

/** Defaults are only used before the owner saves the built-in editor. */
function alipour_default_home_blocks() {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	return alipour_normalize_home_blocks(
		array(
			array(
				'type'        => 'hero',
				'title'       => __( 'همراه مطمئن در سفر و روزمره', 'alipour-store' ),
				'subtitle'    => __( 'نسل جدید گوشی‌های بادوام و لوازم جانبی', 'alipour-store' ),
				'badge'       => __( 'پیشنهاد ویژه', 'alipour-store' ),
				'placeholder' => true,
				'link'        => $shop_url,
				'link_label'  => __( 'مشاهده و خرید', 'alipour-store' ),
			),
			array( 'type' => 'categories', 'automatic' => true ),
			array( 'type' => 'products', 'title' => __( 'خوش قیمت ویژه', 'alipour-store' ), 'source' => 'sale', 'limit' => 8, 'link' => $shop_url, 'link_label' => __( 'مشاهده لیست', 'alipour-store' ) ),
			array( 'type' => 'products', 'title' => __( 'جدیدترین محصولات', 'alipour-store' ), 'source' => 'latest', 'limit' => 8, 'link' => $shop_url, 'link_label' => __( 'مشاهده لیست', 'alipour-store' ), 'show_empty' => true ),
		)
	);
}

/** An explicitly saved empty configuration remains empty. */
function alipour_get_builtin_home_blocks() {
	$rows = get_option( 'alipour_home_blocks', false );
	return false === $rows ? alipour_default_home_blocks() : alipour_normalize_home_blocks( $rows );
}

function alipour_get_home_blocks() {
	// ACF takes precedence only after its options have actually been saved.
	if ( function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'flexible_content' ) && function_exists( 'acf_get_field' ) && function_exists( 'get_field' ) && acf_get_field( 'field_alipour_home_blocks' ) && false !== get_option( 'options_home_blocks', false ) ) {
		return alipour_normalize_home_blocks( get_field( 'home_blocks', 'option' ) );
	}
	return alipour_get_builtin_home_blocks();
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
