<?php

namespace Tests\Feature\Plp;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TinjauPengajuanDosenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('role', 'plp')->firstOrFail());
    }

    public function test_route_tolak_sudah_dihapus_dan_halaman_tinjau_tampil_dengan_satuan_pakai(): void
    {
        $this->assertFalse(Route::has('plp.tinjau.tolak'));

        DB::table('pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-099',
            'nip_dosen' => '198508192012121003',
            'kode_matkul' => 'MK-01',
            'nip_plp' => null,
            'id_pengajuan_plp' => null,
            'tanggal_pengajuan' => now()->toDateString(),
            'jenis_pengajuan' => 'usulan_2smt',
            'kelas' => '2B-TM',
            'sub_praktikum' => 'Bubut',
            'lab' => 'Lab Fabrikasi',
            'ukuran_pcs' => 100.00,
            'ukuran_per_mhs' => 10.00,
            'jml_mhs' => 20,
            'status' => 'menunggu',
            'keputusan' => null,
            'alasan_ditolak' => null,
            'tanggal_keputusan' => null,
            'catatan' => null,
        ]);

        DB::table('detail_pengajuan_dosen')->insert([
            'id_pengajuan_dosen' => 'PDSN-2026-099',
            'kode_barang' => 'MPK-0012',
            'jumlah_diminta' => 200,
            'id_pengajuan_plp' => null,
        ]);

        $this->get(route('plp.tinjau'))
            ->assertOk()
            ->assertSee('Konfirmasi')
            ->assertSee('Konfirmasi Semua (1)')
            ->assertSee('200 cm')
            ->assertSee('2 batang');
    }

    public function test_plp_dapat_konfirmasi_satu_dan_semua_pengajuan_menunggu(): void
    {
        DB::table('pengajuan_dosen')->insert([
            [
                'id_pengajuan_dosen' => 'PDSN-2026-101',
                'nip_dosen' => '198508192012121003',
                'kode_matkul' => 'MK-01',
                'nip_plp' => null,
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '2A-TM',
                'sub_praktikum' => 'Bubut',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 100.00,
                'ukuran_per_mhs' => 10.00,
                'jml_mhs' => 20,
                'status' => 'menunggu',
                'keputusan' => null,
                'alasan_ditolak' => null,
                'tanggal_keputusan' => null,
                'catatan' => null,
            ],
            [
                'id_pengajuan_dosen' => 'PDSN-2026-102',
                'nip_dosen' => '197805122005011002',
                'kode_matkul' => 'MK-03',
                'nip_plp' => null,
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => '3A-PM',
                'sub_praktikum' => 'Uji Bahan',
                'lab' => 'Lab Fabrikasi',
                'ukuran_pcs' => 100.00,
                'ukuran_per_mhs' => 10.00,
                'jml_mhs' => 20,
                'status' => 'menunggu',
                'keputusan' => null,
                'alasan_ditolak' => null,
                'tanggal_keputusan' => null,
                'catatan' => null,
            ],
        ]);

        $this->post(route('plp.tinjau.terima_semua'))
            ->assertRedirect(route('plp.tinjau', ['status' => 'menunggu']))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_dosen', [
            'id_pengajuan_dosen' => 'PDSN-2026-101',
            'status' => 'disetujui',
            'keputusan' => 'diterima',
            'nip_plp' => '198801012015041001',
        ]);

        $this->assertDatabaseHas('pengajuan_dosen', [
            'id_pengajuan_dosen' => 'PDSN-2026-102',
            'status' => 'disetujui',
            'keputusan' => 'diterima',
            'nip_plp' => '198801012015041001',
        ]);
    }
}
