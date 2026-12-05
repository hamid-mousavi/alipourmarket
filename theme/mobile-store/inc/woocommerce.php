<?php
/**
 * WooCommerce integration: taxonomy, product layout hooks, cart fragments.
 *
 * Hooks and filters stay intact so common plugins (Iranian gateways, cart
 * add-ons) keep working (DECISIONS.md D-08).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the product brand taxonomy (DECISIONS.md D-05).
 *
 * @return void
 */
function mobile_store_register_taxonomies() {
	if ( ! taxonomy_exists( 'product_cat' ) || taxonomy_exists( 'product_brand' ) ) {
		return;
	}

	register_taxonomy(
		'product_brand',
		'product',
		array(
			'labels'            => array(
				'name'          => __( 'برندها', 'mobile-store' ),
				'singular_name' => __( 'برند', 'mobile-store' ),
				'add_new_item'  => __( 'افزودن برند جدید', 'mobile-store' ),
				'edit_item'     => __( 'ویرایش برند', 'mobile-store' ),
			),
			'hierarchical'      => false,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'product-brand' ),
		)
	);
}
add_action( 'init', 'mobile_store_register_taxonomies', 30 );

/**
 * Adjust the WooCommerce single-product layout for the theme.
 *
 * @return void
 */
function mobile_store_setup_single_product_layout() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );

	add_action( 'woocommerce_single_product_summary', 'mobile_store_render_product_specifications', 20 );
	add_action( 'woocommerce_single_product_summary', 'mobile_store_render_product_description', 30 );
	add_action( 'woocommerce_before_single_product_summary', 'mobile_store_render_seller_card', 30 );
}
add_action( 'wp', 'mobile_store_setup_single_product_layout', 20 );

/**
 * Render the price and purchase panel beside the product gallery.
 *
 * @return void
 */
function mobile_store_render_seller_card() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}
	?>
	<aside class="mobile-store-seller-card" aria-label="<?php esc_attr_e( 'اطلاعات فروش و خرید', 'mobile-store' ); ?>">
		<div class="seller-card__heading">
			<div>
				<h2><?php esc_html_e( 'تأمین‌کننده', 'mobile-store' ); ?></h2>
				<strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong>
			</div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'فروشگاه', 'mobile-store' ); ?></a>
		</div>
		<div class="seller-card__price">
			<?php if ( '' !== $product->get_price() ) : ?>
				<?php woocommerce_template_single_price(); ?>
			<?php else : ?>
				<p class="price-missing"><?php esc_html_e( 'قیمت در حال تکمیل است', 'mobile-store' ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $product->is_purchasable() ) : ?>
			<div class="seller-card__purchase"><?php woocommerce_template_single_add_to_cart(); ?></div>
		<?php endif; ?>
		<div class="seller-card__shipping">
			<?php echo wp_kses( mobile_store_icon( 'truck', 20 ), mobile_store_icon_allowed_html() ); ?>
			<span><?php esc_html_e( 'هزینه و روش ارسال در مرحلهٔ تسویه‌حساب مشخص می‌شود.', 'mobile-store' ); ?></span>
		</div>
	</aside>
	<?php
}

/**
 * Allowed HTML for echoing inline SVG icons.
 *
 * @return array
 */
function mobile_store_icon_allowed_html() {
	return array(
		'svg'  => array(
			'aria-hidden'     => true,
			'focusable'       => false,
			'width'           => true,
			'height'          => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'rect'   => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
			'ry'     => true,
		),
		'path'    => array( 'd' => true ),
		'circle'  => array( 'cx' => true, 'cy' => true, 'r' => true ),
		'line'    => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
		'polyline'=> array( 'points' => true ),
	);
}

/**
 * Render product attributes in a compact specifications section.
 *
 * @return void
 */
function mobile_store_render_product_specifications() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}
	?>
	<section class="product-specifications">
		<h2><?php esc_html_e( 'مشخصات کالا', 'mobile-store' ); ?></h2>
		<?php if ( $product->get_attributes() || $product->has_weight() || $product->has_dimensions() ) : ?>
			<?php wc_display_product_attributes( $product ); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'مشخصات این محصول هنوز تکمیل نشده است.', 'mobile-store' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Render the long product description in the summary column.
 *
 * @return void
 */
function mobile_store_render_product_description() {
	global $product;

	if ( ! $product instanceof WC_Product || ! $product->get_description() ) {
		return;
	}
	?>
	<section class="product-description">
		<h2><?php esc_html_e( 'دربارهٔ محصول', 'mobile-store' ); ?></h2>
		<div class="product-description__content"><?php echo apply_filters( 'the_content', $product->get_description() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	</section>
	<?php
}

/**
 * Mini-cart fragments: keep header count and panel in sync after AJAX adds.
 *
 * @param array $fragments Fragment map.
 * @return array
 */
function mobile_store_cart_fragments( $fragments ) {
	$fragments['span.ms-cart-count'] = '<span class="ms-cart-count">' . esc_html( (string) mobile_store_cart_count() ) . '</span>';

	ob_start();
	get_template_part( 'template-parts/minicart', 'body' );
	$fragments['.ms-minicart__body'] = ob_get_clean();

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'mobile_store_cart_fragments' );

/**
 * Render WooCommerce prices with Persian digits and Persian separators.
 *
 * Applies to every `get_price_html()` output (cards, cart, checkout …);
 * raw numeric values used by scripts and structured data stay untouched.
 *
 * @param string $html Price HTML.
 * @return string
 */
function mobile_store_persian_price_html( $html ) {
	$html = str_replace( array( ',', '.' ), array( '٬', '٫' ), (string) $html );

	return mobile_store_fa_number( $html );
}
add_filter( 'woocommerce_price_html', 'mobile_store_persian_price_html', 99 );
add_filter( 'woocommerce_cart_item_price', 'mobile_store_persian_price_html', 99 );
add_filter( 'woocommerce_cart_item_subtotal', 'mobile_store_persian_price_html', 99 );
add_filter( 'woocommerce_cart_subtotal', 'mobile_store_persian_price_html', 99 );
add_filter( 'woocommerce_cart_total', 'mobile_store_persian_price_html', 99 );
