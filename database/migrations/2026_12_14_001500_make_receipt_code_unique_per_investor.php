<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->index('project_id');
            $table->dropUnique(['project_id', 'kode']);
            $table->unique(['project_id', 'investor_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['project_id', 'investor_id', 'kode']);
            $table->unique(['project_id', 'kode']);
            $table->dropIndex(['project_id']);
        });
    }
};
