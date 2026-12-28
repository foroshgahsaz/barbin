@php
    use App\Support\Filament\OutlookShell;

    $railEntries = OutlookShell::railEntries();
@endphp

@if (filament()->auth()->check() && $railEntries !== [])
    <aside id="barbin-app-rail" class="barbin-app-rail" aria-label="گروه‌های منو">
        @foreach ($railEntries as $entry)
            <button
                type="button"
                class="barbin-app-rail__btn"
                data-barbin-nav-group="{{ $entry['key'] }}"
                title="{{ $entry['label'] }}"
                aria-label="{{ $entry['label'] }}"
            >
                <x-filament::icon :icon="$entry['icon']" class="barbin-app-rail__icon" />
            </button>
        @endforeach
    </aside>
@endif