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

        DB::table('receipts')->update([
            'project_id' => DB::table('investors')->select('project_id')
                ->whereColumn('investors.id', 'receipts.investor_id')->limit(1),
        ]);

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->after('investor_id')->constrained('projects')->restrictOnDelete();
        });

        DB::table('withdrawals')->update([
            'project_id' => DB::table('investors')->select('project_id')
                ->whereColumn('investors.id', 'withdrawals.investor_id')->limit(1),
        ]);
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
