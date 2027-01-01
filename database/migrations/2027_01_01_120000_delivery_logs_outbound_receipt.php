<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_logs')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            Schema::drop('delivery_logs');
            Schema::create('delivery_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_file_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('warehouse_outbound_receipt_id')->nullable()->constrained('warehouse_outbound_receipts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('messenger_id')->nullable()->constrained()->nullOnDelete();
                $table->string('channel', 32);
                $table->text('message_text')->nullable();
                $table->string('status', 32)->default('pending');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('external_message_id')->nullable();
                $table->json('response_payload')->nullable();
                $table->text('error_message')->nullable();
                $table->string('idempotency_key', 128)->nullable();
                $table->timestamps();
                $table->index(['sales_file_id', 'customer_id', 'channel'], 'delivery_logs_file_cust_ch_idx');
                $table->index(['user_id', 'created_at'], 'delivery_logs_user_created_idx');
                $table->index('idempotency_key', 'delivery_logs_idem_idx');
            });

            return;
        }

        Schema::table('delivery_logs', function (Blueprint $table) {
            $table->dropForeign(['sales_file_id']);
        });

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE delivery_logs MODIFY sales_file_id BIGINT UNSIGNED NULL');
        }

        Schema::table('delivery_logs', function (Blueprint $table) {
            $table->foreignId('warehouse_outbound_receipt_id')
                ->nullable()
                ->after('sales_file_id')
                ->constrained('warehouse_outbound_receipts')
                ->cascadeOnDelete();
            $table->foreign('sales_file_id')->references('id')->on('sales_files')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // irreversible on sqlite test DB
    }
};