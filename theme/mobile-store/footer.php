<?php
/**
 * The footer template: links, trust placeholder, socials, copyright, bottom nav.
 *
 * @package Mobile_Store
 */
?>
</main>

<footer class="ms-footer">
	<div class="container ms-footer__top">
		<nav aria-label="<?php esc_attr_e( 'پیوندهای پایین صفحه', 'mobile-store' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer',
				'container'      => false,
				'menu_class'     => 'ms-footer__menu',
				'depth'          => 1,
				'fallback_cb'    => 'mobile_store_footer_menu_fallback',
				'walker'         => new Mobile_Store_Nav_Walker(),
			) );
			?>
		</nav>

		<div class="ms-footer__brand">
			<?php if ( has_custom_logo() ) : ?>
				<?php the_custom_logo(); ?>
			<?php else : ?>
				<span class="ms-brand__name"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
			<div class="ms-footer__badge">
				<?php esc_html_e( 'نماد اعتماد الکترونیکی (جایگاه تصویر)', 'mobile-store' ); ?>
			</div>
		</div>
	</div>

	<div class="ms-footer__bottom">
		<div class="container ms-footer__bottom-inner">
			<p class="ms-footer__copy">
				<?php
				$copyright = get_theme_mod( 'mobile_store_copyright', '' );
				if ( $copyright ) {
					echo esc_html( $copyright );
				} else {
					printf(
						/* translators: %s: site title. */
						esc_html__( 'تمامی حقوق برای %s محفوظ است.', 'mobile-store' ),
						esc_html( get_bloginfo( 'name' ) )
					);
				}
				?>
			</p>

			<?php $socials = mobile_store_social_links(); ?>
			<?php if ( $socials ) : ?>
				<ul class="ms-footer__social">
					<?php foreach ( $socials as $social ) : ?>
						<li>
							<a href="<?php echo esc_url( $social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $social['label'] ); ?>">
								<?php echo wp_kses( mobile_store_icon( $social['icon'], 18 ), mobile_store_icon_allowed_html() ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php $phone = get_theme_mod( 'mobile_store_phone', '' ); ?>
			<?php if ( $phone ) : ?>
				<a class="ms-footer__phone" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>">
					<?php echo wp_kses( mobile_store_icon( 'phonecall', 18 ), mobile_store_icon_allowed_html() ); ?>
					<span class="ms-num"><?php echo esc_html( mobile_store_fa_number( $phone ) ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php mobile_store_render_bottom_nav(); ?>

<?php wp_footer(); ?>
</body>
</html>
