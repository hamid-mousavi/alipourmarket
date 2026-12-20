<?php
/** Home block data, normalization and cache.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Maximum number of items each repeating block can hold. */
function alipour_home_item_limits() {
	return array( 'banner_grid' => 4, 'brands' => 12, 'trust' => 6, 'slider' => 8 );
}

/** Icons available to the trust bar. Static, trusted SVG markup. */
function alipour_home_icons() {
	return array(
		'shield'  => array( 'label' => __( 'سپر (اصالت و گارانتی)', 'alipour-store' ), 'svg' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>' ),
		'truck'   => array( 'label' => __( 'کامیون (ارسال)', 'alipour-store' ), 'svg' => '<path d="M3 6h11v10H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>' ),
		'headset' => array( 'label' => __( 'هدست (پشتیبانی)', 'alipour-store' ), 'svg' => '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M19 20c0 1-2 2-5 2"/>' ),
		'card'    => array( 'label' => __( 'کارت (پرداخت)', 'alipour-store' ), 'svg' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>' ),
		'return'  => array( 'label' => __( 'بازگشت (مرجوعی)', 'alipour-store' ), 'svg' => '<path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 010 12h-3"/>' ),
		'star'    => array( 'label' => __( 'ستاره (کیفیت)', 'alipour-store' ), 'svg' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/>' ),
		'gift'    => array( 'label' => __( 'هدیه', 'alipour-store' ), 'svg' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13M5 12v9h14v-9"/><path d="M12 8c-2-4-6-3-5 0 .5 1.5 3 1 5 0zm0 0c2-4 6-3 5 0-.5 1.5-3 1-5 0z"/>' ),
		'clock'   => array( 'label' => __( 'ساعت (سرعت)', 'alipour-store' ), 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' ),
	);
}

/** Starting content for the trust bar; the owner edits it in the admin page. */
function alipour_home_trust_defaults() {
	return array(
		array( 'icon' => 'shield', 'title' => __( 'ضمانت اصالت کالا', 'alipour-store' ), 'text' => __( 'تضمین اصل بودن محصولات', 'alipour-store' ) ),
		array( 'icon' => 'truck', 'title' => __( 'ارسال به سراسر کشور', 'alipour-store' ), 'text' => __( 'ارسال سریع و مطمئن', 'alipour-store' ) ),
		array( 'icon' => 'headset', 'title' => __( 'پشتیبانی', 'alipour-store' ), 'text' => __( 'پاسخگویی در ساعات کاری', 'alipour-store' ) ),
		array( 'icon' => 'card', 'title' => __( 'پرداخت امن', 'alipour-store' ), 'text' => __( 'پرداخت آنلاین از درگاه معتبر', 'alipour-store' ) ),
	);
}

/** Normalize the repeating items of banner_grid, brands and trust blocks. */
function alipour_normalize_home_items( $type, $items ) {
	$limits = alipour_home_item_limits();
	if ( ! isset( $limits[ $type ] ) || ! is_array( $items ) ) {
		return array();
	}
	$icons = alipour_home_icons();
	$out   = array();
	foreach ( array_slice( array_values( $items ), 0, $limits[ $type ] ) as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$icon = sanitize_key( is_scalar( $item['icon'] ?? null ) ? (string) $item['icon'] : '' );
		$clean = array(
			'image_id'        => absint( $item['image_id'] ?? 0 ),
			'image_mobile_id' => absint( $item['image_mobile_id'] ?? 0 ),
			'link'     => esc_url_raw( is_scalar( $item['link'] ?? null ) ? (string) $item['link'] : '', array( 'http', 'https' ) ),
			'title'    => sanitize_text_field( is_scalar( $item['title'] ?? null ) ? (string) $item['title'] : '' ),
			'text'     => sanitize_text_field( is_scalar( $item['text'] ?? null ) ? (string) $item['text'] : '' ),
			'icon'     => isset( $icons[ $icon ] ) ? $icon : 'shield',
		);
		// Empty slots in the admin form are dropped here.
		if ( in_array( $type, array( 'banner_grid', 'slider' ), true ) && ! $clean['image_id'] ) {
			continue;
		}
		if ( 'brands' === $type && ! $clean['image_id'] && '' === $clean['title'] ) {
			continue;
		}
		if ( 'trust' === $type && '' === $clean['title'] ) {
			continue;
		}
		$out[] = $clean;
	}
	return $out;
}

/** Product taxonomies that can be used safely as storefront filters. */
function alipour_home_product_taxonomies() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$taxonomies = get_object_taxonomies( 'product', 'objects' );
	$excluded   = array( 'product_type', 'product_visibility', 'product_shipping_class' );
	foreach ( $taxonomies as $name => $taxonomy ) {
		if ( in_array( $name, $excluded, true ) || empty( $taxonomy->public ) || empty( $taxonomy->show_ui ) ) {
			unset( $taxonomies[ $name ] );
		}
	}
	return $taxonomies;
}

/** Normalize condition groups: AND within each group and OR between groups. */
function alipour_normalize_home_product_groups( $groups ) {
	if ( ! is_array( $groups ) ) {
		return array();
	}
	$allowed = alipour_home_product_taxonomies();
	$out     = array();
	foreach ( array_slice( array_values( $groups ), 0, 4 ) as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}
		$conditions      = array();
		$group_conditions = is_array( $group['conditions'] ?? null ) ? array_values( $group['conditions'] ) : array();
		foreach ( array_slice( $group_conditions, 0, 4 ) as $condition ) {
			if ( ! is_array( $condition ) ) {
				continue;
			}
			$taxonomy = sanitize_key( is_scalar( $condition['taxonomy'] ?? null ) ? (string) $condition['taxonomy'] : '' );
			$term_id  = absint( $condition['term_id'] ?? 0 );
			if ( ! isset( $allowed[ $taxonomy ] ) || ! $term_id ) {
				continue;
			}
			$term = get_term( $term_id, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$conditions[] = array( 'taxonomy' => $taxonomy, 'term_id' => $term_id );
		}
		if ( $conditions ) {
			$out[] = array( 'conditions' => $conditions );
		}
	}
	return $out;
}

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
		if ( ! in_array( $type, array( 'hero', 'slider', 'banner_grid', 'categories', 'products', 'brands', 'trust' ), true ) ) {
			continue;
		}
		$block = array( 'type' => $type );
		foreach ( array( 'title', 'subtitle', 'badge', 'link_label' ) as $field ) {
			$block[ $field ] = sanitize_text_field( is_scalar( $row[ $field ] ?? null ) ? (string) $row[ $field ] : '' );
		}
		$block['link']     = esc_url_raw( is_scalar( $row['link'] ?? null ) ? (string) $row['link'] : '', array( 'http', 'https' ) );
		$block['image_id']        = absint( $row['image_id'] ?? 0 );
		$block['image_mobile_id'] = absint( $row['image_mobile_id'] ?? 0 );
		$block['layout']          = 'full' === ( $row['layout'] ?? '' ) ? 'full' : 'split';
		$columns                  = absint( $row['columns'] ?? 2 );
		$block['columns']         = in_array( $columns, array( 1, 2, 3, 4 ), true ) ? $columns : 2;
		$block['items']           = alipour_normalize_home_items( $type, $row['items'] ?? array() );
		$legacy_source = in_array( $row['source'] ?? '', array( 'sale', 'category', 'latest', 'bestselling', 'featured', 'all' ), true ) ? $row['source'] : 'latest';
		$block['selection_mode'] = in_array( $row['selection_mode'] ?? '', array( 'manual', 'automatic' ), true ) ? $row['selection_mode'] : 'automatic';
		$block['source']         = in_array( $legacy_source, array( 'sale', 'featured', 'all' ), true ) ? $legacy_source : 'all';
		$default_sort            = 'bestselling' === $legacy_source ? 'bestselling' : ( 'latest' === $legacy_source ? 'newest' : 'newest' );
		$block['sort']           = in_array( $row['sort'] ?? '', array( 'newest', 'bestselling', 'price_low', 'price_high', 'menu_order' ), true ) ? $row['sort'] : $default_sort;
		$raw_ids                 = is_array( $row['product_ids'] ?? null ) ? $row['product_ids'] : explode( ',', is_scalar( $row['product_ids'] ?? null ) ? (string) $row['product_ids'] : '' );
		$block['product_ids']    = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) ), 0, 24 );
		$block['filter_groups']  = alipour_normalize_home_product_groups( $row['filter_groups'] ?? array() );
		$legacy_category         = absint( $row['category'] ?? 0 );
		if ( 'category' === $legacy_source && $legacy_category ) {
			$legacy_term = get_term( $legacy_category, 'product_cat' );
			if ( $legacy_term && ! is_wp_error( $legacy_term ) ) {
				$block['filter_groups'][] = array( 'conditions' => array( array( 'taxonomy' => 'product_cat', 'term_id' => $legacy_category ) ) );
				$block['filter_groups']   = array_slice( $block['filter_groups'], 0, 4 );
			}
		}
		$shop_url        = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		$legacy_link     = esc_url_raw( is_scalar( $row['link'] ?? null ) ? (string) $row['link'] : '', array( 'http', 'https' ) );
		$default_mode    = $legacy_link && untrailingslashit( $legacy_link ) !== untrailingslashit( $shop_url ) ? 'custom' : 'automatic';
		$block['link_mode'] = in_array( $row['link_mode'] ?? '', array( 'custom', 'automatic' ), true ) ? $row['link_mode'] : $default_mode;
		$block['category']  = $legacy_category;
		$block['limit']     = max( 1, min( 12, absint( $row['limit'] ?? 8 ) ) );
		foreach ( array( 'placeholder', 'automatic', 'show_empty' ) as $flag ) {
			$block[ $flag ] = in_array( $row[ $flag ] ?? false, array( true, 1, '1' ), true );
		}
		// Slider settings. Legacy custom heights remain intact until a preset is saved.
		$block['width'] = 'full' === ( $row['width'] ?? '' ) ? 'full' : 'container';
		$presets         = array( 'wide' => array( 400, 260 ), 'standard' => array( 340, 220 ), 'compact' => array( 280, 180 ) );
		$height_desktop  = max( 160, min( 900, absint( $row['height_desktop'] ?? 0 ) ? absint( $row['height_desktop'] ) : 400 ) );
		$height_mobile   = max( 120, min( 700, absint( $row['height_mobile'] ?? 0 ) ? absint( $row['height_mobile'] ) : 260 ) );
		$requested_preset = is_string( $row['size_preset'] ?? null ) ? $row['size_preset'] : '';
		$preset           = in_array( $requested_preset, array_keys( $presets ), true ) ? $requested_preset : ( $height_desktop >= 380 ? 'wide' : ( $height_desktop >= 310 ? 'standard' : 'compact' ) );
		if ( isset( $presets[ $requested_preset ] ) ) {
			$height_desktop = $presets[ $preset ][0];
			$height_mobile  = $presets[ $preset ][1];
		}
		$block['size_preset']   = $preset;
		$block['height_desktop'] = $height_desktop;
		$block['height_mobile']  = $height_mobile;
		$block['interval']       = in_array( absint( $row['interval'] ?? 0 ), array( 5, 7, 10 ), true ) ? absint( $row['interval'] ) : 5;
		foreach ( array( 'autoplay', 'arrows', 'dots' ) as $flag ) {
			$default         = 'autoplay' !== $flag;
			$block[ $flag ] = array_key_exists( $flag, $row ) ? in_array( $row[ $flag ], array( true, 1, '1' ), true ) : $default;
		}
		$ids               = is_array( $row['categories'] ?? null ) ? $row['categories'] : explode( ',', is_scalar( $row['categories'] ?? null ) ? (string) $row['categories'] : '' );
		$block['categories'] = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 24 );
		$blocks[] = $block;
	}
	return $blocks;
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
			array( 'type' => 'products', 'title' => __( 'خوش قیمت ویژه', 'alipour-store' ), 'source' => 'sale', 'limit' => 8, 'link_mode' => 'automatic', 'link' => $shop_url, 'link_label' => __( 'مشاهده لیست تخفیف‌ها', 'alipour-store' ) ),
			array( 'type' => 'products', 'title' => __( 'جدیدترین محصولات', 'alipour-store' ), 'source' => 'latest', 'limit' => 8, 'link_mode' => 'automatic', 'link' => $shop_url, 'link_label' => __( 'مشاهده جدیدترین‌ها', 'alipour-store' ), 'show_empty' => true ),
			array( 'type' => 'trust', 'items' => alipour_home_trust_defaults() ),
		)
	);
}

