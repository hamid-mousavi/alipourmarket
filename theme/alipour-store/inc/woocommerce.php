<?php
/** Minimal WooCommerce page wrappers; detailed shop layouts are a later phase.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Check product archives, including product searches but excluding single products. */
function alipour_is_product_archive() {
	return ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) || ( is_search() && 'product' === get_query_var( 'post_type' ) );
}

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
	if ( alipour_is_category_directory() ) {
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	} elseif ( alipour_is_product_archive() ) {
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	}
}
add_action( 'wp', 'alipour_woocommerce_wrappers' );

function alipour_woocommerce_wrapper_start() {
	echo '<main id="main-content" class="container alipour-content alipour-woocommerce-content">';
}

function alipour_woocommerce_wrapper_end() {
	echo '</main>';
}

/** Identify the unfiltered shop page used as the mobile category directory. */
function alipour_is_category_directory() {
	static $is_directory = null;
	if ( null !== $is_directory ) {
		return $is_directory;
	}

	if ( ! function_exists( 'is_shop' ) || ! is_shop() || is_search() || is_paged() ) {
		$is_directory = false;
		return $is_directory;
	}

	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive query.
		$key = sanitize_key( $key );
		if ( in_array( $key, array( 'orderby', 'min_price', 'max_price', 'rating_filter', 'product_brand', 'filter_product_brand', 'alipour_products' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			$is_directory = false;
			return $is_directory;
		}
	}

	$categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'pad_counts' => true,
			'fields'     => 'ids',
			'number'     => 1,
		)
	);

	$is_directory = ! is_wp_error( $categories ) && ! empty( $categories );
	return $is_directory;
}

/** Force WooCommerce's category-only loop on the unfiltered shop directory. */
function alipour_shop_category_directory_mode( $display_type ) {
	return alipour_is_category_directory() ? 'subcategories' : $display_type;
}
add_filter( 'option_woocommerce_shop_page_display', 'alipour_shop_category_directory_mode' );

/** Render the category and brand directory through WooCommerce's loop hooks. */
function alipour_shop_category_directory_markup( $loop_html ) {
	if ( ! alipour_is_category_directory() ) {
		return $loop_html;
	}

	$categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'pad_counts' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $categories ) ) {
		return $loop_html;
	}
	$brands_by_category = function_exists( 'alipour_get_category_brands' ) ? alipour_get_category_brands( wp_list_pluck( $categories, 'term_id' ) ) : array();

	wc_set_loop_prop( 'total', 0 );
	wc_set_loop_prop( 'total_pages', 0 );
	global $wp_query;
	if ( $wp_query instanceof WP_Query && $wp_query->is_main_query() ) {
		$wp_query->post_count    = 0;
		$wp_query->max_num_pages = 0;
	}

	ob_start();
	get_template_part( 'template-parts/woo/category-directory', null, array( 'categories' => $categories, 'brands_by_category' => $brands_by_category ) );
	return (string) ob_get_clean();
}
add_filter( 'woocommerce_product_loop_start', 'alipour_shop_category_directory_markup', 20 );

/** The category directory replaces WooCommerce's opening product list wrapper. */
function alipour_shop_category_directory_loop_end( $loop_html ) {
	return alipour_is_category_directory() ? '' : $loop_html;
}
add_filter( 'woocommerce_product_loop_end', 'alipour_shop_category_directory_loop_end', 20 );

/** Use a Persian title for the shop's category landing screen. */
function alipour_shop_category_directory_title( $title ) {
	return alipour_is_category_directory() ? __( 'دسته‌بندی محصولات', 'alipour-store' ) : $title;
}
add_filter( 'woocommerce_page_title', 'alipour_shop_category_directory_title' );

/** Show horizontally scrollable top-level categories above product archives. */
function alipour_woocommerce_archive_category_tabs() {
	if ( ! alipour_is_product_archive() || alipour_is_category_directory() ) {
		return;
	}

	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'pad_counts' => true, 'number' => 24 ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	$active_root_id = 0;
	if ( is_product_category() ) {
		$current = get_queried_object();
		if ( $current instanceof WP_Term ) {
			$ancestors      = get_ancestors( $current->term_id, 'product_cat', 'taxonomy' );
			$active_root_id = $ancestors ? (int) end( $ancestors ) : (int) $current->term_id;
		}
	}
	?>
	<nav class="cat-mobile-tabs" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'alipour-store' ); ?>">
		<?php foreach ( $terms as $term ) : ?>
			<?php
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$is_active = $active_root_id === (int) $term->term_id;
			?>
			<a class="cat-mobile-tabs__item<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>" data-alipour-prefetch="true" <?php echo $is_active ? 'aria-current="' . ( is_product_category( $term->term_id ) ? 'page' : 'location' ) . '"' : ''; ?>>
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
				<span><?php echo esc_html( $term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}
