<?php
/** Render the installed theme's home page without starting a web server. */
if ( ! defined( 'ALIPOUR_PACKAGE_QA' ) || true !== ALIPOUR_PACKAGE_QA ) {
	throw new RuntimeException( 'ALIPOUR_PACKAGE_QA must be explicitly enabled in a disposable installation.' );
}
if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) ) {
	define( 'WP_HTTP_BLOCK_EXTERNAL', true );
}
require_once '/wordpress/wp-load.php';
$home = wp_parse_url( home_url( '/' ) );
$port = isset( $home['port'] ) ? ':' . $home['port'] : '';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI']    = $home['path'] ?? '/';
$_SERVER['HTTP_HOST']      = $home['host'] . $port;
$_SERVER['SERVER_NAME']    = $home['host'];
$_SERVER['SERVER_PORT']    = $home['port'] ?? 80;
ob_start();
require '/wordpress/index.php';
$html = ob_get_clean();
if ( false === strpos( $html, 'class="site-header"' ) || false === strpos( $html, 'id="main-content"' ) || false === strpos( $html, '/themes/alipour-store/assets/css/base.css' ) || false === strpos( $html, 'dir="rtl"' ) ) {
	throw new RuntimeException( 'The fresh home page did not render expected theme markup and assets.' );
}
file_put_contents( '/wordpress/wp-content/phase7-front-ok', 'ok' );
