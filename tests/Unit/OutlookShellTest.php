<?php

namespace Tests\Unit;

use App\Support\Filament\OutlookShell;
use PHPUnit\Framework\TestCase;

class OutlookShellTest extends TestCase
{
    public function test_icon_for_known_navigation_group(): void
    {
        $this->assertSame('heroicon-o-qr-code', OutlookShell::iconForGroup('بارکد انبار'));
    }

    public function test_icon_fallback_for_unknown_group(): void
    {
        $this->assertSame('heroicon-o-folder', OutlookShell::iconForGroup('گروه ناشناخته'));
    }
}