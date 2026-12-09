# فاز ۴ — سئو و دادهٔ ساختاریافته

## وضعیت و ایمنی

تغییرات این فاز در `theme/alipour-store/inc/seo.php` و بارگذاری آن در `functions.php` است. نتایج زیر **آزمون‌های محلی و محدود** هستند، نه پذیرش نهایی سئو یا تأیید Rich Results. فاز ۳ نیز طبق `../phase-3-acceptance.md` هنوز پذیرفته نشده و جای کوپن بلوکی تغییر نکرده است.

**`fixture/seo-fixture.php` فقط برای دیتابیس یک‌بارمصرف است؛ هرگز آن را روی سایت واقعی، staging حاوی داده واقعی یا نصب قابل دسترسی عمومی قرار ندهید.** این MU plugin صفحه، محصول، نظر، تنظیمات و یک سفارش آزمایشی می‌سازد، برخی تنظیمات سئو را با پارامتر درخواست تغییر می‌دهد و درخواست‌های HTTP خارجی را مسدود می‌کند. سفارش تست ایمیل پس از تولید HTML حذف می‌شود و ایمیل یا پرداخت واقعی انجام نمی‌شود. فایل PNG صرفاً تصویر ساختگی تست است. اجراکننده علاوه بر preflight، فقط originهای loopback را می‌پذیرد؛ این کنترل جایگزین ایزوله‌سازی محیط نیست.

## سیاست خروجی و مالکیت

