@php
    /** @var \App\Models\CatalogProduct|null $record */
    $record = $getRecord();
    $rel = $record?->image?->thumbnail_path ?: $record?->image?->file_path;
    $src = filled($rel) ? \App\Support\MediaPath::browserUrl($rel) : null;
@endphp

@if($src)
    <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
        <img src="{{ $src }}" alt="" class="mx-auto max-h-48 max-w-full object-contain" loading="lazy">
    </div>
@else
    <p class="text-sm text-gray-500">تصویری ثبت نشده است.</p>
@endif