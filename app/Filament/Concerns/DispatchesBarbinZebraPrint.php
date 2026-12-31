<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;

trait DispatchesBarbinZebraPrint
{
    /**
     * @param  array{token: string, count: int, delivery?: string, inline_zpl?: ?string, warnings?: list<string>}  $result
     */
    protected function dispatchBarbinZebraPrintJob(array $result, string $title): void
    {
        if (($result['delivery'] ?? '') === 'inline' && filled($result['inline_zpl'] ?? null)) {
            $payload = json_encode([
                'token' => $result['token'],
                'zpl' => $result['inline_zpl'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $this->js('window.barbinZebraPrintInline('.$payload.')');
        } else {
            $token = $result['token'];
            $this->js("window.barbinZebraPrintFromToken('{$token}')");
        }

        $body = "تعداد برچسب: {$result['count']} — در حال ارسال به QZ Tray…";
        $warnings = $result['warnings'] ?? [];
        if ($warnings !== []) {
            $body .= "\n\nردیف‌های ردشده:\n".implode("\n", array_slice($warnings, 0, 5));
            if (count($warnings) > 5) {
                $body .= "\n… و ".(count($warnings) - 5).' مورد دیگر';
            }
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->success()
            ->send();
    }
}