- `title-tag` و `wp_head()` موجود قالب حفظ شده‌اند. عنوان، meta description، Open Graph، canonical و schema از هسته، ووکامرس یا **یک** افزونهٔ سئو می‌آیند؛ قالب description یا OG ساختگی اضافه نمی‌کند. بدون افزونهٔ سئو، وجود description/OG تضمین نمی‌شود. Yoast و Rank Math هم‌زمان یا افزونه‌های سئوی دیگر آزموده نشده‌اند.
- جستجو، سبد، تسویه، حساب و endpointهای آنها `noindex` می‌گیرند. روی آرشیو محصول/دسته/برند، فقط `orderby`، `min_price`، `max_price`، `rating_filter` و کلیدهای شروع‌شونده با `filter_` و `query_type_` باعث `noindex` می‌شوند. صفحه‌بندی عادی و کلیدهای ناشناخته به‌تنهایی noindex نمی‌شوند. `nofollow` موجود حفظ می‌شود؛ `noindex` حفاظت از دسترسی یا جایگزین کنترل کش/احراز هویت نیست.
- در نبود مالک سئوی دیگر، fallback canonical آرشیو، صفحه و کوئری‌های ناشناخته را نگه می‌دارد و کلیدهای شناخته‌شدهٔ ردیابی و عملیات موقتی سبد را حذف می‌کند. چون کلید ناشناخته می‌تواند در canonical چاپ شود، هیچ رمز، توکن یا دادهٔ شخصی نباید در query URL قرار گیرد و کلیدهای واقعی سایت باید بازبینی شوند. هسته در برخی صفحات noindex همچنان canonical چاپ می‌کند، در حالی که Yoast و Rank در نمونه‌های آزموده آن را حذف کردند.
- یک ناسازگاری مشخص Yoast 28.7 با ووکامرس در آزمایش دیده شد: canonical صریح ویرایشگر برای صفحهٔ فروشگاه به permalink پیش‌فرض فروشگاه تبدیل می‌شد. سازگاری قالب فقط اگر مدل Yoast متعلق به همان صفحه و canonical صریح آن موجود باشد **و** خروجی هنوز دقیقاً پیش‌فرض Yoast باشد، همان مقدار ویرایشگر را بازمی‌گرداند. خروجی سفارشی/خاموش‌شدهٔ فیلتر قبلی و تصمیم noindex افزونه حفظ می‌شود؛ override ویرایشگر در صفحهٔ اول و دوم و این دو حالت آزمایش شدند. Rank در همین نمونه خودش override فروشگاه را حفظ کرد. رفتار نسخه‌ها و افزونه‌های دیگر باید دوباره بررسی شود.
- در نصب آزمایشی **هر دو افزونه** `custom_language=fa` ساختگی را از canonical فروشگاه و صفحهٔ دوم حذف کردند؛ در حالت هسته همین پارامتر حفظ شد. نمی‌توان هر پارامتر ناشناخته را معنی‌دار یا بی‌اهمیت دانست. اگر زبان، ارز، فروشنده یا پارامتر واقعی دیگری بر محتوا اثر دارد، پیش از انتشار policy و canonical واقعی آن را در افزونهٔ انتخابی بررسی و با حفظ overrideهای مدیر اصلاح کنید. این مورد هنوز تضمین نشده است.
- URL صفحه‌های تنظیم‌شدهٔ cart/checkout/myaccount، با IDهای فعلی ووکامرس، از sitemap هسته و از sitemapهای Yoast/Rank به کمک فیلترهای آنها حذف می‌شوند؛ exclusions قبلی حفظ می‌شوند. سایر sitemapها و صفحه‌های سفارشی افزونه‌ها به‌طور خودکار پوشش داده نمی‌شوند. تنظیم نادرست یک صفحهٔ مشترک برای فروشگاه/خانه و سبد ممکن است آن صفحه را هم حذف کند. کش sitemap افزونه و هر کش خارجی را پس از انتشار یا تغییر این IDها پاک و خروجی واقعی را بررسی کنید؛ آزمایش حاضر کش sitemap را غیرفعال کرده بود.
- در نمونهٔ هر دو افزونه، URL فروشگاه هم در sitemap صفحه و هم در sitemap محصول ظاهر شد. این یک URL تکراری در دو فایل sitemap است، نه دو canonical در یک صفحه. قالب آن را کورکورانه حذف نکرده تا در پیکربندی‌ای که یکی از sitemapها غیرفعال است، فروشگاه از هر دو حذف نشود؛ تنظیمات و sitemap واقعی باید بررسی شوند. در Yoast، provider خود افزونه لینک آرشیو محصول را به ابتدای sitemap محصول اضافه می‌کند و صفحهٔ فروشگاه نیز به‌عنوان صفحه فهرست می‌شود.
- وقتی graph مشاهده‌شدهٔ Yoast یا Rank شامل `BreadcrumbList` یا `WebSite` باشد، فقط نوع هم‌پوشان از خروجی footer ووکامرس حذف می‌شود؛ schema به‌طور سراسری غیرفعال نمی‌شود. Rank در نسخهٔ آزمایش‌شده برای Product کل خروجی footer ووکامرس را حذف می‌کند؛ اگر graph آن Product ولی breadcrumb نداشته باشد و ووکامرس دقیقاً یک breadcrumb واقعی ساخته باشد، قالب فقط همان breadcrumb را بازمی‌گرداند، نه Product/Review/Order. اگر هیچ breadcrumb ووکامرس تولید نشود یا فیلتر نوع schema ووکامرس آن را حذف کند، چیزی ساخته نمی‌شود. برای این تصمیم همان فیلتر با نوع‌های پیش‌فرض صفحهٔ محصول نسخهٔ آزموده اجرا می‌شود؛ بعد از ارتقای WC/Rank بازآزمایی لازم است. ایمیل سفارش در آزمون مستقل حفظ شد.
- این fallback حتی با خاموش‌بودن breadcrumb خود Rank ممکن است breadcrumb واقعی ووکامرس را منتشر کند. اگر تصمیم سایت حذف عمدی آن است، توسعه‌دهنده می‌تواند پس از بارگذاری توابع قالب `remove_action( 'wp_footer', 'alipour_seo_rank_product_breadcrumb_fallback', 11 )` را اجرا و خروجی را دوباره آزمایش کند. نسخه‌ها، تنظیمات یا افزونه‌های ثالث می‌توانند رفتار hookها را تغییر دهند.

## محیط و نتایج

WordPress 7.1.5، PHP 8.2.36 در WASM، SQLite، WooCommerce 11.3.1 از ZIP موجود مخزن، Playground CLI package 3.1.67 و Node 22.22.3. بسته هشدار نیازمندی Node >=24.18 و npm >=11.16 می‌دهد؛ اجراهای ثبت‌شده با Node 22 و npm 10 انجام شدند، و برای بازتولید محیط سازگارتر نسخه‌های اعلام‌شدهٔ بسته پیشنهاد می‌شوند. از منابع زیر فقط در محیط موقت استفاده شد و افزونه‌های سئو در قالب توزیع نشده‌اند:

