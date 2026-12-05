<?php
/**
 * Theme setup: supports, menus, image sizes.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register theme features and navigation locations.
 *
 * @return void
 */
function mobile_store_setup() {
	load_theme_textdomain( 'mobile-store', MOBILE_STORE_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 360,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'comment-list', 'comment-form', 'style', 'script' ) );

	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 320,
		'single_image_width'    => 600,
		'product_grid'          => array(
			'default_rows'    => 3,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 4,
			'min_columns'     => 2,
			'max_columns'     => 5,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => __( 'منوی اصلی', 'mobile-store' ),
		'footer'  => __( 'منوی پایین صفحه', 'mobile-store' ),
	) );

	add_image_size( 'mobile-store-card', 480, 480, false );
}
add_action( 'after_setup_theme', 'mobile_store_setup' );

/**
 * Set the embedded content width.
 *
 * @return void
 */
function mobile_store_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'mobile_store_content_width', 1320 );
}
add_action( 'after_setup_theme', 'mobile_store_content_width', 0 );
