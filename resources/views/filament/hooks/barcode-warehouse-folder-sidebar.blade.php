@php
    use App\Support\Filament\BarcodeWarehouseFolderNav;

    $folders = BarcodeWarehouseFolderNav::folderItems();
@endphp

@if ($folders !== [])
    <nav class="barbin-folder-nav" aria-label="زیرمنوی بارکد انبار">
        <div class="barbin-folder-nav__heading">
            <span>{{ BarcodeWarehouseFolderNav::NAVIGATION_GROUP }}</span>
            <x-filament::icon icon="heroicon-m-chevron-down" class="barbin-folder-nav__chevron" />
        </div>

        <div class="barbin-folder-nav__list">
            @foreach ($folders as $folder)
                <a
                    href="{{ $folder['url'] }}"
                    @class(['barbin-folder-item', 'is-active' => $folder['active']])
                    wire:navigate
                >
                    <span class="barbin-folder-item__label">
                        <x-filament::icon :icon="$folder['icon']" class="barbin-folder-item__icon" />
                        {{ $folder['label'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </nav>
@endif