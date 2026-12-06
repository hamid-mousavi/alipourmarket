<?php
/**
 * WooCommerce integration: taxonomy, product layout hooks, loop tweaks,
 * tabs, cart fragments, price formatting. Hooks stay intact for plugins
 * (DECISIONS.md D-08).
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

/* ------------------------------------------------- single product page */

/**
 * Adjust the WooCommerce single-product layout for the theme.
 *
 * @return void
 */
function mobile_store_setup_single_product_layout() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	// Summary column: title stays; price/purchase live in the seller card (buy box).
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );

	// Compact specs teaser in the middle column (full specs live in the tabs).
	remove_action( 'woocommerce_single_product_summary', 'mobile_store_render_product_specifications', 20 );
	add_action( 'woocommerce_single_product_summary', 'mobile_store_render_product_specifications', 20 );

	// Buy box beside the gallery. Runs after the summary block closes, so it
	// becomes a direct child of div.product (grid area "seller", like the reference).
	remove_action( 'woocommerce_before_single_product_summary', 'mobile_store_render_seller_card', 30 );
	remove_action( 'woocommerce_after_single_product_summary', 'mobile_store_render_seller_card', 10 );
	add_action( 'woocommerce_after_single_product_summary', 'mobile_store_render_seller_card', 10 );

	// Never fall back to WordPress' default sidebar (search/pages widgets).
	remove_action( 'woocommerce_after_main_content', 'woocommerce_get_sidebar', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
}
add_action( 'wp', 'mobile_store_setup_single_product_layout', 20 );

/**
 * Render the price and purchase panel (buy box) beside the product gallery.
 *
 * @return void
 */
function mobile_store_render_seller_card() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$discount = 0;
	if ( $product->is_on_sale() && $product->get_regular_price() && $product->get_sale_price() ) {
		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();
		if ( $regular > 0 && $sale < $regular ) {
			$discount = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
		}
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
				<?php if ( $discount > 0 ) : ?>
					<span class="seller-card__discount">
						<?php
						printf(
							/* translators: %s: discount percent. */
							esc_html__( '٪%s تخفیف', 'mobile-store' ),
							esc_html( mobile_store_fa_number( $discount ) )
						);
						?>
					</span>
				<?php endif; ?>
			<?php else : ?>
				<p class="price-missing"><?php esc_html_e( 'قیمت در حال تکمیل است', 'mobile-store' ); ?></p>
			<?php endif; ?>
		</div>

		<?php
		// Low-stock hint, like the reference ("تعداد قابل سفارش N عدد").
		if ( $product->managing_stock() && $product->is_in_stock() && $product->get_stock_quantity() > 0 && $product->get_stock_quantity() <= 10 ) {
			printf(
				'<p class="seller-card__stock-hint">%s</p>',
				esc_html(
					sprintf(
						/* translators: %s: remaining quantity. */
						__( 'تعداد قابل سفارش %s عدد', 'mobile-store' ),
						mobile_store_fa_number( $product->get_stock_quantity() )
					)
				)
			);
		}
		?>

		<?php if ( $product->is_purchasable() ) : ?>
			<div class="seller-card__purchase"><?php woocommerce_template_single_add_to_cart(); ?></div>
		<?php endif; ?>

		<div class="seller-card__shipping">
			<?php echo wp_kses( mobile_store_icon( 'truck', 20 ), mobile_store_icon_allowed_html() ); ?>
			<span><?php esc_html_e( 'هزینه و روش ارسال در مرحلهٔ تسویه‌حساب مشخص می‌شود.', 'mobile-store' ); ?></span>
		</div>

		<?php if ( $product->is_purchasable() && $product->is_in_stock() ) : ?>
			<div class="ms-sticky-buy" hidden>
				<div class="ms-sticky-buy__price price">
					<?php echo wp_kses_post( $product->get_price_html() ); ?>
				</div>
				<button type="button" class="ms-btn ms-sticky-buy__btn" data-sticky-buy>
					<?php echo wp_kses( mobile_store_icon( 'cart', 17 ), mobile_store_icon_allowed_html() ); ?>
					<?php esc_html_e( 'افزودن به سبد', 'mobile-store' ); ?>
				</button>
			</div>
		<?php endif; ?>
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
		'svg'      => array(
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
		'rect'     => array(
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
			'ry'     => true,
		),
		'path'     => array( 'd' => true ),
		'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true ),
		'line'     => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
		'polyline' => array( 'points' => true ),
	);
}

/**
 * Compact "مشخصات کالا" teaser in the middle column (brand + first attributes).
 *
 * @return void
 */
function mobile_store_render_product_specifications() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$rows = array();

	if ( taxonomy_exists( 'product_brand' ) ) {
		$brands = get_the_terms( $product->get_id(), 'product_brand' );
		if ( $brands && ! is_wp_error( $brands ) ) {
			$rows[] = array(
				'label' => __( 'برند', 'mobile-store' ),
				'value' => $brands[0]->name,
			);
		}
	}

	foreach ( $product->get_attributes() as $attribute ) {
		if ( count( $rows ) >= 4 ) {
			break;
		}
		$label = wc_attribute_label( $attribute->is_taxonomy() ? $attribute->get_taxonomy() : $attribute->get_name(), $product );
		$values = array();
		foreach ( $attribute->get_options() as $option ) {
			$term = is_numeric( $option ) ? get_term( (int) $option ) : null;
			$values[] = $term instanceof WP_Term ? $term->name : (string) $option;
		}
		if ( $values ) {
			$rows[] = array(
				'label' => $label,
				'value' => implode( '، ', $values ),
			);
		}
	}

	if ( empty( $rows ) ) {
		return;
	}
	?>
	<section class="product-specifications">
		<h2><?php esc_html_e( 'مشخصات کالا', 'mobile-store' ); ?></h2>
		<ul class="product-specifications__list">
			<?php foreach ( $rows as $row ) : ?>
				<li>
					<strong><?php echo esc_html( $row['label'] ); ?>:</strong>
					<span><?php echo esc_html( $row['value'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * Rename the default product tabs (description / specs / reviews).
 *
 * @param array $tabs Tab registry.
 * @return array
 */
function mobile_store_product_tabs( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = __( 'توضیحات', 'mobile-store' );
	}
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['title'] = __( 'مشخصات فنی', 'mobile-store' );
	}
	if ( isset( $tabs['reviews'] ) ) {
		$tabs['reviews']['title'] = __( 'نظرات', 'mobile-store' );
	}

	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'mobile_store_product_tabs' );

/* --------------------------------------------------------- product loop */

/**
 * Loop card tweaks: our card markup fires the standard loop hooks itself;
 * core price/rating/add-to-cart slots are removed to match the reference.
 *
 * @return void
 */
function mobile_store_setup_loop_actions() {
	if ( ! function_exists( 'is_shop' ) ) {
		return;
	}

	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
}
add_action( 'wp', 'mobile_store_setup_loop_actions', 20 );

/* ------------------------------------------------------------ fragments */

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

/* -------------------------------------------------------- price output */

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
