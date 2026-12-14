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
            $table->foreignId('project_id')->nullable()->after('investor_id')->constrained('projects')->restrictOnDelete();
        });

        DB::table('receipts')->join('investors', 'investors.id', '=', 'receipts.investor_id')
            ->update(['receipts.project_id' => DB::raw('investors.project_id')]);

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->after('investor_id')->constrained('projects')->restrictOnDelete();
        });

        DB::table('withdrawals')->join('investors', 'investors.id', '=', 'withdrawals.investor_id')
            ->update(['withdrawals.project_id' => DB::raw('investors.project_id')]);
    }

    public function down(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_id');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('project_id');
        });
    }
};
