# فاز ۵ — گزارش کارایی و بازتولید

## نتیجه و وضعیت

سه تغییر محدود برای تصویر hero، CSS آرشیو و نمایش زودتر گالری تک‌تصویری محصول انجام شد. در آزمایش محلی، میانهٔ LCP محصول از **۶٫۲۹۰ به ۴٫۸۰۱ ثانیه** رسید و انتقال غیرفشردهٔ صفحهٔ فروشگاه حدود ۱۴٫۲ کیلوبایت کمتر شد؛ LCP و TBT خانه در همین نمونه افزایش یافتند و بهبود قطعی سرعت خانه یا فروشگاه از این سه اجرا نتیجه نمی‌شود. امتیازهای موبایل پس از تغییر همچنان **۶۲، ۶۷ و ۶۹** هستند، نه هدف بالای ۹۰. هر سه LCP آزمایشگاهی نیز بالای هدف ۲٫۵ ثانیه‌اند. این اعداد، اندازه‌گیری Playground محلی‌اند، نه PageSpeed یا نتیجهٔ زیرساخت تولید.

دادهٔ میدانی کاربران واقعی **موجود نیست**: LCP/CLS/INP در صدک ۷۵ و شرایط شبکهٔ واقعی ایران اندازه‌گیری نشده‌اند. CLS هر سه نمونه در آزمایش کمتر از ۰٫۱ است، ولی این موفقیت میدانی را ثابت نمی‌کند؛ TBT نیز جایگزین INP نیست. اجرای Lighthouse، تحویل فشرده، کش، PHP/MySQL، افزونه‌ها و محتوای واقعی روی staging/تولید هنوز باید بررسی شوند. فازهای ۳ و ۴ همچنان پذیرفته‌شده نیستند و هیچ پرداخت واقعی در این فاز انجام نشد.

## تغییرات و ملاحظات سازگاری

- `template-parts/home/hero.php`: مقدار `sizes` با عرض واقعی تصویر و نقطه‌های شکست هماهنگ شد؛ تصویر اول همچنان eager با `fetchpriority=high` و تصویر دوم مخفی/lazy است. در آزمایش ۶۰۰ و ۷۶۷ پیکسل با DPR 2، نسخهٔ ۷۶۸×۴۳۲ به‌جای اصل ۱۳۴٬۰۶۵ بایتی انتخاب شد. فیلتر `alipour_hero_image_sizes` برای تغییر layout تصویر موجود است؛ اگر child theme عرض hero را عوض کند باید این مقدار را نیز متناسب کند. آزمون واقعی انتخاب `srcset` در ۳۲۰/۱x، ۶۰۰/۲x، ۷۶۷/۲x، ۷۶۸/۱x و ۱۳۶۶/۲x انجام شد.
- `inc/assets.php`: آرشیو و جستجوی محصول به‌جای فایل کامل، فقط CSS مشترک کاتالوگ را دریافت می‌کنند. شناسهٔ `alipour-woo-products` حفظ شده است تا inline style و وابستگی‌های موجود نشکنند. صفحهٔ محصول همچنان فایل کامل را می‌گیرد؛ override فایل کامل در child theme نیز مقدم است. برای بازگشت به فایل کامل، توسعه‌دهنده می‌تواند فیلتر `alipour_use_catalog_stylesheet` را `false` کند. `woo-products.css` منبع اصلی است؛ پس از ویرایش آن `node qa/phase-5-performance/build-catalog-css.cjs` را اجرا و `woo-catalog.css` تولیدشده را همراه منبع نگهداری کنید. `--check` کهنگی خروجی را تشخیص می‌دهد. تغییر ساختار منبع یا استایل افزونه‌ها نیازمند بررسی دوبارهٔ آرشیو است.
- `inc/woocommerce.php`: یک اسکریپت کوچک فقط گالری استاندارد ووکامرس با یک تصویر واقعی را پیش از پایان بارگذاری JS گالری آشکار می‌کند. placeholder، گالری چندتصویری، قالب‌های overrideشده و چند hook سفارشی‌سازی‌شده، زمان‌بندی عادی ووکامرس را حفظ می‌کنند؛ ووکامرس همچنان مالک gallery/FlexSlider است. فیلتر `alipour_early_single_gallery_image` با مقدار `false` این بهینه‌سازی را خاموش می‌کند. تغییرات خاص گالری، ویدئو، zoom/lightbox، سیاست CSP و افزونه‌های واقعی باید جداگانه آزموده شوند؛ در CSP که inline script را مسدود کند، آشکارسازی زودهنگام اجرا نمی‌شود.
- عمداً jQuery یا فایل‌های عمومی WooCommerce به‌صورت سراسری حذف نشدند: در نسخهٔ آزموده، WooCommerce اسکریپت عمومی خود و در صورت فعال‌بودن AJAX add-to-cart، `wc-add-to-cart` وابسته به jQuery و blockUI را بارگذاری می‌کند. حذف کورکورانه می‌تواند خرید یا افزونه‌ها را بشکند. در نتیجه هدف «بدون jQuery در صفحهٔ اول» در این پیکربندی **محقق نشده است**.

