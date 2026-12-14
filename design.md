# مستندات پایه قالب فروشگاه (مراحل ۱، ۲ و ۳)

این سند خلاصه فنی مراحل ۱ تا ۳ برای تبدیل پروتوتایپ استاتیک `prototype/` به قالب وردپرس/ووکامرس است (RTL، موبایل‌فرست، BEM، بدون فریم‌ورک سنگین).

---

## مرحله ۱: فهرست صفحات و کامپوننت‌ها

### ۱.۱ صفحات استخراج‌شده
| صفحه | فایل پروتوتایپ | فایل CSS اختصاصی | کاربرد در وردپرس / ووکامرس |
| :--- | :--- | :--- | :--- |
| صفحه اول | `index.html` | `css/pages/home.css` | `front-page.php` (بنر اصلی، نوار دسته‌ها، کاروسل‌های محصول) |
| دسته‌بندی / آرشیو | `category.html` | `css/pages/category.css` | `taxonomy-product_cat.php` / `archive-product.php` |
| صفحه محصول | `product.html` | `css/pages/product.css` | `single-product.php` (گالری، رنگ‌بندی، باکس تأمین‌کننده، مشخصات، مشابه) |
| سبد خرید | `cart.html` | `css/pages/cart.css` | `cart.php` (حالت پر، کد تخفیف، خلاصه، حالت سبد خالی) |
| پرداخت | `checkout.html` | `css/pages/checkout.css` | `form-checkout.php` (آدرس، ارسال، درگاه پرداخت، حالت خطای فیلد) |
| حساب کاربری و سفارش‌ها | `account.html` | `css/pages/account.css` | `my-account` (پروفایل، بنر احراز هویت، تب سفارش‌ها و حالت خالی) |
| ورود / ثبت‌نام (OTP) | `auth.html` | `css/pages/auth.css` | فرم ورود دو‌ستونه با کد تایید ۶ رقمی و توست خطا |

### ۱.۲ کامپوننت‌های مشترک (BEM)
- **ناوبری و چیدمان:** `.site-header`، `.search-box` و `.search-dropdown`، `.megamenu`، `.bottom-nav`، `.breadcrumb`، `.site-footer`، `.chat-fab`
- **نمایش محصول:** `.product-card` (عمودی، افقی `--horizontal`، ناموجود `.is-out-of-stock`، اسکلتون `--skeleton`)، `.product-carousel`، `.category-strip`
- **فرم و بازخورد:** `.btn`، `.badge`، `.color-swatch`، `.alert`، `.toast`، `.tabs`، `.empty-state`

---

## مرحله ۲: توکن‌ها و استایل پایه

### ۲.۱ توکن‌های طراحی (`css/tokens.css`)
- **رنگ‌های برند:**
  - اصلی (سبز تیره): `--color-primary: #184242`، هاور `#113131`، فعال `#0c2424`، پس‌زمینه ملایم `#eef4f4`
  - تاکیدی (نارنجی): `--color-accent: #f27a1a`، هاور `#d9670d`، پس‌زمینه ملایم `#fff4ec`
- **رنگ‌های معنایی:**
  - موفقیت: `#1f8b4c` / `#e8f6ee`
  - هشدار (بنر احراز هویت): `#c87a19` / `#fef4e6`
  - خطا: `#d93025` / `#fdeceb`
  - توست تیره: `#22292f`
- **سطوح و متن:** پس‌زمینه `#ffffff`، سطوح ملایم `#f6f7f8` و `#eef1f4`، نوار کالاهای مشابه `#dde5e5`، فوتر `#f4f6f7`، متن اصلی `#1a1d20`، متن ثانویه `#4b5563`، متن کم‌رنگ `#6b7280`.
- **تایپوگرافی:** فونت `Vazirmatn` (با fallback سیستمی)، مقیاس `12px` تا `28px` (پس از افزایش خوانایی: بدنه ۱۵px، عنوان کارت ۱۳px، قیمت ۱۵px)، و کلاس `.tnum` (`tabular-nums`) برای تراز قیمت‌ها و کد تایید.
- **فاصله‌ها، شعاع و سایه:** مقیاس ۴ پیکسلی (`4px` تا `64px`)، شعاع (`4px`, `6px`, `8px`, `12px`, `16px`, `9999px`)، سایه‌های `--shadow-xs` تا `--shadow-lg`.
- **نقاط شکست (Mobile-First):** `480px`، `640px`، `768px`، `1024px`، `1280px`، `1440px` (پوشش کامل از `360px` تا `1920px`).

### ۲.۲ استایل پایه (`css/base.css`)
- ریست مدرن (`box-sizing: border-box`) و پیش‌فرض `direction: rtl`.
- پشتیبانی از دسترسی‌پذیری: `.sr-only`، `.skip-link`، حلقه `:focus-visible`، و `@media (prefers-reduced-motion: reduce)`.
- انیمیشن `.skeleton` برای حالت بارگذاری کارت‌ها.

---

## مرحله ۳: کامپوننت‌های مشترک

| فایل | مسئولیت و نکات پیاده‌سازی |
| :--- | :--- |
| `css/components/buttons.css` | استایل `.btn` (اصلی، نارنجی، حاشیه‌دار، قرصی، دایره‌ای، تمام‌عرض، غیرفعال)، `.badge` (تخفیف، باندل، هشدار، موجود شد) و `.color-swatch`. |
| `css/components/header.css` | هدر چسبان با چیدمان Flex/Grid، نسخه قبل و بعد از ورود، فیلد جستجو با `.search-dropdown`، و `.megamenu` با سایدبار دسته‌ها و گرید برندها. |
| `css/components/bottom-nav.css` | نوار ناوبری ۵ گزینه‌ای موبایل (زیر `1024px`) و دکمه شناور پشتیبانی `.chat-fab`. |
| `css/components/product-card.css` | کارت عمودی و افقی موبایل، `aspect-ratio: 1 / 1` برای جلوگیری از CLS، حالت ناموجود و اسکلتون. |
| `css/components/footer.css` | ستون‌های لینک، جایگاه نماد اعتماد، شماره پشتیبانی، شبکه‌های اجتماعی و کپی‌رایت. |
| `css/components/feedback.css` | بردکرامب، بنر هشدار `.alert`، توست `.toast`، تب‌های `.tabs` و حالت خالی `.empty-state`. |
| `js/main.js` | اسکریپت سبک و `defer` (بدون jQuery) برای باز/بسته شدن مگامنو، جستجوی زنده، اسکرول کاروسل‌ها، جابه‌جایی تب‌ها و بستن توست. |
