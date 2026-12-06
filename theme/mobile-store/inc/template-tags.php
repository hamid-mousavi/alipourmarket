<?php
/**
 * Template tags and small render helpers.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------------------------------------------------------------- helpers */

/**
 * Convert ASCII digits in a string to Persian digits (display only).
 *
 * @param string $value Raw text.
 * @return string
 */
function mobile_store_fa_number( $value ) {
	return strtr(
		(string) $value,
		array(
			'0' => '۰',
			'1' => '۱',
			'2' => '۲',
			'3' => '۳',
			'4' => '۴',
			'5' => '۵',
			'6' => '۶',
			'7' => '۷',
			'8' => '۸',
			'9' => '۹',
		)
	);
}

/**
 * Inline SVG icon set (original 24px stroke icons).
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 * @return string SVG markup (already safe to echo: static content).
 */
function mobile_store_icon( $name, $size = 20 ) {
	$paths = array(
		'phone'     => '<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18.5h2"/>',
		'chip'      => '<rect x="7" y="7" width="10" height="10" rx="1.5"/><path d="M10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4"/>',
		'laptop'    => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
		'tablet'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M11 18h2"/>',
		'plug'      => '<path d="M9 3v5M15 3v5"/><path d="M6 8h12v3a6 6 0 0 1-6 6 6 6 0 0 1-6-6z"/><path d="M12 17v4"/>',
		'bag'       => '<path d="M6 8h12l-1 12H7z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'headphone' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
		'watch'     => '<rect x="7" y="7" width="10" height="10" rx="2.5"/><path d="M9 7V4h6v3M9 17v3h6v-3"/>',
		'cable'     => '<path d="M7 3v6a5 5 0 0 0 10 0V3"/><path d="M5 3h4M15 3h4"/><path d="M12 14v7"/>',
		'hdd'       => '<rect x="3" y="8" width="18" height="8" rx="2"/><path d="M7 12h.01M11 12h6"/>',
		'speaker'   => '<rect x="6" y="3" width="12" height="18" rx="2.5"/><circle cx="12" cy="14" r="3.5"/><path d="M12 7h.01"/>',
		'camera'    => '<rect x="3" y="7" width="18" height="13" rx="2"/><circle cx="12" cy="13.5" r="3.5"/><path d="M8 7l1.5-3h5L16 7"/>',
		'gamepad'   => '<rect x="3" y="8" width="18" height="9" rx="4"/><path d="M8 12.5h2M9 11.5v2M15.5 12.5h.01M17 11v3"/>',
		'box'       => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
		'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		'cart'      => '<circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/><path d="M3 4h2.5l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.9a1.5 1.5 0 0 0 1.5-1.2L22 8H6"/>',
		'user'      => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		'orders'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/>',
		'bolt'      => '<path d="M13 2L5 13h6l-1 9 8-11h-6z"/>',
		'home'      => '<path d="M4 11l8-7 8 7"/><path d="M6 10v10h12V10"/><path d="M10 20v-6h4v6"/>',
		'grid'      => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/>',
		'list'      => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="5" cy="6" r="1.2"/><circle cx="5" cy="12" r="1.2"/><circle cx="5" cy="18" r="1.2"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'chevron-r' => '<path d="M14 6l-6 6 6 6"/>',
		'chevron-l' => '<path d="M10 6l6 6-6 6"/>',
		'arrow-l'   => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'truck'     => '<rect x="2" y="7" width="12" height="10" rx="1.5"/><path d="M14 10h4l4 3.5V17h-8"/><circle cx="7" cy="19" r="1.6"/><circle cx="17" cy="19" r="1.6"/>',
		'shield'    => '<path d="M12 3l7 3v5c0 4.5-2.9 8.4-7 10-4.1-1.6-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
		'return'    => '<path d="M4 10h11a5 5 0 0 1 0 10h-6"/><path d="M8 6l-4 4 4 4"/>',
		'wallet'    => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M16 12.5h.01"/><path d="M3 10h18"/>',
		'pin'       => '<path d="M12 21s-6-5.2-6-10a6 6 0 0 1 12 0c0 4.8-6 10-6 10z"/><circle cx="12" cy="11" r="2.5"/>',
		'logout'    => '<path d="M14 4h5v16h-5"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
		'chat'      => '<path d="M4 6h16v10H9l-4 3.5V16H4z"/>',
		'phonecall' => '<path d="M6 3h3l1.5 5-2 1.5a12 12 0 0 0 5.5 5.5L15.5 13l5 1.5V18a2.5 2.5 0 0 1-2.7 2.5C9.6 19.6 4.4 14.4 3.5 5.7A2.5 2.5 0 0 1 6 3z"/>',
		'sort'      => '<path d="M7 4v16M7 20l-3-3M7 20l3-3"/><path d="M14 7h7M14 12h5M14 17h3"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		$name = 'box';
	}

	$size = (int) $size;

	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG path data above.
	return sprintf(
		'<svg aria-hidden="true" focusable="false" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">%2$s</svg>',
		$size,
		$paths[ $name ]
	);
}

