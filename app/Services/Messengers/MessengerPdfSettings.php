<?php

namespace App\Services\Messengers;

use App\Models\Messenger;
use App\Models\SystemSetting;

final class MessengerPdfSettings
{
    public const GROUP = 'messenger_pdf';

    public const DEFAULT_OUTBOUND_MESSAGE = <<<'TXT'
حواله خروج {receipt_number}
مقصد: {destination}
راننده: {driver_name} — پلاک: {vehicle_plate}
تعداد کارتن: {carton_count}
TXT;

    public static function catalogImageMaxWidth(): int
    {
        return max(400, (int) self::get('catalog_image_max_width', config('barbin.pdf.messenger.catalog_image_max_width', 1600)));
    }

    public static function catalogImageQuality(): int
    {
        return max(50, min(100, (int) self::get('catalog_image_quality', config('barbin.pdf.messenger.catalog_image_quality', 88))));
    }

    public static function catalogMaxImageDpi(): int
    {
        return max(96, (int) self::get('catalog_max_image_dpi', config('barbin.pdf.messenger.catalog_max_image_dpi', 320)));
    }

    public static function maxDocumentBytes(): int
    {
        return max(1_048_576, (int) self::get('max_document_bytes', config('barbin.messenger.max_document_bytes', 8_388_608)));
    }

    public static function outboundAutoEnabled(): bool
    {
        return self::get('outbound_auto_enabled', '0') === '1';
    }

    public static function outboundMessengerId(): ?int
    {
        $id = (int) self::get('outbound_messenger_id', '0');

        return $id > 0 ? $id : null;
    }

    public static function outboundMessageTemplate(): string
    {
        $template = trim((string) self::get('outbound_message_template', ''));

        return $template !== '' ? $template : self::DEFAULT_OUTBOUND_MESSAGE;
    }

    public static function resolveOutboundMessenger(): ?Messenger
    {
        if (! self::outboundAutoEnabled()) {
            return null;
        }

        $id = self::outboundMessengerId();
        if ($id === null) {
            return null;
        }

        return Messenger::query()
            ->whereKey($id)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public static function saveFromForm(array $state): void
    {
        SystemSetting::putValue(self::GROUP, 'catalog_image_max_width', (string) max(400, (int) ($state['catalog_image_max_width'] ?? 1600)));
        SystemSetting::putValue(self::GROUP, 'catalog_image_quality', (string) max(50, min(100, (int) ($state['catalog_image_quality'] ?? 88))));
        SystemSetting::putValue(self::GROUP, 'catalog_max_image_dpi', (string) max(96, (int) ($state['catalog_max_image_dpi'] ?? 320)));
        SystemSetting::putValue(self::GROUP, 'max_document_bytes', (string) max(1_048_576, (int) ($state['max_document_bytes'] ?? 8_388_608)));
        SystemSetting::putValue(self::GROUP, 'outbound_auto_enabled', ! empty($state['outbound_auto_enabled']) ? '1' : '0');
        SystemSetting::putValue(self::GROUP, 'outbound_messenger_id', (string) max(0, (int) ($state['outbound_messenger_id'] ?? 0)));
        SystemSetting::putValue(self::GROUP, 'outbound_message_template', (string) ($state['outbound_message_template'] ?? ''));
    }

    public static function applyRuntimeConfig(): void
    {
        config([
            'barbin.pdf.messenger.catalog_image_max_width' => self::catalogImageMaxWidth(),
            'barbin.pdf.messenger.catalog_image_quality' => self::catalogImageQuality(),
            'barbin.pdf.messenger.catalog_max_image_dpi' => self::catalogMaxImageDpi(),
            'barbin.messenger.max_document_bytes' => self::maxDocumentBytes(),
        ]);
    }

    private static function get(string $key, mixed $default): mixed
    {
        return SystemSetting::getValue(self::GROUP, $key, $default);
    }
}