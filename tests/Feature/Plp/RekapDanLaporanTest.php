<?php

namespace Tests\Feature\Plp;

use App\Models\PengajuanPlp;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapDanLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_rekap_plp_menampilkan_status_baru_tambahan_kalab_dan_harga(): void
    {
        PengajuanPlp::where('id_pengajuan_plp', 'PPLP-2026-001')->update([
            'status' => 'menunggu_kajur',
            'pesan_tambahan' => 2,
            'harga_satuan' => 50000,
        ]);

        $this->get(route('plp.rekap', ['tab' => 'plp', 'status' => 'menunggu_kajur']))
            ->assertOk()
            ->assertSee('PPLP-2026-001')
            ->assertSee('MENUNGGU_KAJUR')
            ->assertSee('+2')
            ->assertSee('500.000');
    }

    public function test_halaman_laporan_menampilkan_pengadaan_total_keseluruhan_dan_bahan_mencukupi(): void
    {
        PengajuanPlp::where('id_pengajuan_plp', 'PPLP-2026-001')->update([
            'harga_satuan' => 100000,
            'pesan_tambahan' => 1,
        ]);

        $this->get(route('plp.laporan'))
            ->assertOk()
            ->assertSee('Laporan Pengadaan Bahan')
            ->assertSee('Baja Pejal ST37')
            ->assertSee('900.000')
            ->assertSee('Aluminium Batangan')
            ->assertSee('Mencukupi, tidak perlu beli');
    }
}
