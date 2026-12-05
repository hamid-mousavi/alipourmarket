<?php
/**
 * Theme setup and assets.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOBILE_STORE_VERSION', '1.0.0' );

/**
 * Register theme features and navigation locations.
 */
function mobile_store_setup() {
	load_theme_textdomain( 'mobile-store', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 360,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'comment-list', 'comment-form' ) );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 320,
		'single_image_width'    => 600,
		'product_grid'          => array(
			'default_rows'    => 3,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 4,
			'min_columns'     => 2,
			'max_columns'     => 5,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => __( 'منوی اصلی', 'mobile-store' ),
		'footer'  => __( 'منوی پایین صفحه', 'mobile-store' ),
	) );
}
add_action( 'after_setup_theme', 'mobile_store_setup' );

/**
 * Load the theme stylesheet and optional script.
 */
function mobile_store_enqueue_assets() {
	$style_path = get_stylesheet_directory() . '/style.css';
	$style_ver  = file_exists( $style_path ) ? (string) filemtime( $style_path ) : MOBILE_STORE_VERSION;

	wp_enqueue_style( 'mobile-store-style', get_stylesheet_uri(), array(), $style_ver );
}
add_action( 'wp_enqueue_scripts', 'mobile_store_enqueue_assets' );

/**
 * Return a product-aware search form when WooCommerce is active.
 *
 * @return void
 */
function mobile_store_header_search() {
	if ( function_exists( 'get_product_search_form' ) ) {
		get_product_search_form();
		return;
	}

	get_search_form();
}

/**
 * Render a recursive WooCommerce category list for the header dropdown.
 *
 * @param int $parent_id Parent term ID.
 * @return void
 */
function mobile_store_render_category_tree( $parent_id = 0 ) {
	$terms = 0 === absint( $parent_id ) ? mobile_store_get_product_categories() : get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => absint( $parent_id ),
		'orderby'    => 'term_order',
		'order'      => 'ASC',
	) );

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return;
	}

	echo '<ul class="site-categories__list">';
	foreach ( $terms as $term ) {
		$term_url = get_term_link( $term );
		if ( is_wp_error( $term_url ) ) {
			continue;
		}

		echo '<li><a href="' . esc_url( $term_url ) . '">' . esc_html( $term->name ) . '</a>';
		mobile_store_render_category_tree( $term->term_id );
		echo '</li>';
	}
	echo '</ul>';
}

/**
 * Render the header category dropdown.
 *
 * @return void
 */
function mobile_store_header_category_menu() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	?>
	<details class="site-categories">
		<summary class="site-categories__toggle">
			<svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
			<span><?php esc_html_e( 'دسته‌بندی', 'mobile-store' ); ?></span>
		</summary>
		<div class="site-categories__panel">
			<?php mobile_store_render_category_tree(); ?>
		</div>
	</details>
	<?php
}

/**
 * Return the shop URL or a sensible path before WooCommerce is installed.
 *
 * @return string
 */
function mobile_store_shop_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/shop/' );
}

/**
 * Provide useful navigation links until a custom menu is assigned.
 *
 * @return void
 */
function mobile_store_primary_menu_fallback() {
	echo '<ul id="primary-menu" class="menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'خانه', 'mobile-store' ) . '</a></li>';
	echo '<li><a href="' . esc_url( mobile_store_shop_url() ) . '">' . esc_html__( 'فروشگاه', 'mobile-store' ) . '</a></li>';
	echo '</ul>';
}

/**
 * Get top-level product categories for the home page.
 *
 * @param int $limit Number of categories to return.
 * @return array
 */
function mobile_store_get_product_categories( $limit = 0 ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$args = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => 0,
		'orderby'    => 'term_order',
		'order'      => 'ASC',
	);
	if ( absint( $limit ) > 0 ) {
		$args['number'] = absint( $limit );
	}
	$default_category = absint( get_option( 'default_product_cat' ) );
	if ( $default_category ) {
		$args['exclude'] = array( $default_category );
	}

	$categories = get_terms( $args );

	return is_wp_error( $categories ) ? array() : $categories;
}

/**
 * Load a WooCommerce product collection for a home page section.
 *
 * @param string $collection Collection name: popular or newest.
 * @param int    $limit       Number of products to return.
 * @return array
 */
function mobile_store_get_home_products( $collection = 'popular', $limit = 4 ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$args = array(
		'status'       => 'publish',
		'stock_status' => 'instock',
		'limit'        => absint( $limit ),
		'order'        => 'DESC',
	);

	if ( 'newest' === $collection ) {
		$args['orderby'] = 'date';
	} else {
		$args['orderby'] = 'popularity';
	}

	return wc_get_products( $args );
}

/**
 * Render a home page product collection.
 *
 * @param string $kicker Section eyebrow.
 * @param string $title  Section title.
 * @param array  $items  Products to display.
 * @param string $url    Shop URL.
 * @param string $class  Collection modifier.
 * @return void
 */
function mobile_store_render_home_products( $kicker, $title, $items, $url, $class ) {
	?>
	<section class="home-section home-products home-products--<?php echo esc_attr( $class ); ?>">
		<div class="container">
			<div class="section-heading">
				<div>
					<p class="section-kicker"><?php echo esc_html( $kicker ); ?></p>
					<h2><?php echo esc_html( $title ); ?></h2>
				</div>
				<a class="text-link" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'رفتن به فروشگاه', 'mobile-store' ); ?><span aria-hidden="true">←</span></a>
			</div>
			<?php if ( ! empty( $items ) ) : ?>
				<div class="product-grid">
					<?php foreach ( $items as $product ) : ?>
						<?php get_template_part( 'template-parts/product-card', null, array( 'product' => $product ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="products-empty-state">
					<span class="products-empty-state__icon" aria-hidden="true">✦</span>
					<p><?php esc_html_e( 'محصولات این بخش به‌زودی اضافه می‌شوند.', 'mobile-store' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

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
			<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v11H3z"></path><path d="M14 11h4l3 3v4h-7z"></path><circle cx="7.5" cy="19" r="1.5"></circle><circle cx="17.5" cy="19" r="1.5"></circle></svg>
			<span><?php esc_html_e( 'هزینه و روش ارسال در مرحلهٔ تسویه‌حساب مشخص می‌شود.', 'mobile-store' ); ?></span>
		</div>
	</aside>
	<?php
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