/** An explicitly saved empty configuration remains empty. */
function alipour_get_builtin_home_blocks() {
	$rows = get_option( 'alipour_home_blocks', false );
	return false === $rows ? alipour_default_home_blocks() : alipour_normalize_home_blocks( $rows );
}

function alipour_get_home_blocks() {
	$source = get_option( 'alipour_home_config_source', 'acf' );
	if ( 'builtin' === $source ) {
		return alipour_get_builtin_home_blocks();
	}
	// ACF remains the default when its options have actually been saved.
	if ( function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'flexible_content' ) && function_exists( 'acf_get_field' ) && function_exists( 'get_field' ) && acf_get_field( 'field_alipour_home_blocks' ) && false !== get_option( 'options_home_blocks', false ) ) {
		return alipour_normalize_home_blocks( get_field( 'home_blocks', 'option' ) );
	}
	return alipour_get_builtin_home_blocks();
}

/** Keep the ACF options page active when its own home blocks are saved. */
function alipour_home_select_acf_source( $post_id ) {
	if ( in_array( (string) $post_id, array( 'options', 'option' ), true ) ) {
		update_option( 'alipour_home_config_source', 'acf', false );
	}
}
add_action( 'acf/save_post', 'alipour_home_select_acf_source', 30 );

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
	if ( in_array( $taxonomy, get_object_taxonomies( 'product' ), true ) ) {
		alipour_home_invalidate();
	}
}
add_action( 'set_object_terms', 'alipour_home_terms_changed', 10, 4 );

