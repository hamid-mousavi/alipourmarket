<?php
/** Category and brand directory shown on the WooCommerce shop page.
 *
 * @package Alipour_Store
 */
defined( 'ABSPATH' ) || exit;
$categories = isset( $args['categories'] ) && is_array( $args['categories'] ) ? $args['categories'] : array();
$brands_by_category = isset( $args['brands_by_category'] ) && is_array( $args['brands_by_category'] ) ? $args['brands_by_category'] : array();
$first_category     = $categories ? reset( $categories ) : null;
$first_category_id  = $first_category instanceof WP_Term ? (int) $first_category->term_id : 0;
?>
<section class="category-directory" aria-label="<?php esc_attr_e( 'مرور دسته‌ها و برندها', 'alipour-store' ); ?>">
	<div class="category-directory__categories">
		<h2 class="category-directory__heading"><?php esc_html_e( 'دسته‌های اصلی', 'alipour-store' ); ?></h2>
		<nav aria-label="<?php esc_attr_e( 'دسته‌های اصلی محصولات', 'alipour-store' ); ?>">
			<ul class="category-directory__category-list">
				<?php foreach ( $categories as $category ) : ?>
					<?php
					$url = get_term_link( $category );
					if ( is_wp_error( $url ) ) {
						continue;
					}
					$thumbnail_id = absint( get_term_meta( $category->term_id, 'thumbnail_id', true ) );
					$panel_id     = 'category-directory-panel-' . absint( $category->term_id );
					?>
					<li>
						<a id="category-directory-tab-<?php echo esc_attr( absint( $category->term_id ) ); ?>" class="category-directory__category-link js-category-directory-tab<?php echo $first_category_id === (int) $category->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( $url ); ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>" aria-expanded="<?php echo $first_category_id === (int) $category->term_id ? 'true' : 'false'; ?>">
							<span class="category-directory__category-icon" aria-hidden="true">
								<?php if ( $thumbnail_id && wp_attachment_is_image( $thumbnail_id ) ) : ?>
									<?php echo wp_get_attachment_image( $thumbnail_id, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
								<?php else : ?>
									<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" focusable="false"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
								<?php endif; ?>
							</span>
							<span><?php echo esc_html( $category->name ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
	<div class="category-directory__brands">
		<?php foreach ( $categories as $category ) : ?>
			<?php
			$category_url = get_term_link( $category );
			if ( is_wp_error( $category_url ) ) {
				continue;
			}
			$brands   = isset( $brands_by_category[ $category->term_id ] ) && is_array( $brands_by_category[ $category->term_id ] ) ? $brands_by_category[ $category->term_id ] : array();
			$panel_id = 'category-directory-panel-' . absint( $category->term_id );
			?>
			<section id="<?php echo esc_attr( $panel_id ); ?>" class="category-directory__brand-panel" aria-labelledby="category-directory-tab-<?php echo esc_attr( absint( $category->term_id ) ); ?>" <?php echo $first_category_id === (int) $category->term_id ? '' : 'hidden'; ?>>
				<h2 class="category-directory__heading">
					<a class="category-directory__all-link" href="<?php echo esc_url( $category_url ); ?>">
						<?php printf( esc_html__( 'نمایش همه محصولات %s', 'alipour-store' ), esc_html( $category->name ) ); ?>
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
					</a>
				</h2>
				<?php if ( $brands ) : ?>
					<ul class="category-directory__brand-grid">
						<?php foreach ( $brands as $brand ) : ?>
							<?php
							$url = alipour_get_category_brand_filter_url( $category->term_id, $brand->term_id );
							if ( is_wp_error( $url ) ) {
								continue;
							}
							$thumbnail_id = absint( get_term_meta( $brand->term_id, 'thumbnail_id', true ) );
							?>
							<li>
								<a class="category-directory__brand-card" href="<?php echo esc_url( $url ); ?>">
									<?php if ( $thumbnail_id && wp_attachment_is_image( $thumbnail_id ) ) : ?>
										<?php echo wp_get_attachment_image( $thumbnail_id, 'woocommerce_thumbnail', false, array( 'class' => 'category-directory__brand-logo', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
									<?php endif; ?>
									<span class="category-directory__brand-name"><?php echo esc_html( $brand->name ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="category-directory__empty"><?php esc_html_e( 'برای این دسته برندی ثبت نشده است.', 'alipour-store' ); ?></p>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</section>
