<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investor_id')->constrained('investors')->restrictOnDelete();
            $table->enum('jenis_transaksi', ['modal', 'investor']);
            $table->enum('jenis_penarikan', ['pokok', 'bunga']);
            $table->date('tanggal_penarikan');
            $table->decimal('nominal_uang', 15, 2);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->index(['investor_id', 'jenis_transaksi', 'tanggal_penarikan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
