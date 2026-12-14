<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->date('tanggal_jatuh_tempo_2')->nullable()->after('tanggal_jatuh_tempo');
            $table->date('tanggal_jatuh_tempo_3')->nullable()->after('tanggal_jatuh_tempo_2');
            $table->date('tanggal_jatuh_tempo_4')->nullable()->after('tanggal_jatuh_tempo_3');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn(['tanggal_jatuh_tempo_2', 'tanggal_jatuh_tempo_3', 'tanggal_jatuh_tempo_4']);
        });
    }
};