/**
 * Color-like swatch data for a product card.
 *
 * @param WC_Product $product Product.
 * @return array[] List of [ 'name' => string, 'color' => string ].
 */
function mobile_store_get_product_swatches( $product ) {
	$swatches = array();

	if ( ! $product instanceof WC_Product ) {
		return $swatches;
	}

	foreach ( $product->get_attributes() as $attribute ) {
		$attr_label = $attribute->get_name();
		$attr_slug  = $attribute->is_taxonomy() ? $attribute->get_taxonomy() : sanitize_title( $attr_label );
		if ( false === stripos( $attr_slug, 'color' ) && false === stripos( $attr_label, 'color' )
			&& false === stripos( $attr_label, 'رنگ' ) ) {
			continue;
		}
		foreach ( $attribute->get_options() as $option ) {
			$term        = is_numeric( $option ) ? get_term( (int) $option ) : null;
			$swatches[]  = array(
				'name'  => $term instanceof WP_Term ? $term->name : (string) $option,
				'color' => $term instanceof WP_Term ? (string) get_term_meta( $term->term_id, 'color', true ) : '',
			);
		}
		break;
	}

	return $swatches;
}

/**
 * Render swatch dots for a product card.
 *
 * @param array[] $swatches Swatch data from mobile_store_get_product_swatches().
 * @return void
 */
function mobile_store_render_product_swatches( $swatches ) {
	if ( empty( $swatches ) ) {
		return;
	}
	?>
	<div class="product-card__swatches" aria-label="<?php esc_attr_e( 'رنگ‌های موجود', 'mobile-store' ); ?>">
		<?php foreach ( array_slice( $swatches, 0, 4 ) as $swatch ) : ?>
			<span class="product-card__swatch<?php echo $swatch['color'] ? ' has-color' : ''; ?>"
				<?php echo $swatch['color'] ? 'style="background-color:' . esc_attr( $swatch['color'] ) . ';"' : ''; ?>
				title="<?php echo esc_attr( $swatch['name'] ); ?>"></span>
		<?php endforeach; ?>
		<?php if ( count( $swatches ) > 4 ) : ?>
			<span class="product-card__swatch-more"><?php echo esc_html( mobile_store_fa_number( '+' . ( count( $swatches ) - 4 ) ) ); ?></span>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Product category icon name for a term (term meta with sensible fallback).
 *
 * @param WP_Term $term Category term.
 * @return string Icon key.
 */
function mobile_store_term_icon( $term ) {
	$map = array(
		'mobile'          => 'phone',
		'mobile-phones'   => 'phone',
		'phones'          => 'phone',
		'parts'           => 'chip',
		'mobile-parts'    => 'chip',
		'laptop'          => 'laptop',
		'laptops'         => 'laptop',
		'tablet'          => 'tablet',
		'tablets'         => 'tablet',
		'charger'         => 'plug',
		'shargh'          => 'plug',
		'case'            => 'bag',
		'accessory'       => 'bag',
		'accessories'     => 'bag',
		'headphone'       => 'headphone',
		'headphones'      => 'headphone',
		'watch'           => 'watch',
		'watches'         => 'watch',
		'cable'           => 'cable',
		'hdd'             => 'hdd',
		'speaker'         => 'speaker',
		'camera'          => 'camera',
		'console'         => 'gamepad',
		'gaming'          => 'gamepad',
	);

	$meta = get_term_meta( $term->term_id, 'mobile_store_icon', true );
	if ( is_string( $meta ) && '' !== $meta ) {
		return $meta;
	}

	if ( isset( $map[ $term->slug ] ) ) {
		return $map[ $term->slug ];
	}

	return 'box';
}

/* ------------------------------------------------------------ shop links */

/**
 * Return the shop URL or a sensible fallback.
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
 * My account URL (or login page).
 *
 * @return string
 */
function mobile_store_account_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/' );
}

