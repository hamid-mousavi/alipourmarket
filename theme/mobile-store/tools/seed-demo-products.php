<?php
/**
 * Seed a small WooCommerce demo catalog with local photos.
 *
 * Run from the project root with:
 * docker compose exec -T wordpress php /var/www/html/wp-content/themes/mobile-store/tools/seed-demo-products.php
 * Add --publish to publish the demo products for local preview.
 *
 * @package Mobile_Store
 */

if ( 'cli' !== PHP_SAPI ) {
	fwrite( STDERR, "Run this script from the command line.\n" );
	exit( 1 );
}

$wp_load = dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "WordPress bootstrap not found at {$wp_load}\n" );
	exit( 1 );
}

require_once $wp_load;

if ( ! function_exists( 'wc_get_product' ) || ! class_exists( 'WC_Product_Simple' ) ) {
	fwrite( STDERR, "WooCommerce is not active. Install and activate WooCommerce first.\n" );
	exit( 1 );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$publish = in_array( '--publish', $argv, true );
$status  = $publish ? 'publish' : 'draft';

$demo_categories = array(
	'mobile-phones' => array( 'name' => 'موبایل', 'parent' => '' ),
	'mobile-parts' => array( 'name' => 'قطعات موبایل', 'parent' => '' ),
	'laptops' => array( 'name' => 'لپ‌تاپ', 'parent' => '' ),
	'tablets' => array( 'name' => 'تبلت', 'parent' => '' ),
	'mobile-accessories' => array( 'name' => 'لوازم جانبی موبایل', 'parent' => '' ),
	'mobile-chargers' => array( 'name' => 'شارژر موبایل', 'parent' => 'mobile-accessories' ),
	'mobile-cases' => array( 'name' => 'کیف و قاب موبایل', 'parent' => 'mobile-accessories' ),
	'mobile-headphones' => array( 'name' => 'هدفون و هندزفری', 'parent' => 'mobile-accessories' ),
	'mobile-other-accessories' => array( 'name' => 'سایر لوازم جانبی', 'parent' => 'mobile-accessories' ),
);

$demo_products = array(
	array(
		'key'          => 'mobile-store-demo-mobile-01',
		'sku'          => 'MS-DEMO-MOBILE-01',
		'name'         => 'نمونه: گوشی موبایل',
		'category_slug'=> 'mobile-phones',
		'image'        => 'phone-01.jpg',
		'image_alt'    => 'تصویر نمایشی گوشی موبایل، عکس از Andrey Matveev در Unsplash',
		'credit'       => 'Andrey Matveev',
		'credit_url'   => 'https://unsplash.com/photos/a-close-up-of-a-cell-phone-on-a-surface-qdyVi2urlig',
		'short'        => 'نمونهٔ دستهٔ موبایل؛ مدل، مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش دستهٔ موبایل است. پیش از فروش، برند و مدل، حافظه، رنگ، وضعیت، گارانتی، قیمت و تصویر دقیق کالا را جایگزین کنید. عکس فعلی صرفاً برای نمایش چیدمان است.',
	),
	array(
		'key'          => 'mobile-store-demo-phone-01',
		'sku'          => 'MS-DEMO-PARTS-01',
		'name'         => 'نمونه: قطعات داخلی موبایل',
		'category_slug'=> 'mobile-parts',
		'image'        => 'parts-01.jpg',
		'image_alt'    => 'تصویر نمایشی گوشی بازشده با قطعات داخلی، عکس از KAT در Unsplash',
		'credit'       => 'KAT',
		'credit_url'   => 'https://unsplash.com/photos/a-close-up-of-a-cell-phone-with-parts-removed-YPj0Mi7aQtY',
		'short'        => 'نمونهٔ دستهٔ قطعات موبایل؛ مدل، مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش دستهٔ قطعات موبایل است. پیش از فروش، نوع قطعه، مدل‌های سازگار، وضعیت کالا، گارانتی، قیمت و عکس دقیق قطعه را وارد کنید. تصویر فعلی فقط عکس نمایشی از یک گوشی بازشده است.',
	),
	array(
		'key'          => 'mobile-store-demo-phone-02',
		'sku'          => 'MS-DEMO-PARTS-02',
		'name'         => 'نمونه: قطعهٔ موبایل',
		'category_slug'=> 'mobile-parts',
		'image'        => 'parts-01.jpg',
		'image_alt'    => 'تصویر نمایشی قطعات داخلی موبایل، عکس از KAT در Unsplash',
		'credit'       => 'KAT',
		'credit_url'   => 'https://unsplash.com/photos/a-close-up-of-a-cell-phone-with-parts-removed-YPj0Mi7aQtY',
		'short'        => 'نمونهٔ دستهٔ قطعات موبایل؛ مدل، مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش دستهٔ قطعات موبایل است. پیش از فروش، نام قطعه، شماره فنی، مدل‌های سازگار، وضعیت، گارانتی و قیمت را تکمیل و عکس دقیق کالا را جایگزین کنید. تصویر فعلی برای نمایش چیدمان است.',
	),
	array(
		'key'          => 'mobile-store-demo-headphones-01',
		'sku'          => 'MS-DEMO-AUDIO-01',
		'name'         => 'نمونه: هدفون و هندزفری',
		'category_slug'=> 'mobile-headphones',
		'image'        => 'headphones-01.jpg',
		'image_alt'    => 'تصویر نمایشی هدفون بی‌سیم، عکس از C D-X در Unsplash',
		'credit'       => 'C D-X',
		'credit_url'   => 'https://unsplash.com/photos/flatlay-photography-of-wireless-headphones-PDX_a_82obo',
		'short'        => 'نمونهٔ لوازم جانبی موبایل؛ مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش زیرگروه هدفون و هندزفری است. پیش از فروش، سازنده، مدل، نوع اتصال، سازگاری، رنگ، گارانتی و قیمت را تکمیل و عکس دقیق کالا را جایگزین کنید. تصویر فعلی فقط برای نمایش چیدمان است.',
	),
	array(
		'key'          => 'mobile-store-demo-watch-01',
		'sku'          => 'MS-DEMO-WATCH-01',
		'name'         => 'نمونه: ساعت هوشمند',
		'category_slug'=> 'mobile-other-accessories',
		'image'        => 'watch-01.jpg',
		'image_alt'    => 'تصویر نمایشی ساعت هوشمند، عکس از Ash-Lab در Unsplash',
		'credit'       => 'Ash-Lab',
		'credit_url'   => 'https://unsplash.com/photos/a-close-up-of-a-person-wearing-a-smart-watch-COvwQWG2XMc',
		'short'        => 'نمونهٔ سایر لوازم جانبی؛ مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش زیرگروه سایر لوازم جانبی است. پیش از فروش، سازنده، مدل، اندازه، امکانات، سازگاری، گارانتی و قیمت را تکمیل و عکس دقیق کالا را جایگزین کنید. تصویر فعلی فقط برای نمایش چیدمان است.',
	),
	array(
		'key'          => 'mobile-store-demo-laptop-01',
		'sku'          => 'MS-DEMO-LAPTOP-01',
		'name'         => 'نمونه: لپ‌تاپ',
		'category_slug'=> 'laptops',
		'image'        => 'laptop-01.jpg',
		'image_alt'    => 'تصویر نمایشی لپ‌تاپ، عکس از Dell در Unsplash',
		'credit'       => 'Dell',
		'credit_url'   => 'https://unsplash.com/photos/laptop-on-white-table-Gi3iUJ1FwxI',
		'short'        => 'نمونهٔ دستهٔ لپ‌تاپ؛ مدل، مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش دستهٔ لپ‌تاپ است. پیش از فروش، برند و مدل، پردازنده، حافظه، فضای ذخیره‌سازی، وضعیت، گارانتی و قیمت را وارد کنید. تصویر فعلی عکس نمونه است و مدل دقیق محصول را نشان نمی‌دهد.',
	),
	array(
		'key'          => 'mobile-store-demo-tablet-01',
		'sku'          => 'MS-DEMO-TABLET-01',
		'name'         => 'نمونه: تبلت',
		'category_slug'=> 'tablets',
		'image'        => 'tablet-01.jpg',
		'image_alt'    => 'تصویر نمایشی تبلت، عکس از GoodNotes 5 در Unsplash',
		'credit'       => 'GoodNotes 5',
		'credit_url'   => 'https://unsplash.com/photos/a-tablet-with-a-screen-1s5TOXcMZQ8',
		'short'        => 'نمونهٔ دستهٔ تبلت؛ مدل، مشخصات و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش دستهٔ تبلت است. پیش از فروش، برند و مدل، اندازهٔ صفحه، حافظه، ارتباطات، گارانتی و قیمت را تکمیل و عکس دقیق محصول را جایگزین کنید.',
	),
	array(
		'key'          => 'mobile-store-demo-charger-01',
		'sku'          => 'MS-DEMO-CHARGER-01',
		'name'         => 'نمونه: شارژر موبایل',
		'category_slug'=> 'mobile-chargers',
		'image'        => 'charger-01.jpg',
		'image_alt'    => 'تصویر نمایشی موبایل و شارژر، عکس از I\'M ZION در Unsplash',
		'credit'       => 'I\'M ZION',
		'credit_url'   => 'https://unsplash.com/photos/a-cell-phone-with-a-charger-and-a-charger-attached-to-it-YZHHrVhyc9I',
		'short'        => 'نمونهٔ زیرگروه شارژر موبایل؛ توان و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش زیرگروه شارژر موبایل است. پیش از فروش، توان خروجی، نوع درگاه، سازگاری، اصالت، گارانتی و قیمت را دقیق وارد کنید. عکس فعلی فقط تصویر نمایشی است.',
	),
	array(
		'key'          => 'mobile-store-demo-case-01',
		'sku'          => 'MS-DEMO-CASE-01',
		'name'         => 'نمونه: کیف و قاب موبایل',
		'category_slug'=> 'mobile-cases',
		'image'        => 'case-01.jpg',
		'image_alt'    => 'تصویر نمایشی قاب موبایل، عکس از Lee Peterson در Unsplash',
		'credit'       => 'Lee Peterson',
		'credit_url'   => 'https://unsplash.com/photos/clear-phone-case-with-magnetic-charging-circle-v38zp8oXaEg',
		'short'        => 'نمونهٔ زیرگروه کیف و قاب؛ مدل سازگار و قیمت واقعی ثبت نشده است.',
		'description'  => 'این محصول نمونه برای نمایش زیرگروه کیف و قاب موبایل است. پیش از فروش، مدل‌های سازگار، جنس، رنگ، ویژگی‌ها، قیمت و عکس واقعی محصول را وارد کنید.',
	),
);

/**
 * Find an existing seeded product so repeated runs update rather than duplicate it.
 *
 * @param string $key Unique demo seed key.
 * @return WC_Product|false
 */
function mobile_store_find_seeded_product( $key ) {
	$posts = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_mobile_store_demo_seed',
		'meta_value'     => $key,
	) );

	return empty( $posts ) ? false : wc_get_product( $posts[0] );
}

