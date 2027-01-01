<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Enums\CartonUnitStatus;
use App\Enums\DeliveryStatus;
use App\Enums\WarehouseReceiptStatus;
use App\Models\CartonUnit;
use App\Models\DeliveryLog;
use App\Models\Messenger;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundLine;
use App\Models\WarehouseOutboundReceipt;
use App\Services\Messengers\MessengerPdfSettings;
use App\Services\Messengers\OutboundReceiptMessengerService;
use App\Services\Warehouse\OutboundScanService;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OutboundReceiptMessengerTest extends TestCase
{
    use RefreshDatabase;

    public function test_deliver_posts_pdf_to_bale_channel(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => ['message_id' => 99]], 200),
        ]);

        [$receipt, $user] = $this->issuedReceipt();

        $messenger = Messenger::query()->create([
            'driver' => 'bale',
            'name' => 'کانال تست',
            'bot_token' => 'test-token',
            'channel_id' => '-1001',
            'is_active' => true,
        ]);

        SystemSetting::putValue(MessengerPdfSettings::GROUP, 'outbound_auto_enabled', '1');
        SystemSetting::putValue(MessengerPdfSettings::GROUP, 'outbound_messenger_id', (string) $messenger->id);

        app(OutboundReceiptMessengerService::class)->deliver($receipt->id, $user->id);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/sendDocument'));

        $log = DeliveryLog::query()->where('warehouse_outbound_receipt_id', $receipt->id)->first();
        $this->assertNotNull($log);
        $this->assertSame(DeliveryStatus::Sent, $log->status);
        $this->assertStringContainsString($receipt->receipt_number, (string) $log->message_text);
    }

    public function test_finish_dispatches_messenger_job_when_enabled(): void
    {
        \Illuminate\Support\Facades\Queue::fake();

        [$receipt, $user, $warehouse] = $this->openReceipt();
        $this->carton($warehouse, 'SKU-M', 'M-1', CartonHalfRole::Single);

        $messenger = Messenger::query()->create([
            'driver' => 'bale',
            'name' => 'بله',
            'bot_token' => 'tok',
            'channel_id' => '@ch',
            'is_active' => true,
        ]);
        SystemSetting::putValue(MessengerPdfSettings::GROUP, 'outbound_auto_enabled', '1');
        SystemSetting::putValue(MessengerPdfSettings::GROUP, 'outbound_messenger_id', (string) $messenger->id);

        $service = app(OutboundScanService::class);
        $service->scanSerial($receipt->fresh(), 'M-1', $user);
        $service->finish($receipt->fresh(), $user, 'راننده', '11الف111');

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendOutboundReceiptMessengerJob::class);
    }

    /**
     * @return array{0: WarehouseOutboundReceipt, 1: User}
     */
    private function issuedReceipt(): array
    {
        [$receipt, $user, $warehouse] = $this->openReceipt('SKU-I');
        $this->carton($warehouse, 'SKU-I', 'I-1', CartonHalfRole::Single);

        $service = app(OutboundScanService::class);
        $service->scanSerial($receipt->fresh(), 'I-1', $user);

        return [$service->finish($receipt->fresh(), $user, 'راننده صدور', '22ب222'), $user];
    }

    /**
     * @return array{0: WarehouseOutboundReceipt, 1: User, 2: Warehouse}
     */
    private function openReceipt(string $productCode = 'SKU-M'): array
    {
        $warehouse = Warehouse::query()->create([
            'code' => 'WM',
            'name' => 'انبار پیام',
            'is_central' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $receipt = WarehouseOutboundReceipt::query()->create([
            'receipt_number' => 'OUT-MSG-1',
            'warehouse_id' => $warehouse->id,
            'created_by' => $user->id,
            'status' => WarehouseReceiptStatus::Draft,
            'destination' => 'تهران',
            'lines_planned' => false,
        ]);
        WarehouseOutboundLine::query()->create([
            'warehouse_outbound_receipt_id' => $receipt->id,
            'product_code' => $productCode,
            'description' => 'تست',
            'quantity_expected' => 1,
        ]);

        return [$receipt, $user, $warehouse];
    }

    private function carton(Warehouse $warehouse, string $code, string $serial, CartonHalfRole $role): void
    {
        CartonUnit::query()->create([
            'serial' => $serial,
            'product_code' => $code,
            'half_role' => $role,
            'warehouse_id' => $warehouse->id,
            'status' => CartonUnitStatus::InStock,
            'received_at' => now(),
        ]);
    }
}