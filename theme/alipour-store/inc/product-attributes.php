<?php
/** Product colour controls and visible WooCommerce specifications.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;

/** Identify the colour attribute without guessing the colour of its terms. */
function alipour_is_colour_attribute( $name, $label ) {
	$slug  = preg_replace( '/^pa_/', '', (string) $name );
	$names = array( 'color', 'colour', 'rang', sanitize_title( 'رنگ' ) );
	$match = in_array( sanitize_title( $slug ), $names, true ) || in_array( strtolower( trim( wp_strip_all_tags( $label ) ) ), array( 'color', 'colour', 'رنگ' ), true );
	return (bool) apply_filters( 'alipour_is_colour_attribute', $match, $name, $label );
}

/** Register an optional colour value on the real WooCommerce colour taxonomy. */
function alipour_register_colour_term_fields() {
	if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
		return;
	}
	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );
		if ( taxonomy_exists( $taxonomy ) && alipour_is_colour_attribute( $taxonomy, $attribute->attribute_label ) ) {
			add_action( $taxonomy . '_add_form_fields', 'alipour_colour_add_field' );
			add_action( $taxonomy . '_edit_form_fields', 'alipour_colour_edit_field' );
			add_action( 'created_' . $taxonomy, 'alipour_save_colour_term' );
			add_action( 'edited_' . $taxonomy, 'alipour_save_colour_term' );
		}
	}
}
add_action( 'init', 'alipour_register_colour_term_fields', 20 );

/** Show the optional hex field when adding a term. */
function alipour_colour_add_field() {
	?>
	<div class="form-field">
		<label for="alipour_colour_hex"><?php esc_html_e( 'کد رنگ نمایشی', 'alipour-store' ); ?></label>
		<input type="text" id="alipour_colour_hex" name="alipour_colour_hex" value="" placeholder="#ffffff" pattern="#[0-9a-fA-F]{6}" maxlength="7" dir="ltr">
		<p><?php esc_html_e( 'اختیاری؛ کد شش‌رقمی مانند #ffffff. بدون کد، نام رنگ نمایش داده می‌شود.', 'alipour-store' ); ?></p>
		<?php wp_nonce_field( 'alipour_colour_term', 'alipour_colour_nonce', false ); ?>
	</div>
	<?php
}

/** Show the optional hex field when editing a term. */
function alipour_colour_edit_field( $term ) {
	?>
	<tr class="form-field">
		<th scope="row"><label for="alipour_colour_hex"><?php esc_html_e( 'کد رنگ نمایشی', 'alipour-store' ); ?></label></th>
		<td>
			<input type="text" id="alipour_colour_hex" name="alipour_colour_hex" value="<?php echo esc_attr( get_term_meta( $term->term_id, '_alipour_colour_hex', true ) ); ?>" placeholder="#ffffff" pattern="#[0-9a-fA-F]{6}" maxlength="7" dir="ltr">
			<p class="description"><?php esc_html_e( 'اختیاری؛ کد شش‌رقمی مانند #ffffff. بدون کد، نام رنگ نمایش داده می‌شود.', 'alipour-store' ); ?></p>
			<?php wp_nonce_field( 'alipour_colour_term', 'alipour_colour_nonce', false ); ?>
		</td>
	</tr>
	<?php
}

/** Save only valid values from an authorised term edit. */
function alipour_save_colour_term( $term_id ) {
	$term = get_term( $term_id );
	$tax  = $term && ! is_wp_error( $term ) ? get_taxonomy( $term->taxonomy ) : false;
	if ( ! $tax || ! current_user_can( $tax->cap->edit_terms ) || ! isset( $_POST['alipour_colour_nonce'], $_POST['alipour_colour_hex'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['alipour_colour_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'alipour_colour_term' ) ) {
		return;
	}
	$raw = trim( sanitize_text_field( wp_unslash( $_POST['alipour_colour_hex'] ) ) );
	if ( '' === $raw ) {
		delete_term_meta( $term_id, '_alipour_colour_hex' );
	} elseif ( preg_match( '/^#[0-9a-fA-F]{6}$/', $raw ) ) {
		update_term_meta( $term_id, '_alipour_colour_hex', strtolower( $raw ) );
	}
}

/** Output an enhancement target; the native variation select remains authoritative. */
function alipour_product_colour_controls() {
	global $product;
	if ( ! ( $product instanceof WC_Product_Variable ) ) {
		return;
	}
	foreach ( $product->get_variation_attributes() as $name => $options ) {
		$label = wc_attribute_label( $name, $product );
		if ( ! alipour_is_colour_attribute( $name, $label ) || empty( $options ) ) {
			continue;
		}
		$colours = array();
		if ( taxonomy_exists( $name ) ) {
			$terms = wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$hex = get_term_meta( $term->term_id, '_alipour_colour_hex', true );
				if ( is_string( $hex ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ) {
					$colours[ $term->slug ] = strtolower( $hex );
				}
			}
		}
		?>
		<section class="alipour-product-colours" data-attribute="<?php echo esc_attr( 'attribute_' . sanitize_title( $name ) ); ?>" data-colours="<?php echo esc_attr( wp_json_encode( $colours ) ); ?>" data-empty="<?php esc_attr_e( 'انتخاب نشده', 'alipour-store' ); ?>" hidden>
			<p class="alipour-product-colours__heading"><span><?php echo esc_html( $label ); ?></span>: <strong class="alipour-product-colours__selection" aria-live="polite"></strong></p>
			<div class="alipour-product-colours__options" role="group" aria-label="<?php echo esc_attr( $label ); ?>"></div>
		</section>
		<?php
		break;
	}
}
add_action( 'woocommerce_single_product_summary', 'alipour_product_colour_controls', 6 );

/** Show the same visible product data that WooCommerce uses in its attributes tab. */
function alipour_product_specifications() {
	global $product;
	if ( ! ( $product instanceof WC_Product ) || ! function_exists( 'wc_display_product_attributes' ) ) {
		return;
	}
	ob_start();
	wc_display_product_attributes( $product );
	$attributes = ob_get_clean();
	if ( '' === trim( $attributes ) ) {
		return;
	}
	?>
	<section class="alipour-product-specifications">
		<h2><?php esc_html_e( 'مشخصات کالا', 'alipour-store' ); ?></h2>
		<?php echo $attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The WooCommerce template escapes its attribute data. ?>
	</section>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'alipour_product_specifications', 25 );
