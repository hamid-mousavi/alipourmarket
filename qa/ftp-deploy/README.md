# بررسی محافظ انتشار FTP

workflow و روش پیکربندی در [DEPLOYMENT.md](../../DEPLOYMENT.md) هستند. هنگام تحویل راهنمای فاز ۷، وضعیت متغیر opt-in، دسترسی Actions و مقصد واقعی از این محیط قابل خواندن نبود؛ بنابراین نباید فرض کرد انتشار خاموش است.

شرط job با کتابخانهٔ `@actions/expressions` و داده‌های ساختگی در **۱۵ سناریو** بررسی شد: push علامت‌دار، push بدون نشان، پیام خالی/ناموجود، opt-in غیرفعال/ناموجود، مقایسهٔ غیرحساس به حروف، شاخهٔ دیگر، اجرای دستی و event نامرتبط. پیام commit تحویل نیز با فرض `ALIPOUR_FTP_DEPLOY_ENABLED=true` باید skipped شود. YAML و workflow علاوه بر آن با actionlint کپی موقت بررسی شدند. این‌ها اجرای واقعی GitHub Actions یا اثبات وضعیت مخزن نیستند و هیچ اتصال FTP ایجاد نمی‌کنند. آزمون‌های محلی FTP/FTPS و محدودیت‌های آنها در `DEPLOYMENT.md` ثبت شده‌اند.

## بازتولید محلی و کنترل commit قبل از push

با Node.js 20 یا بالاتر و npm، از ریشهٔ مخزن:

```bash
QA="$(mktemp -d /tmp/alipour-ftp-guard.XXXXXX)"
npm install --prefix "$QA" --ignore-scripts --no-save \
  @actions/expressions@0.3.62 yaml@2.9.1
QA_NODE_MODULES="$QA/node_modules" node qa/ftp-deploy/check-guard.mjs
QA_NODE_MODULES="$QA/node_modules" QA_HEAD_MESSAGE="$(git log -1 --format=%B)" \
  node qa/ftp-deploy/check-guard.mjs
```

دستور دوم عمداً شکست می‌خورد اگر پیام آخرین commit فاقد `[skip-theme-deploy]` باشد؛ اجرای دستی همچنان به نشان توجه نمی‌کند. این تست فقط شرط فایل محلی و پیام ارائه‌شده را می‌سنجد، نه event نهایی GitHub، وضعیت متغیرها یا سایر workflowها. پس از اطمینان از مسیر، پوشهٔ موقت را حذف کنید. قبل از هر push مقصد واقعی و تنظیمات GitHub را مستقل کنترل کنید.
