namespace Modiresho.Web.Workspace;

public sealed class WorkspaceListRow
{
    public int? EntityId { get; init; }

    public string? EntityKind { get; init; }

    public required string Avatar { get; init; }

    public required string AvatarColor { get; init; }

    public required string Sender { get; init; }

    public required string Subject { get; init; }

    public required string Date { get; init; }
}