## روش و داده

- قبل: قالب commit `f4def418a8f1add6a9121e0bdad86401951f374f`، پیش از تغییرات فاز ۵؛ بعد: همین درخت کاری با تغییرات فاز ۵. هر دو روی یک دیتابیس و دارایی‌های fixture یکسان، فقط با تعویض mount قالب، اندازه‌گیری شدند.
- WordPress 7.1.5، PHP 8.2.36 در WASM، SQLite، WooCommerce 11.3.1 از ZIP کاربر؛ افزونهٔ سئو در سنجش Lighthouse فعال نبود. SHA-256 فایل `woocommerce.11.3.1.zip`: `1502600c738840f7f9ebfa2f11e1aaff087221a5fc5a2006c51be2d874ae2a09`.
- Playground CLI 3.1.67 با سه worker، Linux x86-64، Node 22.22.3، npm 10.9.8، Lighthouse 12.8.2، Playwright Core 1.50.0 و Chromium 133.0.6943.0 (`@sparticuz/chromium` 133.0.0). بستهٔ Playground برای Node >=24.18 و npm >=11.16 هشدار می‌دهد؛ اجراهای ثبت‌شده با نسخه‌های ذکرشده انجام شدند. سه worker کمتر از شش worker توصیه‌شده‌اند و خطر بن‌بست دارند؛ اجراها متوالی بودند.
- داده‌ها ساختگی‌اند: ۳۲ محصول منتشرشده، دو بنر، دو ریل هشت‌محصولی، ۲۴ کارت در صفحهٔ اول فروشگاه و هشت محصول مرتبط با ترتیب ثابت. قیمت عادی/فروش محصول نمونه ۱۰۰۱/۹۰۱ است. تصویرهای responsive در fixture آماده شده‌اند تا محیط فاقد افزونهٔ تصویر، `srcset` واقعی داشته باشد. عنوان، H1، canonical، robots، ریل‌ها، کارت‌ها، قیمت، SKU، فرم و محصولات مرتبط بین قبل/بعد کنترل شدند. به‌دلیل داده و محیط مصنوعی، نتایج قابل تعمیم به فروشگاه واقعی نیستند.
- Lighthouse فقط دستهٔ performance را سه بار **پیاپی** برای هر URL و هر نسخه اجرا کرد: خانه `/`، فروشگاه `/seo-qa-shop/` و محصول `/product/seo-qa-product-01/`. viewport موبایل ۴۱۲×۸۲۳، DPR 1.75، DevTools throttling با RTT 150 ms، سرعت 1638.4 Kbps و CPU slowdown 4× بود. مرورگر هر اجرا تازه و storage reset پیش‌فرض Lighthouse فعال بود؛ پیش از هر اجرا همان URL برای گرم‌شدن سرور/داده یک بار درخواست شد. کش سرور/دیتابیس گرم است و کش مرورگر هر اجرا گرم نگه داشته نشده است.
- پاسخ‌های محلی Playground بدون gzip/Brotli و با `cache-control: public, max-age=0` بودند؛ اعداد transfer جدول شامل هزینهٔ پاسخ‌ها/سربرگ‌های دیده‌شده در شبکهٔ آزمایش‌اند، نه انتقال فشردهٔ production. گزارش‌ها، تنظیمات کامل، waterfall، عناصر LCP، منابع CLS و همهٔ ۱۸ گزارش JSON فشرده در `qa/phase-5-performance/results/` هستند. `compare-measurements.cjs` برابری fixture، نسخه‌ها، دادهٔ مهم و تنظیمات را بررسی می‌کند؛ هر ۱۸ گزارش ثبت‌شده کامل و بدون Lighthouse run warning بودند.

## میانهٔ سه اجرای موبایل

