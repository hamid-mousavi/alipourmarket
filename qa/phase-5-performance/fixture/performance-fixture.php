<?php
/**
 * One-time synthetic data for the phase 5 performance measurements.
 *
 * NEVER install on a real site, a shared staging site, or a public server.
 * This fixture changes options and products in a disposable database only.
 * It complements the phase 4 fixture, which creates the test products/pages.
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'ALIPOUR_PERFORMANCE_QA' ) || true !== ALIPOUR_PERFORMANCE_QA || ! defined( 'ALIPOUR_SEO_QA' ) || true !== ALIPOUR_SEO_QA ) {
	return;
}

/** Create two original synthetic images and a populated home page, once. */
add_action(
	'init',
	static function () {
		if ( get_option( 'alipour_performance_qa_setup' ) || ! get_option( 'alipour_seo_qa_setup' ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) {
			return;
		}

		$images = array();
		foreach ( array( 'hero-one.jpg', 'hero-two.jpg' ) as $filename ) {
			$path = __DIR__ . '/' . $filename;
			if ( ! is_readable( $path ) ) {
				return;
			}
			$upload = wp_upload_bits( 'performance-' . $filename, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local synthetic QA file only.
			if ( ! empty( $upload['error'] ) ) {
				return;
			}
			$id = wp_insert_attachment(
				array(
					'post_mime_type' => 'image/jpeg',
					'post_title'     => 'Performance QA ' . $filename,
					'post_status'    => 'inherit',
				),
				$upload['file']
			);
			if ( ! $id || is_wp_error( $id ) ) {
				return;
			}
			$sizes = array();
			if ( 'hero-one.jpg' === $filename ) {
				// Model WordPress-generated responsive sizes with reproducible test
				// assets; Playground's image extensions are not assumed present.
				foreach ( array( 'medium' => array( 300, 169 ), 'medium_large' => array( 768, 432 ), 'large' => array( 1024, 576 ) ) as $size => $dimensions ) {
					$size_filename = sprintf( 'hero-one-%dx%d.jpg', $dimensions[0], $dimensions[1] );
					$size_path     = __DIR__ . '/' . $size_filename;
					if ( ! is_readable( $size_path ) ) {
						return;
					}
					$size_upload = wp_upload_bits( 'performance-' . $size_filename, null, file_get_contents( $size_path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local synthetic QA file only.
					if ( ! empty( $size_upload['error'] ) || dirname( $size_upload['file'] ) !== dirname( $upload['file'] ) ) {
						return;
					}
					$sizes[ $size ] = array( 'file' => wp_basename( $size_upload['file'] ), 'width' => $dimensions[0], 'height' => $dimensions[1], 'mime-type' => 'image/jpeg' );
				}
			}
			wp_update_attachment_metadata(
				$id,
				array(
					'width'  => 1200,
					'height' => 675,
					'file'   => _wp_relative_upload_path( $upload['file'] ),
					'sizes'  => $sizes,
				)
			);
			update_post_meta( $id, '_wp_attachment_image_alt', 'تصویر نمونه آزمایش سرعت' );
			$images[] = (int) $id;
		}

		// Populate both product rails with actual WooCommerce fixture products.
		for ( $i = 1; $i <= 8; $i++ ) {
			$product_id = wc_get_product_id_by_sku( sprintf( 'qa-simple-%02d', $i ) );
			$product    = $product_id ? wc_get_product( $product_id ) : false;
			if ( $product && $product->is_type( 'simple' ) ) {
				$product->set_sale_price( (string) ( 900 + $i ) );
				$product->save();
			}
		}

		// Keep the stored fixture link origin-relative for proxied previews.
		$shop_url = wp_make_link_relative( wc_get_page_permalink( 'shop' ) );
		update_option(
			'alipour_home_blocks',
			array(
				array( 'type' => 'hero', 'title' => 'آزمون سرعت فروشگاه', 'subtitle' => 'تصاویر و محتوای آزمایشی', 'badge' => 'پیشنهاد', 'image_id' => $images[0], 'link' => $shop_url, 'link_label' => 'مشاهده محصولات' ),
				array( 'type' => 'hero', 'title' => 'بنر دوم آزمایشی', 'subtitle' => 'برای بررسی تصاویر خارج از دید', 'image_id' => $images[1], 'link' => $shop_url, 'link_label' => 'مشاهده محصولات' ),
				array( 'type' => 'categories', 'automatic' => true ),
				array( 'type' => 'products', 'title' => 'محصولات تخفیف‌دار آزمایشی', 'source' => 'sale', 'limit' => 8 ),
				array( 'type' => 'products', 'title' => 'محصولات جدید آزمایشی', 'source' => 'latest', 'limit' => 8 ),
			)
		);
		update_option( 'alipour_performance_qa_setup', array( 'heroes' => $images ), false );
	},
	110
);

// Related products are randomized by WooCommerce. Fix their order and IDs for
// this disposable measurement only so before/after render the same content.
add_action(
	'init',
	static function () {
		$state = get_option( 'alipour_performance_qa_setup' );
		if ( ! is_array( $state ) || ! empty( $state['related_ids'] ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) {
			return;
		}
		$state['related_ids'] = array();
		for ( $i = 3; $i <= 10; $i++ ) {
			$state['related_ids'][] = (int) wc_get_product_id_by_sku( sprintf( 'qa-simple-%02d', $i ) );
		}
		if ( ! in_array( 0, $state['related_ids'], true ) ) {
			update_option( 'alipour_performance_qa_setup', $state, false );
		}
	},
	115
);
add_filter(
	'woocommerce_related_products',
	static function ( $ids, $product_id, $args ) {
		if ( ! function_exists( 'wc_get_product_id_by_sku' ) || (int) $product_id !== (int) wc_get_product_id_by_sku( 'qa-simple-01' ) ) {
			return $ids;
		}
		$state = get_option( 'alipour_performance_qa_setup' );
		return is_array( $state ) && count( $state['related_ids'] ?? array() ) === 8 ? array_values( array_diff( $state['related_ids'], $args['excluded_ids'] ) ) : $ids;
	},
	10,
	3
);
add_filter( 'woocommerce_product_related_posts_shuffle', '__return_false' );
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['orderby'] = 'id';
		$args['order']   = 'asc';
		return $args;
	},
	20
);

// The runner requires this explicitly gated marker before collecting metrics.
add_action(
	'wp_loaded',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only disposable fixture status.
		if ( ! isset( $_GET['qa_performance_status'] ) ) {
			return;
		}
		$state    = get_option( 'alipour_performance_qa_setup' );
		$hero_ids = is_array( $state ) && is_array( $state['heroes'] ?? null ) ? $state['heroes'] : array();
		$metadata = ! empty( $hero_ids[0] ) ? wp_get_attachment_metadata( $hero_ids[0] ) : false;
		$file     = ! empty( $hero_ids[0] ) ? get_attached_file( $hero_ids[0] ) : false;
		$responsive = is_array( $metadata ) && $file && is_readable( $file );
		foreach ( array( 'medium', 'medium_large', 'large' ) as $size ) {
			$variant = $metadata['sizes'][ $size ]['file'] ?? '';
			$responsive = $responsive && $variant && is_readable( dirname( $file ) . '/' . wp_basename( $variant ) );
		}
		$second_file   = ! empty( $hero_ids[1] ) ? get_attached_file( $hero_ids[1] ) : false;
		$product_counts = wp_count_posts( 'product' );
		$published      = isset( $product_counts->publish ) ? (int) $product_counts->publish : 0;
		$related        = is_array( $state['related_ids'] ?? null ) ? count( $state['related_ids'] ) : 0;
		$rules          = get_option( 'rewrite_rules' );
		$shop_rewrite   = is_array( $rules ) && isset( $rules['seo-qa-shop/?$'] ) && 'index.php?post_type=product' === $rules['seo-qa-shop/?$'];
		wp_send_json(
			array(
				'fixture'    => 2 === count( $hero_ids ) && $responsive && $second_file && is_readable( $second_file ) && 32 === $published && 8 === $related && $shop_rewrite,
				'wordpress'  => get_bloginfo( 'version' ),
				'php'        => PHP_VERSION,
				'woo'        => defined( 'WC_VERSION' ) ? WC_VERSION : null,
				'heroes'     => count( $hero_ids ),
				'products'   => $published,
				'related'    => $related,
				'responsive' => (bool) $responsive,
			)
		);
	},
	120
);