add_action( 'woocommerce_before_main_content', 'alipour_woocommerce_archive_category_tabs', 12 );

/** Read a comma-separated WooCommerce filter parameter as validated values. */
function alipour_archive_filter_values( $key, $numeric = false ) {
	if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
		return array();
	}

	$value = wc_clean( wp_unslash( $_GET[ $key ] ) );
	if ( ! is_string( $value ) || '' === $value ) {
		return array();
	}

	$values = explode( ',', $value );
	$values = $numeric ? array_map( 'absint', $values ) : array_map( 'sanitize_title', $values );
	return array_values( array_unique( array_filter( $values ) ) );
}

/** Toggle one native WooCommerce filter value and return to the first result page. */
function alipour_archive_filter_url( $key, $value, $query_type_key = '' ) {
	$numeric = 'filter_product_brand' === $key;
	$value   = $numeric ? (string) absint( $value ) : sanitize_title( $value );
	$values  = alipour_archive_filter_values( $key, $numeric );

	if ( in_array( $numeric ? absint( $value ) : $value, $values, true ) ) {
		$values = array_values( array_diff( $values, array( $numeric ? absint( $value ) : $value ) ) );
	} else {
		$values[] = $numeric ? absint( $value ) : $value;
	}

	$url = get_pagenum_link( 1, false );
	if ( $values ) {
		$url = add_query_arg( $key, implode( ',', $values ), $url );
	} else {
		$url = remove_query_arg( $key, $url );
	}

	if ( $query_type_key ) {
		$url = $values ? add_query_arg( $query_type_key, 'or', $url ) : remove_query_arg( $query_type_key, $url );
	}
	if ( 'filter_product_brand' === $key && ! $values ) {
		$url = remove_query_arg( 'filtering', $url );
	}

	return $url;
}

/** Capture one native WooCommerce layered-navigation widget for a filter sheet. */
function alipour_archive_filter_widget_output( $widget_class, $instance ) {
	if ( ! class_exists( $widget_class ) ) {
		return '';
	}

	ob_start();
	the_widget(
		$widget_class,
		$instance,
		array(
			'before_widget' => '<div class="archive-filter-sheet__widget">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="screen-reader-text">',
			'after_title'   => '</h3>',
		)
	);

	return trim( (string) ob_get_clean() );
}

/** Find the configured global WooCommerce attribute used for product colour. */
function alipour_archive_colour_attribute() {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) || ! function_exists( 'alipour_is_colour_attribute' ) ) {
		return false;
	}

	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		if ( taxonomy_exists( $taxonomy ) && alipour_is_colour_attribute( $taxonomy, $attribute->attribute_label ) ) {
			return $attribute;
		}
	}

	return false;
}

