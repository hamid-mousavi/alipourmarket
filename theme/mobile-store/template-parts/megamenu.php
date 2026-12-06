<?php
/**
 * Category megamenu: category rail + brand/subcategory tiles per panel.
 *
 * @package Mobile_Store
 *
 * @var array $args {
 *     @type bool $fullscreen Render without the desktop trigger context.
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mobile_store_menu = mobile_store_get_megamenu_data();

if ( empty( $mobile_store_menu ) ) {
	return;
}

$mobile_store_first = true;
?>
<div class="ms-megamenu" id="ms-megamenu" hidden>
	<div class="container ms-megamenu__inner">

		<nav class="ms-megarail" aria-label="<?php esc_attr_e( 'دسته‌بندی محصولات', 'mobile-store' ); ?>">
			<ul class="ms-megarail__list" role="tablist" aria-orientation="vertical">
				<?php foreach ( $mobile_store_menu as $mobile_store_item ) : ?>
					<?php $mobile_store_term = $mobile_store_item['term']; ?>
					<li role="presentation">
						<button type="button" role="tab" class="ms-megarail__btn"
							id="ms-rail-<?php echo esc_attr( $mobile_store_term->slug ); ?>"
							aria-controls="ms-panel-<?php echo esc_attr( $mobile_store_term->slug ); ?>"
							aria-selected="<?php echo $mobile_store_first ? 'true' : 'false'; ?>">
							<?php echo wp_kses( mobile_store_icon( $mobile_store_item['icon'], 20 ), mobile_store_icon_allowed_html() ); ?>
							<span><?php echo esc_html( $mobile_store_term->name ); ?></span>
						</button>
					</li>
					<?php $mobile_store_first = false; ?>
				<?php endforeach; ?>
			</ul>
		</nav>

		<div class="ms-megamenu__panels">
			<?php $mobile_store_first = true; ?>
			<?php foreach ( $mobile_store_menu as $mobile_store_item ) : ?>
				<?php
				$mobile_store_term = $mobile_store_item['term'];
				$mobile_store_url  = get_term_link( $mobile_store_term );
				if ( is_wp_error( $mobile_store_url ) ) {
					$mobile_store_url = mobile_store_shop_url();
				}
				?>
				<div class="ms-megapanel" id="ms-panel-<?php echo esc_attr( $mobile_store_term->slug ); ?>"
					role="tabpanel"
					aria-labelledby="ms-rail-<?php echo esc_attr( $mobile_store_term->slug ); ?>"
					<?php echo $mobile_store_first ? '' : 'hidden'; ?>>
					<a class="ms-megapanel__all" href="<?php echo esc_url( $mobile_store_url ); ?>">
						<?php
						printf(
							/* translators: %s: category name. */
							esc_html__( 'همهٔ محصولات دستهٔ %s', 'mobile-store' ),
							esc_html( $mobile_store_term->name )
						);
						?>
						<?php echo wp_kses( mobile_store_icon( 'chevron-l', 16 ), mobile_store_icon_allowed_html() ); ?>
					</a>

					<?php
					$mobile_store_tiles = array();

					foreach ( $mobile_store_item['children'] as $mobile_store_child ) {
						$mobile_store_child_url = get_term_link( $mobile_store_child );
						if ( ! is_wp_error( $mobile_store_child_url ) ) {
							$mobile_store_tiles[] = array(
								'name'  => $mobile_store_child->name,
								'url'   => $mobile_store_child_url,
								'logo'  => get_term_meta( $mobile_store_child->term_id, 'mobile_store_logo', true ),
								'letter' => mb_substr( $mobile_store_child->name, 0, 1 ),
							);
						}
					}

					foreach ( $mobile_store_item['brands'] as $mobile_store_brand ) {
						$mobile_store_brand_url = get_term_link( $mobile_store_brand );
						if ( ! is_wp_error( $mobile_store_brand_url ) ) {
							$mobile_store_tiles[] = array(
								'name'  => $mobile_store_brand->name,
								'url'   => $mobile_store_brand_url,
								'logo'  => get_term_meta( $mobile_store_brand->term_id, 'mobile_store_logo', true ),
								'letter' => mb_substr( $mobile_store_brand->name, 0, 1 ),
							);
						}
					}
					?>

					<?php
					// Never leave the panel empty: fall back to global brands,
					// then to the top-level category list (reference shows brand cards).
					if ( ! $mobile_store_tiles && taxonomy_exists( 'product_brand' ) ) {
						$mobile_store_global_brands = get_terms( array(
							'taxonomy'   => 'product_brand',
							'hide_empty' => true,
							'number'     => 12,
						) );
						if ( ! is_wp_error( $mobile_store_global_brands ) ) {
							foreach ( $mobile_store_global_brands as $mobile_store_brand ) {
								$mobile_store_brand_url = get_term_link( $mobile_store_brand );
								if ( ! is_wp_error( $mobile_store_brand_url ) ) {
									$mobile_store_tiles[] = array(
										'name'   => $mobile_store_brand->name,
										'url'    => $mobile_store_brand_url,
										'logo'   => get_term_meta( $mobile_store_brand->term_id, 'mobile_store_logo', true ),
										'letter' => mb_substr( $mobile_store_brand->name, 0, 1 ),
									);
								}
							}
						}
					}

					if ( ! $mobile_store_tiles ) {
						foreach ( mobile_store_get_product_categories() as $mobile_store_top ) {
							$mobile_store_top_url = get_term_link( $mobile_store_top );
							if ( ! is_wp_error( $mobile_store_top_url ) ) {
								$mobile_store_tiles[] = array(
									'name'   => $mobile_store_top->name,
									'url'    => $mobile_store_top_url,
									'logo'   => get_term_meta( $mobile_store_top->term_id, 'mobile_store_logo', true ),
									'letter' => mb_substr( $mobile_store_top->name, 0, 1 ),
								);
							}
						}
					}
					?>

					<?php if ( $mobile_store_tiles ) : ?>
						<ul class="ms-megapanel__tiles ms-megapanel__tiles--brands">
							<?php foreach ( $mobile_store_tiles as $mobile_store_tile ) : ?>
								<li>
									<a class="ms-tile" href="<?php echo esc_url( $mobile_store_tile['url'] ); ?>">
										<span class="ms-tile__logo">
											<?php if ( $mobile_store_tile['logo'] ) : ?>
												<img src="<?php echo esc_url( $mobile_store_tile['logo'] ); ?>" alt="" loading="lazy" decoding="async">
											<?php else : ?>
												<span aria-hidden="true"><?php echo esc_html( $mobile_store_tile['letter'] ); ?></span>
											<?php endif; ?>
										</span>
										<span class="ms-tile__name"><?php echo esc_html( $mobile_store_tile['name'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="ms-live__state"><?php esc_html_e( 'زیردسته یا برندی برای این دسته ثبت نشده است.', 'mobile-store' ); ?></p>
					<?php endif; ?>
				</div>
				<?php $mobile_store_first = false; ?>
			<?php endforeach; ?>
		</div>
	</div>
</div>
<?php
unset( $mobile_store_menu, $mobile_store_first, $mobile_store_item, $mobile_store_term, $mobile_store_url, $mobile_store_tiles, $mobile_store_child, $mobile_store_child_url, $mobile_store_brand, $mobile_store_brand_url, $mobile_store_tile );
