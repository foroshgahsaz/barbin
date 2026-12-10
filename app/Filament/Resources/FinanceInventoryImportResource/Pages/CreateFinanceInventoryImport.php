<?php

namespace App\Filament\Resources\FinanceInventoryImportResource\Pages;

use App\Enums\FinanceImportPurpose;
use App\Filament\Resources\FinanceInventoryImportResource;
use App\Services\Warehouse\FinanceInventoryImportService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateFinanceInventoryImport extends CreateRecord
{
    protected static string $resource = FinanceInventoryImportResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $path = is_array($data['upload'] ?? null) ? ($data['upload'][0] ?? null) : ($data['upload'] ?? null);
        if (! filled($path)) {
            throw new \InvalidArgumentException('فایل انتخاب نشده است.');
        }

        $purpose = FinanceImportPurpose::from($data['purpose'] ?? FinanceImportPurpose::Opening->value);
        $skip = $purpose === FinanceImportPurpose::Opening;

        $result = app(FinanceInventoryImportService::class)->importFromStoredPath(
            auth()->user(),
            basename((string) $path),
            (string) $path,
            $purpose,
            $skip,
        );

        if ($result['skipped'] !== []) {
            Notification::make()
                ->title('ردیف‌های کارتن مادر نادیده گرفته شد')
                ->body(implode(', ', array_slice($result['skipped'], 0, 10)))
                ->warning()
                ->send();
        }

        return $result['import'];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}