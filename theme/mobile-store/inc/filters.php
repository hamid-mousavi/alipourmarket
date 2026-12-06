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
	$names = array( 'min_price', 'max_price', 'brand', 'on_sale' );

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
	if ( '' !== (string) $min_price || '' !== (string) $max_price ) {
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

	// On-sale only.
	if ( '' !== (string) get_query_var( 'on_sale' ) && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$on_sale_ids = array_map( 'absint', (array) wc_get_product_ids_on_sale() );
		$on_sale_ids = array_filter( $on_sale_ids );
		$query->set( 'post__in', $on_sale_ids ? $on_sale_ids : array( 0 ) );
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
 * Shop toolbar: on-sale toggle, filter dropdowns (desktop), mobile drawer
 * button, and the view switcher. WC's own ordering/count render inside it.
 *
 * @return void
 */
function mobile_store_shop_toolbar_extras() {
	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return;
	}

	// Take over WC's ordering/count so the whole bar is one row.
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 10 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );

	$base_url      = mobile_store_filters_base_url();
	$on_sale       = '' !== (string) get_query_var( 'on_sale' );
	$attributes    = function_exists( 'wc_get_attribute_taxonomies' ) ? wc_get_attribute_taxonomies() : array();
	?>
	<div class="ms-shopbar">
		<form class="ms-shopbar__filters" method="get" action="<?php echo esc_url( $base_url ); ?>">
			<a class="ms-fdropdown ms-fdropdown--sale<?php echo $on_sale ? ' is-active' : ''; ?>"
				href="<?php echo esc_url( add_query_arg( 'on_sale', $on_sale ? '' : '1', $base_url ) ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'bolt', 15 ), mobile_store_icon_allowed_html() ); ?>
				<?php esc_html_e( 'فروش ویژه', 'mobile-store' ); ?>
			</a>

			<details class="ms-fdropdown">
				<summary><?php esc_html_e( 'قیمت (تومان)', 'mobile-store' ); ?></summary>
				<div class="ms-fdropdown__panel">
					<div class="ms-filters__price">
						<input type="number" inputmode="numeric" min="0" name="min_price" placeholder="<?php esc_attr_e( 'از', 'mobile-store' ); ?>" value="<?php echo esc_attr( (string) get_query_var( 'min_price' ) ); ?>" />
						<span>—</span>
						<input type="number" inputmode="numeric" min="0" name="max_price" placeholder="<?php esc_attr_e( 'تا', 'mobile-store' ); ?>" value="<?php echo esc_attr( (string) get_query_var( 'max_price' ) ); ?>" />
					</div>
					<?php if ( $on_sale ) : ?><input type="hidden" name="on_sale" value="1" /><?php endif; ?>
					<button type="submit" class="ms-btn ms-btn--primary ms-btn--sm"><?php esc_html_e( 'اعمال', 'mobile-store' ); ?></button>
				</div>
			</details>

			<?php if ( taxonomy_exists( 'product_brand' ) ) : ?>
				<?php
				$mobile_store_brands = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true ) );
				$mobile_store_active = array_filter( array_map( 'sanitize_title', explode( ',', (string) get_query_var( 'brand' ) ) ) );
				?>
				<?php if ( ! is_wp_error( $mobile_store_brands ) && $mobile_store_brands ) : ?>
					<details class="ms-fdropdown">
						<summary><?php esc_html_e( 'برند', 'mobile-store' ); ?></summary>
						<div class="ms-fdropdown__panel">
							<?php foreach ( array_slice( $mobile_store_brands, 0, 12 ) as $mobile_store_brand ) : ?>
								<label class="ms-filters__option">
									<input type="checkbox" name="brand" value="<?php echo esc_attr( $mobile_store_brand->slug ); ?>" <?php checked( in_array( $mobile_store_brand->slug, $mobile_store_active, true ) ); ?> />
									<span><?php echo esc_html( $mobile_store_brand->name ); ?></span>
								</label>
							<?php endforeach; ?>
							<?php if ( $on_sale ) : ?><input type="hidden" name="on_sale" value="1" /><?php endif; ?>
							<button type="submit" class="ms-btn ms-btn--primary ms-btn--sm"><?php esc_html_e( 'اعمال', 'mobile-store' ); ?></button>
						</div>
					</details>
				<?php endif; ?>
			<?php endif; ?>

			<?php foreach ( $attributes as $mobile_store_attribute ) : ?>
				<?php
				$mobile_store_taxonomy = wc_attribute_taxonomy_name( $mobile_store_attribute->attribute_name );
				$mobile_store_terms    = get_terms( array( 'taxonomy' => $mobile_store_taxonomy, 'hide_empty' => true ) );
				if ( is_wp_error( $mobile_store_terms ) || ! $mobile_store_terms ) {
					continue;
				}
				$mobile_store_active = array_filter( array_map( 'sanitize_title', explode( ',', (string) get_query_var( 'f_' . $mobile_store_taxonomy ) ) ) );
				?>
				<details class="ms-fdropdown">
					<summary><?php echo esc_html( $mobile_store_attribute->attribute_label ); ?></summary>
					<div class="ms-fdropdown__panel">
						<?php foreach ( array_slice( $mobile_store_terms, 0, 12 ) as $mobile_store_term ) : ?>
							<label class="ms-filters__option">
								<input type="checkbox" name="f_<?php echo esc_attr( $mobile_store_taxonomy ); ?>" value="<?php echo esc_attr( $mobile_store_term->slug ); ?>" <?php checked( in_array( $mobile_store_term->slug, $mobile_store_active, true ) ); ?> />
								<span><?php echo esc_html( $mobile_store_term->name ); ?></span>
							</label>
						<?php endforeach; ?>
						<?php if ( $on_sale ) : ?><input type="hidden" name="on_sale" value="1" /><?php endif; ?>
						<button type="submit" class="ms-btn ms-btn--primary ms-btn--sm"><?php esc_html_e( 'اعمال', 'mobile-store' ); ?></button>
					</div>
				</details>
			<?php endforeach; ?>

			<button type="button" class="ms-btn ms-btn--ghost ms-shopbar__filter" id="ms-filters-toggle" aria-expanded="false" aria-controls="ms-filters">
				<?php echo wp_kses( mobile_store_icon( 'sort', 16 ), mobile_store_icon_allowed_html() ); ?>
				<?php esc_html_e( 'فیلترها', 'mobile-store' ); ?>
			</button>
		</form>

		<div class="ms-shopbar__sort">
			<?php if ( function_exists( 'woocommerce_catalog_ordering' ) ) : ?>
				<?php woocommerce_catalog_ordering(); ?>
			<?php endif; ?>
		</div>

		<div class="ms-shopbar__meta">
			<?php if ( function_exists( 'woocommerce_result_count' ) ) : ?>
				<?php woocommerce_result_count(); ?>
			<?php endif; ?>
			<div class="ms-viewtoggle" role="group" aria-label="<?php esc_attr_e( 'نحوهٔ نمایش', 'mobile-store' ); ?>">
				<button type="button" class="ms-viewtoggle__btn is-active" data-view="grid" aria-pressed="true">
					<?php echo wp_kses( mobile_store_icon( 'grid', 16 ), mobile_store_icon_allowed_html() ); ?>
				</button>
				<button type="button" class="ms-viewtoggle__btn" data-view="list" aria-pressed="false">
					<?php echo wp_kses( mobile_store_icon( 'list', 16 ), mobile_store_icon_allowed_html() ); ?>
				</button>
			</div>
		</div>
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
						<?php echo wp_kses( mobile_store_term_icon( $term ), mobile_store_icon_allowed_html() ); ?>
						<span class="ms-cattabs__name"><?php echo esc_html( $term->name ); ?></span>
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
