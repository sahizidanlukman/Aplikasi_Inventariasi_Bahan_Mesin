<?php

namespace Database\Seeders;

use App\Models\MasterMatkul;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $matkul = MasterMatkul::orderBy('kode')->get();
        $nipDosen = DB::table('dosen')->value('nip');
        $barang = DB::table('barang')->orderBy('kode_barang')->pluck('kode_barang');

        if ($matkul->isEmpty() || ! $nipDosen || $barang->isEmpty()) {
            $this->command?->error('Seeder dihentikan: tabel master_matkul, dosen, dan barang harus berisi data dulu.');

            return;
        }

        // Prodi mengikuti mahasiswa yang sudah ada, supaya cocok dengan master_matkul.prodi.
        $prodi = DB::table('mahasiswa')->value('prodi') ?? $matkul->first()->prodi;
        $matkulProdi = $matkul->where('prodi', $prodi)->values();

        if ($matkulProdi->isEmpty()) {
            $this->command?->error("Seeder dihentikan: tidak ada matkul dengan prodi '{$prodi}'.");

            return;
        }

        $contoh = DB::table('pengajuan_dosen')->first();
        $jenisPengajuan = $contoh->jenis_pengajuan ?? 'praktikum';
        $statusPengajuan = $contoh->status ?? 'disetujui';

        foreach (['2A', '2B', '2C', '2D'] as $i => $kode) {
            $kecil = strtolower($kode);
            $kelas = $kode.'-TM'; // format kelas sama dengan data yang sudah ada (mis. 2B-TM)
            $idUser = 'USR-MHS-'.$kode;

            DB::table('user')->updateOrInsert(['id_user' => $idUser], [
                'username' => "mahasiswa.{$kecil}",
                'password_hash' => Hash::make('password'),
                'nama' => "Mahasiswa Kelas {$kelas}",
                'email' => "mahasiswa.{$kecil}@polban.ac.id",
                'role' => 'mahasiswa',
            ]);

            DB::table('mahasiswa')->updateOrInsert(['nim' => sprintf('2024%03d', $i + 1)], [
                'id_user' => $idUser,
                'prodi' => $prodi,
                'kelas' => $kelas,
            ]);

            $mk = $matkulProdi[$i % $matkulProdi->count()];
            $idPengajuan = 'PD-UJI-'.$kode;

            DB::table('pengajuan_dosen')->updateOrInsert(['id_pengajuan_dosen' => $idPengajuan], [
                'nip_dosen' => $nipDosen,
                'kode_matkul' => $mk->kode,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => $jenisPengajuan,
                'kelas' => $kelas,
                'sub_praktikum' => 'Jobsheet '.($i + 1)." - Kelas {$kelas}",
                'lab' => $mk->lab,
                'ukuran_per_mhs' => 2,
                'jml_mhs' => 30,
                'status' => $statusPengajuan,
                'keputusan' => 'disetujui',
                'tanggal_keputusan' => now()->toDateString(),
            ]);

            foreach ([0, 1] as $n) {
                $kodeBarang = $barang[($i * 2 + $n) % $barang->count()];

                DB::table('detail_pengajuan_dosen')->updateOrInsert(
                    ['id_pengajuan_dosen' => $idPengajuan, 'kode_barang' => $kodeBarang],
                    ['jumlah_diminta' => 60]
                );
            }
        }

        $this->command?->info('Selesai: 4 akun mahasiswa (2A-TM s/d 2D-TM) dan 4 pengajuan uji dibuat.');
    }
}