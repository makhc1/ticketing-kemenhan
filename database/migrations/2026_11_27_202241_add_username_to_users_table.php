<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 60)->nullable()->unique()->after('name');
        });

        DB::table('users')
            ->whereIn('role', ['superadmin', 'admin_datin', 'staff_datin', 'ka_subdit', 'petugas_piket'])
            ->update(['role' => 'admin']);

        DB::table('users')
            ->where('role', 'user')
            ->update(['role' => 'satker']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