/** Render archive filter chips, native layered-nav options and removable selections. */
function alipour_render_archive_filter_toolbar() {
	if ( ! alipour_is_product_archive() || alipour_is_category_directory() ) {
		return;
	}

	$brand_widget = taxonomy_exists( 'product_brand' ) ? alipour_archive_filter_widget_output(
		'WC_Widget_Brand_Nav',
		array( 'title' => '', 'display_type' => 'list' )
	) : '';
	$colour_attribute = alipour_archive_colour_attribute();
	$colour_taxonomy  = $colour_attribute ? wc_attribute_taxonomy_name( $colour_attribute->attribute_name ) : '';
	$colour_filter    = $colour_attribute ? wc_attribute_taxonomy_slug( $colour_attribute->attribute_name ) : '';
	$colour_widget    = $colour_attribute ? alipour_archive_filter_widget_output(
		'WC_Widget_Layered_Nav',
		array(
			'title'        => '',
			'attribute'    => $colour_attribute->attribute_name,
			'display_type' => 'list',
			'query_type'   => 'or',
		)
	) : '';

	$orderby_options = apply_filters(
		'woocommerce_catalog_orderby',
		array(
			'menu_order' => __( 'مرتب‌سازی پیش‌فرض', 'alipour-store' ),
			'popularity' => __( 'مرتب‌سازی بر اساس محبوبیت', 'alipour-store' ),
			'rating'     => __( 'مرتب‌سازی بر اساس امتیاز', 'alipour-store' ),
			'date'       => __( 'مرتب‌سازی بر اساس جدیدترین', 'alipour-store' ),
			'price'      => __( 'مرتب‌سازی بر اساس ارزان‌ترین', 'alipour-store' ),
			'price-desc' => __( 'مرتب‌سازی بر اساس گران‌ترین', 'alipour-store' ),
		)
	);
	$default_orderby = is_search() ? 'relevance' : apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', '' ) );
	$default_orderby = $default_orderby ? $default_orderby : 'menu_order';
	if ( is_search() ) {
		$orderby_options = array_merge( array( 'relevance' => __( 'مرتب‌سازی بر اساس ارتباط', 'alipour-store' ) ), $orderby_options );
		unset( $orderby_options['menu_order'] );
	}
	if ( ! $orderby_options ) {
		$orderby_options = array( 'menu_order' => __( 'مرتب‌سازی پیش‌فرض', 'alipour-store' ) );
	}
	if ( ! isset( $orderby_options[ $default_orderby ] ) ) {
		reset( $orderby_options );
		$default_orderby = (string) key( $orderby_options );
	}
	$current_orderby = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : $default_orderby;
	if ( ! isset( $orderby_options[ $current_orderby ] ) ) {
		$current_orderby = $default_orderby;
	}

	$brand_ids            = alipour_archive_filter_values( 'filter_product_brand', true );
	$colour_slugs         = $colour_filter ? alipour_archive_filter_values( 'filter_' . $colour_filter ) : array();
	$selected_brands      = $brand_ids ? get_terms( array( 'taxonomy' => 'product_brand', 'include' => $brand_ids, 'hide_empty' => false ) ) : array();
	$selected_colour_terms = $colour_taxonomy && $colour_slugs ? get_terms( array( 'taxonomy' => $colour_taxonomy, 'slug' => $colour_slugs, 'hide_empty' => false ) ) : array();
	if ( is_wp_error( $selected_brands ) ) {
		$selected_brands = array();
	}
	if ( is_wp_error( $selected_colour_terms ) ) {
		$selected_colour_terms = array();
	}

	$brand_count = count( $brand_ids );
	$colour_count = count( $colour_slugs );
	?>
	<section class="archive-filter-toolbar" aria-label="<?php esc_attr_e( 'فیلتر و مرتب‌سازی محصولات', 'alipour-store' ); ?>">
		<div class="archive-filter-toolbar__chips" role="group" aria-label="<?php esc_attr_e( 'گزینه‌های فیلتر', 'alipour-store' ); ?>">
			<button type="button" class="archive-filter-chip" data-filter-sheet-open="archive-sort-sheet" aria-haspopup="dialog" aria-controls="archive-sort-sheet" aria-expanded="false">
				<span><?php esc_html_e( 'مرتب‌سازی', 'alipour-store' ); ?></span>
				<span class="archive-filter-chip__value"><?php echo esc_html( $orderby_options[ $current_orderby ] ); ?></span>
			</button>
			<?php if ( $brand_widget || $brand_count ) : ?>
				<button type="button" class="archive-filter-chip" data-filter-sheet-open="archive-brand-sheet" aria-haspopup="dialog" aria-controls="archive-brand-sheet" aria-expanded="false">
					<span><?php esc_html_e( 'برند', 'alipour-store' ); ?></span>
					<?php if ( $brand_count ) : ?><span class="archive-filter-chip__count"><?php echo esc_html( number_format_i18n( $brand_count ) ); ?></span><?php endif; ?>
				</button>
			<?php endif; ?>
			<?php if ( $colour_widget || $colour_count ) : ?>
				<button type="button" class="archive-filter-chip" data-filter-sheet-open="archive-colour-sheet" aria-haspopup="dialog" aria-controls="archive-colour-sheet" aria-expanded="false">
					<span><?php esc_html_e( 'رنگ', 'alipour-store' ); ?></span>
					<?php if ( $colour_count ) : ?><span class="archive-filter-chip__count"><?php echo esc_html( number_format_i18n( $colour_count ) ); ?></span><?php endif; ?>
				</button>
			<?php endif; ?>
		</div>

		<?php if ( $selected_brands || $selected_colour_terms ) : ?>
			<div class="archive-filter-active" aria-label="<?php esc_attr_e( 'فیلترهای فعال', 'alipour-store' ); ?>">
				<?php foreach ( $selected_brands as $brand ) : ?>
					<a class="archive-filter-active__item" href="<?php echo esc_url( alipour_archive_filter_url( 'filter_product_brand', $brand->term_id ) ); ?>">
						<span><?php echo esc_html( sprintf( __( 'برند: %s', 'alipour-store' ), $brand->name ) ); ?></span>
						<span aria-hidden="true">×</span>
						<span class="screen-reader-text"><?php esc_html_e( 'حذف این فیلتر', 'alipour-store' ); ?></span>
					</a>
				<?php endforeach; ?>
				<?php foreach ( $selected_colour_terms as $colour_term ) : ?>
					<a class="archive-filter-active__item" href="<?php echo esc_url( alipour_archive_filter_url( 'filter_' . $colour_filter, $colour_term->slug, 'query_type_' . $colour_filter ) ); ?>">
						<span><?php echo esc_html( sprintf( __( 'رنگ: %s', 'alipour-store' ), $colour_term->name ) ); ?></span>
						<span aria-hidden="true">×</span>
						<span class="screen-reader-text"><?php esc_html_e( 'حذف این فیلتر', 'alipour-store' ); ?></span>
					</a>
				<?php endforeach; ?>
				<a class="archive-filter-active__clear" href="<?php echo esc_url( alipour_shop_filter_reset_url() ); ?>"><?php esc_html_e( 'پاک‌کردن همه', 'alipour-store' ); ?></a>
			</div>
		<?php endif; ?>

		<dialog id="archive-sort-sheet" class="archive-filter-sheet" aria-labelledby="archive-sort-title">
			<div class="archive-filter-sheet__header">
				<h2 id="archive-sort-title"><?php esc_html_e( 'مرتب‌سازی', 'alipour-store' ); ?></h2>
				<button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button>
			</div>
			<ul class="archive-filter-sheet__list">
				<?php foreach ( $orderby_options as $orderby => $label ) : ?>
					<?php $sort_url = $orderby === $default_orderby ? remove_query_arg( 'orderby', get_pagenum_link( 1, false ) ) : add_query_arg( 'orderby', $orderby, get_pagenum_link( 1, false ) ); ?>
					<li><a class="archive-filter-sheet__option<?php echo $orderby === $current_orderby ? ' is-selected' : ''; ?>" href="<?php echo esc_url( $sort_url ); ?>" <?php echo $orderby === $current_orderby ? 'aria-current="true"' : ''; ?>><span><?php echo esc_html( $label ); ?></span><?php if ( $orderby === $current_orderby ) : ?><span aria-hidden="true">✓</span><?php endif; ?></a></li>
				<?php endforeach; ?>
			</ul>
		</dialog>

		<?php if ( $brand_widget || $brand_count ) : ?>
			<dialog id="archive-brand-sheet" class="archive-filter-sheet" aria-labelledby="archive-brand-title">
				<div class="archive-filter-sheet__header">
					<h2 id="archive-brand-title"><?php esc_html_e( 'فیلتر بر اساس برند', 'alipour-store' ); ?></h2>
					<button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button>
				</div>
				<div class="archive-filter-sheet__content"><?php echo $brand_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's native widget escapes its terms and URLs. ?></div>
			</dialog>
		<?php endif; ?>

		<?php if ( $colour_widget || $colour_count ) : ?>
			<dialog id="archive-colour-sheet" class="archive-filter-sheet" aria-labelledby="archive-colour-title">
				<div class="archive-filter-sheet__header">
					<h2 id="archive-colour-title"><?php esc_html_e( 'فیلتر بر اساس رنگ', 'alipour-store' ); ?></h2>
					<button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button>
				</div>
				<div class="archive-filter-sheet__content"><?php echo $colour_widget; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's native widget escapes its terms and URLs. ?></div>
			</dialog>
		<?php endif; ?>
	</section>
	<?php
}
add_action( 'woocommerce_shop_loop_header', 'alipour_render_archive_filter_toolbar', 15 );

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
	foreach ( array_keys( $_GET ) as $raw_key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter links do not change data.
		$key = sanitize_key( $raw_key );
		if ( in_array( $key, array( 'min_price', 'max_price', 'rating_filter' ), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
			$keys[] = $raw_key;
		}
	}
	if ( ! $keys ) {
		return '';
	}
	$keys[] = 'filtering';
	return remove_query_arg( $keys, get_pagenum_link( 1, false ) );
}

