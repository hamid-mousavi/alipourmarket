<?php
/**
 * The footer template.
 *
 * @package Mobile_Store
 */
?>
	<footer class="site-footer">
		<div class="container site-footer__inner">
		<p><?php echo esc_html( get_bloginfo( 'name' ) ); ?> · <?php echo esc_html( wp_date( 'Y' ) ); ?></p>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer',
				'container'      => 'nav',
				'container_aria_label' => __( 'پیوندهای پایین صفحه', 'mobile-store' ),
				'fallback_cb'    => false,
			) );
			?>
		</div>
	</footer>
</div><!-- .site -->
<?php wp_footer(); ?>
</body>
</html>
