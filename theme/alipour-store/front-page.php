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
	// Some saved blocks may have no available data; detect that without inventing products.
	ob_start();
	$priority_assigned = false;
	$count             = count( $blocks );
	for ( $index = 0; $index < $count; ++$index ) {
		$block = $blocks[ $index ];
		if ( 'hero' === $block['type'] ) {
			$slides = array();
			while ( $index < $count && 'hero' === $blocks[ $index ]['type'] ) {
				$slide = $blocks[ $index ];
				if ( $slide['title'] || $slide['placeholder'] || ( $slide['image_id'] && wp_attachment_is_image( $slide['image_id'] ) ) ) {
					$slides[] = $slide;
				}
				++$index;
			}
			--$index;
			if ( $slides ) {
				get_template_part( 'template-parts/home/hero-group', null, array( 'slides' => $slides, 'priority' => ! $priority_assigned ) );
				if ( ( $slides[0]['image_id'] && wp_attachment_is_image( $slides[0]['image_id'] ) ) || $slides[0]['placeholder'] ) {
					$priority_assigned = true;
				}
			}
		} elseif ( 'categories' === $block['type'] ) {
			get_template_part( 'template-parts/home/categories', null, array( 'block' => $block ) );
		} elseif ( 'products' === $block['type'] ) {
			get_template_part( 'template-parts/home/products', null, array( 'block' => $block ) );
		} elseif ( 'slider' === $block['type'] ) {
			get_template_part( 'template-parts/home/slider', null, array( 'block' => $block, 'priority' => ! $priority_assigned ) );
			if ( $block['items'] && wp_attachment_is_image( $block['items'][0]['image_id'] ) ) {
				$priority_assigned = true;
			}
		} elseif ( 'banner_grid' === $block['type'] ) {
			get_template_part( 'template-parts/home/banner-grid', null, array( 'block' => $block ) );
		} elseif ( 'brands' === $block['type'] ) {
			get_template_part( 'template-parts/home/brands', null, array( 'block' => $block ) );
		} elseif ( 'trust' === $block['type'] ) {
			get_template_part( 'template-parts/home/trust', null, array( 'block' => $block ) );
		}
	}
	$home_content = ob_get_clean();
	if ( trim( $home_content ) !== '' ) {
		echo $home_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Parts escape their own output.
	} else {
		?>
		<section class="container home-empty" aria-label="<?php esc_attr_e( 'وضعیت صفحه اول', 'alipour-store' ); ?>">
			<h2 class="section-title"><?php esc_html_e( 'صفحه اول در حال آماده‌سازی است.', 'alipour-store' ); ?></h2>
		</section>
		<?php
	}
	?>
</main>
<?php get_footer(); ?>