/** Build the WooCommerce tax query for product-rail filter groups. */
function alipour_home_product_tax_query( $block ) {
	$groups = array();
	foreach ( $block['filter_groups'] ?? array() as $group ) {
		$clauses = array();
		foreach ( $group['conditions'] ?? array() as $condition ) {
			$taxonomy = sanitize_key( $condition['taxonomy'] ?? '' );
			$term_id  = absint( $condition['term_id'] ?? 0 );
			if ( '' === $taxonomy || ! $term_id ) {
				continue;
			}
			$clauses[] = array(
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => array( $term_id ),
				'operator'         => 'IN',
				'include_children' => true,
			);
		}
		if ( $clauses ) {
			$groups[] = count( $clauses ) > 1 ? array_merge( array( 'relation' => 'AND' ), $clauses ) : $clauses[0];
		}
	}
	if ( ! $groups ) {
		return array();
	}
	// Always wrap in an outer AND list so single clauses are never ignored by WP_Tax_Query
	// and OR groups stay isolated from WooCommerce's product_visibility clauses.
	$combined = count( $groups ) > 1 ? array_merge( array( 'relation' => 'OR' ), $groups ) : $groups[0];
	return array(
		'relation' => 'AND',
		$combined,
	);
}

/** Build shared query args for a home rail and its full-list destination. */
function alipour_home_product_query_args( $block, $limit = null ) {
	if ( 'manual' === ( $block['selection_mode'] ?? 'automatic' ) ) {
		$maximum = null === $limit || (int) $limit < 0 ? 24 : max( 1, min( 24, absint( $limit ) ) );
		$ids     = array_slice( array_map( 'absint', $block['product_ids'] ?? array() ), 0, $maximum );
		return $ids ? array( 'status' => 'publish', 'include' => $ids, 'limit' => count( $ids ), 'return' => 'ids', 'orderby' => 'include' ) : array();
	}
	$sorts = array(
		'newest'      => array( 'date', 'DESC' ),
		'bestselling' => array( 'total_sales', 'DESC' ),
		'price_low'   => array( 'price', 'ASC' ),
		'price_high'  => array( 'price', 'DESC' ),
		'menu_order'  => array( 'menu_order', 'ASC' ),
	);
	$sort  = $sorts[ $block['sort'] ?? 'newest' ] ?? $sorts['newest'];
	$args  = array(
		'status'  => 'publish',
		'limit'   => null === $limit ? absint( $block['limit'] ) : (int) $limit,
		'return'  => 'ids',
		'orderby' => $sort[0],
		'order'   => $sort[1],
	);
	if ( 'sale' === ( $block['source'] ?? 'all' ) ) {
		$ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
		if ( ! $ids ) {
			return array();
		}
		$args['include'] = $ids;
	} elseif ( 'featured' === ( $block['source'] ?? '' ) ) {
		$ids = function_exists( 'wc_get_featured_product_ids' ) ? wc_get_featured_product_ids() : array();
		if ( ! $ids ) {
			return array();
		}
		$args['include'] = $ids;
	}
	$tax_query = alipour_home_product_tax_query( $block );
	if ( $tax_query ) {
		$args['tax_query'] = $tax_query;
	}
	return $args;
}

