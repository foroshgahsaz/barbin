# مدیرشو (Modiresho)

نرم‌افزار جامع مدیریت شرکت — UI مطابق **Outlook Web RTL** (فایل مرجع: `design/outlook-shell.original.html`).

## پیش‌نیاز

- [.NET 8 SDK](https://dotnet.microsoft.com/download/dotnet/8.0)
- Windows Server / Windows 10+ برای استقرار نهایی (سرویس + SQL Server Express)

## اجرای توسعه

```bash
cd modiresho/src/Modiresho.Web
dotnet run
```

مرورگر: آدرسی که در کنسول نمایش داده می‌شود (معمولاً `https://localhost:7xxx`).

## ساختار

| مسیر | توضیح |
|------|--------|
| `design/outlook-shell.original.html` | مرجع ظاهر تأییدشده |
| `src/Modiresho.Web/wwwroot/css/outlook-shell.css` | استایل Outlook |
| `src/Modiresho.Web/Components/Outlook/OutlookApp.razor` | پوسته اصلی + **Fluent Icons** |
| `src/Modiresho.Web/Workspace/` | سرویس کارتابل + گردش کار مرخصی |
| `src/Modiresho.Web/Data/` | EF Core SQLite (`modiresho.db` در توسعه) |

## آیکون‌ها

[Microsoft Fluent UI System Icons](https://github.com/microsoft/fluentui-system-icons) از طریق پکیج‌های:

- `Microsoft.FluentUI.AspNetCore.Components`
- `Microsoft.FluentUI.AspNetCore.Components.Icons`

## فازهای بعد

1. دیتابیس SQL Server + احراز هویت کاربران LAN  
2. ماژول‌های مرخصی، تنخواه، پرسنل، اموال  
3. WinUI Shell + Windows Service + نصب‌کننده (حالت تک‌کیس / سرور / کلاینت)  
4. تقویم شمسی در تمام تاریخ‌ها  