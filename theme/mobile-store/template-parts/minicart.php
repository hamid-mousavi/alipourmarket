<?php
/**
 * Mini-cart trigger button and panel shell.
 *
 * @package Mobile_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="ms-minicart" id="ms-minicart">
	<button type="button" class="ms-action ms-action--cart"
		aria-haspopup="dialog"
		aria-expanded="false"
		aria-controls="ms-minicart-panel">
		<?php echo wp_kses( mobile_store_icon( 'cart', 20 ), mobile_store_icon_allowed_html() ); ?>
		<span class="ms-action__label"><?php esc_html_e( 'سبد خرید', 'mobile-store' ); ?></span>
		<span class="ms-cart-count"><?php echo esc_html( (string) mobile_store_cart_count() ); ?></span>
	</button>

	<div class="ms-minicart__panel" id="ms-minicart-panel" hidden>
		<div class="ms-minicart__body">
			<?php get_template_part( 'template-parts/minicart', 'body' ); ?>
		</div>
	</div>
</div>
