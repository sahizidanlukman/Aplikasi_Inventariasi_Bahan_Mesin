<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenKalabTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login_for_dosen_and_kalab_routes(): void
    {
        $this->get('/dosen/pengajuan')->assertRedirect('/login');
        $this->get('/kalab/approval')->assertRedirect('/login');
        $this->get('/kalab/monitoring')->assertRedirect('/login');
        $this->get('/kalab/peringatan')->assertRedirect('/login');
    }

    public function test_dosen_biasa_cannot_access_kalab_routes(): void
    {
        $dosenUser = User::where('username', 'dosen')->firstOrFail();

        $this->actingAs($dosenUser)
            ->get('/kalab/approval')
            ->assertRedirect('/dosen/pengajuan');

        $this->actingAs($dosenUser)
            ->get('/kalab/monitoring')
            ->assertRedirect('/dosen/pengajuan');

        $this->actingAs($dosenUser)
            ->get('/kalab/peringatan')
            ->assertRedirect('/dosen/pengajuan');
    }

    public function test_dosen_biasa_catalog_hides_stock_numbers(): void
    {
        $dosenUser = User::where('username', 'dosen')->firstOrFail();

        $response = $this->actingAs($dosenUser)->get('/dosen/pengajuan');

        $response->assertOk();
        $response->assertSee('Baja Pejal ST37');
        $response->assertSee('Logam Batangan');
        $response->assertDontSee('Stok:');
    }

    public function test_dosen_can_sync_matkul_diampu(): void
    {
        $dosenUser = User::where('username', 'dosen')->firstOrFail();

        $response = $this->actingAs($dosenUser)->post('/dosen/matkul', [
            'kode_matkuls' => ['MK-01', 'MK-03'],
        ]);

        $response->assertRedirect('/dosen/pengajuan?tab=matkul');
        $this->assertDatabaseHas('dosen_matkul', [
            'nip_dosen' => '198508192012121003',
            'kode_matkul' => 'MK-03',
        ]);
        $this->assertDatabaseMissing('dosen_matkul', [
            'nip_dosen' => '198508192012121003',
            'kode_matkul' => 'MK-02',
        ]);
    }

    public function test_dosen_can_submit_multi_item_pengajuan_and_see_it_in_riwayat(): void
    {
        $dosenUser = User::where('username', 'dosen')->firstOrFail();

        $response = $this->actingAs($dosenUser)->post('/dosen/pengajuan', [
            'kode_matkul' => 'MK-01',
            'jenis_pengajuan' => 'usulan_2smt',
            'kelas' => '2A-TM',
            'sub_praktikum' => 'Bubut Ulir',
            'jml_mhs' => 28,
            'ukuran_per_mhs' => 15,
            'ukuran_pcs' => 100,
            'catatan' => 'Kebutuhan semester depan',
            'items' => [
                'MPK-0012' => 420,
                'MPK-0018' => 100,
                'MPK-0021' => 0,
            ],
        ]);

        $response->assertRedirect('/dosen/pengajuan?tab=riwayat');

        $created = PengajuanDosen::where('kelas', '2A-TM')->first();
        $this->assertNotNull($created);
        $this->assertSame('menunggu', $created->status);
        $this->assertSame('usulan_2smt', $created->jenis_pengajuan);
        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 420,
        ]);
        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0018',
            'jumlah_diminta' => 100,
        ]);
        $this->assertDatabaseMissing('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0021',
        ]);
    }

    public function test_dosen_cannot_submit_unassigned_matkul_or_empty_items(): void
    {
        $dosenUser = User::where('username', 'dosen')->firstOrFail();

        // MK-03 tidak diampu oleh Pak Irfan (hanya MK-01 & MK-02)
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'kode_matkul' => 'MK-03',
                'jenis_pengajuan' => 'permintaan_pakai',
                'items' => ['MPK-0012' => 10],
            ])
            ->assertSessionHas('bad');

        // Semua jumlah 0
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'kode_matkul' => 'MK-01',
                'jenis_pengajuan' => 'permintaan_pakai',
                'items' => ['MPK-0012' => 0],
            ])
            ->assertSessionHas('bad');
    }

    public function test_kalab_can_access_dosen_and_kalab_pages(): void
    {
        $kalabUser = User::where('username', 'dosen.kalab')->firstOrFail();

        $this->actingAs($kalabUser)->get('/kalab/approval')->assertOk()->assertSee('PPLP-2026-001');
        $this->actingAs($kalabUser)->get('/kalab/monitoring')->assertOk()->assertSee('PDSN-2026-001');
        $this->actingAs($kalabUser)->get('/kalab/monitoring?tab=plp')->assertOk()->assertSee('PPLP-2026-001');
        $this->actingAs($kalabUser)->get('/kalab/peringatan')->assertOk()->assertSee('MPK-0012');
        $this->actingAs($kalabUser)->get('/dosen/pengajuan')->assertOk()->assertSee('MK-03');
    }

    public function test_kalab_can_approve_pengajuan_plp_and_cannot_redecide(): void
    {
        $kalabUser = User::where('username', 'dosen.kalab')->firstOrFail();

        $response = $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'disetujui',
            'catatan' => 'Silakan lanjut proses pembelian.',
        ]);

        $response->assertRedirect('/kalab/approval');
        $response->assertSessionHas('ok');

        $plpReq = PengajuanPlp::findOrFail('PPLP-2026-001');
        $this->assertSame('197805122005011002', $plpReq->nip_kalab);
        $this->assertSame('disetujui', $plpReq->status);
        $this->assertSame('disetujui', $plpReq->status_persetujuan);
        $this->assertNotNull($plpReq->tanggal_persetujuan);
        $this->assertStringContainsString('Silakan lanjut proses pembelian.', (string) $plpReq->catatan);

        // Tidak boleh diputuskan ulang setelah tidak menunggu
        $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'ditolak',
            'catatan' => 'Berubah pikiran',
        ])->assertSessionHas('bad');
    }

    public function test_kalab_reject_requires_catatan_and_updates_status(): void
    {
        $kalabUser = User::where('username', 'dosen.kalab')->firstOrFail();

        // Tolak tanpa catatan harus gagal validasi
        $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'ditolak',
            'catatan' => '',
        ])->assertSessionHasErrors('catatan');

        // Tolak dengan catatan
        $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'ditolak',
            'catatan' => 'Anggaran dialihkan ke semester ganjil.',
        ])->assertSessionHas('ok');

        $plpReq = PengajuanPlp::findOrFail('PPLP-2026-001');
        $this->assertSame('ditolak', $plpReq->status);
        $this->assertSame('ditolak', $plpReq->status_persetujuan);
        $this->assertStringContainsString('Anggaran dialihkan ke semester ganjil.', (string) $plpReq->catatan);
    }

    public function test_kalab_peringatan_lists_low_stock_items_only_in_kritis_mode(): void
    {
        $kalabUser = User::where('username', 'dosen.kalab')->firstOrFail();

        // Di seeder: MPK-0012 stok=10 < min=120 (kritis), MPK-0018 stok=300 >= min=50 (aman)
        $response = $this->actingAs($kalabUser)->get('/kalab/peringatan?mode=kritis');
        $response->assertOk();
        $response->assertSee('MPK-0012');
        $response->assertDontSee('MPK-0018');

        $allResponse = $this->actingAs($kalabUser)->get('/kalab/peringatan?mode=semua');
        $allResponse->assertOk();
        $allResponse->assertSee('MPK-0012');
        $allResponse->assertSee('MPK-0018');

        $this->assertTrue(Barang::findOrFail('MPK-0012')->isLowStock());
        $this->assertFalse(Barang::findOrFail('MPK-0018')->isLowStock());
    }
}

