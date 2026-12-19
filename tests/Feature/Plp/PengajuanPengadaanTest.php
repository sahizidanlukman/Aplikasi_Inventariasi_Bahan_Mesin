<?php

namespace Tests\Feature\Plp;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanPengadaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_kandidat_pengadaan_dikelompokkan_per_barang_dan_menampilkan_mencukupi(): void
    {
        $this->get(route('plp.pengajuan'))
            ->assertOk()
            ->assertSee('Plat Baja 1 mm')
            ->assertSee('2 usulan dosen')
            ->assertSee('Aluminium Batangan')
            ->assertSee('Mencukupi');
    }

    public function test_plp_dapat_mengajukan_pengadaan_per_barang_dengan_harga_satuan(): void
    {
        $this->post(route('plp.pengajuan.simpan'), [
            'kode_barang' => 'MPK-0021',
            'toleransi' => 10,
            'minimum_baru' => 3,
            'harga_satuan' => 150000,
            'catatan' => 'Pengadaan plat baja',
        ])->assertRedirect(route('plp.pengajuan'))
            ->assertSessionHas('ok');

        // Total 90 lembar (60 + 30), stok 5, min 3, tol 10% (9): ceil((90-5)+3+9) = 97
        $this->assertDatabaseHas('pengajuan_plp', [
            'id_pengajuan_plp' => 'PPLP-2026-002',
            'pesan' => 97,
            'harga_satuan' => 150000,
            'status' => 'menunggu',
        ]);

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'MPK-0021',
            'harga_satuan' => 150000,
        ]);

        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => 'PDSN-2026-003',
            'kode_barang' => 'MPK-0021',
            'id_pengajuan_plp' => 'PPLP-2026-002',
        ]);

        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => 'PDSN-2026-004',
            'kode_barang' => 'MPK-0021',
            'id_pengajuan_plp' => 'PPLP-2026-002',
        ]);
    }

    public function test_stok_efektif_baja_pejal_menghitung_pesan_berjalan_dan_permintaan_tertampung(): void
    {
        \Illuminate\Support\Facades\DB::table('pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-201',
            'nip_dosen' => '198508192012121003',
            'kode_matkul' => 'MK-01',
            'nip_plp' => '198801012015041001',
            'id_pengajuan_plp' => null,
            'tanggal_pengajuan' => now()->toDateString(),
            'jenis_pengajuan' => 'usulan_2smt',
            'kelas' => '2C-TM',
            'sub_praktikum' => 'Bubut',
            'lab' => 'Lab Fabrikasi',
            'ukuran_pcs' => 100.00,
            'ukuran_per_mhs' => 1.00,
            'jml_mhs' => 2,
            'status' => 'disetujui',
            'keputusan' => 'diterima',
            'alasan_ditolak' => null,
            'tanggal_keputusan' => now()->toDateString(),
            'catatan' => null,
        ]);

        \Illuminate\Support\Facades\DB::table('detail_pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-201',
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 2,
            'id_pengajuan_plp' => null,
        ]);

        $this->get(route('plp.pengajuan'))
            ->assertOk()
            ->assertSee('Sedang dipesan:')
            ->assertSee('8 batang')
            ->assertSee('PPLP-2026-001')
            ->assertSee('Tambahan')
            ->assertSee('Mencukupi');

        // Tambah usulan 598 cm lagi -> total baru 600 cm (6 batang): ceil((6 - 3) + 2 + 0) = 5
        \Illuminate\Support\Facades\DB::table('pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-202',
            'nip_dosen' => '198508192012121003',
            'kode_matkul' => 'MK-01',
            'nip_plp' => '198801012015041001',
            'id_pengajuan_plp' => null,
            'tanggal_pengajuan' => now()->toDateString(),
            'jenis_pengajuan' => 'usulan_2smt',
            'kelas' => '2D-TM',
            'sub_praktikum' => 'Bubut',
            'lab' => 'Lab Fabrikasi',
            'ukuran_pcs' => 100.00,
            'ukuran_per_mhs' => 20.00,
            'jml_mhs' => 30,
            'status' => 'disetujui',
            'keputusan' => 'diterima',
            'alasan_ditolak' => null,
            'tanggal_keputusan' => now()->toDateString(),
            'catatan' => null,
        ]);

        \Illuminate\Support\Facades\DB::table('detail_pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-202',
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 598,
            'id_pengajuan_plp' => null,
        ]);

        $this->post(route('plp.pengajuan.simpan'), [
            'kode_barang' => 'MPK-0012',
            'toleransi' => 0,
            'minimum_baru' => 2,
            'harga_satuan' => 120000,
        ])->assertRedirect(route('plp.pengajuan'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_plp', [
            'id_pengajuan_plp' => 'PPLP-2026-002',
            'pesan' => 5,
            'status' => 'menunggu',
        ]);
    }
}
