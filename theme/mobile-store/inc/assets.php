<?php
/**
 * Conditional asset loading: each page ships only the CSS/JS it needs.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detect WooCommerce storefront-related pages.
 *
 * @return bool
 */
function mobile_store_is_woocommerce_page() {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}

	return is_woocommerce() || is_cart() || is_checkout() || is_account_page() || is_product();
}

/**
 * File version helper: filemtime when possible.
 *
 * @param string $relative Path relative to the theme directory.
 * @return string
 */
function mobile_store_asset_version( $relative ) {
	$path = MOBILE_STORE_DIR . '/' . ltrim( $relative, '/' );

	return file_exists( $path ) ? (string) filemtime( $path ) : MOBILE_STORE_VERSION;
}

/**
 * Enqueue theme styles and scripts conditionally.
 *
 * @return void
 */
function mobile_store_enqueue_assets() {
	$css = function ( $handle, $relative, $deps = array() ) {
		wp_enqueue_style(
			$handle,
			MOBILE_STORE_URI . '/assets/css/' . $relative,
			$deps,
			mobile_store_asset_version( 'assets/css/' . $relative )
		);
	};

	$css( 'mobile-store-tokens', 'tokens.css' );
	$css( 'mobile-store-base', 'base.css', array( 'mobile-store-tokens' ) );
	$css( 'mobile-store-header', 'header.css', array( 'mobile-store-base' ) );
	$css( 'mobile-store-components', 'components.css', array( 'mobile-store-base' ) );

	if ( is_front_page() ) {
		$css( 'mobile-store-home', 'home.css', array( 'mobile-store-components' ) );
	}

	if ( mobile_store_is_woocommerce_page() ) {
		$css( 'mobile-store-woocommerce', 'woocommerce.css', array( 'mobile-store-components' ) );
	}

	$js_version = mobile_store_asset_version( 'assets/js/app.js' );

	wp_enqueue_script(
		'mobile-store-app',
		MOBILE_STORE_URI . '/assets/js/app.js',
		array(),
		$js_version,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_enqueue_script(
		'mobile-store-live-search',
		MOBILE_STORE_URI . '/assets/js/live-search.js',
		array(),
		mobile_store_asset_version( 'assets/js/live-search.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	if ( is_front_page() ) {
		wp_enqueue_script(
			'mobile-store-home',
			MOBILE_STORE_URI . '/assets/js/home.js',
			array(),
			mobile_store_asset_version( 'assets/js/home.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_script(
			'mobile-store-product',
			MOBILE_STORE_URI . '/assets/js/product.js',
			array(),
			mobile_store_asset_version( 'assets/js/product.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		wp_enqueue_script(
			'mobile-store-filters',
			MOBILE_STORE_URI . '/assets/js/filters.js',
			array(),
			mobile_store_asset_version( 'assets/js/filters.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	wp_localize_script(
		'mobile-store-app',
		'mobileStoreApp',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'i18n'    => array(
				'loading'    => __( 'در حال جست‌وجو…', 'mobile-store' ),
				'noResults'  => __( 'نتیجه‌ای پیدا نشد.', 'mobile-store' ),
				'error'      => __( 'خطا در جست‌وجو. دوباره تلاش کنید.', 'mobile-store' ),
				'moreLabel'  => __( 'سایر محصولات', 'mobile-store' ),
				'openMenu'   => __( 'باز کردن دسته‌بندی‌ها', 'mobile-store' ),
				'closeMenu'  => __( 'بستن', 'mobile-store' ),
			),
		)
	);
	wp_localize_script(
		'mobile-store-live-search',
		'mobileStoreSearch',
		array(
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'action'    => 'mobile_store_live_search',
			'minChars'  => 2,
			'debounce'  => 280,
			'moreLabel' => __( 'سایر محصولات', 'mobile-store' ),
			'loading'   => __( 'در حال جست‌وجو…', 'mobile-store' ),
			'noResults' => __( 'نتیجه‌ای پیدا نشد.', 'mobile-store' ),
			'error'     => __( 'خطا در جست‌وجو. دوباره تلاش کنید.', 'mobile-store' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'mobile_store_enqueue_assets' );

/**
 * Preload the critical variable font (single file, all weights).
 *
 * @return void
 */
function mobile_store_preload_fonts() {
	$font = MOBILE_STORE_URI . '/assets/fonts/vazirmatn-var.woff2';
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( $font )
	);
}
add_action( 'wp_head', 'mobile_store_preload_fonts', 0 );

/**
 * Keep WooCommerce frontend bundles off pages that never use them.
 *
 * The home/blog templates run without jQuery; cart fragments are rendered
 * server-side there and refreshed on normal navigation.
 *
 * @return void
 */
function mobile_store_trim_woocommerce_scripts() {
	if ( ! function_exists( 'is_woocommerce' ) || mobile_store_is_woocommerce_page() ) {
		return;
	}

	$handles = array(
		'woocommerce',
		'wc-cart-fragments',
		'wc-add-to-cart',
		'jquery-blockui',
		'js-cookie',
		'wc-checkout',
		'wc-address-i18n',
		'wc-password-strength-meter',
	);

	foreach ( $handles as $handle ) {
		wp_dequeue_script( $handle );
		wp_deregister_script( $handle );
	}

	wp_dequeue_script( 'jquery' );
	wp_deregister_script( 'jquery' );
}
add_action( 'wp_enqueue_scripts', 'mobile_store_trim_woocommerce_scripts', 100 );
