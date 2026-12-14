<?php
/** Asset loading.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_assets() {
	$styles = array(
		'fonts'      => 'fonts.css',
		'tokens'     => 'tokens.css',
		'base'       => 'base.css',
		'buttons'    => 'components/buttons.css',
		'header'     => 'components/header.css',
		'bottom-nav' => 'components/bottom-nav.css',
		'footer'     => 'components/footer.css',
		'foundation' => 'foundation.css',
	);
	if ( is_front_page() ) {
		$styles['product-card'] = 'components/product-card.css';
		$styles['home']         = 'pages/home.css';
	}
	$is_quick_buy_page = function_exists( 'alipour_is_quick_buy_page' ) && alipour_is_quick_buy_page();
	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) || $is_quick_buy_page ) ) {
		// Archives do not need the single-product rules. Preserve the existing
		// handle and a child theme's override of the original full stylesheet.
		$full_path       = '/assets/css/pages/woo-products.css';
		$catalog_path    = '/assets/css/pages/woo-catalog.css';
		$child_overrides = is_child_theme() && is_file( get_stylesheet_directory() . $full_path );
		$use_catalog     = ! ( function_exists( 'is_product' ) && is_product() ) && ! $child_overrides && is_file( get_theme_file_path( $catalog_path ) );
		$use_catalog     = $use_catalog && (bool) apply_filters( 'alipour_use_catalog_stylesheet', true );
		$styles['woo-products'] = $use_catalog ? 'pages/woo-catalog.css' : 'pages/woo-products.css';
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$styles['woo-flow'] = 'pages/woo-flow.css';
	}
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		$styles['woo-account'] = 'pages/woo-account.css';
	}
	foreach ( $styles as $handle => $file ) {
		$path = '/assets/css/' . $file;
		wp_enqueue_style( 'alipour-' . $handle, get_theme_file_uri( $path ), array(), (string) filemtime( get_theme_file_path( $path ) ) );
	}
	$path = '/assets/js/header.js';
	wp_enqueue_script( 'alipour-header', get_theme_file_uri( $path ), array(), (string) filemtime( get_theme_file_path( $path ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_add_inline_script(
		'alipour-header',
		'window.alipourNavigationFeedback = ' . wp_json_encode(
			array(
				'label'     => __( 'در حال بارگذاری صفحه', 'alipour-store' ),
				'valueText' => __( 'در حال بارگذاری', 'alipour-store' ),
			)
		) . ';',
		'before'
	);
	if ( is_front_page() ) {
		$home_script = '/assets/js/home.js';
		wp_enqueue_script( 'alipour-home', get_theme_file_uri( $home_script ), array(), (string) filemtime( get_theme_file_path( $home_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) {
		$flow_script = '/assets/js/woo-flow.js';
		wp_enqueue_script( 'alipour-woo-flow', get_theme_file_uri( $flow_script ), array(), (string) filemtime( get_theme_file_path( $flow_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( function_exists( 'alipour_is_product_archive' ) && alipour_is_product_archive() && ! alipour_is_category_directory() ) {
		$filters_script = '/assets/js/woo-archive-filters.js';
		wp_enqueue_script( 'alipour-woo-archive-filters', get_theme_file_uri( $filters_script ), array(), (string) filemtime( get_theme_file_path( $filters_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		// Keep touchscreen swipes RTL even when a phone starts in landscape and is then rotated.
		wp_add_inline_script( 'wc-single-product', 'if (window.matchMedia("(max-width: 767px), (pointer: coarse)").matches && window.wc_single_product_params && wc_single_product_params.flexslider_enabled && wc_single_product_params.flexslider) { wc_single_product_params.flexslider.rtl = true; document.documentElement.classList.add("alipour-gallery-rtl"); }', 'before' );
		$gallery_script = '/assets/js/woo-gallery.js';
		wp_enqueue_script( 'alipour-woo-gallery', get_theme_file_uri( $gallery_script ), array(), (string) filemtime( get_theme_file_path( $gallery_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'alipour-woo-gallery', 'window.alipourGallery = ' . wp_json_encode( array( 'thumbnailLabel' => __( 'نمایش تصویر', 'alipour-store' ), 'galleryLabel' => __( 'تصاویر محصول', 'alipour-store' ) ) ) . ';', 'before' );
		$related_script = '/assets/js/woo-related.js';
		wp_enqueue_script( 'alipour-woo-related', get_theme_file_uri( $related_script ), array(), (string) filemtime( get_theme_file_path( $related_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_add_inline_script( 'alipour-woo-related', 'window.alipourRelated = ' . wp_json_encode( array( 'previous' => __( 'محصولات قبلی', 'alipour-store' ), 'next' => __( 'محصولات بعدی', 'alipour-store' ), 'label' => __( 'محصولات مرتبط', 'alipour-store' ) ) ) . ';', 'before' );
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : false;
		if ( $product instanceof WC_Product_Variable ) {
			$buybox_script = '/assets/js/woo-buybox.js';
			wp_enqueue_script( 'alipour-woo-buybox', get_theme_file_uri( $buybox_script ), array( 'wc-add-to-cart-variation' ), (string) filemtime( get_theme_file_path( $buybox_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
			$colour_script = '/assets/js/woo-colours.js';
			wp_enqueue_script( 'alipour-woo-colours', get_theme_file_uri( $colour_script ), array( 'wc-add-to-cart-variation' ), (string) filemtime( get_theme_file_path( $colour_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'alipour_assets' );

/** Preload only the regular Arabic subset used in the first viewport. */
function alipour_preload_font() {
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( '/assets/fonts/vazirmatn-arabic-400.woff2' ) ) );
}
add_action( 'wp_head', 'alipour_preload_font', 1 );