/**
 * Orders URL.
 *
 * @return string
 */
function mobile_store_orders_url() {
	if ( function_exists( 'wc_get_endpoint_url' ) ) {
		return wc_get_endpoint_url( 'orders', '', mobile_store_account_url() );
	}

	return mobile_store_account_url();
}

/**
 * Cart URL.
 *
 * @return string
 */
function mobile_store_cart_url() {
	if ( function_exists( 'wc_get_cart_url' ) ) {
		return wc_get_cart_url();
	}

	return home_url( '/' );
}

/* ------------------------------------------------------------- site bits */

/**
 * Print the site logo with accessible fallback.
 *
 * @return void
 */
function mobile_store_site_logo() {
	?>
	<div class="ms-brand">
		<a class="ms-brand__link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<span class="ms-brand__name"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
		</a>
	</div>
	<?php
}

/**
 * Render the header search form (product-aware when WooCommerce is active).
 *
 * @return void
 */
function mobile_store_header_search() {
	get_template_part( 'template-parts/search-form' );
}

/**
 * Top-level product categories for the megamenu rail.
 *
 * @return WP_Term[]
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
 * Data for the category megamenu: rail + panels (subcategories and brands).
 *
 * @return array[]
 */
function mobile_store_get_megamenu_data() {
	$cached = get_transient( 'mobile_store_megamenu' );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$data = array();

	foreach ( mobile_store_get_product_categories() as $term ) {
		$children = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'parent'     => $term->term_id,
			'orderby'    => 'term_order',
			'order'      => 'ASC',
		) );
		if ( is_wp_error( $children ) ) {
			$children = array();
		}

		$brands = array();
		if ( taxonomy_exists( 'product_brand' ) ) {
			$brands = get_terms( array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => false,
				'number'     => 18,
			) );
			if ( is_wp_error( $brands ) ) {
				$brands = array();
			}
		}

		$data[] = array(
			'term'     => $term,
			'icon'     => mobile_store_term_icon( $term ),
			'children' => $children,
			'brands'   => $brands,
		);
	}

	set_transient( 'mobile_store_megamenu', $data, 12 * HOUR_IN_SECONDS );

	return $data;
}

/**
 * Clear the megamenu cache when product terms change.
 *
 * @return void
 */
function mobile_store_flush_megamenu_cache() {
	delete_transient( 'mobile_store_megamenu' );
}
add_action( 'edited_product_cat', 'mobile_store_flush_megamenu_cache' );
add_action( 'create_product_cat', 'mobile_store_flush_megamenu_cache' );
add_action( 'delete_product_cat', 'mobile_store_flush_megamenu_cache' );
add_action( 'edited_product_brand', 'mobile_store_flush_megamenu_cache' );
add_action( 'create_product_brand', 'mobile_store_flush_megamenu_cache' );
add_action( 'delete_product_brand', 'mobile_store_flush_megamenu_cache' );

/**
 * Render the megamenu (desktop dropdown / mobile full screen).
 *
 * @return void
 */