/**
 * Create or find a product category for demo products.
 *
 * @param string $name      Category name.
 * @param string $slug      Category slug.
 * @param int    $parent_id Parent category ID.
 * @return int|WP_Error
 */
function mobile_store_get_or_create_demo_category( $name, $slug, $parent_id = 0 ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		$updated = wp_update_term( $term->term_id, 'product_cat', array(
			'name'   => $name,
			'parent' => absint( $parent_id ),
		) );
		return is_wp_error( $updated ) ? $updated : (int) $term->term_id;
	}

	$inserted = wp_insert_term( $name, 'product_cat', array(
		'slug'   => $slug,
		'parent' => absint( $parent_id ),
	) );
	return is_wp_error( $inserted ) ? $inserted : (int) $inserted['term_id'];
}

/**
 * Import a bundled local image into the media library once.
 *
 * @param array $item      Product data.
 * @param int   $product_id Product ID to attach the image to.
 * @return int|WP_Error
 */
function mobile_store_import_demo_image( $item, $product_id ) {
	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_mobile_store_demo_image',
		'meta_value'     => $item['image'],
	) );
	if ( ! empty( $existing ) ) {
		return (int) $existing[0];
	}

	$source = dirname( __DIR__ ) . '/assets/demo-products/' . $item['image'];
	if ( ! file_exists( $source ) ) {
		return new WP_Error( 'mobile_store_missing_demo_image', 'Image file not found: ' . $source );
	}

	$temp_file = wp_tempnam( $item['image'] );
	if ( ! $temp_file || ! copy( $source, $temp_file ) ) {
		if ( $temp_file && file_exists( $temp_file ) ) {
			wp_delete_file( $temp_file );
		}
		return new WP_Error( 'mobile_store_copy_demo_image_failed', 'Could not prepare image: ' . $item['image'] );
	}

	$attachment_id = media_handle_sideload(
		array(
			'name'     => sanitize_file_name( $item['image'] ),
			'tmp_name' => $temp_file,
		),
		$product_id,
		$item['name']
	);

	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( $temp_file );
		return $attachment_id;
	}

	update_post_meta( $attachment_id, '_mobile_store_demo_image', $item['image'] );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $item['image_alt'] );
	wp_update_post( array(
		'ID'           => $attachment_id,
		'post_excerpt' => sprintf( 'Photo by %1$s on Unsplash. %2$s', $item['credit'], $item['credit_url'] ),
	) );

	return (int) $attachment_id;
}

