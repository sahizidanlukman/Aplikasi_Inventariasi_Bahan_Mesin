<?php

namespace Tests\Feature\Plp;

use App\Models\PengajuanPlp;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembelianPengadaanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_pembelian_menampilkan_pengajuan_disetujui_dengan_pesan_tambahan_dan_harga(): void
    {
        PengajuanPlp::where('id_pengajuan_plp', 'PPLP-2026-001')->update([
            'status' => 'disetujui',
            'status_persetujuan' => 'disetujui',
            'tanggal_persetujuan' => now()->toDateString(),
            'pesan_tambahan' => 2,
            'harga_satuan' => 100000,
        ]);

        $this->get(route('plp.pembelian'))
            ->assertOk()
            ->assertSee('PPLP-2026-001')
            ->assertSee('1.000.000')
            ->assertSee('value="10"', false);

        $this->post(route('plp.pembelian.simpan'), [
            'id_pengajuan_plp' => 'PPLP-2026-001',
            'tanggal_pembelian' => now()->toDateString(),
            'item' => [
                'MPK-0012' => [
                    'jumlah_dibeli' => 10,
                    'satuan' => 'batang',
                ],
            ],
        ])->assertRedirect(route('plp.pembelian'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('detail_pembelian', [
            'kode_barang' => 'MPK-0012',
            'jumlah_dibeli' => 10,
        ]);
        $this->assertDatabaseHas('pengajuan_plp', [
            'id_pengajuan_plp' => 'PPLP-2026-001',
            'status' => 'dipesan',
        ]);
    }
}
