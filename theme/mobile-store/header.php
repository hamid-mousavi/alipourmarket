<?php
/**
 * The header template: brand, category megamenu, live search, actions.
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
<a class="skip-link" href="#main-content"><?php esc_html_e( 'رفتن به محتوای اصلی', 'mobile-store' ); ?></a>

<header class="ms-header" id="ms-header">
	<div class="container ms-header__row">

		<?php mobile_store_site_logo(); ?>

		<button type="button" class="ms-megabtn" id="ms-megabtn"
			aria-expanded="false" aria-controls="ms-megamenu">
			<?php echo wp_kses( mobile_store_icon( 'grid', 18 ), mobile_store_icon_allowed_html() ); ?>
			<span><?php esc_html_e( 'دسته‌بندی', 'mobile-store' ); ?></span>
		</button>

		<div class="ms-header__search" role="search" aria-label="<?php esc_attr_e( 'جست‌وجوی محصولات', 'mobile-store' ); ?>">
			<?php mobile_store_header_search(); ?>
		</div>

		<div class="ms-header__actions">
			<a class="ms-action ms-action--orders" href="<?php echo esc_url( mobile_store_orders_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'orders', 19 ), mobile_store_icon_allowed_html() ); ?>
				<span class="ms-action__label"><?php esc_html_e( 'سفارش‌ها', 'mobile-store' ); ?></span>
			</a>

			<?php mobile_store_render_minicart(); ?>

			<a class="ms-action ms-action--login ms-action--account" href="<?php echo esc_url( mobile_store_account_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'user', 19 ), mobile_store_icon_allowed_html() ); ?>
				<span class="ms-action__label"><?php echo esc_html( is_user_logged_in() ? __( 'حساب کاربری', 'mobile-store' ) : __( 'ورود یا ثبت‌نام', 'mobile-store' ) ); ?></span>
			</a>

			<a class="ms-action ms-action--quickbuy" href="<?php echo esc_url( mobile_store_quickbuy_url() ); ?>">
				<?php echo wp_kses( mobile_store_icon( 'bolt', 18 ), mobile_store_icon_allowed_html() ); ?>
				<span class="ms-action__label"><?php echo esc_html( mobile_store_quickbuy_label() ); ?></span>
			</a>
		</div>
	</div>

	<?php mobile_store_render_megamenu(); ?>
</header>
<div class="ms-megabackdrop" id="ms-megabackdrop" hidden></div>

<main id="main-content" class="site-main">
