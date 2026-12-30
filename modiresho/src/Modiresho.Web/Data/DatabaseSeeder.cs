using Microsoft.EntityFrameworkCore;
using Modiresho.Web.Data.Entities;

namespace Modiresho.Web.Data;

public static class DatabaseSeeder
{
    public static async Task SeedAsync(ModireshoDbContext db, CancellationToken cancellationToken = default)
    {
        if (await db.LeaveRequests.AnyAsync(cancellationToken))
        {
            return;
        }

        db.LeaveRequests.AddRange(
            new LeaveRequest
            {
                EmployeeName = "سارا محمدی",
                LeaveType = "استحقاقی",
                FromDateShamsi = "۱۴۰۴/۱۰/۱۵",
                ToDateShamsi = "۱۴۰۴/۱۰/۱۷",
                Subject = "مرخصی استحقاقی · مسیر تأیید: سرپرست → مدیر واحد → مدیرعامل",
                Status = LeaveWorkflowStatus.PendingUnitManager,
                AvatarLetter = "س",
                AvatarColor = "#a4262c",
            },
            new LeaveRequest
            {
                EmployeeName = "رضا احمدی",
                LeaveType = "ماموریت",
                FromDateShamsi = "۱۴۰۴/۱۰/۰۹",
                ToDateShamsi = "۱۴۰۴/۱۰/۰۹",
                Subject = "ماموریت اداری واحد فروش",
                Status = LeaveWorkflowStatus.PendingChiefExecutive,
                AvatarLetter = "ر",
                AvatarColor = "#008272",
            },
            new LeaveRequest
            {
                EmployeeName = "مریم حسینی",
                LeaveType = "استعلاجی",
                FromDateShamsi = "۱۴۰۴/۰۹/۲۸",
                ToDateShamsi = "۱۴۰۴/۰۹/۲۹",
                Subject = "استعلاجی · تأیید نهایی شده",
                Status = LeaveWorkflowStatus.Approved,
                AvatarLetter = "م",
                AvatarColor = "#8764b8",
            });

        await db.SaveChangesAsync(cancellationToken);
    }
}