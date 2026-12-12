<?php
/** Conservative browser prefetch hints for explicitly approved public navigation links.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Add same-origin prefetch rules only for anonymous, non-transactional requests. */
function alipour_navigation_prefetch_rules() {
	if ( is_admin() || is_feed() || is_preview() || is_user_logged_in() ) {
		return;
	}

	if ( ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
		return;
	}

	foreach ( array_keys( $_COOKIE ) as $cookie_name ) {
		if ( preg_match( '/^(?:woocommerce_items_in_cart|woocommerce_cart_hash|wp_woocommerce_session_)/', (string) $cookie_name ) ) {
			return;
		}
	}

	$rules = array(
		'prefetch' => array(
			array(
				'source'    => 'document',
				'where'     => array(
					'and' => array(
						array( 'href_matches' => '/*' ),
						array( 'selector_matches' => '[data-alipour-prefetch="true"]:not([aria-current])' ),
					),
				),
				'eagerness' => 'moderate',
			),
		),
	);
	$rules = apply_filters( 'alipour_navigation_prefetch_rules', $rules );
	if ( empty( $rules['prefetch'] ) ) {
		return;
	}

	wp_print_inline_script_tag(
		wp_json_encode( $rules, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ),
		array( 'type' => 'speculationrules' )
	);
}
add_action( 'wp_head', 'alipour_navigation_prefetch_rules', 2 );
