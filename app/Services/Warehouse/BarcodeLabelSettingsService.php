<?php

namespace App\Services\Warehouse;

use App\Models\BarcodeLabelSetting;

class BarcodeLabelSettingsService
{
    /**
     * @return array{fields: array<string, bool|string>, cols: int, rows: int}
     */
    public function get(): array
    {
        $row = BarcodeLabelSetting::query()->first();

        $defaults = $this->fieldDefaults();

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
     * @return array<string, mixed>
     */
    public function zplOptions(): array
    {
        if (app()->bound('barbin.label_zpl_config_defaults')) {
            return $this->zplDefaults();
        }

        $row = BarcodeLabelSetting::query()->first();
        $stored = is_array($row?->zpl) ? $row->zpl : [];

        return array_merge($this->zplDefaults(), $stored);
    }

    /**
     * @param  array<string, bool|string>  $fields
     * @param  array<string, mixed>  $zpl
     */
    public function save(array $fields, int $cols, int $rows, array $zpl): void
    {
        $zpl = array_merge($this->zplDefaults(), $zpl);
        $zpl = $this->normalizeZpl($zpl);

        $row = BarcodeLabelSetting::query()->first();
        if ($row === null) {
            BarcodeLabelSetting::query()->create([
                'fields' => $fields,
                'cols' => $cols,
                'rows' => $rows,
                'zpl' => $zpl,
            ]);

            return;
        }

        $row->update([
            'fields' => $fields,
            'cols' => $cols,
            'rows' => $rows,
            'zpl' => $zpl,
        ]);
    }

    /**
     * @return array<string, bool|string>
     */
    private function fieldDefaults(): array
    {
        return [
            'show_half_role' => true,
            'show_product_code' => true,
            'show_description' => true,
            'show_warehouse' => true,
            'show_received_at' => true,
            'show_serial' => true,
            'show_receipt_number' => true,
            'zpl_printer_name' => (string) config('barbin.zpl.qz_printer_name', ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function zplDefaults(): array
    {
        return [
            'width_mm' => (float) config('barbin.zpl.width_mm', 100),
            'height_mm' => (float) config('barbin.zpl.height_mm', 50),
            'dpi' => (int) config('barbin.zpl.dpi', 203),
            'quality_line' => (string) config('barbin.zpl.quality_line', 'H.T - GRADE A'),
            'warranty_line_fa' => (string) config('barbin.zpl.warranty_line_fa', 'برای فعال سازی خدمات پس از فروش رمزینه را اسکن کنید'),
            'darkness' => (int) config('barbin.zpl.darkness', 0),
            'barcode_module' => (int) config('barbin.zpl.barcode_module', 3),
            'barcode_height_dots' => (int) config('barbin.zpl.barcode_height_dots', 150),
            'qr_mag' => (int) config('barbin.zpl.qr_mag', 7),
            'print_quantity_one' => filter_var(config('barbin.zpl.print_quantity_one', true), FILTER_VALIDATE_BOOL),
            'persian_raster_font' => (string) config('barbin.zpl.persian_raster_font', 'dejavu'),
            'persian_font_path' => (string) config('barbin.zpl.persian_font_path', ''),
            'description_font_size' => (int) config('barbin.zpl.description_font_size', 32),
            'warranty_font_size' => (int) config('barbin.zpl.warranty_font_size', 28),
            'margin_top_mm' => (float) config('barbin.zpl.margin_top_mm', 0),
            'margin_bottom_mm' => (float) config('barbin.zpl.margin_bottom_mm', 0),
            'margin_left_mm' => (float) config('barbin.zpl.margin_left_mm', 0),
            'margin_right_mm' => (float) config('barbin.zpl.margin_right_mm', 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $zpl
     * @return array<string, mixed>
     */
    private function normalizeZpl(array $zpl): array
    {
        $zpl['width_mm'] = max(20.0, (float) ($zpl['width_mm'] ?? 100));
        $zpl['height_mm'] = max(15.0, (float) ($zpl['height_mm'] ?? 50));
        $zpl['dpi'] = max(150, (int) ($zpl['dpi'] ?? 203));
        $zpl['darkness'] = max(0, min(30, (int) ($zpl['darkness'] ?? 0)));
        $zpl['barcode_module'] = max(1, min(10, (int) ($zpl['barcode_module'] ?? 3)));
        $zpl['barcode_height_dots'] = max(40, (int) ($zpl['barcode_height_dots'] ?? 150));
        $zpl['qr_mag'] = max(1, min(10, (int) ($zpl['qr_mag'] ?? 7)));
        $zpl['persian_raster_font'] = in_array($zpl['persian_raster_font'] ?? '', ['dejavu', 'peyda'], true)
            ? $zpl['persian_raster_font']
            : 'dejavu';
        $zpl['print_quantity_one'] = filter_var($zpl['print_quantity_one'] ?? true, FILTER_VALIDATE_BOOL);
        $zpl['quality_line'] = mb_substr(trim((string) ($zpl['quality_line'] ?? '')), 0, 64);
        $zpl['warranty_line_fa'] = mb_substr(trim((string) ($zpl['warranty_line_fa'] ?? '')), 0, 200);
        $zpl['persian_font_path'] = mb_substr(trim((string) ($zpl['persian_font_path'] ?? '')), 0, 512);
        $zpl['description_font_size'] = max(18, min(48, (int) ($zpl['description_font_size'] ?? 32)));
        $zpl['warranty_font_size'] = max(16, min(40, (int) ($zpl['warranty_font_size'] ?? 28)));
        foreach (['margin_top_mm', 'margin_bottom_mm', 'margin_left_mm', 'margin_right_mm'] as $marginKey) {
            $zpl[$marginKey] = max(0, min(25, (float) ($zpl[$marginKey] ?? 0)));
        }

        return $zpl;
    }
}