/** Render widgets and a clear link, including when the filters return no products. */
function alipour_show_shop_filters() {
	if ( alipour_is_category_directory() || ! is_active_sidebar( 'alipour-shop-filters' ) ) {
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

/** Match FlexSlider's movement to the LTR gallery viewport on product pages. */
function alipour_woocommerce_gallery_carousel_options( $options ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$options['rtl'] = false;
	}
	return $options;
}
add_filter( 'woocommerce_single_product_carousel_options', 'alipour_woocommerce_gallery_carousel_options' );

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

/** Render the current cart quantity for both header cart links. */
function alipour_cart_count_badge() {
	$woocommerce = function_exists( 'WC' ) ? WC() : null;
	$count       = is_object( $woocommerce ) && isset( $woocommerce->cart ) && $woocommerce->cart ? $woocommerce->cart->get_cart_contents_count() : 0;
	$count       = absint( $count );

	return sprintf(
		'<span class="site-header__cart-count"%1$s>%2$s</span>',
		$count ? '' : ' hidden',
		esc_html( number_format_i18n( $count ) )
	);
}

/** Keep the count current after WooCommerce AJAX add/remove actions. */
function alipour_cart_count_fragment( $fragments ) {
	$fragments['span.site-header__cart-count'] = alipour_cart_count_badge();
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'alipour_cart_count_fragment' );
