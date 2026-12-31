<?php

namespace App\Filament\Resources;

use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\ApplicationErrorLogResource\Pages;
use App\Models\ApplicationErrorLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ApplicationErrorLogResource extends Resource
{
    protected static ?string $model = ApplicationErrorLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-bug-ant';

    protected static ?string $navigationLabel = 'خطاهای سیستم';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 98;

    protected static ?string $modelLabel = 'خطا';

    protected static ?string $pluralModelLabel = 'خطاهای سیستم';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && ($user->can('errors.view') || $user->can('settings.manage'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can('settings.manage') || $user->can('errors.view'));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->shamsiDateTime()->label('زمان')->sortable(),
                Tables\Columns\TextColumn::make('level')
                    ->label('سطح')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'warning' => 'warning',
                        'error' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('source')->label('منبع')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('message')->label('پیام')->wrap()->searchable(),
                Tables\Columns\TextColumn::make('login_email')
                    ->label('ایمیل (ورود)')
                    ->state(fn (ApplicationErrorLog $record) => is_array($record->context) ? ($record->context['email'] ?? '—') : '—'),
                Tables\Columns\TextColumn::make('login_reason')
                    ->label('علت')
                    ->state(fn (ApplicationErrorLog $record) => is_array($record->context) ? ($record->context['reason'] ?? null) : null)
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'unknown_email' => 'ایمیل نامعتبر',
                        'invalid_password' => 'رمز اشتباه',
                        'inactive' => 'غیرفعال',
                        'panel_denied' => 'بدون دسترسی پنل',
                        'rate_limited' => 'محدودیت تلاش',
                        default => $state ?? '—',
                    }),
                Tables\Columns\TextColumn::make('user.name')->label('کاربر')->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('source')
                    ->label('منبع')
                    ->options([
                        'auth.login' => 'ورود به سیستم',
                    ]),
                Tables\Filters\SelectFilter::make('level')
                    ->label('سطح')
                    ->options([
                        'warning' => 'هشدار',
                        'error' => 'خطا',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('details')
                    ->label('جزئیات')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('جزئیات خطا')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن')
                    ->modalContent(fn (ApplicationErrorLog $record) => view('filament.modals.error-log-context', ['record' => $record])),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApplicationErrorLogs::route('/'),
        ];
    }
}
