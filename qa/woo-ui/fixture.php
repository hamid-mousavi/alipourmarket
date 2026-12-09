<?php
/**
 * Additional controls fixture for a disposable local WordPress Playground.
 *
 * NEVER install on a real, shared, or public site. This fixture creates a
 * product and coupon and changes checkout, shipping and payment settings.
 * It requires both existing phase 4/5 fixture flags and their test data.
 */
defined( 'ABSPATH' ) || exit;
if ( ! defined( 'ALIPOUR_SEO_QA' ) || true !== ALIPOUR_SEO_QA || ! defined( 'ALIPOUR_PERFORMANCE_QA' ) || true !== ALIPOUR_PERFORMANCE_QA ) {
	return;
}

add_action(
	'init',
	static function () {
		if ( get_option( 'alipour_ui_qa_setup' ) || ! get_option( 'alipour_seo_qa_setup' ) || ! class_exists( 'WC_Product_Variable' ) ) {
			return;
		}

		$length = new WC_Product_Attribute();
		$length->set_name( 'Length' );
		$length->set_options( array( '1 metre', '2 metres' ) );
		$length->set_visible( true );
		$length->set_variation( true );

		$product = new WC_Product_Variable();
		$product->set_name( 'QA Cable with Length Options' );
		$product->set_slug( 'qa-cable-length' );
		$product->set_sku( 'ui-qa-cable' );
		$product->set_description( 'A synthetic variable product for testing native WooCommerce controls.' );
		$product->set_status( 'publish' );
		$product->set_attributes( array( $length ) );
		$product_id = $product->save();
		foreach ( array( '1 metre' => '1500', '2 metres' => '2500' ) as $value => $price ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $product_id );
			$variation->set_attributes( array( 'length' => $value ) );
			$variation->set_regular_price( $price );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 2 );
			$variation->set_status( 'publish' );
			$variation->save();
		}
		WC_Product_Variable::sync( $product_id );

		$coupon = new WC_Coupon();
		$coupon->set_code( 'uiqa10' );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( '10' );
		$coupon->save();

		update_option( 'woocommerce_enable_coupons', 'yes' );
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		update_option( 'woocommerce_default_country', 'US:CA' );
		update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => 'QA cash on delivery', 'description' => 'A test-only offline gateway.' ) );
		$zone     = new WC_Shipping_Zone( 0 );
		$instance = $zone->add_shipping_method( 'flat_rate' );
		if ( $instance ) {
			update_option( 'woocommerce_flat_rate_' . $instance . '_settings', array( 'enabled' => 'yes', 'title' => 'QA flat rate', 'cost' => '10' ) );
		}
		update_option( 'alipour_ui_qa_setup', array( 'product' => $product_id, 'coupon' => 'uiqa10', 'shipping_instance' => $instance ), false );
	},
	120
);

// Include a grouped product to exercise the same quantity styling in a narrow table.
add_action(
	'init',
	static function () {
		if ( ! get_option( 'alipour_ui_qa_setup' ) || ! function_exists( 'wc_get_product_id_by_sku' ) || ! class_exists( 'WC_Product_Grouped' ) || wc_get_product_id_by_sku( 'ui-qa-grouped' ) ) {
			return;
		}
		$first  = wc_get_product_id_by_sku( 'qa-simple-01' );
		$second = wc_get_product_id_by_sku( 'qa-simple-02' );
		if ( ! $first || ! $second ) {
			return;
		}
		$group = new WC_Product_Grouped();
		$group->set_name( 'QA Grouped Product' );
		$group->set_slug( 'ui-qa-grouped' );
		$group->set_sku( 'ui-qa-grouped' );
		$group->set_status( 'publish' );
		$group->set_children( array( $first, $second ) );
		$group->save();
	},
	130
);

// Populate the disposable shop's existing widget area, not a production sidebar.
add_action(
	'init',
	static function () {
		if ( ! get_option( 'alipour_ui_qa_setup' ) || get_option( 'alipour_ui_qa_widgets' ) ) {
			return;
		}
		update_option( 'widget_woocommerce_price_filter', array( 2 => array( 'title' => 'QA price filter' ), '_multiwidget' => 1 ) );
		update_option( 'widget_woocommerce_product_categories', array( 2 => array( 'title' => 'QA categories', 'dropdown' => 1 ), '_multiwidget' => 1 ) );
		$sidebars                           = get_option( 'sidebars_widgets', array() );
		$sidebars                           = is_array( $sidebars ) ? $sidebars : array();
		$sidebars['alipour-shop-filters']   = array( 'woocommerce_price_filter-2', 'woocommerce_product_categories-2' );
		update_option( 'sidebars_widgets', $sidebars );
		update_option( 'alipour_ui_qa_widgets', true, false );
	},
	140
);

// Simulate an RTL installation's stylesheet selection without claiming translated strings.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only isolated test switch.
if ( isset( $_GET['qa_ui_rtl'] ) ) {
	add_action(
		'init',
		static function () {
			global $wp_locale;
			if ( $wp_locale instanceof WP_Locale ) {
				$wp_locale->text_direction = 'rtl';
			}
		},
		0
	);
}

// Check that long, extension-provided WooCommerce tabs remain reachable.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only isolated test switch.
if ( isset( $_GET['qa_ui_extra_tab'] ) ) {
	add_filter(
		'woocommerce_product_tabs',
		static function ( $tabs ) {
			$tabs['ui_qa_extension'] = array(
				'title'    => 'A long extension-provided tab title',
				'priority' => 90,
				'callback' => static function () { echo '<p>QA extension tab content.</p>'; },
			);
			return $tabs;
		}
	);
}

add_action(
	'wp',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status for an isolated fixture.
		if ( ! isset( $_GET['qa_ui_status'] ) ) {
			return;
		}
		wp_send_json( array( 'fixture' => 'alipour-ui', 'setup' => get_option( 'alipour_ui_qa_setup' ), 'woo' => defined( 'WC_VERSION' ) ? WC_VERSION : null ) );
	}
);
