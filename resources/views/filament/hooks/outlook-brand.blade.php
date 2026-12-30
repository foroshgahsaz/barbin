@php
    $user = filament()->auth()->user();
    $settingsUrl = \App\Filament\Pages\InventorySettingsPage::getUrl();
    $auditUrl = \App\Filament\Resources\AuditLogResource::canViewAny()
        ? \App\Filament\Resources\AuditLogResource::getUrl()
        : null;
@endphp

@if (filament()->auth()->check())
    <a href="{{ filament()->getHomeUrl() ?? url('/admin') }}" class="barbin-outlook-brand" wire:navigate>
        Barbin
    </a>

    @if ($user)
        <span class="barbin-outlook-user" title="{{ $user->email }}">{{ $user->email }}</span>
    @endif

    <a href="{{ $settingsUrl }}" class="barbin-outlook-top-icon" title="تنظیمات" aria-label="تنظیمات" wire:navigate>
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M8.2 2.8h3.6l.4 1.7c.4.1.8.3 1.2.6l1.6-.7 1.8 1.8-.7 1.6c.2.4.4.8.6 1.2l1.7.4v3.6l-1.7.4c-.1.4-.3.8-.6 1.2l.7 1.6-1.8 1.8-1.6-.7c-.4.2-.8.4-1.2.6l-.4 1.7H8.2l-.4-1.7c-.4-.1-.8-.3-1.2-.6l-1.6.7-1.8-1.8.7-1.6c-.2-.4-.4-.8-.6-1.2L1.6 11.4V7.8l1.7-.4c.1-.4.3-.8.6-1.2l-.7-1.6 1.8-1.8 1.6.7c.4-.2.8-.4 1.2-.6l.4-1.7Z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>
            <circle cx="10" cy="10" r="2.3" stroke="currentColor" stroke-width="1.3"/>
        </svg>
    </a>

    @if ($auditUrl)
        <a href="{{ $auditUrl }}" class="barbin-outlook-top-icon" title="لاگ سیستم" aria-label="لاگ سیستم" wire:navigate>
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M10 3.2a4.4 4.4 0 0 0-4.4 4.4v2.1L4.2 12h11.6l-1.4-2.3V7.6A4.4 4.4 0 0 0 10 3.2Z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>
                <path d="M8.2 14.2a1.8 1.8 0 0 0 3.6 0" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
        </a>
    @endif
@endif
