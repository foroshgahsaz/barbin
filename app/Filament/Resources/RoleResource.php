<?php

namespace App\Filament\Resources;

use App\Filament\Support\BarbinBulkActions;
use App\Filament\Resources\RoleResource\Pages;
use App\Support\BarbinPermissions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'نقش‌ها';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?string $modelLabel = 'نقش';

    protected static ?string $pluralModelLabel = 'نقش‌ها';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user && ($user->can('roles.manage') || $user->can('settings.manage'));
    }

    public static function form(Form $form): Form
    {
        $options = collect(BarbinPermissions::labels())
            ->mapWithKeys(fn (string $label, string $name) => [$name => $label.' ('.$name.')'])
            ->all();

        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('شناسه نقش (لاتین)')
                ->required()
                ->maxLength(64)
                ->unique(ignoreRecord: true)
                ->helperText('مثال: sales_supervisor — بعد از ایجاد، در کاربران قابل انتخاب است'),
            Forms\Components\CheckboxList::make('permissions')
                ->label('دسترسی‌ها')
                ->options($options)
                ->columns(2)
                ->bulkToggleable()
                ->searchable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('شناسه')->searchable(),
                Tables\Columns\TextColumn::make('permissions_count')
                    ->counts('permissions')
                    ->label('تعداد دسترسی'),
                Tables\Columns\TextColumn::make('updated_at')->shamsiDateTime()->label('به‌روزرسانی'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Role $record) => array_merge($data, [
                        'permissions' => $record->permissions->pluck('name')->all(),
                    ])),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Role $record) => static::canDelete($record)),
            ])
            ->bulkActions(BarbinBulkActions::deleteSelected());
    }

    public static function canDelete($record): bool
    {
        return $record->name !== 'super_admin';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRoles::route('/'),
        ];
    }
}
