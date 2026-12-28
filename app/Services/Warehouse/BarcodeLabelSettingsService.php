<?php

namespace App\Services\Warehouse;

use App\Models\BarcodeLabelSetting;

class BarcodeLabelSettingsService
{
    /**
     * @return array{fields: array<string, bool>, cols: int, rows: int}
     */
    public function get(): array
    {
        $row = BarcodeLabelSetting::query()->first();

        $defaults = [
            'show_half_role' => true,
            'show_product_code' => true,
            'show_description' => true,
            'show_warehouse' => true,
            'show_received_at' => true,
            'show_serial' => true,
            'show_receipt_number' => true,
            'zpl_printer_name' => (string) config('barbin.zpl.qz_printer_name', ''),
        ];

        if ($row === null) {
            return ['fields' => $defaults, 'cols' => 2, 'rows' => 5];
        }

        return [
            'fields' => array_merge($defaults, $row->fields ?? []),
            'cols' => max(1, (int) $row->cols),
            'rows' => max(1, (int) $row->rows),
        ];
    }

    /**
     * @param  array<string, bool>  $fields
     */
    public function save(array $fields, int $cols, int $rows): void
    {
        $row = BarcodeLabelSetting::query()->first();
        if ($row === null) {
            BarcodeLabelSetting::query()->create([
                'fields' => $fields,
                'cols' => $cols,
                'rows' => $rows,
            ]);

            return;
        }

        $row->update([
            'fields' => $fields,
            'cols' => $cols,
            'rows' => $rows,
        ]);
    }
}