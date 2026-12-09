# یکسان‌سازی کنترل‌های ووکامرس

## دامنه و کنترل‌های مشابه

تغییرها روی فرم‌ها و کنترل‌های واقعی WooCommerce اعمال شده‌اند، نه فرم یا state موازی:

- فلش بازکردن mini-cart به SVG تزئینی تبدیل شده است؛ لینک سبد، نام دکمه، `aria-expanded`، به‌روزرسانی محتوا و رفتار Escape حفظ شده‌اند.
- در محصول، select ویژگی و برچسب و پیوند بازنشانی اصلی، ورودی تعداد، تب‌ها و فیلدهای ثبت نظر با رنگ، کادر، شعاع و focus قالب هماهنگ شده‌اند. تغییر قیمت، موجودی و انتخاب واریانت همچنان به ووکامرس واگذار شده است.
- در سبد و تسویه، فیلد و دکمه کوپن، کنترل تعداد، فیلدهای متنی، select و وضعیت خطا برای فرم‌های کلاسیک و بلوکی هماهنگ شده‌اند. **فرم کوپن بلوکی همچنان فقط یک نمونه و در خلاصهٔ اصلی ووکامرس است**؛ به زیر فهرست کالا منتقل یا تکثیر نشده است. بازشدن اولیهٔ آن در سبد همان تقویت JS قبلی است، نه فرم جدید.
- فیلدهای مشابهِ شناسایی‌شده و پوشش‌داده‌شده: ورود و فراموشی رمز و ویرایش حساب و آدرس؛ Select2 کشور/استان در فرم کلاسیک؛ مرتب‌سازی فروشگاه، فیلتر قیمت و انتخاب دسته؛ ورودی تعداد محصول گروهی؛ و ورودی‌های فرم نظر. در فیلتر قیمت، رفتار قبلی قالب یعنی فیلدهای عددی برچسب‌دار به جای slider بدون نام دسترس‌پذیر حفظ شده است.
- برای جلوگیری از پوشاندن فوکوس زیر سربرگ و نوار ثابت پایین، به ریشه صفحه `scroll-padding` افزوده شد. حرکت طبیعی focus به کنترل آزموده شده است؛ اسکرول دستیِ مورد استفاده برای برخی کلیک‌های دیگر به‌عنوان رفع مشکل فوکوس حساب نشده است.

## آزمون‌های ثبت‌شده و محدودیت‌ها

در WordPress 7.1.5، WooCommerce 11.3.1 از ZIP پروژه، PHP 8.2.36 WASM، SQLite، Playground CLI 3.1.67 با شش worker و Chromium 133/Playwright 1.50 با داده، حساب و سفارش **ساختگی** آزمون شد. Node 22.22.3/npm 10.9.8 محیط آزمایش از engine توصیه‌شدهٔ Playground پایین‌تر بود. نصب انگلیسی بود و انتخاب فایل‌های RTL وردپرس شبیه‌سازی شد؛ این آزمون معادل نصب واقعی فارسی نیست. ابعاد viewport و نه دستگاه فیزیکی ذکر شده‌اند.

- `results/browser-check.txt`: **۱۰ PASS** شامل محصول در ۳۲۰، ۳۹۰، ۷۶۸ و ۱۳۶۶ پیکسل؛ تغییر و بازنشانی واریانت و مقدار/محدودیت تعداد؛ تب اضافهٔ افزونه و نظر؛ mini-cart کیبوردی؛ کوپن معتبر/نامعتبر/حذف و مقادیر سبد بلوکی و کلاسیک؛ انتخاب کشور، خطا و فوکوس تسویه؛ فیلترها و حساب. در تمرکز کیبورد، Tab بدون اسکرول مصنوعی در ۳۲۰×۶۵۰، ۳۹۰×۹۰۰ و ۷۶۸×۶۵۰ با JS روشن و خاموش و نیز در ۳۹۰ با reduced-motion آزموده شد.
- دو سفارش مستقل بلوکی و کلاسیک با ارسال ساختگی و درگاه **پرداخت در محل آفلاین آزمایشی** به صفحهٔ دریافت سفارش رسیدند؛ هیچ پرداخت واقعی یا درگاه شخص ثالثی بررسی نشد.
- `results/phase-5-browser-check.txt`: رگرسیون مرورگر فاز ۵ پس از draft کردن دو محصول اضافی این fixture در همان دیتابیس دورریختنی، با marker اصلی ۳۲ محصول، **۱۳ PASS** داشت. مقایسهٔ آرشیو با CSS کامل همان قالب، با تلرانس رنگ ۱٪، در ۳۹۰ و ۱۳۶۶ صفر پیکسلِ متفاوت نشان داد؛ این مقایسه با موکاپ نیست. نتایج تاریخی فاز ۵ با WARN قبلی بازنویسی نشده‌اند.
- تصاویر `results/*.png` در viewport با ارتفاع ۹۰۰ و DPR=1 و با اطلاعات ساختگی ثبت شده‌اند. در تصویر تمام‌صفحه، مرورگر ممکن است نوار ثابت را روی بخشی از محتوا ثبت کند؛ این به‌تنهایی وضعیت فوکوس هنگام Tab را نشان نمی‌دهد.
- جدول محصول گروهی در عرض ۳۲۰ سرریز سند نداشت، اما نام و قیمت در ستون‌های باریک هنوز فشرده‌اند. حالت بدون JS برای select برچسب‌دار و خرید محصول ساده بررسی شد؛ خرید محصول متغیر بدون JS ادعا نمی‌شود. ترجمه فارسی واقعی، Safari/Firefox، صفحه‌کلید و موبایل فیزیکی، افزونه‌های ثالث، PHP/MySQL واقعی، پذیرش بصری نهایی و دسترس‌پذیری جامع هنوز بررسی نشده‌اند.

