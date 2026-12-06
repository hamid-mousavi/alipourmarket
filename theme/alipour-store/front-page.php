<?php
/** Home page built from admin-managed blocks.
 *
 * @package Alipour_Store
 */
get_header();
$blocks = alipour_get_home_blocks();
?>
<main id="main-content">
	<h1 class="sr-only"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
	<?php
	$priority_assigned = false;
	$count             = count( $blocks );
	for ( $index = 0; $index < $count; ++$index ) {
		$block = $blocks[ $index ];
		if ( 'hero' === $block['type'] ) {
			$slides = array();
			while ( $index < $count && 'hero' === $blocks[ $index ]['type'] ) {
				$slide = $blocks[ $index ];
				if ( $slide['title'] || ( $slide['image_id'] && wp_attachment_is_image( $slide['image_id'] ) ) ) {
					$slides[] = $slide;
				}
				++$index;
			}
			--$index;
			if ( $slides ) {
				get_template_part( 'template-parts/home/hero-group', null, array( 'slides' => $slides, 'priority' => ! $priority_assigned ) );
				if ( $slides[0]['image_id'] && wp_attachment_is_image( $slides[0]['image_id'] ) ) {
					$priority_assigned = true;
				}
			}
		} elseif ( 'categories' === $block['type'] ) {
			get_template_part( 'template-parts/home/categories', null, array( 'block' => $block ) );
		} elseif ( 'products' === $block['type'] ) {
			get_template_part( 'template-parts/home/products', null, array( 'block' => $block ) );
		}
	}
	?>
</main>
<?php get_footer(); ?>
