<?php
/**
 * Home page block engine: ACF Flexible Content with automatic fallback,
 * versioned transient cache per block.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------ cache */

/**
 * Bump the home-block cache version (called on catalog/theme changes).
 *
 * @return void
 */
function mobile_store_bump_home_cache() {
	update_option( 'mobile_store_home_cache_ver', (string) time(), false );
}

/**
 * Current cache version.
 *
 * @return string
 */
function mobile_store_home_cache_version() {
	return (string) get_option( 'mobile_store_home_cache_ver', '1' );
}

add_action( 'save_post_product', 'mobile_store_bump_home_cache' );
add_action( 'deleted_post', 'mobile_store_bump_home_cache' );
add_action( 'trashed_post', 'mobile_store_bump_home_cache' );
add_action( 'woocommerce_product_set_stock_status', 'mobile_store_bump_home_cache', 10, 0 );
add_action( 'woocommerce_product_object_updated_props', 'mobile_store_bump_home_cache', 10, 0 );
add_action( 'customize_save_after', 'mobile_store_bump_home_cache' );

/**
 * Bump cache when product terms change.
 *
 * @param int    $term_id  Term ID.
 * @param int    $tt_id    Term taxonomy ID.
 * @param string $taxonomy Taxonomy name.
 * @return void
 */
function mobile_store_bump_home_cache_term( $term_id = 0, $tt_id = 0, $taxonomy = '' ) {
	if ( in_array( $taxonomy, array( 'product_cat', 'product_brand' ), true ) ) {
		mobile_store_bump_home_cache();
	}
}
add_action( 'edited_term', 'mobile_store_bump_home_cache_term', 10, 3 );
add_action( 'delete_term', 'mobile_store_bump_home_cache_term', 10, 3 );
add_action( 'create_term', 'mobile_store_bump_home_cache_term', 10, 3 );
add_action( 'set_object_terms', 'mobile_store_bump_home_cache', 10, 0 );

/* ---------------------------------------------------------- queries */

/**
 * Fetch products for a home block collection.
 *
 * @param string $collection One of: on_sale, newest, popular, category, brand.
 * @param array  $args {
 *     @type int    $limit    Max products. Default 10.
 *     @type string $category Category slug (for collection=category).
 *     @type string $brand    Brand slug (for collection=brand).
 * }
 * @return WC_Product[]
 */
function mobile_store_query_products( $collection, $args = array() ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$limit = isset( $args['limit'] ) ? absint( $args['limit'] ) : 10;
	$limit = max( 1, min( 24, $limit ) );

	$products = array();

	if ( 'on_sale' === $collection && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$ids = array_slice( wc_get_product_ids_on_sale(), 0, $limit );
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$products[] = $product;
			}
		}
		return $products;
	}

	if ( 'brand' === $collection && ! empty( $args['brand'] ) && taxonomy_exists( 'product_brand' ) ) {
		$query = new WP_Query( array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => true,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'tax_query'              => array(
				array(
					'taxonomy' => 'product_brand',
					'field'    => 'slug',
					'terms'    => sanitize_title( $args['brand'] ),
				),
			),
		) );
		foreach ( $query->posts as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				$products[] = $product;
			}
		}
		wp_reset_postdata();
		return $products;
	}

	$query_args = array(
		'status' => 'publish',
		'limit'  => $limit,
		'order'  => 'DESC',
	);

	switch ( $collection ) {
		case 'newest':
			$query_args['orderby'] = 'date';
			break;

		case 'popular':
			$query_args['orderby'] = 'popularity';
			break;

		case 'category':
			if ( empty( $args['category'] ) ) {
				return array();
			}
			$query_args['category'] = array( sanitize_title( $args['category'] ) );
			$query_args['orderby']  = 'date';
			break;

		default:
			$query_args['orderby'] = 'date';
			break;
	}

	return wc_get_products( $query_args );
}

/* ------------------------------------------------------- block lists */

/**
 * Normalize ACF flexible-content rows into block configs.
 *
 * @param array $rows Flexible content rows.
 * @return array[]
 */