هر ستون مستقل میانه‌گیری شده است؛ بنابراین لزوماً تمام ستون‌های یک ردیف متعلق به یک اجرای واحد نیستند. ثانیه‌ها گرد شده‌اند، انتقال به بایت و با پاسخ غیرفشردهٔ محلی است.

| صفحه | امتیاز قبل → بعد | FCP (s) | LCP (s) | CLS | TBT (ms) | TTFB (s) | درخواست | انتقال (B) |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| خانه | 67 → 62 | 4.912 → 4.930 | 4.928 → 5.116 | 0.00028 → 0.00028 | 167 → 298 | 1.733 → 1.884 | 30 → 30 | 471,839 → 471,971 |
| فروشگاه | 65 → 67 | 4.931 → 4.794 | 4.931 → 4.794 | 0.02614 → 0.02614 | 232 → 208 | 1.802 → 1.772 | 28 → 28 | 473,284 → 459,078 |
| محصول | 62 → 69 | 4.680 → 4.727 | 6.290 → 4.801 | 0.00250 → 0.00250 | 142 → 147 | 1.655 → 1.677 | 33 → 33 | 502,239 → 502,983 |

TTFB و زمان‌ها در سرور WASM محلی و throttling مصنوعی قابل تعمیم نیستند. میانهٔ LCP خانه حدود ۰٫۱۸۸ ثانیه و TBT آن حدود ۱۳۱ ms افزایش یافت؛ این پسرفت مشاهده‌شده و تغییرهای فروشگاه نیاز به تکرار روی محیط پایدارتر دارند. با سه اجرا نمی‌توان نوسان را از اثر تغییرات با قطعیت تفکیک کرد.

### LCP، CLS و waterfall

- LCP خانه تصویر اول `.hero-banner__img` با اندازهٔ نمایش ۳۴۰×۱۹۱ و نسخهٔ ۷۶۸×۴۳۲، فروشگاه تصویر اولین کارت، و محصول تصویر اصلی `.wp-post-image` بود. در اجرای میانهٔ LCP محصول، render delay از حدود **۲۳۵۲ به ۸۲۱ ms** تغییر کرد؛ تصویر حدود **۳۹۳۸ → ۳۹۸۰ ms** و `single-product.min.js` ووکامرس حدود **۵۲۶۶ → ۵۳۳۹ ms** پس از شروع navigation پایان یافت. این مشاهده با آشکارسازی زودهنگام سازگار است، نه اثبات همان اثر برای گالری‌های سفارشی یا production.
- بزرگ‌ترین منبع CLS فروشگاه در هر دو نمونه `ul.products` با سهم تقریبی **۰٫۰۲۵۱۶** و مرتبط با بارگذاری فونت گزارش شد. سهم‌های کوچک‌تر مربوط به عنوان/ستاره‌اند. در خانه عنوان hero و در محصول عنوان/شرح محصول با بارگذاری فونت جابه‌جایی جزئی داشتند. بهینه‌سازی فونت واقعی و layout با محتوای فارسی واقعی نیازمند آزمون بیشتر است.
- در waterfall خانه، CSS اصلی ووکامرس حدود **۹۳٬۲۰۲ B** و jQuery حدود **۸۷٬۷۹۶ B** انتقال غیرفشرده داشتند و Lighthouse آنها را render-blocking گزارش کرد؛ WooCommerce چند CSS و jQuery Migrate را نیز بارگذاری کرد. TTFB محلی، تعداد درخواست‌ها، فشرده‌سازی و مدیریت فونت فرصت‌های مهم‌تر بررسی در محیط واقعی هستند. برای خانه میانهٔ انتقال CSS و JS به‌ترتیب **۱۵۸٬۸۸۸** و **۱۴۷٬۸۳۵ B** بود.

### بودجهٔ فشرده‌سازی

اینها gzip سطح ۹ روی body فایل‌های همان fixture در Node هستند، **اندازهٔ انتقال واقعی نیستند** و سربرگ‌ها را شامل نمی‌شوند. محتوای inline داخل HTML فشرده می‌شود، نه به‌صورت درخواست جدا؛ gzip مستقل زیر فقط تخمین است. فایل خارجی خارج از origin در این fixture مشاهده نشد.

| خانه | تعداد | body خام (B) | تخمین gzip body (B) |
|---|---:|---:|---:|
| CSS خارجی شامل WooCommerce و قالب | 13 | 155,923 | 26,315 |
| JS خارجی شامل jQuery و WooCommerce | 10 | 145,412 | 50,821 |
| CSS inline، تجمیعی | 5 | 14,209 | 2,994 |
| JS inline، تجمیعی | 4 | 1,372 | 616 |

