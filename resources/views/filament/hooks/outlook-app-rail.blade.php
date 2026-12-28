@php
    use App\Support\Filament\OutlookShell;

    $modules = OutlookShell::railModules();
    $activeModule = OutlookShell::activeModuleKey();
@endphp

@if (filament()->auth()->check() && $modules !== [])
    <aside id="barbin-app-rail" class="barbin-app-rail" aria-label="سرمنو">
        @foreach ($modules as $module)
            <a
                href="{{ $module['first_url'] ?? '#' }}"
                class="barbin-app-rail__btn {{ $activeModule === $module['key'] ? 'is-active' : '' }}"
                data-barbin-nav-group="{{ $module['key'] }}"
                title="{{ $module['label'] }}"
                aria-label="{{ $module['label'] }}"
            >
                <x-filament::icon :icon="$module['icon']" class="barbin-app-rail__icon" />
            </a>
        @endforeach
    </aside>
@endif