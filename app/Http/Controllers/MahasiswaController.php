<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mahasiswa\SimpanPermintaanRequest;
use App\Models\Mahasiswa;
use App\Services\LayananPermintaanMahasiswa;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function __construct(
        private readonly LayananPermintaanMahasiswa $layanan
    ) {}

    // Katalog bahan + form permintaan pengambilan bahan praktikum individu.
    public function permintaan(Request $request): View
    {
        $mahasiswa = $this->mahasiswaLogin();

        $filter = [
            'cari' => (string) $request->query('cari', ''),
            'kategori' => (string) $request->query('kategori', ''),
            'ketersediaan' => (string) $request->query('ketersediaan', ''),
        ];

        return view('mahasiswa.permintaan', $this->gabungkanDataTampilan([
            'title' => 'Katalog & Permintaan Bahan',
            'activeKey' => 'mahasiswa_permintaan',
            'filter' => $filter,
            'katalog' => $this->layanan->ambilKatalog($filter),
            'statistik' => $this->layanan->ambilStatistikKatalog(),
            'daftarKategori' => $this->layanan->ambilDaftarKategori(),
            'daftarPengajuan' => $this->layanan->ambilPengajuanTersedia($mahasiswa),
        ]));
    }

    public function simpanPermintaan(SimpanPermintaanRequest $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswaLogin();

        try {
            $permintaan = $this->layanan->simpanPermintaan($mahasiswa, $request->validated());
        } catch (DomainException $e) {
            return redirect()
                ->route('mahasiswa.permintaan')
                ->withInput()
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('mahasiswa.riwayat')
            ->with('ok', "Permintaan {$permintaan->id_permintaan} berhasil dikirim dan menunggu persetujuan Teknisi.");
    }

    public function riwayat(Request $request): View
    {
        $mahasiswa = $this->mahasiswaLogin();
        $status = (string) $request->query('status', '');

        return view('mahasiswa.riwayat', $this->gabungkanDataTampilan([
            'title' => 'Riwayat Permintaan',
            'activeKey' => 'mahasiswa_riwayat',
            'statusDipilih' => $status,
            'opsiStatus' => LayananPermintaanMahasiswa::OPSI_STATUS,
            'riwayat' => $this->layanan->ambilRiwayat($mahasiswa, $status),
        ]));
    }

    public function batalkan(string $idPermintaan): RedirectResponse
    {
        $mahasiswa = $this->mahasiswaLogin();

        try {
            $this->layanan->batalkanPermintaan($mahasiswa, $idPermintaan);
        } catch (DomainException $e) {
            return redirect()->route('mahasiswa.riwayat')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('mahasiswa.riwayat')
            ->with('ok', "Permintaan {$idPermintaan} berhasil dibatalkan.");
    }

    private function mahasiswaLogin(): Mahasiswa
    {
        try {
            return $this->layanan->ambilMahasiswa(auth()->user());
        } catch (DomainException $e) {
            abort(403, $e->getMessage());
        }
    }

    /**
     * Menambahkan metadata layout standar role Mahasiswa ke data view.
     *
     * @param  array<string, mixed>  $dataHalaman
     * @return array<string, mixed>
     */
    private function gabungkanDataTampilan(array $dataHalaman): array
    {
        return array_merge([
            'roleKey' => 'mahasiswa',
            'demoUserName' => 'Mahasiswa',
        ], $dataHalaman);
    }
}