/** Resolve the button destination for a product rail. */
function alipour_home_products_link( $block ) {
	if ( 'custom' === ( $block['link_mode'] ?? 'automatic' ) ) {
		return $block['link'] ?? '';
	}
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
	if ( ! $shop_url ) {
		return '';
	}
	if ( 'manual' === ( $block['selection_mode'] ?? 'automatic' ) ) {
		$ids = array_slice( array_map( 'absint', $block['product_ids'] ?? array() ), 0, 24 );
		return $ids ? add_query_arg( array( 'alipour_products' => 'manual', 'alipour_ids' => implode( ',', $ids ) ), $shop_url ) : '';
	}
	$payload = array(
		'source'        => $block['source'] ?? 'all',
		'sort'          => $block['sort'] ?? 'newest',
		'filter_groups' => $block['filter_groups'] ?? array(),
	);
	return add_query_arg( array( 'alipour_products' => 'rail', 'alipour_rules' => wp_json_encode( $payload ) ), $shop_url );
}

/** Make automatic rail destinations usable as full shop archives. */
function alipour_home_product_query_vars( $vars ) {
	$vars[] = 'alipour_products';
	$vars[] = 'alipour_rules';
	$vars[] = 'alipour_ids';
	return $vars;
}
add_filter( 'query_vars', 'alipour_home_product_query_vars' );

