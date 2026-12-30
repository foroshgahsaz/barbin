using Microsoft.EntityFrameworkCore;
using Modiresho.Web.Data;
using Modiresho.Web.Data.Entities;

namespace Modiresho.Web.Workspace;

public sealed class WorkspaceService(ModireshoDbContext db)
{
    private static readonly IReadOnlyList<WorkspaceFolder> FolderDefinitions =
    [
        new() { Key = "inbox", Title = "صندوق دریافت" },
        new() { Key = "pending", Title = "در انتظار تأیید" },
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

    public async Task<IReadOnlyList<WorkspaceFolder>> GetFoldersAsync(CancellationToken cancellationToken = default)
    {
        var pendingCount = await db.LeaveRequests.CountAsync(
            r => r.Status == LeaveWorkflowStatus.PendingSupervisor
                || r.Status == LeaveWorkflowStatus.PendingUnitManager
                || r.Status == LeaveWorkflowStatus.PendingChiefExecutive,
            cancellationToken);

        var inboxCount = pendingCount;
        var leaveCount = await db.LeaveRequests.CountAsync(cancellationToken);

        return FolderDefinitions
            .Select(folder => folder.Key switch
            {
                "inbox" => folder with { Count = inboxCount > 0 ? inboxCount.ToString() : null },
                "pending" => folder with { Count = pendingCount > 0 ? pendingCount.ToString() : null },
                "leave" => folder with { Count = leaveCount > 0 ? leaveCount.ToString() : null },
                _ => folder,
            })
            .ToList();
    }

    public async Task<IReadOnlyList<WorkspaceListRow>> GetRowsAsync(
        string folderKey,
        CancellationToken cancellationToken = default)
    {
        if (folderKey is "inbox" or "pending" or "leave" or "sent")
        {
            var query = db.LeaveRequests.AsNoTracking();

            query = folderKey switch
            {
                "pending" or "inbox" => query.Where(r =>
                    r.Status == LeaveWorkflowStatus.PendingSupervisor
                        || r.Status == LeaveWorkflowStatus.PendingUnitManager
                        || r.Status == LeaveWorkflowStatus.PendingChiefExecutive),
                "sent" => query.Where(r => r.Status == LeaveWorkflowStatus.Approved),
                _ => query,
            };

            var items = await query
                .OrderByDescending(r => r.CreatedAtUtc)
                .ToListAsync(cancellationToken);

            if (items.Count > 0)
            {
                return items.Select(MapLeave).ToList();
            }
        }

        return GetStaticRows(folderKey);
    }

    public async Task<LeaveRequest?> GetLeaveAsync(int id, CancellationToken cancellationToken = default) =>
        await db.LeaveRequests.AsNoTracking().FirstOrDefaultAsync(r => r.Id == id, cancellationToken);

    private static WorkspaceListRow MapLeave(LeaveRequest request) => new()
    {
        EntityId = request.Id,
        EntityKind = "leave",
        Avatar = request.AvatarLetter,
        AvatarColor = request.AvatarColor,
        Sender = request.EmployeeName,
        Subject = $"{request.LeaveType} · {request.FromDateShamsi} تا {request.ToDateShamsi} · {request.Subject}",
        Date = request.FromDateShamsi,
    };

    private static IReadOnlyList<WorkspaceListRow> GetStaticRows(string folderKey) =>
        folderKey switch
        {
            "petty" =>
            [
                new()
                {
                    Avatar = "ح",
                    AvatarColor = "#0078d4",
                    Sender = "حسین کریمی",
                    Subject = "تنخواه صندوق فروش · نوشت‌افزار · ۳۵۰٬۰۰۰ ریال",
                    Date = "۱۴۰۴/۱۰/۰۷",
                    EntityKind = "petty",
                },
            ],
            "assets" =>
            [
                new()
                {
                    Avatar = "A",
                    AvatarColor = "#d83b01",
                    Sender = "A-1042",
                    Subject = "لپ‌تاپ Lenovo T14 — تحویل سارا محمدی",
                    Date = "۱۴۰۳/۰۵/۲۰",
                    EntityKind = "asset",
                },
            ],
            _ => SampleSentRows,
        };

    private static readonly IReadOnlyList<WorkspaceListRow> SampleSentRows =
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
    ];

    public string GetFolderTitle(string folderKey) =>
        FolderDefinitions.FirstOrDefault(f => f.Key == folderKey)?.Title ?? "لیست";
}