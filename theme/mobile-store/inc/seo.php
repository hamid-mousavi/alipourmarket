<?php
/**
 * Technical SEO fallbacks (used only when no SEO plugin is active).
 *
 * Outputs robots meta states, canonical links, meta descriptions and
 * JSON-LD (Organization, WebSite + SearchAction, BreadcrumbList, Product).
 * Everything here is suppressed while an SEO plugin (Yoast, Rank Math,
 * AIOSEO, SEOPress, The SEO Framework, Slim SEO) owns the head, so no
 * duplicate tags or schema are ever produced (D-19).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a known SEO plugin is managing the document head.
 *
 * @return bool
 */
function mobile_store_has_seo_plugin() {
	$active = defined( 'WPSEO_VERSION' )               // Yoast SEO.
		|| defined( 'RANK_MATH_VERSION' )              // Rank Math.
		|| defined( 'AIOSEO_VERSION' )                 // All in One SEO.
		|| defined( 'WPSP_VERSION' )                   // SEOPress.
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )      // The SEO Framework.
		|| defined( 'SLIM_SEO_VERSION' );              // Slim SEO.

	/**
	 * Lets integrations declare additional SEO plugins.
	 *
	 * @param bool $active Whether an SEO plugin is active.
	 */
	return (bool) apply_filters( 'mobile_store_has_seo_plugin', $active );
}

/**
 * Whether the current request is one of our filtered shop URLs.
 *
 * @return bool
 */
function mobile_store_is_filtered_url() {
	return function_exists( 'mobile_store_has_active_filters' ) && mobile_store_has_active_filters();
}

/**
 * Robots meta: noindex for search results, filtered shop URLs and
 * cart/checkout/account. Merges into the single core `wp_robots` tag,
 * so it can never duplicate a robots meta element.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function mobile_store_wp_robots( $robots ) {
	if ( is_search() || mobile_store_is_filtered_url() ) {
		$robots['noindex'] = true;
	}

	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$robots['noindex'] = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'mobile_store_wp_robots' );

/**
 * Canonical link for product archives (the shop page itself gets the core
 * canonical; taxonomies have none). Only without an SEO plugin.
 *
 * @return void
 */
function mobile_store_seo_canonical() {
	if ( mobile_store_has_seo_plugin() || mobile_store_is_filtered_url() ) {
		return;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		echo '<link rel="canonical" href="' . esc_url( get_term_link( get_queried_object() ) ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'mobile_store_seo_canonical', 2 );

/**
 * Meta description fallback for singular pages, term archives and home.
 *
 * @return string|null
 */
function mobile_store_seo_description() {
	$description = '';

	if ( is_front_page() ) {
		$description = get_bloginfo( 'description', 'display' );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$description = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 26, '…' );
		}
	} elseif ( ( is_tax() || is_category() || is_tag() ) && get_queried_object() instanceof WP_Term ) {
		$term        = get_queried_object();
		$description = wp_trim_words( wp_strip_all_tags( $term->description ), 26, '…' );
	}

	$description = trim( preg_replace( '/\s+/u', ' ', (string) $description ) );

	return '' !== $description ? $description : null;
}

/**
 * Print meta description (only without an SEO plugin).
 *
 * @return void
 */
