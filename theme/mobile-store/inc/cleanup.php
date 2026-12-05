<?php
/**
 * Remove non-essential front-end output (emoji, oEmbed discovery, block styles).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Strip emoji detection scripts and styles.
 *
 * @return void
 */
function mobile_store_disable_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'mobile_store_disable_emojis' );

/**
 * Trim discovery links and other head noise.
 *
 * Embeds inside post content keep working; only the discovery/link extras go.
 *
 * @return void
 */
function mobile_store_cleanup_head() {
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
}
add_action( 'after_setup_theme', 'mobile_store_cleanup_head', 99 );

/**
 * Load block-library styles only where block content can actually appear.
 *
 * @return void
 */
function mobile_store_trim_block_styles() {
	if ( ! is_singular() ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
	}
}
add_action( 'wp_enqueue_scripts', 'mobile_store_trim_block_styles', 100 );
