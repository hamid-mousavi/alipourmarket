<?php
/** Theme setup.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_setup() {
	load_theme_textdomain( 'alipour-store', get_theme_file_path( '/languages' ) );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 56, 'width' => 180, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus(
		array(
			'primary' => __( 'منوی محصولات', 'alipour-store' ),
			'footer'  => __( 'منوی فوتر', 'alipour-store' ),
		)
	);
}
add_action( 'after_setup_theme', 'alipour_setup' );

/** The approved theme is RTL even when the site's locale is not Persian. */
function alipour_rtl_language_attributes( $attributes ) {
	global $pagenow;
	if ( is_admin() || 'wp-login.php' === $pagenow ) {
		return $attributes;
	}
	$attributes = preg_replace( '/\s*\bdir\s*=\s*(["\x27])(?:rtl|ltr)\1/i', '', $attributes );
	return trim( $attributes ) . ' dir="rtl"';
}
add_filter( 'language_attributes', 'alipour_rtl_language_attributes' );

function alipour_disable_emoji() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'alipour_disable_emoji' );

function alipour_remove_embed_script() {
	wp_deregister_script( 'wp-embed' );
}
add_action( 'wp_enqueue_scripts', 'alipour_remove_embed_script', 100 );

function alipour_customize_register( $customizer ) {
	$customizer->add_section( 'alipour_contact', array( 'title' => __( 'اطلاعات تماس فروشگاه', 'alipour-store' ), 'priority' => 120 ) );
	$customizer->add_setting( 'alipour_phone', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$customizer->add_control( 'alipour_phone', array( 'label' => __( 'شماره پشتیبانی', 'alipour-store' ), 'section' => 'alipour_contact', 'type' => 'text' ) );
}
add_action( 'customize_register', 'alipour_customize_register' );
