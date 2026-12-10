<?php

namespace App\Services\Warehouse;

use App\Enums\CartonEventType;
use App\Enums\CartonUnitStatus;
use App\Models\CartonUnit;
use App\Models\CartonUnitEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WarrantyActivationService
{
    /**
     * @return array{unit: CartonUnit, warranty_code: string}
     */
    public function activate(string $serial, User $user, ?string $customerMobile = null): array
    {
        $serial = trim($serial);
        $customerMobile = $customerMobile !== null ? preg_replace('/\D+/', '', $customerMobile) : null;
        if ($customerMobile === '') {
            $customerMobile = null;
        }

        return DB::transaction(function () use ($serial, $user, $customerMobile) {
            $unit = CartonUnit::query()->where('serial', $serial)->lockForUpdate()->first();
            if ($unit === null) {
                throw new \InvalidArgumentException('سریال یافت نشد.');
            }

            if ($unit->status !== CartonUnitStatus::Shipped) {
                throw new \InvalidArgumentException('گارانتی فقط پس از خروج کارتن از انبار (فروش/ارسال) فعال می‌شود.');
            }

            if ($unit->warranty_activated_at !== null) {
                throw new \InvalidArgumentException('گارانتی قبلاً فعال شده: '.$unit->warranty_code);
            }

            $code = $this->generateWarrantyCode();

            $unit->update([
                'warranty_code' => $code,
                'warranty_customer_mobile' => $customerMobile,
                'warranty_activated_at' => now(),
            ]);

            CartonUnitEvent::query()->create([
                'carton_unit_id' => $unit->id,
                'event_type' => CartonEventType::WarrantyActivated,
                'warehouse_id' => $unit->warehouse_id,
                'user_id' => $user->id,
                'meta' => [
                    'warranty_code' => $code,
                    'customer_mobile' => $customerMobile,
                ],
                'occurred_at' => now(),
            ]);

            return ['unit' => $unit->fresh(), 'warranty_code' => $code];
        });
    }

    private function generateWarrantyCode(): string
    {
        for ($i = 0; $i < 15; $i++) {
            $code = 'WR-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
            if (! CartonUnit::query()->where('warranty_code', $code)->exists()) {
                return $code;
            }
        }

        return 'WR-'.now()->format('ymdHis').'-'.strtoupper(Str::random(4));
    }
}