function mobile_store_normalize_acf_blocks( $rows ) {
	$blocks = array();

	foreach ( (array) $rows as $row ) {
		$layout = isset( $row['acf_fc_layout'] ) ? sanitize_key( $row['acf_fc_layout'] ) : '';
		$block  = array( 'type' => $layout );

		switch ( $layout ) {
			case 'hero':
				$block['slides'] = array();
				foreach ( (array) ( $row['slides'] ?? array() ) as $slide ) {
					$block['slides'][] = array(
						'image'    => esc_url_raw( $slide['image'] ?? '' ),
						'link'     => esc_url_raw( $slide['link'] ?? '' ),
						'title'    => sanitize_text_field( $slide['title'] ?? '' ),
						'subtitle' => sanitize_text_field( $slide['subtitle'] ?? '' ),
					);
				}
				break;

			case 'category_strip':
				$block['limit'] = absint( $row['limit'] ?? 13 );
				break;

			case 'product_row':
				$block['title']      = sanitize_text_field( $row['title'] ?? '' );
				$block['collection'] = sanitize_key( $row['collection'] ?? 'newest' );
				$block['category']   = mobile_store_term_slug( $row['category'] ?? '' );
				$block['brand']      = mobile_store_term_slug( $row['brand'] ?? '' );
				$block['limit']      = absint( $row['limit'] ?? 10 );
				break;

			case 'deal_timer':
				$block['title'] = sanitize_text_field( $row['title'] ?? '' );
				$block['end']   = sanitize_text_field( $row['end'] ?? '' );
				$block['limit'] = absint( $row['limit'] ?? 4 );
				break;

			case 'brand_strip':
				$block['title'] = sanitize_text_field( $row['title'] ?? '' );
				$block['limit'] = absint( $row['limit'] ?? 18 );
				break;

			case 'promo':
				$block['image'] = esc_url_raw( $row['image'] ?? '' );
				$block['link']  = esc_url_raw( $row['link'] ?? '' );
				$block['title'] = sanitize_text_field( $row['title'] ?? '' );
				break;

			default:
				continue 2;
		}

		$blocks[] = $block;
	}

	return $blocks;
}

/**
 * Coerce a term value (slug, id, or term object) to a slug string.
 *
 * @param mixed $value Term value.
 * @return string
 */
function mobile_store_term_slug( $value ) {
	if ( $value instanceof WP_Term ) {
		return $value->slug;
	}
	if ( is_numeric( $value ) ) {
		$term = get_term( (int) $value );
		return $term instanceof WP_Term ? $term->slug : '';
	}
	return is_string( $value ) ? sanitize_title( $value ) : '';
}

/**
 * Automatic block layout when ACF content is not present.
 *
 * @return array[]
 */
function mobile_store_home_blocks_fallback() {
	$blocks = array();

	// Hero: Customizer slide first, bundled placeholders otherwise.
	$hero_image = (string) get_theme_mod( 'mobile_store_hero_image', '' );
	$slides     = array();
	if ( $hero_image ) {
		$slides[] = array(
			'image'    => $hero_image,
			'link'     => (string) get_theme_mod( 'mobile_store_hero_link', '' ),
			'title'    => (string) get_theme_mod( 'mobile_store_hero_title', '' ),
			'subtitle' => (string) get_theme_mod( 'mobile_store_hero_subtitle', '' ),
		);
	}
	if ( empty( $slides ) ) {
		$slides[] = array(
			'image'    => MOBILE_STORE_URI . '/assets/img/hero-1.jpg',
			'link'     => mobile_store_shop_url(),
			'title'    => (string) get_theme_mod( 'mobile_store_hero_title', __( 'جدیدترین‌های موبایل و لوازم جانبی', 'mobile-store' ) ),
			'subtitle' => (string) get_theme_mod( 'mobile_store_hero_subtitle', __( 'انتخابی مطمئن، قیمتی منصفانه', 'mobile-store' ) ),
		);
		$slides[] = array(
			'image'    => MOBILE_STORE_URI . '/assets/img/hero-2.jpg',
			'link'     => mobile_store_shop_url(),
			'title'    => '',
			'subtitle' => '',
		);
	}
	$blocks[] = array(
		'type'   => 'hero',
		'slides' => $slides,
	);

	// Icon category strip.
	$blocks[] = array(
		'type'  => 'category_strip',
		'limit' => 13,
	);

	// Special-offer row + countdown.
	$blocks[] = array(
		'type'   => 'product_row',
		'title'  => __( 'پیشنهاد ویژه', 'mobile-store' ),
		'collection' => 'on_sale',
		'limit'  => 10,
	);
	$blocks[] = array(
		'type'  => 'deal_timer',
		'title' => __( 'تخفیف‌های محدود', 'mobile-store' ),
		'end'   => (string) get_theme_mod( 'mobile_store_deal_end', '' ),
		'limit' => 4,
	);

	// Newest row.
	$blocks[] = array(
		'type'       => 'product_row',
		'title'      => __( 'تازه‌رسیده‌ها', 'mobile-store' ),
		'collection' => 'newest',
		'limit'      => 10,
	);

	// One row per top-level category (capped), like the reference brand rows.
	foreach ( array_slice( mobile_store_get_product_categories(), 0, 6 ) as $term ) {
		$blocks[] = array(
			'type'       => 'product_row',
			'title'      => $term->name,
			'collection' => 'category',
			'category'   => $term->slug,
			'limit'      => 10,
		);
	}

	// One row per brand (capped), when brands exist.
	if ( taxonomy_exists( 'product_brand' ) ) {
		$brands = get_terms( array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => true,
			'number'     => 4,
		) );
		if ( ! is_wp_error( $brands ) ) {
			foreach ( $brands as $brand ) {
				$blocks[] = array(
					'type'       => 'product_row',
					'title'      => $brand->name,
					'collection' => 'brand',
					'brand'      => $brand->slug,
					'limit'      => 10,
				);
			}
		}
	}

	// Brand strip.
	$blocks[] = array(
		'type'  => 'brand_strip',
		'title' => __( 'برندها', 'mobile-store' ),
		'limit' => 18,
	);

	// Optional promo banner.
	if ( get_theme_mod( 'mobile_store_promo_image', '' ) ) {
		$blocks[] = array(
			'type'  => 'promo',
			'image' => (string) get_theme_mod( 'mobile_store_promo_image', '' ),
			'link'  => (string) get_theme_mod( 'mobile_store_promo_link', '' ),
			'title' => (string) get_theme_mod( 'mobile_store_promo_title', '' ),
		);
	}

	return $blocks;
}

