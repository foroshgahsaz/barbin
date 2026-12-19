<?php

namespace App\Support;

final class BarbinPermissions
{
    /**
     * @return array<string, string> permission name => Persian label
     */
    public static function labels(): array
    {
        return [
            'inventory.upload' => 'بارگذاری موجودی',
            'inventory.confirm' => 'تأیید موجودی',
            'inventory.view' => 'مشاهده موجودی',
            'inventory.history' => 'تاریخچه موجودی',
            'warehouse.manage' => 'مدیریت انبارها',
            'warehouse.labels' => 'چاپ بارکد و حواله انبار',
            'warehouse.outbound' => 'حواله خروج و اسکن',
            'warehouse.transfer' => 'انتقال بین انبار و اسکن',
            'warehouse.warranty' => 'فعال‌سازی گارانتی کارتن',
            'warehouse.finance_import' => 'ایمپورت موجودی مالی',
            'warehouse.reconcile' => 'مغایرت موجودی انبار و مالی',
            'warehouse.scan' => 'اسکن واحد کارتن',
            'warehouse.scan_camera' => 'اسکن با دوربین موبایل',
            'warehouse.content_define' => 'تعریف اقلام داخل کارتن',
            'warehouse.content_inspect' => 'کنترل محتوا و جایگزینی برچسب',
            'warehouse.outbound_incomplete_approve' => 'تأیید خروج کارتن ناقص',
            'warehouse.settings' => 'تنظیمات برچسب بارکد',
            'sales.upload' => 'آپلود فایل فروش',
            'sales.view_own' => 'فایل فروش (خود)',
            'sales.view_all' => 'فایل فروش (همه)',
            'sales.pdf' => 'PDF / Excel فروش',
            'sales.notify' => 'اطلاع‌رسانی فروش',
            'customers.manage_own' => 'مشتریان (خود)',
            'customers.manage_all' => 'مشتریان (همه)',
            'images.manage' => 'تصاویر محصولات',
            'reports.analytics' => 'گزارش تحلیلی',
            'reports.warehouse_ops' => 'گزارش انبار',
            'reports.readonly_exec' => 'گزارش مدیریت',
            'settings.manage' => 'تنظیمات سیستم',
            'sms.manage' => 'تنظیمات پیامک',
            'messengers.manage' => 'پیام‌رسان‌ها',
            'users.manage' => 'مدیریت کاربران',
            'roles.manage' => 'مدیریت نقش‌ها',
            'errors.view' => 'مشاهده لاگ خطاها',
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::labels());
    }

    public static function label(string $name): string
    {
        return self::labels()[$name] ?? $name;
    }
}