function alipour_home_filter_product_archive( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! function_exists( 'is_shop' ) || ! is_shop() ) {
		return;
	}
	$route = sanitize_key( get_query_var( 'alipour_products' ) );
	$block = null;
	if ( 'rail' === $route ) {
		$rules = json_decode( (string) get_query_var( 'alipour_rules' ), true );
		if ( ! is_array( $rules ) ) {
			return;
		}
		$rows  = alipour_normalize_home_blocks( array( array_merge( array( 'type' => 'products', 'selection_mode' => 'automatic', 'limit' => 12 ), $rules ) ) );
		$block = $rows[0] ?? null;
	} elseif ( 'manual' === $route ) {
		$ids   = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) get_query_var( 'alipour_ids' ) ) ) ) ) ), 0, 24 );
		$block = array( 'selection_mode' => 'manual', 'product_ids' => $ids, 'limit' => count( $ids ) );
	} elseif ( in_array( $route, array( 'sale', 'latest', 'bestselling', 'featured' ), true ) ) {
		$block = alipour_normalize_home_blocks( array( array( 'type' => 'products', 'source' => 'bestselling' === $route || 'latest' === $route ? 'all' : $route, 'sort' => 'bestselling' === $route ? 'bestselling' : ( 'latest' === $route ? 'newest' : 'newest' ), 'limit' => 12 ) ) )[0] ?? null;
	}
	if ( ! $block ) {
		return;
	}
	$args = alipour_home_product_query_args( $block, -1 );
	if ( ! $args ) {
		$query->set( 'post__in', array( 0 ) );
		return;
	}
	if ( isset( $args['include'] ) ) {
		$query->set( 'post__in', $args['include'] ? array_map( 'absint', $args['include'] ) : array( 0 ) );
		$query->set( 'orderby', 'include' === ( $args['orderby'] ?? '' ) ? 'post__in' : 'date' );
	}
	if ( ! empty( $args['tax_query'] ) ) {
		$current_tax_query = $query->get( 'tax_query' );
		$query->set( 'tax_query', $current_tax_query ? array( 'relation' => 'AND', $current_tax_query, $args['tax_query'] ) : $args['tax_query'] );
	}
	$orderby = $args['orderby'] ?? 'date';
	if ( 'total_sales' === $orderby ) {
		$query->set( 'meta_key', 'total_sales' );
		$query->set( 'orderby', 'meta_value_num' );
	} elseif ( 'price' === $orderby ) {
		$query->set( 'meta_key', '_price' );
		$query->set( 'orderby', 'meta_value_num' );
	} elseif ( 'include' !== $orderby ) {
		$query->set( 'orderby', $orderby );
	}
	$query->set( 'order', $args['order'] ?? 'DESC' );
}
add_action( 'woocommerce_product_query', 'alipour_home_filter_product_archive', 30 );

