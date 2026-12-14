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
            $table->enum('jenis_transaksi', ['modal', 'investor'])->default('modal')->after('investor_id');
        });

        $rows = DB::table('receipts')->join('investors', 'investors.id', '=', 'receipts.investor_id')
            ->select('receipts.id', 'investors.jenis AS jenis_pemodal', 'receipts.keterangan')->get();

        foreach ($rows as $row) {
            $kind = str_contains(mb_strtolower((string) $row->keterangan), 'bridging real setor')
                ? 'investor'
                : ($row->jenis_pemodal === 'investor' ? 'investor' : 'modal');
            DB::table('receipts')->where('id', $row->id)->update(['jenis_transaksi' => $kind]);
        }

        $transactions = DB::table('receipts')->join('investors', 'investors.id', '=', 'receipts.investor_id')
            ->select('receipts.id', 'receipts.jenis_transaksi', 'investors.nama')
            ->orderBy('investors.nama')->orderBy('receipts.jenis_transaksi')
            ->orderBy('receipts.tanggal_transaksi')->orderBy('receipts.id')->get();
        $sequence = [];
        foreach ($transactions as $transaction) {
            $key = mb_strtolower(trim($transaction->nama)) . '|' . $transaction->jenis_transaksi;
            $sequence[$key] = ($sequence[$key] ?? 0) + 1;
            DB::table('receipts')->where('id', $transaction->id)->update([
                'keterangan' => 'Setoran ' . $sequence[$key],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn('jenis_transaksi');
        });
    }
};
