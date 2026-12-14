<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investors', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('no_telp');
            $table->string('password')->nullable()->after('username');
        });

        $used = [];
        DB::table('investors')->whereNotNull('no_telp')->orderBy('id')->get(['id', 'no_telp'])->each(function ($investor) use (&$used): void {
            $username = trim((string) $investor->no_telp);
            if ($username !== '' && ! isset($used[$username])) {
                DB::table('investors')->where('id', $investor->id)->update(['username' => $username]);
                $used[$username] = true;
            }
        });
    }

    public function down(): void
    {
        Schema::table('investors', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'password']);
        });
    }
};
