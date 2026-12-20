<?php
/** Built-in editor when ACF Pro Flexible Content is unavailable.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_home_block_names() {
	return array(
		'slider'      => __( 'اسلایدر تصویری', 'alipour-store' ),
		'hero'        => __( 'بنر شاخص متنی', 'alipour-store' ),
		'banner_grid' => __( 'بنرهای کنار هم', 'alipour-store' ),
		'categories'  => __( 'دسته‌ها', 'alipour-store' ),
		'products'    => __( 'ریل محصول', 'alipour-store' ),
		'brands'      => __( 'برندها', 'alipour-store' ),
		'trust'       => __( 'نوار اعتماد', 'alipour-store' ),
	);
}

function alipour_home_admin_menu() {
	add_theme_page( __( 'صفحه اول فروشگاه', 'alipour-store' ), __( 'صفحه اول فروشگاه', 'alipour-store' ), 'manage_options', 'alipour-home', 'alipour_home_admin_page' );
}
add_action( 'admin_menu', 'alipour_home_admin_menu' );

/** Fetch allowed product taxonomy terms in a uniform format for the home builder. */
function alipour_home_admin_get_terms( $taxonomy, $search = '', $limit = 200 ) {
	$allowed = alipour_home_product_taxonomies();
	if ( ! isset( $allowed[ $taxonomy ] ) || ! taxonomy_exists( $taxonomy ) ) {
		return array();
	}
	$args = array(
		'taxonomy'   => $taxonomy,
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
		'number'     => max( 1, min( 200, absint( $limit ) ) ),
	);
	if ( '' !== $search ) {
		$args['name__like'] = $search;
	}
	$terms = get_terms( $args );
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}
	$items = array();
	foreach ( $terms as $term ) {
		$items[] = array(
			'id'   => (string) $term->term_id,
			'text' => (string) $term->name,
		);
	}
	return $items;
}

/** Preload terms per allowed taxonomy so value dropdowns work reliably with or without selectWoo. */
function alipour_home_admin_preloaded_terms() {
	$map = array();
	foreach ( array_keys( alipour_home_product_taxonomies() ) as $taxonomy ) {
		$map[ $taxonomy ] = alipour_home_admin_get_terms( $taxonomy, '', 200 );
	}
	return $map;
}

/** Dedicated AJAX endpoint for searching product taxonomy terms in the home-page builder. */
function alipour_home_admin_taxonomy_terms_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'شما مجوز انجام این کار را ندارید.', 'alipour-store' ) ), 403 );
	}
	check_ajax_referer( 'alipour_home_taxonomy_terms', 'security' );
	$taxonomy = isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
	$search   = isset( $_REQUEST['term'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['term'] ) ) : '';
	$limit    = isset( $_REQUEST['limit'] ) ? max( 1, min( 200, absint( wp_unslash( $_REQUEST['limit'] ) ) ) ) : 200;
	$allowed  = alipour_home_product_taxonomies();
	if ( '' === $taxonomy || ! isset( $allowed[ $taxonomy ] ) ) {
		wp_send_json_success( array( 'items' => array() ) );
	}
	wp_send_json_success( array( 'items' => alipour_home_admin_get_terms( $taxonomy, $search, $limit ) ) );
}
add_action( 'wp_ajax_alipour_home_taxonomy_terms', 'alipour_home_admin_taxonomy_terms_ajax' );

