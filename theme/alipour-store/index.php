<?php
/** WordPress fallback template (page-specific templates follow in later phases).
 *
 * @package Alipour_Store
 */
get_header();
?>
<main id="main-content" class="container alipour-content">
	<?php if ( have_posts() ) : ?>
		<?php if ( ! is_singular() ) : ?>
			<h1 class="sr-only">
				<?php
				if ( is_search() ) {
					printf( esc_html__( 'نتایج جستجو برای: %s', 'alipour-store' ), esc_html( get_search_query() ) );
				} elseif ( is_archive() ) {
					echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
				} elseif ( is_front_page() ) {
					echo esc_html( get_bloginfo( 'name' ) );
				} else {
					esc_html_e( 'وبلاگ', 'alipour-store' );
				}
				?>
			</h1>
		<?php endif; ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class(); ?>>
				<?php if ( is_singular() ) : ?>
					<h1><?php the_title(); ?></h1>
					<?php the_content(); ?>
				<?php else : ?>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<h1><?php esc_html_e( 'موردی پیدا نشد', 'alipour-store' ); ?></h1>
		<?php get_search_form(); ?>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
