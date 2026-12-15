<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('investment_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investor_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('kode', 50)->unique();
            $table->date('tanggal_mulai');
            $table->decimal('bunga', 5, 2);
            $table->timestamps();
        });
        Schema::create('investment_group_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('investment_group_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('termin');
            $table->date('tanggal_jatuh_tempo');
            $table->timestamps();
            $table->unique(['investment_group_id', 'termin']);
        });
        foreach (['receipts', 'withdrawals'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('investment_group_id')->nullable()->constrained()->restrictOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['withdrawals', 'receipts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('investment_group_id');
            });
        }
        Schema::dropIfExists('investment_group_terms');
        Schema::dropIfExists('investment_groups');
    }
};
