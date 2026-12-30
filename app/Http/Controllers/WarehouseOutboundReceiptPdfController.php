<?php

namespace App\Http\Controllers;

use App\Enums\WarehouseReceiptStatus;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Warehouse\OutboundReceiptPdfGenerator;
use Illuminate\Http\Request;

class WarehouseOutboundReceiptPdfController extends Controller
{
    public function __invoke(Request $request, WarehouseOutboundReceipt $receipt, OutboundReceiptPdfGenerator $pdf)
    {
        abort_unless($request->user()?->can('warehouse.outbound'), 403);
        abort_unless($receipt->status === WarehouseReceiptStatus::Completed, 404);

        $binary = $pdf->render($receipt);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="outbound-'.$receipt->receipt_number.'.pdf"',
        ]);
    }
}
