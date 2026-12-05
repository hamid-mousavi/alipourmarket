<?php
/**
 * Product archive filters: price/brand/attribute filtering via query args,
 * sidebar on desktop, drawer on mobile. No-JS friendly (plain GET form).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query var names used by the filter form.
 *
 * @return string[]
 */
function mobile_store_filter_query_var_names() {
	$names = array( 'min_price', 'max_price', 'brand' );

	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
			if ( $taxonomy ) {
				$names[] = 'f_' . $taxonomy;
			}
		}
	}

	return $names;
}

/**
 * Register filter query vars.
 *
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function mobile_store_filter_query_vars( $vars ) {
	return array_merge( $vars, mobile_store_filter_query_var_names() );
}
add_filter( 'query_vars', 'mobile_store_filter_query_vars' );

/**
 * Apply active filters to the main product query.
 *
 * @param WP_Query $query Product query (from woocommerce_product_query).
 * @return void
 */
function mobile_store_apply_product_filters( $query ) {
	if ( ! $query instanceof WP_Query ) {
		return;
	}

	$tax_query  = array();
	$meta_query = array();

	// Price range (works for simple + variable parents via synced _price).
	$min_price = get_query_var( 'min_price' );
	$max_price = get_query_var( 'max_price' );
	if ( '' !== $min_price && '' !== $max_price && null !== $min_price && null !== $max_price ) {
		$min = is_numeric( $min_price ) ? (float) $min_price : null;
		$max = is_numeric( $max_price ) ? (float) $max_price : null;
		if ( null !== $min || null !== $max ) {
			$range = array();
			if ( null !== $min ) {
				$range['min'] = $min;
			}
			if ( null !== $max ) {
				$range['max'] = $max;
			}
			$range['inclusive'] = true;
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => array_values( $range ),
				'compare' => 'BETWEEN',
				'type'    => 'DECIMAL(20,6)',
			);
		}
	}

	// Brands.
	$brand = sanitize_text_field( (string) get_query_var( 'brand' ) );
	if ( '' !== $brand ) {
		$brands = array_filter( array_map( 'sanitize_title', explode( ',', $brand ) ) );
		if ( $brands ) {
			$tax_query[] = array(
				'taxonomy' => 'product_brand',
				'field'    => 'slug',
				'terms'    => $brands,
			);
		}
	}

	// Attribute filters (f_pa_color=black,red …).
	foreach ( mobile_store_filter_query_var_names() as $name ) {
		if ( 0 !== strpos( $name, 'f_' ) ) {
			continue;
		}
		$taxonomy = substr( $name, 2 );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$value = sanitize_text_field( (string) get_query_var( $name ) );
		if ( '' === $value ) {
			continue;
		}
		$terms = array_filter( array_map( 'sanitize_title', explode( ',', $value ) ) );
		if ( $terms ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $terms,
			);
		}
	}

	if ( $tax_query ) {
		$existing      = (array) $query->get( 'tax_query' );
		$existing[]    = $tax_query;
		$query->set( 'tax_query', array_filter( $existing ) );
	}

	if ( $meta_query ) {
		$existing   = (array) $query->get( 'meta_query' );
		$existing[] = $meta_query;
		$query->set( 'meta_query', array_filter( $existing ) );
	}
}
add_action( 'woocommerce_product_query', 'mobile_store_apply_product_filters' );

/**
 * Base URL for the filter form: current URL without filter/pagination args.
 *
 * @return string
 */
function mobile_store_filters_base_url() {
	$vars = array_merge( mobile_store_filter_query_var_names(), array( 'paged' ) );

	return esc_url_raw( remove_query_arg( $vars, home_url( add_query_arg( array() ) ) ) );
}

/**
 * Is any filter currently active?
 *
 * @return bool
 */
function mobile_store_has_active_filters() {
	foreach ( mobile_store_filter_query_var_names() as $name ) {
		if ( '' !== (string) get_query_var( $name ) ) {
			return true;
		}
	}

	return false;
}

