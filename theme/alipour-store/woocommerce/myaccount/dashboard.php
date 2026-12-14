<?php
/**
 * My Account dashboard.
 *
 * The default welcome paragraphs are intentionally removed. Every WooCommerce
 * hook is still fired so extensions can add their own dashboard content.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_account_dashboard' );

/** This action is documented in woocommerce/templates/myaccount/my-account.php */
do_action( 'woocommerce_before_my_account' );

/** This action is documented in woocommerce/templates/myaccount/my-account.php */
do_action( 'woocommerce_after_my_account' );