## ایمنی

**هرگز** `fixture.php` یا fixtureهای فازهای ۴ و ۵ یا blueprint را روی production، سایت عمومی یا staging مشترک نصب نکنید. این فایل‌ها محصول، قیمت، کوپن، widget، rewrite، ارسال، کشور، تسویه و درگاه را تغییر می‌دهند و آزمون اختیاری سفارش ایجاد می‌کند. فقط از دیتابیس و حساب دورریختنی، ماشین خصوصی ایزوله و firewall استفاده کنید. Playground ممکن است روی همهٔ interfaceها گوش کند و برخی محیط‌ها حتی listener لوپ‌بک را نیز proxy کنند.

در یکی از اجراهای اولیه، سرور موقت قبل از محدودسازی روی همهٔ interfaceها گوش می‌کرد؛ دسترسی بیرونی بررسی نشد. سرور متوقف و fixtureهای نصب‌شده حذف شدند؛ فقط داده و حساب آزمایشی در آن استفاده شده بود. اجرای نهایی با listener لوپ‌بک و کنترل سرّ تصادفی انجام شد و درخواست بدون آن پاسخ ۴۰۳ گرفت. این کنترل جایگزین ایزوله‌سازی شبکه نیست. هرگز سرّ آزمون را به مخزن، لاگ عمومی یا سایت دیگر نفرستید.

## بازتولید در ماشین خصوصی و دورریختنی

نمونهٔ زیر ابزارها و WordPress را **خارج از مخزن** نصب می‌کند. Node/npm مطابق engine اعلام‌شدهٔ Playground، `curl`، `unzip` و Chromium با کتابخانه‌های سیستم لازم‌اند. از ریشهٔ مخزن در ترمینال اول:

```bash
export REPO="$(pwd -P)"
export QA="$(mktemp -d /tmp/alipour-woo-ui.XXXXXX)"
mkdir -p "$QA/plugins"
npm install --prefix "$QA/tools" --no-save \
  @wp-playground/cli@3.1.67 playwright-core@1.50.0 @sparticuz/chromium@133.0.0
curl -fsSL 'https://codeload.github.com/WordPress/WordPress/zip/refs/tags/7.1.5' -o "$QA/wp.zip"
unzip -q "$QA/wp.zip" -d "$QA"
unzip -q "$REPO/woocommerce.11.3.1.zip" -d "$QA/plugins"
SITE="$QA/WordPress-7.1.5"
cp "$SITE/wp-config-sample.php" "$SITE/wp-config.php"
mkdir -p "$SITE/wp-content/mu-plugins"
cp "$REPO/qa/phase-4-seo/fixture/seo-fixture.php" \
  "$REPO/qa/phase-4-seo/fixture/product-fixture.png" "$SITE/wp-content/mu-plugins/"
cp "$REPO/qa/phase-5-performance/fixture/"* "$SITE/wp-content/mu-plugins/"
cp "$REPO/qa/woo-ui/fixture.php" "$SITE/wp-content/mu-plugins/ui-fixture.php"
node "$REPO/qa/woo-ui/protect-playground.cjs" "$QA/tools/node_modules/@wp-playground/cli"
umask 077
node -e "process.stdout.write(require('crypto').randomBytes(32).toString('hex'))" > "$QA/qa-token"
export ALIPOUR_LOCAL_QA_TOKEN="$(cat "$QA/qa-token")"
printf 'export REPO=%q QA=%q\n' "$REPO" "$QA"
NODE_USE_SYSTEM_CA=1 "$QA/tools/node_modules/.bin/wp-playground-cli" server \
  --port=9400 --php=8.2 --wp=7.1.5 --workers=6 \
  --define-bool ALIPOUR_SEO_QA true --define-bool ALIPOUR_PERFORMANCE_QA true \
  --wordpress-install-mode=install-from-existing-files \
  --mount-before-install="$SITE:/wordpress" \
  --mount="$REPO/theme/alipour-store:/wordpress/wp-content/themes/alipour-store" \
  --mount="$QA/plugins/woocommerce:/wordpress/wp-content/plugins/woocommerce" \
  --blueprint="$REPO/qa/phase-5-performance/blueprints/baseline.json"
```

