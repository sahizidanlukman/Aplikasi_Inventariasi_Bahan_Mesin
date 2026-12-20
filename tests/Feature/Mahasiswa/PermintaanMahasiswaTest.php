<?php

namespace Tests\Feature\Mahasiswa;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermintaanMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'mahasiswa')->firstOrFail());
    }

    public function test_halaman_katalog_dan_permintaan_menampilkan_bahan_dan_pengajuan_tersedia(): void
    {
        $this->get(route('mahasiswa.permintaan'))
            ->assertOk()
            ->assertSee('Katalog &amp; Permintaan Bahan', false)
            ->assertSee('Baja Pejal ST37')
            ->assertSee('Kuningan Batangan')
            ->assertSee('Praktik Pemesinan Bubut');
    }

    public function test_mahasiswa_dapat_mengajukan_melihat_riwayat_dan_membatalkan_permintaan(): void
    {
        $this->post(route('mahasiswa.permintaan.simpan'), [
            'id_pengajuan_dosen' => 'PDSN-2026-001',
            'jumlah' => 5,
            'sub_praktikum' => 'Bubut Bertingkat',
            'keperluan' => 'Praktikum jobsheet 1',
        ])->assertRedirect(route('mahasiswa.riwayat'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('permintaan_mhs', [
            'nim' => '231211001',
            'id_pengajuan_dosen' => 'PDSN-2026-001',
            'jumlah' => 5,
            'status' => 'menunggu',
        ]);

        $idPermintaan = \Illuminate\Support\Facades\DB::table('permintaan_mhs')
            ->where('nim', '231211001')
            ->value('id_permintaan');

        $this->get(route('mahasiswa.riwayat'))
            ->assertOk()
            ->assertSee($idPermintaan)
            ->assertSee('Praktikum jobsheet 1');

        $this->patch(route('mahasiswa.riwayat.batal', $idPermintaan))
            ->assertRedirect(route('mahasiswa.riwayat'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('permintaan_mhs', [
            'id_permintaan' => $idPermintaan,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_permintaan_melebihi_sisa_jatah_ditolak(): void
    {
        $this->post(route('mahasiswa.permintaan.simpan'), [
            'id_pengajuan_dosen' => 'PDSN-2026-001',
            'jumlah' => 999,
            'keperluan' => 'Melebihi jatah',
        ])->assertRedirect(route('mahasiswa.permintaan'))
            ->assertSessionHas('bad');
    }
}
