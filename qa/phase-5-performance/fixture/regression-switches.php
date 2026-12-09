<?php
/**
 * Request-only switches for phase 5 browser regressions.
 * NEVER install on a real, shared, or public site. The companion fixtures
 * mutate options and products. Both explicit QA flags are required.
 */
defined( 'ABSPATH' ) || exit;
if ( ! defined( 'ALIPOUR_PERFORMANCE_QA' ) || true !== ALIPOUR_PERFORMANCE_QA || ! defined( 'ALIPOUR_SEO_QA' ) || true !== ALIPOUR_SEO_QA ) {
	return;
}

// Some WooCommerce setup tasks can enable its coming-soon screen later. The
// browser regressions need a visible disposable store, not that setup screen.
add_filter( 'pre_option_woocommerce_coming_soon', static function () { return 'no'; } );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only switches in a disposable fixture only.
if ( isset( $_GET['qa_gallery_more'] ) ) {
	add_filter(
		'woocommerce_product_get_gallery_image_ids',
		static function ( $ids, $product ) {
			if ( 'qa-simple-01' !== $product->get_sku() ) {
				return $ids;
			}
			$state = get_option( 'alipour_performance_qa_setup' );
			return is_array( $state ) && count( $state['heroes'] ?? array() ) === 2 ? $state['heroes'] : $ids;
		},
		10,
		2
	);
}
if ( isset( $_GET['qa_gallery_placeholder'] ) ) {
	add_filter(
		'woocommerce_product_get_image_id',
		static function ( $id, $product ) {
			return 'qa-simple-01' === $product->get_sku() ? 0 : $id;
		},
		10,
		2
	);
}
if ( isset( $_GET['qa_variation_gallery'] ) ) {
	add_filter(
		'woocommerce_product_variation_get_gallery_image_ids',
		static function ( $ids, $variation ) {
			if ( $variation->get_parent_id() !== wc_get_product_id_by_sku( 'qa-variable' ) || 'Red' !== ( $variation->get_attributes()['color'] ?? '' ) ) {
				return $ids;
			}
			$state = get_option( 'alipour_performance_qa_setup' );
			return is_array( $state ) && count( $state['heroes'] ?? array() ) === 2 ? $state['heroes'] : $ids;
		},
		10,
		2
	);
}
if ( isset( $_GET['qa_gallery_filter'] ) ) {
	add_filter( 'woocommerce_single_product_image_thumbnail_html', static function ( $html ) { return $html; } );
}
if ( isset( $_GET['qa_gallery_opt_out'] ) ) {
	add_filter( 'alipour_early_single_gallery_image', '__return_false' );
}
if ( isset( $_GET['qa_gallery_locator'] ) ) {
	add_filter( 'woocommerce_locate_template', static function ( $template ) { return $template; } );
}
if ( isset( $_GET['qa_gallery_template_path'] ) ) {
	add_filter( 'woocommerce_template_path', static function ( $path ) { return $path; } );
}
if ( isset( $_GET['qa_gallery_wc_template'] ) ) {
	add_filter( 'wc_get_template', static function ( $template ) { return $template; } );
}
if ( isset( $_GET['qa_extension'] ) ) {
	add_action(
		'wp_enqueue_scripts',
		static function () {
			wp_add_inline_style( 'alipour-woo-products', '.qa-extension-probe { color: rgb(1, 2, 3); }' );
			wp_add_inline_script( 'woocommerce', 'window.qaWooExtension = typeof jQuery === "function";', 'after' );
		},
		50
	);
}
if ( isset( $_GET['qa_catalog_full'] ) ) {
	add_filter( 'alipour_use_catalog_stylesheet', '__return_false' );
}
if ( isset( $_GET['qa_hero_sizes'] ) ) {
	add_filter( 'alipour_hero_image_sizes', static function () { return '123px'; } );
}
if ( isset( $_GET['qa_child_override'] ) ) {
	// The test runner creates a disposable qa-performance-child theme.
	add_filter( 'stylesheet', static function () { return 'qa-performance-child'; } );
}
if ( isset( $_GET['qa_child_root_override'] ) ) {
	// WooCommerce also searches for templates directly under the theme root.
	add_filter( 'stylesheet', static function () { return 'qa-performance-root-child'; } );
}
if ( isset( $_GET['qa_block_flow'] ) ) {
	// Change only this request's post object; never save the page or its blocks.
	add_filter(
		'the_posts',
		static function ( $posts, $query ) {
			if ( ! $query->is_main_query() || ! function_exists( 'wc_get_page_id' ) ) {
				return $posts;
			}
			foreach ( $posts as $post ) {
				$method = '';
				if ( (int) $post->ID === (int) wc_get_page_id( 'cart' ) ) {
					$method = 'get_cart_block_content';
				} elseif ( (int) $post->ID === (int) wc_get_page_id( 'checkout' ) ) {
					$method = 'get_checkout_block_content';
				}
				if ( $method && class_exists( 'WC_Install' ) && method_exists( 'WC_Install', $method ) ) {
					// Pinned WC 11.3.1's own default blocks, used only by this fixture.
					$post->post_content = ( new ReflectionMethod( 'WC_Install', $method ) )->invoke( null );
				}
			}
			return $posts;
		},
		10,
		2
	);
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
