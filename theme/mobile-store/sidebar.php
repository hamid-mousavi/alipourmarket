<?php
/**
 * Intentionally empty: the theme has no widget sidebar.
 *
 * WooCommerce calls get_sidebar() on shop/product templates; without this
 * file WordPress falls back to theme-compat (search + pages widgets), which
 * showed up at the bottom of product pages.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
