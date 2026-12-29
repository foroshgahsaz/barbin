<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barcode_label_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('barcode_label_settings', 'zpl')) {
                $table->json('zpl')->nullable()->after('rows');
            }
        });
    }

    public function down(): void
    {
        Schema::table('barcode_label_settings', function (Blueprint $table) {
            if (Schema::hasColumn('barcode_label_settings', 'zpl')) {
                $table->dropColumn('zpl');
            }
        });
    }
};