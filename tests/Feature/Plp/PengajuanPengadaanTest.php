<?php

namespace Tests\Feature\Plp;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_kandidat_pengadaan_dikelompokkan_per_barang_dan_menampilkan_dua_tombol(): void
    {
        $this->get(route('plp.pengajuan'))
            ->assertOk()
            ->assertSee('Plat Baja 1 mm')
            ->assertSee('Lihat detail (2 usulan)')
            ->assertSee('Aluminium Batangan')
            ->assertSee('Ajukan ke Kalab')
            ->assertSee('Mencukupi');
    }

    public function test_plp_dapat_mengajukan_pengadaan_per_barang_dengan_toleransi_satuan_beli(): void
    {
        $this->post(route('plp.pengajuan.simpan'), [
            'kode_barang' => 'MPK-0021',
            'toleransi' => 2,
            'minimum_baru' => 3,
            'harga_satuan' => 150000,
            'catatan' => 'Pengadaan plat baja',
        ])->assertRedirect(route('plp.pengajuan'))
            ->assertSessionHas('ok');

        // Total 90 lembar (60 + 30), stok 5, min 3, toleransi +2: ceil((90-5)+3+2) = 90
        $this->assertDatabaseHas('pengajuan_plp', [
            'pesan' => 90,
            'harga_satuan' => 150000,
            'status' => 'menunggu',
        ]);

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'MPK-0021',
            'harga_satuan' => 150000,
        ]);

        $this->assertSame(
            0,
            DB::table('detail_pengajuan_dosen')->where('kode_barang', 'MPK-0021')->whereNull('id_pengajuan_plp')->count()
        );
    }

    public function test_toleransi_desimal_ditolak(): void
    {
        $this->post(route('plp.pengajuan.simpan'), [
            'kode_barang' => 'MPK-0021',
            'toleransi' => 1.5,
            'minimum_baru' => 3,
            'harga_satuan' => 150000,
        ])->assertSessionHasErrors('toleransi');
    }

    public function test_plp_menyatakan_mencukupi_baris_pindah_ke_riwayat_dan_status_dosen_tetap(): void
    {
        $statusDosenSebelum = DB::table('pengajuan_dosen')->pluck('status', 'id_pengajuan_dosen')->all();

        $this->post(route('plp.pengajuan.mencukupi'), [
            'kode_barang' => 'MPK-0028',
            'toleransi' => 0,
            'minimum_baru' => 2,
        ])->assertRedirect(route('plp.pengajuan'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_plp', [
            'status' => 'mencukupi',
            'pesan' => 0,
        ]);

        $this->assertSame(
            0,
            DB::table('detail_pengajuan_dosen')->where('kode_barang', 'MPK-0028')->whereNull('id_pengajuan_plp')->count()
        );

        // Status pengajuan dosen tidak berubah (dosen tetap melihat "disetujui").
        $this->assertSame(
            $statusDosenSebelum,
            DB::table('pengajuan_dosen')->pluck('status', 'id_pengajuan_dosen')->all()
        );

        $this->get(route('plp.pengajuan'))
            ->assertOk()
            ->assertSee('Dinyatakan mencukupi oleh PLP');
    }

    public function test_mencukupi_wajib_catatan_jika_hasil_hitungan_masih_perlu_beli(): void
    {
        $this->post(route('plp.pengajuan.mencukupi'), [
            'kode_barang' => 'MPK-0021',
            'toleransi' => 0,
            'minimum_baru' => 3,
        ])->assertRedirect(route('plp.pengajuan'))
            ->assertSessionHas('bad');

        $this->assertDatabaseMissing('pengajuan_plp', ['status' => 'mencukupi']);

        $this->post(route('plp.pengajuan.mencukupi'), [
            'kode_barang' => 'MPK-0021',
            'toleransi' => 0,
            'minimum_baru' => 3,
            'catatan' => 'Stok cadangan dari lab lain',
        ])->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_plp', ['status' => 'mencukupi', 'pesan' => 0]);
    }

    public function test_pengajuan_mencukupi_tidak_muncul_di_pembelian(): void
    {
        $this->post(route('plp.pengajuan.mencukupi'), [
            'kode_barang' => 'MPK-0028',
            'toleransi' => 0,
            'minimum_baru' => 2,
        ]);

        $id = DB::table('pengajuan_plp')->where('status', 'mencukupi')->value('id_pengajuan_plp');
        $this->assertNotNull($id);

        session()->forget('ok');

        $this->get(route('plp.pembelian'))
            ->assertOk()
            ->assertDontSee($id);
    }

    public function test_stok_efektif_baja_pejal_menghitung_pesan_berjalan_dan_permintaan_tertampung(): void
    {
        DB::table('pengajuan_dosen')->insert([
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

        DB::table('detail_pengajuan_dosen')->insert([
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
        DB::table('pengajuan_dosen')->insert([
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

        DB::table('detail_pengajuan_dosen')->insert([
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
            'pesan' => 5,
            'harga_satuan' => 120000,
            'status' => 'menunggu',
        ]);
    }
}