<?php

namespace Database\Seeders;

use App\Enums\WarehousePurpose;
use App\Models\BarcodeLabelSetting;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            ['code' => 'VR', 'name' => 'ورامین', 'is_central' => true, 'sort_order' => 1],
            ['code' => 'CN', 'name' => 'چینی‌بازار', 'is_central' => false, 'sort_order' => 2],
            ['code' => 'JZ', 'name' => 'جهیزیه', 'is_central' => false, 'sort_order' => 3],
            ['code' => 'SH', 'name' => 'شوش', 'is_central' => false, 'sort_order' => 4],
            ['code' => 'ES', 'name' => 'اصفهان', 'is_central' => false, 'sort_order' => 5],
            ['code' => 'NQ', 'name' => 'انبار ناقصی', 'is_central' => false, 'sort_order' => 99, 'purpose' => WarehousePurpose::Incomplete],
        ];

        foreach ($warehouses as $row) {
            Warehouse::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'is_central' => $row['is_central'],
                    'purpose' => $row['purpose'] ?? WarehousePurpose::Standard,
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                ],
            );
        }

        if (BarcodeLabelSetting::query()->doesntExist()) {
            BarcodeLabelSetting::query()->create([
                'fields' => [],
                'cols' => 2,
                'rows' => 5,
            ]);
        }
    }
}