@php
    use App\Support\Filament\OutlookShell;

    $tabs = OutlookShell::menuTabs();
    $quickActions = OutlookShell::ribbonQuickActions();
@endphp

<div class="barbin-outlook-chrome">
    <div class="barbin-outlook-tabs">
        @foreach ($tabs as $tab)
            @if (($tab['url'] ?? '#') === '#')
                <span @class(['barbin-outlook-tab', 'is-disabled' => true])>{{ $tab['label'] }}</span>
            @else
                <a
                    href="{{ $tab['url'] }}"
                    @class(['barbin-outlook-tab', 'is-active' => $tab['active']])
                    wire:navigate
                >{{ $tab['label'] }}</a>
            @endif
        @endforeach
    </div>

    <div class="barbin-outlook-toolbar">
        <div class="barbin-outlook-toolbar__actions">
            @foreach ($quickActions as $action)
                <a href="{{ $action['url'] }}" class="barbin-outlook-toolbar__link" wire:navigate>
                    {{ $action['label'] }}
                </a>
            @endforeach
        </div>
    </div>
</div>