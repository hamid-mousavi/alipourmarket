<?php
/**
 * Disposable WordPress Playground fixture for the phase 4 SEO checks.
 *
 * NEVER install this on a real site. It creates data, changes site options and
 * provides query switches that deliberately alter SEO output. It runs only when
 * ALIPOUR_SEO_QA is explicitly defined as true in an isolated test installation.
 */

defined( 'ABSPATH' ) || exit;
if ( ! defined( 'ALIPOUR_SEO_QA' ) || true !== ALIPOUR_SEO_QA ) {
	return;
}

// Make the supported free/offline Rank Math setup choice; no account is connected.
add_filter( 'pre_option_rank_math_registration_skip', '__return_true' );

// Do not let cached sitemaps hide the effect of the disposable query switches.
// Cache invalidation on a real site is a separate, untested concern.
add_filter( 'rank_math/sitemap/enable_caching', '__return_false' );
add_filter( 'wpseo_enable_xml_sitemap_transient_caching', '__return_false' );

// Do not let an isolated fixture make external plugin or payment requests.
add_filter(
	'pre_http_request',
	static function () {
		return new WP_Error( 'alipour_qa_offline', 'External HTTP is disabled for this fixture.' );
	},
	10,
	3
);

// The switches below are only for testing how normal plugin settings interact.
// phpcs:disable WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['qa_private'] ) ) {
	add_filter( 'pre_option_blog_public', '__return_zero' );
}
if ( isset( $_GET['qa_plain'] ) ) {
	add_filter( 'pre_option_permalink_structure', '__return_empty_string' );
}
if ( isset( $_GET['qa_yoast_schema_off'] ) ) {
	add_filter( 'wpseo_json_ld_output', '__return_false' );
}
if ( isset( $_GET['qa_yoast_crumb_off'] ) ) {
	add_filter( 'wpseo_schema_needs_breadcrumb', '__return_false' );
}
if ( isset( $_GET['qa_rank_breadcrumb'] ) ) {
	add_filter(
		'option_rank-math-options-general',
		static function ( $options ) {
			$options                = is_array( $options ) ? $options : array();
			$options['breadcrumbs'] = 'on';
			return $options;
		}
	);
}
if ( isset( $_GET['qa_rank_crumb_off'] ) ) {
	add_filter( 'rank_math/json_ld/breadcrumbs_enabled', '__return_false' );
}
if ( isset( $_GET['qa_rank_schema_off'] ) ) {
	add_filter(
		'option_rank_math_modules',
		static function ( $modules ) {
			return is_array( $modules ) ? array_values( array_diff( $modules, array( 'rich-snippet' ) ) ) : $modules;
		}
	);
}
if ( isset( $_GET['qa_wc_breadcrumb_off'] ) ) {
	add_action(
		'wp',
		static function () {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		},
		999
	);
}
if ( isset( $_GET['qa_wc_breadcrumb_schema_off'] ) ) {
	add_filter(
		'woocommerce_structured_data_type_for_page',
		static function ( $types ) {
			return array_diff( $types, array( 'breadcrumblist' ) );
		},
		5
	);
}
if ( isset( $_GET['qa_force_wc_website'] ) ) {
	// WooCommerce already generates a WebSite node here but normally only
	// outputs it when the shop is the front page; exercise the overlap explicitly.
	add_filter(
		'woocommerce_structured_data_type_for_page',
		static function ( $types ) {
			$types[] = 'website';
			return $types;
		},
		10
	);
}
if ( isset( $_GET['qa_custom_core_canonical'] ) ) {
	add_filter(
		'get_canonical_url',
		static function () {
			return home_url( '/seo-qa-canonical-target/' );
		},
		10
	);
}
if ( isset( $_GET['qa_editor_shop_canonical'] ) ) {
	// Exercise real editor post metadata and Yoast's indexable watcher. This
	// route writes ONLY the already-gated disposable database; tests clear it.
	add_action(
		'init',
		static function () {
			$mode = sanitize_key( wp_unslash( $_GET['qa_editor_shop_canonical'] ) );
			if ( ! function_exists( 'wc_get_page_id' ) || ! in_array( $mode, array( 'set', 'clear' ), true ) ) {
				wp_send_json_error( 'Invalid disposable fixture request.', 400 );
			}
			$id = (int) wc_get_page_id( 'shop' );
			if ( $id < 1 ) {
				wp_send_json_error( 'Fixture shop page not found.', 400 );
			}
			foreach ( array( '_yoast_wpseo_canonical', 'rank_math_canonical_url' ) as $key ) {
				if ( 'set' === $mode ) {
					update_post_meta( $id, $key, home_url( '/seo-qa-canonical-target/' ) );
				} else {
					delete_post_meta( $id, $key );
				}
			}
			$updated = wp_update_post( array( 'ID' => $id ), true );
			if ( is_wp_error( $updated ) ) {
				wp_send_json_error( 'Could not update disposable fixture page.', 500 );
			}
			wp_send_json_success( array( 'mode' => $mode, 'page' => $id ) );
		},
		999
	);
}
if ( isset( $_GET['qa_external_yoast_canonical'] ) ) {
	add_action(
		'wp',
		static function () {
			// Register at priority 10 after Yoast's own shop integration, but
			// before the theme's compatibility filter at priority 11.
			add_filter(
				'wpseo_canonical',
				static function () {
					return 'empty' === $_GET['qa_external_yoast_canonical'] ? false : home_url( '/seo-qa-external-override/' );
				},
				10
			);
		}
	);
}
if ( isset( $_GET['qa_sitemap_extra_exclusion'] ) ) {
	// Simulate an earlier extension exclusion to check that it is not replaced.
	$exclude_general = static function ( $ids ) {
		$page = get_page_by_path( 'seo-qa-general' );
		if ( $page ) {
			$ids[] = (int) $page->ID;
		}
		return $ids;
	};
	add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', $exclude_general, 5 );
	add_filter( 'rank_math/sitemap/posts_to_exclude', $exclude_general, 5 );
	add_filter(
		'wp_sitemaps_posts_query_args',
		static function ( $args, $post_type ) use ( $exclude_general ) {
			if ( 'page' === $post_type ) {
				$args['post__not_in'] = $exclude_general( $args['post__not_in'] ?? array() );
			}
			return $args;
		},
		5,
		2
	);
}
if ( isset( $_GET['qa_sitemap_include_private'] ) ) {
	// WP_Query ignores post__not_in when post__in is supplied.
	add_filter(
		'wp_sitemaps_posts_query_args',
		static function ( $args, $post_type ) {
			if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
				$args['post__in'] = array( (int) wc_get_page_id( 'cart' ) );
			}
			return $args;
		},
		5,
		2
	);
}
if ( isset( $_GET['qa_nofollow'] ) ) {
	add_filter(
		'wp_robots',
		static function ( $robots ) {
			unset( $robots['follow'] );
			$robots['nofollow'] = true;
			return $robots;
		},
		15
	);
	add_filter(
		'wpseo_robots_array',
		static function ( $robots ) {
			$robots['follow'] = 'nofollow';
			return $robots;
		},
		10
	);
	add_filter(
		'rank_math/frontend/robots',
		static function ( $robots ) {
			$robots['follow'] = 'nofollow';
			return $robots;
		},
		10
	);
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended

/** Create stable sample products and pages, once per disposable database. */
add_action(
	'init',
	static function () {
		if ( get_option( 'alipour_seo_qa_setup' ) || ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		update_option( 'blog_public', 1 );
		update_option( 'permalink_structure', '/%postname%/' );
		update_option( 'woocommerce_currency', 'IRR' );
		update_option( 'woocommerce_hide_out_of_stock_items', 'no' );

		$pages = array(
			'shop'      => '',
			'cart'      => '[woocommerce_cart]',
			'checkout'  => '[woocommerce_checkout]',
			'myaccount' => '[woocommerce_my_account]',
		);
		foreach ( $pages as $key => $content ) {
			$id = wp_insert_post(
				array(
					'post_title'   => 'SEO QA ' . ucfirst( $key ),
					'post_name'    => 'seo-qa-' . $key,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => $content,
				)
			);
			update_option( 'woocommerce_' . $key . '_page_id', $id );
		}

		$term = wp_insert_term( 'QA Category', 'product_cat', array( 'slug' => 'seo-qa-category' ) );
		if ( is_wp_error( $term ) ) {
			$term = get_term_by( 'slug', 'seo-qa-category', 'product_cat' );
			$term = $term ? $term->term_id : 0;
		} else {
			$term = $term['term_id'];
		}

		$image_id = 0;
		$image    = __DIR__ . '/product-fixture.png';
		if ( is_readable( $image ) ) {
			$upload = wp_upload_bits( 'seo-qa-product.png', null, file_get_contents( $image ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local, generated test fixture only.
			if ( empty( $upload['error'] ) ) {
				$image_id = wp_insert_attachment(
					array(
						'post_mime_type' => 'image/png',
						'post_title'     => 'SEO QA original test image',
						'post_status'    => 'inherit',
					),
					$upload['file']
				);
				wp_update_attachment_metadata(
					$image_id,
					array(
						'width'  => 640,
						'height' => 640,
						'file'   => _wp_relative_upload_path( $upload['file'] ),
						'sizes'  => array(),
					)
				);
			}
		}

		for ( $i = 1; $i <= 30; $i++ ) {
			$product = new WC_Product_Simple();
			$product->set_name( sprintf( 'SEO QA Product %02d', $i ) );
			$product->set_slug( sprintf( 'seo-qa-product-%02d', $i ) );
			$product->set_sku( sprintf( 'qa-simple-%02d', $i ) );
			$product->set_regular_price( (string) ( 1000 + $i ) );
			$product->set_description( 'Original testing product content.' );
			$product->set_short_description( 'Original testing product description.' );
			$product->set_status( 'publish' );
			$product->set_category_ids( array( $term ) );
			if ( $image_id ) {
				$product->set_image_id( $image_id );
			}
			if ( 2 === $i ) {
				$product->set_stock_status( 'outofstock' );
			}
			$product->save();
		}

		$attribute = new WC_Product_Attribute();
		$attribute->set_name( 'Color' );
		$attribute->set_options( array( 'Red', 'Blue' ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$variable = new WC_Product_Variable();
		$variable->set_name( 'SEO QA Variable Product' );
		$variable->set_slug( 'seo-qa-variable-product' );
		$variable->set_sku( 'qa-variable' );
		$variable->set_description( 'Original variable product test description.' );
		$variable->set_status( 'publish' );
		$variable->set_category_ids( array( $term ) );
		$variable->set_attributes( array( $attribute ) );
		if ( $image_id ) {
			$variable->set_image_id( $image_id );
		}
		$variable_id = $variable->save();
		foreach ( array( 'Red' => '1500', 'Blue' => '2500' ) as $color => $price ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $variable_id );
			$variation->set_attributes( array( 'color' => $color ) );
			$variation->set_regular_price( $price );
			$variation->set_status( 'publish' );
			$variation->save();
		}
		WC_Product_Variable::sync( $variable_id );

		$unpriced = new WC_Product_Simple();
		$unpriced->set_name( 'SEO QA Unpriced Product' );
		$unpriced->set_slug( 'seo-qa-unpriced-product' );
		$unpriced->set_sku( 'qa-unpriced' );
		$unpriced->set_description( 'A product with no price for schema testing.' );
		$unpriced->set_category_ids( array( $term ) );
		$unpriced->set_status( 'publish' );
		if ( $image_id ) {
			$unpriced->set_image_id( $image_id );
		}
		$unpriced->save();

		wp_insert_post(
			array(
				'post_title'   => 'SEO QA General Page',
				'post_name'    => 'seo-qa-general',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => 'Original content for SEO testing.',
			)
		);
		wp_insert_post(
			array(
				'post_title'  => 'SEO QA Private by Editor',
				'post_name'   => 'seo-qa-editor-noindex',
				'post_status' => 'publish',
				'post_type'   => 'page',
				'meta_input'  => array(
					'_yoast_wpseo_meta-robots-noindex' => '1',
					'rank_math_robots'                 => array( 'noindex', 'nofollow' ),
				),
			)
		);
		wp_insert_post(
			array(
				'post_title'  => 'SEO QA Canonical Override',
				'post_name'   => 'seo-qa-custom-canonical',
				'post_status' => 'publish',
				'post_type'   => 'page',
				'meta_input'  => array(
					'_yoast_wpseo_canonical'  => home_url( '/seo-qa-canonical-target/' ),
					'rank_math_canonical_url' => home_url( '/seo-qa-canonical-target/' ),
				),
			)
		);
		wp_insert_post(
			array(
				'post_title'  => 'SEO QA Canonical Target',
				'post_name'   => 'seo-qa-canonical-target',
				'post_status' => 'publish',
				'post_type'   => 'page',
			)
		);

		wp_insert_post(
			array(
				'post_title'   => 'SEO QA Multipage',
				'post_name'    => 'seo-qa-multipage',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => 'First page.<!--nextpage-->Second page.',
			)
		);
		$blog_term = wp_insert_term( 'SEO QA Posts', 'category', array( 'slug' => 'seo-qa-posts' ) );
		if ( ! is_wp_error( $blog_term ) ) {
			for ( $i = 1; $i <= 12; $i++ ) {
				wp_insert_post(
					array(
						'post_title'    => sprintf( 'SEO QA Post %02d', $i ),
						'post_status'   => 'publish',
						'post_type'     => 'post',
						'post_content'  => 'Original testing blog post.',
						'post_category' => array( $blog_term['term_id'] ),
					)
				);
			}
		}

		update_option( 'alipour_seo_qa_setup', 1 );
		flush_rewrite_rules();
	},
	99
);

/**
 * The fixture changes WooCommerce's shop page after its post type was initially
 * registered. On a later request, once WooCommerce knows the new slug, repair a
 * stale archive rewrite in this disposable DB. WordPress defers earlier flushes
 * until wp_loaded; doing it here also lets status checks see the repaired rule.
 */
add_action(
	'wp_loaded',
	static function () {
		$rules   = get_option( 'rewrite_rules' );
		$product = get_post_type_object( 'product' );
		if ( ! get_option( 'alipour_seo_qa_setup' ) || ! $product || 'seo-qa-shop' !== $product->has_archive || ( is_array( $rules ) && 'index.php?post_type=product' === ( $rules['seo-qa-shop/?$'] ?? '' ) ) ) {
			return;
		}
		flush_rewrite_rules( false );
	},
	20
);

// A real approved review checks ratings without creating invented review data.
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'wc_get_product' ) || get_option( 'alipour_seo_qa_review_added' ) ) {
			return;
		}
		$post = get_page_by_path( 'seo-qa-product-03', OBJECT, 'product' );
		if ( ! $post ) {
			return;
		}
		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $post->ID,
				'comment_author'       => 'QA Reviewer',
				'comment_author_email' => 'qa@example.invalid',
				'comment_content'      => 'Original approved QA review.',
				'comment_type'         => 'review',
				'comment_approved'     => 1,
			)
		);
		if ( $comment_id ) {
			update_comment_meta( $comment_id, 'rating', 4 );
			WC_Comments::clear_transients( $post->ID );
			update_option( 'alipour_seo_qa_review_added', 1 );
		}
	},
	101
);

