<?php
/** Built-in editor when ACF Pro Flexible Content is unavailable.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

function alipour_home_admin_menu() {
	add_theme_page( __( 'صفحه اول فروشگاه', 'alipour-store' ), __( 'صفحه اول فروشگاه', 'alipour-store' ), 'manage_options', 'alipour-home', 'alipour_home_admin_page' );
}
add_action( 'admin_menu', 'alipour_home_admin_menu' );

function alipour_home_admin_assets( $hook ) {
	if ( 'appearance_page_alipour-home' !== $hook ) {
		return;
	}
	wp_enqueue_media();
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
	wp_safe_redirect( add_query_arg( array( 'page' => 'alipour-home', 'updated' => '1' ), admin_url( 'themes.php' ) ) );
	exit;
}
add_action( 'admin_post_alipour_save_home_blocks', 'alipour_home_admin_save' );

/** Render a server-side row and the same markup for client-side templates. */
function alipour_home_admin_row( $block, $index ) {
	$type  = $block['type'];
	$names = array( 'hero' => __( 'بنر', 'alipour-store' ), 'categories' => __( 'دسته‌ها', 'alipour-store' ), 'products' => __( 'ریل محصول', 'alipour-store' ) );
	$prefix = 'blocks[' . $index . ']';
	?>
	<fieldset class="alipour-home-row" style="border:1px solid #c3c4c7;padding:16px;margin:16px 0;background:#fff">
		<legend><strong><?php echo esc_html( $names[ $type ] ); ?></strong></legend>
		<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[type]" value="<?php echo esc_attr( $type ); ?>">
		<?php if ( 'hero' === $type || 'products' === $type ) : ?>
		<p><label><?php esc_html_e( 'عنوان', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[title]" value="<?php echo esc_attr( $block['title'] ); ?>"></label></p>
		<?php endif; ?>
		<?php if ( 'hero' === $type ) : ?>
		<p><label><?php esc_html_e( 'زیرعنوان', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[subtitle]" value="<?php echo esc_attr( $block['subtitle'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'نشان کوچک', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[badge]" value="<?php echo esc_attr( $block['badge'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'شناسه تصویر کتابخانه رسانه', 'alipour-store' ); ?><br><input type="number" min="0" class="small-text alipour-image-id" name="<?php echo esc_attr( $prefix ); ?>[image_id]" value="<?php echo esc_attr( $block['image_id'] ); ?>"></label> <button type="button" class="button alipour-select-image"><?php esc_html_e( 'انتخاب تصویر', 'alipour-store' ); ?></button></p>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[placeholder]" value="1" <?php checked( $block['placeholder'] ); ?>> <?php esc_html_e( 'اگر تصویری انتخاب نشده، تصویر جایگزین نمایش داده شود.', 'alipour-store' ); ?></label></p>
		<?php endif; ?>
		<?php if ( 'hero' === $type || 'products' === $type ) : ?>
		<p><label><?php esc_html_e( 'نشانی دکمه (URL کامل)', 'alipour-store' ); ?><br><input type="url" class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link]" value="<?php echo esc_attr( $block['link'] ); ?>"></label></p>
		<p><label><?php esc_html_e( 'متن دکمه', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[link_label]" value="<?php echo esc_attr( $block['link_label'] ); ?>"></label></p>
		<?php endif; ?>
		<?php if ( 'categories' === $type ) : ?>
		<p><label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[automatic]" value="1" <?php checked( $block['automatic'] ); ?>> <?php esc_html_e( 'نمایش خودکار دسته‌های اصلی دارای محصول', 'alipour-store' ); ?></label></p>
		<p><label><?php esc_html_e( 'در حالت دستی: شناسه دسته‌های محصول به ترتیب، جداشده با ویرگول انگلیسی', 'alipour-store' ); ?><br><input class="regular-text" name="<?php echo esc_attr( $prefix ); ?>[categories]" value="<?php echo esc_attr( implode( ',', $block['categories'] ) ); ?>"></label></p>
		<?php endif; ?>
		<?php if ( 'products' === $type ) : ?>
		<p><label><?php esc_html_e( 'منبع محصول', 'alipour-store' ); ?> <select name="<?php echo esc_attr( $prefix ); ?>[source]">
			<option value="latest" <?php selected( $block['source'], 'latest' ); ?>><?php esc_html_e( 'جدیدترین', 'alipour-store' ); ?></option>
			<option value="sale" <?php selected( $block['source'], 'sale' ); ?>><?php esc_html_e( 'تخفیف‌دار', 'alipour-store' ); ?></option>
			<option value="category" <?php selected( $block['source'], 'category' ); ?>><?php esc_html_e( 'دسته مشخص', 'alipour-store' ); ?></option>
		</select></label></p>
		<p><label><?php esc_html_e( 'شناسه دسته برای منبع دسته مشخص', 'alipour-store' ); ?> <input type="number" min="0" class="small-text" name="<?php echo esc_attr( $prefix ); ?>[category]" value="<?php echo esc_attr( $block['category'] ); ?>"></label></p>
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
	?>
	<div class="wrap" dir="rtl">
		<h1><?php esc_html_e( 'صفحه اول فروشگاه', 'alipour-store' ); ?></h1>
		<p><?php esc_html_e( 'بلوک‌ها را اضافه کنید، ترتیب دهید و ذخیره کنید. قبل از اولین ذخیره، نمونه‌های اولیه زیر نمایش داده می‌شوند؛ حذف همه و ذخیره، صفحه را عمداً خالی می‌کند. شناسه دسته در صفحه ویرایش دسته ووکامرس قابل مشاهده است. تنظیمات ذخیره‌شده ACF Pro اولویت دارند.', 'alipour-store' ); ?></p>
		<?php if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- informational flag only. ?><div class="notice notice-success"><p><?php esc_html_e( 'تنظیمات ذخیره شد.', 'alipour-store' ); ?></p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="alipour_save_home_blocks">
			<?php wp_nonce_field( 'alipour_save_home_blocks' ); ?>
			<div id="alipour-home-rows" data-next="<?php echo esc_attr( count( $blocks ) ); ?>"><?php foreach ( $blocks as $index => $block ) { alipour_home_admin_row( $block, $index ); } ?></div>
			<p><?php foreach ( array( 'hero' => __( 'افزودن بنر', 'alipour-store' ), 'categories' => __( 'افزودن دسته‌ها', 'alipour-store' ), 'products' => __( 'افزودن ریل محصول', 'alipour-store' ) ) as $type => $label ) : ?><button type="button" class="button alipour-add-row" data-type="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></button> <?php endforeach; ?></p>
			<?php submit_button( __( 'ذخیره صفحه اول', 'alipour-store' ) ); ?>
		</form>
		<?php foreach ( array( 'hero', 'categories', 'products' ) as $type ) : $blank = alipour_normalize_home_blocks( array( array( 'type' => $type ) ) )[0]; ?>
			<template id="alipour-template-<?php echo esc_attr( $type ); ?>"><?php alipour_home_admin_row( $blank, '__index__' ); ?></template>
		<?php endforeach; ?>
	</div>
	<?php
}
