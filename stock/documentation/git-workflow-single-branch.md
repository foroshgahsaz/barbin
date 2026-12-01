# یک برنچ، یک merge به main

## وضعیت فعلی

تمام فیچرهای MVP (کاتالوگ، PDF، کاربران/نقش‌ها، ادغام کارت PDF، …) روی **`main`** است.

## از این به بعد

| مرحله | کار |
|--------|-----|
| توسعه | فقط روی **`cursor/barbin-erp-mvp-74d0`** (یا PRهای فرعی که به همین برنچ merge شوند) |
| انتشار | **یک** Pull Request از `cursor/barbin-erp-mvp-74d0` → `main` |
| Runflare | دیپلوی از **`main`** (یا همان SHAی `main` روی `cursor/barbin-erp-mvp-74d0` بعد از همگام‌سازی) |

## برنچ‌های قدیمی

`cursor/product-catalog-queue-74d0`، `cursor/users-roles-auth-74d0`، … دیگر جلوتر از `main` نیستند؛ بعد از اطمینان می‌توانید در GitHub پاک شوند.

## بعد از merge به main روی سرور

```bash
php artisan migrate --force
php artisan barbin:sync-permissions
php artisan view:clear && php artisan config:cache
```