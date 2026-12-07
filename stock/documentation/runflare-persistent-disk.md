# دیسک دائم Runflare (PDF / Excel / بارگذاری)

بدون دیسک دائم، پوشه `storage/app` داخل کانتینر ممکن است **قابل نوشتن نباشد** یا با هر Redeploy پاک شود.

## پیشنهاد در پنل Runflare

| فیلد | مقدار پیشنهادی |
|------|----------------|
| **نام دیسک** | `barbin-storage` (هر نام انگلیسی یکتا) |
| **حجم** | حداقل ۲ گیگ (۵ گیگ برای آرامش) |
| **متصل به (mount)** | **`/var/www/storage/app`** |

با این mount نیاز به تغییر `.env` نیست؛ همان دیسک `barbin` کار می‌کند.

بعد از اتصال دیسک، داخل پاد:

```bash
php artisan barbin:ensure-storage
php artisan config:cache
```

## روش دوم (mount جدا)

اگر Runflare فقط مسیر دیگری می‌دهد (مثلاً `/mnt/runflare-disk`):

1. دیسک را بسازید (نام: `barbin-data`)
2. mount به `/mnt/barbin-data`
3. در `.env` سرویس:

```env
BARBIN_FILES_DISK=barbin
BARBIN_STORAGE_ROOT=/mnt/barbin-data
# اختیاری — همان دیسک زیرپوشه private:
BARBIN_PRIVATE_ROOT=/mnt/barbin-data/private
```

```bash
php artisan barbin:ensure-storage
php artisan optimize:clear
php artisan config:cache
```

## پوشه‌هایی که خودکار ساخته می‌شوند

- `sales-pdfs/`
- `sales-exports/`
- `sales-uploads/`
- `inventory-uploads/`
- `product-images/`

## خطای 403 روی `/storage/product-images/...`

اگر لینک تصویر در مرورگر **403 Forbidden** می‌دهد (نه 404):

1. **معمولاً مجوز فایل/پوشه است** — Nginx فایل را مستقیم از `public/storage/...` می‌خواند؛ اگر مالک `root` باشد یا mode مثل `600` باشد، کاربر وب (`www-data`) اجازه ندارد → **403**.
2. **بعد از deploy یا `php artisan` با root** همین اتفاق رایج است — بدون `chown www-data` بعدش.
3. **404** یعنی فایل اصلاً زیر `storage/app/public/product-images/` نیست (شاید فقط روی دیسک `barbin` مانده) → `barbin:publish-product-images`.

روی پاد برای همان فایل:

```bash
cd /var/www
php artisan barbin:verify-media product-images/4/43c28c88-7f0c-49d1-86d3-baa46e6be463.jpg
ls -la storage/app/public/product-images/4/43c28c88-7f0c-49d1-86d3-baa46e6be463.jpg
```

اگر `web readable: no` بود:

```bash
php artisan barbin:storage-repair   # فقط با root
# یا:
chown -R www-data:www-data /var/www/storage
chmod -R ug+rwx /var/www/storage
php artisan barbin:ensure-storage
```

**بارگذاری Livewire** اول به `product-images-uploads/` روی دیسک `barbin` می‌رود؛ اگر آن پوشه برای `www-data` قابل نوشتن نباشد، آپلود در ادمین خطا می‌دهد — همان `storage-diagnose` / `storage-repair`.

## خطایابی (مرحله‌به‌مرحله در ترمینال پاد)

```bash
cd /var/www
php artisan barbin:storage-diagnose
```

اگر **is_writable: no** دیدید و با **root** هستید:

```bash
php artisan barbin:storage-repair
```

یا دستی (کاربر PHP اغلب `www-data` است — در خروجی diagnose چک کنید):

```bash
chown -R www-data:www-data /var/www/storage
chmod -R ug+rwx /var/www/storage
mkdir -p /var/www/storage/app/private /var/www/storage/framework/views
php artisan optimize:clear
php artisan barbin:ensure-storage
```

**مهم:** دستورات `php artisan` را در پاد با **root** نزنید مگر بلافاصله `chown www-data` روی `storage` بزنید — وگرنه پوشه‌ها `root:root` و `700` می‌شوند و سایت با خطای `tempnam()` می‌افتد.

**نکته:** اگر در shell با `root` تست کنید ولی وب با `www-data`، فقط repair با chown به `www-data` مشکل را حل می‌کند.

## تلگرام — ارسال فایل فروش

**ارسال به کانال** قبل از پیام، در صورت نیاز PDF را می‌سازد و با `sendDocument` همراه caption می‌فرستد. اگر فقط متن آمد، یعنی فایل روی دیسک نبوده (همان خطای storage).