<?php
/**
 * Home block: icon category strip (horizontal scroll on small screens).
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type array $block Block config with `limit`.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$block  = isset( $args['block'] ) ? (array) $args['block'] : array();
$limit  = isset( $block['limit'] ) ? absint( $block['limit'] ) : 13;
$terms  = mobile_store_get_product_categories( $limit );

if ( empty( $terms ) ) {
	return;
}
?>
<section class="ms-catstrip" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'mobile-store' ); ?>">
	<div class="ms-catstrip__track">
		<?php foreach ( $terms as $term ) : ?>
			<?php
			$term_url = get_term_link( $term );
			if ( is_wp_error( $term_url ) ) {
				continue;
			}
			?>
			<a class="ms-catstrip__item" href="<?php echo esc_url( $term_url ); ?>">
				<span class="ms-catstrip__icon" aria-hidden="true">
					<?php echo wp_kses( mobile_store_icon( mobile_store_term_icon( $term ), 26 ), mobile_store_icon_allowed_html() ); ?>
				</span>
				<span class="ms-catstrip__name"><?php echo esc_html( $term->name ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
