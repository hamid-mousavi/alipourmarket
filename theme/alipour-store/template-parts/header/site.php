<?php
/** Shared header and navigation.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$shop_url    = $shop_url ? $shop_url : home_url( '/' );
$account_url = $account_url ? $account_url : wp_login_url();
$logged_in   = is_user_logged_in();
$orders_url  = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : $account_url;
$quick_buy_url = $logged_in && function_exists( 'alipour_quick_buy_page_url' ) ? alipour_quick_buy_page_url() : '';
$on_quick_buy = function_exists( 'alipour_is_quick_buy_page' ) && alipour_is_quick_buy_page();
$on_orders   = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'orders' );
$locations   = get_nav_menu_locations();
$menu_items  = ! empty( $locations['primary'] ) ? wp_get_nav_menu_items( $locations['primary'] ) : array();
$groups      = array();
if ( $menu_items ) {
	foreach ( $menu_items as $item ) {
		if ( ! $item->menu_item_parent ) {
			$term_id = 'product_cat' === $item->object ? absint( $item->object_id ) : 0;
			$term    = $term_id ? get_term( $term_id, 'product_cat' ) : null;
			if ( ! ( $term instanceof WP_Term ) ) {
				$term_id = 0;
			}
			$groups[] = array(
				'title'         => $item->title,
				'url'           => $item->url,
				'term_id'       => $term_id,
				'thumbnail_id'  => $term_id ? absint( get_term_meta( $term_id, 'thumbnail_id', true ) ) : 0,
			);
		}
	}
} elseif ( taxonomy_exists( 'product_cat' ) ) {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( ! $term->parent ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$groups[] = array(
						'title'        => $term->name,
						'url'          => $link,
						'term_id'      => (int) $term->term_id,
						'thumbnail_id' => absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) ),
					);
				}
			}
		}
	}
}
$groups           = array_values( $groups );
$category_brands  = $groups ? alipour_get_category_brands( array_column( $groups, 'term_id' ) ) : array();
?>
<header class="site-header"<?php if ( class_exists( 'WooCommerce' ) ) : ?> data-cart-api-url="<?php echo esc_url( rest_url( 'wc/store/v1/cart' ) ); ?>"<?php endif; ?>>
	<div class="container site-header__inner">
		<div class="site-header__top">
			<?php if ( has_custom_logo() ) : ?>
				<span class="site-header__brand"><?php the_custom_logo(); ?></span>
			<?php else : ?>
				<a class="site-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
			<?php endif; ?>
			<?php if ( $groups ) : ?>
				<button type="button" class="site-header__cat-trigger js-megamenu-trigger" aria-expanded="false" aria-controls="megamenu">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
					<span><?php esc_html_e( 'دسته‌بندی', 'alipour-store' ); ?></span>
				</button>
				<noscript><a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'فروشگاه', 'alipour-store' ); ?></a></noscript>
			<?php else : ?><a class="site-header__cat-trigger" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'فروشگاه', 'alipour-store' ); ?></a><?php endif; ?>
			<?php if ( $cart_url ) : ?><a class="site-header__action-link site-header__mobile-cart site-header__cart-link" href="<?php echo esc_url( $cart_url ); ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.5"/></svg><span class="screen-reader-text"><?php esc_html_e( 'سبد خرید', 'alipour-store' ); ?></span><?php echo alipour_cart_count_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped badge markup. ?></a><?php endif; ?>
		</div>
		<div class="site-header__search-wrap"><?php get_search_form(); ?></div>
		<nav class="site-header__actions site-header__desktop-only" aria-label="<?php esc_attr_e( 'حساب کاربری و سبد خرید', 'alipour-store' ); ?>">
			<?php if ( $cart_url ) : ?>
			<div class="mini-cart-wrap">
				<a class="site-header__action-link site-header__cart-link" href="<?php echo esc_url( $cart_url ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.5"/></svg><span><?php esc_html_e( 'سبد خرید', 'alipour-store' ); ?></span><?php echo alipour_cart_count_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped badge markup. ?></a>
				<?php if ( class_exists( 'WC_AJAX' ) ) : ?>
				<button type="button" class="mini-cart-toggle" aria-expanded="false" aria-controls="mini-cart" data-cart-url="<?php echo esc_url( WC_AJAX::get_endpoint( 'get_refreshed_fragments' ) ); ?>" aria-label="<?php esc_attr_e( 'نمایش محتویات سبد خرید', 'alipour-store' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></button>
				<div id="mini-cart" class="mini-cart" hidden><div class="widget_shopping_cart_content" aria-live="polite"></div><a href="<?php echo esc_url( $cart_url ); ?>"><?php esc_html_e( 'مشاهده سبد خرید', 'alipour-store' ); ?></a></div>
				<?php endif; ?>
			</div><span class="site-header__divider" aria-hidden="true"></span>
			<?php endif; ?>
			<a href="<?php echo esc_url( $account_url ); ?>" class="btn btn--primary btn--sm"><?php echo $logged_in ? esc_html__( 'حساب کاربری', 'alipour-store' ) : esc_html__( 'ورود یا ثبت‌نام', 'alipour-store' ); ?></a>
			<?php if ( $logged_in && $quick_buy_url ) : ?>
				<a href="<?php echo esc_url( $orders_url ); ?>" class="site-header__action-link site-header__member-link<?php echo $on_orders ? ' is-active' : ''; ?>"<?php echo $on_orders ? ' aria-current="page"' : ''; ?>>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
					<span><?php esc_html_e( 'سفارش‌ها', 'alipour-store' ); ?></span>
				</a>
				<a href="<?php echo esc_url( $quick_buy_url ); ?>" class="site-header__action-link site-header__quick-buy<?php echo $on_quick_buy ? ' is-active' : ''; ?>"<?php echo $on_quick_buy ? ' aria-current="page"' : ''; ?>>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 10-12h-7z"/></svg>
					<span><?php esc_html_e( 'خرید سریع', 'alipour-store' ); ?></span>
				</a>
			<?php endif; ?>
		</nav>
	</div>
	<?php if ( $groups ) : ?>
	<div id="megamenu" class="megamenu" hidden>
		<div class="container megamenu__inner">
			<div class="megamenu__sidebar" role="group" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های اصلی', 'alipour-store' ); ?>">
			<?php foreach ( $groups as $index => $group ) : ?>
				<button type="button" id="mega-category-<?php echo esc_attr( $index ); ?>" class="megamenu__cat-btn js-megamenu-cat<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-controls="mega-panel-<?php echo esc_attr( $index ); ?>">
					<?php if ( $group['thumbnail_id'] && wp_attachment_is_image( $group['thumbnail_id'] ) ) : ?>
						<?php echo wp_get_attachment_image( $group['thumbnail_id'], 'woocommerce_thumbnail', false, array( 'class' => 'megamenu__cat-icon', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
					<?php else : ?>
						<svg class="megamenu__cat-icon megamenu__cat-icon--fallback" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
					<?php endif; ?>
					<span><?php echo esc_html( $group['title'] ); ?></span>
				</button>
			<?php endforeach; ?>
			</div>
			<?php foreach ( $groups as $index => $group ) : ?>
			<div class="megamenu__panel" id="mega-panel-<?php echo esc_attr( $index ); ?>" aria-labelledby="mega-category-<?php echo esc_attr( $index ); ?>" <?php echo 0 === $index ? '' : 'hidden'; ?>>
				<a href="<?php echo esc_url( $group['url'] ); ?>" class="megamenu__panel-header"<?php echo $group['term_id'] && ( ! function_exists( 'is_product_category' ) || ! is_product_category( $group['term_id'] ) ) ? ' data-alipour-prefetch="true"' : ''; ?>>
					<span><?php printf( esc_html__( 'نمایش همه محصولات %s', 'alipour-store' ), esc_html( $group['title'] ) ); ?></span>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
				</a>
				<?php $brands = isset( $category_brands[ $group['term_id'] ] ) ? $category_brands[ $group['term_id'] ] : array(); ?>
				<?php if ( $brands ) : ?>
					<div class="megamenu__brand-grid">
						<?php foreach ( $brands as $brand ) : ?>
							<?php
							$brand_url = alipour_get_category_brand_filter_url( $group['term_id'], $brand->term_id );
							if ( is_wp_error( $brand_url ) ) {
								continue;
							}
							$brand_thumbnail_id = absint( get_term_meta( $brand->term_id, 'thumbnail_id', true ) );
							?>
							<a href="<?php echo esc_url( $brand_url ); ?>" class="megamenu__brand-card">
								<?php if ( $brand_thumbnail_id && wp_attachment_is_image( $brand_thumbnail_id ) ) : ?>
									<?php echo wp_get_attachment_image( $brand_thumbnail_id, 'woocommerce_thumbnail', false, array( 'class' => 'megamenu__brand-logo', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
								<?php endif; ?>
								<span class="megamenu__brand-name"><?php echo esc_html( $brand->name ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="megamenu__empty"><?php esc_html_e( 'برای این دسته برندی ثبت نشده است.', 'alipour-store' ); ?></p>
				<?php endif; ?>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>
</header>
