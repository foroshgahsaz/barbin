<?php

namespace App\Filament\Resources\SystemBackupResource\Pages;

use App\Enums\SystemBackupTrigger;
use App\Filament\Resources\SystemBackupResource;
use App\Services\Maintenance\SystemBackupService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListSystemBackups extends ListRecords
{
    protected static string $resource = SystemBackupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create_backup')
                ->label('پشتیبان‌گیری دستی')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->modalHeading('پشتیبان‌گیری دستی')
                ->modalDescription('یک فایل zip شامل دیتابیس و تصاویر محصولات ساخته می‌شود و تا ۷ روز نگه‌داری می‌شود.')
                ->action(function (): void {
                    $user = auth()->user();
                    if ($user === null) {
                        return;
                    }

                    app(SystemBackupService::class)->queue(
                        $user,
                        SystemBackupTrigger::Manual,
                    );

                    Notification::make()
                        ->title('پشتیبان در صف است')
                        ->body('پس از آماده شدن، از همین لیست دانلود کنید.')
                        ->success()
                        ->send();
                }),
        ];
    }
}