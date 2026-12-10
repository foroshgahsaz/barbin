<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_import_batches', function (Blueprint $table) {
            $table->string('warehouse_purpose', 16)->nullable()->after('stored_path');
        });

        Schema::table('finance_inventory_imports', function (Blueprint $table) {
            $table->foreignId('inventory_import_batch_id')->nullable()->unique()->after('line_count')
                ->constrained('inventory_import_batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('finance_inventory_imports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_import_batch_id');
        });

        Schema::table('inventory_import_batches', function (Blueprint $table) {
            $table->dropColumn('warehouse_purpose');
        });
    }
};