<?php

namespace Tests\Unit;

use App\Enums\CartonHalfRole;
use App\Models\Warehouse;
use App\Services\Warehouse\CartonSerialGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CartonSerialGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_serial_matches_approved_format(): void
    {
        $warehouse = Warehouse::query()->create([
            'code' => 'VR',
            'name' => 'مرکزی',
            'is_central' => true,
            'is_active' => true,
        ]);

        $received = Carbon::parse('2025-01-01 12:00:00');

        $serial = app(CartonSerialGenerator::class)->generate(
            $warehouse,
            CartonHalfRole::Single,
            'IN-2026-0088',
            $received,
        );

        $this->assertMatchesRegularExpression(
            '/^BRB-VR-\d{6}-IN0088-[A-Z0-9]{4}-N$/',
            $serial,
        );
        $this->assertSame(
            app(CartonSerialGenerator::class)->receiptToken('IN-2026-0088'),
            'IN0088',
        );
    }

    public function test_receipt_token_for_in_prefix(): void
    {
        $token = app(CartonSerialGenerator::class)->receiptToken('IN-2026-0088');
        $this->assertSame('IN0088', $token);
    }
}