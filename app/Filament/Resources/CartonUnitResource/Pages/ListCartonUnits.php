<?php

namespace App\Filament\Resources\CartonUnitResource\Pages;

use App\Filament\Resources\CartonUnitResource;
use Filament\Resources\Pages\ListRecords;

class ListCartonUnits extends ListRecords
{
    protected static string $resource = CartonUnitResource::class;

    public function getTitle(): string
    {
        return 'موجودی انبار';
    }

    public function getSubheading(): ?string
    {
        return 'کارتن‌های هر انبار. با فیلتر انبار، وضعیت، نوع کارتن و جست‌وجوی کد یا شرح محدود کنید.';
    }
}
