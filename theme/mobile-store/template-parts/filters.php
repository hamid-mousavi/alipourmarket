<?php
/**
 * Product filter form (sidebar on desktop, drawer on mobile).
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mobile_store_attrs = array();
if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
	foreach ( wc_get_attribute_taxonomies() as $mobile_store_attribute ) {
		$mobile_store_taxonomy = wc_attribute_taxonomy_name( $mobile_store_attribute->attribute_name );
		if ( ! $mobile_store_taxonomy || ! taxonomy_exists( $mobile_store_taxonomy ) ) {
			continue;
		}
		$mobile_store_terms = get_terms( array(
			'taxonomy'   => $mobile_store_taxonomy,
			'hide_empty' => true,
		) );
		if ( is_wp_error( $mobile_store_terms ) || empty( $mobile_store_terms ) ) {
			continue;
		}
		$mobile_store_attrs[] = array(
			'taxonomy' => $mobile_store_taxonomy,
			'label'    => $mobile_store_attribute->attribute_label ? $mobile_store_attribute->attribute_label : wc_attribute_label( $mobile_store_taxonomy ),
			'terms'    => $mobile_store_terms,
		);
	}
}

$mobile_store_brands = array();
if ( taxonomy_exists( 'product_brand' ) ) {
	$mobile_store_brand_terms = get_terms( array(
		'taxonomy'   => 'product_brand',
		'hide_empty' => true,
		'number'     => 30,
	) );
	if ( ! is_wp_error( $mobile_store_brand_terms ) ) {
		$mobile_store_brands = $mobile_store_brand_terms;
	}
}
?>
<div class="ms-filters">
	<div class="ms-filters__head">
		<h2 class="ms-filters__title"><?php esc_html_e( 'فیلترها', 'mobile-store' ); ?></h2>
		<button type="button" class="ms-filters__close" id="ms-filters-close" aria-label="<?php esc_attr_e( 'بستن', 'mobile-store' ); ?>">
			<?php echo wp_kses( mobile_store_icon( 'close', 18 ), mobile_store_icon_allowed_html() ); ?>
		</button>
	</div>

	<form class="ms-filters__form" method="get" action="<?php echo esc_url( mobile_store_filters_base_url() ); ?>">
		<?php
		// Preserve sorting and search context when the form is submitted.
		foreach ( array( 'orderby', 's', 'post_type' ) as $mobile_store_keep ) {
			$mobile_store_value = get_query_var( $mobile_store_keep );
			if ( '' !== (string) $mobile_store_value ) {
				printf(
					'<input type="hidden" name="%1$s" value="%2$s">' . "\n",
					esc_attr( $mobile_store_keep ),
					esc_attr( $mobile_store_value )
				);
			}
		}
		?>

		<fieldset class="ms-filters__group">
			<legend class="ms-filters__legend"><?php esc_html_e( 'قیمت (تومان)', 'mobile-store' ); ?></legend>
			<div class="ms-filters__price">
				<label class="screen-reader-text" for="ms-min-price"><?php esc_html_e( 'حداقل قیمت', 'mobile-store' ); ?></label>
				<input type="number" id="ms-min-price" name="min_price" min="0" inputmode="numeric" placeholder="<?php esc_attr_e( 'از', 'mobile-store' ); ?>" value="<?php echo esc_attr( (string) get_query_var( 'min_price' ) ); ?>">
				<span aria-hidden="true">—</span>
				<label class="screen-reader-text" for="ms-max-price"><?php esc_html_e( 'حداکثر قیمت', 'mobile-store' ); ?></label>
				<input type="number" id="ms-max-price" name="max_price" min="0" inputmode="numeric" placeholder="<?php esc_attr_e( 'تا', 'mobile-store' ); ?>" value="<?php echo esc_attr( (string) get_query_var( 'max_price' ) ); ?>">
			</div>
		</fieldset>

		<?php if ( $mobile_store_brands ) : ?>
			<fieldset class="ms-filters__group">
				<legend class="ms-filters__legend"><?php esc_html_e( 'برند', 'mobile-store' ); ?></legend>
				<div class="ms-filters__options">
					<?php $mobile_store_selected_brands = array_filter( array_map( 'sanitize_title', explode( ',', (string) get_query_var( 'brand' ) ) ) ); ?>
					<?php foreach ( $mobile_store_brands as $mobile_store_brand ) : ?>
						<label class="ms-filters__option">
							<input type="checkbox" name="brand" value="<?php echo esc_attr( $mobile_store_brand->slug ); ?>" <?php checked( in_array( $mobile_store_brand->slug, $mobile_store_selected_brands, true ) ); ?>>
							<span><?php echo esc_html( $mobile_store_brand->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endif; ?>

		<?php foreach ( $mobile_store_attrs as $mobile_store_attr ) : ?>
			<?php
			$mobile_store_var_name   = 'f_' . $mobile_store_attr['taxonomy'];
			$mobile_store_selected   = array_filter( array_map( 'sanitize_title', explode( ',', (string) get_query_var( $mobile_store_var_name ) ) ) );
			?>
			<fieldset class="ms-filters__group">
				<legend class="ms-filters__legend"><?php echo esc_html( $mobile_store_attr['label'] ); ?></legend>
				<div class="ms-filters__options">
					<?php foreach ( $mobile_store_attr['terms'] as $mobile_store_term ) : ?>
						<label class="ms-filters__option">
							<input type="checkbox" name="<?php echo esc_attr( $mobile_store_var_name ); ?>" value="<?php echo esc_attr( $mobile_store_term->slug ); ?>" <?php checked( in_array( $mobile_store_term->slug, $mobile_store_selected, true ) ); ?>>
							<span><?php echo esc_html( $mobile_store_term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>

		<div class="ms-filters__actions">
			<button type="submit" class="ms-btn"><?php esc_html_e( 'اعمال فیلتر', 'mobile-store' ); ?></button>
			<?php if ( mobile_store_has_active_filters() ) : ?>
				<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( mobile_store_filters_base_url() ); ?>"><?php esc_html_e( 'پاک کردن فیلترها', 'mobile-store' ); ?></a>
			<?php endif; ?>
		</div>
	</form>
</div>
<?php
unset( $mobile_store_attrs, $mobile_store_attribute, $mobile_store_taxonomy, $mobile_store_terms, $mobile_store_brands, $mobile_store_brand_terms, $mobile_store_keep, $mobile_store_value, $mobile_store_selected_brands, $mobile_store_brand, $mobile_store_attr, $mobile_store_var_name, $mobile_store_selected, $mobile_store_term );
