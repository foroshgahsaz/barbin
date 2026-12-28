@php
    use App\Support\Filament\AppModuleRail;

    $modules = AppModuleRail::railModules();
    $activeKey = AppModuleRail::activeModuleKey();
@endphp

@if (filament()->auth()->check() && $modules !== [])
    <aside id="barbin-app-rail" class="barbin-app-rail" aria-label="سرمنو">
        @foreach ($modules as $module)
            <a
                href="{{ $module['url'] }}"
                class="barbin-app-rail__btn {{ $activeKey === $module['key'] ? 'is-active' : '' }}"
                title="{{ $module['label'] }}"
                aria-label="{{ $module['label'] }}"
            >
                <x-filament::icon :icon="$module['icon']" class="barbin-app-rail__icon" />
            </a>
        @endforeach
    </aside>
@endif