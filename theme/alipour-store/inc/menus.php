<?php
/** Lightweight footer menu walker.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/**
 * Get brands assigned to published products in each category tree.
 *
 * @param int[] $category_ids Root product-category IDs.
 * @return array<int, WP_Term[]> Brand terms keyed by root category ID.
 */
function alipour_get_category_brands( $category_ids ) {
	static $cache = array();

	if ( ! taxonomy_exists( 'product_cat' ) || ! taxonomy_exists( 'product_brand' ) ) {
		return array();
	}

	$category_ids = array_values( array_unique( array_filter( array_map( 'absint', $category_ids ) ) ) );
	if ( ! $category_ids ) {
		return array();
	}
	sort( $category_ids, SORT_NUMERIC );
	$cache_key = implode( '-', $category_ids );
	if ( isset( $cache[ $cache_key ] ) ) {
		return $cache[ $cache_key ];
	}

	$category_to_root = array();
	$brands_by_root   = array_fill_keys( $category_ids, array() );
	foreach ( $category_ids as $root_id ) {
		$children = get_term_children( $root_id, 'product_cat' );
		if ( is_wp_error( $children ) ) {
			continue;
		}
		foreach ( array_merge( array( $root_id ), $children ) as $term_id ) {
			$category_to_root[ absint( $term_id ) ] = $root_id;
		}
	}

	$term_ids = array_keys( $category_to_root );
	if ( ! $term_ids ) {
		$cache[ $cache_key ] = $brands_by_root;
		return $cache[ $cache_key ];
	}

	global $wpdb;
	$placeholders = implode( ', ', array_fill( 0, count( $term_ids ), '%d' ) );
	$query        = "
		SELECT DISTINCT cat_tax.term_id AS category_id, brand_tax.term_id AS brand_id
		FROM {$wpdb->term_relationships} AS cat_rel
		INNER JOIN {$wpdb->term_taxonomy} AS cat_tax ON cat_tax.term_taxonomy_id = cat_rel.term_taxonomy_id
		INNER JOIN {$wpdb->posts} AS product ON product.ID = cat_rel.object_id
		INNER JOIN {$wpdb->term_relationships} AS brand_rel ON brand_rel.object_id = product.ID
		INNER JOIN {$wpdb->term_taxonomy} AS brand_tax ON brand_tax.term_taxonomy_id = brand_rel.term_taxonomy_id
		WHERE cat_tax.taxonomy = %s
			AND cat_tax.term_id IN ({$placeholders})
			AND brand_tax.taxonomy = %s
			AND product.post_type = %s
			AND product.post_status = %s
		ORDER BY brand_tax.term_id ASC";
	$parameters   = array_merge( array( 'product_cat' ), $term_ids, array( 'product_brand', 'product', 'publish' ) );
	$rows         = $wpdb->get_results( $wpdb->prepare( $query, $parameters ), ARRAY_A );
	if ( ! $rows ) {
		$cache[ $cache_key ] = $brands_by_root;
		return $cache[ $cache_key ];
	}

	$brand_ids_by_root = array_fill_keys( $category_ids, array() );
	foreach ( $rows as $row ) {
		$category_id = absint( $row['category_id'] );
		$brand_id    = absint( $row['brand_id'] );
		if ( isset( $category_to_root[ $category_id ] ) && $brand_id ) {
			$brand_ids_by_root[ $category_to_root[ $category_id ] ][ $brand_id ] = true;
		}
	}

	$brand_ids = array();
	foreach ( $brand_ids_by_root as $ids ) {
		$brand_ids = array_merge( $brand_ids, array_keys( $ids ) );
	}
	$brand_ids = array_values( array_unique( $brand_ids ) );
	if ( ! $brand_ids ) {
		$cache[ $cache_key ] = $brands_by_root;
		return $cache[ $cache_key ];
	}

	$brand_terms = get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'include'    => $brand_ids,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $brand_terms ) ) {
		$cache[ $cache_key ] = $brands_by_root;
		return $cache[ $cache_key ];
	}

	$terms_by_id = array();
	foreach ( $brand_terms as $brand_term ) {
		$terms_by_id[ (int) $brand_term->term_id ] = $brand_term;
	}
	foreach ( $brand_ids_by_root as $root_id => $ids ) {
		foreach ( array_keys( $ids ) as $brand_id ) {
			if ( isset( $terms_by_id[ $brand_id ] ) ) {
				$brands_by_root[ $root_id ][] = $terms_by_id[ $brand_id ];
			}
		}
	}

	$cache[ $cache_key ] = $brands_by_root;
	return $cache[ $cache_key ];
}

/** Build a category-scoped link using WooCommerce's native brand filter. */
function alipour_get_category_brand_filter_url( $category_id, $brand_id ) {
	$category_url = get_term_link( absint( $category_id ), 'product_cat' );
	if ( is_wp_error( $category_url ) ) {
		return $category_url;
	}

	return add_query_arg(
		array(
			'filtering'            => '1',
			'filter_product_brand' => absint( $brand_id ),
		),
		$category_url
	);
}

class Alipour_Menu_Walker extends Walker_Nav_Menu {
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="site-footer__list">';
	}
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$title   = apply_filters( 'the_title', $item->title, $item->ID );
		$target  = ! empty( $item->target ) ? ' target="' . esc_attr( $item->target ) . '"' : '';
		$rel     = ! empty( $item->xfn ) ? ' rel="' . esc_attr( $item->xfn ) . '"' : '';
		$current = ! empty( $item->current ) ? ' aria-current="page"' : '';
		$output .= '<li><a class="site-footer__link" href="' . esc_url( $item->url ) . '"' . $target . $rel . $current . '>' . esc_html( $title ) . '</a>';
	}
}
