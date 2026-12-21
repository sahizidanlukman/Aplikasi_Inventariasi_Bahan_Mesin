<?php

namespace Tests\Feature\Plp;

use App\Models\Barang;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModulStokDanLokasiPlpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_dashboard_plp_menampilkan_ringkasan_stok_dan_area(): void
    {
        $respons = $this->get(route('plp.dashboard'));

        $respons->assertOk()
            ->assertSee('Dashboard PLP')
            ->assertSee('Baja Pejal ST37')
            ->assertSee('MPK-0012')
            ->assertSee('Area Fabrikasi &amp; Pengelasan', false)
            ->assertSee('Area Permesinan Bubut');
    }

    public function test_halaman_stok_dapat_memfilter_barang_berdasarkan_kata_kunci_dan_status(): void
    {
        $responsMenipis = $this->get(route('plp.stok', ['status_stok' => 'perhatian']));
        $responsMenipis->assertOk()
            ->assertSee('MPK-0012')
            ->assertDontSee('MPK-0018');

        $responsCari = $this->get(route('plp.stok', ['cari' => 'kuningan']));
        $responsCari->assertOk()
            ->assertSee('Kuningan Batangan')
            ->assertDontSee('Baja Pejal ST37');
    }

    public function test_plp_dapat_menambah_mengubah_dan_menghapus_barang_baru(): void
    {
        $responsSimpan = $this->post(route('plp.stok.simpan'), [
            'kode_barang' => 'mpk-0099',
            'kode_kategori' => 'KAT-KNS',
            'nama' => 'Elektroda Las RD-260',
            'ukuran' => 'Ø2.6 mm × 350 mm',
            'spesifikasi' => 'Kemasan 5 kg',
            'satuan' => 'batang',
            'ukuran_pcs' => 1,
            'stok' => 120,
            'minimum' => 30,
            'lab' => 'Lab Fabrikasi',
        ]);

        $responsSimpan->assertRedirect(route('plp.stok'));
        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'MPK-0099',
            'nama' => 'Elektroda Las RD-260',
            'stok' => 120,
            'minimum' => 30,
        ]);

        $responsUbah = $this->put(route('plp.stok.perbarui', 'MPK-0099'), [
            'kode_kategori' => 'KAT-KNS',
            'nama' => 'Elektroda Las RD-260 Revisi',
            'ukuran' => 'Ø3.2 mm × 350 mm',
            'spesifikasi' => 'Kemasan 5 kg',
            'satuan' => 'batang',
            'ukuran_pcs' => 1,
            'stok' => 95,
            'minimum' => 40,
            'lab' => 'Lab Fabrikasi',
        ]);

        $responsUbah->assertRedirect(route('plp.stok'));
        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'MPK-0099',
            'nama' => 'Elektroda Las RD-260 Revisi',
            'stok' => 95,
            'minimum' => 40,
        ]);

        $responsHapus = $this->delete(route('plp.stok.hapus', 'MPK-0099'));
        $responsHapus->assertRedirect(route('plp.stok'));
        $this->assertDatabaseMissing('barang', ['kode_barang' => 'MPK-0099']);
    }

    public function test_penghapusan_barang_yang_masih_terkait_penempatan_ditolak_dengan_aman(): void
    {
        $respons = $this->delete(route('plp.stok.hapus', 'MPK-0012'));

        $respons->assertRedirect(route('plp.stok'))
            ->assertSessionHas('bad');

        $this->assertNotNull(Barang::find('MPK-0012'));
    }

    public function test_validasi_tambah_barang_menolak_kode_duplikat_dan_nilai_negatif(): void
    {
        $respons = $this->from(route('plp.stok'))->post(route('plp.stok.simpan'), [
            'kode_barang' => 'mpk-0012',
            'kode_kategori' => 'KAT-LGM',
            'nama' => 'Duplikat',
            'ukuran' => '10 mm',
            'satuan' => 'cm',
            'stok' => -5,
            'minimum' => -1,
            'lab' => 'Lab Fabrikasi',
        ]);

        $respons->assertRedirect(route('plp.stok'))
            ->assertSessionHasErrors(['kode_barang', 'stok', 'minimum']);
    }

    public function test_peringatan_stok_menampilkan_barang_di_bawah_minimum_dan_bisa_update_minimum(): void
    {
        $respons = $this->get(route('plp.peringatan'));

        $respons->assertOk()
            ->assertSee('MPK-0012')
            ->assertSee('Baja Pejal ST37')
            ->assertSee('PPLP-2026-001')
            ->assertDontSee('MPK-0018');

        $responsUpdate = $this->patch(route('plp.peringatan.perbarui_minimum', 'MPK-0012'), [
            'minimum' => 1,
        ]);

        $responsUpdate->assertRedirect(route('plp.peringatan'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'MPK-0012',
            'minimum' => 1,
        ]);

        $this->get(route('plp.peringatan'))
            ->assertOk()
            ->assertSee('Tidak ada peringatan stok minimum')
            ->assertDontSee('<td>', false);
    }

    public function test_halaman_lokasi_menampilkan_hierarki_area_lemari_rak_dan_rekap_penempatan(): void
    {
        DB::table('penempatan_area')->insert([
            'id_area' => 'AR-02',
            'kode_barang' => 'MPK-0018',
            'jumlah_di_area' => 300,
        ]);

        DB::table('penempatan_lemari')->insert([
            'id_area' => 'AR-02',
            'nomor_lemari' => 'LM-03',
            'kode_barang' => 'MPK-0018',
            'jumlah_di_lemari' => 300,
        ]);

        $responsHierarki = $this->get(route('plp.rak'));
        $responsHierarki->assertOk()
            ->assertSee('Area Fabrikasi &amp; Pengelasan', false)
            ->assertSee('Lemari Bahan Bubut')
            ->assertSee('Rak A-02')
            ->assertSee('Baja Pejal ST37');

        $responsFilter = $this->get(route('plp.rak', ['area' => 'AR-01']));
        $responsFilter->assertOk()
            ->assertSee('Plat Baja 1 mm')
            ->assertDontSee('Rak A-02')
            ->assertDontSee('Baja Pejal ST37');

        $responsRekap = $this->get(route('plp.rak', ['tab' => 'rekap']));
        $responsRekap->assertOk()
            ->assertSee('Kuningan Batangan')
            ->assertSee('300');

        $this->patch(route('plp.rak.perbarui_status'), [
            'id_area' => 'AR-01',
            'nomor_lemari' => 'LM-01',
            'nomor_rak' => 'A-01',
            'status_kapasitas' => 'hampir_penuh',
        ])->assertRedirect(route('plp.rak'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('rak', [
            'id_area' => 'AR-01',
            'nomor_lemari' => 'LM-01',
            'nomor_rak' => 'A-01',
            'status_kapasitas' => 'hampir_penuh',
        ]);
    }

    public function test_plp_dapat_menambah_area_lemari_dan_rak_baru(): void
    {
        $this->post(route('plp.rak.tambah_area'), [
            'id_area' => 'ar-03',
            'nama_area' => 'Area CNC',
        ])->assertRedirect(route('plp.rak'))->assertSessionHas('ok');

        $this->assertDatabaseHas('area', ['id_area' => 'AR-03', 'nama_area' => 'Area CNC']);

        $this->post(route('plp.rak.tambah_lemari'), [
            'id_area' => 'AR-03',
            'nomor_lemari' => 'lm-04',
            'nama_lemari' => 'Lemari CNC 1',
        ])->assertRedirect(route('plp.rak'))->assertSessionHas('ok');

        $this->assertDatabaseHas('lemari', ['id_area' => 'AR-03', 'nomor_lemari' => 'LM-04']);

        $this->post(route('plp.rak.tambah_rak'), [
            'id_area' => 'AR-03',
            'nomor_lemari' => 'LM-04',
            'nomor_rak' => 'a-04',
            'nama_rak' => 'Rak Mata Potong',
            'status_kapasitas' => 'kosong',
        ])->assertRedirect(route('plp.rak'))->assertSessionHas('ok');

        $this->assertDatabaseHas('rak', [
            'id_area' => 'AR-03',
            'nomor_lemari' => 'LM-04',
            'nomor_rak' => 'A-04',
            'nama_rak' => 'Rak Mata Potong',
            'status_kapasitas' => 'kosong',
        ]);
    }
}
