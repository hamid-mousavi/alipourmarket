<?php
/** Product-card display helpers.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Convert digits in visible price text without changing stored prices or HTML attributes. */
function alipour_localize_price_digits( $price_html ) {
	$digits = array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	);
	$localize_text = static function ( $text ) use ( $digits ) {
		$text = preg_replace( '/&amp;(#(?:\d+|x[0-9a-f]+);)/i', '&$1', $text );
		$localized_text = preg_replace_callback(
			'/&(?:#\d+|#x[0-9a-f]+|[a-z][a-z0-9]+);|[0-9]/iu',
			static function ( $match ) use ( $digits ) {
				return 1 === strlen( $match[0] ) ? $digits[ $match[0] ] : $match[0];
			},
			$text
		);
		return is_string( $localized_text ) ? $localized_text : $text;
	};
	$price_html  = (string) $price_html;
	$inside_script_or_style = false;
	$localized = preg_replace_callback(
		'/<!--.*?-->|<\/?(?:script|style)\b[^>]*>|<[^>]+>|[^<]+/isu',
		static function ( $match ) use ( $localize_text, &$inside_script_or_style ) {
			$token = $match[0];
			if ( preg_match( '/^<script\b|^<style\b/i', $token ) ) {
				$inside_script_or_style = true;
				return $token;
			}
			if ( preg_match( '/^<\/(?:script|style)\b/i', $token ) ) {
				$inside_script_or_style = false;
				return $token;
			}
			if ( $inside_script_or_style || '<' === $token[0] ) {
				return $token;
			}
			return $localize_text( $token );
		},
		$price_html
	);
	return is_string( $localized ) ? $localized : $price_html;
}

/** Localize formatted numbers on public pages without changing form values. */
function alipour_localize_formatted_number( $formatted_number ) {
	return is_admin() && ! wp_doing_ajax() ? $formatted_number : alipour_localize_price_digits( $formatted_number );
}
add_filter( 'number_format_i18n', 'alipour_localize_formatted_number', 10, 1 );

/**
 * Show the amount before the currency on the storefront.
 *
 * WooCommerce's default "left" currency position prints «تومان ۱٬۲۰۰٬۰۰۰»,
 * which reads as the unit coming before the price in RTL. Reordering the
 * visible format keeps prices, reports, orders and schema data untouched.
 */
function alipour_price_format_amount_first( $format ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $format;
	}

	return '%2$s %1$s';
}
add_filter( 'woocommerce_price_format', 'alipour_price_format_amount_first', 10, 1 );

/** Get the largest active discount percentage for a simple or variable product. */
function alipour_product_discount_percent( $product ) {
	if ( ! ( $product instanceof WC_Product ) || ! $product->is_on_sale() ) {
		return 0;
	}

	$discounts = array();
	if ( $product instanceof WC_Product_Variable ) {
		$prices = $product->get_variation_prices();
		foreach ( $prices['regular_price'] as $variation_id => $regular ) {
			$current = isset( $prices['price'][ $variation_id ] ) ? $prices['price'][ $variation_id ] : '';
			if ( '' === (string) $regular || '' === (string) $current ) {
				continue;
			}
			$regular = (float) $regular;
			$current = (float) $current;
			if ( $regular > 0 && $current >= 0 && $current < $regular ) {
				$discounts[] = (int) round( ( ( $regular - $current ) / $regular ) * 100 );
			}
		}
	} else {
		$regular = $product->get_regular_price();
		$current = $product->get_price();
		if ( '' !== (string) $regular && '' !== (string) $current ) {
			$regular = (float) $regular;
			$current = (float) $current;
			if ( $regular > 0 && $current >= 0 && $current < $regular ) {
				$discounts[] = (int) round( ( ( $regular - $current ) / $regular ) * 100 );
			}
		}
	}

	return $discounts ? max( $discounts ) : 0;
}