function mobile_store_render_megamenu() {
	get_template_part( 'template-parts/megamenu' );
}

/**
 * Current cart item count.
 *
 * @return int
 */
function mobile_store_cart_count() {
	if ( function_exists( 'WC' ) && WC()->cart ) {
		return (int) WC()->cart->get_cart_contents_count();
	}

	return 0;
}

/**
 * Render the mini-cart trigger and panel.
 *
 * @return void
 */
function mobile_store_render_minicart() {
	get_template_part( 'template-parts/minicart' );
}

/**
 * Render the mobile bottom navigation.
 *
 * @return void
 */
function mobile_store_render_bottom_nav() {
	get_template_part( 'template-parts/bottom-nav' );
}

/**
 * Quick-buy label from Customizer.
 *
 * @return string
 */
function mobile_store_quickbuy_label() {
	return get_theme_mod( 'mobile_store_quickbuy_label', __( 'خرید سریع', 'mobile-store' ) );
}

/**
 * Quick-buy URL from Customizer (defaults to the shop).
 *
 * @return string
 */
function mobile_store_quickbuy_url() {
	$url = get_theme_mod( 'mobile_store_quickbuy_url', '' );

	return $url ? $url : mobile_store_shop_url();
}

/**
 * Social profile links.
 *
 * @return array label => url
 */
function mobile_store_social_links() {
	$defaults = array(
		'whatsapp'  => array( 'label' => __( 'واتس‌اپ', 'mobile-store' ), 'icon' => 'chat', 'mod' => 'mobile_store_social_whatsapp' ),
		'telegram'  => array( 'label' => __( 'تلگرام', 'mobile-store' ), 'icon' => 'chat', 'mod' => 'mobile_store_social_telegram' ),
		'instagram' => array( 'label' => __( 'اینستاگرام', 'mobile-store' ), 'icon' => 'camera', 'mod' => 'mobile_store_social_instagram' ),
		'linkedin'  => array( 'label' => __( 'لینکدین', 'mobile-store' ), 'icon' => 'user', 'mod' => 'mobile_store_social_linkedin' ),
	);

	$links = array();
	foreach ( $defaults as $key => $item ) {
		$url = get_theme_mod( $item['mod'], '' );
		if ( $url ) {
			$links[ $key ] = array(
				'label' => $item['label'],
				'icon'  => $item['icon'],
				'url'   => $url,
			);
		}
	}

	return $links;
}

/**
 * Footer menu fallback: real URLs only, no dead links.
 *
 * @return void
 */
function mobile_store_footer_menu_fallback() {
	$items = array(
		array(
			'label' => __( 'فروشگاه', 'mobile-store' ),
			'url'   => mobile_store_shop_url(),
		),
		array(
			'label' => __( 'حساب کاربری', 'mobile-store' ),
			'url'   => mobile_store_account_url(),
		),
		array(
			'label' => __( 'سبد خرید', 'mobile-store' ),
			'url'   => mobile_store_cart_url(),
		),
	);

	// Add real static pages when they exist (created by the employer later).
	foreach ( array( 'about' => __( 'درباره ما', 'mobile-store' ), 'contact' => __( 'تماس با ما', 'mobile-store' ), 'faq' => __( 'سوالات متداول', 'mobile-store' ) ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page instanceof WP_Post ) {
			$items[] = array(
				'label' => $label,
				'url'   => get_permalink( $page ),
			);
		}
	}

	echo '<ul class="ms-footer__menu">';
	foreach ( $items as $item ) {
		printf(
			'<li><a href="%1$s">%2$s</a></li>' . "\n",
			esc_url( $item['url'] ),
			esc_html( $item['label'] )
		);
	}
	echo '</ul>';
}

/**
 * Load a product collection for a home section (kept from the existing theme).
 *
 * @param string $collection Collection name: popular or newest.
 * @param int    $limit      Number of products.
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
 * Render a home page product collection block is handled by inc/home.php
 * and template-parts/home/product-row.php (Phase 2 rebuild).
 */
