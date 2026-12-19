<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('warehouses', 'purpose')) {
            Schema::table('warehouses', function (Blueprint $table) {
                $table->string('purpose', 16)->default('standard')->after('is_central');
            });
        }

        if (! Schema::hasTable('catalog_product_carton_contents')) {
            Schema::create('catalog_product_carton_contents', function (Blueprint $table) {
                $table->id();
                $table->string('product_code', 64);
                $table->string('half_role', 16);
                $table->timestamps();
                $table->unique(['product_code', 'half_role'], 'carton_contents_code_role_uq');
            });
        }

        if (! Schema::hasTable('catalog_product_carton_content_lines')) {
            Schema::create('catalog_product_carton_content_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('catalog_product_carton_content_id');
                $table->string('component_name', 128);
                $table->unsignedSmallInteger('quantity')->default(1);
                $table->string('scan_code', 64)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('catalog_product_carton_content_id', 'cp_ccl_content_fk')
                    ->references('id')
                    ->on('catalog_product_carton_contents')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('carton_units', 'content_status')) {
            Schema::table('carton_units', function (Blueprint $table) {
                $table->string('content_status', 16)->default('unchecked')->after('status');
            });
        }

        if (! Schema::hasColumn('carton_units', 'superseded_by_carton_unit_id')) {
            Schema::table('carton_units', function (Blueprint $table) {
                $table->unsignedBigInteger('superseded_by_carton_unit_id')
                    ->nullable()
                    ->after('warehouse_outbound_receipt_id');

                $table->foreign('superseded_by_carton_unit_id', 'carton_units_supersedes_fk')
                    ->references('id')
                    ->on('carton_units')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('carton_content_inspections')) {
            Schema::create('carton_content_inspections', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('carton_unit_id');
                $table->unsignedBigInteger('replacement_carton_unit_id')->nullable();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('inspection_type', 24);
                $table->string('result', 16);
                $table->text('notes')->nullable();
                $table->timestamp('occurred_at');
                $table->timestamps();

                $table->foreign('carton_unit_id', 'cci_carton_unit_fk')
                    ->references('id')
                    ->on('carton_units')
                    ->cascadeOnDelete();
                $table->foreign('replacement_carton_unit_id', 'cci_replacement_unit_fk')
                    ->references('id')
                    ->on('carton_units')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('carton_content_inspection_lines')) {
            Schema::create('carton_content_inspection_lines', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('carton_content_inspection_id');
                $table->string('component_name', 128);
                $table->unsignedSmallInteger('expected_quantity');
                $table->unsignedSmallInteger('actual_quantity');
                $table->unsignedSmallInteger('removed_quantity')->default(0);
                $table->timestamps();

                $table->foreign('carton_content_inspection_id', 'ccil_inspection_fk')
                    ->references('id')
                    ->on('carton_content_inspections')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('warehouse_outbound_receipts', 'incomplete_outbound_approved_at')) {
            Schema::table('warehouse_outbound_receipts', function (Blueprint $table) {
                $table->timestamp('incomplete_outbound_approved_at')->nullable()->after('shipped_at');
                $table->unsignedBigInteger('incomplete_outbound_approved_by')->nullable()->after('incomplete_outbound_approved_at');

                $table->foreign('incomplete_outbound_approved_by', 'wh_out_inc_appr_by_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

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
            if (Schema::hasColumn('warehouse_outbound_receipts', 'incomplete_outbound_approved_by')) {
                $table->dropForeign('wh_out_inc_appr_by_fk');
                $table->dropColumn(['incomplete_outbound_approved_by', 'incomplete_outbound_approved_at']);
            }
        });

        Schema::dropIfExists('carton_content_inspection_lines');
        Schema::dropIfExists('carton_content_inspections');

        Schema::table('carton_units', function (Blueprint $table) {
            if (Schema::hasColumn('carton_units', 'superseded_by_carton_unit_id')) {
                $table->dropForeign('carton_units_supersedes_fk');
                $table->dropColumn('superseded_by_carton_unit_id');
            }
            if (Schema::hasColumn('carton_units', 'content_status')) {
                $table->dropColumn('content_status');
            }
        });

        Schema::dropIfExists('catalog_product_carton_content_lines');
        Schema::dropIfExists('catalog_product_carton_contents');

        if (Schema::hasColumn('warehouses', 'purpose')) {
            Schema::table('warehouses', function (Blueprint $table) {
                $table->dropColumn('purpose');
            });
        }
    }
};