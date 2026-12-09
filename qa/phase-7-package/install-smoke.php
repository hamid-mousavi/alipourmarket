<?php
/**
 * Disposable Playground-only installation smoke test.
 * /phase7-input must contain copies of theme.zip and woocommerce.zip.
 * This changes the WordPress database and installs/activates software: NEVER
 * load it on production, public WordPress, or a shared staging installation.
 */
if ( ! defined( 'ALIPOUR_PACKAGE_QA' ) || true !== ALIPOUR_PACKAGE_QA ) {
	throw new RuntimeException( 'ALIPOUR_PACKAGE_QA must be explicitly enabled in a disposable installation.' );
}
if ( ! defined( 'FS_METHOD' ) ) {
	define( 'FS_METHOD', 'direct' );
}
if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) ) {
	define( 'WP_HTTP_BLOCK_EXTERNAL', true );
}
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

// Never let the smoke test contact update APIs or a payment service.
add_filter( 'pre_http_request', static function () {
	return new WP_Error( 'qa_offline', 'Outgoing HTTP is disabled in this disposable test.' );
}, PHP_INT_MAX );
wp_set_current_user( 1 );

if ( file_exists( get_theme_root() . '/alipour-store' ) || file_exists( WP_PLUGIN_DIR . '/woocommerce' ) ) {
	throw new RuntimeException( 'Run this test only on a fresh installation without the theme or WooCommerce.' );
}

$theme_skin = new Automatic_Upgrader_Skin();
$theme_install = ( new Theme_Upgrader( $theme_skin ) )->install( '/phase7-input/theme.zip', array( 'clear_update_cache' => false ) );
if ( true !== $theme_install ) {
	$error = is_wp_error( $theme_install ) ? $theme_install : $theme_skin->get_errors();
	throw new RuntimeException( 'Theme install failed: ' . $error->get_error_message() );
}
$theme = wp_get_theme( 'alipour-store' );
if ( $theme->errors() || 'Alipour Store' !== $theme->get( 'Name' ) ) {
	throw new RuntimeException( 'The installed theme was not recognized in the expected directory.' );
}
switch_theme( 'alipour-store' );

$plugin_skin = new Automatic_Upgrader_Skin();
$plugin_install = ( new Plugin_Upgrader( $plugin_skin ) )->install( '/phase7-input/woocommerce.zip' );
if ( true !== $plugin_install ) {
	$error = is_wp_error( $plugin_install ) ? $plugin_install : $plugin_skin->get_errors();
	throw new RuntimeException( 'WooCommerce install failed: ' . $error->get_error_message() );
}
$activation = activate_plugin( 'woocommerce/woocommerce.php' );
if ( is_wp_error( $activation ) ) {
	throw new RuntimeException( 'WooCommerce activation failed: ' . $activation->get_error_message() );
}
file_put_contents( WP_CONTENT_DIR . '/phase7-install-ok', 'ok' );
