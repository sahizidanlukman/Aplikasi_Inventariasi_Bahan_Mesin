<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\FormPengambilan;
use App\Models\Pemasukan;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\Pengeluaran;
use App\Models\PermintaanMhs;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TeknisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_role_protection_for_teknisi_routes(): void
    {
        $this->get('/teknisi/dashboard')->assertRedirect('/login');
        $this->get('/teknisi/masuk')->assertRedirect('/login');
        $this->get('/teknisi/tinjau')->assertRedirect('/login');
        $this->get('/teknisi/keluar')->assertRedirect('/login');
        $this->get('/teknisi/opname')->assertRedirect('/login');
        $this->get('/teknisi/stok')->assertRedirect('/login');

        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();
        $this->actingAs($dosenUser)
            ->get('/teknisi/dashboard')
            ->assertRedirect('/dosen/pengajuan');
    }

    public function test_teknisi_can_open_all_pages_and_sees_sidebar_menu(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        $dashboard = $this->actingAs($teknisiUser)->get('/teknisi/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('Dashboard Teknisi Lab');
        $dashboard->assertSee('Barang Masuk &amp; Rak', false);
        $dashboard->assertSee('Tinjau Permintaan Mhs');
        $dashboard->assertSee('Stock Opname');
        $dashboard->assertSee('MPK-0012');

        $this->actingAs($teknisiUser)->get('/teknisi/masuk')->assertOk()->assertSee('Form Penerimaan Barang Masuk');
        $this->actingAs($teknisiUser)->get('/teknisi/tinjau')->assertOk()->assertSee('Tinjau Permintaan Mahasiswa');
        $this->actingAs($teknisiUser)->get('/teknisi/keluar')->assertOk()->assertSee('Form Pencatatan Barang Keluar');
        $this->actingAs($teknisiUser)->get('/teknisi/opname')->assertOk()->assertSee('Form Input Stock Opname');
        $this->actingAs($teknisiUser)->get('/teknisi/stok')->assertOk()->assertSee('Daftar Stok Bahan');
    }

    public function test_teknisi_barang_masuk_updates_stock_and_rack_placement_atomically(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();
        $stokAwal = (int) Barang::findOrFail('MPK-0012')->stok;
        $rakAwal = (int) DB::table('penempatan_rak')
            ->where('id_area', 'AR-02')
            ->where('nomor_lemari', 'LM-02')
            ->where('nomor_rak', 'A-02')
            ->where('kode_barang', 'MPK-0012')
            ->value('jumlah_di_rak');

        $response = $this->actingAs($teknisiUser)->post('/teknisi/masuk', [
            'sumber_jenis' => 'langsung',
            'sumber_langsung' => 'Pembelian Langsung Lab',
            'tanggal_masuk' => '2026-12-27',
            'kode_barang' => 'MPK-0012',
            'jumlah_masuk' => 150,
            'id_area' => 'AR-02',
            'nomor_lemari' => 'LM-02',
            'nomor_rak' => 'A-02',
            'catatan' => 'Pengiriman batch tambahan',
        ]);

        $response->assertRedirect('/teknisi/masuk');
        $response->assertSessionHas('ok');

        $this->assertSame($stokAwal + 150, (int) Barang::findOrFail('MPK-0012')->stok);

        $rakBaru = (int) DB::table('penempatan_rak')
            ->where('id_area', 'AR-02')
            ->where('nomor_lemari', 'LM-02')
            ->where('nomor_rak', 'A-02')
            ->where('kode_barang', 'MPK-0012')
            ->value('jumlah_di_rak');
        $this->assertSame($rakAwal + 150, $rakBaru);

        $pemasukan = Pemasukan::where('sumber_masuk', 'Pembelian Langsung Lab')->first();
        $this->assertNotNull($pemasukan);
        $this->assertNull($pemasukan->dicek_plp);
        $this->assertDatabaseHas('detail_pemasukan', [
            'id_pemasukan' => $pemasukan->id_pemasukan,
            'kode_barang' => 'MPK-0012',
            'jumlah_masuk' => 150,
        ]);
    }

    public function test_teknisi_barang_masuk_from_pembelian_plp_reference(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        PengajuanPlp::where('id_pengajuan_plp', 'PPLP-2026-001')->update(['status' => 'dipesan']);
        DB::table('pembelian')->insert([
            'id_pembelian' => 'PMB-2026-001',
            'id_pengajuan_plp' => 'PPLP-2026-001',
            'nip_plp' => '198801012015041001',
            'tanggal_pembelian' => '2026-12-26',
            'tanggal_diterima' => '2026-12-27',
        ]);
        DB::table('detail_pembelian')->insert([
            'id_pembelian' => 'PMB-2026-001',
            'kode_barang' => 'MPK-0012',
            'jumlah_dibeli' => 200,
            'satuan' => 'cm',
        ]);

        $this->actingAs($teknisiUser)->get('/teknisi/dashboard')
            ->assertOk()
            ->assertSee('PMB-2026-001');

        $this->actingAs($teknisiUser)->post('/teknisi/masuk', [
            'sumber_jenis' => 'pembelian_plp',
            'id_pembelian' => 'PMB-2026-001',
            'tanggal_masuk' => '2026-12-27',
            'kode_barang' => 'MPK-0012',
            'jumlah_masuk' => 200,
            'id_area' => 'AR-02',
            'nomor_lemari' => 'LM-02',
            'nomor_rak' => 'A-02',
        ])->assertRedirect('/teknisi/masuk')->assertSessionHas('ok');

        $this->assertDatabaseHas('pemasukan', [
            'sumber_masuk' => 'Pembelian PLP: PMB-2026-001',
        ]);
        $this->assertSame(201, (int) Barang::findOrFail('MPK-0012')->stok);
    }

    public function test_teknisi_approves_student_request_creates_form_and_pengeluaran_and_deducts_stock(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        PermintaanMhs::create([
            'id_permintaan' => 'PMH20261227001',
            'nim' => '231211001',
            'id_pengajuan_dosen' => 'PDSN-2026-001',
            'tanggal_permintaan' => '2026-12-27',
            'tipe_ambil' => 'individu',
            'total_jatah' => 2,
            'jumlah' => 2,
            'sisa_ambil' => 0,
            'kelas' => '2B-TM',
            'sub_praktikum' => 'Bubut Bertingkat',
            'status' => 'menunggu',
            'catatan' => 'Praktikum sesi pagi',
        ]);

        $stokAwal = (int) Barang::findOrFail('MPK-0018')->stok;

        $response = $this->actingAs($teknisiUser)->post('/teknisi/tinjau/PMH20261227001/setujui', [
            'kode_barang' => 'MPK-0018',
            'jumlah_diambil' => 2,
            'lokasi_rak' => 'AR-02|LM-03|A-03',
            'kondisi_barang' => 'Baik',
            'catatan' => 'Diserahkan di loket lab',
        ]);

        $response->assertRedirect('/teknisi/tinjau');
        $response->assertSessionHas('ok');

        $this->assertSame('selesai', PermintaanMhs::findOrFail('PMH20261227001')->status);
        $this->assertSame($stokAwal - 2, (int) Barang::findOrFail('MPK-0018')->stok);

        $form = FormPengambilan::where('id_permintaan', 'PMH20261227001')->first();
        $this->assertNotNull($form);
        $this->assertDatabaseHas('detail_pengambilan', [
            'id_form' => $form->id_form,
            'kode_barang' => 'MPK-0018',
            'jumlah_diambil' => 2,
        ]);

        $pengeluaran = Pengeluaran::where('keperluan', 'like', '%PMH20261227001%')->first();
        $this->assertNotNull($pengeluaran);
        $this->assertNull($pengeluaran->dicek_plp);
        $this->assertDatabaseHas('detail_pengeluaran', [
            'id_pengeluaran' => $pengeluaran->id_pengeluaran,
            'kode_barang' => 'MPK-0018',
            'jumlah_keluar' => 2,
        ]);
    }

    public function test_teknisi_rejects_student_request_requires_reason(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        PermintaanMhs::create([
            'id_permintaan' => 'PMH20261227002',
            'nim' => '231211002',
            'id_pengajuan_dosen' => 'PDSN-2026-001',
            'tanggal_permintaan' => '2026-12-27',
            'tipe_ambil' => 'individu',
            'jumlah' => 5,
            'kelas' => '2B-TM',
            'status' => 'menunggu',
            'catatan' => 'Praktikum',
        ]);

        $this->actingAs($teknisiUser)->post('/teknisi/tinjau/PMH20261227002/tolak', [
            'alasan' => '',
        ])->assertSessionHasErrors('alasan');

        $this->actingAs($teknisiUser)->post('/teknisi/tinjau/PMH20261227002/tolak', [
            'alasan' => 'Jadwal praktikum ditunda minggu depan.',
        ])->assertRedirect('/teknisi/tinjau')->assertSessionHas('ok');

        $rejected = PermintaanMhs::findOrFail('PMH20261227002');
        $this->assertSame('ditolak', $rejected->status);
        $this->assertSame('Jadwal praktikum ditunda minggu depan.', $rejected->catatan);
    }

    public function test_teknisi_barang_keluar_validates_non_negative_stock_and_records_pengeluaran(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        // Stok MPK-0012 = 1, minta keluar 25 -> harus gagal
        $this->actingAs($teknisiUser)->post('/teknisi/keluar', [
            'tanggal_keluar' => '2026-12-27',
            'keperluan' => 'Praktikum Kelas 2B-TM',
            'kode_barang' => 'MPK-0012',
            'jumlah_keluar' => 25,
            'gagal_potong' => 0,
        ])->assertSessionHas('bad');

        $this->assertSame(1, (int) Barang::findOrFail('MPK-0012')->stok);

        // Minta keluar 5 dari MPK-0028 (stok = 15) dengan gagal_potong = 1 -> berhasil
        $this->actingAs($teknisiUser)->post('/teknisi/keluar', [
            'tanggal_keluar' => '2026-12-27',
            'keperluan' => 'Pemotongan Kelas 2B-TM',
            'kode_barang' => 'MPK-0028',
            'jumlah_keluar' => 5,
            'gagal_potong' => 1,
            'lokasi_rak' => 'AR-02|LM-03|A-03',
            'catatan' => 'Pemotongan batang aluminium',
        ])->assertRedirect('/teknisi/keluar')->assertSessionHas('ok');

        $this->assertSame(10, (int) Barang::findOrFail('MPK-0028')->stok);
        $pengeluaran = Pengeluaran::where('keperluan', 'Pemotongan Kelas 2B-TM')->first();
        $this->assertNotNull($pengeluaran);
        $this->assertDatabaseHas('detail_pengeluaran', [
            'id_pengeluaran' => $pengeluaran->id_pengeluaran,
            'kode_barang' => 'MPK-0028',
            'jumlah_keluar' => 5,
            'gagal_potong' => 1,
        ]);
    }

    public function test_teknisi_submits_stock_opname_and_filters_stok_monitoring(): void
    {
        $teknisiUser = User::where('role', 'teknisi')->firstOrFail();

        // MPK-0018 stok sistem = 3, stok fisik = 2 => selisih = -1
        $this->actingAs($teknisiUser)->post('/teknisi/opname', [
            'tanggal_opname' => '2026-12-27',
            'kode_barang' => 'MPK-0018',
            'stok_fisik' => 2,
            'kondisi' => 'Berkurang sedikit akibat pemakaian',
            'catatan' => 'Cek Rak A-03',
        ])->assertRedirect('/teknisi/opname')->assertSessionHas('ok');

        $opn = StockOpname::where('kode_barang', 'MPK-0018')->first();
        $this->assertNotNull($opn);
        $this->assertSame(3, (int) $opn->stok_sistem);
        $this->assertSame(2, (int) $opn->stok_fisik);
        $this->assertSame(-1, (int) $opn->selisih);
        $this->assertSame('menunggu_cek_plp', $opn->status);

        // Monitoring stok kritis
        $kritis = $this->actingAs($teknisiUser)->get('/teknisi/stok?status_stok=kritis');
        $kritis->assertOk();
        $kritis->assertSee('MPK-0012');
        $kritis->assertDontSee('MPK-0018');
    }
}
