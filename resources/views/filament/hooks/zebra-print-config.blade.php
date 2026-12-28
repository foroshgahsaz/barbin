@php
    $labelCfg = app(\App\Services\Warehouse\BarcodeLabelSettingsService::class)->get();
    $printerName = (string) ($labelCfg['fields']['zpl_printer_name'] ?? config('barbin.zpl.qz_printer_name', ''));
@endphp
<script>
    window.barbinZebraConfig = {
        printerName: @json($printerName),
        jobUrlBase: @json(url('/warehouse/labels/zpl/job/')),
        printedUrlBase: @json(url('/warehouse/labels/zpl/job/')),
    };
</script>
<meta name="csrf-token" content="{{ csrf_token() }}">