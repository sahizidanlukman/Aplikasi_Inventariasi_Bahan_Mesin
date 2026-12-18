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
}
