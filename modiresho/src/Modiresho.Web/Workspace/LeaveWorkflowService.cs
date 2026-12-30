using Microsoft.EntityFrameworkCore;
using Modiresho.Web.Data;
using Modiresho.Web.Data.Entities;

namespace Modiresho.Web.Workspace;

public sealed class LeaveWorkflowService(ModireshoDbContext db)
{
    public async Task<bool> AdvanceApprovalAsync(int leaveRequestId, CancellationToken cancellationToken = default)
    {
        var request = await db.LeaveRequests.FirstOrDefaultAsync(r => r.Id == leaveRequestId, cancellationToken);
        if (request is null)
        {
            return false;
        }

        request.Status = request.Status switch
        {
            LeaveWorkflowStatus.PendingSupervisor => LeaveWorkflowStatus.PendingUnitManager,
            LeaveWorkflowStatus.PendingUnitManager => LeaveWorkflowStatus.PendingChiefExecutive,
            LeaveWorkflowStatus.PendingChiefExecutive => LeaveWorkflowStatus.Approved,
            _ => request.Status,
        };

        await db.SaveChangesAsync(cancellationToken);
        return true;
    }

    public async Task<bool> RejectAsync(int leaveRequestId, CancellationToken cancellationToken = default)
    {
        var request = await db.LeaveRequests.FirstOrDefaultAsync(r => r.Id == leaveRequestId, cancellationToken);
        if (request is null)
        {
            return false;
        }

        if (request.Status is LeaveWorkflowStatus.Approved or LeaveWorkflowStatus.Rejected)
        {
            return false;
        }

        request.Status = LeaveWorkflowStatus.Rejected;
        await db.SaveChangesAsync(cancellationToken);
        return true;
    }

    public static string DescribeStatus(LeaveWorkflowStatus status) => status switch
    {
        LeaveWorkflowStatus.PendingSupervisor => "در انتظار سرپرست",
        LeaveWorkflowStatus.PendingUnitManager => "در انتظار مدیر واحد",
        LeaveWorkflowStatus.PendingChiefExecutive => "در انتظار مدیرعامل",
        LeaveWorkflowStatus.Approved => "تأیید نهایی",
        LeaveWorkflowStatus.Rejected => "رد شده",
        LeaveWorkflowStatus.Draft => "پیش‌نویس",
        _ => status.ToString(),
    };
}