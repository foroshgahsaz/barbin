<?php

namespace Tests\Unit;

use App\Models\ApplicationErrorLog;
use App\Models\User;
use App\Services\Auth\AuthAttemptLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAttemptLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_credentials_logs_unknown_email(): void
    {
        AuthAttemptLogger::failedCredentials('nobody@barbin.local');

        $log = ApplicationErrorLog::query()->first();
        $this->assertNotNull($log);
        $this->assertSame('auth.login', $log->source);
        $this->assertSame('unknown_email', $log->context['reason'] ?? null);
    }

    public function test_panel_deny_reason_without_role(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $reason = AuthAttemptLogger::panelDenyReason($user);

        $this->assertStringContainsString('نقش', $reason);
    }
}
