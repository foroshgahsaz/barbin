<?php

namespace App\Filament\Resources;

use App\Enums\SystemBackupStatus;
use App\Enums\SystemBackupTrigger;
use App\Filament\Resources\SystemBackupResource\Pages;
use App\Filament\Support\BarbinBulkActions;
use App\Models\SystemBackup;
use App\Services\Maintenance\SystemBackupService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class SystemBackupResource extends Resource
{
    protected static ?string $model = SystemBackup::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationLabel = 'پشتیبان‌گیری';

    protected static ?string $modelLabel = 'پشتیبان';

    protected static ?string $pluralModelLabel = 'پشتیبان‌گیری';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 15;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('trigger')
                    ->label('علت')
                    ->formatStateUsing(fn (SystemBackupTrigger $state): string => $state->labelFa()),
                Tables\Columns\TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (SystemBackupStatus $state): string => $state->labelFa())
                    ->color(fn (SystemBackupStatus $state): string => match ($state) {
                        SystemBackupStatus::Completed => 'success',
                        SystemBackupStatus::Failed => 'danger',
                        SystemBackupStatus::Processing => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('outboundReceipt.receipt_number')
                    ->label('حواله خروج')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('کاربر')
                    ->placeholder('سیستم')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('file_size_bytes')
                    ->label('حجم')
                    ->formatStateUsing(fn (?int $state): string => $state !== null
                        ? Number::fileSize($state, precision: 1)
                        : '—'),
                Tables\Columns\TextColumn::make('created_at')->label('ایجاد')->shamsiDateTime()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')->label('انقضا')->shamsiDateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('15s')
            ->actions([
                Tables\Actions\Action::make('download')
                    ->label('دانلود')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (SystemBackup $record): bool => $record->isDownloadable())
                    ->action(function (SystemBackup $record) {
                        $diskName = (string) config('barbin.backup.storage_disk', 'local');
                        $disk = Storage::disk($diskName);
                        $path = (string) $record->archive_path;
                        if (! $disk->exists($path)) {
                            Notification::make()->title('فایل پشتیبان روی دیسک نیست')->danger()->send();

                            return;
                        }

                        return response()->download($disk->path($path), $record->downloadFilename());
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('حذف')
                    ->before(fn (SystemBackup $record) => app(SystemBackupService::class)->deleteArchive($record)),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected(function (\Illuminate\Database\Eloquent\Collection $records): void {
                $service = app(SystemBackupService::class);
                foreach ($records as $record) {
                    /** @var SystemBackup $record */
                    $service->deleteArchive($record);
                    $record->delete();
                }
            }));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSystemBackups::route('/'),
        ];
    }
}