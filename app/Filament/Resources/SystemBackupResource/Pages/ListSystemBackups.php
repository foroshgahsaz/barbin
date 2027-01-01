<?php

namespace App\Filament\Resources\SystemBackupResource\Pages;

use App\Filament\Resources\SystemBackupResource;
use App\Services\Maintenance\SystemBackupService;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSystemBackups extends ListRecords
{
    protected static string $resource = SystemBackupResource::class;

    public function getSubheading(): ?string
    {
        $days = (int) config('barbin.backup.retention_days', 2);

        return "خودکار (با cron و queue): دیتابیس دو بار در روز (۶ و ۱۸)، دیتابیس + فایل‌ها هر شب ساعت ۲ — نگه‌داری {$days} روز.";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_backup')
                ->label('پشتیبان‌گیری دستی')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->modalHeading('پشتیبان‌گیری دستی')
                ->modalDescription('یک فایل zip شامل دیتابیس و تصاویر محصولات ساخته می‌شود (تا '.(int) config('barbin.backup.retention_days', 2).' روز نگه‌داری). اگر وضعیت روی «در انتظار» ماند، queue worker را اجرا کنید.')
                ->action(fn () => SystemBackupResource::queueManualBackup()),
        ];
    }
}