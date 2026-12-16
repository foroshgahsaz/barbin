<?php

namespace App\Filament\Forms;

use App\Models\SalesFile;
use App\Services\Sales\SalesCustomerOutputOptions;
use Filament\Forms;

final class SalesCustomerOutputForm
{
    /**
     * @return list<Forms\Components\Component>
     */
    public static function toggles(SalesFile $record): array
    {
        return [
            Forms\Components\Toggle::make('show_price')
                ->label('نمایش قیمت')
                ->default((bool) data_get($record->meta, 'customer_show_price', true))
                ->helperText('در صورت خاموش بودن، ستون قیمت / مبلغ در خروجی نمی‌آید.'),
            Forms\Components\Toggle::make('show_stock')
                ->label('نمایش موجودی')
                ->default((bool) data_get(
                    $record->meta,
                    'customer_show_stock',
                    data_get($record->meta, 'pdf_show_stock', false),
                ))
                ->helperText('در صورت فعال بودن، موجودی از snapshot تأیید‌شده انبار در خروجی چاپ می‌شود.'),
        ];
    }

    public static function optionsFromFormData(array $data): SalesCustomerOutputOptions
    {
        return SalesCustomerOutputOptions::fromPrompt(
            (bool) ($data['show_stock'] ?? false),
            (bool) ($data['show_price'] ?? true),
        );
    }
}