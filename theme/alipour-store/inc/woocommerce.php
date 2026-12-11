<?php
/** Minimal WooCommerce page wrappers; detailed shop layouts are a later phase.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Keep WooCommerce templates and their hooks, but use the theme's container. */
function alipour_woocommerce_wrappers() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	add_action( 'woocommerce_before_main_content', 'alipour_woocommerce_wrapper_start', 10 );
	add_action( 'woocommerce_after_main_content', 'alipour_woocommerce_wrapper_end', 10 );
	// The theme has no shop sidebar yet. Avoid WordPress's unrelated fallback sidebar.
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
}
add_action( 'wp', 'alipour_woocommerce_wrappers' );

function alipour_woocommerce_wrapper_start() {
	echo '<main id="main-content" class="container alipour-content alipour-woocommerce-content">';
}

function alipour_woocommerce_wrapper_end() {
	echo '</main>';
}

/** Real category links, corresponding to the prototype's mobile shortcuts. */
function alipour_woocommerce_mobile_categories() {
	if ( ! ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'number' => 12 ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	?>
	<nav class="cat-mobile-tabs" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'alipour-store' ); ?>">
		<?php foreach ( $terms as $term ) : ?>
			<?php
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			// The tile shows the category image the owner set in WooCommerce;
			// there is deliberately no generic icon when a category has none.
			$thumbnail_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			// A 56px tile does not need the 300px loop image; the square thumbnail
			// size keeps the strip light on a phone connection.
			$term_image   = $thumbnail_id ? wp_get_attachment_image(
				$thumbnail_id,
				'thumbnail',
				false,
				array(
					'class'    => 'cat-mobile-tabs__image',
					'alt'      => '',
					'loading'  => 'lazy',
					'decoding' => 'async',
					'sizes'    => '56px',
				)
			) : '';
			// mbstring is not guaranteed; substr() is safe for the first letter.
			$initial      = function_exists( 'mb_substr' ) ? mb_substr( $term->name, 0, 1 ) : substr( $term->name, 0, 1 );
			$is_current   = is_product_category( $term->term_id );
			?>
			<a class="cat-mobile-tabs__item<?php echo $is_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>>
				<span class="cat-mobile-tabs__thumb" aria-hidden="true">
					<?php echo $term_image ? wp_kses_post( $term_image ) : '<span class="cat-mobile-tabs__initial">' . esc_html( $initial ) . '</span>'; ?>
				</span>
				<span><?php echo esc_html( $term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}
add_action( 'woocommerce_before_main_content', 'alipour_woocommerce_mobile_categories', 12 );

/** Optional area for the store owner's real WooCommerce filter widgets. */
function alipour_register_shop_filters() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	register_sidebar(
		array(
			'name'          => __( 'فیلترهای فروشگاه', 'alipour-store' ),
			'id'            => 'alipour-shop-filters',
			'description'   => __( 'ابزارک‌های فیلتر ووکامرس را در این قسمت قرار دهید.', 'alipour-store' ),
			'before_widget' => '<section id="%1$s" class="shop-filter-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="shop-filter-widget__title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'alipour_register_shop_filters' );

/** Build a link that clears WooCommerce's native filters while keeping other query arguments. */
function alipour_shop_filter_reset_url() {
	$keys = array();
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter links do not change data.
		$key = sanitize_key( $key );
		if ( in_array( $key, array( 'min_price', 'max_price', 'rating_filter' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			$keys[] = $key;
		}
	}
	return $keys ? remove_query_arg( $keys, get_pagenum_link( 1, false ) ) : '';
}

/** Render widgets and a clear link, including when the filters return no products. */
function alipour_show_shop_filters() {
	if ( ! is_active_sidebar( 'alipour-shop-filters' ) ) {
		return;
	}
	ob_start();
	dynamic_sidebar( 'alipour-shop-filters' );
	$widgets   = ob_get_clean();
	$reset_url = alipour_shop_filter_reset_url();
	if ( '' === trim( $widgets ) && ! $reset_url ) {
		return;
	}
	?>
	<aside class="shop-filters" aria-label="<?php esc_attr_e( 'فیلتر محصولات', 'alipour-store' ); ?>">
		<?php if ( '' !== trim( $widgets ) ) : ?>
		<details>
			<summary class="shop-filters__toggle"><?php esc_html_e( 'فیلتر محصولات', 'alipour-store' ); ?></summary>
			<div class="shop-filters__widgets"><?php echo $widgets; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Registered widgets render their own output. ?></div>
		</details>
		<?php endif; ?>
		<?php if ( $reset_url ) : ?><a class="shop-filters__reset" href="<?php echo esc_url( $reset_url ); ?>"><?php esc_html_e( 'پاک‌کردن فیلترهای ووکامرس', 'alipour-store' ); ?></a><?php endif; ?>
	</aside>
	<?php
}
add_action( 'woocommerce_shop_loop_header', 'alipour_show_shop_filters', 20 );

/**
 * Match FlexSlider's movement to the LTR gallery viewport on product pages and
 * make swiping feel immediate on touch screens.
 *
 * `smoothHeight` is the main source of jank here: it re-measures the slide on
 * every transition. The gallery images are locked to a 1:1 box, so the height
 * never changes and the measurement can safely go. `useCSS` swaps jQuery's
 * per-frame animation for a GPU-friendly CSS transform, and a shorter duration
 * makes a swipe feel like it followed the finger.
 */
function alipour_woocommerce_gallery_carousel_options( $options ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$options['rtl']            = false;
		$options['useCSS']         = true;
		$options['smoothHeight']   = false;
		$options['animation']      = 'slide';
		$options['animationSpeed'] = 240;
		$options['touch']          = true;
		$options['swipe']          = true;
		$options['animationLoop']  = true;
	}
	return $options;
}
add_filter( 'woocommerce_single_product_carousel_options', 'alipour_woocommerce_gallery_carousel_options' );

/**
 * Open no image when the main product photo is clicked.
 *
 * WooCommerce wraps every gallery image in an anchor to the full-size file.
 * Without the lightbox script that anchor navigates to a bare image, which is
 * never useful on a product page. The anchor is unwrapped while the image
 * markup itself stays exactly as WooCommerce rendered it.
 */
function alipour_remove_gallery_image_link( $html ) {
	if ( ! is_string( $html ) ) {
		return $html;
	}
	// Only rewrite the predictable shape WooCommerce prints for a photo: one
	// wrapper div, one anchor, one image. A video thumbnail or a third-party
	// customisation keeps whatever markup it shipped.
	if ( false === strpos( $html, 'woocommerce-product-gallery__image' ) || 1 !== substr_count( $html, '<a ' ) || 1 !== substr_count( $html, '</a>' ) ) {
		return $html;
	}
	$unwrapped = preg_replace( '#<a\s[^>]*>#', '', $html, 1 );
	$unwrapped = null === $unwrapped ? $html : str_replace( '</a>', '', $unwrapped );
	return $unwrapped;
}
add_filter( 'woocommerce_single_product_image_thumbnail_html', 'alipour_remove_gallery_image_link' );

/**
 * Reveal the unmodified WooCommerce gallery early only when it contains one
 * ordinary image. A multi-image gallery must still wait for FlexSlider to
 * arrange its slides, and custom gallery templates/filters keep their timing.
 */
function alipour_reveal_single_gallery_image() {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wp_print_inline_script_tag' ) || 20 !== has_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images' ) ) {
		return;
	}
	if (
		locate_template( array( 'woocommerce/single-product/product-image.php', 'single-product/product-image.php' ) ) ||
		false !== has_filter( 'woocommerce_template_path' ) ||
		false !== has_filter( 'woocommerce_locate_template' ) ||
		false !== has_filter( 'wc_get_template' ) ||
		false !== has_filter( 'woocommerce_single_product_image_gallery_classes' ) ||
		false !== has_filter( 'woocommerce_single_product_image_thumbnail_html' ) ||
		! apply_filters( 'alipour_early_single_gallery_image', true )
	) {
		return;
	}
	$script = <<<'JS'
(function () {
  var gallery = document.querySelector('.alipour-woocommerce-content > div.product > .woocommerce-product-gallery--with-images');
  if (!gallery || gallery.style.opacity !== '0') return;
  var wrapper = gallery.querySelector('.woocommerce-product-gallery__wrapper');
  if (!wrapper || wrapper.parentElement !== gallery || wrapper.children.length !== 1) return;
  var slide = wrapper.firstElementChild;
  if (slide.classList.contains('woocommerce-product-gallery__image') && !slide.classList.contains('woocommerce-product-gallery__image--placeholder') && slide.querySelector('img.wp-post-image') && !slide.querySelector('video, iframe, object')) gallery.style.opacity = '1';
}());
JS;
	wp_print_inline_script_tag( $script, array( 'id' => 'alipour-early-gallery-js' ) );
}
add_action( 'woocommerce_before_single_product_summary', 'alipour_reveal_single_gallery_image', 21 );

/** Keep stock states factual while retaining WooCommerce's normal loop hooks. */
function alipour_woocommerce_loop_stock() {
	global $product;
	if ( $product instanceof WC_Product && ! $product->is_in_stock() ) {
		echo '<span class="alipour-loop-stock">' . esc_html__( 'ناموجود', 'alipour-store' ) . '</span>';
	}
}
add_action( 'woocommerce_after_shop_loop_item_title', 'alipour_woocommerce_loop_stock', 11 );

/** Match the prototype's desktop grid without changing the page size. */
function alipour_woocommerce_loop_columns( $columns ) {
	return function_exists( 'is_woocommerce' ) && is_woocommerce() ? 6 : $columns;
}
add_filter( 'loop_shop_columns', 'alipour_woocommerce_loop_columns' );