اسکریپت محافظ فقط bundle شناخته‌شدهٔ نسخهٔ 3.1.67 را در همان نصب خصوصی تغییر می‌دهد و اگر فایل/نسخه متفاوت باشد متوقف می‌شود؛ سرورِ اصلاح‌شده بدون سرّ ۶۴ رقمی hex پاسخ ۴۰۳ می‌دهد. از نرم‌افزار وصله‌شده برای production یا سرویس عمومی استفاده نکنید. پس از `Ready!`، در ترمینال دوم `export` چاپ‌شده را وارد و کنترل کنید که listener خود برنامه فقط `127.0.0.1:9400` است؛ اگر نیست یا پاسخ بدون سرّ ۴۰۳ نیست، سرور را متوقف کنید. حتی با این کنترل، شبکه باید ایزوله باشد.

```bash
cd "$REPO"
ss -ltnp '( sport = :9400 )'
test "$(curl --noproxy '*' -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:9400/)" = 403
export QA_ORIGIN='http://127.0.0.1:9400'
export QA_LOOPBACK_TOKEN="$(cat "$QA/qa-token")"
export NODE_PATH="$QA/tools/node_modules"
export CHROME_PATH="$(node -e 'require("@sparticuz/chromium").executablePath().then(console.log)')"
export QA_OUTPUT_DIR="$QA/results"
# در Linux ممکن است LD_LIBRARY_PATH برای NSS/NSPR لازم باشد.
# درخواست اول ممکن است redirect راه‌اندازی باشد؛ marker دوم باید معتبر باشد.
curl --noproxy '*' -sS -o /dev/null -H "x-alipour-local-qa-token: $QA_LOOPBACK_TOKEN" "$QA_ORIGIN/?qa_ui_status=1"
curl --noproxy '*' -fsS -H "x-alipour-local-qa-token: $QA_LOOPBACK_TOKEN" "$QA_ORIGIN/?qa_ui_status=1"
node qa/woo-ui/browser-check.cjs
```

runner فقط origin لوپ‌بک و marker fixture صحیح را می‌پذیرد. پیش‌بررسی سرّ را در header درخواست لوپ‌بک می‌فرستد و redirect را دنبال نمی‌کند؛ مرورگر برای عبور از محافظ از کوکی host-only، `HttpOnly` و `SameSite=Strict` استفاده می‌کند. کوکی به پورت محدود نیست؛ بنابراین ماشین و سایر سرویس‌های همان میزبان نیز باید خصوصی و ایزوله باشند. بدون متغیرهای زیر، مسیر حساب واردشده و سفارش حذف می‌شوند و WARN می‌گیرند. برای بازتولید آن‌ها صرفاً در همان دیتابیس دورریختنی، با حساب آزمایشی خود اجرا کنید:

```bash
export QA_ADMIN_USER='نام-کاربر-آزمایشی' QA_ADMIN_PASSWORD='گذرواژه-آزمایشی'
export QA_PLACE_ORDERS=1 QA_OUTPUT_DIR="$QA/results-with-orders"
node qa/woo-ui/browser-check.cjs
```

برای هر اجرا از پوشهٔ خروجی تازه استفاده کنید؛ فایل گزارش فقط در پایان اجرای موفق نوشته می‌شود، پس خروجی قدیمی نشانهٔ موفقیت اجرای ناموفق بعدی نیست. پس از آزمون، سرور را با Ctrl-C متوقف و listener را دوباره بررسی کنید. فقط پس از اطمینان از مسیر، پوشهٔ موقت `$QA` را حذف کنید. اجرای رگرسیون مستقل فاز ۵ نیازمند دیتابیس fixture با ۳۲ محصول است؛ fixture این صفحه دو محصول اضافه می‌کند، پس آن رگرسیون را در نصب جداگانه و بدون fixture رابط اجرا کنید. ساخت `woo-catalog.css` پس از تغییر `woo-products.css` با `node qa/phase-5-performance/build-catalog-css.cjs` و کنترل آن با گزینهٔ `--check` انجام می‌شود.
