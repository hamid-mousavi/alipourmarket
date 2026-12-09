<?php
/** Follow-up request for the disposable Playground-only package smoke test. */
if ( ! defined( 'ALIPOUR_PACKAGE_QA' ) || true !== ALIPOUR_PACKAGE_QA ) {
	throw new RuntimeException( 'ALIPOUR_PACKAGE_QA must be explicitly enabled in a disposable installation.' );
}
if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) ) {
	define( 'WP_HTTP_BLOCK_EXTERNAL', true );
}
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
add_filter( 'pre_http_request', static function () {
	return new WP_Error( 'qa_offline', 'WordPress HTTP is disabled in this disposable test.' );
}, PHP_INT_MAX );
if ( ! file_exists( WP_CONTENT_DIR . '/phase7-install-ok' ) ) {
	throw new RuntimeException( 'The installation step did not finish.' );
}
$theme = wp_get_theme();
if ( 'alipour-store' !== get_stylesheet() || 'Alipour Store' !== $theme->get( 'Name' ) || $theme->errors() || ! class_exists( 'WooCommerce' ) || ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
	throw new RuntimeException( 'Expected theme and WooCommerce to be installed, active, and loadable.' );
}
if ( ! function_exists( 'alipour_get_home_blocks' ) || 4 !== count( alipour_get_home_blocks() ) ) {
	throw new RuntimeException( 'The theme modules or default home blocks did not load.' );
}
$result = array(
	'wordpress'      => get_bloginfo( 'version' ),
	'php'            => PHP_VERSION,
	'theme'          => $theme->get( 'Name' ),
	'theme_version'  => $theme->get( 'Version' ),
	'theme_folder'   => get_stylesheet(),
	'woocommerce'    => WC_VERSION,
	'default_blocks' => count( alipour_get_home_blocks() ),
	'wordpress_http' => 'blocked_after_boot',
);
file_put_contents( WP_CONTENT_DIR . '/phase7-result.json', wp_json_encode( $result, JSON_PRETTY_PRINT ) );