بودجهٔ حدود ۳۰ KB انتقالی هرکدام برای CSS و JS هنوز با پاسخ واقعی gzip/Brotli و همهٔ وابستگی‌های سایت قابل تأیید نیست؛ تخمین JS خارجی به‌تنهایی نیز از ۳۰ KB بیشتر است. Brotli تولید و هدرهای واقعی آزمایش نشده‌اند. برای مقایسهٔ خود فایل‌ها، `woo-products.css` برابر **۲۱٬۷۱۰ خام / ۳٬۵۸۷ gzip / ۳٬۰۲۹ Brotli** و فایل تولیدی `woo-catalog.css` برابر **۷٬۵۰۶ / ۱٬۶۷۶ / ۱٬۳۷۷ B** است؛ اینها هم اندازهٔ body محلی‌اند، نه transfer سایت.

## رگرسیون و محدودیت‌ها

`qa/phase-5-performance/results/browser-check.txt` شامل **۱۲ PASS و یک WARN** است: انتخاب تصویر، گالری یک/چندتصویری، placeholder و تعویض گالری واریانت، کنترل کیبورد، opt-out و override قالب، inline style افزونه و وابستگی jQuery، منو و جستجو، افزودن ساده و AJAX، mini-cart، قیمت واریانت، نمایش سبد/کوپن و checkout کلاسیک و بلوکی و مسیرهای بدون JS. سفارش یا پرداخت ارسال نشد. جای کوپن بلوکی طبق تصمیم قبلی در بخش totals باقی است.

مقایسهٔ تصویری **CSS آرشیو با CSS کامل همان قالب** در اجرای ثبت‌شدهٔ فاز ۵، در ۳۹۰×۹۰۰ و ۱۳۶۶×۹۰۰، به‌ترتیب ۰ از ۳۵۱٬۰۰۰ و ۰ از ۱٬۲۲۹٬۴۰۰ پیکسل متفاوت داشت؛ آستانهٔ آزمون ۰٫۰۱٪ است. در آزمون تکراری اصلاح رابط، برای نادیده‌گرفتن تغییر حداکثر ۱٪ رنگ ناشی از گردشدن لبه‌های ضدپلگی، runner از `-fuzz 1%` استفاده می‌کند و همچنان حداکثر ۰٫۰۱٪ پیکسلِ واقعاً متفاوت را می‌پذیرد. این مقایسه با prototype نیست و پذیرش بصری فاز ۳ محسوب نمی‌شود.

**پیگیری هشدار فوکوس:** در نتایج تاریخی فاز ۵، دکمهٔ متمرکز افزودن به سبد در ۳۹۰×۹۰۰ پشت نوار ثابت پایین قرار می‌گرفت و WARN ثبت شد. در اصلاح بعدی رابط ووکامرس، `scroll-padding` برای نوار پایین و سربرگ اضافه شد. پیمایش واقعی Tab پس از پایان اسکرول مرورگر، بدون اسکرول دستی، در Chromium و عرض‌های ۳۲۰، ۳۹۰ و ۷۶۸ با JS روشن و خاموش موفق بود؛ جزئیات و محدودیت‌ها در `qa/woo-ui/README.md` آمده است. نتایج تاریخی تغییر نکرده‌اند و مرورگرها و دستگاه‌های دیگر هنوز به بررسی نیاز دارند.

رگرسیون سئو روی نصب دورریختنی تازه و فروشگاه واقعاً پرشده تکرار شد: WooCommerce تنها **۵۴ PASS**، با Yoast 28.7 **۶۱ PASS / ۳ WARN**، با Rank Math 1.0.280 **۶۴ PASS / ۳ WARN** و بدون WooCommerce **۶ PASS**. هر افزونه URL فروشگاه را در دو sitemap درج کرد و پارامتر ساختگی `custom_language` را از canonical حذف کرد. دربارهٔ فرض تاریخ اعتبار/condition افزونه‌ها و محدودیت Rich Results، `qa/phase-4-seo/README.md` را ببینید. رگرسیون محلی جایگزین پذیرش سئو، دیداری، امنیت، gateway یا ACF Pro واقعی نیست.

## بازتولید در محیط کاملاً دورریختنی