function alipour_home_admin_assets( $hook ) {
	if ( 'appearance_page_alipour-home' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$path = '/assets/js/home-admin.js';
	$dependencies = array();
	$style_deps   = array();
	if ( class_exists( 'WooCommerce' ) && wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
		wp_enqueue_script( 'wc-enhanced-select' );
		$dependencies[] = 'wc-enhanced-select';
		if ( wp_style_is( 'select2', 'registered' ) ) {
			wp_enqueue_style( 'select2' );
			$style_deps[] = 'select2';
		}
		if ( wp_style_is( 'woocommerce_admin_styles', 'registered' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
			$style_deps[] = 'woocommerce_admin_styles';
		}
	}
	$css = '/assets/css/home-admin.css';
	wp_enqueue_style( 'alipour-home-admin', get_theme_file_uri( $css ), $style_deps, (string) filemtime( get_theme_file_path( $css ) ) );
	wp_enqueue_script( 'alipour-home-admin', get_theme_file_uri( $path ), $dependencies, (string) filemtime( get_theme_file_path( $path ) ), true );
	wp_localize_script(
		'alipour-home-admin',
		'alipourHomeAdmin',
		array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'taxonomyNonce'   => wp_create_nonce( 'alipour_home_taxonomy_terms' ),
			'termsByTaxonomy' => alipour_home_admin_preloaded_terms(),
			'termLimit'       => 200,
			'placeholderTerm' => __( '— انتخاب مقدار —', 'alipour-store' ),
			'maximumProducts' => 24,
		)
	);
}
add_action( 'admin_enqueue_scripts', 'alipour_home_admin_assets' );

function alipour_home_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'شما مجوز انجام این کار را ندارید.', 'alipour-store' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'alipour_save_home_blocks' );
	$rows = isset( $_POST['blocks'] ) && is_array( $_POST['blocks'] ) ? wp_unslash( $_POST['blocks'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized below.
	update_option( 'alipour_home_blocks', alipour_normalize_home_blocks( array_values( $rows ) ), false );
	update_option( 'alipour_home_config_source', 'builtin', false );
	alipour_home_invalidate();
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' ); // Show the new home page immediately.
	}
	wp_safe_redirect( add_query_arg( array( 'page' => 'alipour-home', 'updated' => '1' ), admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_post_alipour_save_home_blocks', 'alipour_home_admin_save' );

/** Media picker field: hidden attachment ID, thumbnail preview, select/remove buttons. */
function alipour_home_admin_media( $name, $image_id, $label ) {
	$image_id = absint( $image_id );
	?>
	<div class="alipour-media-field">
		<span class="alipour-media-field__label"><?php echo esc_html( $label ); ?></span>
		<div class="alipour-media-field__preview"><?php echo ( $image_id && wp_attachment_is_image( $image_id ) ) ? wp_get_attachment_image( $image_id, 'thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?></div>
		<input type="hidden" class="alipour-image-id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $image_id ); ?>">
		<button type="button" class="button alipour-select-image"><?php esc_html_e( 'انتخاب تصویر', 'alipour-store' ); ?></button>
		<button type="button" class="button-link button-link-delete alipour-remove-image"><?php esc_html_e( 'حذف تصویر', 'alipour-store' ); ?></button>
	</div>
	<?php
}

/** Product category dropdown (falls back to an ID field when categories are unavailable). */
function alipour_home_admin_category_select( $name, $selected ) {
	static $terms = null;
	if ( null === $terms ) {
		$terms = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name' ) ) : array();
		$terms = is_wp_error( $terms ) ? array() : $terms;
	}
	if ( ! $terms ) {
		?>
		<input type="number" min="0" class="small-text" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $selected ); ?>">
		<?php
		return;
	}
	?>
	<select name="<?php echo esc_attr( $name ); ?>">
		<option value="0"><?php esc_html_e( '— انتخاب دسته —', 'alipour-store' ); ?></option>
		<?php foreach ( $terms as $term ) : ?>
			<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( (int) $selected, (int) $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
		<?php endforeach; ?>
	</select>
	<?php
}

/** Top-level product categories in WooCommerce order, for the manual category picker. */
function alipour_home_admin_top_categories() {
	static $terms = null;
	if ( null !== $terms ) {
		return $terms;
	}
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		$terms = array();
		return $terms;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	return $terms;
}

/** Product selection UI: WooCommerce product search with an ordered manual list. */
function alipour_home_admin_product_picker( $block, $prefix ) {
	$ids = array_slice( array_map( 'absint', $block['product_ids'] ?? array() ), 0, 24 );
	if ( ! function_exists( 'wc_get_product' ) ) {
		echo '<p class="description">' . esc_html__( 'برای انتخاب دستی محصول‌ها، افزونه ووکامرس باید فعال باشد.', 'alipour-store' ) . '</p>';
		printf( '<input type="hidden" class="alipour-product-ids" name="%s[product_ids]" value="%s">', esc_attr( $prefix ), esc_attr( implode( ',', $ids ) ) );
		return;
	}
	?>
	<div class="alipour-manual-products">
		<label><?php esc_html_e( 'جست‌وجو و افزودن محصول', 'alipour-store' ); ?><br>
			<select class="wc-product-search alipour-product-search" multiple="multiple" data-placeholder="<?php esc_attr_e( 'نام محصول یا SKU را جست‌وجو کنید', 'alipour-store' ); ?>" data-action="woocommerce_json_search_products_and_variations" data-exclude_type="variation" data-minimum_input_length="2" data-limit="30">
				<?php foreach ( $ids as $id ) : $product = wc_get_product( $id ); if ( ! $product || 'publish' !== get_post_status( $id ) || 'variation' === $product->get_type() ) { continue; } ?>
					<option value="<?php echo esc_attr( $id ); ?>" selected><?php echo esc_html( $product->get_name() . ' (#' . $id . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<input type="hidden" class="alipour-product-ids" name="<?php echo esc_attr( $prefix ); ?>[product_ids]" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
		<ol class="alipour-manual-product-list">
			<?php foreach ( $ids as $id ) : $product = wc_get_product( $id ); if ( ! $product || 'publish' !== get_post_status( $id ) || 'variation' === $product->get_type() ) { continue; } ?>
				<li data-product-id="<?php echo esc_attr( $id ); ?>"><span><?php echo esc_html( $product->get_name() ); ?></span> <button type="button" class="button alipour-product-up"><?php esc_html_e( 'بالا', 'alipour-store' ); ?></button> <button type="button" class="button alipour-product-down"><?php esc_html_e( 'پایین', 'alipour-store' ); ?></button> <button type="button" class="button-link button-link-delete alipour-product-remove"><?php esc_html_e( 'حذف', 'alipour-store' ); ?></button></li>
			<?php endforeach; ?>
		</ol>
		<p class="description"><?php esc_html_e( 'تا ۲۴ محصول قابل افزودن است؛ ترتیب این فهرست، ترتیب نمایش محصولات انتخابی است.', 'alipour-store' ); ?></p>
	</div>
	<?php
}

/** Render product taxonomies as flexible filter conditions. */
function alipour_home_admin_product_filter_groups( $block, $prefix ) {
	$groups     = array_pad( array_values( $block['filter_groups'] ?? array() ), 4, array() );
	$taxonomies = alipour_home_product_taxonomies();
	$preloaded  = alipour_home_admin_preloaded_terms();
	?>
	<div class="alipour-product-filter-builder">
		<p class="description"><?php esc_html_e( 'در هر گروه، همهٔ شرط‌ها باید برقرار باشند (AND). اگر چند گروه بسازید، کافی است یکی از گروه‌ها برقرار باشد (OR). دسته‌ها، برندها و ویژگی‌های ثبت‌شده برای محصولات در فهرست آمده‌اند.', 'alipour-store' ); ?></p>
		<div class="alipour-filter-groups">
			<?php foreach ( $groups as $group_index => $group ) :
				$conditions = array_pad( array_values( $group['conditions'] ?? array() ), 4, array() );
				$group_empty = empty( $group['conditions'] );
				$group_hidden = $group_empty && $group_index > 0;
				?>
				<fieldset class="alipour-filter-group"<?php echo $group_hidden ? ' hidden' : ''; ?>>
					<legend><?php echo esc_html( sprintf( __( 'گروه %s', 'alipour-store' ), number_format_i18n( $group_index + 1 ) ) ); ?></legend>
					<div class="alipour-filter-conditions">
						<?php foreach ( $conditions as $condition_index => $condition ) :
							$raw_taxonomy     = is_string( $condition['taxonomy'] ?? null ) ? $condition['taxonomy'] : '';
							$taxonomy_name    = isset( $taxonomies[ $raw_taxonomy ] ) ? $raw_taxonomy : '';
							$term_id          = absint( $condition['term_id'] ?? 0 );
							$term             = ( '' !== $taxonomy_name && $term_id ) ? get_term( $term_id, $taxonomy_name ) : false;
							$condition_empty  = '' === $taxonomy_name || ! $term || is_wp_error( $term );
							$active_taxonomy  = $condition_empty ? '' : $taxonomy_name;
							$condition_hidden = $condition_empty && $condition_index > 0;
							$name             = $prefix . '[filter_groups][' . $group_index . '][conditions][' . $condition_index . ']';
							$term_options     = '' !== $active_taxonomy ? ( $preloaded[ $active_taxonomy ] ?? array() ) : array();
							$has_selected     = false;
							?>
						<div class="alipour-filter-condition"<?php echo $condition_hidden ? ' hidden' : ''; ?>>
							<label><?php esc_html_e( 'ویژگی', 'alipour-store' ); ?> <select class="alipour-filter-taxonomy" name="<?php echo esc_attr( $name ); ?>[taxonomy]">
								<option value="" <?php selected( $active_taxonomy, '' ); ?>><?php esc_html_e( '— انتخاب ویژگی —', 'alipour-store' ); ?></option>
								<?php foreach ( $taxonomies as $tax_slug => $tax_object ) : ?><option value="<?php echo esc_attr( $tax_slug ); ?>" <?php selected( $active_taxonomy, $tax_slug ); ?>><?php echo esc_html( $tax_object->labels->singular_name ); ?></option><?php endforeach; ?>
							</select></label>
							<label><?php esc_html_e( 'مقدار', 'alipour-store' ); ?>
								<select class="alipour-filter-term" name="<?php echo esc_attr( $name ); ?>[term_id]" data-taxonomy="<?php echo esc_attr( $active_taxonomy ); ?>" data-return_id="yes" data-allow_clear="yes" data-placeholder="<?php esc_attr_e( '— انتخاب مقدار —', 'alipour-store' ); ?>" data-minimum_input_length="0" data-limit="200">
									<option value=""><?php esc_html_e( '— انتخاب مقدار —', 'alipour-store' ); ?></option>
									<?php foreach ( $term_options as $option ) :
										$is_selected = ! $condition_empty && (string) $term_id === $option['id'];
										if ( $is_selected ) {
											$has_selected = true;
										}
										?>
										<option value="<?php echo esc_attr( $option['id'] ); ?>" <?php selected( $is_selected ); ?>><?php echo esc_html( $option['text'] ); ?></option>
									<?php endforeach; ?>
									<?php if ( ! $condition_empty && ! $has_selected ) : ?>
										<option value="<?php echo esc_attr( $term_id ); ?>" selected><?php echo esc_html( $term->name ); ?></option>
									<?php endif; ?>
								</select>
							</label>
							<button type="button" class="button-link button-link-delete alipour-filter-condition-remove"><?php esc_html_e( 'حذف شرط', 'alipour-store' ); ?></button>
						</div>
						<?php endforeach; ?>
					</div>
					<p><button type="button" class="button alipour-filter-condition-add"><?php esc_html_e( 'افزودن شرط AND', 'alipour-store' ); ?></button> <button type="button" class="button-link button-link-delete alipour-filter-group-remove"><?php esc_html_e( 'حذف گروه', 'alipour-store' ); ?></button></p>
				</fieldset>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button alipour-filter-group-add"><?php esc_html_e( 'افزودن گروه OR', 'alipour-store' ); ?></button>
	</div>
	<?php
}

/** Editable numbered slide cards; blank slots stay hidden until added. */
function alipour_home_admin_slider_items( $block, $prefix ) {
	$items = array_pad( array_values( $block['items'] ), alipour_home_item_limits()['slider'], array() );
	?>
	<div class="alipour-slide-list">
		<?php foreach ( $items as $i => $item ) :
			$item      = wp_parse_args( $item, array( 'image_id' => 0, 'image_mobile_id' => 0, 'title' => '', 'link' => '' ) );
			$is_empty  = ! $item['image_id'] && ! $item['image_mobile_id'] && '' === $item['title'] && '' === $item['link'];
			$hidden    = $is_empty && $i > 0;
			$name      = $prefix . '[items][' . $i . ']';
			?>
			<fieldset class="alipour-slide-card" data-slide-index="<?php echo esc_attr( $i ); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
				<legend><?php echo esc_html( sprintf( __( 'اسلاید %s', 'alipour-store' ), number_format_i18n( $i + 1 ) ) ); ?></legend>
				<?php alipour_home_admin_media( $name . '[image_id]', $item['image_id'], __( 'تصویر دسکتاپ', 'alipour-store' ) ); ?>
				<?php alipour_home_admin_media( $name . '[image_mobile_id]', $item['image_mobile_id'], __( 'تصویر موبایل (اختیاری)', 'alipour-store' ) ); ?>
				<p><label><?php esc_html_e( 'متن جایگزین تصویر (برای دسترس‌پذیری)', 'alipour-store' ); ?><br><input type="text" class="regular-text" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $item['title'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'لینک اسلاید (اختیاری)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $name ); ?>[link]" value="<?php echo esc_attr( $item['link'] ); ?>"></label></p>
				<p class="alipour-slide-actions"><button type="button" class="button alipour-slide-up"><?php esc_html_e( 'بالا', 'alipour-store' ); ?></button> <button type="button" class="button alipour-slide-down"><?php esc_html_e( 'پایین', 'alipour-store' ); ?></button> <button type="button" class="button-link button-link-delete alipour-slide-remove"><?php esc_html_e( 'حذف اسلاید', 'alipour-store' ); ?></button></p>
			</fieldset>
		<?php endforeach; ?>
	</div>
	<p><button type="button" class="button alipour-slide-add"><?php esc_html_e( 'افزودن اسلاید', 'alipour-store' ); ?></button></p>
	<?php
}

/** Fixed slots for the repeating blocks; empty slots are dropped on save. */
function alipour_home_admin_items( $type, $block, $prefix ) {
	$limits = alipour_home_item_limits();
	$items  = array_pad( array_values( $block['items'] ), $limits[ $type ], array() );
	$icons  = alipour_home_icons();
	echo '<div class="alipour-home-items">';
	foreach ( $items as $i => $item ) {
		$item = wp_parse_args( $item, array( 'image_id' => 0, 'image_mobile_id' => 0, 'link' => '', 'title' => '', 'text' => '', 'icon' => 'shield' ) );
		$name = $prefix . '[items][' . $i . ']';
		echo '<div class="alipour-home-item">';
		if ( 'trust' === $type ) {
			?>
			<label><?php esc_html_e( 'آیکون', 'alipour-store' ); ?>
				<select name="<?php echo esc_attr( $name ); ?>[icon]">
					<?php foreach ( $icons as $key => $icon ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $item['icon'], $key ); ?>><?php echo esc_html( $icon['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'عنوان', 'alipour-store' ); ?><input type="text" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $item['title'] ); ?>"></label>
			<label><?php esc_html_e( 'توضیح کوتاه', 'alipour-store' ); ?><input type="text" name="<?php echo esc_attr( $name ); ?>[text]" value="<?php echo esc_attr( $item['text'] ); ?>"></label>
			<?php
		} else {
			alipour_home_admin_media( $name . '[image_id]', $item['image_id'], 'brands' === $type ? __( 'لوگوی برند', 'alipour-store' ) : ( 'slider' === $type ? __( 'تصویر دسکتاپ', 'alipour-store' ) : __( 'تصویر بنر', 'alipour-store' ) ) );
			if ( 'slider' === $type ) {
				alipour_home_admin_media( $name . '[image_mobile_id]', $item['image_mobile_id'], __( 'تصویر موبایل (اختیاری)', 'alipour-store' ) );
			}
			?>
			<label><?php echo esc_html( 'brands' === $type ? __( 'نام برند', 'alipour-store' ) : __( 'متن جایگزین تصویر (alt)', 'alipour-store' ) ); ?><input type="text" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $item['title'] ); ?>"></label>
			<label><?php esc_html_e( 'نشانی لینک (URL کامل)', 'alipour-store' ); ?><input type="url" name="<?php echo esc_attr( $name ); ?>[link]" value="<?php echo esc_attr( $item['link'] ); ?>"></label>
			<?php
		}
		echo '</div>';
	}
	echo '</div>';
}

/** Render a server-side row and the same markup for client-side templates. */
function alipour_home_admin_row( $block, $index ) {
	$type   = $block['type'];
	$names  = alipour_home_block_names();
	$prefix = 'blocks[' . $index . ']';
	?>
	<fieldset class="alipour-home-row">
		<legend><strong><?php echo esc_html( $names[ $type ] ); ?></strong></legend>
		<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[type]" value="<?php echo esc_attr( $type ); ?>">

		<?php if ( 'hero' === $type || 'products' === $type || 'brands' === $type ) : ?>
		<p><label><?php echo esc_html( 'brands' === $type ? __( 'عنوان بخش (اختیاری)', 'alipour-store' ) : __( 'عنوان', 'alipour-store' ) ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[title]" value="<?php echo esc_attr( $block['title'] ); ?>"></label></p>
		<?php endif; ?>

		<?php if ( 'hero' === $type ) : ?>
		<p><label><?php esc_html_e( 'نوع بنر', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[layout]">
			<option value="split" <?php selected( $block['layout'], 'split' ); ?>><?php esc_html_e( 'متن و تصویر کنار هم', 'alipour-store' ); ?></option>
			<option value="full" <?php selected( $block['layout'], 'full' ); ?>><?php esc_html_e( 'تصویر تمام‌عرض (متن داخل خود تصویر)', 'alipour-store' ); ?></option>
		</select></label></p>
		<p class="description"><?php esc_html_e( 'در حالت تمام‌عرض فقط تصویر نمایش داده می‌شود؛ عنوان به‌عنوان متن جایگزین تصویر و نشانی دکمه به‌عنوان لینک کل بنر استفاده می‌شود. اندازه پیشنهادی تصویر دسکتاپ ۱۳۷۶×۴۸۰ و موبایل ۸۰۰×۶۰۰ پیکسل است.', 'alipour-store' ); ?></p>
		<p><label><?php esc_html_e( 'زیرعنوان', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[subtitle]" value="<?php echo esc_attr( $block['subtitle'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'نشان کوچک', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[badge]" value="<?php echo esc_attr( $block['badge'] ); ?>"></label></p>
		<?php alipour_home_admin_media( $prefix . '[image_id]', $block['image_id'], __( 'تصویر بنر (دسکتاپ)', 'alipour-store' ) ); ?>
		<?php alipour_home_admin_media( $prefix . '[image_mobile_id]', $block['image_mobile_id'], __( 'تصویر موبایل (اختیاری، فقط برای بنر تمام‌عرض)', 'alipour-store' ) ); ?>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[placeholder]" value="1" <?php checked( $block['placeholder'] ); ?>> <?php esc_html_e( 'اگر تصویری انتخاب نشده، تصویر جایگزین نمایش داده شود.', 'alipour-store' ); ?></label></p>
		<p class="description"><?php esc_html_e( 'چند بنر اصلی پشت‌سرهم، یک اسلایدر با تعویض خودکار می‌سازند.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'hero' === $type ) : ?>
		<p><label><?php esc_html_e( 'نشانی دکمهٔ بنر (URL کامل)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link]" value="<?php echo esc_attr( $block['link'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'متن دکمه', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link_label]" value="<?php echo esc_attr( $block['link_label'] ); ?>"></label></p>
		<?php endif; ?>

		<?php if ( 'banner_grid' === $type ) : ?>
		<p><label><?php esc_html_e( 'تعداد ستون', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[columns]">
			<?php foreach ( array( 1, 2, 3, 4 ) as $columns ) : ?>
				<option value="<?php echo esc_attr( $columns ); ?>" <?php selected( $block['columns'], $columns ); ?>><?php echo esc_html( number_format_i18n( $columns ) ); ?></option>
			<?php endforeach; ?>
		</select></label></p>
		<p class="description"><?php esc_html_e( 'تصاویر با نسبت ۱۶ به ۹ (مثلاً ۹۶۰×۵۴۰ پیکسل) بهترین نتیجه را می‌دهند. خانه‌های خالی نادیده گرفته می‌شوند.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'trust' === $type ) : ?>
		<p class="description"><?php esc_html_e( 'همین موارد در صفحهٔ محصول نیز به‌عنوان مزایای خرید نمایش داده می‌شوند.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'slider' === $type ) : ?>
		<p><label><?php esc_html_e( 'عرض اسلایدر', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[width]">
			<option value="container" <?php selected( $block['width'], 'container' ); ?>><?php esc_html_e( 'هم‌عرض محتوای سایت', 'alipour-store' ); ?></option>
			<option value="full" <?php selected( $block['width'], 'full' ); ?>><?php esc_html_e( 'تمام‌عرض صفحه', 'alipour-store' ); ?></option>
		</select></label></p>
		<p><label><?php esc_html_e( 'اندازهٔ اسلایدر', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[size_preset]">
			<option value="wide" <?php selected( $block['size_preset'], 'wide' ); ?>><?php esc_html_e( 'عریض', 'alipour-store' ); ?></option>
			<option value="standard" <?php selected( $block['size_preset'], 'standard' ); ?>><?php esc_html_e( 'استاندارد', 'alipour-store' ); ?></option>
			<option value="compact" <?php selected( $block['size_preset'], 'compact' ); ?>><?php esc_html_e( 'کم‌ارتفاع', 'alipour-store' ); ?></option>
		</select></label></p>
		<p>
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[autoplay]" value="0"><label><input class="alipour-slider-autoplay" type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[autoplay]" value="1" <?php checked( $block['autoplay'] ); ?>> <?php esc_html_e( 'تعویض خودکار اسلایدها', 'alipour-store' ); ?></label>
			&nbsp; <label class="alipour-slider-interval"><?php esc_html_e( 'فاصلهٔ زمانی', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[interval]">
				<?php foreach ( array( 5, 7, 10 ) as $seconds ) : ?><option value="<?php echo esc_attr( $seconds ); ?>" <?php selected( (int) $block['interval'], $seconds ); ?>><?php echo esc_html( sprintf( __( '%s ثانیه', 'alipour-store' ), number_format_i18n( $seconds ) ) ); ?></option><?php endforeach; ?>
			</select></label>
			&nbsp; <input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[arrows]" value="0"><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[arrows]" value="1" <?php checked( $block['arrows'] ); ?>> <?php esc_html_e( 'نمایش فلش‌ها', 'alipour-store' ); ?></label>
			&nbsp; <input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[dots]" value="0"><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[dots]" value="1" <?php checked( $block['dots'] ); ?>> <?php esc_html_e( 'نمایش نقطه‌های راهنما', 'alipour-store' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'با یک اسلاید، بنر ثابت است؛ دو اسلاید یا بیشتر به شکل اسلایدر درمی‌آیند. این نوع فقط تصویر و لینک دارد؛ برای تیتر، متن و دکمهٔ روی بنر از «بنر شاخص متنی» استفاده کنید. تصویر ممکن است از لبه‌ها کمی برش بخورد؛ متن مهم را نزدیک لبه نگذارید.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'slider' === $type ) : alipour_home_admin_slider_items( $block, $prefix ); endif; ?>
		<?php if ( in_array( $type, array( 'banner_grid', 'brands', 'trust' ), true ) ) : alipour_home_admin_items( $type, $block, $prefix ); endif; ?>

		<?php if ( 'categories' === $type ) : ?>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[automatic]" value="1" <?php checked( $block['automatic'] ); ?>> <?php esc_html_e( 'نمایش خودکار دسته‌های اصلی دارای محصول (به ترتیب ووکامرس)', 'alipour-store' ); ?></label></p>
		<p class="description"><?php esc_html_e( 'ترتیب نمایش خودکار از «محصولات ← دسته‌ها» می‌آید: درگ‌دراپ کنید یا در ویرایش هر دسته فیلد Order را تغییر دهید. دسته‌های بدون Order به‌صورت الفبایی نمایش داده می‌شوند.', 'alipour-store' ); ?></p>
		<?php $top_categories = alipour_home_admin_top_categories(); ?>
		<?php if ( $top_categories ) : ?>
		<div class="alipour-category-picker">
			<label><?php esc_html_e( 'افزودن دسته اصلی (حالت دستی)', 'alipour-store' ); ?><br>
				<select class="alipour-category-select">
					<?php foreach ( $top_categories as $term ) : ?>
					<option value="<?php echo esc_attr( $term->term_id ); ?>"><?php echo esc_html( $term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="button" class="button alipour-add-category"><?php esc_html_e( 'افزودن به فهرست', 'alipour-store' ); ?></button>
		</div>
		<?php endif; ?>
		<input type="hidden" class="alipour-category-ids" name="<?php echo esc_attr( $prefix ); ?>[categories]" value="<?php echo esc_attr( implode( ',', $block['categories'] ) ); ?>">
		<ol class="alipour-category-list" aria-label="<?php esc_attr_e( 'ترتیب دسته‌های دستی', 'alipour-store' ); ?>">
			<?php foreach ( $block['categories'] as $category_id ) : $category_term = get_term( (int) $category_id, 'product_cat' ); if ( ! $category_term || is_wp_error( $category_term ) || 0 !== (int) $category_term->parent ) { continue; } ?>
				<li data-category-id="<?php echo esc_attr( $category_term->term_id ); ?>"><span><?php echo esc_html( $category_term->name ); ?></span> <button type="button" class="button-link button-link-delete alipour-remove-category"><?php esc_html_e( 'حذف', 'alipour-store' ); ?></button></li>
			<?php endforeach; ?>
		</ol>
		<p class="description"><?php esc_html_e( 'با انتخاب از فهرست و زدن «افزودن به فهرست»، دسته به انتهای ترتیب دستی اضافه می‌شود. برای تغییر ترتیب، دسته‌ها را حذف و دوباره به ترتیب دلخواه اضافه کنید.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'products' === $type ) : ?>
		<p><label><?php esc_html_e( 'روش انتخاب محصول', 'alipour-store' ); ?> <select class="alipour-selection-mode" name="<?php echo esc_attr( $prefix ); ?>[selection_mode]">
			<option value="automatic" <?php selected( $block['selection_mode'], 'automatic' ); ?>><?php esc_html_e( 'خودکار با فیلتر', 'alipour-store' ); ?></option>
			<option value="manual" <?php selected( $block['selection_mode'], 'manual' ); ?>><?php esc_html_e( 'انتخاب دستی محصول‌ها', 'alipour-store' ); ?></option>
		</select></label></p>
		<div class="alipour-manual-selection"<?php echo 'manual' !== $block['selection_mode'] ? ' hidden' : ''; ?>><?php alipour_home_admin_product_picker( $block, $prefix ); ?></div>
		<div class="alipour-automatic-selection"<?php echo 'manual' === $block['selection_mode'] ? ' hidden' : ''; ?>>
			<p><label><?php esc_html_e( 'مجموعهٔ پایه', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[source]">
				<option value="all" <?php selected( $block['source'], 'all' ); ?>><?php esc_html_e( 'همهٔ محصولات', 'alipour-store' ); ?></option>
				<option value="sale" <?php selected( $block['source'], 'sale' ); ?>><?php esc_html_e( 'فقط تخفیف‌دارها', 'alipour-store' ); ?></option>
				<option value="featured" <?php selected( $block['source'], 'featured' ); ?>><?php esc_html_e( 'فقط محصولات منتخب', 'alipour-store' ); ?></option>
			</select></label></p>
			<p><label><?php esc_html_e( 'ترتیب محصولات', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[sort]">
				<option value="newest" <?php selected( $block['sort'], 'newest' ); ?>><?php esc_html_e( 'جدیدترین', 'alipour-store' ); ?></option>
				<option value="bestselling" <?php selected( $block['sort'], 'bestselling' ); ?>><?php esc_html_e( 'پرفروش‌ترین', 'alipour-store' ); ?></option>
				<option value="price_low" <?php selected( $block['sort'], 'price_low' ); ?>><?php esc_html_e( 'ارزان‌ترین', 'alipour-store' ); ?></option>
				<option value="price_high" <?php selected( $block['sort'], 'price_high' ); ?>><?php esc_html_e( 'گران‌ترین', 'alipour-store' ); ?></option>
				<option value="menu_order" <?php selected( $block['sort'], 'menu_order' ); ?>><?php esc_html_e( 'ترتیب فروشگاه', 'alipour-store' ); ?></option>
			</select></label></p>
			<?php alipour_home_admin_product_filter_groups( $block, $prefix ); ?>
		</div>
		<p><label><?php esc_html_e( 'مقصد دکمه', 'alipour-store' ); ?> <select class="alipour-link-mode" name="<?php echo esc_attr( $prefix ); ?>[link_mode]">
			<option value="automatic" <?php selected( $block['link_mode'], 'automatic' ); ?>><?php esc_html_e( 'خودکار بر اساس انتخاب محصولات', 'alipour-store' ); ?></option>
			<option value="custom" <?php selected( $block['link_mode'], 'custom' ); ?>><?php esc_html_e( 'لینک دلخواه', 'alipour-store' ); ?></option>
		</select></label></p>
		<p class="description"><?php esc_html_e( 'فقط یک دکمه کنار عنوان ریل نمایش داده می‌شود. «مقصد دکمه» روش ساخت نشانی همان دکمه است: خودکار یعنی رفتن به فهرست محصولات همین ریل؛ لینک دلخواه یعنی استفاده از نشانی جایگزین زیر. این دو مقصد، دو دکمهٔ جداگانه نیستند.', 'alipour-store' ); ?></p>
		<p class="alipour-custom-link"><label><?php esc_html_e( 'نشانی جایگزین همان دکمه (فقط در حالت لینک دلخواه)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link]" value="<?php echo esc_attr( $block['link'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'متن دکمهٔ کنار عنوان ریل', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link_label]" value="<?php echo esc_attr( $block['link_label'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'حداکثر تعداد محصول (۱ تا ۱۲)', 'alipour-store' ); ?> <input type="number" min="1" max="12" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[limit]" value="<?php echo esc_attr( $block['limit'] ); ?>"></label></p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[show_empty]" value="1" <?php checked( $block['show_empty'] ); ?>> <?php esc_html_e( 'در صورت نبود محصول، پیام آماده‌سازی نمایش داده شود.', 'alipour-store' ); ?></label></p>
		<?php endif; ?>

		<p><button type="button" class="button alipour-row-up"><?php esc_html_e( 'بالا', 'alipour-store' ); ?></button> <button type="button" class="button alipour-row-down"><?php esc_html_e( 'پایین', 'alipour-store' ); ?></button> <button type="button" class="button alipour-row-remove"><?php esc_html_e( 'حذف', 'alipour-store' ); ?></button></p>
	</fieldset>
	<?php
}

function alipour_home_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$blocks = alipour_get_builtin_home_blocks();
	$names  = alipour_home_block_names();
	$add    = array(
		'slider'      => __( 'افزودن اسلایدر تصویری', 'alipour-store' ),
		'hero'        => __( 'افزودن بنر شاخص متنی', 'alipour-store' ),
		'banner_grid' => __( 'افزودن بنرهای کنار هم', 'alipour-store' ),
		'categories'  => __( 'افزودن دسته‌ها', 'alipour-store' ),
		'products'    => __( 'افزودن ریل محصول', 'alipour-store' ),
		'brands'      => __( 'افزودن برندها', 'alipour-store' ),
		'trust'       => __( 'افزودن نوار اعتماد', 'alipour-store' ),
	);
	?>
	<div class="wrap" dir="rtl">
		<h1><?php esc_html_e( 'صفحه اول فروشگاه', 'alipour-store' ); ?></h1>
		<p><?php esc_html_e( 'بلوک‌ها را اضافه کنید، با دکمه‌های بالا و پایین ترتیب دهید و ذخیره کنید. قبل از اولین ذخیره، نمونه‌های اولیه زیر نمایش داده می‌شوند؛ حذف همه و ذخیره، صفحه را عمداً خالی می‌کند. با ذخیره در این صفحه، همین تنظیمات به‌عنوان منبع فعال صفحهٔ اصلی انتخاب می‌شوند؛ تنظیمات ACF حذف نمی‌شوند.', 'alipour-store' ); ?></p>
		<?php if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- informational flag only. ?><div class="notice notice-success"><p><?php esc_html_e( 'تنظیمات ذخیره شد.', 'alipour-store' ); ?></p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="alipour_save_home_blocks">
			<?php wp_nonce_field( 'alipour_save_home_blocks' ); ?>
			<div id="alipour-home-rows" data-next="<?php echo esc_attr( count( $blocks ) ); ?>"><?php foreach ( $blocks as $index => $block ) { alipour_home_admin_row( $block, $index ); } ?></div>
			<p><?php foreach ( $add as $type => $label ) : ?><button type="button" class="button alipour-add-row" data-type="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></button> <?php endforeach; ?></p>
			<?php submit_button( __( 'ذخیره صفحه اول', 'alipour-store' ) ); ?>
		</form>
		<?php
		foreach ( array_keys( $names ) as $type ) :
			$blank = alipour_normalize_home_blocks( array( array( 'type' => $type ) ) )[0];
			if ( 'trust' === $type ) {
				$blank['items'] = alipour_normalize_home_items( 'trust', alipour_home_trust_defaults() );
			}
			?>
			<template id="alipour-template-<?php echo esc_attr( $type ); ?>"><?php alipour_home_admin_row( $blank, '__index__' ); ?></template>
		<?php endforeach; ?>
	</div>
	<?php
}