/**
 * Get block configs: ACF flexible content when available, else fallback.
 *
 * @return array[]
 */
function mobile_store_get_home_blocks() {
	if ( function_exists( 'have_rows' ) && is_front_page() ) {
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id && get_post_meta( $front_id, 'home_blocks', true ) ) {
			$rows = get_field( 'home_blocks', $front_id );
			if ( is_array( $rows ) && ! empty( $rows ) ) {
				return mobile_store_normalize_acf_blocks( $rows );
			}
		}
	}

	return mobile_store_home_blocks_fallback();
}

/* ---------------------------------------------------------- render */

/**
 * Render all home blocks with per-block transient caching.
 *
 * Cached block HTML is produced by trusted templates with escaped output.
 *
 * @return void
 */
function mobile_store_render_home_blocks() {
	foreach ( mobile_store_get_home_blocks() as $block ) {
		$key = 'mobile_store_block_' . substr( md5( serialize( $block ) . mobile_store_home_cache_version() ), 0, 40 );

		$html = get_transient( $key );
		if ( false === $html ) {
			ob_start();
			mobile_store_render_home_block( $block );
			$html = ob_get_clean();
			set_transient( $key, $html, 12 * HOUR_IN_SECONDS );
		}

		if ( '' !== $html ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- cached template output, escaped at render time.
			echo $html;
		}
	}
}

/**
 * Render a single block via its template part.
 *
 * @param array $block Block config.
 * @return void
 */
function mobile_store_render_home_block( $block ) {
	$type = isset( $block['type'] ) ? sanitize_key( $block['type'] ) : '';
	$map  = array(
		'hero'           => 'hero',
		'category_strip' => 'category-strip',
		'product_row'    => 'product-row',
		'deal_timer'     => 'deal-timer',
		'brand_strip'    => 'brand-strip',
		'promo'          => 'promo',
	);

	if ( ! isset( $map[ $type ] ) ) {
		return;
	}

	get_template_part( 'template-parts/home/' . $map[ $type ], null, array( 'block' => $block ) );
}

/**
 * Resolve a deal countdown end time to a unix timestamp (0 when absent/past).
 *
 * Accepts a numeric timestamp or a Gregorian `Y-m-d H:i` string (Jalali
 * entry is delegated to date plugins — see DECISIONS.md).
 *
 * @param array $block Block config.
 * @return int
 */
function mobile_store_deal_end_timestamp( $block ) {
	$end = isset( $block['end'] ) ? trim( (string) $block['end'] ) : '';
	if ( '' === $end ) {
		return 0;
	}

	if ( is_numeric( $end ) ) {
		return (int) $end;
	}

	$timestamp = strtotime( $end );

	return $timestamp ? $timestamp : 0;
}
