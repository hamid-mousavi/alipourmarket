<?php
/**
 * Conservative indexing and structured-data compatibility.
 *
 * WordPress, WooCommerce and the active SEO plugin remain the owners of their
 * metadata and schema. This module does not manufacture product information.
 *
 * @package Alipour_Store
 */

defined( 'ABSPATH' ) || exit;

/**
 * Identify search, private shop flows and WooCommerce filtered archives.
 *
 * Ordinary pagination and unrelated query parameters remain indexable. Only
 * WooCommerce's known filter and sorting parameters affect product archives.
 *
 * @return bool
 */
function alipour_seo_should_noindex() {
	if ( is_search() ) {
		return true;
	}

	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return true;
	}

	if ( function_exists( 'alipour_is_quick_buy_page' ) && alipour_is_quick_buy_page() ) {
		// Filtered quick-buy views are alternate listings, not separate search landing pages.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request keys; not used as output or to modify data.
		foreach ( array_keys( $_GET ) as $key ) {
			$key = sanitize_key( $key );
			if ( in_array( $key, array( 'quick_buy_cat', 'orderby', 'min_price', 'max_price', 'rating_filter' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
				return true;
			}
		}
	}

	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return false;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request keys; not used as output or to modify data.
	foreach ( array_keys( $_GET ) as $key ) {
		$key = sanitize_key( $key );
		if ( in_array( $key, array( 'orderby', 'min_price', 'max_price', 'rating_filter', 'alipour_products' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Apply the policy to WordPress's existing robots tag.
 *
 * @param array $robots WordPress robots directives.
 * @return array
 */
function alipour_seo_wp_robots( $robots ) {
	if ( alipour_seo_should_noindex() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
	}
	return $robots;
}
add_filter( 'wp_robots', 'alipour_seo_wp_robots', 20 );

/**
 * Apply the policy to Yoast's existing robots directives.
 *
 * @param array $robots Yoast robots directives.
 * @return array
 */
function alipour_seo_yoast_robots( $robots ) {
	if ( alipour_seo_should_noindex() ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
}
add_filter( 'wpseo_robots_array', 'alipour_seo_yoast_robots', 100 );

/**
 * Apply the policy to Rank Math's existing robots directives.
 *
 * @param array $robots Rank Math robots directives.
 * @return array
 */
function alipour_seo_rank_math_robots( $robots ) {
	if ( alipour_seo_should_noindex() ) {
		$robots['index'] = 'noindex';
	}
	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'alipour_seo_rank_math_robots', 100 );

/**
 * Retrieve the currently configured private WooCommerce page IDs.
 *
 * Use WooCommerce's settings rather than hard-coded slugs: the merchant can
 * change any of these pages. An unset page ID is -1 and must not be excluded.
 *
 * @return int[]
 */
function alipour_seo_private_page_ids() {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return array();
	}

	$ids = array();
	foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
		$id = (int) wc_get_page_id( $page );
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Extend an SEO plugin's existing sitemap exclusions, never replace them.
 *
 * This concerns the base pages only: WooCommerce endpoints share those pages
 * and are not independent posts. No option or post metadata is changed.
 *
 * @param array $ids Previously excluded post IDs.
 * @return int[]
 */
function alipour_seo_exclude_private_page_ids( $ids ) {
	return array_values( array_unique( array_merge( wp_parse_id_list( $ids ), alipour_seo_private_page_ids() ) ) );
}
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', 'alipour_seo_exclude_private_page_ids' );
add_filter( 'rank_math/sitemap/posts_to_exclude', 'alipour_seo_exclude_private_page_ids' );

/**
 * Apply the same exclusions when WordPress core owns the sitemap.
 *
 * WP_Query ignores post__not_in when post__in is set. If an earlier filter
 * supplied an allowlist, remove private/excluded IDs from that list too. The
 * sentinel zero avoids turning an emptied allowlist into an unrestricted query.
 *
 * @param array  $args      Core sitemap query arguments.
 * @param string $post_type Sitemap post type.
 * @return array
 */
function alipour_seo_core_sitemap_query( $args, $post_type ) {
	if ( 'page' !== $post_type || ! alipour_seo_private_page_ids() ) {
		return $args;
	}

	$excluded             = alipour_seo_exclude_private_page_ids( $args['post__not_in'] ?? array() );
	$args['post__not_in'] = $excluded;
	if ( ! empty( $args['post__in'] ) ) {
		$included          = array_values( array_diff( wp_parse_id_list( $args['post__in'] ), $excluded ) );
		$args['post__in'] = $included ? $included : array( 0 );
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'alipour_seo_core_sitemap_query', 20, 2 );

/**
 * Build a canonical for an archive page without stripping unknown parameters.
 *
 * WordPress builds the path and pagination, including plain permalinks and
 * installs in a subdirectory. Only documented tracking and transient cart
 * action keys are removed; other query arguments are retained rather than
 * guessed away.
 *
 * @return string
 */
function alipour_seo_archive_canonical_url() {
	$page = max( 1, (int) get_query_var( 'paged' ) );
	$url  = get_pagenum_link( $page, false );

	return remove_query_arg(
		array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'gclid', 'dclid', 'fbclid', 'msclkid', 'gbraid', 'wbraid', '_ga', '_gl', 'add-to-cart', 'quantity', 'remove_item', 'undo_item', '_wpnonce', 'wc-ajax' ),
		$url
	);
}

/**
 * Add a fallback for non-singular archives only when core owns canonical output.
 *
 * Yoast and Rank Math remove core's rel_canonical hook and own this decision,
 * including whether to omit a canonical on noindex pages. Do not replace it.
 *
 * @return void
 */
function alipour_seo_archive_canonical() {
	if ( ! has_action( 'wp_head', 'rel_canonical' ) || is_singular() || is_search() || is_404() || is_feed() || is_preview() ) {
		return;
	}

	$is_shop = function_exists( 'is_shop' ) && is_shop();
	if ( ! ( is_home() || is_front_page() || is_archive() || $is_shop ) ) {
		return;
	}

	$url = alipour_seo_archive_canonical_url();
	if ( $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'alipour_seo_archive_canonical', 11 );

/**
 * Correct core's shop canonical when its archive is also a singular page query.
 *
 * Core otherwise uses the bare page permalink for every shop page and drops all
 * query arguments. Leave an explicitly customised core canonical unchanged and
 * limit the correction to core's own head output; SEO plugins keep control.
 *
 * @param string  $url  Core canonical URL.
 * @param WP_Post $post Queried post.
 * @return string
 */
function alipour_seo_singular_shop_canonical( $url, $post ) {
	if ( doing_action( 'wp_head' ) && has_action( 'wp_head', 'rel_canonical' ) && function_exists( 'is_shop' ) && is_shop() && $post->ID === get_queried_object_id() && $url === get_permalink( $post ) ) {
		return alipour_seo_archive_canonical_url();
	}
	return $url;
}
add_filter( 'get_canonical_url', 'alipour_seo_singular_shop_canonical', 20, 2 );

/**
 * Preserve an editor's explicit Yoast canonical on the WooCommerce shop page.
 *
 * Yoast 28.7's WooCommerce integration replaces that setting with the shop's
 * default paginated permalink. Restore it only if the current value still
 * equals that default; a different filter value, an absent value, noindex, and
 * settings for other objects remain under Yoast/extension control.
 *
 * @param string|bool $canonical    Canonical after Yoast's shop integration.
 * @param object      $presentation Yoast's current front-end presentation.
 * @return string|bool
 */
function alipour_seo_yoast_shop_editor_canonical( $canonical, $presentation ) {
	if ( ! doing_action( 'wp_head' ) || ! doing_action( 'wpseo_head' ) || ! function_exists( 'is_shop' ) || ! is_shop() || ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'YoastSEO' ) || ! is_string( $canonical ) || '' === $canonical || ! is_object( $presentation ) || ! isset( $presentation->model, $presentation->permalink, $presentation->canonical ) || ! is_object( $presentation->model ) ) {
		return $canonical;
	}

	$model   = $presentation->model;
	$shop_id = (int) wc_get_page_id( 'shop' );
	if ( $shop_id < 1 || 'post' !== $model->object_type || 'page' !== $model->object_sub_type || (int) $model->object_id !== $shop_id || empty( $model->canonical ) || ! is_string( $presentation->canonical ) || '' === $presentation->canonical ) {
		return $canonical;
	}

	$yoast = YoastSEO();
	if ( ! is_object( $yoast ) || ! isset( $yoast->helpers->pagination ) ) {
		return $canonical;
	}
	$pagination = $yoast->helpers->pagination;
	if ( ! is_object( $pagination ) || ! method_exists( $pagination, 'get_current_archive_page_number' ) || ! method_exists( $pagination, 'get_paginated_url' ) ) {
		return $canonical;
	}

	$page    = (int) $pagination->get_current_archive_page_number();
	$default = $page > 1 ? $pagination->get_paginated_url( $presentation->permalink, $page ) : $presentation->permalink;
	return $canonical === $default ? $presentation->canonical : $canonical;
}
add_filter( 'wpseo_canonical', 'alipour_seo_yoast_shop_editor_canonical', 11, 2 );

/**
 * Retain the Yoast presentation used by the actual front-end head output.
 *
 * Its schema is lazy-loaded and finalised by Yoast before the WooCommerce
 * footer runs. Calling this without an argument retrieves the saved object.
 *
 * @param object|null $presentation Yoast presentation, or null to retrieve it.
 * @return object|null
 */
function alipour_seo_yoast_presentation( $presentation = null ) {
	static $current = null;

	if ( null !== $presentation ) {
		if ( doing_action( 'wp_head' ) && doing_action( 'wpseo_head' ) ) {
			$current = $presentation;
		}
		return $presentation;
	}
	return $current;
}
add_filter( 'wpseo_frontend_presentation', 'alipour_seo_yoast_presentation', PHP_INT_MAX );

/**
 * Remember the validated Rank Math graph that is about to be output in head.
 *
 * @param array|null $graph Graph, or null to retrieve it.
 * @return array
 */
function alipour_seo_rank_math_graph( $graph = null ) {
	static $current = array();

	if ( null !== $graph ) {
		if ( doing_action( 'wp_head' ) && doing_action( 'rank_math/head' ) && is_array( $graph ) ) {
			$current = $graph;
		}
		return $graph;
	}
	return $current;
}
add_filter( 'rank_math/schema/validated_data', 'alipour_seo_rank_math_graph', PHP_INT_MAX );

/**
 * Avoid duplicate WooCommerce BreadcrumbList/WebSite when an SEO plugin emitted
 * those graph pieces. Keep Product, reviews, unrelated types and email data.
 *
 * @param array $types WooCommerce structured data types.
 * @return array
 */
function alipour_seo_unique_woocommerce_schema_types( $types ) {
	if ( ! doing_action( 'wp_footer' ) || doing_action( 'woocommerce_email_order_details' ) ) {
		return $types;
	}

	$pieces       = alipour_seo_rank_math_graph();
	$presentation = alipour_seo_yoast_presentation();
	if ( did_action( 'wpseo_json_ld' ) && is_object( $presentation ) && isset( $presentation->schema ) ) {
		$yoast_schema = $presentation->schema;
		if ( is_array( $yoast_schema ) && ! empty( $yoast_schema['@graph'] ) && is_array( $yoast_schema['@graph'] ) ) {
			$pieces = array_merge( $pieces, $yoast_schema['@graph'] );
		}
	}

	$duplicates = array();
	foreach ( $pieces as $piece ) {
		if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
			continue;
		}
		$piece_types = (array) $piece['@type'];
		if ( in_array( 'BreadcrumbList', $piece_types, true ) ) {
			$duplicates[] = 'breadcrumblist';
		}
		if ( in_array( 'WebSite', $piece_types, true ) ) {
			$duplicates[] = 'website';
		}
	}

	return array_diff( $types, $duplicates );
}
add_filter( 'woocommerce_structured_data_type_for_page', 'alipour_seo_unique_woocommerce_schema_types', 20 );

/**
 * Preserve the real WooCommerce breadcrumb when Rank Math removes the entire
 * WooCommerce footer output in order to own Product schema.
 *
 * Only restore the one breadcrumb already generated by WooCommerce, and only
 * when Rank Math emitted Product but no BreadcrumbList. If WooCommerce still
 * owns its footer output, the normal type filter above handles deduplication.
 * No Product, Review, Order or email output is re-added here.
 *
 * @return void
 */
function alipour_seo_rank_product_breadcrumb_fallback() {
	if ( ! function_exists( 'WC' ) || ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_esc_json' ) ) {
		return;
	}

	$woo = WC();
	if ( ! is_object( $woo ) || empty( $woo->structured_data ) || ! is_object( $woo->structured_data ) || ! method_exists( $woo->structured_data, 'get_data' ) || ! method_exists( $woo->structured_data, 'get_structured_data' ) || false !== has_action( 'wp_footer', array( $woo->structured_data, 'output_structured_data' ) ) ) {
		return;
	}

	$has_product    = false;
	$has_breadcrumb = false;
	foreach ( alipour_seo_rank_math_graph() as $piece ) {
		if ( ! is_array( $piece ) || empty( $piece['@type'] ) ) {
			continue;
		}
		$types          = (array) $piece['@type'];
		$has_product    = $has_product || in_array( 'Product', $types, true ) || in_array( 'ProductGroup', $types, true );
		$has_breadcrumb = $has_breadcrumb || in_array( 'BreadcrumbList', $types, true );
	}
	if ( ! $has_product || $has_breadcrumb ) {
		return;
	}

	// WooCommerce's type selector is protected. Since Rank removed its footer
	// callback entirely, apply the same product-page filter before the fallback
	// so an extension can still intentionally disable Woo breadcrumbs. These
	// are WooCommerce's default product-page types (including empty slots).
	$allowed_types = apply_filters(
		'woocommerce_structured_data_type_for_page',
		array( 'product', '', '', 'review', 'breadcrumblist', 'order' )
	);
	if ( ! is_array( $allowed_types ) || ! in_array( 'breadcrumblist', $allowed_types, true ) ) {
		return;
	}

	$breadcrumbs = array_filter(
		$woo->structured_data->get_data(),
		static function ( $piece ) {
			return is_array( $piece ) && ! empty( $piece['@type'] ) && in_array( 'BreadcrumbList', (array) $piece['@type'], true );
		}
	);
	if ( 1 !== count( $breadcrumbs ) ) {
		return;
	}

	$data = $woo->structured_data->get_structured_data( array( 'breadcrumblist' ) );
	$json = $data ? wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) : false;
	if ( $json ) {
		echo '<script type="application/ld+json">' . wc_esc_json( $json, true ) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Same JSON escaping as WooCommerce.
	}
}
add_action( 'wp_footer', 'alipour_seo_rank_product_breadcrumb_fallback', 11 );
