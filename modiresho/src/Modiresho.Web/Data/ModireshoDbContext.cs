using Microsoft.EntityFrameworkCore;
using Modiresho.Web.Data.Entities;

namespace Modiresho.Web.Data;

public sealed class ModireshoDbContext(DbContextOptions<ModireshoDbContext> options) : DbContext(options)
{
    public DbSet<LeaveRequest> LeaveRequests => Set<LeaveRequest>();

    protected override void OnModelCreating(ModelBuilder modelBuilder)
    {
        modelBuilder.Entity<LeaveRequest>(entity =>
        {
            entity.ToTable("leave_requests");
            entity.Property(e => e.EmployeeName).HasMaxLength(200);
            entity.Property(e => e.LeaveType).HasMaxLength(80);
            entity.Property(e => e.FromDateShamsi).HasMaxLength(16);
            entity.Property(e => e.ToDateShamsi).HasMaxLength(16);
            entity.Property(e => e.Subject).HasMaxLength(500);
            entity.Property(e => e.AvatarLetter).HasMaxLength(8);
            entity.Property(e => e.AvatarColor).HasMaxLength(16);
        });
    }
}