<?php
/** Quick-buy shortcode for WooCommerce products and variations.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Whether the current singular page contains the quick-buy shortcode. */
function alipour_is_quick_buy_page() {
	$page = get_queried_object();
	return is_singular() && $page instanceof WP_Post && has_shortcode( $page->post_content, 'alipour_quick_buy' );
}

/** Find or create the published page that hosts the quick-buy shortcode. */
function alipour_quick_buy_page_id() {
	$page_id = absint( get_option( 'alipour_quick_buy_page_id', 0 ) );
	if ( $page_id ) {
		$page = get_post( $page_id );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status && has_shortcode( $page->post_content, 'alipour_quick_buy' ) ) {
			return $page_id;
		}
	}

	$pages = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'posts_per_page'         => 20,
			's'                      => 'alipour_quick_buy',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	foreach ( $pages as $candidate_id ) {
		$candidate = get_post( $candidate_id );
		if ( $candidate instanceof WP_Post && has_shortcode( $candidate->post_content, 'alipour_quick_buy' ) ) {
			update_option( 'alipour_quick_buy_page_id', (int) $candidate_id, false );
			return (int) $candidate_id;
		}
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		return 0;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => __( 'خرید سریع', 'alipour-store' ),
			'post_name'      => 'quick-buy',
			'post_content'   => '[alipour_quick_buy]',
			'post_author'    => 0,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		),
		true
	);
	if ( is_wp_error( $page_id ) || ! $page_id ) {
		$error_message = is_wp_error( $page_id ) ? $page_id->get_error_message() : __( 'WordPress returned no page ID.', 'alipour-store' );
		error_log( 'Alipour Store could not create the quick-buy page: ' . $error_message );
		return 0;
	}

	update_option( 'alipour_quick_buy_page_id', (int) $page_id, false );
	return (int) $page_id;
}

