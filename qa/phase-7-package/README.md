# فاز ۷ — بررسی بستهٔ نصب

## نتیجه و محدوده

`releases/alipour-store-0.1.0.zip` از فایل‌های فعلی `theme/alipour-store/` ساخته شده است: **۵۵ فایل**، یک پوشهٔ ریشهٔ `alipour-store/`، بدون افزونه، WordPress، داده یا fixture. آزمون `unzip -t`، مقایسهٔ نام‌ها و SHA-256 تک‌تک فایل‌های داخل ZIP با پوشهٔ قالب و **۹ آزمون** واحد بسته‌ساز موفق بودند. SHA-256 آرشیو تحویلی:

```text
4e3143b9fddd7285dcf4019d53e3a80370ab0ef864516658d0f6dcc52afa717c
```

در یک نصب **تازه و دورریختنی** WordPress Playground، بدون mount کردن پوشهٔ قالب، کپی همین ZIP با `Theme_Upgrader` خود WordPress نصب و فعال شد؛ کپی `woocommerce.11.3.1.zip` جداگانه با `Plugin_Upgrader` نصب و فعال شد. درخواست بعدی نام، نسخه، پوشهٔ قالب، WooCommerce فعال و چهار بلوک پیش‌فرض را تأیید کرد و درخواست دیگری HTML صفحهٔ نخست را با هدر، main، نشانی CSS و RTL رندر کرد. پوشهٔ نصب‌شده نیز با منبع قالب به‌صورت byte-for-byte مقایسه شد. نتیجه: **PASS برای smoke test بسته**، نه پذیرش کامل سایت.

محیط: WordPress 7.1.5، PHP 8.2.36 WASM، SQLite، WooCommerce 11.3.1، Playground CLI 3.1.67، Node 22.22.3/npm 10.9.8. بستهٔ Playground برای Node >=24.18 و npm >=11.16 هشدار engine می‌دهد؛ برای بازتولید از نسخه‌های موردنیاز آن استفاده کنید. CLI به‌علت محدودیت ماشین یک worker انتخاب کرد و دربارهٔ احتمال deadlock هشدار داد؛ اجرای ثبت‌شده پایان یافت. در لاگ نصب تازه یک notice بارگذاری زودهنگام ترجمهٔ دامنهٔ WooCommerce دیده شد؛ منشأ آن روشن نیست و باید روی محیط واقعی بررسی شود. آزمایش مرورگر پیشخوان/آپلود با UI، سرور PHP/MySQL، Docker، ACF Pro، فارسی کامل، پرداخت، امنیت جامع و پذیرش بصری را اثبات نمی‌کند.

کدهای smoke test فایل‌ها و تنظیمات نصب را تغییر و افزونه را فعال می‌کنند. **هرگز** آنها یا blueprint را روی production، سایت عمومی یا staging مشترک اجرا نکنید. تست زیر سرور وب راه نمی‌اندازد؛ محیط را همچنان خصوصی و ایزوله نگه دارید. تنظیم محدودکنندهٔ WordPress HTTP در fixture جای firewall یا ایزوله‌سازی شبکه نیست.

## کنترل بسته و unit test آفلاین

از ریشهٔ مخزن، با Python 3.8+ و در صورت وجود `unzip`:

```bash
python3 qa/phase-7-package/test_package.py
python3 scripts/package_theme.py --check
unzip -t releases/alipour-store-0.1.0.zip
```

آزمون‌ها تغییر یا حذف فایل، ZIP دارای ورودی اضافه/تکراری/مسیر خارج از ریشه، ورودی مخفی/ناشناخته یا symlink، خطای metadata و حفظ بستهٔ قبلی هنگام خطای ساخت را بررسی می‌کنند. `--check` فقط برابری ZIP با **working tree فعلی** را اثبات می‌کند؛ منشأ، کیفیت کد یا امنیت همهٔ فایل‌های مجاز را تأیید نمی‌کند.

## بازتولید نصب با WordPress Playground

این نمونه به Node/npm سازگار با engine نسخهٔ Playground، `curl` و `unzip` نیاز دارد. فقط در ماشین خصوصی و با نصب تازه اجرا کنید. وابستگی‌ها، دیتابیس و کپی ZIPها در پوشهٔ موقت خارج مخزن هستند. دستورها را از ریشهٔ مخزن اجرا کنید:

```bash
export REPO="$(pwd -P)"
export QA="$(mktemp -d /tmp/alipour-package-qa.XXXXXX)"
mkdir -p "$QA/input"
python3 scripts/package_theme.py --check
npm install --prefix "$QA/tools" --no-save @wp-playground/cli@3.1.67
curl -fsSL 'https://codeload.github.com/WordPress/WordPress/zip/refs/tags/7.1.5' -o "$QA/wp.zip"
unzip -q "$QA/wp.zip" -d "$QA"
SITE="$QA/WordPress-7.1.5"
cp "$SITE/wp-config-sample.php" "$SITE/wp-config.php"
cp "$REPO/releases/alipour-store-0.1.0.zip" "$QA/input/theme.zip"
cp "$REPO/woocommerce.11.3.1.zip" "$QA/input/woocommerce.zip"
cp "$REPO/qa/phase-7-package/"{install-smoke.php,verify-smoke.php,front-smoke.php} "$QA/input/"
NODE_USE_SYSTEM_CA=1 "$QA/tools/node_modules/.bin/wp-playground-cli" run-blueprint \
  --php=8.2 --wp=7.1.5 --define-bool ALIPOUR_PACKAGE_QA true \
  --wordpress-install-mode=install-from-existing-files \
  --mount-before-install="$SITE:/wordpress" \
  --mount="$QA/input:/phase7-input" \
  --blueprint="$REPO/qa/phase-7-package/blueprint.json"
test "$(cat "$SITE/wp-content/phase7-install-ok")" = ok
test "$(cat "$SITE/wp-content/phase7-front-ok")" = ok
cat "$SITE/wp-content/phase7-result.json"
diff -qr "$REPO/theme/alipour-store" "$SITE/wp-content/themes/alipour-store"
```

فایل JSON باید نسخه‌ها، `theme_folder: alipour-store`، WooCommerce و `default_blocks: 4` را نشان دهد؛ `diff` نباید خروجی داشته باشد. **وجود هر دو marker و محتوای JSON را مستقلاً بررسی کنید**؛ نبود آنها شکست است حتی اگر خود CLI کد خروج صفر داده باشد. نصب دوباره روی همان دیتابیس دورریختنی عمداً رد می‌شود؛ برای تکرار، نصب تازه بسازید. در صورت وجود `wp-content/debug.log` آن را از نظر notice و خطا بررسی کنید، بدون انتشار اطلاعات حساس. پس از اتمام، فقط پس از اطمینان از مسیر، پوشهٔ موقت `$QA` را حذف کنید.
