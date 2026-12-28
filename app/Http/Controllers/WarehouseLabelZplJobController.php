<?php

namespace App\Http\Controllers;

use App\Services\Warehouse\CartonLabelPrintService;
use App\Support\Warehouse\LabelZplPrintJob;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WarehouseLabelZplJobController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        abort_unless($request->user() !== null, 403);
        abort_unless($request->user()->can('warehouse.labels'), 403);

        $job = LabelZplPrintJob::pull($token);
        if ($job === null || (int) $job['user_id'] !== (int) $request->user()->id) {
            abort(404);
        }

        return response($job['zpl'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function markPrinted(Request $request, string $token, CartonLabelPrintService $printService): Response
    {
        abort_unless($request->user() !== null, 403);
        abort_unless($request->user()->can('warehouse.labels'), 403);

        $job = LabelZplPrintJob::resolveForMarking($token, (int) $request->user()->id);
        if ($job === null) {
            abort(404, 'درخواست چاپ منقضی یا پیدا نشد. صفحه را رفرش کنید و دوباره چاپ Zebra بزنید.');
        }

        if ($job['carton_unit_ids'] === []) {
            abort(422, 'این چاپ به هیچ سریالی وصل نیست؛ migrate و deploy آخر را بررسی کنید.');
        }

        try {
            $count = $printService->markCartonUnitsLabelPrinted($job['carton_unit_ids'], $request->user());
        } catch (\Throwable $e) {
            report($e);
            abort(500, 'ستون label_printed_at یا migrate انبار را اجرا کنید: php artisan migrate');
        }
        LabelZplPrintJob::forget($token);

        return response()->json([
            'ok' => true,
            'marked' => $count,
        ]);
    }
}