- Yoast SEO رایگان 28.7 از آینهٔ `WordpressPluginDirectory/wordpress-seo`، commit `3d8f17d85e32e721f1116863d520d8a5cdc09079`.
- Rank Math رایگان 1.0.280 از آینهٔ `WordpressPluginDirectory/seo-by-rank-math`، commit `42c65fa37dd4a869c30099a1ab4dbaa833b28543`؛ انتخاب setup آفلاین/بدون حساب فقط با fixture اعمال شد. محتوای دو درخت افزونهٔ تست‌شده با آرشیوهای commitهای فوق مقایسه و یکسان بود.
- ZIP کاربر `woocommerce.11.3.1.zip` تغییر نکرد؛ SHA-256: `1502600c738840f7f9ebfa2f11e1aaff087221a5fc5a2006c51be2d874ae2a09`.

| حالت | نتیجهٔ کنترل‌های HTTP و JSON-LD | فایل |
|---|---|---|
| WordPress + WooCommerce، بدون افزونهٔ سئو | ۵۴ PASS | `results/baseline.txt` |
| همان + Yoast | ۶۱ PASS و ۳ WARN: دو پارامتر ناشناخته و تکرار URL فروشگاه در دو sitemap | `results/yoast.txt` |
| همان + Rank Math | ۶۴ PASS و ۳ WARN: دو پارامتر ناشناخته و تکرار URL فروشگاه در دو sitemap | `results/rank.txt` |
| دیتابیس نمونه پس از غیرفعال‌کردن WooCommerce و هر دو افزونهٔ سئو | ۶ PASS | `results/wp-only.txt` |

تعدادها شمار خطوط PASS/WARN گزارش‌اند، نه شمار صفحات یا گواهی جامع. preflight نسخه و فعال‌بودن ترکیب درست را بررسی می‌کند. در بازبینی فاز ۵ معلوم شد در یک نصب تازه، پس از تغییر slug فروشگاه توسط fixture ممکن است rewrite قدیمی مانده و پاسخ ۲۰۰ یک برگهٔ خالی به‌اشتباه به‌جای آرشیو بررسی شده باشد؛ بنابراین قبلاً صرف عبور تست، وجود محصولات آرشیو را ثابت نمی‌کرد. اکنون fixture صرفاً در دیتابیس دورریختنی rewrite کهنه را در `wp_loaded` ترمیم می‌کند، blueprint پایه حالت coming-soon را خاموش می‌کند و تست حداقل ۲۴ کارت واقعی در صفحهٔ اول و یک کارت در صفحهٔ دوم فروشگاه را الزام می‌کند. نتایج بالا با همین کنترل‌ها در نصب تازه، روی قالب پس از تغییرات فاز ۵، مجدداً اجرا شدند؛ حالت بدون ووکامرس از همان دیتابیسِ ازپیش‌ساخته استفاده می‌کند، نه از دیتابیس خالی. بررسی syntax فایل JavaScript و lint فایل‌های PHP تغییرکرده با PHP 8.2 WASM موفق بود؛ WPCS و بازبینی امنیتی جامع انجام نشده‌اند.

پوشش شامل robots و canonical خانه، صفحه، جستجو، آرشیو وبلاگ، فروشگاه، دسته و برند صفحهٔ اول/دوم، فیلتر/مرتب‌سازی، سایت خصوصی، cart/checkout/account و endpointها؛ override صریح canonical فروشگاه و صفحهٔ دیگر و نیز عنوان، description و OG تنظیم‌شده توسط ویرایشگر در افزونه‌ها؛ عدم تکرار انواع بررسی‌شده؛ sitemap صفحات/محصولات، حفظ exclusion قبلی و allowlist هسته؛ Product، تصویر قابل دریافت، قیمت/ارز/موجودی واقعی fixture، محصول متغیر و واریانت انتخاب‌شده/نامعتبر؛ یک نظر تأییدشدهٔ ۴ از ۵؛ محصول بی‌قیمت؛ breadcrumb با حالت‌های روشن/خاموش افزونه و WC؛ WebSite هم‌پوشان؛ و schema ایمیل سفارش است. WooCommerce در محصول بی‌قیمت و بدون نظر Product schema را اصلاً تولید نمی‌کند؛ آزمون به‌جای ساخت offer این رفتار را می‌پذیرد. Yoast در سه صفحهٔ نمونهٔ فاقد description سفارشی نیز description پیش‌فرض چاپ نکرد؛ آزمون فقط حداکثر یکی‌بودن یا حفظ مقدار صریح را کنترل می‌کند. خروجی meta/JSON-LD، نه نمایش در موتور جستجو، بررسی شده است.

