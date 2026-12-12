<?php
/** Search works as a normal GET form even without JavaScript.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$search_id  = wp_unique_id( 'product-search-' );
$results_id = wp_unique_id( 'search-results-' );
?>
<form class="search-box js-search-box" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-search-nonce="<?php echo esc_attr( wp_create_nonce( 'alipour_search' ) ); ?>" data-empty="<?php esc_attr_e( 'محصولی پیدا نشد.', 'alipour-store' ); ?>" data-error="<?php esc_attr_e( 'جستجوی زنده در دسترس نیست؛ فرم را ارسال کنید.', 'alipour-store' ); ?>" data-loading="<?php esc_attr_e( 'در حال جستجوی محصولات', 'alipour-store' ); ?>">
	<svg class="search-box__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
	<label class="sr-only" for="<?php echo esc_attr( $search_id ); ?>"><?php esc_html_e( 'جستجوی کالا', 'alipour-store' ); ?></label>
	<input id="<?php echo esc_attr( $search_id ); ?>" type="search" class="search-box__input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'جستجو', 'alipour-store' ); ?>" autocomplete="off" aria-label="<?php esc_attr_e( 'جستجوی کالا', 'alipour-store' ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $results_id ); ?>" maxlength="80">
	<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
	<div id="<?php echo esc_attr( $results_id ); ?>" class="search-dropdown" hidden aria-live="polite"></div>
	<button class="sr-only" type="submit"><?php esc_html_e( 'جستجو', 'alipour-store' ); ?></button>
</form>
