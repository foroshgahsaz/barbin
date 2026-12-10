<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('name', 128);
            $table->boolean('is_central')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('catalog_product_packings', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 64)->unique();
            $table->string('packing_type', 16)->default('single');
            $table->unsignedSmallInteger('small_pieces')->nullable();
            $table->unsignedSmallInteger('large_pieces')->nullable();
            $table->boolean('confirmed')->default(false);
            $table->timestamps();
        });

        Schema::create('barcode_label_settings', function (Blueprint $table) {
            $table->id();
            $table->json('fields')->nullable();
            $table->unsignedTinyInteger('cols')->default(3);
            $table->unsignedTinyInteger('rows')->default(8);
            $table->timestamps();
        });

        Schema::create('finance_inventory_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('purpose', 16)->default('periodic');
            $table->boolean('skip_reconciliation')->default(false);
            $table->timestamp('imported_at');
            $table->unsignedInteger('line_count')->default(0);
            $table->timestamps();
        });

        Schema::create('finance_inventory_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finance_inventory_import_id')->constrained()->cascadeOnDelete();
            $table->string('product_code', 64);
            $table->string('description')->nullable();
            $table->decimal('quantity', 14, 2)->default(0);
            $table->timestamps();
            $table->index(['finance_inventory_import_id', 'product_code'], 'fin_inv_lines_import_code_idx');
        });

        Schema::create('warehouse_inbound_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 64)->unique();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('finance_inventory_import_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16)->default('draft');
            $table->timestamp('received_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_inbound_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_inbound_receipt_id')->constrained()->cascadeOnDelete();
            $table->string('product_code', 64);
            $table->string('description')->nullable();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('labels_small_printed')->default(0);
            $table->unsignedInteger('labels_large_printed')->default(0);
            $table->unsignedInteger('labels_single_printed')->default(0);
            $table->timestamps();
            $table->index(['warehouse_inbound_receipt_id', 'product_code'], 'inb_lines_rcpt_code_idx');
        });

        Schema::create('warehouse_outbound_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 64)->unique();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16)->default('draft');
            $table->timestamp('shipped_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('warehouse_outbound_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_outbound_receipt_id')->constrained()->cascadeOnDelete();
            $table->string('product_code', 64);
            $table->string('description')->nullable();
            $table->unsignedInteger('quantity_expected')->default(0);
            $table->unsignedInteger('quantity_scanned')->default(0);
            $table->timestamps();
        });

        Schema::create('carton_units', function (Blueprint $table) {
            $table->id();
            $table->string('serial', 64)->unique();
            $table->string('product_code', 64);
            $table->string('half_role', 16);
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('in_stock');
            $table->foreignId('finance_inventory_import_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_inbound_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_inbound_line_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_outbound_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('received_at');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamps();
            $table->index(['product_code', 'status', 'half_role'], 'carton_units_code_status_role_idx');
            $table->index(['warehouse_id', 'status'], 'carton_units_wh_status_idx');
        });

        Schema::create('carton_unit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carton_unit_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 32);
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_inbound_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_outbound_receipt_id')->nullable()->constrained()->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['carton_unit_id', 'occurred_at'], 'carton_events_unit_time_idx');
        });

        Schema::create('warehouse_print_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16)->default('pending');
            $table->string('file_path')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_print_jobs');
        Schema::dropIfExists('carton_unit_events');
        Schema::dropIfExists('carton_units');
        Schema::dropIfExists('warehouse_outbound_lines');
        Schema::dropIfExists('warehouse_outbound_receipts');
        Schema::dropIfExists('warehouse_inbound_lines');
        Schema::dropIfExists('warehouse_inbound_receipts');
        Schema::dropIfExists('finance_inventory_lines');
        Schema::dropIfExists('finance_inventory_imports');
        Schema::dropIfExists('barcode_label_settings');
        Schema::dropIfExists('catalog_product_packings');
        Schema::dropIfExists('warehouses');
    }
};