<x-filament-panels::page>
    @push('styles')
        <style>
            .branding-partner-logos-repeater ul > .grid,
            .branding-partner-logos-repeater ul > [x-sortable] {
                display: flex !important;
                flex-wrap: wrap !important;
                justify-content: space-between !important;
                gap: 1rem 1.25rem;
                width: 100%;
            }

            .branding-partner-logos-repeater .fi-fo-repeater-item {
                flex: 0 0 calc(50% - 0.75rem);
                max-width: calc(50% - 0.75rem);
                width: calc(50% - 0.75rem);
                margin: 0;
            }

            @media (max-width: 1024px) {
                .branding-partner-logos-repeater .fi-fo-repeater-item {
                    flex: 0 0 100%;
                    max-width: 100%;
                    width: 100%;
                }
            }
        </style>
    @endpush

    <form wire:submit="save">
        {{ $this->form }}
        <div class="mt-4">
            <x-filament::button type="submit">ذخیره</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>