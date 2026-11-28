<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('units')) {
            $hasLegacyDatin = DB::table('units')->where('kode', 'BAG_DATIN')->exists();
            $hasInfarsip = DB::table('units')->where('kode', 'BAG_INFARSIP')->exists();

            if ($hasLegacyDatin && ! $hasInfarsip) {
                DB::table('units')
                    ->where('kode', 'BAG_DATIN')
                    ->update([
                        'kode' => 'BAG_INFARSIP',
                        'name' => 'Bagian Informasi, Arsip, dan Tata Laksana',
                        'short_name' => 'Bag Infarsip',
                        'path' => 'DITJEN_KUATHAN/SET_DITJEN/BAG_INFARSIP',
                        'sort_order' => 7,
                        'updated_at' => now(),
                    ]);
            }
        }

        if (Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'requester_position')) {
            $positionMap = [
                'Pimpinan / Kasubdit' => 'Sesditjen / Direktur',
                'Kabag' => 'Kabag / Kasubdit',
                'Kasubbag' => 'Kasubbag / Kasi',
                'Staff' => 'Jabatan Fungsional / Staf',
            ];

            foreach ($positionMap as $legacy => $aligned) {
                DB::table('tickets')
                    ->where('requester_position', $legacy)
                    ->update(['requester_position' => $aligned]);
            }
        }

        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('username', 'admin')
                ->where('name', 'Admin Pengelola Datin')
                ->update([
                    'name' => 'Admin Pengelola Subbag Lahta',
                    'position' => 'Pengelola Layanan TIK & Gudang (Subbag Lahta)',
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Forward-only data normalization aligned with Permenhan No. 30 Tahun 2025.
     * Reversing merged position labels could misclassify records created after migration.
     */
    public function down(): void
    {
        // Intentionally left empty; use a forward-fix migration if nomenclature changes again.
    }
};
