<?php

namespace App\Http\Controllers;

use App\Http\Requests\Plp\PerbaruiBarangRequest;
use App\Http\Requests\Plp\PerbaruiMinimumStokRequest;
use App\Http\Requests\Plp\SimpanBarangRequest;
use App\Http\Requests\Plp\KeputusanPengajuanDosenRequest;
use App\Http\Requests\Plp\AjukanPengadaanRequest;
use App\Http\Requests\Plp\PembelianPengadaanRequest;
use App\Http\Requests\Plp\CekBarangRequest;
use App\Http\Requests\Plp\RekapPlpRequest;
use App\Models\Barang;
use App\Services\LayananInventarisPlp;
use App\Services\LayananTinjauPengajuanDosen;
use App\Services\LayananPengajuanPengadaan;
use App\Services\LayananPembelianPengadaan;
use App\Services\LayananCekBarangPlp;
use App\Services\LayananRekapPlp;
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
        private readonly LayananPembelianPengadaan $layananPembelian,
        private readonly LayananCekBarangPlp $layananCekBarang,
        private readonly LayananRekapPlp $layananRekap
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

    /**
     * Mengajukan pengadaan mendadak untuk bahan yang stoknya menipis dari halaman Peringatan Stok.
     */
    public function ajukanPengadaanMendadak(Request $request, string $kodeBarang): RedirectResponse
    {
        $data = $request->validate([
            'pesan' => ['required', 'integer', 'min:1'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $pengajuan = $this->layananPengadaan->ajukanMendadak(
                $kodeBarang,
                (int) $data['pesan'],
                (float) $data['harga_satuan'],
                $request->user()->plp->nip,
                $data['catatan'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.peringatan')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pengajuan')
            ->with('ok', "Pengajuan pengadaan mendadak {$pengajuan->id_pengajuan_plp} ({$pengajuan->pesan} unit) berhasil dikirim ke Kalab.");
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

    /**
     * Memperbarui status kapasitas rak (kosong, terisi, hampir_penuh, penuh).
     */
    public function tambahArea(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20'],
            'nama_area' => ['required', 'string', 'max:150'],
        ]);

        try {
            $this->layananInventaris->tambahArea($data['id_area'], $data['nama_area']);
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()->route('plp.rak')->with('ok', 'Area baru berhasil ditambahkan.');
    }

    public function tambahLemari(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20', 'exists:area,id_area'],
            'nomor_lemari' => ['required', 'string', 'max:20'],
            'nama_lemari' => ['required', 'string', 'max:100'],
        ]);

        try {
            $this->layananInventaris->tambahLemari($data['id_area'], $data['nomor_lemari'], $data['nama_lemari']);
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()->route('plp.rak')->with('ok', 'Lemari baru berhasil ditambahkan.');
    }

    public function tambahRak(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20'],
            'nomor_lemari' => ['required', 'string', 'max:20'],
            'nomor_rak' => ['required', 'string', 'max:20'],
            'nama_rak' => ['nullable', 'string', 'max:100'],
            'status_kapasitas' => ['nullable', 'in:kosong,terisi,hampir_penuh,penuh'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->layananInventaris->tambahRak(
                $data['id_area'],
                $data['nomor_lemari'],
                $data['nomor_rak'],
                $data['nama_rak'] ?? null,
                $data['status_kapasitas'] ?? 'kosong',
                $data['keterangan'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()->route('plp.rak')->with('ok', 'Rak baru berhasil ditambahkan.');
    }

    public function perbaruiArea(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20'],
            'id_area_baru' => ['nullable', 'string', 'max:20'],
            'nama_area' => ['required', 'string', 'max:150'],
        ]);

        try {
            $this->layananInventaris->perbaruiNamaArea(
                $data['id_area'],
                $data['nama_area'],
                $data['id_area_baru'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.rak', $request->only(['area', 'lemari', 'cari', 'tab']))
            ->with('ok', 'Data Area berhasil diperbarui.');
    }

    public function perbaruiLemari(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20'],
            'nomor_lemari' => ['required', 'string', 'max:20'],
            'nomor_lemari_baru' => ['nullable', 'string', 'max:20'],
            'nama_lemari' => ['required', 'string', 'max:100'],
        ]);

        try {
            $this->layananInventaris->perbaruiNamaLemari(
                $data['id_area'],
                $data['nomor_lemari'],
                $data['nama_lemari'],
                $data['nomor_lemari_baru'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.rak', $request->only(['area', 'lemari', 'cari', 'tab']))
            ->with('ok', 'Data Lemari berhasil diperbarui.');
    }

    public function perbaruiStatusRak(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_area' => ['required', 'string', 'max:20'],
            'nomor_lemari' => ['required', 'string', 'max:20'],
            'nomor_rak' => ['required', 'string', 'max:20'],
            'nomor_rak_baru' => ['nullable', 'string', 'max:20'],
            'nama_rak' => ['nullable', 'string', 'max:100'],
            'status_kapasitas' => ['required', 'in:kosong,terisi,hampir_penuh,penuh'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->layananInventaris->perbaruiStatusKapasitasRak(
                $data['id_area'],
                $data['nomor_lemari'],
                $data['nomor_rak'],
                $data['status_kapasitas'],
                $data['keterangan'] ?? null,
                $data['nama_rak'] ?? null,
                $data['nomor_rak_baru'] ?? null,
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.rak')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.rak', $request->only(['area', 'lemari', 'cari', 'tab']))
            ->with('ok', 'Data Rak berhasil diperbarui.');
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
            ->with('ok', "Pengajuan {$idPengajuan} dikonfirmasi.");
    }

    public function terimaSemuaPengajuan(Request $request): RedirectResponse
    {
        $jumlah = $this->layananTinjau->terimaSemua($request->user()->plp->nip);

        if ($jumlah === 0) {
            return redirect()
                ->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
                ->with('warn', 'Tidak ada pengajuan dosen yang menunggu konfirmasi.');
        }

        return redirect()
            ->route('plp.tinjau', ['status' => $request->input('status', 'menunggu')])
            ->with('ok', "{$jumlah} pengajuan dosen berhasil dikonfirmasi.");
    }
    
    public function pengajuan(Request $request): View
    {
        $filter = [
            'cari' => (string) $request->query('cari', ''),
            'status_kandidat' => (string) $request->query('status_kandidat', ''),
            'status_riwayat' => (string) $request->query('status_riwayat', ''),
        ];

        $kandidat = $this->layananPengadaan->ambilKandidat($filter);

        return view('plp.pengajuan', $this->gabungkanDataTampilan([
            'title' => 'Pengajuan Pengadaan 2 Semester',
            'activeKey' => 'plp_pengajuan',
            'filter' => $filter,
            'kandidat' => $kandidat,
            'riwayat' => $this->layananPengadaan->ambilRiwayat($filter),
            'statistik' => $this->layananPengadaan->ambilStatistik($kandidat->count()),
            'toleransiAwal' => LayananPengajuanPengadaan::TOLERANSI_AWAL,
        ]));
    }

        public function ajukanPengadaan(AjukanPengadaanRequest $request): RedirectResponse
    {
        try {
            $pengajuanPlp = $this->layananPengadaan->ajukan(
                $request->validated('kode_barang'),
                (int) $request->validated('toleransi'),
                (int) $request->validated('minimum_baru'),
                (float) $request->validated('harga_satuan'),
                $request->user()->plp->nip,
                $request->validated('catatan'),
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.pengajuan')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pengajuan')
            ->with('ok', "Pengajuan {$pengajuanPlp->id_pengajuan_plp} (pesan {$pengajuanPlp->pesan}) dikirim ke Kalab.");
    }

    public function batalkanPengadaan(Request $request, string $idPengajuan): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi (misalnya salah input).',
            'alasan.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        try {
            $this->layananPengadaan->batalkan($idPengajuan, trim($data['alasan']));
        } catch (DomainException $e) {
            return redirect()->route('plp.pengajuan')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pengajuan')
            ->with('ok', "Pengajuan {$idPengajuan} dibatalkan. Usulan dosen terkait kini terbuka kembali untuk diajukan ulang.");
    }

    public function tandaiMencukupi(AjukanPengadaanRequest $request): RedirectResponse
    {
        try {
            $pengajuanPlp = $this->layananPengadaan->tandaiMencukupi(
                $request->validated('kode_barang'),
                (int) $request->validated('toleransi'),
                (int) $request->validated('minimum_baru'),
                $request->user()->plp->nip,
                $request->validated('catatan'),
            );
        } catch (DomainException $e) {
            return redirect()->route('plp.pengajuan')->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('plp.pengajuan')
            ->with('ok', "Bahan dinyatakan mencukupi ({$pengajuanPlp->id_pengajuan_plp}). Tidak ada pembelian dan tidak diteruskan ke Kalab.");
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

    public function cekBarang(Request $request): View
    {
        $tab = (string) $request->query('tab', 'opname');
        if (! in_array($tab, ['opname', 'pemasukan', 'pengeluaran'], true)) {
            $tab = 'opname';
        }

        return view('plp.cek_barang', $this->gabungkanDataTampilan([
            'title' => 'Cek Barang & Verifikasi Opname',
            'activeKey' => 'plp_cek_barang',
            'tab' => $tab,
            'statistik' => $this->layananCekBarang->ambilStatistik(),
            'daftarOpname' => $tab === 'opname' ? $this->layananCekBarang->ambilOpnameMenunggu() : collect(),
            'riwayatOpname' => $tab === 'opname' ? $this->layananCekBarang->ambilRiwayatOpname() : collect(),
            'daftarPemasukan' => $tab === 'pemasukan' ? $this->layananCekBarang->ambilPemasukanBelumDicek() : collect(),
            'daftarPengeluaran' => $tab === 'pengeluaran' ? $this->layananCekBarang->ambilPengeluaranBelumDicek() : collect(),
        ]));
    }

    public function verifikasiOpname(CekBarangRequest $request, string $idOpname): RedirectResponse
    {
        return $this->balasCekBarang('opname', function () use ($request, $idOpname): string {
            $this->layananCekBarang->verifikasiOpname(
                $idOpname,
                $request->user()->plp->nip,
                $request->validated('catatan_plp'),
                $request->boolean('timpa_stok'),
            );

            return "Opname {$idOpname} diverifikasi dan stok disesuaikan ke stok fisik.";
        });
    }

    public function tolakOpname(CekBarangRequest $request, string $idOpname): RedirectResponse
    {
        return $this->balasCekBarang('opname', function () use ($request, $idOpname): string {
            $this->layananCekBarang->tolakOpname(
                $idOpname,
                $request->user()->plp->nip,
                $request->validated('catatan_plp'),
            );

            return "Opname {$idOpname} ditolak. Stok tidak diubah.";
        });
    }

    public function konfirmasiPemasukan(string $idPemasukan): RedirectResponse
    {
        return $this->balasCekBarang('pemasukan', function () use ($idPemasukan): string {
            $this->layananCekBarang->konfirmasi('pemasukan', $idPemasukan);

            return "Pemasukan {$idPemasukan} dikonfirmasi.";
        });
    }

    public function konfirmasiPengeluaran(string $idPengeluaran): RedirectResponse
    {
        return $this->balasCekBarang('pengeluaran', function () use ($idPengeluaran): string {
            $this->layananCekBarang->konfirmasi('pengeluaran', $idPengeluaran);

            return "Pengeluaran {$idPengeluaran} dikonfirmasi.";
        });
    }

    public function konfirmasiSemua(string $jenis): RedirectResponse
    {
        return $this->balasCekBarang($jenis, function () use ($jenis): string {
            $jumlah = $this->layananCekBarang->konfirmasiSemua($jenis);

            return "{$jumlah} data {$jenis} dikonfirmasi.";
        });
    }

    /**
     * @param  callable(): string  $aksi  Mengembalikan pesan sukses.
     */
    private function balasCekBarang(string $tab, callable $aksi): RedirectResponse
    {
        try {
            $pesan = $aksi();
        } catch (DomainException $e) {
            return redirect()->route('plp.cek_barang', ['tab' => $tab])->with('bad', $e->getMessage());
        }

        return redirect()->route('plp.cek_barang', ['tab' => $tab])->with('ok', $pesan);
    }

    public function rekap(RekapPlpRequest $request): View
    {
        $tab = $request->validated('tab') ?? 'dosen';
        $halaman = (int) ($request->validated('halaman') ?? 1);

        $filter = [
            'dari' => $request->validated('dari'),
            'sampai' => $request->validated('sampai'),
            'status' => $request->validated('status'),
            'cari' => $request->validated('cari'),
        ];

        $hasil = match ($tab) {
            'plp' => $this->layananRekap->rekapPlp($filter, $halaman),
            'pembelian' => $this->layananRekap->rekapPembelian($filter, $halaman),
            default => $this->layananRekap->rekapDosen($filter, $halaman),
        };

        return view('plp.rekap', $this->gabungkanDataTampilan([
            'title' => 'Rekap Pengajuan & Pembelian',
            'activeKey' => 'plp_rekap',
            'tab' => $tab,
            'filter' => $filter,
            'hasil' => $hasil,
            'statistik' => $this->layananRekap->ambilStatistik(),
            'opsiStatus' => match ($tab) {
                'plp' => LayananRekapPlp::STATUS_PLP,
                'pembelian' => LayananRekapPlp::STATUS_PEMBELIAN,
                default => LayananRekapPlp::STATUS_DOSEN,
            },
        ]));
    }

    public function laporan(Request $request): View
    {
        $filter = [
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
            'status' => (string) $request->query('status', 'aktif'),
        ];

        $dataLaporan = $this->layananRekap->laporanPengadaan($filter);

        return view('plp.laporan', $this->gabungkanDataTampilan([
            'title' => 'Laporan Pengadaan Bahan',
            'activeKey' => 'plp_laporan',
            'filter' => $filter,
            'daftarPengajuan' => $dataLaporan['daftar_pengajuan'],
            'subtotalMenunggu' => $dataLaporan['subtotal_menunggu'],
            'subtotalDisetujui' => $dataLaporan['subtotal_disetujui'],
            'totalDitolak' => $dataLaporan['total_ditolak'],
            'totalKeseluruhan' => $dataLaporan['total_keseluruhan'],
            'jumlahTanpaHarga' => $dataLaporan['jumlah_tanpa_harga'],
            'daftarMencukupi' => $dataLaporan['daftar_mencukupi'],
        ]));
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
