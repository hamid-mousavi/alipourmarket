<?php
/**
 * The header template.
 *
 * @package Mobile_Store
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="site">
	<a class="skip-link" href="#main-content"><?php esc_html_e( 'رفتن به محتوای اصلی', 'mobile-store' ); ?></a>
	<header class="site-header">
		<div class="container site-header__main">
			<div class="site-branding">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<a class="site-branding__name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php echo esc_html( get_bloginfo( 'name' ) ); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php mobile_store_header_category_menu(); ?>

			<div class="site-search" role="search" aria-label="<?php esc_attr_e( 'جست‌وجوی محصولات', 'mobile-store' ); ?>">
				<?php mobile_store_header_search(); ?>
			</div>

			<div class="site-header__actions">
				<?php if ( function_exists( 'wc_get_cart_url' ) ) : ?>
					<a class="site-header__action site-header__action--cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
						<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
						<span><?php esc_html_e( 'سبد خرید', 'mobile-store' ); ?></span>
						<span class="cart-count"><?php echo esc_html( (string) ( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ) ); ?></span>
					</a>
					<a class="site-header__action site-header__action--account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
						<svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v18h-6"></path><path d="m10 17 5-5-5-5"></path><path d="M15 12H3"></path></svg>
						<span><?php echo esc_html( is_user_logged_in() ? __( 'حساب کاربری', 'mobile-store' ) : __( 'ورود یا ثبت‌نام', 'mobile-store' ) ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</header>
