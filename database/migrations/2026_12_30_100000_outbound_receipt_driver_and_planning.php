<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->string('driver_name', 128)->nullable()->after('destination');
            $table->string('vehicle_plate', 32)->nullable()->after('driver_name');
            $table->boolean('lines_planned')->default(false)->after('vehicle_plate');
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->dropColumn(['driver_name', 'vehicle_plate', 'lines_planned']);
        });
    }
};