function alipour_home_products_archive_title( $title ) {
	if ( ! function_exists( 'is_shop' ) || ! is_shop() ) {
		return $title;
	}
	$source = sanitize_key( get_query_var( 'alipour_products' ) );
	if ( 'manual' === $source ) {
		return __( 'محصولات منتخب این بخش', 'alipour-store' );
	}
	if ( 'rail' === $source ) {
		$rules = json_decode( (string) get_query_var( 'alipour_rules' ), true );
		if ( is_array( $rules ) ) {
			if ( 'sale' === ( $rules['source'] ?? '' ) ) {
				return __( 'محصولات تخفیف‌دار', 'alipour-store' );
			}
			$sort_titles = array( 'newest' => 'جدیدترین محصولات', 'bestselling' => 'پرفروش‌ترین محصولات' );
			$sort        = sanitize_key( $rules['sort'] ?? '' );
			return isset( $sort_titles[ $sort ] ) ? __( $sort_titles[ $sort ], 'alipour-store' ) : __( 'محصولات منتخب', 'alipour-store' );
		}
	}
	$labels = array( 'sale' => __( 'محصولات تخفیف‌دار', 'alipour-store' ), 'latest' => __( 'جدیدترین محصولات', 'alipour-store' ), 'bestselling' => __( 'پرفروش‌ترین محصولات', 'alipour-store' ), 'featured' => __( 'محصولات منتخب', 'alipour-store' ) );
	return $labels[ $source ] ?? $title;
}
add_filter( 'woocommerce_page_title', 'alipour_home_products_archive_title' );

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
	$args = alipour_home_product_query_args( $block );
	if ( ! $args ) {
		return array();
	}
	$ids = wc_get_products( $args );
	$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();
	if ( $cacheable ) {
		set_transient( $key, $ids, 5 * MINUTE_IN_SECONDS );
	}
	return $ids;
}
