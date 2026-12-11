<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->string('destination', 255)->nullable()->after('notes');
        });

        if (Schema::hasTable('barcode_label_settings')) {
            DB::table('barcode_label_settings')
                ->where('cols', 3)
                ->where('rows', 8)
                ->update(['cols' => 2, 'rows' => 5]);
        }
    }

    public function down(): void
    {
        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->dropColumn('destination');
        });
    }
};