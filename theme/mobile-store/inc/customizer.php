<?php
/**
 * Customizer: brand colors, quick-buy button, contact and social links.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Customizer settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function mobile_store_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'mobile_store_options',
		array(
			'title'       => __( 'تنظیمات فروشگاه', 'mobile-store' ),
			'priority'    => 30,
			'description' => __( 'رنگ برند، دکمهٔ خرید سریع، اطلاعات تماس و شبکه‌های اجتماعی.', 'mobile-store' ),
		)
	);

	// Colors.
	$wp_customize->add_setting(
		'mobile_store_primary_color',
		array(
			'default'           => '#0f5b4e',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mobile_store_primary_color',
			array(
				'label'   => __( 'رنگ اصلی (دکمه‌ها)', 'mobile-store' ),
				'section' => 'mobile_store_options',
			)
		)
	);

	$wp_customize->add_setting(
		'mobile_store_accent_color',
		array(
			'default'           => '#e4572e',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'mobile_store_accent_color',
			array(
				'label'   => __( 'رنگ مکمل (لینک‌ها، بج‌ها)', 'mobile-store' ),
				'section' => 'mobile_store_options',
			)
		)
	);

	// Quick buy.
	$wp_customize->add_setting(
		'mobile_store_quickbuy_label',
		array(
			'default'           => __( 'خرید سریع', 'mobile-store' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_quickbuy_label',
		array(
			'label'   => __( 'متن دکمهٔ خرید سریع', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mobile_store_quickbuy_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'mobile_store_quickbuy_url',
		array(
			'label'       => __( 'پیوند خرید سریع', 'mobile-store' ),
			'description' => __( 'خالی بماند تا به فروشگاه برود.', 'mobile-store' ),
			'section'     => 'mobile_store_options',
			'type'        => 'url',
		)
	);

	// Contact.
	$wp_customize->add_setting(
		'mobile_store_phone',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_phone',
		array(
			'label'   => __( 'شمارهٔ تماس', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mobile_store_copyright',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_copyright',
		array(
			'label'       => __( 'متن کپی‌رایت', 'mobile-store' ),
			'description' => __( 'خالی بماند تا به‌صورت خودکار ساخته شود.', 'mobile-store' ),
			'section'     => 'mobile_store_options',
			'type'        => 'text',
		)
	);

	// Social.
	foreach ( array(
		'mobile_store_social_whatsapp'  => __( 'پیوند واتس‌اپ', 'mobile-store' ),
		'mobile_store_social_telegram'  => __( 'پیوند تلگرام', 'mobile-store' ),
		'mobile_store_social_instagram' => __( 'پیوند اینستاگرام', 'mobile-store' ),
		'mobile_store_social_linkedin'  => __( 'پیوند لینکدین', 'mobile-store' ),
	) as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'mobile_store_options',
				'type'    => 'url',
			)
		);
	}

	// Home hero (fallback slider when ACF is not managing the front page).
	$wp_customize->add_setting(
		'mobile_store_hero_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'mobile_store_hero_image',
			array(
				'label'       => __( 'تصویر بنر اصلی', 'mobile-store' ),
				'description' => __( 'خالی بماند تا تصاویر پیش‌فرض نمایش داده شوند.', 'mobile-store' ),
				'section'     => 'mobile_store_options',
			)
		)
	);

	$wp_customize->add_setting(
		'mobile_store_hero_link',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'mobile_store_hero_link',
		array(
			'label'   => __( 'پیوند بنر اصلی', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'mobile_store_hero_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_hero_title',
		array(
			'label'   => __( 'عنوان روی بنر', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'mobile_store_hero_subtitle',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_hero_subtitle',
		array(
			'label'   => __( 'زیرعنوان بنر', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'text',
		)
	);

	// Deal countdown end time.
	$wp_customize->add_setting(
		'mobile_store_deal_end',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_deal_end',
		array(
			'label'       => __( 'زمان پایان تخفیف ویژه', 'mobile-store' ),
			'description' => __( 'قالب میلادی: 2026-12-31 23:59 — خالی بماند تا تایمر نمایش داده نشود.', 'mobile-store' ),
			'section'     => 'mobile_store_options',
			'type'        => 'text',
		)
	);

	// Promo banner.
	$wp_customize->add_setting(
		'mobile_store_promo_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'mobile_store_promo_image',
			array(
				'label'       => __( 'تصویر بنر میانی', 'mobile-store' ),
				'description' => __( 'خالی بماند تا بنر میانی نمایش داده نشود.', 'mobile-store' ),
				'section'     => 'mobile_store_options',
			)
		)
	);

	$wp_customize->add_setting(
		'mobile_store_promo_link',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'mobile_store_promo_link',
		array(
			'label'   => __( 'پیوند بنر میانی', 'mobile-store' ),
			'section' => 'mobile_store_options',
			'type'    => 'url',
		)
	);

	$wp_customize->add_setting(
		'mobile_store_promo_title',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mobile_store_promo_title',
		array(
			'label'       => __( 'متن جایگزین بنر میانی', 'mobile-store' ),
			'description' => __( 'برای دسترس‌پذیری و سئو.', 'mobile-store' ),
			'section'     => 'mobile_store_options',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'mobile_store_customize_register' );

/**
 * Print the brand color overrides as a tiny inline style.
 *
 * @return void
 */
function mobile_store_customizer_colors() {
	$primary = get_theme_mod( 'mobile_store_primary_color', '#0f5b4e' );
	$accent  = get_theme_mod( 'mobile_store_accent_color', '#e4572e' );

	if ( '#0f5b4e' === $primary && '#e4572e' === $accent ) {
		return;
	}

	$primary_hover = mobile_store_shade_hex( $primary, -18 );
	$accent_hover  = mobile_store_shade_hex( $accent, -14 );

	printf(
		"<style id=\"mobile-store-colors\">\n:root{--ms-color-primary:%1\$s;--ms-color-primary-hover:%2\$s;--ms-color-accent:%3\$s;--ms-color-accent-hover:%4\$s;}\n</style>\n",
		esc_attr( $primary ),
		esc_attr( $primary_hover ),
		esc_attr( $accent ),
		esc_attr( $accent_hover )
	);
}
add_action( 'wp_head', 'mobile_store_customizer_colors', 99 );

/**
 * Darken (negative percent) or lighten (positive percent) a hex color.
 *
 * @param string $hex     Hex color.
 * @param int    $percent Change percentage.
 * @return string
 */
function mobile_store_shade_hex( $hex, $percent ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return '#' . $hex;
	}

	$channels = array();
	for ( $i = 0; $i < 3; $i++ ) {
		$channel        = hexdec( substr( $hex, $i * 2, 2 ) );
		$channel       += (int) round( $channel * $percent / 100 );
		$channels[ $i ] = max( 0, min( 255, $channel ) );
	}

	return sprintf( '#%02x%02x%02x', $channels[0], $channels[1], $channels[2] );
}
