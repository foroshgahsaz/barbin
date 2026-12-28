@php
    $labelCfg = app(\App\Services\Warehouse\BarcodeLabelSettingsService::class)->get();
    $printerName = (string) ($labelCfg['fields']['zpl_printer_name'] ?? config('barbin.zpl.qz_printer_name', ''));
@endphp
<script>
    window.barbinZebraConfig = {
        printerName: @json($printerName),
        jobUrlTemplate: @json(route('warehouse.labels.zpl.job', ['token' => '__TOKEN__'])),
        printedUrlTemplate: @json(route('warehouse.labels.zpl.job.printed', ['token' => '__TOKEN__'])),
    };
</script>
<meta name="csrf-token" content="{{ csrf_token() }}">