<?php
/**
 * Single post template.
 *
 * @package Mobile_Store
 */
get_header();
?>
	<div class="container">
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class( 'entry-card entry-card--single' ); ?>>
				<h1 class="entry-title"><?php the_title(); ?></h1>
				<p class="entry-meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
				<div class="entry-content"><?php the_content(); wp_link_pages(); ?></div>
			</article>
			<nav class="post-nav" aria-label="<?php esc_attr_e( 'پیمایش نوشته‌ها', 'mobile-store' ); ?>">
				<span class="post-nav__prev"><?php previous_post_link( '%link', '« %title' ); ?></span>
				<span class="post-nav__next"><?php next_post_link( '%link', '%title »' ); ?></span>
			</nav>
			<?php
			$mobile_store_related = new WP_Query(
				array(
					'post_type'           => 'post',
					'posts_per_page'      => 3,
					'post__not_in'        => array( get_the_ID() ),
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'orderby'             => 'rand',
					'category__in'        => wp_get_post_categories( get_the_ID() ),
				)
			);
			if ( $mobile_store_related->have_posts() ) :
				?>
				<section class="home-section" aria-label="<?php esc_attr_e( 'مطالب مرتبط', 'mobile-store' ); ?>">
					<h2 class="section-heading"><?php esc_html_e( 'مطالب مرتبط', 'mobile-store' ); ?></h2>
					<div class="post-grid">
						<?php
						while ( $mobile_store_related->have_posts() ) :
							$mobile_store_related->the_post();
							?>
							<article <?php post_class( 'entry-card' ); ?>>
								<h3 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								<div class="entry-summary"><?php the_excerpt(); ?></div>
							</article>
						<?php endwhile; wp_reset_postdata(); ?>
					</div>
				</section>
			<?php endif; ?>
		<?php endwhile; ?>
	</div>
<?php
get_footer();
