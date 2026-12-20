<?php

namespace Tests\Feature\Plp;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CekBarangOpnameTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_rincian_opname_menghitung_stok_awal_masuk_keluar_dan_hitungan(): void
    {
        $this->get(route('plp.cek_barang', ['tab' => 'opname']))
            ->assertOk()
            ->assertSee('OPN-2026-001')
            ->assertSee('2 awal + 0 masuk - 1 keluar = 1')
            ->assertSee('OPN-2026-000')
            ->assertSee('(perkiraan)');
    }
}