/* -------------------------------------------------- shop layout wiring */

/**
 * Open the shop layout wrapper (sidebar + content) and drop WC's own
 * main wrappers (the theme header/footer already provide <main>).
 *
 * @return void
 */
function mobile_store_wc_layout_open() {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

	$is_archive = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );

	echo '<div class="ms-wc' . ( $is_archive ? ' ms-wc--shop' : '' ) . '">';

	if ( $is_archive ) {
		echo '<aside class="ms-wc__aside" id="ms-filters" aria-label="' . esc_attr__( 'فیلترهای محصولات', 'mobile-store' ) . '">';
		mobile_store_render_filters();
		echo '</aside><div class="ms-wc__content">';
	}
}
add_action( 'woocommerce_before_main_content', 'mobile_store_wc_layout_open', 5 );

/**
 * Close the shop layout wrapper.
 *
 * @return void
 */
function mobile_store_wc_layout_close() {
	$is_archive = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );

	if ( $is_archive ) {
		echo '</div>';
	}

	echo '</div>';
}
add_action( 'woocommerce_after_main_content', 'mobile_store_wc_layout_close', 20 );

/**
 * Shop toolbar extras: mobile filter button + category tabs strip.
 *
 * @return void
 */
function mobile_store_shop_toolbar_extras() {
	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return;
	}
	?>
	<div class="ms-shopbar">
		<button type="button" class="ms-btn ms-btn--ghost ms-shopbar__filter" id="ms-filters-toggle" aria-expanded="false" aria-controls="ms-filters">
			<?php echo wp_kses( mobile_store_icon( 'sort', 16 ), mobile_store_icon_allowed_html() ); ?>
			<?php esc_html_e( 'فیلترها', 'mobile-store' ); ?>
		</button>
	</div>

	<?php mobile_store_render_category_tabs(); ?>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'mobile_store_shop_toolbar_extras', 5 );

/**
 * Horizontal category tabs above the grid (children of current term, or top level).
 *
 * @return void
 */
function mobile_store_render_category_tabs() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$terms = array();

	if ( is_product_category() ) {
		$current  = get_queried_object();
		$children = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => $current->term_id,
		) );
		$siblings = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'parent'     => $current->parent,
		) );
		$terms = ( ! is_wp_error( $children ) && $children ) ? $children : ( is_wp_error( $siblings ) ? array() : $siblings );
	} else {
		$terms = mobile_store_get_product_categories();
	}

	if ( empty( $terms ) ) {
		return;
	}
	?>
	<nav class="ms-cattabs" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های فروشگاه', 'mobile-store' ); ?>">
		<ul class="ms-cattabs__list">
			<?php foreach ( $terms as $term ) : ?>
				<?php
				$term_url = get_term_link( $term );
				if ( is_wp_error( $term_url ) ) {
					continue;
				}
				?>
				<li>
					<a class="ms-cattabs__link<?php echo is_product_category( $term->slug ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( $term_url ); ?>">
						<?php echo esc_html( $term->name ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
}

/**
 * Render the filter form (sidebar/drawer content).
 *
 * @return void
 */
function mobile_store_render_filters() {
	get_template_part( 'template-parts/filters' );
}

/**
 * Show the category description again after the loop (brief: top + bottom).
 *
 * @return void
 */
function mobile_store_category_description_bottom() {
	if ( ! is_product_taxonomy() ) {
		return;
	}

	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || ! $term->description ) {
		return;
	}
	?>
	<div class="term-description ms-term-description--bottom">
		<?php echo wp_kses_post( wpautop( wptexturize( $term->description ) ) ); ?>
	</div>
	<?php
}
add_action( 'woocommerce_after_shop_loop', 'mobile_store_category_description_bottom', 20 );

/**
 * Grid columns for product loops (6 like the reference on wide screens).
 *
 * @return int
 */
function mobile_store_loop_columns() {
	return 6;
}
add_filter( 'loop_shop_columns', 'mobile_store_loop_columns' );
