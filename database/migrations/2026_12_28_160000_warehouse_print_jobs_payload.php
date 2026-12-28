<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_print_jobs', function (Blueprint $table) {
            if (! Schema::hasColumn('warehouse_print_jobs', 'public_token')) {
                $table->string('public_token', 64)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('warehouse_print_jobs', 'payload')) {
                $table->longText('payload')->nullable()->after('file_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_print_jobs', function (Blueprint $table) {
            if (Schema::hasColumn('warehouse_print_jobs', 'payload')) {
                $table->dropColumn('payload');
            }
            if (Schema::hasColumn('warehouse_print_jobs', 'public_token')) {
                $table->dropColumn('public_token');
            }
        });
    }
};