/** Return the URL of the published quick-buy page, when available. */
function alipour_quick_buy_page_url() {
	$page_id = alipour_quick_buy_page_id();
	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/** Load the catalog, filter-sheet and quick-buy assets only on shortcode pages. */
function alipour_quick_buy_enqueue_assets() {
	if ( ! alipour_is_quick_buy_page() || ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$filters_script = '/assets/js/woo-archive-filters.js';
	wp_enqueue_script( 'alipour-woo-archive-filters', get_theme_file_uri( $filters_script ), array(), (string) filemtime( get_theme_file_path( $filters_script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );

	$script = '/assets/js/quick-buy.js';
	wp_enqueue_script( 'alipour-quick-buy', get_theme_file_uri( $script ), array(), (string) filemtime( get_theme_file_path( $script ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'alipour-quick-buy',
		'alipourQuickBuy',
		array(
			'ajaxUrl'       => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '',
			'cartUrl'       => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'addingLabel'   => __( 'در حال افزودن…', 'alipour-store' ),
			'addedLabel'    => __( 'به سبد خرید اضافه شد.', 'alipour-store' ),
			'cartLinkLabel' => __( 'مشاهدهٔ سبد خرید', 'alipour-store' ),
			'errorLabel'    => __( 'افزودن به سبد خرید انجام نشد. دوباره تلاش کنید.', 'alipour-store' ),
			'productLabel'  => __( 'مشاهدهٔ محصول', 'alipour-store' ),
			'networkLabel'  => __( 'ارتباط با فروشگاه برقرار نشد. اتصال را بررسی و دوباره تلاش کنید.', 'alipour-store' ),
		)
	);

	$style = '/assets/css/pages/quick-buy.css';
	wp_enqueue_style( 'alipour-quick-buy', get_theme_file_uri( $style ), array( 'alipour-woo-products' ), (string) filemtime( get_theme_file_path( $style ) ) );
}
add_action( 'wp_enqueue_scripts', 'alipour_quick_buy_enqueue_assets', 20 );

/** Get the requested top-level category, or a validation error for an invalid ID. */
function alipour_quick_buy_requested_category() {
	if ( ! isset( $_GET['quick_buy_cat'] ) ) {
		return false;
	}
	if ( ! is_string( $_GET['quick_buy_cat'] ) ) {
		return new WP_Error( 'invalid_quick_buy_category', __( 'دسته‌بندی انتخاب‌شده معتبر نیست.', 'alipour-store' ) );
	}

	$term_id = absint( wp_unslash( $_GET['quick_buy_cat'] ) );
	$term    = $term_id ? get_term( $term_id, 'product_cat' ) : false;
	if ( ! $term instanceof WP_Term || 'product_cat' !== $term->taxonomy || 0 !== (int) $term->parent ) {
		return new WP_Error( 'invalid_quick_buy_category', __( 'دسته‌بندی انتخاب‌شده معتبر نیست.', 'alipour-store' ) );
	}

	return $term;
}

/** Read the quick-buy pagination parameter without changing WordPress page queries. */
function alipour_quick_buy_requested_page() {
	if ( ! isset( $_GET['quick_buy_page'] ) || ! is_string( $_GET['quick_buy_page'] ) ) {
		return 1;
	}
	return max( 1, absint( wp_unslash( $_GET['quick_buy_page'] ) ) );
}

/** Build a filter URL that always returns to the first quick-buy result page. */
function alipour_quick_buy_filter_url( $key, $value, $query_type_key = '' ) {
	return remove_query_arg( 'quick_buy_page', alipour_archive_filter_url( $key, $value, $query_type_key ) );
}

/** Build the short list of supported sort choices for the quick-buy screen. */
function alipour_quick_buy_orderby_options() {
	$options = apply_filters(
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
	return $options ? $options : array( 'menu_order' => __( 'مرتب‌سازی پیش‌فرض', 'alipour-store' ) );
}

/** Merge selected terms so active filters remain removable if outside current options. */
function alipour_quick_buy_merge_terms( $available, $selected ) {
	$terms = array();
	foreach ( array_merge( is_array( $available ) ? $available : array(), is_array( $selected ) ? $selected : array() ) as $term ) {
		if ( $term instanceof WP_Term ) {
			$terms[ (int) $term->term_id ] = $term;
		}
	}
	$terms = array_values( $terms );
	usort(
		$terms,
		static function ( $first, $second ) {
			return strcasecmp( $first->name, $second->name );
		}
	);
	return $terms;
}

/** Resolve category-aware brand options and the active brand terms. */
function alipour_quick_buy_brand_terms( $category_id, $brand_ids ) {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return array( array(), array() );
	}

	if ( $category_id && function_exists( 'alipour_get_category_brands' ) ) {
		$by_category = alipour_get_category_brands( array( $category_id ) );
		$available   = isset( $by_category[ $category_id ] ) ? $by_category[ $category_id ] : array();
	} else {
		$available = get_terms(
			array(
				'taxonomy'   => 'product_brand',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
	}

	$selected = $brand_ids ? get_terms( array( 'taxonomy' => 'product_brand', 'include' => $brand_ids, 'hide_empty' => false ) ) : array();
	return array( alipour_quick_buy_merge_terms( $available, $selected ), is_wp_error( $selected ) ? array() : $selected );
}

/** Build a product query using WooCommerce's visibility, stock and ordering rules. */
function alipour_quick_buy_product_query( $category_id, $colour_taxonomy, $colour_filter ) {
	$brand_ids    = function_exists( 'alipour_archive_filter_values' ) ? alipour_archive_filter_values( 'filter_product_brand', true ) : array();
	$colour_slugs = $colour_filter && function_exists( 'alipour_archive_filter_values' ) ? alipour_archive_filter_values( 'filter_' . $colour_filter ) : array();
	$tax_query    = array(
		'relation' => 'AND',
		array(
			'taxonomy' => 'product_type',
			'field'    => 'slug',
			'terms'    => array( 'simple', 'variable' ),
			'operator' => 'IN',
		),
	);

	if ( $category_id ) {
		$tax_query[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => array( $category_id ),
			'include_children' => true,
		);
	}
	if ( $brand_ids && taxonomy_exists( 'product_brand' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'term_id',
			'terms'    => $brand_ids,
			'operator' => 'IN',
		);
	}
	if ( $colour_slugs && $colour_taxonomy && taxonomy_exists( $colour_taxonomy ) ) {
		$tax_query[] = array(
			'taxonomy' => $colour_taxonomy,
			'field'    => 'slug',
			'terms'    => $colour_slugs,
			'operator' => 'IN',
		);
	}

	if ( isset( WC()->query ) ) {
		$tax_query = WC()->query->get_tax_query( $tax_query, false );
		$meta_query = WC()->query->get_meta_query();
	} else {
		$meta_query = array();
	}

	$options        = alipour_quick_buy_orderby_options();
	$default_order  = apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
	$default_order  = isset( $options[ $default_order ] ) ? $default_order : 'menu_order';
	$requested_order = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : $default_order;
	$orderby        = isset( $options[ $requested_order ] ) ? $requested_order : $default_order;
	$page_number    = alipour_quick_buy_requested_page();
	$ordering_args  = isset( WC()->query ) ? WC()->query->get_catalog_ordering_args( $orderby ) : array( 'orderby' => 'menu_order title', 'order' => 'ASC' );

	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => 12,
		'paged'               => $page_number,
		'ignore_sticky_posts' => true,
		'tax_query'           => $tax_query,
		'meta_query'          => $meta_query,
	);
	$args = array_merge( $args, $ordering_args );
	if ( empty( $args['meta_key'] ) ) {
		unset( $args['meta_key'] );
	}

	$wc_query        = isset( WC()->query ) ? WC()->query : false;
	$ordering_filter = false;
	if ( $wc_query ) {
		if ( 'price' === $orderby || 'price-desc' === $orderby ) {
			$ordering_filter = array( $wc_query, 'price-desc' === $orderby ? 'order_by_price_desc_post_clauses' : 'order_by_price_asc_post_clauses' );
		} elseif ( 'popularity' === $orderby ) {
			$ordering_filter = array( $wc_query, 'order_by_popularity_post_clauses' );
		} elseif ( 'rating' === $orderby ) {
			$ordering_filter = array( $wc_query, 'order_by_rating_post_clauses' );
		}
	}

	try {
		$query = new WP_Query( $args );
	} finally {
		if ( $ordering_filter ) {
			remove_filter( 'posts_clauses', $ordering_filter );
		}
	}

	return array( $query, $orderby, $options, $default_order, $brand_ids, $colour_slugs );
}

/** Render top-level category tabs for the quick-buy page. */
function alipour_quick_buy_category_tabs( $categories, $active_category_id, $base_url ) {
	if ( is_wp_error( $categories ) || ! $categories ) {
		return;
	}
	?>
	<nav class="cat-mobile-tabs quick-buy__category-tabs" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'alipour-store' ); ?>">
		<a class="cat-mobile-tabs__item<?php echo $active_category_id ? '' : ' is-active'; ?>" href="<?php echo esc_url( $base_url ); ?>" <?php echo $active_category_id ? '' : 'aria-current="page"'; ?>>
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
			<span><?php esc_html_e( 'همه', 'alipour-store' ); ?></span>
		</a>
		<?php foreach ( $categories as $term ) : ?>
			<?php
			$is_active = $active_category_id === (int) $term->term_id;
			$url       = add_query_arg( 'quick_buy_cat', (int) $term->term_id, $base_url );
			?>
			<a class="cat-mobile-tabs__item<?php echo $is_active ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>" <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
				<span><?php echo esc_html( $term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php
}

/** Render a native-query filter sheet using the theme's archive controls. */
function alipour_quick_buy_render_filter_toolbar( $instance, $category_id, $colour_attribute, $current_orderby, $default_orderby, $orderby_options, $brand_ids, $colour_slugs ) {
	$colour_taxonomy = $colour_attribute ? wc_attribute_taxonomy_name( $colour_attribute->attribute_name ) : '';
	$colour_filter   = $colour_attribute ? wc_attribute_taxonomy_slug( $colour_attribute->attribute_name ) : '';
	$brands          = array();
	$selected_brands = array();
	$colours         = array();
	$selected_colours = array();

	if ( taxonomy_exists( 'product_brand' ) ) {
		list( $brands, $selected_brands ) = alipour_quick_buy_brand_terms( $category_id, $brand_ids );
	}
	if ( $colour_taxonomy && taxonomy_exists( $colour_taxonomy ) ) {
		$available_colours = get_terms(
			array(
				'taxonomy'   => $colour_taxonomy,
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		$selected_colours = $colour_slugs ? get_terms( array( 'taxonomy' => $colour_taxonomy, 'slug' => $colour_slugs, 'hide_empty' => false ) ) : array();
		$colours          = alipour_quick_buy_merge_terms( $available_colours, $selected_colours );
		if ( is_wp_error( $selected_colours ) ) {
			$selected_colours = array();
		}
	}

	$brand_sheet_id  = 'quick-buy-brand-sheet-' . $instance;
	$colour_sheet_id = 'quick-buy-colour-sheet-' . $instance;
	$sort_sheet_id   = 'quick-buy-sort-sheet-' . $instance;
	?>
	<section class="archive-filter-toolbar quick-buy__filters" aria-label="<?php esc_attr_e( 'فیلتر و مرتب‌سازی محصولات', 'alipour-store' ); ?>">
		<div class="archive-filter-toolbar__chips" role="group" aria-label="<?php esc_attr_e( 'گزینه‌های فیلتر', 'alipour-store' ); ?>">
			<button type="button" class="archive-filter-chip" data-filter-sheet-open="<?php echo esc_attr( $sort_sheet_id ); ?>" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $sort_sheet_id ); ?>" aria-expanded="false">
				<span><?php esc_html_e( 'مرتب‌سازی', 'alipour-store' ); ?></span>
				<span class="archive-filter-chip__value"><?php echo esc_html( $orderby_options[ $current_orderby ] ); ?></span>
			</button>
			<?php if ( $brands || $brand_ids ) : ?>
				<button type="button" class="archive-filter-chip" data-filter-sheet-open="<?php echo esc_attr( $brand_sheet_id ); ?>" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $brand_sheet_id ); ?>" aria-expanded="false">
					<span><?php esc_html_e( 'برند', 'alipour-store' ); ?></span>
					<?php if ( $brand_ids ) : ?><span class="archive-filter-chip__count"><?php echo esc_html( number_format_i18n( count( $brand_ids ) ) ); ?></span><?php endif; ?>
				</button>
			<?php endif; ?>
			<?php if ( $colours || $colour_slugs ) : ?>
				<button type="button" class="archive-filter-chip" data-filter-sheet-open="<?php echo esc_attr( $colour_sheet_id ); ?>" aria-haspopup="dialog" aria-controls="<?php echo esc_attr( $colour_sheet_id ); ?>" aria-expanded="false">
					<span><?php esc_html_e( 'رنگ', 'alipour-store' ); ?></span>
					<?php if ( $colour_slugs ) : ?><span class="archive-filter-chip__count"><?php echo esc_html( number_format_i18n( count( $colour_slugs ) ) ); ?></span><?php endif; ?>
				</button>
			<?php endif; ?>
		</div>

		<?php if ( $selected_brands || $selected_colours ) : ?>
			<div class="archive-filter-active" aria-label="<?php esc_attr_e( 'فیلترهای فعال', 'alipour-store' ); ?>">
				<?php foreach ( $selected_brands as $brand ) : ?>
					<a class="archive-filter-active__item" href="<?php echo esc_url( alipour_quick_buy_filter_url( 'filter_product_brand', $brand->term_id ) ); ?>">
						<span><?php echo esc_html( sprintf( __( 'برند: %s', 'alipour-store' ), $brand->name ) ); ?></span><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'حذف این فیلتر', 'alipour-store' ); ?></span>
					</a>
				<?php endforeach; ?>
				<?php foreach ( $selected_colours as $colour ) : ?>
					<a class="archive-filter-active__item" href="<?php echo esc_url( alipour_quick_buy_filter_url( 'filter_' . $colour_filter, $colour->slug, 'query_type_' . $colour_filter ) ); ?>">
						<span><?php echo esc_html( sprintf( __( 'رنگ: %s', 'alipour-store' ), $colour->name ) ); ?></span><span aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e( 'حذف این فیلتر', 'alipour-store' ); ?></span>
					</a>
				<?php endforeach; ?>
				<a class="archive-filter-active__clear" href="<?php echo esc_url( remove_query_arg( 'quick_buy_page', alipour_shop_filter_reset_url() ) ); ?>"><?php esc_html_e( 'پاک‌کردن همه', 'alipour-store' ); ?></a>
			</div>
		<?php endif; ?>

		<dialog id="<?php echo esc_attr( $sort_sheet_id ); ?>" class="archive-filter-sheet" aria-labelledby="<?php echo esc_attr( $sort_sheet_id . '-title' ); ?>">
			<div class="archive-filter-sheet__header"><h2 id="<?php echo esc_attr( $sort_sheet_id . '-title' ); ?>"><?php esc_html_e( 'مرتب‌سازی', 'alipour-store' ); ?></h2><button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button></div>
			<ul class="archive-filter-sheet__list">
				<?php foreach ( $orderby_options as $orderby => $label ) : ?>
					<?php $sort_url = $orderby === $default_orderby ? remove_query_arg( array( 'orderby', 'quick_buy_page' ), get_pagenum_link( 1, false ) ) : add_query_arg( 'orderby', $orderby, remove_query_arg( 'quick_buy_page', get_pagenum_link( 1, false ) ) ); ?>
					<li><a class="archive-filter-sheet__option<?php echo $orderby === $current_orderby ? ' is-selected' : ''; ?>" href="<?php echo esc_url( $sort_url ); ?>" <?php echo $orderby === $current_orderby ? 'aria-current="true"' : ''; ?>><span><?php echo esc_html( $label ); ?></span><?php if ( $orderby === $current_orderby ) : ?><span aria-hidden="true">✓</span><?php endif; ?></a></li>
				<?php endforeach; ?>
			</ul>
		</dialog>

		<?php if ( $brands || $brand_ids ) : ?>
			<dialog id="<?php echo esc_attr( $brand_sheet_id ); ?>" class="archive-filter-sheet" aria-labelledby="<?php echo esc_attr( $brand_sheet_id . '-title' ); ?>">
				<div class="archive-filter-sheet__header"><h2 id="<?php echo esc_attr( $brand_sheet_id . '-title' ); ?>"><?php esc_html_e( 'فیلتر بر اساس برند', 'alipour-store' ); ?></h2><button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button></div>
				<div class="archive-filter-sheet__content"><ul>
					<?php foreach ( $brands as $brand ) : ?>
						<?php $active = in_array( (int) $brand->term_id, $brand_ids, true ); ?>
						<li class="<?php echo $active ? 'chosen' : ''; ?>"><a href="<?php echo esc_url( alipour_quick_buy_filter_url( 'filter_product_brand', $brand->term_id ) ); ?>" <?php echo $active ? 'aria-current="true"' : ''; ?>><span><?php echo esc_html( $brand->name ); ?></span><?php if ( $active ) : ?><span aria-hidden="true">✓</span><?php endif; ?></a></li>
					<?php endforeach; ?>
				</ul></div>
			</dialog>
		<?php endif; ?>

		<?php if ( $colours || $colour_slugs ) : ?>
			<dialog id="<?php echo esc_attr( $colour_sheet_id ); ?>" class="archive-filter-sheet" aria-labelledby="<?php echo esc_attr( $colour_sheet_id . '-title' ); ?>">
				<div class="archive-filter-sheet__header"><h2 id="<?php echo esc_attr( $colour_sheet_id . '-title' ); ?>"><?php esc_html_e( 'فیلتر بر اساس رنگ', 'alipour-store' ); ?></h2><button type="button" class="archive-filter-sheet__close" data-filter-sheet-close aria-label="<?php esc_attr_e( 'بستن', 'alipour-store' ); ?>"><span aria-hidden="true">×</span></button></div>
				<div class="archive-filter-sheet__content"><ul>
					<?php foreach ( $colours as $colour ) : ?>
						<?php $active = in_array( $colour->slug, $colour_slugs, true ); ?>
						<li class="<?php echo $active ? 'chosen' : ''; ?>"><a href="<?php echo esc_url( alipour_quick_buy_filter_url( 'filter_' . $colour_filter, $colour->slug, 'query_type_' . $colour_filter ) ); ?>" <?php echo $active ? 'aria-current="true"' : ''; ?>><span><?php echo esc_html( $colour->name ); ?></span><?php if ( $active ) : ?><span aria-hidden="true">✓</span><?php endif; ?></a></li>
					<?php endforeach; ?>
				</ul></div>
			</dialog>
		<?php endif; ?>
	</section>
	<?php
}

/** Print the image markup without turning the image into an unbounded variation payload. */
function alipour_quick_buy_product_image( $product ) {
	$image_id = $product->get_image_id();
	if ( $image_id ) {
		return wp_get_attachment_image(
			$image_id,
			'woocommerce_thumbnail',
			false,
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}
	return function_exists( 'wc_placeholder_img' ) ? wc_placeholder_img( 'woocommerce_thumbnail' ) : '';
}

/** Resolve the selected variation values to their WooCommerce labels and terms. */
function alipour_quick_buy_variation_attributes( $product, $variation ) {
	$parent_attributes = $product->get_attributes();
	$variation_values  = $variation->get_attributes();
	$attributes        = array();

	foreach ( $variation_values as $name => $value ) {
		$value = (string) $value;
		if ( '' === $value ) {
			continue;
		}

		$attribute_name = rawurldecode( (string) $name );
		$attribute_key  = sanitize_title( $attribute_name );
		$parent_attribute = false;
		foreach ( $parent_attributes as $candidate ) {
			if ( $candidate instanceof WC_Product_Attribute && sanitize_title( rawurldecode( $candidate->get_name() ) ) === $attribute_key ) {
				$parent_attribute = $candidate;
				break;
			}
		}

		$taxonomy = $parent_attribute instanceof WC_Product_Attribute && $parent_attribute->is_taxonomy() ? $parent_attribute->get_name() : ( taxonomy_exists( $attribute_name ) ? $attribute_name : '' );
		$term     = $taxonomy ? get_term_by( 'slug', $value, $taxonomy ) : false;
		if ( ! $term && $taxonomy && rawurldecode( $value ) !== $value ) {
			$term = get_term_by( 'name', rawurldecode( $value ), $taxonomy );
		}
		$term = $term instanceof WP_Term ? $term : false;

		$label      = $parent_attribute instanceof WC_Product_Attribute ? wc_attribute_label( $parent_attribute->get_name(), $product ) : wc_attribute_label( $attribute_name, $product );
		$value_name = $term ? $term->name : rawurldecode( $value );
		$is_colour  = function_exists( 'alipour_is_colour_attribute' ) && alipour_is_colour_attribute( $parent_attribute instanceof WC_Product_Attribute ? $parent_attribute->get_name() : $attribute_name, $label );
		$hex        = $term && $is_colour ? get_term_meta( $term->term_id, '_alipour_colour_hex', true ) : '';

		$attributes[] = array(
			'label'      => $label,
			'value'      => $value_name,
			'is_colour'  => $is_colour,
			'colour_hex' => is_string( $hex ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ? strtolower( $hex ) : '',
		);
	}

	return $attributes;
}

/** Render a product row as a direct add-to-cart action. */
function alipour_quick_buy_simple_product( $product ) {
	$product_url = get_permalink( $product->get_id() );
	?>
	<article class="quick-buy-product quick-buy-product--simple">
		<div class="quick-buy-product__summary">
			<span class="quick-buy-product__image"><?php echo alipour_quick_buy_product_image( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress image helpers generate escaped, dimensioned markup. ?></span>
			<div class="quick-buy-product__details">
				<h2 class="quick-buy-product__title"><a href="<?php echo esc_url( $product_url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
				<div class="quick-buy-product__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
			</div>
			<?php if ( $product->is_purchasable() && $product->is_in_stock() ) : ?>
				<button type="button" class="button quick-buy-product__add" data-quick-buy-add data-product-id="<?php echo esc_attr( $product->get_id() ); ?>" data-product-url="<?php echo esc_url( $product_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'افزودن %s به سبد خرید', 'alipour-store' ), $product->get_name() ) ); ?>"><?php esc_html_e( 'افزودن', 'alipour-store' ); ?></button>
			<?php else : ?>
				<button type="button" class="button quick-buy-product__add" disabled aria-label="<?php echo esc_attr( sprintf( __( '%s ناموجود است', 'alipour-store' ), $product->get_name() ) ); ?>"><?php esc_html_e( 'ناموجود', 'alipour-store' ); ?></button>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/** Render the visible, purchasable variations inside an accessible disclosure. */
function alipour_quick_buy_variable_product( $product ) {
	$product_url = get_permalink( $product->get_id() );
	$variations  = $product->get_available_variations( 'objects' );
	?>
	<details class="quick-buy-product quick-buy-product--variable" open>
		<summary class="quick-buy-product__summary">
			<span class="quick-buy-product__image"><?php echo alipour_quick_buy_product_image( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress image helpers generate escaped, dimensioned markup. ?></span>
			<span class="quick-buy-product__details">
				<span class="quick-buy-product__title"><?php echo esc_html( $product->get_name() ); ?></span>
				<span class="quick-buy-product__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			</span>
			<span class="quick-buy-product__toggle" aria-hidden="true"></span>
		</summary>
		<div class="quick-buy-product__variations">
			<a class="quick-buy-product__view" href="<?php echo esc_url( $product_url ); ?>"><?php esc_html_e( 'مشاهدهٔ جزئیات محصول', 'alipour-store' ); ?></a>
			<?php if ( $variations ) : ?>
				<ul class="quick-buy-variation-list">
					<?php foreach ( $variations as $variation ) : ?>
						<?php
						if ( ! $variation instanceof WC_Product_Variation ) {
							continue;
						}
						$variation_attributes = alipour_quick_buy_variation_attributes( $product, $variation );
						$can_add               = $variation_attributes && $variation->is_purchasable() && $variation->is_in_stock();
						$variation_label       = $variation_attributes ? implode( '، ', wp_list_pluck( $variation_attributes, 'value' ) ) : __( 'ویژگی این مدل در تنظیمات محصول ثبت نشده است', 'alipour-store' );
						?>
						<li class="quick-buy-variation">
							<div class="quick-buy-variation__attributes">
								<?php if ( $variation_attributes ) : ?>
									<?php foreach ( $variation_attributes as $attribute ) : ?>
										<span class="quick-buy-variation__attribute" role="group" aria-label="<?php echo esc_attr( sprintf( __( '%1$s: %2$s', 'alipour-store' ), $attribute['label'], $attribute['value'] ) ); ?>">
											<?php if ( $attribute['is_colour'] ) : ?><span class="quick-buy-variation__swatch" aria-hidden="true"<?php echo $attribute['colour_hex'] ? ' style="--quick-buy-colour:' . esc_attr( $attribute['colour_hex'] ) . '"' : ''; ?>></span><?php endif; ?>
											<span><?php echo esc_html( $attribute['value'] ); ?></span>
										</span>
									<?php endforeach; ?>
								<?php else : ?>
									<span class="quick-buy-variation__missing"><?php echo esc_html( $variation_label ); ?></span>
								<?php endif; ?>
							</div>
							<div class="quick-buy-variation__purchase">
								<span class="quick-buy-variation__price"><?php echo wp_kses_post( $variation->get_price_html() ); ?></span>
								<?php if ( $can_add ) : ?>
									<button type="button" class="button quick-buy-variation__add" data-quick-buy-add data-product-id="<?php echo esc_attr( $variation->get_id() ); ?>" data-product-url="<?php echo esc_url( $product_url ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'افزودن %1$s، %2$s، به سبد خرید', 'alipour-store' ), $product->get_name(), $variation_label ) ); ?>"><?php esc_html_e( 'افزودن', 'alipour-store' ); ?></button>
								<?php elseif ( ! $variation_attributes ) : ?>
									<button type="button" class="button quick-buy-variation__add" disabled aria-label="<?php echo esc_attr( $variation_label ); ?>"><?php esc_html_e( 'ویژگی ناقص', 'alipour-store' ); ?></button>
								<?php else : ?>
									<button type="button" class="button quick-buy-variation__add" disabled aria-label="<?php echo esc_attr( sprintf( __( '%1$s، %2$s، ناموجود است', 'alipour-store' ), $product->get_name(), $variation_label ) ); ?>"><?php esc_html_e( 'ناموجود', 'alipour-store' ); ?></button>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p class="quick-buy-product__empty"><?php esc_html_e( 'در حال حاضر مدل قابل خریدی برای این محصول موجود نیست.', 'alipour-store' ); ?></p>
			<?php endif; ?>
		</div>
	</details>
	<?php
}

/** Render the quick-buy screen from the shortcode. */
function alipour_quick_buy_shortcode() {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
		return '<p class="quick-buy__notice" role="status">' . esc_html__( 'برای نمایش خرید سریع، ووکامرس باید فعال باشد.', 'alipour-store' ) . '</p>';
	}

	static $instance = 0;
	++$instance;
	$categories      = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'pad_counts' => true, 'orderby' => 'name', 'order' => 'ASC', 'number' => 24 ) );
	$category        = alipour_quick_buy_requested_category();
	$category_id     = $category instanceof WP_Term ? (int) $category->term_id : 0;
	$base_url        = get_permalink( get_queried_object_id() );
	$colour_attribute = function_exists( 'alipour_archive_colour_attribute' ) ? alipour_archive_colour_attribute() : false;
	$colour_taxonomy = $colour_attribute ? wc_attribute_taxonomy_name( $colour_attribute->attribute_name ) : '';
	$colour_filter   = $colour_attribute ? wc_attribute_taxonomy_slug( $colour_attribute->attribute_name ) : '';
	$query            = false;

	if ( ! is_wp_error( $category ) ) {
		list( $query, $current_orderby, $orderby_options, $default_orderby, $brand_ids, $colour_slugs ) = alipour_quick_buy_product_query( $category_id, $colour_taxonomy, $colour_filter );
	}

	ob_start();
	?>
	<div class="woocommerce alipour-woocommerce-content quick-buy">
		<?php alipour_quick_buy_category_tabs( $categories, $category_id, $base_url ); ?>
		<?php if ( is_wp_error( $categories ) ) : ?>
			<p class="quick-buy__notice" role="alert"><?php esc_html_e( 'دسته‌بندی محصولات بارگذاری نشد. لطفاً کمی بعد دوباره تلاش کنید.', 'alipour-store' ); ?></p>
		<?php endif; ?>
		<?php if ( is_wp_error( $category ) ) : ?>
			<p class="quick-buy__notice" role="alert"><?php echo esc_html( $category->get_error_message() ); ?></p>
		<?php else : ?>
			<?php alipour_quick_buy_render_filter_toolbar( $instance, $category_id, $colour_attribute, $current_orderby, $default_orderby, $orderby_options, $brand_ids, $colour_slugs ); ?>
			<p class="quick-buy__count"><?php printf( esc_html( _n( '%s کالا یافت شد', '%s کالا یافت شد', $query->found_posts, 'alipour-store' ) ), esc_html( number_format_i18n( $query->found_posts ) ) ); ?></p>
			<div class="quick-buy__products">
				<?php foreach ( $query->posts as $post ) : ?>
					<?php
					$product = wc_get_product( $post );
					if ( ! $product instanceof WC_Product ) {
						continue;
					}
					if ( $product instanceof WC_Product_Variable ) {
						alipour_quick_buy_variable_product( $product );
					} elseif ( $product->is_type( 'simple' ) ) {
						alipour_quick_buy_simple_product( $product );
					}
					?>
				<?php endforeach; ?>
			</div>
			<?php if ( ! $query->have_posts() ) : ?>
				<p class="quick-buy__empty"><?php esc_html_e( 'محصولی با این مشخصات پیدا نشد.', 'alipour-store' ); ?></p>
			<?php endif; ?>
			<?php
			$big_page       = 999999999;
			$pagination_base = add_query_arg( 'quick_buy_page', $big_page, remove_query_arg( 'quick_buy_page', get_pagenum_link( 1, false ) ) );
			$pagination_base = str_replace( (string) $big_page, '%#%', esc_url( $pagination_base ) );
			$pagination = paginate_links(
				array(
					'base'      => $pagination_base,
					'format'    => '',
					'total'     => (int) $query->max_num_pages,
					'current'   => alipour_quick_buy_requested_page(),
					'type'      => 'list',
					'prev_text' => __( 'قبلی', 'alipour-store' ),
					'next_text' => __( 'بعدی', 'alipour-store' ),
				)
			);
			if ( $pagination ) :
				?>
				<nav class="quick-buy__pagination" aria-label="<?php esc_attr_e( 'صفحه‌های محصولات', 'alipour-store' ); ?>"><?php echo wp_kses_post( $pagination ); ?></nav>
			<?php endif; ?>
		<?php endif; ?>
		<p class="quick-buy__status" role="status" aria-live="polite" aria-atomic="true"></p>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'alipour_quick_buy', 'alipour_quick_buy_shortcode' );
