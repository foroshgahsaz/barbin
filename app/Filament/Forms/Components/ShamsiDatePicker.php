<?php

namespace App\Filament\Forms\Components;

use App\Support\JalaliDate;
use Filament\Forms\Components\TextInput;

class ShamsiDatePicker extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('تاریخ')
            ->placeholder('۱۴۰۴/۱۰/۱۱')
            ->extraInputAttributes(['dir' => 'ltr', 'class' => 'text-left font-mono'])
            ->dehydrateStateUsing(fn ($state) => JalaliDate::toGregorianDateString($state))
            ->afterStateHydrated(function (ShamsiDatePicker $component, $state): void {
                if (filled($state)) {
                    $component->state(JalaliDate::format($state, 'Y/m/d'));
                }
            })
            ->rule(function (): \Closure {
                return function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if (JalaliDate::toGregorianDateString($value) === null) {
                        $fail('تاریخ شمسی معتبر نیست (مثال: ۱۴۰۴/۱۰/۱۱).');
                    }
                };
            });
    }
}