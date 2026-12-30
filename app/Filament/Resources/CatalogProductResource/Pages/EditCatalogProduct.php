<?php

namespace App\Filament\Resources\CatalogProductResource\Pages;

use App\Filament\Resources\CatalogProductResource;
use App\Filament\Resources\ProductImageQueueResource;
use App\Services\Catalog\CatalogProductImageService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCatalogProduct extends EditRecord
{
    protected static string $resource = CatalogProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->loadMissing('image');

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var \App\Models\CatalogProduct $record */
        $record = $this->record->fresh();

        try {
            $image = app(CatalogProductImageService::class)->attachFromUploadState(
                $record,
                $this->data['new_upload'] ?? null,
                (int) auth()->id(),
            );
        } catch (\Throwable $e) {
            Notification::make()->title('خطا در ذخیره تصویر: '.$e->getMessage())->danger()->send();

            return;
        }

        if ($image !== null) {
            Notification::make()->title('تصویر ذخیره شد')->success()->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        /** @var \App\Models\CatalogProduct $record */
        $record = $this->record->fresh();

        if ($record->product_image_id === null) {
            return ProductImageQueueResource::getUrl('index');
        }

        return CatalogProductResource::getUrl('index');
    }
}
