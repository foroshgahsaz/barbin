<?php

namespace App\Filament\Support;

use Filament\Tables;
use Illuminate\Database\Eloquent\Collection;

final class BarbinBulkActions
{
    /**
     * @param  callable(Collection): void|null  $deleteUsing
     * @return array<int, Tables\Actions\BulkActionGroup>
     */
    public static function deleteSelected(?callable $deleteUsing = null): array
    {
        $action = Tables\Actions\DeleteBulkAction::make()
            ->label('حذف انتخاب‌شده‌ها');

        if ($deleteUsing !== null) {
            $action->action($deleteUsing);
        }

        return [
            Tables\Actions\BulkActionGroup::make([
                $action,
            ]),
        ];
    }
}