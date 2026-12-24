<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Menambahkan data jabatan JAB-04 (Koordinator MK) dan akun demo dosen.koor@polban.ac.id
     * tanpa mengubah struktur 30 tabel PDM dan tanpa menghapus data lokal yang sudah ada.
     */
    public function up(): void
    {
        DB::table('jabatan')->insertOrIgnore([
            'id_jabatan' => 'JAB-04',
            'nama_jabatan' => 'Koordinator MK',
        ]);

        DB::table('user')->insertOrIgnore([
            'id_user' => 'USR-009',
            'username' => 'dosen.koor@polban.ac.id',
            'password_hash' => Hash::make('password'),
            'nama' => 'Dr. Andi Pratama, M.T. (Dosen - Koordinator MK)',
            'email' => 'dosen.koor@polban.ac.id',
            'role' => 'dosen',
        ]);

        DB::table('dosen')->insertOrIgnore([
            'nip' => '198304152010121004',
            'id_user' => 'USR-009',
            'id_jabatan' => 'JAB-04',
            'prodi' => 'D3 Teknik Mesin',
            'lab' => 'Lab Fabrikasi',
        ]);

        if (DB::table('master_matkul')->where('kode', 'MK-01')->exists()) {
            DB::table('dosen_matkul')->insertOrIgnore([
                'nip_dosen' => '198304152010121004',
                'kode_matkul' => 'MK-01',
            ]);
        }

        if (DB::table('master_matkul')->where('kode', 'MK-02')->exists()) {
            DB::table('dosen_matkul')->insertOrIgnore([
                'nip_dosen' => '198304152010121004',
                'kode_matkul' => 'MK-02',
            ]);
        }
    }

    public function down(): void
    {
        DB::table('dosen_matkul')->where('nip_dosen', '198304152010121004')->delete();
        DB::table('dosen')->where('nip', '198304152010121004')->delete();
        DB::table('user')->where('id_user', 'USR-009')->delete();
        DB::table('jabatan')->where('id_jabatan', 'JAB-04')->delete();
    }
};
