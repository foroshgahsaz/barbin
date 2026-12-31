<?php

namespace App\Filament\Concerns;

trait ShowsBarbinFullscreenAlert
{
    protected function showBarbinFullscreenAlert(string $title, string $body): void
    {
        $this->dispatch('barbin-fullscreen-alert', title: $title, body: $body);
    }
}