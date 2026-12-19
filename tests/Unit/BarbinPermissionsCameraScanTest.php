<?php

namespace Tests\Unit;

use App\Support\BarbinPermissions;
use PHPUnit\Framework\TestCase;

class BarbinPermissionsCameraScanTest extends TestCase
{
    public function test_scan_camera_permission_is_registered(): void
    {
        $this->assertArrayHasKey('warehouse.scan_camera', BarbinPermissions::labels());
        $this->assertSame('اسکن با دوربین موبایل', BarbinPermissions::label('warehouse.scan_camera'));
        $this->assertContains('warehouse.scan_camera', BarbinPermissions::names());
    }
}