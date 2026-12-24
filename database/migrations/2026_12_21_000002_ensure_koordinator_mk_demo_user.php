<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Memastikan jabatan JAB-04 (Koordinator MK) dan akun demo dosen.koor@polban.ac.id
     * benar-benar ada di database walaupun USR-009 sudah terpakai akun lain.
     */
    public function up(): void
    {
        DB::table('jabatan')->insertOrIgnore([
            'id_jabatan' => 'JAB-04',
            'nama_jabatan' => 'Koordinator MK',
        ]);

        $existingUser = DB::table('user')
            ->where('email', 'dosen.koor@polban.ac.id')
            ->orWhere('username', 'dosen.koor@polban.ac.id')
            ->orWhere('username', 'dosen.koor')
            ->first();

        if (! $existingUser) {
            $max = 0;
            foreach (DB::table('user')->pluck('id_user') as $id) {
                if (preg_match('/(\d+)$/', (string) $id, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }
            $idUser = 'USR-' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);

            DB::table('user')->insert([
                'id_user' => $idUser,
                'username' => 'dosen.koor@polban.ac.id',
                'password_hash' => Hash::make('password'),
                'nama' => 'Dr. Andi Pratama, M.T. (Dosen - Koordinator MK)',
                'email' => 'dosen.koor@polban.ac.id',
                'role' => 'dosen',
            ]);
        } else {
            $idUser = $existingUser->id_user;
        }

        $existingDosen = DB::table('dosen')->where('id_user', $idUser)->first();
        if (! $existingDosen) {
            $nip = '198304152010121004';
            if (DB::table('dosen')->where('nip', $nip)->exists()) {
                $nip = '198304152010121099';
            }

            DB::table('dosen')->insert([
                'nip' => $nip,
                'id_user' => $idUser,
                'id_jabatan' => 'JAB-04',
                'prodi' => 'D3 Teknik Mesin',
                'lab' => 'Lab Fabrikasi',
            ]);
        } else {
            $nip = $existingDosen->nip;
            DB::table('dosen')->where('nip', $nip)->update(['id_jabatan' => 'JAB-04']);
        }

        foreach (['MK-01', 'MK-02'] as $kodeMk) {
            if (DB::table('master_matkul')->where('kode', $kodeMk)->exists()) {
                DB::table('dosen_matkul')->insertOrIgnore([
                    'nip_dosen' => $nip,
                    'kode_matkul' => $kodeMk,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus data saat rollback agar aman bagi data produksi
    }
};