**هشدار:** fixtureهای فاز ۴ و ۵ داده، قیمت، گزینه‌ها و rewrite را تغییر می‌دهند و سوییچ‌های آزمایشی ارائه می‌کنند. آنها و blueprint را هرگز روی سایت واقعی، عمومی یا staging مشترک نصب نکنید. سرور Playground ممکن است روی همهٔ interfaceها گوش کند؛ با firewall دسترسی را به ماشین آزمایش محدود کنید. runner فقط origin loopback را می‌پذیرد. ابزارهای زیر، curl، unzip، tar، Git، ImageMagick با دستور `compare` و کتابخانه‌های Chromium/NSS/NSPR لازم‌اند. استفاده از Node/npm مطابق engine اعلام‌شدهٔ Playground توصیه می‌شود؛ تغییر نسخه یا ماشین اعداد را تغییر می‌دهد.

در ترمینال اول، از ریشهٔ مخزن (با commit baseline در تاریخچه) اجرا کنید. تمام نصب‌ها و داده‌ها خارج از مخزن ساخته می‌شوند:

```bash
export REPO="$(pwd -P)"
export QA="$(mktemp -d /tmp/alipour-performance.XXXXXX)"
mkdir -p "$QA/plugins" "$QA/baseline"
npm install --prefix "$QA/tools" --no-save \
  @wp-playground/cli@3.1.67 lighthouse@12.8.2 \
  playwright-core@1.50.0 @sparticuz/chromium@133.0.0
curl -fsSL 'https://codeload.github.com/WordPress/WordPress/zip/refs/tags/7.1.5' -o "$QA/wp.zip"
unzip -q "$QA/wp.zip" -d "$QA"
unzip -q "$REPO/woocommerce.11.3.1.zip" -d "$QA/plugins"
sha256sum "$REPO/woocommerce.11.3.1.zip"
SITE="$QA/WordPress-7.1.5"
cp "$SITE/wp-config-sample.php" "$SITE/wp-config.php"
mkdir -p "$SITE/wp-content/mu-plugins" \
  "$SITE/wp-content/themes/qa-performance-child/assets/css/pages" \
  "$SITE/wp-content/themes/qa-performance-child/woocommerce/single-product" \
  "$SITE/wp-content/themes/qa-performance-root-child/single-product"
cp "$REPO/qa/phase-4-seo/fixture/seo-fixture.php" \
  "$REPO/qa/phase-4-seo/fixture/product-fixture.png" "$SITE/wp-content/mu-plugins/"
cp "$REPO/qa/phase-5-performance/fixture/"* "$SITE/wp-content/mu-plugins/"
printf '/*\nTheme Name: QA Performance Child\nTemplate: alipour-store\nVersion: 1.0\n*/\n' > "$SITE/wp-content/themes/qa-performance-child/style.css"
printf '/*\nTheme Name: QA Performance Root Child\nTemplate: alipour-store\nVersion: 1.0\n*/\n' > "$SITE/wp-content/themes/qa-performance-root-child/style.css"
cp "$REPO/theme/alipour-store/assets/css/pages/woo-products.css" "$SITE/wp-content/themes/qa-performance-child/assets/css/pages/woo-products.css"
cp "$QA/plugins/woocommerce/templates/single-product/product-image.php" "$SITE/wp-content/themes/qa-performance-child/woocommerce/single-product/product-image.php"
cp "$QA/plugins/woocommerce/templates/single-product/product-image.php" "$SITE/wp-content/themes/qa-performance-root-child/single-product/product-image.php"
git archive f4def418a8f1add6a9121e0bdad86401951f374f theme/alipour-store | tar -x -C "$QA/baseline"
node qa/phase-5-performance/build-catalog-css.cjs --check
printf 'export REPO=%q QA=%q\n' "$REPO" "$QA"

run_perf() {
  NODE_USE_SYSTEM_CA=1 "$QA/tools/node_modules/.bin/wp-playground-cli" server \
    --port=9400 --php=8.2 --wp=7.1.5 --workers=3 \
    --define-bool ALIPOUR_SEO_QA true --define-bool ALIPOUR_PERFORMANCE_QA true \
    --wordpress-install-mode=install-from-existing-files \
    --mount-before-install="$QA/WordPress-7.1.5:/wordpress" \
    --mount="$1:/wordpress/wp-content/themes/alipour-store" \
    --mount="$QA/plugins/woocommerce:/wordpress/wp-content/plugins/woocommerce" \
    --blueprint="$REPO/qa/phase-5-performance/blueprints/baseline.json"
}
run_perf "$QA/baseline/theme/alipour-store"
```

