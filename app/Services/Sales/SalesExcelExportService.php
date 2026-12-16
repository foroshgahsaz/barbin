<?php

namespace App\Services\Sales;

use App\Models\SalesFile;
use App\Support\SalesOutputFilter;
use App\Support\StockDisplay;
use App\Support\StoragePaths;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SalesExcelExportService
{
    public function export(SalesFile $salesFile, ?SalesCustomerOutputOptions $options = null): string
    {
        $options ??= SalesCustomerOutputOptions::fromSalesFile($salesFile);

        $salesFile->loadMissing('items');

        if ($options->showStock) {
            app(SalesFileInventorySyncService::class)->sync($salesFile);
            $salesFile->load('items');
        }

        $resolved = SalesOutputFilter::resolveForOutput($salesFile->items);
        $exportItems = $resolved['items'];
        if ($exportItems === []) {
            throw new \RuntimeException('خروجی Excel خالی است — فایل فروش ردیفی ندارد.');
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $headers = ['ردیف', 'کد کالا', 'شرح کالا', 'واحد کالا'];
        if ($options->showPrice) {
            $headers[] = 'مبلغ';
        }
        if ($options->showStock) {
            $headers[] = 'موجودی';
        }
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($exportItems as $item) {
            $values = [
                $item->row_number,
                $item->product_code,
                $item->description,
                $item->unit,
            ];
            if ($options->showPrice) {
                $values[] = $item->price;
            }
            if ($options->showStock) {
                $values[] = StockDisplay::quantityForDisplay(
                    $item->stock_quantity !== null ? (float) $item->stock_quantity : null,
                    $item->stock_status,
                );
            }
            $sheet->fromArray($values, null, 'A'.$row);
            $row++;
        }

        $relative = 'sales-exports/'.$salesFile->id.'/'.uniqid('export_', true).'.xlsx';
        $temp = tempnam(sys_get_temp_dir(), 'barbin_xlsx_');
        (new Xlsx($spreadsheet))->save($temp);
        StoragePaths::putGeneratedFile($relative, (string) file_get_contents($temp));
        @unlink($temp);

        $options->applyToSalesFile($salesFile);
        $salesFile->update([
            'output_excel_path' => $relative,
            'meta' => $salesFile->meta,
        ]);

        return $relative;
    }
}