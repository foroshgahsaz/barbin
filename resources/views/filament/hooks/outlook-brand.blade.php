@if (filament()->auth()->check())
    <a href="{{ filament()->getHomeUrl() ?? url('/admin') }}" class="barbin-outlook-brand" wire:navigate>
        Barbin
    </a>
@endif
