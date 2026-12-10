<?php

namespace App\Http\Controllers;

use App\Support\StoragePaths;
use Illuminate\Http\Request;

class WarehouseLabelPdfController extends Controller
{
    public function __invoke(Request $request, string $token)
    {
        abort_unless($request->user() !== null, 403);
        abort_unless($request->user()->can('warehouse.labels'), 403);

        $relative = decrypt($token);
        if (! str_starts_with($relative, 'warehouse-labels/')) {
            abort(404);
        }

        $absolute = StoragePaths::absolutePath($relative);
        if (! is_file($absolute)) {
            abort(404);
        }

        return response()->file($absolute, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="barcode-labels.pdf"',
        ]);
    }
}