/** Build a translated discount label using display-localized digits. */
function alipour_product_discount_label( $product ) {
	$percent = alipour_product_discount_percent( $product );
	if ( $percent < 1 ) {
		return '';
	}
	$format = $product instanceof WC_Product_Variable ? __( 'تا ٪%s تخفیف', 'alipour-store' ) : __( '٪%s تخفیف', 'alipour-store' );
	return alipour_localize_price_digits( sprintf( $format, number_format_i18n( $percent ) ) );
}

/** Localize product prices throughout the public WooCommerce storefront. */
function alipour_product_card_price_html( $price_html, $product ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $price_html;
	}

	return alipour_localize_price_digits( $price_html );
}
add_filter( 'woocommerce_get_price_html', 'alipour_product_card_price_html', 20, 2 );

/** Localize prices rendered with wc_price, including cart and order totals. */
function alipour_localize_wc_price( $price_html ) {
	return is_admin() && ! wp_doing_ajax() ? $price_html : alipour_localize_price_digits( $price_html );
}
add_filter( 'wc_price', 'alipour_localize_wc_price', 20, 1 );

/** Localize product result counts while leaving pagination links functional. */
function alipour_localize_product_result_count( $result_count ) {
	return is_admin() && ! wp_doing_ajax() ? $result_count : alipour_localize_price_digits( $result_count );
}
add_filter( 'woocommerce_result_count', 'alipour_localize_product_result_count', 20, 1 );

/** Show a percentage in WooCommerce's native loop sale badge. */
function alipour_product_card_sale_flash( $html, $post, $product ) {
	if ( function_exists( 'is_product' ) && is_product() && $product instanceof WC_Product && (int) $product->get_id() === (int) get_queried_object_id() ) {
		return $html;
	}

	$label = alipour_product_discount_label( $product );
	return $label ? '<span class="onsale">' . esc_html( $label ) . '</span>' : $html;
}
add_filter( 'woocommerce_sale_flash', 'alipour_product_card_sale_flash', 10, 3 );

/** Add colour links after WooCommerce closes its product link in native loops. */
function alipour_product_card_loop_colour_swatches() {
	global $product;
	if ( $product instanceof WC_Product ) {
		alipour_product_card_colour_swatches( $product );
	}
}
add_action( 'woocommerce_after_shop_loop_item', 'alipour_product_card_loop_colour_swatches', 6 );

/** Render colour links that open the product with the selected WooCommerce variation value. */
function alipour_product_card_colour_swatches( $product ) {
	if ( ! ( $product instanceof WC_Product_Variable ) || ! function_exists( 'alipour_is_colour_attribute' ) ) {
		return;
	}

	foreach ( $product->get_variation_attributes() as $name => $options ) {
		$label = wc_attribute_label( $name, $product );
		if ( ! alipour_is_colour_attribute( $name, $label ) || ! taxonomy_exists( $name ) || empty( $options ) ) {
			continue;
		}

		$terms = wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return;
		}

		$swatches = array();
		foreach ( $terms as $term ) {
			if ( ! in_array( $term->slug, $options, true ) ) {
				continue;
			}
			$hex = get_term_meta( $term->term_id, '_alipour_colour_hex', true );
			if ( is_string( $hex ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ) {
				$swatches[] = array( 'term' => $term, 'hex' => strtolower( $hex ) );
			}
		}

		if ( ! $swatches ) {
			return;
		}
		?>
		<div class="product-card__colours" role="group" aria-label="<?php esc_attr_e( 'رنگ‌بندی محصول', 'alipour-store' ); ?>">
			<?php foreach ( $swatches as $swatch ) : ?>
				<?php
				$term       = $swatch['term'];
				$swatch_url = add_query_arg( 'attribute_' . sanitize_title( $name ), $term->slug, get_permalink( $product->get_id() ) );
				$aria_label = sprintf( __( 'مشاهدهٔ %1$s با رنگ %2$s', 'alipour-store' ), $product->get_name(), $term->name );
				?>
				<a class="product-card__swatch" href="<?php echo esc_url( $swatch_url ); ?>" style="--product-card-swatch:<?php echo esc_attr( $swatch['hex'] ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>" title="<?php echo esc_attr( $term->name ); ?>"></a>
			<?php endforeach; ?>
		</div>
		<?php
		return;
	}
}