### فرض‌های خود افزونه‌ها دربارهٔ offer

قالب price، rating، condition یا تاریخ اعتبار ایجاد نمی‌کند؛ اما این به معنای واقعی‌بودن همهٔ مقادیر صادرشده توسط مالک schema نیست. در محصول نمونه بدون تاریخ پایان فروش، WooCommerce `priceValidUntil` و `priceSpecification.validThrough` را تا پایان سال بعد فرض کرد؛ Rank نیز `priceValidUntil` پیش‌فرض و برای محصول ساده `itemCondition: NewCondition` صادر کرد. در اجرای نمونه مقدار تاریخ `2027-12-31` بود و از ورودی فروشنده نیامده بود. برای کالای دست‌دوم یا قیمتی که آن مدت معتبر نیست این پیش‌فرض می‌تواند نادرست باشد. پیش از انتشار، condition، اعتبار قیمت، ارز، مالیات و قیمت واریانت را با دادهٔ واقعی بررسی و در افزونهٔ مربوط یا با راهکار تأییدشده اصلاح کنید؛ قالب عمداً overrideهای مالک schema را کورکورانه حذف نکرده است.

در log نصب تازه یک notice دربارهٔ بارگذاری زودهنگام ترجمهٔ دامنهٔ WooCommerce دیده شد؛ منشأ آن در این محیط روشن نشد. خطای PHP آشکار در پاسخ‌های گذرانده‌شده مشاهده نشد، ولی بررسی log و محیط واقعی همچنان لازم است.

## بازتولید در نصب کاملاً دورریختنی

نمونهٔ زیر به `curl`، `unzip` و Node سازگار نیاز دارد و همهٔ وابستگی‌ها و دیتابیس را **خارج از مخزن** در یک پوشهٔ موقت می‌گذارد. در ریشهٔ همین مخزن اجرا کنید؛ هیچ پایگاه داده یا اعتبارنامهٔ واقعی استفاده نکنید. پورت و دسترسی شبکه را فقط به ماشین آزمایش محدود کنید؛ Playground ممکن است روی همهٔ interfaceها گوش دهد.

```bash
export REPO="$(pwd -P)"
export QA="$(mktemp -d /tmp/alipour-seo-qa.XXXXXX)"
export YOAST_COMMIT=3d8f17d85e32e721f1116863d520d8a5cdc09079
export RANK_COMMIT=42c65fa37dd4a869c30099a1ab4dbaa833b28543
mkdir -p "$QA/cli" "$QA/plugins" "$QA/plugin-sources"
npm install --prefix "$QA/cli" --no-save @wp-playground/cli@3.1.67
curl -fsSL 'https://codeload.github.com/WordPress/WordPress/zip/refs/tags/7.1.5' -o "$QA/wp.zip"
curl -fsSL "https://codeload.github.com/WordpressPluginDirectory/wordpress-seo/zip/$YOAST_COMMIT" -o "$QA/yoast.zip"
curl -fsSL "https://codeload.github.com/WordpressPluginDirectory/seo-by-rank-math/zip/$RANK_COMMIT" -o "$QA/rank.zip"
unzip -q "$QA/wp.zip" -d "$QA"
unzip -q "$REPO/woocommerce.11.3.1.zip" -d "$QA/plugins"
unzip -q "$QA/yoast.zip" -d "$QA/plugin-sources"
unzip -q "$QA/rank.zip" -d "$QA/plugin-sources"
cp "$QA/WordPress-7.1.5/wp-config-sample.php" "$QA/WordPress-7.1.5/wp-config.php"
mkdir -p "$QA/WordPress-7.1.5/wp-content/mu-plugins"
cp "$REPO/qa/phase-4-seo/fixture/seo-fixture.php" \
   "$REPO/qa/phase-4-seo/fixture/product-fixture.png" \
   "$QA/WordPress-7.1.5/wp-content/mu-plugins/"

run_seo() {
  MODE="$1"
  NODE_USE_SYSTEM_CA=1 "$QA/cli/node_modules/.bin/wp-playground-cli" server \
    --port=9400 --php=8.2 --wp=7.1.5 --define-bool ALIPOUR_SEO_QA true \
    --wordpress-install-mode=install-from-existing-files \
    --mount-before-install="$QA/WordPress-7.1.5:/wordpress" \
    --mount="$REPO/theme/alipour-store:/wordpress/wp-content/themes/alipour-store" \
    --mount="$QA/plugins/woocommerce:/wordpress/wp-content/plugins/woocommerce" \
    --mount="$QA/plugin-sources/wordpress-seo-$YOAST_COMMIT/wordpress-seo:/wordpress/wp-content/plugins/wordpress-seo" \
    --mount="$QA/plugin-sources/seo-by-rank-math-$RANK_COMMIT/seo-by-rank-math:/wordpress/wp-content/plugins/seo-by-rank-math" \
    --blueprint="$REPO/qa/phase-4-seo/blueprints/$MODE.json"
}
run_seo baseline
```

