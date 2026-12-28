<?php

namespace App\Http\Controllers;

use App\Services\Warehouse\CartonLabelZplGenerator;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WarehouseLabelZplSampleController extends Controller
{
    public function __invoke(Request $request, CartonLabelZplGenerator $generator): Response
    {
        abort_unless($request->user() !== null, 403);
        abort_unless($request->user()->can('warehouse.labels'), 403);

        $zpl = $generator->renderSample();
        $dim = $generator->dimensions();

        $filename = sprintf(
            'barbin-zebra-gk888t-sample-%dx%dmm.zpl',
            (int) $dim['width_mm'],
            (int) $dim['height_mm'],
        );

        return response($zpl, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Barbin-Zpl-Width-Dots' => (string) $dim['width_dots'],
            'X-Barbin-Zpl-Height-Dots' => (string) $dim['height_dots'],
        ]);
    }
}