<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('purpose', 16)->default('standard')->after('is_central');
        });

        Schema::create('catalog_product_carton_contents', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 64);
            $table->string('half_role', 16);
            $table->timestamps();
            $table->unique(['product_code', 'half_role'], 'carton_contents_code_role_unique');
        });

        Schema::create('catalog_product_carton_content_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_product_carton_content_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('component_name', 128);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('scan_code', 64)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('carton_units', function (Blueprint $table) {
            $table->string('content_status', 16)->default('unchecked')->after('status');
            $table->foreignId('superseded_by_carton_unit_id')
                ->nullable()
                ->after('warehouse_outbound_receipt_id')
                ->constrained('carton_units')
                ->nullOnDelete();
        });

        Schema::create('carton_content_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('replacement_carton_unit_id')->nullable()->constrained('carton_units')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('inspection_type', 24);
            $table->string('result', 16);
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
        });

        Schema::create('carton_content_inspection_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_content_inspection_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('component_name', 128);
            $table->unsignedSmallInteger('expected_quantity');
            $table->unsignedSmallInteger('actual_quantity');
            $table->unsignedSmallInteger('removed_quantity')->default(0);
            $table->timestamps();
        });

        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->timestamp('incomplete_outbound_approved_at')->nullable()->after('shipped_at');
            $table->foreignId('incomplete_outbound_approved_by')->nullable()->after('incomplete_outbound_approved_at')->constrained('users')->nullOnDelete();
        });

        \App\Models\Warehouse::query()->updateOrCreate(
            ['code' => 'NQ'],
            [
                'name' => 'انبار ناقصی',
                'is_central' => false,
                'purpose' => 'incomplete',
                'is_active' => true,
                'sort_order' => 99,
            ],
        );
    }

    public function down(): void
    {
        Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('incomplete_outbound_approved_by');
            $table->dropColumn('incomplete_outbound_approved_at');
        });

        Schema::dropIfExists('carton_content_inspection_lines');
        Schema::dropIfExists('carton_content_inspections');

        Schema::table('carton_units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('superseded_by_carton_unit_id');
            $table->dropColumn('content_status');
        });

        Schema::dropIfExists('catalog_product_carton_content_lines');
        Schema::dropIfExists('catalog_product_carton_contents');

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });
    }
};