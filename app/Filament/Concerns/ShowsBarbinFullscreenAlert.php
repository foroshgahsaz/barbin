<?php

namespace App\Filament\Concerns;

trait ShowsBarbinFullscreenAlert
{
    protected function showBarbinFullscreenAlert(string $title, string $body): void
    {
        $payload = json_encode(
            ['title' => $title, 'body' => $body],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        );

        $this->js('window.dispatchEvent(new CustomEvent("barbin-fullscreen-alert", { detail: '.$payload.' }))');
        $this->dispatch('barbin-fullscreen-alert', title: $title, body: $body);
    }
}