پس از پیام `Ready!`، خط `export` چاپ‌شده را در ترمینال دوم وارد کنید و از ریشهٔ مخزن اجرا کنید. در Linux، بستهٔ Chromium ممکن است به نصب کتابخانه‌های سیستم یا تنظیم `LD_LIBRARY_PATH` نیاز داشته باشد؛ خروجی `--version` باید همان 133.0.6943.0 باشد. اگر باینری مناسبی دارید می‌توانید `CHROME_PATH` را مستقیماً تنظیم کنید. مقدار `QA_RESULTS_DIR` باید پوشه‌ای تازه باشد تا نتایج ثبت‌شده بازنویسی نشوند.

```bash
cd "$REPO"
export NODE_PATH="$QA/tools/node_modules"
export LIGHTHOUSE_BIN="$QA/tools/node_modules/.bin/lighthouse"
export CHROME_PATH="$(node -e 'require("@sparticuz/chromium").executablePath().then(console.log)')"
export QA_RESULTS_DIR="$QA/results" QA_ORIGIN='http://127.0.0.1:9400' QA_RUNS=3
"$CHROME_PATH" --version
# اولین درخواست بعد از راه‌اندازی ممکن است redirect موقت دهد؛ دومین باید marker معتبر بدهد.
curl -sS -o /dev/null --max-time 120 "$QA_ORIGIN/?qa_performance_status=1"
curl -fsS --max-time 120 "$QA_ORIGIN/?qa_performance_status=1"
node qa/phase-5-performance/measure.cjs before
```

Marker باید `fixture: true`، دو hero، ۳۲ محصول، هشت related و `responsive: true` برگرداند. runner علاوه بر marker، نسخه‌ها، داده و کارت‌های واقعی را الزام می‌کند؛ اگر setup هنوز آماده نیست warm-up را تکرار کنید. پس از پایان اجرای `before`، سرور ترمینال اول را با Ctrl-C متوقف و روی **همان دیتابیس** دوباره با قالب فعلی اجرا کنید:

```bash
run_perf "$REPO/theme/alipour-store"
```

در ترمینال دوم، پس از `Ready!` و warm-up مشابه:

```bash
curl -sS -o /dev/null --max-time 120 "$QA_ORIGIN/?qa_performance_status=1"
curl -fsS --max-time 120 "$QA_ORIGIN/?qa_performance_status=1"
node qa/phase-5-performance/measure.cjs after
node qa/phase-5-performance/compare-measurements.cjs
node qa/phase-5-performance/browser-check.cjs
```

خروجی در `$QA/results` نوشته می‌شود؛ runner از بازنویسی summary موجود خودداری می‌کند. اجرای ۳ تا ۱۰ تکرار با `QA_RUNS` ممکن است؛ تعداد قبل/بعد باید برابر باشد. برای بازبینی داده‌های ثبت‌شده بدون اجرای سرور، `QA_RESULTS_DIR` را unset و `node qa/phase-5-performance/compare-measurements.cjs` را اجرا کنید. راهنمای اجرای جداگانهٔ سئو در `qa/phase-4-seo/README.md` است. پس از آزمون، سرور را متوقف و فقط پوشهٔ موقت ایجادشده را پس از اطمینان از مسیر آن حذف کنید.

## پیش از انتشار

1. تأیید اصلاح focus نوار موبایل در مرورگرها و دستگاه‌های هدف و تکرار QA با افزونه‌های واقعی؛ پذیرش بصری معادل prototype در اندازه‌های توافق‌شده و رفع اختلاف‌های فاز ۳.
2. سنجش حداقل سه اجرای مشابه قبل/بعد روی staging نماینده با محتوای واقعی، تنظیمات cache یکسان، waterfall و اندازهٔ انتقال واقعی gzip/Brotli و headers. هیچ cache عمومی برای cart، checkout، account، session/cookie یا پاسخ شخصی‌سازی‌شده بدون طراحی و آزمون ایمن اعمال نشود.
3. کاهش بار CSS/JS و jQuery فقط پس از ممیزی وابستگی‌ها و آزمون add-to-cart، mini-cart، checkout و افزونه‌ها؛ بررسی TTFB، اندازهٔ تصاویر، CDN و فونت/CLS با محدودیت‌های شبکهٔ کاربران واقعی.
4. جمع‌آوری Web Vitals واقعی با رعایت حریم خصوصی و گزارش صدک ۷۵ LCP/CLS/INP؛ تکمیل Rich Results، ACF Pro، امنیت، پرداخت sandbox/واقعی و موارد باز `qa/phase-3-acceptance.md` و `qa/phase-4-seo/README.md`.