// Give the sample products a real WooCommerce brand archive for paging checks.
add_action(
	'init',
	static function () {
		if ( ! taxonomy_exists( 'product_brand' ) || get_option( 'alipour_seo_qa_brand_added' ) ) {
			return;
		}
		$brand = wp_insert_term( 'SEO QA Brand', 'product_brand', array( 'slug' => 'seo-qa-brand' ) );
		if ( is_wp_error( $brand ) ) {
			$existing = get_term_by( 'slug', 'seo-qa-brand', 'product_brand' );
			$brand_id = $existing ? $existing->term_id : 0;
		} else {
			$brand_id = $brand['term_id'];
		}
		if ( ! $brand_id ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			wp_set_object_terms( $id, (int) $brand_id, 'product_brand', true );
		}
		update_option( 'alipour_seo_qa_brand_added', 1 );
	},
	102
);

// Exercise real editor-supplied SEO and social metadata in either SEO plugin.
add_action(
	'init',
	static function () {
		if ( ! get_option( 'alipour_seo_qa_setup' ) || get_option( 'alipour_seo_qa_meta_added' ) ) {
			return;
		}
		$page = get_page_by_path( 'seo-qa-editor-meta' );
		$id   = $page ? $page->ID : wp_insert_post(
			array(
				'post_title'   => 'SEO QA Metadata Page',
				'post_name'    => 'seo-qa-editor-meta',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => 'Original testing page content.',
				'meta_input'   => array(
					'_yoast_wpseo_title'                 => 'QA Editor SEO Title',
					'_yoast_wpseo_metadesc'              => 'Original QA editor SEO description.',
					'_yoast_wpseo_opengraph-title'       => 'QA Editor Social Title',
					'_yoast_wpseo_opengraph-description' => 'Original QA social description.',
					'rank_math_title'                    => 'QA Editor SEO Title',
					'rank_math_description'              => 'Original QA editor SEO description.',
					'rank_math_facebook_title'           => 'QA Editor Social Title',
					'rank_math_facebook_description'     => 'Original QA social description.',
				),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( 'alipour_seo_qa_meta_added', 1 );
		}
	},
	103
);

// Render an actual isolated WooCommerce email action and delete its test order.
add_action(
	'wp',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Isolated test fixture only.
		if ( ! isset( $_GET['qa_email_order'] ) || ! function_exists( 'wc_create_order' ) ) {
			return;
		}
		$product_post = get_page_by_path( 'seo-qa-product-01', OBJECT, 'product' );
		$order        = wc_create_order();
		if ( ! $product_post || is_wp_error( $order ) ) {
			status_header( 500 );
			exit;
		}
		$order->add_product( wc_get_product( $product_post->ID ), 1 );
		$order->set_billing_first_name( 'SEO QA' );
		$order->set_billing_email( 'qa@example.invalid' );
		$order->calculate_totals();
		$order->save();

		ob_start();
		do_action( 'woocommerce_email_order_details', $order, false, false, null );
		$html = ob_get_clean();
		$order->delete( true );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Isolated test email, already rendered by WooCommerce.
		exit;
	},
	8
);

// A local-only preflight lets the test runner reject the wrong plugin setup.
add_action(
	'wp',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only isolated test status.
		if ( ! isset( $_GET['qa_seo_status'] ) ) {
			return;
		}
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'fixture'   => (bool) get_option( 'alipour_seo_qa_setup' ),
				'wordpress' => get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
				'woo'       => defined( 'WC_VERSION' ) ? WC_VERSION : null,
				'yoast'     => defined( 'WPSEO_VERSION' ) ? WPSEO_VERSION : null,
				'rank'      => defined( 'RANK_MATH_VERSION' ) && function_exists( 'rank_math' ) && isset( rank_math()->registration ) && ! rank_math()->registration->invalid ? RANK_MATH_VERSION : null,
				'plugins'   => array_values( (array) get_option( 'active_plugins', array() ) ),
			)
		);
		exit;
	}
);