پس از پیام آماده‌شدن سرور، در ترمینال دوم از ریشهٔ مخزن اجرا کنید. اولین درخواست بعد از راه‌اندازی ممکن است یک 302 موقت بدهد؛ preflight باید در نهایت JSON با `fixture: true` و نسخه‌های مورد انتظار برگرداند.

```bash
curl -fsSL --max-time 120 'http://127.0.0.1:9400/?qa_seo_status=1'
node qa/phase-4-seo/robots-check.cjs baseline
```

سرور ترمینال اول را متوقف کنید و همان تابع را به‌ترتیب با `run_seo yoast`، `run_seo rank` و `run_seo wp-only` اجرا کنید. برای هرکدام دستور Node را با همان نام حالت تکرار کنید. ابتدا حتماً baseline را اجرا کنید تا داده‌ها ایجاد شوند؛ blueprintها افزونه‌ها را در **همان نصب موقت** جابه‌جا می‌کنند. پس از پایان سرور و پوشهٔ موقت را حذف کنید. مسیرها و دادهٔ موقت را به Git اضافه نکنید.

## موارد باز پیش از پذیرش/انتشار

- Google Rich Results Test و Schema Markup Validator اجرا نشده‌اند. آزمون Node یک بررسی محدود JSON و چند property است، validator کامل JSON-LD/XML، بررسی microdata یا تضمین واجدشرایط‌بودن برای Google نیست. روی staging ایمن با داده و URL قابل‌دسترسی، محصول ساده، ناموجود، متغیر، نظر و breadcrumb را در ابزارهای رسمی بررسی کنید.
- چندزبانه/چندارزی، subdirectory، queryهای واقعی افزونه‌های فیلتر، تنظیمات و overrideهای پیچیده، قیمت شخصی‌شده، مالیات، پشتیبانی واقعی ارز، سایر افزونه‌های schema/cache، Yoast/Rank Pro، هم‌زمانی دو SEO plugin و PHP/MySQL هاست واقعی آزموده نشده‌اند. پس از هر ارتقای WP/WC/SEO همهٔ موارد را دوباره بررسی کنید.
- محتوا، عنوان‌ها، description، OG، تصویر، قیمت، ارز، وضعیت کالا، زمان اعتبار و نظرات واقعی را مدیر سایت باید بررسی کند؛ هیچ دادهٔ fixture برای انتشار نیست. تنظیم sitemap و cache و عدم وجود نسخهٔ کش‌شدهٔ قدیمی در سایت واقعی لازم است.
- پذیرش بصری فاز ۳، sandbox/پرداخت واقعی، ACF Pro و Lighthouse روی زیرساخت واقعی و سایر موارد گزارش‌های قبلی هنوز بازند؛ سنجش آزمایشگاهی محدود فاز ۵ در `../../PERFORMANCE.md` آمده و به معنی استقرار یا پذیرش نهایی نیست.
