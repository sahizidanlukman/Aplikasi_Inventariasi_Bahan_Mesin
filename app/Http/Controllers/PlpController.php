<?php

namespace App\Http\Controllers;

use App\Http\Requests\Plp\PerbaruiBarangRequest;
use App\Http\Requests\Plp\PerbaruiMinimumStokRequest;
use App\Http\Requests\Plp\SimpanBarangRequest;
use App\Http\Requests\Plp\KeputusanPengajuanDosenRequest;
use App\Http\Requests\Plp\AjukanPengadaanRequest;
use App\Http\Requests\Plp\PembelianPengadaanRequest;
use App\Models\Barang;
use App\Services\LayananInventarisPlp;
use App\Services\LayananTinjauPengajuanDosen;
use App\Services\LayananPengajuanPengadaan;
use App\Services\LayananPembelianPengadaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use DomainException;

class PlpController extends Controller
{
    public function __construct(
        private readonly LayananInventarisPlp $layananInventaris,
        private readonly LayananTinjauPengajuanDosen $layananTinjau,
        private readonly LayananPengajuanPengadaan $layananPengadaan,
        private readonly LayananPembelianPengadaan $layananPembelian
    ) {}

    // Menampilkan ringkasan utama Dashboard PLP.
     
    public function dashboard(): View
    {
        $dataDashboard = $this->layananInventaris->ambilRingkasanDashboard();

        return view('plp.dashboard', $this->gabungkanDataTampilan([
            'title' => 'Dashboard PLP',
            'activeKey' => 'plp_dashboard',
            'ringkasan' => $dataDashboard['ringkasan'],
            'daftarStokKritis' => $dataDashboard['daftar_stok_kritis'],
            'ringkasanKategori' => $dataDashboard['ringkasan_kategori'],
            'ringkasanArea' => $dataDashboard['ringkasan_area'],
            'alurKerjaPlp' => $dataDashboard['alur_kerja_plp'],
        ]));
    }

    public function stok(Request $request): View
    {
        $filter = [
            'cari' => (string) $request->query('cari', ''),
            'kategori' => (string) $request->query('kategori', ''),
            'status_stok' => (string) $request->query('status_stok', ''),
            'lab' => (string) $request->query('lab', ''),
        ];

        $daftarBarang = $this->layananInventaris->ambilDaftarBarang($filter);
        $statistikStok = $this->layananInventaris->ambilStatistikStok();
        $daftarKategori = $this->layananInventaris->ambilDaftarKategori();
        $daftarLab = $this->layananInventaris->ambilDaftarLab();

        return view('plp.stok', $this->gabungkanDataTampilan([
            'title' => 'Stok Bahan Lab',
            'activeKey' => 'plp_stok',
            'filter' => $filter,
            'daftarBarang' => $daftarBarang,
            'statistikStok' => $statistikStok,
            'daftarKategori' => $daftarKategori,
            'daftarLab' => $daftarLab,
        ]));
    }

    public function simpanBarang(SimpanBarangRequest $request): RedirectResponse
    {
        $barangBaru = $this->layananInventaris->simpanBarangBaru($request->validated());

        return redirect()
            ->route('plp.stok')
            ->with('ok', "Bahan baru {$barangBaru->kode_barang} ({$barangBaru->nama}) berhasil ditambahkan.");
    }

    public function perbaruiBarang(PerbaruiBarangRequest $request, string $kodeBarang): RedirectResponse
    {
        $barang = Barang::findOrFail($kodeBarang);
        $barangTerbaru = $this->layananInventaris->perbaruiDataBarang($barang, $request->validated());

        return redirect()
            ->route('plp.stok')
            ->with('ok', "Data bahan {$barangTerbaru->kode_barang} ({$barangTerbaru->nama}) berhasil diperbarui.");
    }

    public function hapusBarang(string $kodeBarang): RedirectResponse
    {
        $barang = Barang::findOrFail($kodeBarang);
        $hasilHapus = $this->layananInventaris->hapusBarangJikaAman($barang);

        if (! $hasilHapus['berhasil']) {
            return redirect()
                ->route('plp.stok')
                ->with('bad', $hasilHapus['pesan']);
        }

        return redirect()
            ->route('plp.stok')
            ->with('ok', $hasilHapus['pesan']);
    }

    public function peringatanStok(Request $request): View
    {
        $filter = [
            'cari' => (string) $request->query('cari', ''),
            'kategori' => (string) $request->query('kategori', ''),
            'tingkat' => (string) $request->query('tingkat', ''),
        ];

        $dataPeringatan = $this->layananInventaris->ambilDaftarPeringatanStok($filter);
        $daftarKategori = $this->layananInventaris->ambilDaftarKategori();

        return view('plp.peringatan', $this->gabungkanDataTampilan([
            'title' => 'Peringatan Stok Minimum',
            'activeKey' => 'plp_peringatan',
            'filter' => $filter,
            'daftarPeringatan' => $dataPeringatan['daftar_peringatan'],
            'statistik' => $dataPeringatan['statistik'],
            'daftarKategori' => $daftarKategori,
        ]));
    }

    public function perbaruiMinimumStok(PerbaruiMinimumStokRequest $request, string $kodeBarang): RedirectResponse
    {
        $barang = Barang::findOrFail($kodeBarang);
        $minimumBaru = (int) $request->validated('minimum');

        $this->layananInventaris->perbaruiBatasMinimum($barang, $minimumBaru);

        return redirect()
            ->route('plp.peringatan', $request->only(['cari', 'kategori', 'tingkat']))
            ->with('ok', "Batas minimum {$barang->kode_barang} ({$barang->nama}) diperbarui menjadi {$minimumBaru} {$barang->satuan}.");
    }

