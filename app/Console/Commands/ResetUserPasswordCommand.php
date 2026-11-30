<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetUserPasswordCommand extends Command
{
    protected $signature = 'barbin:user-password
                            {email : ایمیل کاربر}
                            {--password= : رمز جدید (خالی = پرسیده می‌شود)}';

    protected $description = 'بازنشانی رمز یک کاربر (برای کاربرانی که با باگ دوباره‌هش ساخته شده‌اند)';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('کاربر یافت نشد: '.$email);

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('رمز جدید'));

        if ($password === '') {
            $this->error('رمز خالی مجاز نیست.');

            return self::FAILURE;
        }

        $user->password = $password;
        $user->save();

        $this->info("رمز کاربر {$email} به‌روز شد. نقش‌ها: ".$user->roles->pluck('name')->join(', '));

        if ($user->roles()->count() === 0) {
            $this->warn('این کاربر هنوز نقش ندارد — از ادمین > کاربران یک نقش اختصاص دهید.');
        }

        return self::SUCCESS;
    }
}
