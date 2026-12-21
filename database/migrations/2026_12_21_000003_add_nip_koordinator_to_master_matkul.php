<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom `nip_koordinator` pada `master_matkul` agar setiap mata kuliah
     * dapat memiliki Koordinator MK yang berbeda (1 MK = 1 Koordinator MK).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('master_matkul', 'nip_koordinator')) {
            Schema::table('master_matkul', function (Blueprint $table) {
                $table->string('nip_koordinator', 30)->nullable()->after('jobsheet');
                $table->foreign('nip_koordinator', 'FK_MK_KOOR')
                    ->references('nip')
                    ->on('dosen')
                    ->nullOnDelete();
            });
        }

        // Default hanya menetapkan MK-01 ke akun khusus Koordinator MK (JAB-04) agar akun Dosen Biasa & Kalab tidak berubah
        $defaults = [
            'MK-01' => '198304152010121004', // Dr. Andi Pratama (dosen.koor)
        ];

        foreach ($defaults as $kode => $nip) {
            if (
                DB::table('master_matkul')->where('kode', $kode)->whereNull('nip_koordinator')->exists()
                && DB::table('dosen')->where('nip', $nip)->exists()
            ) {
                DB::table('master_matkul')
                    ->where('kode', $kode)
                    ->update(['nip_koordinator' => $nip]);

                DB::table('dosen_matkul')->insertOrIgnore([
                    'nip_dosen' => $nip,
                    'kode_matkul' => $kode,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('master_matkul', 'nip_koordinator')) {
            Schema::table('master_matkul', function (Blueprint $table) {
                $table->dropForeign('FK_MK_KOOR');
                $table->dropColumn('nip_koordinator');
            });
        }
    }
};
