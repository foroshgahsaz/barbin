<?php

namespace Tests\Unit;

use App\Enums\WarehouseReceiptStatus;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseOutboundReceipt;
use App\Support\Warehouse\OutboundDestinationOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutboundDestinationOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_returns_matching_previous_destinations(): void
    {
        $warehouse = Warehouse::query()->create([
            'code' => 'W1',
            'name' => 'تست',
            'is_central' => true,
            'is_active' => true,
        ]);
        $user = User::factory()->create();

        foreach (['مشتری تهران', 'شعبه اصفهان', 'مشتری شیراز', 'مشتری تهران'] as $index => $destination) {
            WarehouseOutboundReceipt::query()->create([
                'receipt_number' => 'OUT-T-'.$index,
                'warehouse_id' => $warehouse->id,
                'created_by' => $user->id,
                'status' => WarehouseReceiptStatus::Draft,
                'destination' => $destination,
            ]);
        }

        $results = OutboundDestinationOptions::search('مشتری');

        $this->assertCount(2, $results);
        $this->assertArrayHasKey('مشتری تهران', $results);
        $this->assertArrayHasKey('مشتری شیراز', $results);
        $this->assertArrayNotHasKey('شعبه اصفهان', $results);
    }

    public function test_normalize_trims_and_rejects_blank(): void
    {
        $this->assertSame('انبار فرعی', OutboundDestinationOptions::normalize('  انبار فرعی  '));
        $this->assertNull(OutboundDestinationOptions::normalize('   '));
        $this->assertNull(OutboundDestinationOptions::normalize(null));
    }
}
