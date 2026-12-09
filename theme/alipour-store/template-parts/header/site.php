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
$locations   = get_nav_menu_locations();
$menu_items  = ! empty( $locations['primary'] ) ? wp_get_nav_menu_items( $locations['primary'] ) : array();
$groups      = array();
if ( $menu_items ) {
	foreach ( $menu_items as $item ) {
		if ( ! $item->menu_item_parent ) {
			$groups[ $item->ID ] = array( 'title' => $item->title, 'url' => $item->url, 'children' => array() );
		}
	}
	$parents = array();
	foreach ( $menu_items as $item ) {
		$parents[ $item->ID ] = (int) $item->menu_item_parent;
	}
	foreach ( $menu_items as $item ) {
		$parent = (int) $item->menu_item_parent;
		$seen   = array();
		while ( $parent && ! isset( $groups[ $parent ] ) && isset( $parents[ $parent ] ) && ! isset( $seen[ $parent ] ) ) {
			$seen[ $parent ] = true;
			$parent          = $parents[ $parent ];
		}
		if ( $parent && isset( $groups[ $parent ] ) ) {
			$groups[ $parent ]['children'][] = array( 'title' => $item->title, 'url' => $item->url );
		}
	}
} elseif ( taxonomy_exists( 'product_cat' ) ) {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( ! $term->parent ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$groups[ $term->term_id ] = array( 'title' => $term->name, 'url' => $link, 'children' => array() );
				}
			}
		}
		foreach ( $terms as $term ) {
			if ( $term->parent && isset( $groups[ $term->parent ] ) ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$groups[ $term->parent ]['children'][] = array( 'title' => $term->name, 'url' => $link );
				}
			}
		}
	}
}
?>
<header class="site-header">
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
			<?php if ( $cart_url ) : ?><a class="site-header__action-link site-header__mobile-cart" href="<?php echo esc_url( $cart_url ); ?>" aria-label="<?php esc_attr_e( 'سبد خرید', 'alipour-store' ); ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.5"/></svg></a><?php endif; ?>
		</div>
		<div class="site-header__search-wrap"><?php get_search_form(); ?></div>
		<nav class="site-header__actions site-header__desktop-only" aria-label="<?php esc_attr_e( 'حساب کاربری و سبد خرید', 'alipour-store' ); ?>">
			<?php if ( $cart_url ) : ?>
			<div class="mini-cart-wrap">
				<a class="site-header__action-link" href="<?php echo esc_url( $cart_url ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2l2.4 11h11l2-8H6.5"/></svg><span><?php esc_html_e( 'سبد خرید', 'alipour-store' ); ?></span></a>
				<?php if ( class_exists( 'WC_AJAX' ) ) : ?>
				<button type="button" class="mini-cart-toggle" aria-expanded="false" aria-controls="mini-cart" data-cart-url="<?php echo esc_url( WC_AJAX::get_endpoint( 'get_refreshed_fragments' ) ); ?>" aria-label="<?php esc_attr_e( 'نمایش محتویات سبد خرید', 'alipour-store' ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></button>
				<div id="mini-cart" class="mini-cart" hidden><div class="widget_shopping_cart_content" aria-live="polite"></div><a href="<?php echo esc_url( $cart_url ); ?>"><?php esc_html_e( 'مشاهده سبد خرید', 'alipour-store' ); ?></a></div>
				<?php endif; ?>
			</div><span class="site-header__divider" aria-hidden="true"></span>
			<?php endif; ?>
			<a href="<?php echo esc_url( $account_url ); ?>" class="btn btn--primary btn--sm"><?php echo is_user_logged_in() ? esc_html__( 'حساب کاربری', 'alipour-store' ) : esc_html__( 'ورود یا ثبت‌نام', 'alipour-store' ); ?></a>
		</nav>
	</div>
	<?php if ( $groups ) : ?>
	<div id="megamenu" class="megamenu" hidden>
		<div class="container megamenu__inner">
			<div class="megamenu__sidebar" aria-label="<?php esc_attr_e( 'دسته‌بندی‌های اصلی', 'alipour-store' ); ?>">
			<?php $index = 0; foreach ( $groups as $group ) : ?>
				<button type="button" class="megamenu__cat-btn js-megamenu-cat<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-expanded="<?php echo 0 === $index ? 'true' : 'false'; ?>" aria-controls="mega-panel-<?php echo esc_attr( $index ); ?>"><?php echo esc_html( $group['title'] ); ?></button>
			<?php ++$index; endforeach; ?>
			</div>
			<?php $index = 0; foreach ( $groups as $group ) : ?>
			<div class="megamenu__panel" id="mega-panel-<?php echo esc_attr( $index ); ?>" <?php echo 0 === $index ? '' : 'hidden'; ?>>
				<a href="<?php echo esc_url( $group['url'] ); ?>" class="megamenu__panel-header"><?php echo esc_html( $group['title'] ); ?></a>
				<div class="megamenu__brand-grid"><?php foreach ( $group['children'] as $child ) : ?><a href="<?php echo esc_url( $child['url'] ); ?>" class="megamenu__brand-card"><?php echo esc_html( $child['title'] ); ?></a><?php endforeach; ?></div>
			</div>
			<?php ++$index; endforeach; ?>
		</div>
	</div>
	<?php endif; ?>
</header>
