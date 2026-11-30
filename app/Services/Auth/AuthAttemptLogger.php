<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Logs\AdminErrorLogger;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;

final class AuthAttemptLogger
{
    public static function rateLimited(string $email, TooManyRequestsException $exception): void
    {
        AdminErrorLogger::record(
            'auth.login',
            'تعداد تلاش ورود بیش از حد مجاز',
            'warning',
            self::context($email, [
                'reason' => 'rate_limited',
                'seconds_until_available' => $exception->secondsUntilAvailable,
            ]),
        );
    }

    public static function failedCredentials(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            AdminErrorLogger::record(
                'auth.login',
                'ورود ناموفق: ایمیل در سیستم ثبت نشده است',
                'warning',
                self::context($email, ['reason' => 'unknown_email']),
            );

            return;
        }

        if (! $user->is_active) {
            AdminErrorLogger::record(
                'auth.login',
                'ورود ناموفق: حساب کاربر غیرفعال است',
                'warning',
                self::context($email, [
                    'reason' => 'inactive',
                    'user_id' => $user->id,
                ]),
            );

            return;
        }

        AdminErrorLogger::record(
            'auth.login',
            'ورود ناموفق: رمز عبور نادرست است',
            'warning',
            self::context($email, [
                'reason' => 'invalid_password',
                'user_id' => $user->id,
            ]),
        );
    }

    public static function panelAccessDenied(User $user): void
    {
        $reason = self::panelDenyReason($user);

        AdminErrorLogger::record(
            'auth.login',
            'ورود ناموفق: '.$reason,
            'warning',
            self::context($user->email, [
                'reason' => 'panel_denied',
                'detail' => $reason,
                'user_id' => $user->id,
                'role_count' => $user->roles()->count(),
                'is_active' => $user->is_active,
            ]),
        );
    }

    public static function panelDenyReason(User $user): string
    {
        if (! $user->is_active) {
            return 'کاربر غیرفعال است';
        }

        if (! $user->roles()->exists()) {
            return 'هیچ نقشی به کاربر اختصاص داده نشده — از بخش کاربران یک نقش انتخاب کنید';
        }

        return 'دسترسی به پنل ادمین مجاز نیست';
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private static function context(string $email, array $extra = []): array
    {
        return array_merge([
            'email' => $email,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ], $extra);
    }
}
