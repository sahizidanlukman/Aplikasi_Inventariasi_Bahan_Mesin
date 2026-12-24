<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder data awal sesuai 30 tabel PDM Inventaris Lab.
     * Semua akun demo menggunakan password: "password"
     */
    public function run(): void
    {
        $passwordHash = Hash::make('password');
        $today = now()->toDateString();

        // 1. Jabatan Dosen
        DB::table('jabatan')->insertOrIgnore([
            ['id_jabatan' => 'JAB-01', 'nama_jabatan' => 'Dosen Biasa'],
            ['id_jabatan' => 'JAB-02', 'nama_jabatan' => 'Kepala Lab'],
            ['id_jabatan' => 'JAB-03', 'nama_jabatan' => 'Ketua Jurusan'],
            ['id_jabatan' => 'JAB-04', 'nama_jabatan' => 'Koordinator MK'],
        ]);

        // 2. User Utama (5 Role: admin, dosen, plp, teknisi, mahasiswa)
        $seedUsers = [
            [
                'id_user' => 'USR-001',
                'username' => 'admin@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Administrator Jurusan',
                'email' => 'admin@polban.ac.id',
                'role' => 'admin',
            ],
            [
                'id_user' => 'USR-002',
                'username' => 'dosen@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Pak Irfan (Dosen Pengampu)',
                'email' => 'dosen@polban.ac.id',
                'role' => 'dosen',
            ],
            [
                'id_user' => 'USR-003',
                'username' => 'dosen.kalab@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Dr. Budi Santoso, M.T. (Dosen - Kalab)',
                'email' => 'dosen.kalab@polban.ac.id',
                'role' => 'dosen',
            ],
            [
                'id_user' => 'USR-004',
                'username' => 'dosen.kajur@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Ir. Hendra Wijaya, M.Eng. (Dosen - Kajur)',
                'email' => 'dosen.kajur@polban.ac.id',
                'role' => 'dosen',
            ],
            [
                'id_user' => 'USR-005',
                'username' => 'plp@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'PLP Lab Fabrikasi',
                'email' => 'plp@polban.ac.id',
                'role' => 'plp',
            ],
            [
                'id_user' => 'USR-006',
                'username' => 'teknisi@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Teknisi Lab Fabrikasi',
                'email' => 'teknisi@polban.ac.id',
                'role' => 'teknisi',
            ],
            [
                'id_user' => 'USR-007',
                'username' => 'mhs@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Mahasiswa Contoh 1',
                'email' => 'mhs@polban.ac.id',
                'role' => 'mahasiswa',
            ],
            [
                'id_user' => 'USR-008',
                'username' => 'mahasiswa@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Mahasiswa Contoh 2',
                'email' => 'mahasiswa@polban.ac.id',
                'role' => 'mahasiswa',
            ],
            [
                'id_user' => 'USR-009',
                'username' => 'dosen.koor@polban.ac.id',
                'password_hash' => $passwordHash,
                'nama' => 'Dr. Andi Pratama, M.T. (Dosen - Koordinator MK)',
                'email' => 'dosen.koor@polban.ac.id',
                'role' => 'dosen',
            ],
        ];

        DB::table('user')->insertOrIgnore($seedUsers);

        foreach ($seedUsers as $seedUser) {
            $alreadyTaken = DB::table('user')
                ->where('username', $seedUser['username'])
                ->where('id_user', '!=', $seedUser['id_user'])
                ->exists();

            if (! $alreadyTaken) {
                DB::table('user')
                    ->where('id_user', $seedUser['id_user'])
                    ->where('email', $seedUser['email'])
                    ->update(['username' => $seedUser['username']]);
            }
        }

        // 3. Subtype User: Dosen, Kalab, PLP, Teknisi, Mahasiswa
        DB::table('dosen')->insertOrIgnore([
            [
                'nip' => '198508192012121003',
                'id_user' => 'USR-002',
                'id_jabatan' => 'JAB-01',
                'prodi' => 'D3 Teknik Mesin',
                'lab' => 'Lab Fabrikasi',
            ],
            [
                'nip' => '197805122005011002',
                'id_user' => 'USR-003',
                'id_jabatan' => 'JAB-02',
                'prodi' => 'D3 Teknik Mesin',
                'lab' => 'Lab Fabrikasi',
            ],
            [
                'nip' => '197503102001121001',
                'id_user' => 'USR-004',
                'id_jabatan' => 'JAB-03',
                'prodi' => 'D4 Proses Manufaktur',
                'lab' => 'Lab Fabrikasi',
            ],
            [
                'nip' => '198304152010121004',
                'id_user' => 'USR-009',
                'id_jabatan' => 'JAB-04',
                'prodi' => 'D3 Teknik Mesin',
                'lab' => 'Lab Fabrikasi',
            ],
        ]);

        DB::table('kalab')->insertOrIgnore([
            ['nip' => '197805122005011002'],
        ]);

        DB::table('plp')->insertOrIgnore([
            [
                'nip' => '198801012015041001',
                'id_user' => 'USR-005',
                'lab' => 'Lab Fabrikasi',
            ],
        ]);

        DB::table('teknisi')->insertOrIgnore([
            [
                'nip' => '199205102018031002',
                'id_user' => 'USR-006',
                'lab' => 'Lab Fabrikasi',
            ],
        ]);

        DB::table('mahasiswa')->insertOrIgnore([
            [
                'nim' => '231211001',
                'id_user' => 'USR-007',
                'prodi' => 'D3 Teknik Mesin',
                'kelas' => '2B-TM',
            ],
            [
                'nim' => '231211002',
                'id_user' => 'USR-008',
                'prodi' => 'D3 Teknik Mesin',
                'kelas' => '2B-TM',
            ],
        ]);

        // 4. Master Mata Kuliah & Dosen Pengampu
        DB::table('master_matkul')->insertOrIgnore([
            [
                'kode' => 'MK-01',
                'nama' => 'Praktik Pemesinan Bubut',
                'prodi' => 'D3 Teknik Mesin',
                'semester' => 3,
                'lab' => 'Lab Fabrikasi',
                'jobsheet' => 'Bubut Bertingkat & Silinder',
            ],
            [
                'kode' => 'MK-02',
                'nama' => 'Praktik Pengelasan & Fabrikasi',
                'prodi' => 'D3 Teknik Mesin',
                'semester' => 3,
                'lab' => 'Lab Fabrikasi',
                'jobsheet' => 'Las SMAW & Sambungan Plat',
            ],
            [
                'kode' => 'MK-03',
                'nama' => 'Praktik Uji Bahan & Metrologi',
                'prodi' => 'D4 Proses Manufaktur',
                'semester' => 5,
                'lab' => 'Lab Fabrikasi',
                'jobsheet' => 'Uji Tarik & Uji Keras Spesimen',
            ],
        ]);

        DB::table('dosen_matkul')->insertOrIgnore([
            ['nip_dosen' => '198508192012121003', 'kode_matkul' => 'MK-01'],
            ['nip_dosen' => '198508192012121003', 'kode_matkul' => 'MK-02'],
            ['nip_dosen' => '197805122005011002', 'kode_matkul' => 'MK-03'],
            ['nip_dosen' => '197503102001121001', 'kode_matkul' => 'MK-01'],
            ['nip_dosen' => '198304152010121004', 'kode_matkul' => 'MK-01'],
            ['nip_dosen' => '198304152010121004', 'kode_matkul' => 'MK-02'],
        ]);

        // 5. Kategori Barang & Master Barang
        DB::table('kategori_barang')->insertOrIgnore([
            [
                'kode_kategori' => 'KAT-LGM',
                'nama_kategori' => 'Logam Batangan',
                'deskripsi' => 'Bahan logam pejal & non-ferro bentuk silinder/batangan',
            ],
            [
                'kode_kategori' => 'KAT-PLT',
                'nama_kategori' => 'Plat & Lembaran',
                'deskripsi' => 'Plat baja, aluminium lembaran, dan bahan fabrikasi',
            ],
            [
                'kode_kategori' => 'KAT-KNS',
                'nama_kategori' => 'Bahan Habis Pakai Pendukung',
                'deskripsi' => 'Amplas, elektroda las, mata potong, dan consumable lain',
            ],
        ]);

        DB::table('barang')->insertOrIgnore([
            [
                'kode_barang' => 'MPK-0012',
                'kode_kategori' => 'KAT-LGM',
                'nama' => 'Baja Pejal ST37',
                'ukuran' => 'Ø20 mm × 100 cm',
                'spesifikasi' => 'ST37, Ø20 mm, 1 batang = 100 cm',
                'satuan' => 'batang',
                'satuan_pakai' => 'cm',
                'ukuran_pcs' => 100.00,
                'minimum' => 2,
                'stok' => 1,
                'lab' => 'Lab Fabrikasi',
                'foto' => null,
                'harga_satuan' => null,
                'harga_diperbarui' => null,
                'catatan_harga' => null,
            ],
            [
                'kode_barang' => 'MPK-0018',
                'kode_kategori' => 'KAT-LGM',
                'nama' => 'Kuningan Batangan',
                'ukuran' => 'Ø16 mm × 100 cm',
                'spesifikasi' => 'Bulat, Ø16 mm, 1 batang = 100 cm',
                'satuan' => 'batang',
                'satuan_pakai' => 'cm',
                'ukuran_pcs' => 100.00,
                'minimum' => 1,
                'stok' => 3,
                'lab' => 'Lab Fabrikasi',
                'foto' => null,
                'harga_satuan' => null,
                'harga_diperbarui' => null,
                'catatan_harga' => null,
            ],
            [
                'kode_barang' => 'MPK-0021',
                'kode_kategori' => 'KAT-PLT',
                'nama' => 'Plat Baja 1 mm',
                'ukuran' => '1200 × 2400 mm',
                'spesifikasi' => 'Lembar 1200 × 2400 mm, tebal 1 mm',
                'satuan' => 'lembar',
                'satuan_pakai' => null,
                'ukuran_pcs' => 1.00,
                'minimum' => 3,
                'stok' => 5,
                'lab' => 'Lab Fabrikasi',
                'foto' => null,
                'harga_satuan' => null,
                'harga_diperbarui' => null,
                'catatan_harga' => null,
            ],
            [
                'kode_barang' => 'MPK-0028',
                'kode_kategori' => 'KAT-LGM',
                'nama' => 'Aluminium Batangan',
                'ukuran' => 'Ø35 mm × 30 cm',
                'spesifikasi' => 'Aluminium seri 6061, Ø35 mm, 1 batang = 30 cm',
                'satuan' => 'batang',
                'satuan_pakai' => 'cm',
                'ukuran_pcs' => 30.00,
                'minimum' => 2,
                'stok' => 15,
                'lab' => 'Lab Fabrikasi',
                'foto' => null,
                'harga_satuan' => null,
                'harga_diperbarui' => null,
                'catatan_harga' => null,
            ],
        ]);

        // 6. Hierarki Penyimpanan: Area -> Lemari -> Rak + Penempatan
        DB::table('area')->insertOrIgnore([
            ['id_area' => 'AR-01', 'nama_area' => 'Area Fabrikasi & Pengelasan'],
            ['id_area' => 'AR-02', 'nama_area' => 'Area Permesinan Bubut'],
        ]);

        DB::table('lemari')->insertOrIgnore([
            ['id_area' => 'AR-01', 'nomor_lemari' => 'LM-01', 'nama_lemari' => 'Lemari Plat 1'],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-02', 'nama_lemari' => 'Lemari Bahan Bubut'],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-03', 'nama_lemari' => 'Lemari Logam Non-Ferro'],
        ]);

        DB::table('rak')->insertOrIgnore([
            ['id_area' => 'AR-01', 'nomor_lemari' => 'LM-01', 'nomor_rak' => 'A-01', 'kapasitas' => 50],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-02', 'nomor_rak' => 'A-02', 'kapasitas' => 500],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-03', 'nomor_rak' => 'A-03', 'kapasitas' => 500],
        ]);

        DB::table('penempatan_rak')->insertOrIgnore([
            ['id_area' => 'AR-01', 'nomor_lemari' => 'LM-01', 'nomor_rak' => 'A-01', 'kode_barang' => 'MPK-0021', 'jumlah_di_rak' => 5],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-02', 'nomor_rak' => 'A-02', 'kode_barang' => 'MPK-0012', 'jumlah_di_rak' => 1],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-03', 'nomor_rak' => 'A-03', 'kode_barang' => 'MPK-0018', 'jumlah_di_rak' => 3],
            ['id_area' => 'AR-02', 'nomor_lemari' => 'LM-03', 'nomor_rak' => 'A-03', 'kode_barang' => 'MPK-0028', 'jumlah_di_rak' => 15],
        ]);

        // 7. Contoh Transaksi Awal: Pengajuan PLP, Pengajuan Dosen & Stock Opname
        DB::table('pengajuan_plp')->insertOrIgnore([
            [
                'id_pengajuan_plp' => 'PPLP-2026-001',
                'nip_plp' => '198801012015041001',
                'nip_kalab' => null,
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'pengadaan_2smt',
                'minimum_baru' => 2,
                'stok_saat_itu' => 1,
                'pesan' => 8,
                'harga_satuan' => null,
                'pesan_tambahan' => 0,
                'status' => 'menunggu',
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => 'Pengadaan 2 semester Baja Pejal ST37 (600 cm = 6 batang, toleransi 10%: ceil((6 - 1) + 2 + 0,6) = 8 batang)',
                'catatan_kalab' => null,
                'nip_kajur' => null,
                'keputusan_kajur' => null,
                'tanggal_keputusan_kajur' => null,
                'catatan_kajur' => null,
            ],
        ]);

        DB::table('pengajuan_dosen')->insertOrIgnore([
            [
                'id_pengajuan_dosen' => 'PDSN-2026-001',
                'nip_dosen' => '198508192012121003',
                'kode_matkul' => 'MK-01',
                'nip_plp' => '198801012015041001',
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'permintaan_pakai',
                'kelas' => '2B-TM',
                'sub_praktikum' => 'Bubut Bertingkat',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 100.00,
                'ukuran_per_mhs' => 10.00,
                'jml_mhs' => 24,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => $today,
                'catatan' => 'Disetujui PLP, stok mencukupi',
            ],
            [
                'id_pengajuan_dosen' => 'PDSN-2026-002',
                'nip_dosen' => '198508192012121003',
                'kode_matkul' => 'MK-01',
                'nip_plp' => '198801012015041001',
                'id_pengajuan_plp' => 'PPLP-2026-001',
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '2B-TM',
                'sub_praktikum' => 'Praktik Pemesinan Bubut',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 100.00,
                'ukuran_per_mhs' => 20.00,
                'jml_mhs' => 30,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => $today,
                'catatan' => 'Diteruskan ke pengajuan pengadaan PLP -> Kalab',
            ],
            [
                'id_pengajuan_dosen' => 'PDSN-2026-003',
                'nip_dosen' => '198508192012121003',
                'kode_matkul' => 'MK-02',
                'nip_plp' => '198801012015041001',
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '2B-TM',
                'sub_praktikum' => 'Las SMAW & Sambungan Plat',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 1.00,
                'ukuran_per_mhs' => 2.00,
                'jml_mhs' => 30,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => $today,
                'catatan' => 'Usulan pengadaan 2 semester kelas 2B-TM',
            ],
            [
                'id_pengajuan_dosen' => 'PDSN-2026-004',
                'nip_dosen' => '197805122005011002',
                'kode_matkul' => 'MK-03',
                'nip_plp' => '198801012015041001',
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '3A-PM',
                'sub_praktikum' => 'Uji Tarik & Uji Keras Spesimen',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 1.00,
                'ukuran_per_mhs' => 1.00,
                'jml_mhs' => 30,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => $today,
                'catatan' => 'Usulan pengadaan 2 semester lintas dosen',
            ],
            [
                'id_pengajuan_dosen' => 'PDSN-2026-005',
                'nip_dosen' => '198508192012121003',
                'kode_matkul' => 'MK-01',
                'nip_plp' => '198801012015041001',
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => $today,
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '2B-TM',
                'sub_praktikum' => 'Bubut Bertingkat',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 30.00,
                'ukuran_per_mhs' => 2.00,
                'jml_mhs' => 30,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => $today,
                'catatan' => 'Usulan kecil contoh stok mencukupi',
            ],
        ]);

        DB::table('detail_pengajuan_dosen')->insertOrIgnore([
            ['id_pengajuan_dosen' => 'PDSN-2026-001', 'kode_barang' => 'MPK-0018', 'jumlah_diminta' => 240, 'id_pengajuan_plp' => null],
            ['id_pengajuan_dosen' => 'PDSN-2026-002', 'kode_barang' => 'MPK-0012', 'jumlah_diminta' => 600, 'id_pengajuan_plp' => 'PPLP-2026-001'],
            ['id_pengajuan_dosen' => 'PDSN-2026-003', 'kode_barang' => 'MPK-0021', 'jumlah_diminta' => 60, 'id_pengajuan_plp' => null],
            ['id_pengajuan_dosen' => 'PDSN-2026-004', 'kode_barang' => 'MPK-0021', 'jumlah_diminta' => 30, 'id_pengajuan_plp' => null],
            ['id_pengajuan_dosen' => 'PDSN-2026-005', 'kode_barang' => 'MPK-0028', 'jumlah_diminta' => 60, 'id_pengajuan_plp' => null],
        ]);

        DB::table('pengeluaran')->insertOrIgnore([
            [
                'id_pengeluaran' => 'KLR-2026-001',
                'nip_teknisi' => '199205102018031002',
                'tanggal_keluar' => now()->subDays(4)->toDateString(),
                'keperluan' => 'Praktikum Pemesinan Bubut',
                'catatan' => 'Pengeluaran 1 batang Baja Pejal ST37',
                'dicek_plp' => 1,
            ],
        ]);

        DB::table('detail_pengeluaran')->insertOrIgnore([
            [
                'id_pengeluaran' => 'KLR-2026-001',
                'kode_barang' => 'MPK-0012',
                'jumlah_keluar' => 1,
                'gagal_potong' => 0,
            ],
        ]);

        DB::table('stock_opname')->insertOrIgnore([
            [
                'id_opname' => 'OPN-2026-000',
                'kode_barang' => 'MPK-0012',
                'nip_teknisi' => '199205102018031002',
                'nip_plp' => '198801012015041001',
                'tanggal_opname' => now()->subDays(5)->toDateString(),
                'stok_sistem' => 2,
                'stok_fisik' => 2,
                'selisih' => 0,
                'kondisi' => 'Sesuai / Baik',
                'catatan' => 'Opname awal bulan',
                'status' => 'terverifikasi',
                'catatan_plp' => 'Terverifikasi',
            ],
            [
                'id_opname' => 'OPN-2026-001',
                'kode_barang' => 'MPK-0012',
                'nip_teknisi' => '199205102018031002',
                'nip_plp' => null,
                'tanggal_opname' => $today,
                'stok_sistem' => 1,
                'stok_fisik' => 1,
                'selisih' => 0,
                'kondisi' => 'Sesuai / Baik',
                'catatan' => 'Pengecekan rutin Rak A-02',
                'status' => 'menunggu_cek_plp',
                'catatan_plp' => null,
            ],
        ]);
    }
}
