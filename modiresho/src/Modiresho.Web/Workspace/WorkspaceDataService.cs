namespace Modiresho.Web.Workspace;

public sealed class WorkspaceDataService
{
    private static readonly IReadOnlyList<WorkspaceFolder> Folders =
    [
        new() { Key = "inbox", Title = "صندوق دریافت", Count = "۱۲" },
        new() { Key = "pending", Title = "در انتظار تأیید", Count = "۵" },
        new() { Key = "leave", Title = "مرخصی" },
        new() { Key = "petty", Title = "تنخواه", Count = "[۲]" },
        new() { Key = "personnel", Title = "پرسنل" },
        new() { Key = "assets", Title = "اموال" },
        new() { Key = "sent", Title = "موارد ارسال شده" },
        new() { Key = "junk", Title = "رد شده / بایگانی موقت", Count = "[۳]" },
        new() { Key = "drafts", Title = "پیش‌نویس‌ها", Count = "[۱۳]" },
        new() { Key = "trash", Title = "موارد حذف شده" },
        new() { Key = "archive", Title = "بایگانی" },
        new() { Key = "notes", Title = "یادداشت‌ها" },
        new() { Key = "groups", Title = "گروه‌های کاری" },
    ];

    private static readonly Dictionary<string, IReadOnlyList<WorkspaceListRow>> RowsByFolder =
        new(StringComparer.OrdinalIgnoreCase)
        {
            ["inbox"] =
            [
                new()
                {
                    Avatar = "س",
                    AvatarColor = "#a4262c",
                    Sender = "سارا محمدی",
                    Subject = "درخواست مرخصی استحقاقی · ۱۴۰۴/۱۰/۱۵ تا ۱۴۰۴/۱۰/۱۷",
                    Date = "۱۴۰۴/۱۰/۰۹",
                },
                new()
                {
                    Avatar = "ح",
                    AvatarColor = "#8764b8",
                    Sender = "حسین کریمی",
                    Subject = "تنخواه صندوق فروش · نوشت‌افزار · ۳۵۰٬۰۰۰ ریال",
                    Date = "۱۴۰۴/۱۰/۰۸",
                },
            ],
            ["sent"] =
            [
                new()
                {
                    Avatar = "ب",
                    AvatarColor = "#a4262c",
                    Sender = "بازرگانی نمونه",
                    Subject = "تأیید مرخصی — ارسال به پرسنل",
                    Date = "10/02/1404",
                },
                new()
                {
                    Avatar = "S",
                    AvatarColor = "#8764b8",
                    Sender = "system@modiresho.local",
                    Subject = "خروجی اکسل اموال برای حسابداری",
                    Date = "28/08/1403",
                },
                new()
                {
                    Avatar = "ن",
                    AvatarColor = "#008272",
                    Sender = "nic",
                    Subject = "RE: تایید تنخواه — صندوق فروش",
                    Date = "08/12/2014",
                },
                new()
                {
                    Avatar = "H",
                    AvatarColor = "#498205",
                    Sender = "hf.safavi@gmail.com",
                    Subject = "طرح گزارش مدیریتی — پیش‌نویس",
                    Date = "26/11/2015",
                },
                new()
                {
                    Avatar = "آ",
                    AvatarColor = "#7a7574",
                    Sender = "آقای خواجه",
                    Subject = "FW: پیشنهاد · امضا: مدیرعامل",
                    Date = "16/11/2012",
                },
            ],
            ["pending"] =
            [
                new()
                {
                    Avatar = "ر",
                    AvatarColor = "#0078d4",
                    Sender = "رضا احمدی",
                    Subject = "ماموریت · نیاز به تأیید مدیرعامل",
                    Date = "۱۴۰۴/۱۰/۰۹",
                },
            ],
        };

    public IReadOnlyList<WorkspaceFolder> GetFolders() => Folders;

    public IReadOnlyList<WorkspaceListRow> GetRows(string folderKey)
    {
        if (RowsByFolder.TryGetValue(folderKey, out var rows))
        {
            return rows;
        }

        return RowsByFolder["sent"];
    }

    public string GetFolderTitle(string folderKey) =>
        Folders.FirstOrDefault(f => f.Key == folderKey)?.Title ?? "لیست";
}