$created = 0;
$updated = 0;
$errors  = 0;
$category_ids = array();

foreach ( $demo_categories as $slug => $category ) {
	$parent_id = 0;
	if ( $category['parent'] ) {
		if ( ! isset( $category_ids[ $category['parent'] ] ) ) {
			fwrite( STDERR, sprintf( "Parent category missing for %s.\n", $category['name'] ) );
			++$errors;
			continue;
		}
		$parent_id = $category_ids[ $category['parent'] ];
	}

	$category_id = mobile_store_get_or_create_demo_category( $category['name'], $slug, $parent_id );
	if ( is_wp_error( $category_id ) ) {
		fwrite( STDERR, sprintf( "Category error for %s: %s\n", $category['name'], $category_id->get_error_message() ) );
		++$errors;
		continue;
	}
	$category_ids[ $slug ] = $category_id;
}

foreach ( $demo_products as $item ) {
	if ( ! isset( $category_ids[ $item['category_slug'] ] ) ) {
		fwrite( STDERR, sprintf( "Category missing for %s: %s\n", $item['name'], $item['category_slug'] ) );
		++$errors;
		continue;
	}
	$category_id = $category_ids[ $item['category_slug'] ];

	$product = mobile_store_find_seeded_product( $item['key'] );
	$is_new  = ! $product;
	$product = $product ? $product : new WC_Product_Simple();

	$product->set_name( $item['name'] );
	$product->set_sku( $item['sku'] );
	$product->set_status( $status );
	$product->set_catalog_visibility( 'visible' );
	$product->set_short_description( $item['short'] );
	$product->set_description( $item['description'] );

	// Demo prices so the shop UI shows price, old price and discount badges.
	$base_prices = array(
		'mobile-phones'           => 25000000,
		'mobile-parts'            => 2200000,
		'laptops'                 => 46000000,
		'tablets'                 => 18500000,
		'mobile-chargers'         => 950000,
		'mobile-cases'            => 620000,
		'mobile-headphones'       => 3400000,
		'mobile-other-accessories'=> 1450000,
	);
	$base    = isset( $base_prices[ $item['category_slug'] ] ) ? $base_prices[ $item['category_slug'] ] : 1500000;
	$jitter  = ( absint( crc32( $item['key'] ) ) % 40 ) * 250000;
	$price   = $base + $jitter;
	$product->set_regular_price( (string) $price );
	if ( absint( crc32( $item['key'] . 'sale' ) ) % 2 === 0 ) {
		$product->set_sale_price( (string) (int) round( $price * 0.85 ) );
	}

	$product->set_category_ids( array( $category_id ) );

	// Global "رنگ" attribute so cards show color swatches and the filter bar
	// gets a color dropdown.
	if ( ! taxonomy_exists( 'pa_color' ) ) {
		$existing_attr = wc_attribute_taxonomy_id_by_name( 'color' );
		if ( ! $existing_attr ) {
			wc_create_attribute( array(
				'name'         => 'رنگ',
				'slug'         => 'color',
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			) );
		}
		register_taxonomy( 'pa_color', apply_filters( 'woocommerce_taxonomy_objects_pa_color', array( 'product' ) ), apply_filters( 'woocommerce_taxonomy_args_pa_color', array(
			'labels'       => array( 'name' => 'رنگ', 'singular_name' => 'رنگ' ),
			'hierarchical' => false,
			'show_ui'      => true,
			'query_var'    => true,
			'rewrite'      => false,
		) ) );
	}

	$color_map = array(
		'مشکی'  => '#1f2328',
		'سفید'  => '#e8e8e8',
		'آبی'   => '#2f6fed',
		'قرمز'  => '#c7441f',
		'سبز'   => '#0f5b4e',
	);
	$color_names = array_keys( $color_map );
	$pick        = absint( crc32( $item['key'] . 'color' ) ) % 3 + 1; // 1..3 colors.
	$color_terms = array();
	for ( $ci = 0; $ci < $pick; $ci++ ) {
		$color_name = $color_names[ ( absint( crc32( $item['key'] . $ci ) ) ) % count( $color_names ) ];
		$term       = term_exists( $color_name, 'pa_color' );
		if ( ! $term ) {
			$term = wp_insert_term( $color_name, 'pa_color' );
		}
		if ( ! is_wp_error( $term ) && $term ) {
			$term_id = (int) ( $term['term_id'] ?? $term );
			update_term_meta( $term_id, 'color', $color_map[ $color_name ] );
			$color_terms[] = $term_id;
		}
	}
	if ( $color_terms ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( 'color' ) );
		$attribute->set_name( 'pa_color' );
		$attribute->set_options( $color_terms );
		$attribute->set_position( 0 );
		$attribute->set_visible( true );
		$attribute->set_variation( false );
		$product->set_attributes( array( $attribute ) );
	}

	$product_id = $product->save();
	update_post_meta( $product_id, '_mobile_store_demo_seed', $item['key'] );

	$image_id = mobile_store_import_demo_image( $item, $product_id );
	if ( is_wp_error( $image_id ) ) {
		fwrite( STDERR, sprintf( "Image error for %s: %s\n", $item['name'], $image_id->get_error_message() ) );
		++$errors;
	} elseif ( (int) $image_id !== (int) $product->get_image_id() ) {
		$product->set_image_id( $image_id );
		$product->save();
	}

	if ( $is_new ) {
		++$created;
	} else {
		++$updated;
	}
	fwrite( STDOUT, sprintf( "%s: %s (ID %d)\n", $is_new ? 'Created' : 'Updated', $item['name'], $product_id ) );
}

foreach ( array( 'demo-mobile-phones', 'demo-audio', 'demo-smartwatches' ) as $old_slug ) {
	$old_category = get_term_by( 'slug', $old_slug, 'product_cat' );
	if ( $old_category && 0 === (int) $old_category->count ) {
		wp_delete_term( $old_category->term_id, 'product_cat' );
	}
}

fwrite( STDOUT, sprintf( "Finished: %d created, %d updated, %d errors. Status: %s.\n", $created, $updated, $errors, $status ) );
fwrite( STDOUT, "Demo products have no prices and their descriptions mark the photos/specs as placeholders. Replace the sample data before selling.\n" );

if ( $errors > 0 ) {
	exit( 1 );
}
