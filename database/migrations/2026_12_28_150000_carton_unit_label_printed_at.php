<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carton_units', function (Blueprint $table) {
            $table->timestamp('label_printed_at')->nullable()->after('received_at');
        });
    }

    public function down(): void
    {
        Schema::table('carton_units', function (Blueprint $table) {
            $table->dropColumn('label_printed_at');
        });
    }
};