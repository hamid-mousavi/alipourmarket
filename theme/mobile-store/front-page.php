<?php
/**
 * Front page template.
 *
 * @package Mobile_Store
 */
get_header();

$shop_url   = mobile_store_shop_url();
$categories = mobile_store_get_product_categories();
$popular    = mobile_store_get_home_products( 'popular' );
$newest     = mobile_store_get_home_products( 'newest' );

if ( empty( $categories ) ) {
	$categories = array(
		(object) array( 'name' => __( 'گوشی موبایل', 'mobile-store' ), 'url' => $shop_url ),
		(object) array( 'name' => __( 'لوازم جانبی', 'mobile-store' ), 'url' => $shop_url ),
		(object) array( 'name' => __( 'هدفون و هندزفری', 'mobile-store' ), 'url' => $shop_url ),
		(object) array( 'name' => __( 'ساعت هوشمند', 'mobile-store' ), 'url' => $shop_url ),
		(object) array( 'name' => __( 'تبلت', 'mobile-store' ), 'url' => $shop_url ),
		(object) array( 'name' => __( 'شارژر و کابل', 'mobile-store' ), 'url' => $shop_url ),
	);
}
?>
<main id="main-content" class="site-main site-main--home">
	<section class="home-hero">
		<div class="container home-hero__inner">
			<div class="home-hero__content">
				<p class="eyebrow"><span class="eyebrow__dot"></span><?php esc_html_e( 'موبایل و لوازم جانبی', 'mobile-store' ); ?></p>
				<h1><?php esc_html_e( 'انتخابی که با نیازت جور است.', 'mobile-store' ); ?></h1>
				<p class="home-hero__description"><?php esc_html_e( 'مدل‌ها را پیدا کن، مشخصات را کنار هم ببین و با خیال راحت انتخابت را انجام بده.', 'mobile-store' ); ?></p>
				<div class="home-hero__actions">
					<a class="button button--primary" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'دیدن همهٔ محصولات', 'mobile-store' ); ?><span aria-hidden="true">←</span></a>
					<a class="button button--quiet" href="#home-categories"><?php esc_html_e( 'مرور دسته‌بندی‌ها', 'mobile-store' ); ?></a>
				</div>
				<div class="home-hero__note">
					<span class="home-hero__note-icon" aria-hidden="true">↘</span>
					<span><?php esc_html_e( 'برای شروع، دستهٔ موردنظرت را انتخاب کن', 'mobile-store' ); ?></span>
				</div>
			</div>

			<div class="home-hero__visual" aria-hidden="true">
				<div class="hero-orbit hero-orbit--one"></div>
				<div class="hero-orbit hero-orbit--two"></div>
				<div class="hero-glow"></div>
				<div class="hero-phone">
					<div class="hero-phone__screen">
						<div class="hero-phone__camera"></div>
						<div class="hero-phone__screen-mark">M</div>
						<div class="hero-phone__screen-line hero-phone__screen-line--one"></div>
						<div class="hero-phone__screen-line hero-phone__screen-line--two"></div>
						<div class="hero-phone__screen-chip"></div>
					</div>
				</div>
				<div class="hero-float-card hero-float-card--top"><span>01</span><span><?php esc_html_e( 'موبایل', 'mobile-store' ); ?></span></div>
				<div class="hero-float-card hero-float-card--bottom"><span class="hero-float-card__spark" aria-hidden="true">✦</span><span><?php esc_html_e( 'انتخاب ساده‌تر', 'mobile-store' ); ?></span></div>
				<span class="hero-visual-caption"><?php esc_html_e( 'دنیای دیجیتال تو', 'mobile-store' ); ?></span>
			</div>
		</div>
	</section>

	<section class="quick-benefits" aria-label="<?php esc_attr_e( 'امکانات فروشگاه', 'mobile-store' ); ?>">
		<div class="container quick-benefits__grid">
			<div class="quick-benefit"><span class="quick-benefit__number">01</span><div><strong><?php esc_html_e( 'دسته‌بندی روشن', 'mobile-store' ); ?></strong><span><?php esc_html_e( 'راحت‌تر به گروه محصولت برس', 'mobile-store' ); ?></span></div></div>
			<div class="quick-benefit"><span class="quick-benefit__number">02</span><div><strong><?php esc_html_e( 'مشخصات کامل', 'mobile-store' ); ?></strong><span><?php esc_html_e( 'جزئیات را پیش از انتخاب ببین', 'mobile-store' ); ?></span></div></div>
			<div class="quick-benefit"><span class="quick-benefit__number">03</span><div><strong><?php esc_html_e( 'خرید ساده', 'mobile-store' ); ?></strong><span><?php esc_html_e( 'محصول را پیدا کن و سفارش بده', 'mobile-store' ); ?></span></div></div>
		</div>
	</section>

	<section class="home-section home-categories" id="home-categories">
		<div class="container">
			<div class="section-heading">
				<div>
					<p class="section-kicker"><?php esc_html_e( 'از اینجا شروع کن', 'mobile-store' ); ?></p>
					<h2><?php esc_html_e( 'دسته‌بندی‌های فروشگاه', 'mobile-store' ); ?></h2>
				</div>
				<a class="text-link" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'همهٔ محصولات', 'mobile-store' ); ?><span aria-hidden="true">←</span></a>
			</div>
			<div class="category-grid">
				<?php foreach ( $categories as $category ) : ?>
					<?php
					if ( isset( $category->term_id ) ) {
						$category_url = get_term_link( $category );
						$category_url = is_wp_error( $category_url ) ? $shop_url : $category_url;
						$category_name = $category->name;
					} else {
						$category_url  = $category->url;
						$category_name = $category->name;
					}
					?>
					<?php preg_match( '/^./u', $category_name, $initial ); ?>
					<a class="category-card" href="<?php echo esc_url( $category_url ); ?>">
						<span class="category-card__symbol" aria-hidden="true"><?php echo esc_html( isset( $initial[0] ) ? $initial[0] : '?' ); ?></span>
						<span class="category-card__name"><?php echo esc_html( $category_name ); ?></span>
						<span class="category-card__arrow" aria-hidden="true">↗</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php mobile_store_render_home_products( __( 'محبوب‌های فروشگاه', 'mobile-store' ), __( 'انتخاب‌های پرطرفدار', 'mobile-store' ), $popular, $shop_url, 'popular' ); ?>

	<section class="home-promo">
		<div class="container">
			<div class="home-promo__inner">
				<div class="home-promo__mark" aria-hidden="true">M</div>
				<div class="home-promo__copy">
					<p class="section-kicker"><?php esc_html_e( 'پیدا کردنش ساده است', 'mobile-store' ); ?></p>
					<h2><?php esc_html_e( 'محصول مناسب تو، فقط چند قدم فاصله دارد.', 'mobile-store' ); ?></h2>
				</div>
				<a class="button button--light" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'شروع گشت‌وگذار', 'mobile-store' ); ?><span aria-hidden="true">←</span></a>
			</div>
		</div>
	</section>

	<?php mobile_store_render_home_products( __( 'تازه‌رسیده‌ها', 'mobile-store' ), __( 'جدیدترین محصولات', 'mobile-store' ), $newest, $shop_url, 'newest' ); ?>

	<section class="home-bottom-note">
		<div class="container home-bottom-note__inner">
			<p><?php esc_html_e( 'هنوز دنبال مدل خاصی هستی؟', 'mobile-store' ); ?></p>
			<a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'همهٔ محصولات را ببین', 'mobile-store' ); ?><span aria-hidden="true">←</span></a>
		</div>
	</section>
</main>
<?php
get_footer();
