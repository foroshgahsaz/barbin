namespace Modiresho.Web.Workspace;

public sealed record WorkspaceFolder
{
    public required string Key { get; init; }

    public required string Title { get; init; }

    public string? Count { get; init; }
}