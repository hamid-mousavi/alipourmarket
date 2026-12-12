<?php
/** Theme bootstrap.
 *
 * @package Alipour_Store
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'setup', 'assets', 'navigation-prefetch', 'menus', 'search', 'home-blocks', 'home-admin', 'woocommerce', 'product-attributes', 'product-card', 'product-buybox', 'product-benefits', 'quick-buy', 'account-dashboard', 'seo' ) as $alipour_module ) {
	require_once get_theme_file_path( '/inc/' . $alipour_module . '.php' );
}
