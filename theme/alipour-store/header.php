<?php
/** Site header.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a href="#main-content" class="skip-link"><?php esc_html_e( 'پرش به محتوای اصلی', 'alipour-store' ); ?></a>
<?php get_template_part( 'template-parts/header/site' ); ?>
