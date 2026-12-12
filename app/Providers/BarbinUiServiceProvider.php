<?php

namespace App\Providers;

use App\Support\JalaliDate;
use App\Support\Ui\LucideIconHtml;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\TextColumn;
use Filament\Support\Assets\Css;
use Illuminate\Support\ServiceProvider;

class BarbinUiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        FilamentAsset::register([
            Css::make('barbin-admin', public_path('css/barbin-admin.css')),
        ]);

        $icons = [];
        foreach (config('barbin-icons.heroicon_to_lucide', []) as $hero => $lucide) {
            $icons[$hero] = new LucideIconHtml($lucide, 'h-5 w-5');
        }
        FilamentIcon::register($icons);

        FilamentView::registerRenderHook('panels::body.start', fn () => view('filament.hooks.barbin-body'));

        TextColumn::macro('barbinMoney', function (string $currency = 'IRR') {
            /** @var TextColumn $this */
            return $this
                ->icon('heroicon-o-banknotes')
                ->iconColor('warning')
                ->formatStateUsing(function ($state) use ($currency): string {
                    if ($state === null || $state === '') {
                        return '—';
                    }
                    $formatted = number_format((float) $state, 0, '.', ',');

                    return JalaliDate::toPersianDigits($formatted).' '.($currency === 'IRR' ? 'ریال' : $currency);
                })
                ->alignEnd();
        });
    }
}