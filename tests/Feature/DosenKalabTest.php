<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Mahasiswa;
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
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();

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

    public function test_dosen_and_kalab_catalog_shows_clean_card_details_and_research_mode_option(): void
    {
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        foreach ([$dosenUser, $kalabUser] as $user) {
            $response = $this->actingAs($user)->get('/dosen/pengajuan');

            $response->assertOk();
            $response->assertSee('Baja Pejal ST37');
            $response->assertSee('Aluminium seri 6061, Ø35 mm');
            $response->assertSee('Permintaan Bahan Praktikum (Mahasiswa)');
            $response->assertSee('Penelitian Pribadi Dosen');
            $response->assertSee('Kebutuhan / Mhs (cm)');
            $response->assertSee('Ukuran / Mhs (P &times; L, mm)', false);
            $response->assertSee('name="sheet_items[MPK-0021][panjang]"', false);
            $response->assertSee('name="sheet_items[MPK-0021][lebar]"', false);
            $response->assertDontSee('name="items[MPK-0021]"', false);
            $response->assertDontSee('Satuan:');
            $response->assertDontSee('Stok:');
            $response->assertDontSee('usulan_2smt');
            $response->assertDontSee('name="jml_mhs"', false);
        }
    }

    public function test_matkul_tab_is_read_only_for_dosen_biasa_and_kalab(): void
    {
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        foreach ([$dosenUser, $kalabUser] as $user) {
            $response = $this->actingAs($user)->get('/dosen/pengajuan?tab=matkul');
            $response->assertOk();
            $response->assertSee('Informasi Dosen');
            $response->assertSee('Mata Kuliah Aktif yang Diampu');
            $response->assertDontSee('Simpan Mata Kuliah Diampu');

            $this->actingAs($user)
                ->post('/dosen/matkul', ['kode_matkuls' => ['MK-01']])
                ->assertNotFound();
        }
    }

    public function test_dosen_submits_praktikum_request_with_automatic_student_multiplier_and_lembar_pxl(): void
    {
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();
        $jmlMhs = Mahasiswa::where('kelas', '2B-TM')->count();
        $this->assertGreaterThan(0, $jmlMhs);

        // MPK-0021 berukuran 1200 x 2400 mm (2.880.000 mm^2/lembar).
        $panjang = 1000;
        $lebar = 2000;
        $expectedLembar = (int) ceil(($panjang * $lebar * $jmlMhs) / (1200 * 2400));

        $response = $this->actingAs($dosenUser)->post('/dosen/pengajuan', [
            'jenis_pengajuan' => 'permintaan_pakai',
            'kode_matkul' => 'MK-01',
            'kelas' => '2B-TM',
            'sub_praktikum' => 'Bubut & Plat',
            'catatan' => 'Kebutuhan praktikum mingguan',
            'items' => [
                'MPK-0012' => 20,
                'MPK-0018' => 15.5,
            ],
            'sheet_items' => [
                'MPK-0021' => ['panjang' => $panjang, 'lebar' => $lebar],
            ],
        ]);

        $response->assertRedirect('/dosen/pengajuan?tab=riwayat');

        $created = PengajuanDosen::where('sub_praktikum', 'Bubut & Plat')->first();
        $this->assertNotNull($created);
        $this->assertSame('permintaan_pakai', $created->jenis_pengajuan);
        $this->assertSame('menunggu', $created->status);
        $this->assertSame('2B-TM', $created->kelas);
        $this->assertSame($jmlMhs, (int) $created->jml_mhs);

        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 20 * $jmlMhs,
        ]);
        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0018',
            'jumlah_diminta' => (int) ceil(15.5 * $jmlMhs),
        ]);
        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0021',
            'jumlah_diminta' => $expectedLembar,
        ]);

        $riwayat = $this->actingAs($dosenUser)->get('/dosen/pengajuan?tab=riwayat');
        $riwayat->assertOk();
        $riwayat->assertSee('Bubut &amp; Plat', false);
        $riwayat->assertSee('20 cm/mhs');
        $riwayat->assertSee("1000 × 2000 mm/mhs");
    }

    public function test_dosen_can_submit_personal_research_request_without_matkul_or_student_multiplier(): void
    {
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();

        // Penelitian pribadi: tidak perlu matkul/kelas, langsung sesuai jumlah diminta
        // MPK-0021: 600 x 800 mm = 480.000 mm^2 => 1 lembar
        $response = $this->actingAs($dosenUser)->post('/dosen/pengajuan', [
            'jenis_pengajuan' => 'penelitian',
            'judul_penelitian' => 'Uji Ketangguhan Baja ST37',
            'catatan' => 'Penelitian dosen mandiri',
            'items' => [
                'MPK-0012' => 45,
            ],
            'sheet_items' => [
                'MPK-0021' => ['panjang' => 600, 'lebar' => 800],
            ],
        ]);

        $response->assertRedirect('/dosen/pengajuan?tab=riwayat');
        $response->assertSessionHas('ok');

        $created = PengajuanDosen::where('jenis_pengajuan', 'penelitian')->first();
        $this->assertNotNull($created);
        $this->assertNull($created->kode_matkul);
        $this->assertNull($created->kelas);
        $this->assertNull($created->jml_mhs);
        $this->assertNull($created->ukuran_per_mhs);
        $this->assertSame('Uji Ketangguhan Baja ST37', $created->sub_praktikum);
        $this->assertSame('menunggu', $created->status);

        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 45,
        ]);
        $this->assertDatabaseHas('detail_pengajuan_dosen', [
            'id_pengajuan_dosen' => $created->id_pengajuan_dosen,
            'kode_barang' => 'MPK-0021',
            'jumlah_diminta' => 1,
        ]);

        $riwayat = $this->actingAs($dosenUser)->get('/dosen/pengajuan?tab=riwayat');
        $riwayat->assertOk();
        $riwayat->assertSee('Penelitian Pribadi Dosen');
        $riwayat->assertSee('Uji Ketangguhan Baja ST37');
        $riwayat->assertSee('45 cm');

        // Juga tampil rapi di monitoring Kalab dan tidak muncul di katalog permintaan mahasiswa
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();
        $this->actingAs($kalabUser)->get('/kalab/monitoring')
            ->assertOk()
            ->assertSee('Penelitian Pribadi Dosen')
            ->assertSee('Uji Ketangguhan Baja ST37');

        // Jika disetujui PLP, tetap tidak muncul di pilihan praktikum mahasiswa
        $created->update(['status' => 'disetujui']);
        $mhsUser = User::where('email', 'mhs@polban.ac.id')->firstOrFail();
        $this->actingAs($mhsUser)->get('/mahasiswa/permintaan')
            ->assertOk()
            ->assertDontSee('Uji Ketangguhan Baja ST37');
    }

    public function test_kalab_can_also_submit_research_and_praktikum_requests(): void
    {
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        $this->actingAs($kalabUser)->post('/dosen/pengajuan', [
            'jenis_pengajuan' => 'penelitian',
            'judul_penelitian' => 'Riset Material Komposit',
            'items' => ['MPK-0018' => 25],
        ])->assertRedirect('/dosen/pengajuan?tab=riwayat')->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_dosen', [
            'jenis_pengajuan' => 'penelitian',
            'sub_praktikum' => 'Riset Material Komposit',
            'kode_matkul' => null,
            'jml_mhs' => null,
        ]);
    }

    public function test_dosen_validation_for_research_and_praktikum_inputs(): void
    {
        $dosenUser = User::where('email', 'dosen@polban.ac.id')->firstOrFail();

        // Penelitian tanpa judul harus gagal validasi
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'jenis_pengajuan' => 'penelitian',
                'judul_penelitian' => '',
                'items' => ['MPK-0012' => 10],
            ])
            ->assertSessionHasErrors('judul_penelitian');

        // Lembar hanya isi panjang tanpa lebar harus gagal
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'jenis_pengajuan' => 'penelitian',
                'judul_penelitian' => 'Uji Plat',
                'sheet_items' => ['MPK-0021' => ['panjang' => 300, 'lebar' => 0]],
            ])
            ->assertSessionHas('bad');

        // MK-03 tidak diampu oleh Pak Irfan pada mode praktikum
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'jenis_pengajuan' => 'permintaan_pakai',
                'kode_matkul' => 'MK-03',
                'kelas' => '2B-TM',
                'items' => ['MPK-0012' => 10],
            ])
            ->assertSessionHas('bad');

        // Semua kebutuhan 0
        $this->actingAs($dosenUser)
            ->post('/dosen/pengajuan', [
                'jenis_pengajuan' => 'penelitian',
                'judul_penelitian' => 'Uji Kosong',
                'items' => ['MPK-0012' => 0],
            ])
            ->assertSessionHas('bad');
    }

    public function test_kalab_approval_displays_prominent_barang_name_and_other_kalab_pages(): void
    {
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        $approval = $this->actingAs($kalabUser)->get('/kalab/approval');
        $approval->assertOk();
        $approval->assertSee('PPLP-2026-001');
        $approval->assertSee('Baja Pejal ST37');
        $approval->assertSee('MPK-0012');

        $this->actingAs($kalabUser)->get('/kalab/monitoring')->assertOk()->assertSee('PDSN-2026-001');
        $this->actingAs($kalabUser)->get('/kalab/monitoring?tab=plp')->assertOk()->assertSee('PPLP-2026-001');
        $this->actingAs($kalabUser)->get('/kalab/peringatan')->assertOk()->assertSee('MPK-0012');
    }

    public function test_kalab_can_approve_pengajuan_plp_and_cannot_redecide(): void
    {
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        $response = $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'disetujui',
            'catatan' => 'Silakan lanjut ke Kajur.',
        ]);

        $response->assertRedirect('/kalab/approval');
        $response->assertSessionHas('ok');

        $plpReq = PengajuanPlp::findOrFail('PPLP-2026-001');
        $this->assertSame('197805122005011002', $plpReq->nip_kalab);
        $this->assertSame('menunggu_kajur', $plpReq->status);
        $this->assertSame('disetujui_kalab', $plpReq->status_persetujuan);
        $this->assertNotNull($plpReq->tanggal_persetujuan);
        $this->assertStringContainsString('Silakan lanjut ke Kajur.', (string) $plpReq->catatan);

        // Tidak boleh diputuskan ulang setelah tidak menunggu
        $this->actingAs($kalabUser)->post('/kalab/approval/PPLP-2026-001', [
            'keputusan' => 'ditolak',
            'catatan' => 'Berubah pikiran',
        ])->assertSessionHas('bad');
    }

    public function test_kalab_reject_requires_catatan_and_updates_status(): void
    {
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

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
        $this->assertSame('ditolak_kalab', $plpReq->status_persetujuan);
        $this->assertStringContainsString('Anggaran dialihkan ke semester ganjil.', (string) $plpReq->catatan);
    }

    public function test_kalab_peringatan_lists_low_stock_items_only_in_kritis_mode(): void
    {
        $kalabUser = User::where('email', 'dosen.kalab@polban.ac.id')->firstOrFail();

        // Di seeder: MPK-0012 stok=1 < min=2 (kritis), MPK-0018 stok=3 >= min=1 (aman)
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
