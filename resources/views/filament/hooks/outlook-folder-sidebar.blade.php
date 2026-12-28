@php
    use App\Support\Filament\OutlookShell;

    $moduleKey = OutlookShell::activeModuleKey();
    $folders = OutlookShell::folderItems($moduleKey);
    $heading = OutlookShell::moduleAccountHeading($moduleKey);
@endphp

<nav class="barbin-folder-nav" aria-label="زیرمنو">
    <div class="barbin-folder-nav__heading">
        <span>{{ $heading }}</span>
        <x-filament::icon icon="heroicon-m-chevron-down" class="barbin-folder-nav__chevron" />
    </div>

    <div class="barbin-folder-nav__list">
        @forelse ($folders as $folder)
            <a
                href="{{ $folder['url'] }}"
                @class([
                    'barbin-folder-item',
                    'is-active' => $folder['active'],
                ])
                wire:navigate
            >
                <span class="barbin-folder-item__label">
                    <x-filament::icon :icon="$folder['icon']" class="barbin-folder-item__icon" />
                    {{ $folder['label'] }}
                </span>
            </a>
        @empty
            <div class="barbin-folder-item barbin-folder-item--empty">موردی برای نمایش نیست</div>
        @endforelse
    </div>
</nav>