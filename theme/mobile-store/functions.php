<?php
/**
 * Mobile Store theme bootstrap.
 *
 * Thin loader: real logic lives in the inc/ modules.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOBILE_STORE_VERSION', '1.1.0' );
define( 'MOBILE_STORE_DIR', get_template_directory() );
define( 'MOBILE_STORE_URI', get_template_directory_uri() );

$mobile_store_modules = array(
	'inc/setup.php',
	'inc/nav-walker.php',
	'inc/assets.php',
	'inc/cleanup.php',
	'inc/template-tags.php',
	'inc/woocommerce.php',
	'inc/home.php',
	'inc/filters.php',
	'inc/seo.php',
	'inc/customizer.php',
);

foreach ( $mobile_store_modules as $mobile_store_module ) {
	$mobile_store_path = MOBILE_STORE_DIR . '/' . $mobile_store_module;
	if ( file_exists( $mobile_store_path ) ) {
		require_once $mobile_store_path;
	}
}

unset( $mobile_store_modules, $mobile_store_module, $mobile_store_path );
