@php
    use App\Support\Filament\OutlookShell;

    $tabs = OutlookShell::menuTabs();
    $quickActions = OutlookShell::ribbonQuickActions();
    $createAction = OutlookShell::primaryCreateAction();
@endphp

@if (filament()->auth()->check())
    <div class="barbin-outlook-chrome">
        <div class="barbin-outlook-tabs">
            @foreach ($tabs as $tab)
                <a
                    href="{{ $tab['url'] }}"
                    @class(['barbin-outlook-tab', 'is-active' => $tab['active']])
                    wire:navigate
                >{{ $tab['label'] }}</a>
            @endforeach
        </div>

        <div class="barbin-outlook-toolbar">
            @if ($createAction)
                <a href="{{ $createAction['url'] }}" class="barbin-outlook-toolbar__create" wire:navigate>
                    {{ $createAction['label'] }}
                </a>
            @endif

            <div class="barbin-outlook-toolbar__actions">
                @foreach ($quickActions as $action)
                    <a href="{{ $action['url'] }}" class="barbin-outlook-toolbar__link" wire:navigate>
                        {{ $action['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
