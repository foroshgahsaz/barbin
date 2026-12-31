<?php

namespace App\Services\Warehouse;

use App\Enums\CartonHalfRole;
use App\Models\CartonUnit;
use App\Models\Warehouse;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

class CartonSerialGenerator
{
    public function generate(
        Warehouse $warehouse,
        CartonHalfRole $role,
        string $inboundReceiptNumber,
        ?CarbonInterface $receivedAt = null,
    ): string {
        $suffix = match ($role) {
            CartonHalfRole::Small => 'S',
            CartonHalfRole::Large => 'L',
            CartonHalfRole::Single => 'N',
            CartonHalfRole::Part1 => '1',
            CartonHalfRole::Part2 => '2',
            CartonHalfRole::Part3 => '3',
        };

        $receivedAt ??= now();
        $datePart = $this->jalaliYyMmDd($receivedAt);
        $receiptPart = $this->receiptToken($inboundReceiptNumber);
        $wh = strtoupper($warehouse->code);

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $serial = sprintf(
                'BRB-%s-%s-%s-%s-%s',
                $wh,
                $datePart,
                $receiptPart,
                strtoupper(Str::random(4)),
                $suffix,
            );

            if (! CartonUnit::query()->where('serial', $serial)->exists()) {
                return $serial;
            }
        }

        return sprintf(
            'BRB-%s-%s-%s-%s-%s',
            $wh,
            $datePart,
            $receiptPart,
            strtoupper(Str::random(6)),
            $suffix,
        );
    }

    public function receiptToken(string $receiptNumber): string
    {
        $trimmed = trim($receiptNumber);
        if ($trimmed === '') {
            return 'IN0000';
        }

        $upper = strtoupper($trimmed);

        if (str_starts_with($upper, 'OPEN-')) {
            $id = preg_replace('/\D/', '', substr($upper, 5)) ?: '0';

            return 'IN'.str_pad(substr($id, -4), 4, '0', STR_PAD_LEFT);
        }

        if (preg_match('/^IN[-\s]?/i', $trimmed)) {
            $digits = preg_replace('/\D/', '', $trimmed);

            return 'IN'.str_pad(substr($digits, -4), 4, '0', STR_PAD_LEFT);
        }

        $digits = preg_replace('/\D/', '', $upper);
        $letters = preg_replace('/[^A-Z]/', '', $upper);
        $prefix = str_pad(substr($letters, 0, 2), 2, 'X');
        $tail = $digits !== '' ? substr($digits, -4) : '0000';

        return $prefix.str_pad($tail, 4, '0', STR_PAD_LEFT);
    }

    private function jalaliYyMmDd(CarbonInterface $at): string
    {
        $jalali = Jalalian::fromDateTime(Carbon::parse($at));

        return $jalali->format('y')
            .str_pad($jalali->format('m'), 2, '0', STR_PAD_LEFT)
            .str_pad($jalali->format('d'), 2, '0', STR_PAD_LEFT);
    }
}