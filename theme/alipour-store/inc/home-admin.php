<?php
/** Built-in editor when ACF Pro Flexible Content is unavailable.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_home_block_names() {
	return array(
		'slider'      => __( 'اسلایدر بنر', 'alipour-store' ),
		'hero'        => __( 'بنر اصلی (متن و تصویر)', 'alipour-store' ),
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

function alipour_home_admin_assets( $hook ) {
	if ( 'appearance_page_alipour-home' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	$css = '/assets/css/home-admin.css';
	wp_enqueue_style( 'alipour-home-admin', get_theme_file_uri( $css ), array(), (string) filemtime( get_theme_file_path( $css ) ) );
	$path = '/assets/js/home-admin.js';
	wp_enqueue_script( 'alipour-home-admin', get_theme_file_uri( $path ), array(), (string) filemtime( get_theme_file_path( $path ) ), true );
}
add_action( 'admin_enqueue_scripts', 'alipour_home_admin_assets' );

function alipour_home_admin_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'شما مجوز انجام این کار را ندارید.', 'alipour-store' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'alipour_save_home_blocks' );
	$rows = isset( $_POST['blocks'] ) && is_array( $_POST['blocks'] ) ? wp_unslash( $_POST['blocks'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- normalized below.
	update_option( 'alipour_home_blocks', alipour_normalize_home_blocks( array_values( $rows ) ), false );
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

		<?php if ( 'hero' === $type || 'products' === $type ) : ?>
		<p><label><?php esc_html_e( 'نشانی دکمه (URL کامل)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link]" value="<?php echo esc_attr( $block['link'] ); ?>"></label></p>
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
		<p>
			<label><?php esc_html_e( 'ارتفاع دسکتاپ (پیکسل)', 'alipour-store' ); ?> <input type="number" min="160" max="900" step="10" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[height_desktop]" value="<?php echo esc_attr( $block['height_desktop'] ); ?>"></label>
			&nbsp; <label><?php esc_html_e( 'ارتفاع موبایل (پیکسل)', 'alipour-store' ); ?> <input type="number" min="120" max="700" step="10" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[height_mobile]" value="<?php echo esc_attr( $block['height_mobile'] ); ?>"></label>
		</p>
		<p>
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[autoplay]" value="0"><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[autoplay]" value="1" <?php checked( $block['autoplay'] ); ?>> <?php esc_html_e( 'تعویض خودکار', 'alipour-store' ); ?></label>
			&nbsp; <label><?php esc_html_e( 'هر چند ثانیه', 'alipour-store' ); ?> <input type="number" min="3" max="15" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[interval]" value="<?php echo esc_attr( $block['interval'] ); ?>"></label>
			&nbsp; <input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[arrows]" value="0"><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[arrows]" value="1" <?php checked( $block['arrows'] ); ?>> <?php esc_html_e( 'فلش‌ها (دسکتاپ)', 'alipour-store' ); ?></label>
			&nbsp; <input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[dots]" value="0"><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[dots]" value="1" <?php checked( $block['dots'] ); ?>> <?php esc_html_e( 'نقطه‌ها', 'alipour-store' ); ?></label>
		</p>
		<p class="description"><?php esc_html_e( 'با یک بنر، نمایش ثابت است و با دو بنر یا بیشتر اسلایدر می‌شود. ارتفاع ثابت است، پس لبه‌های تصویر در صفحه‌های مختلف کمی بریده می‌شود: تصویر دسکتاپ را حدود ۱۹۲۰ پیکسل عرض و تصویر موبایل را حدود ۸۰۰ پیکسل عرض بسازید و متن مهم را وسط تصویر بگذارید.', 'alipour-store' ); ?></p>
		<?php endif; ?>

		<?php if ( 'slider' === $type || 'banner_grid' === $type || 'brands' === $type || 'trust' === $type ) : alipour_home_admin_items( $type, $block, $prefix ); endif; ?>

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
		<p><label><?php esc_html_e( 'منبع محصول', 'alipour-store' ); ?> <select class="alipour-product-source" name="<?php echo esc_attr( $prefix ); ?>[source]">
			<option value="latest" <?php selected( $block['source'], 'latest' ); ?>><?php esc_html_e( 'جدیدترین', 'alipour-store' ); ?></option>
			<option value="sale" <?php selected( $block['source'], 'sale' ); ?>><?php esc_html_e( 'تخفیف‌دار', 'alipour-store' ); ?></option>
			<option value="bestselling" <?php selected( $block['source'], 'bestselling' ); ?>><?php esc_html_e( 'پرفروش‌ترین', 'alipour-store' ); ?></option>
			<option value="featured" <?php selected( $block['source'], 'featured' ); ?>><?php esc_html_e( 'منتخب فروشگاه', 'alipour-store' ); ?></option>
			<option value="category" <?php selected( $block['source'], 'category' ); ?>><?php esc_html_e( 'دسته مشخص', 'alipour-store' ); ?></option>
		</select></label></p>
		<p class="alipour-category-source"><label><?php esc_html_e( 'دسته (برای منبع «دسته مشخص»)', 'alipour-store' ); ?> <?php alipour_home_admin_category_select( $prefix . '[category]', $block['category'] ); ?></label></p>
		<p><label><?php esc_html_e( 'مقصد دکمه', 'alipour-store' ); ?> <select class="alipour-link-mode" name="<?php echo esc_attr( $prefix ); ?>[link_mode]">
			<option value="automatic" <?php selected( $block['link_mode'], 'automatic' ); ?>><?php esc_html_e( 'خودکار بر اساس منبع محصول', 'alipour-store' ); ?></option>
			<option value="custom" <?php selected( $block['link_mode'], 'custom' ); ?>><?php esc_html_e( 'لینک دلخواه', 'alipour-store' ); ?></option>
		</select></label></p>
		<p class="alipour-custom-link"><label><?php esc_html_e( 'آدرس دلخواه دکمه (اختیاری)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link]" value="<?php echo esc_attr( $block['link'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'تعداد محصول (۱ تا ۱۲)', 'alipour-store' ); ?> <input type="number" min="1" max="12" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[limit]" value="<?php echo esc_attr( $block['limit'] ); ?>"></label></p>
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
		'slider'      => __( 'افزودن اسلایدر بنر', 'alipour-store' ),
		'hero'        => __( 'افزودن بنر اصلی (متن و تصویر)', 'alipour-store' ),
		'banner_grid' => __( 'افزودن بنرهای کنار هم', 'alipour-store' ),
		'categories'  => __( 'افزودن دسته‌ها', 'alipour-store' ),
		'products'    => __( 'افزودن ریل محصول', 'alipour-store' ),
		'brands'      => __( 'افزودن برندها', 'alipour-store' ),
		'trust'       => __( 'افزودن نوار اعتماد', 'alipour-store' ),
	);
	?>
	<div class="wrap" dir="rtl">
		<h1><?php esc_html_e( 'صفحه اول فروشگاه', 'alipour-store' ); ?></h1>
		<p><?php esc_html_e( 'بلوک‌ها را اضافه کنید، با دکمه‌های بالا و پایین ترتیب دهید و ذخیره کنید. قبل از اولین ذخیره، نمونه‌های اولیه زیر نمایش داده می‌شوند؛ حذف همه و ذخیره، صفحه را عمداً خالی می‌کند. تنظیمات ذخیره‌شده ACF Pro اولویت دارند.', 'alipour-store' ); ?></p>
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
