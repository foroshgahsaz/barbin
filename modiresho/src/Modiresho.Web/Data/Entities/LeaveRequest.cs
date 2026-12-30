namespace Modiresho.Web.Data.Entities;

public sealed class LeaveRequest
{
    public int Id { get; set; }

    public required string EmployeeName { get; set; }

    public required string LeaveType { get; set; }

    public required string FromDateShamsi { get; set; }

    public required string ToDateShamsi { get; set; }

    public required string Subject { get; set; }

    public LeaveWorkflowStatus Status { get; set; }

    public string AvatarLetter { get; set; } = "؟";

    public string AvatarColor { get; set; } = "#0078d4";

    public DateTime CreatedAtUtc { get; set; } = DateTime.UtcNow;
}

public enum LeaveWorkflowStatus
{
    PendingSupervisor = 0,
    PendingUnitManager = 1,
    PendingChiefExecutive = 2,
    Approved = 3,
    Rejected = 4,
    Draft = 5,
}