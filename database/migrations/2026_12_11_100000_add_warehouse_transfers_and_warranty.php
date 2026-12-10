<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_transfer_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 64)->unique();
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('draft');
            $table->timestamp('transferred_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_transfer_receipt_id')->constrained()->cascadeOnDelete();
            $table->string('product_code', 64);
            $table->string('description')->nullable();
            $table->unsignedInteger('quantity_expected')->default(0);
            $table->unsignedInteger('quantity_scanned')->default(0);
            $table->timestamps();
            $table->index(['warehouse_transfer_receipt_id', 'product_code'], 'xfer_lines_rcpt_code_idx');
        });

        Schema::table('carton_units', function (Blueprint $table) {
            $table->string('warranty_code', 32)->nullable()->unique()->after('shipped_at');
            $table->string('warranty_customer_mobile', 16)->nullable()->after('warranty_code');
            $table->timestamp('warranty_activated_at')->nullable()->after('warranty_customer_mobile');
        });

        Schema::table('carton_unit_events', function (Blueprint $table) {
            $table->foreignId('warehouse_transfer_receipt_id')->nullable()->after('warehouse_outbound_receipt_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('carton_unit_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_transfer_receipt_id');
        });

        Schema::table('carton_units', function (Blueprint $table) {
            $table->dropColumn(['warranty_code', 'warranty_customer_mobile', 'warranty_activated_at']);
        });

        Schema::dropIfExists('warehouse_transfer_lines');
        Schema::dropIfExists('warehouse_transfer_receipts');
    }
};