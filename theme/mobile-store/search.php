<?php
/**
 * Search results template.
 *
 * @package Mobile_Store
 */
get_header();
?>
	<div class="container">
		<h1><?php printf( esc_html__( 'نتایج جست‌وجو برای: %s', 'mobile-store' ), '<span>' . esc_html( get_search_query() ) . '</span>' ); ?></h1>
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<?php
				// Product results render as shop cards; other content keeps the entry card.
				$mobile_store_result_product = function_exists( 'wc_get_product' ) ? wc_get_product( get_the_ID() ) : null;
				if ( $mobile_store_result_product instanceof WC_Product ) {
					get_template_part( 'template-parts/product-card', null, array( 'product' => $mobile_store_result_product ) );
				} else {
					?>
					<article <?php post_class( 'entry-card' ); ?>>
						<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="entry-summary"><?php the_excerpt(); ?></div>
					</article>
					<?php
				}
				?>
			<?php endwhile; ?>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<section class="content-card">
				<p><?php esc_html_e( 'نتیجه‌ای پیدا نشد. عبارت دیگری را جست‌وجو کنید.', 'mobile-store' ); ?></p>
				<?php mobile_store_header_search(); ?>
			</section>
		<?php endif; ?>
	</div>
<?php
get_footer();
