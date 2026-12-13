<?php

namespace App\Services\Sales;

use App\Models\SalesFile;
use App\Support\SalesOutputFilter;
use App\Support\StoragePaths;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SalesExcelExportService
{
    public function export(SalesFile $salesFile): string
    {
        $salesFile->loadMissing('items');

        $resolved = SalesOutputFilter::resolveForOutput($salesFile->items);
        $exportItems = $resolved['items'];
        if ($exportItems === []) {
            throw new \RuntimeException('خروجی Excel خالی است — فایل فروش ردیفی ندارد.');
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $headers = ['ردیف', 'کد کالا', 'شرح کالا', 'واحد کالا', 'مبلغ'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($exportItems as $item) {
            $sheet->fromArray([
                $item->row_number,
                $item->product_code,
                $item->description,
                $item->unit,
                $item->price,
            ], null, 'A'.$row);
            $row++;
        }

        $relative = 'sales-exports/'.$salesFile->id.'/'.uniqid('export_', true).'.xlsx';
        $temp = tempnam(sys_get_temp_dir(), 'barbin_xlsx_');
        (new Xlsx($spreadsheet))->save($temp);
        StoragePaths::putGeneratedFile($relative, (string) file_get_contents($temp));
        @unlink($temp);

        $salesFile->update(['output_excel_path' => $relative]);

        return $relative;
    }
}