    public function lokasi(Request $request): View
    {
        $filter = [
            'area' => (string) $request->query('area', ''),
            'lemari' => (string) $request->query('lemari', ''),
            'cari' => (string) $request->query('cari', ''),
            'tab' => (string) $request->query('tab', 'hierarki'),
        ];

        $dataLokasi = $this->layananInventaris->ambilHierarkiLokasiDanPenempatan($filter);

        return view('plp.rak', $this->gabungkanDataTampilan([
            'title' => 'Hierarki Area, Lemari & Rak',
            'activeKey' => 'plp_rak',
            'filter' => $filter,
            'hierarkiArea' => $dataLokasi['hierarki_area'],
            'daftarAreaOpsi' => $dataLokasi['daftar_area_opsi'],
            'daftarLemariOpsi' => $dataLokasi['daftar_lemari_opsi'],
            'penempatanAreaSemua' => $dataLokasi['penempatan_area_semua'],
            'penempatanLemariSemua' => $dataLokasi['penempatan_lemari_semua'],
            'barangBelumSelaras' => $dataLokasi['barang_belum_selaras'],
            'statistik' => $dataLokasi['statistik'],
        ]));
    }

    public function tinjau(Request $request): View
    {
        $status = (string) $request->query('status', 'menunggu');
        $data = $this->layananTinjau->ambilDaftar($status);

        return view('plp.tinjau', $this->gabungkanDataTampilan([
            'title' => 'Tinjau Pengajuan Dosen',
            'activeKey' => 'plp_tinjau',
            'status' => $status,
            'daftarPengajuan' => $data['daftar'],
            'statistik' => $data['statistik'],
        ]));
    }

    public function terimaPengajuan(KeputusanPengajuanDosenRequest $request, string $idPengajuan): RedirectResponse
    {
        try {
            $this->layananTinjau->terima(
                $idPengajuan,
                $request->user()->plp->nip,
                $request->validated('catatan'),
                $request->validated('minimum') ?? [],
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
            ->with('ok', "Pengajuan {$idPengajuan} diterima.");
    }

    public function tolakPengajuan(KeputusanPengajuanDosenRequest $request, string $idPengajuan): RedirectResponse
    {
        try {
            $this->layananTinjau->tolak(
                $idPengajuan,
                $request->user()->plp->nip,
                $request->validated('alasan_ditolak'),
                $request->validated('catatan'),
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
            ->with('ok', "Pengajuan {$idPengajuan} ditolak.");
    }
    
    public function pengajuan(): View
    {
        $kandidat = $this->layananPengadaan->ambilKandidat();

        return view('plp.pengajuan', $this->gabungkanDataTampilan([
            'title' => 'Pengajuan Pengadaan 2 Semester',
            'activeKey' => 'plp_pengajuan',
            'kandidat' => $kandidat,
            'riwayat' => $this->layananPengadaan->ambilRiwayat(),
            'statistik' => $this->layananPengadaan->ambilStatistik($kandidat->count()),
            'toleransiAwal' => LayananPengajuanPengadaan::TOLERANSI_AWAL,
        ]));
    }

    public function ajukanPengadaan(AjukanPengadaanRequest $request): RedirectResponse
    {
        try {
            $pengajuanPlp = $this->layananPengadaan->ajukan(
                $request->validated('kode_barang'),
                (float) $request->validated('toleransi'),
                (int) $request->validated('minimum_baru'),
                $request->validated('catatan'),
                $request->user()->plp->nip,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.pengajuan')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pengajuan')
            ->with('ok', "Pengajuan {$pengajuanPlp->id_pengajuan_plp} (pesan {$pengajuanPlp->pesan}) dikirim ke Kalab.");
    }

    public function pembelian(): View
    {
        $siapDibeli = $this->layananPembelian->ambilSiapDibeli();
        $dipesan = $this->layananPembelian->ambilSedangDipesan();

        return view('plp.pembelian', $this->gabungkanDataTampilan([
            'title' => 'Pembelian & Distribusi Pengadaan',
            'activeKey' => 'plp_pembelian',
            'siapDibeli' => $siapDibeli,
            'dipesan' => $dipesan,
            'riwayat' => $this->layananPembelian->ambilRiwayat(),
            'statistik' => $this->layananPembelian->ambilStatistik($siapDibeli->count(), $dipesan->count()),
        ]));
    }

    public function simpanPembelian(PembelianPengadaanRequest $request): RedirectResponse
    {
        try {
            $idPembelian = $this->layananPembelian->buatPembelian(
                $request->validated('id_pengajuan_plp'),
                $request->user()->plp->nip,
                $request->validated('tanggal_pembelian'),
                $request->validated('item'),
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.pembelian')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pembelian')
            ->with('ok', "Pembelian {$idPembelian} dicatat. Status pengajuan menjadi dipesan.");
    }

    public function terimaPembelian(PembelianPengadaanRequest $request, string $idPembelian): RedirectResponse
    {
        try {
            $this->layananPembelian->tandaiDiterima($idPembelian, $request->validated('tanggal_diterima'));
        } catch (DomainException $e) {
            return redirect()->route('plp.pembelian')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pembelian')
            ->with('ok', "Pembelian {$idPembelian} ditandai sudah diterima.");
    }

    /**
     * Menambahkan metadata layout standar role PLP ke data view.
     *
     * @param  array<string, mixed>  $dataHalaman
     * @return array<string, mixed>
     */
    private function gabungkanDataTampilan(array $dataHalaman): array
    {
        return array_merge([
            'roleKey' => 'plp',
            'demoUserName' => 'PLP Lab Fabrikasi',
        ], $dataHalaman);
    }
}
