<?php

namespace App\Services\Messengers;

use App\Enums\DeliveryStatus;
use App\Models\DeliveryLog;
use App\Models\User;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Logs\AdminErrorLogger;
use App\Services\Warehouse\OutboundReceiptPdfGenerator;
use App\Support\JalaliDate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OutboundReceiptMessengerService
{
    public function queueAfterIssue(WarehouseOutboundReceipt $receipt, User $user): void
    {
        if (! MessengerPdfSettings::resolveOutboundMessenger()) {
            return;
        }

        \App\Jobs\SendOutboundReceiptMessengerJob::dispatch($receipt->id, $user->id);
    }

    public function deliver(int $receiptId, int $userId): void
    {
        $messenger = MessengerPdfSettings::resolveOutboundMessenger();
        if (! $messenger) {
            return;
        }

        $receipt = WarehouseOutboundReceipt::query()->with(['warehouse', 'lines', 'cartonUnits'])->find($receiptId);
        $user = User::query()->find($userId);
        if (! $receipt || ! $user || $receipt->shipped_at === null) {
            return;
        }

        $idempotencyKey = 'outbound-messenger:'.$receipt->id;

        $existing = DeliveryLog::query()
            ->where('idempotency_key', $idempotencyKey)
            ->where('status', DeliveryStatus::Sent)
            ->exists();

        if ($existing) {
            return;
        }

        $log = DeliveryLog::query()->firstOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'warehouse_outbound_receipt_id' => $receipt->id,
                'user_id' => $user->id,
                'messenger_id' => $messenger->id,
                'channel' => 'messenger:'.$messenger->driver,
                'message_text' => null,
                'status' => DeliveryStatus::Processing,
                'attempts' => 0,
            ],
        );

        $log->increment('attempts');
        $log->update(['status' => DeliveryStatus::Processing, 'messenger_id' => $messenger->id]);

        $message = $this->buildMessage($receipt);
        $log->update(['message_text' => $message]);

        $pdfPath = null;

        try {
            $pdfBinary = app(OutboundReceiptPdfGenerator::class)->render($receipt);
            $relative = 'temp/messenger-outbound/'.Str::slug($receipt->receipt_number).'-'.$receipt->id.'.pdf';
            Storage::disk('local')->put($relative, $pdfBinary);
            $pdfPath = Storage::disk('local')->path($relative);

            $maxBytes = MessengerPdfSettings::maxDocumentBytes();
            if (filesize($pdfPath) > $maxBytes) {
                throw new \RuntimeException('حجم PDF حواله از سقف ارسال پیام‌رسان ('.$this->faBytes($maxBytes).') بیشتر است.');
            }

            $filename = 'outbound-'.preg_replace('/[^\w\-]+/u', '_', $receipt->receipt_number).'.pdf';

            $result = app(MessengerManager::class)->driver($messenger)->sendToChannel(
                (string) $messenger->channel_id,
                $message,
                $pdfPath,
                $filename,
            );

            if ($result['success'] ?? false) {
                $messenger->update(['last_success_at' => now(), 'last_error' => null]);
                $log->update([
                    'status' => DeliveryStatus::Sent,
                    'external_message_id' => $result['message_id'] ?? null,
                    'response_payload' => $result['raw'] ?? null,
                    'error_message' => null,
                ]);

                return;
            }

            $error = $result['error'] ?? 'ارسال ناموفق';
            $messenger->update(['last_error' => $error]);
            $log->update([
                'status' => DeliveryStatus::Failed,
                'error_message' => $error,
                'response_payload' => $result['raw'] ?? null,
            ]);
            AdminErrorLogger::record('outbound.messenger', $error, context: [
                'receipt_id' => $receipt->id,
                'messenger_id' => $messenger->id,
            ]);
        } catch (\Throwable $e) {
            $messenger->update(['last_error' => $e->getMessage()]);
            $log->update([
                'status' => DeliveryStatus::Failed,
                'error_message' => $e->getMessage(),
            ]);
            AdminErrorLogger::record('outbound.messenger', $e->getMessage(), context: [
                'receipt_id' => $receipt->id,
                'messenger_id' => $messenger->id,
            ]);
        } finally {
            if ($pdfPath !== null && is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    private function buildMessage(WarehouseOutboundReceipt $receipt): string
    {
        $cartonCount = $receipt->cartonUnits()->whereNotNull('shipped_at')->count();
        if ($cartonCount === 0) {
            $cartonCount = $receipt->cartonUnits()->count();
        }

        $replacements = [
            '{receipt_number}' => (string) $receipt->receipt_number,
            '{destination}' => (string) ($receipt->destination ?: '—'),
            '{driver_name}' => (string) ($receipt->driver_name ?: '—'),
            '{vehicle_plate}' => (string) ($receipt->vehicle_plate ?: '—'),
            '{warehouse}' => (string) ($receipt->warehouse?->name ?: '—'),
            '{carton_count}' => (string) $cartonCount,
            '{shipped_date}' => $receipt->shipped_at
                ? JalaliDate::format($receipt->shipped_at, 'Y/m/d H:i')
                : '—',
        ];

        return strtr(MessengerPdfSettings::outboundMessageTemplate(), $replacements);
    }

    private function faBytes(int $bytes): string
    {
        if ($bytes >= 1_048_576) {
            return round($bytes / 1_048_576, 1).' مگابایت';
        }

        return round($bytes / 1024).' کیلوبایت';
    }
}