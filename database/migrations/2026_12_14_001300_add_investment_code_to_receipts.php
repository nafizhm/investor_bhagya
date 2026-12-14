<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->string('kode', 50)->nullable()->after('investor_id');
            $table->unique(['project_id', 'kode']);
        });

        DB::table('receipts')->where('jenis_transaksi', 'investor')->orderBy('id')->each(function ($receipt): void {
            DB::table('receipts')->where('id', $receipt->id)->update([
                'kode' => 'INV-' . str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['project_id', 'kode']);
            $table->dropColumn('kode');
        });
    }
};
