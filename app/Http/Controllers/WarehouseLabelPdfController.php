<?php

namespace App\Http\Controllers;

use App\Support\WarehouseLabelStorage;
use Illuminate\Http\Request;

class WarehouseLabelPdfController extends Controller
{
    public function __invoke(Request $request, string $token)
    {
        abort_unless($request->user() !== null, 403);
        abort_unless($request->user()->can('warehouse.labels'), 403);

        $relative = decrypt($token);
        if (! str_starts_with($relative, 'warehouse-labels/') && ! str_starts_with($relative, 'mpdf-fallback://')) {
            abort(404);
        }

        $absolute = WarehouseLabelStorage::absolute($relative);
        if ($absolute === null) {
            abort(404);
        }

        return response()->file($absolute, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="barcode-labels.pdf"',
        ]);
    }
}