<?php
/**
 * Main posts index template.
 *
 * @package Mobile_Store
 */
get_header();
?>
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<?php if ( is_archive() ) : ?>
				<h1 class="entry-title"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
			<?php elseif ( is_home() ) : ?>
				<h1 class="entry-title"><?php echo esc_html( get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'بلاگ', 'mobile-store' ) ); ?></h1>
			<?php endif; ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'entry-card' ); ?>>
					<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="entry-meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
					<div class="entry-summary"><?php the_excerpt(); ?></div>
				</article>
			<?php endwhile; ?>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<section class="content-card">
				<h1><?php esc_html_e( 'محتوایی پیدا نشد', 'mobile-store' ); ?></h1>
				<p><?php esc_html_e( 'هنوز محتوایی برای نمایش وجود ندارد.', 'mobile-store' ); ?></p>
			</section>
		<?php endif; ?>
	</div>
<?php
get_footer();
