<?php

namespace App\Filament\Resources\WarehouseResource\Pages;

use App\Filament\Resources\WarehouseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWarehouse extends EditRecord
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function ($record): void {
                    if ($record->is_central) {
                        throw new \RuntimeException('انبار مرکزی قابل حذف نیست.');
                    }
                    if ($record->cartonUnits()->exists()) {
                        throw new \RuntimeException('این انبار کارتن دارد؛ ابتدا موجودی را منتقل کنید.');
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}