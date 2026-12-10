<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Models\CartonUnit;
use App\Models\Warehouse;
use Illuminate\Support\Str;

class CartonSerialGenerator
{
    public function generate(Warehouse $warehouse, CartonHalfRole $role): string
    {
        $suffix = match ($role) {
            CartonHalfRole::Small => 'S',
            CartonHalfRole::Large => 'L',
            CartonHalfRole::Single => 'N',
        };

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $serial = sprintf(
                'BRB-%s-%s-%s-%s',
                strtoupper($warehouse->code),
                now()->format('ymd'),
                strtoupper(Str::random(4)),
                $suffix,
            );

            if (! CartonUnit::query()->where('serial', $serial)->exists()) {
                return $serial;
            }
        }

        return sprintf('BRB-%s-%s-%s', strtoupper($warehouse->code), now()->format('ymdHis'), $suffix);
    }
}