<?php
/**
 * Header search form with live-search dropdown container.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form role="search" method="get" class="ms-search__form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="ms-search-input"><?php esc_html_e( 'جست‌وجوی محصولات', 'mobile-store' ); ?></label>
	<button type="submit" class="ms-search__submit" aria-label="<?php esc_attr_e( 'جست‌وجو', 'mobile-store' ); ?>">
		<?php echo wp_kses( mobile_store_icon( 'search', 18 ), mobile_store_icon_allowed_html() ); ?>
	</button>
	<input
		type="search"
		id="ms-search-input"
		class="ms-search__input"
		name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'جستجو', 'mobile-store' ); ?>"
		autocomplete="off"
		aria-controls="ms-live"
		aria-expanded="false"
	>
	<?php if ( function_exists( 'is_woocommerce' ) ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<div class="ms-live" id="ms-live" hidden aria-live="polite"></div>
</form>