function mobile_store_seo_head_description() {
	if ( mobile_store_has_seo_plugin() ) {
		return;
	}

	$description = mobile_store_seo_description();
	if ( null !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'mobile_store_seo_head_description', 2 );

/**
 * Breadcrumb items for JSON-LD: WooCommerce trail on shop pages, a simple
 * Home > current trail elsewhere.
 *
 * @return array<int,array<string,string>> Items with name + url keys.
 */
function mobile_store_seo_breadcrumb_items() {
	$items = array();

	$is_woo = function_exists( 'is_shop' )
		&& ( is_product() || is_shop() || is_product_taxonomy() || is_cart() || is_checkout() || is_account_page() );

	if ( $is_woo && function_exists( 'wc_get_breadcrumb' ) ) {
		foreach ( (array) wc_get_breadcrumb() as $crumb ) {
			if ( ! is_array( $crumb ) || ! isset( $crumb[0] ) ) {
				continue;
			}
			$items[] = array(
				'name' => wp_strip_all_tags( (string) $crumb[0] ),
				'url'  => ! empty( $crumb[1] ) ? esc_url_raw( $crumb[1] ) : '',
			);
		}
	}

	if ( empty( $items ) ) {
		$items[] = array(
			'name' => get_bloginfo( 'name' ),
			'url'  => home_url( '/' ),
		);

		if ( is_singular() ) {
			$items[] = array(
				'name' => wp_strip_all_tags( get_the_title() ),
				'url'  => '',
			);
		} elseif ( ( is_tax() || is_category() || is_tag() ) && get_queried_object() instanceof WP_Term ) {
			$items[] = array(
				'name' => wp_strip_all_tags( get_queried_object()->name ),
				'url'  => '',
			);
		} elseif ( is_search() ) {
			$items[] = array(
				'name' => sprintf(
					/* translators: %s: search query. */
					__( 'نتایج جست‌وجو: %s', 'mobile-store' ),
					get_search_query()
				),
				'url'  => '',
			);
		} elseif ( is_post_type_archive() || is_archive() ) {
			$items[] = array(
				'name' => wp_strip_all_tags( wp_get_document_title() ),
				'url'  => '',
			);
		}
	}

	return $items;
}

/**
 * JSON-LD data graph for the current request.
 *
 * @return array
 */
function mobile_store_seo_graph() {
	$graph   = array();
	$home    = home_url( '/' );
	$site    = get_bloginfo( 'name' );
	$logo    = get_theme_file_uri( 'assets/img/placeholder.svg' );

	$graph[] = array(
		'@type' => 'WebSite',
		'@id'   => $home . '#website',
		'name'  => $site,
		'url'   => $home,
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => home_url( '/?s={search_term_string}&post_type=product' ),
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	$graph[] = array(
		'@type' => 'Organization',
		'@id'   => $home . '#organization',
		'name'  => $site,
		'url'   => $home,
		'logo'  => $logo,
	);

	if ( ! is_front_page() ) {
		$crumbs = array();
		foreach ( mobile_store_seo_breadcrumb_items() as $index => $crumb ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => $crumb['name'],
			);
			if ( '' !== $crumb['url'] ) {
				$item['item'] = $crumb['url'];
			}
			$crumbs[] = $item;
		}
		if ( count( $crumbs ) > 1 ) {
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $crumbs,
			);
		}
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product instanceof WC_Product ) {
			$offer = array(
				'@type'         => 'Offer',
				'url'           => get_permalink(),
				'priceCurrency' => get_woocommerce_currency(),
				'price'         => (string) $product->get_price(),
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
				'itemCondition' => 'https://schema.org/NewCondition',
			);

			$schema_product = array(
				'@type'    => 'Product',
				'@id'      => get_permalink() . '#product',
				'name'     => wp_strip_all_tags( get_the_title() ),
				'image'    => wp_get_attachment_image_url( (int) get_post_thumbnail_id(), 'woocommerce_single' ) ?: $logo,
				'sku'      => $product->get_sku() ?: (string) $product->get_id(),
				'offers'   => $offer,
			);

			$brand_terms = get_the_terms( get_the_ID(), 'product_brand' );
			if ( ! empty( $brand_terms ) && ! is_wp_error( $brand_terms ) ) {
				$schema_product['brand'] = array(
					'@type' => 'Brand',
					'name'  => wp_strip_all_tags( $brand_terms[0]->name ),
				);
			} else {
				$schema_product['brand'] = array(
					'@type' => 'Brand',
					'name'  => $site,
				);
			}

			$description = mobile_store_seo_description();
			if ( null !== $description ) {
				$schema_product['description'] = $description;
			}

			if ( $product->get_rating_count() > 0 ) {
				$schema_product['aggregateRating'] = array(
					'@type'       => 'AggregateRating',
					'ratingValue' => (string) round( (float) $product->get_average_rating(), 1 ),
					'reviewCount' => (string) $product->get_rating_count(),
				);
			}

			$graph[] = $schema_product;
		}
	}

	return $graph;
}

/**
 * Print the JSON-LD graph (only without an SEO plugin).
 *
 * @return void
 */
function mobile_store_seo_jsonld() {
	if ( mobile_store_has_seo_plugin() ) {
		return;
	}

	$graph = mobile_store_seo_graph();
	if ( empty( $graph ) ) {
		return;
	}

	echo '<script type="application/ld+json">'
		. wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP )
		. '</script>' . "\n";
}
add_action( 'wp_head', 'mobile_store_seo_jsonld', 3 );
