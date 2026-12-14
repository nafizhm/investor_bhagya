<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->decimal('bunga', 5, 2)->nullable()->after('nominal_uang');
            $table->text('keterangan')->nullable()->after('tanggal_jatuh_tempo');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['bunga', 'keterangan']);
        });
    }
};
