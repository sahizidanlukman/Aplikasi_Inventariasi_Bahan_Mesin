<?php

namespace App\Http\Controllers;

use App\Models\Teknisi;
use App\Services\LayananTeknisi;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeknisiController extends Controller
{
    public function __construct(
        private readonly LayananTeknisi $layanan
    ) {}

    /**
     * Dashboard Teknisi Lab: KPI antrean mahasiswa, stok kritis, pembelian siap masuk rak, dan status opname terakhir.
     */
    public function dashboard(): View
    {
        $data = $this->layanan->ambilDataDashboard();

        return view('teknisi.dashboard', array_merge($data, [
            'title' => 'Dashboard Teknisi Lab',
            'activeKey' => 'teknisi_dashboard',
        ]));
    }

    /**
     * Halaman Barang Masuk & Penempatan Rak (`pemasukan` + `detail_pemasukan` + `penempatan_rak`).
     */
    public function masuk(Request $request): View
    {
        $data = $this->layanan->ambilDataBarangMasuk();

        return view('teknisi.masuk', array_merge($data, [
            'title' => 'Barang Masuk & Penempatan Rak',
            'activeKey' => 'teknisi_masuk',
            'selectedPembelian' => (string) $request->query('pembelian', ''),
        ]));
    }

    /**
     * Simpan transaksi barang masuk beserta penempatan ke rak secara atomik.
     */
    public function simpanMasuk(Request $request): RedirectResponse
    {
        $teknisi = $this->teknisiLogin();

        $validated = $request->validate([
            'sumber_jenis' => ['required', Rule::in(['pembelian_plp', 'langsung'])],
            'id_pembelian' => ['required_if:sumber_jenis,pembelian_plp', 'nullable', 'string', 'exists:pembelian,id_pembelian'],
            'sumber_langsung' => ['required_if:sumber_jenis,langsung', 'nullable', 'string', 'max:100'],
            'tanggal_masuk' => ['required', 'date'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'jumlah_masuk' => ['required', 'integer', 'min:1', 'max:1000000'],
            'id_area' => ['required', 'string', 'exists:area,id_area'],
            'nomor_lemari' => ['required', 'string', 'max:20'],
            'nomor_rak' => ['required', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'id_pembelian.required_if' => 'Pilih data pembelian PLP rujukan.',
            'sumber_langsung.required_if' => 'Isi keterangan sumber barang masuk.',
            'kode_barang.required' => 'Bahan wajib dipilih.',
            'jumlah_masuk.min' => 'Jumlah barang masuk minimal 1.',
            'id_area.required' => 'Area penyimpanan wajib dipilih.',
            'nomor_lemari.required' => 'Lemari penyimpanan wajib dipilih.',
            'nomor_rak.required' => 'Rak penyimpanan wajib dipilih.',
        ]);

        try {
            $pemasukan = $this->layanan->simpanBarangMasuk($teknisi, $validated);
        } catch (DomainException $e) {
            return redirect()
                ->route('teknisi.masuk')
                ->withInput()
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('teknisi.masuk')
            ->with('ok', "Barang masuk {$pemasukan->id_pemasukan} berhasil dicatat dan stok rak diperbarui.");
    }

    /**
     * Halaman Tinjau Permintaan Mahasiswa (`permintaan_mhs`).
     */
    public function tinjau(Request $request): View
    {
        $status = (string) $request->query('status', 'menunggu');
        $data = $this->layanan->ambilDataTinjauPermintaan($status);

        return view('teknisi.tinjau', array_merge($data, [
            'title' => 'Tinjau Permintaan Mahasiswa',
            'activeKey' => 'teknisi_tinjau',
        ]));
    }

    /**
     * Menyetujui & menyerahkan bahan untuk satu permintaan mahasiswa.
     */
    public function setujuiPermintaan(Request $request, string $idPermintaan): RedirectResponse
    {
        $teknisi = $this->teknisiLogin();

        $validated = $request->validate([
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'jumlah_diambil' => ['required', 'integer', 'min:1', 'max:1000000'],
            'lokasi_rak' => ['nullable', 'string', 'max:100'],
            'kondisi_barang' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'kode_barang.required' => 'Bahan yang diserahkan wajib dipilih.',
            'jumlah_diambil.required' => 'Jumlah diserahkan wajib diisi.',
            'jumlah_diambil.min' => 'Jumlah diserahkan minimal 1.',
        ]);

        try {
            $form = $this->layanan->setujuiPermintaanMahasiswa($teknisi, $idPermintaan, $validated);
        } catch (DomainException $e) {
            return redirect()
                ->route('teknisi.tinjau')
                ->withInput()
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('teknisi.tinjau')
            ->with('ok', "Permintaan {$idPermintaan} disetujui & diserahkan (Berita Acara {$form->nomor_form}). Stok dan catatan barang keluar telah diperbarui.");
    }

    /**
     * Menolak permintaan mahasiswa dengan alasan.
     */
    public function tolakPermintaan(Request $request, string $idPermintaan): RedirectResponse
    {
        $this->teknisiLogin();

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        try {
            $this->layanan->tolakPermintaanMahasiswa($idPermintaan, $validated['alasan']);
        } catch (DomainException $e) {
            return redirect()
                ->route('teknisi.tinjau')
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('teknisi.tinjau')
            ->with('ok', "Permintaan {$idPermintaan} berhasil ditolak.");
    }

    /**
     * Halaman Pencatatan Barang Keluar Manual (`pengeluaran` + `detail_pengeluaran`).
     */
    public function keluar(Request $request): View
    {
        $data = $this->layanan->ambilDataBarangKeluar();

        return view('teknisi.keluar', array_merge($data, [
            'title' => 'Pencatatan Barang Keluar',
            'activeKey' => 'teknisi_keluar',
            'selectedBarang' => (string) $request->query('barang', ''),
        ]));
    }

    /**
     * Simpan pencatatan barang keluar manual dengan validasi stok tidak boleh negatif.
     */
    public function simpanKeluar(Request $request): RedirectResponse
    {
        $teknisi = $this->teknisiLogin();

        $validated = $request->validate([
            'tanggal_keluar' => ['required', 'date'],
            'keperluan' => ['required', 'string', 'max:100'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'jumlah_keluar' => ['required', 'integer', 'min:1', 'max:1000000'],
            'gagal_potong' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'lokasi_rak' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'keperluan.required' => 'Keperluan barang keluar wajib diisi.',
            'kode_barang.required' => 'Bahan wajib dipilih.',
            'jumlah_keluar.min' => 'Jumlah keluar minimal 1.',
        ]);

        try {
            $pengeluaran = $this->layanan->simpanBarangKeluar($teknisi, $validated);
        } catch (DomainException $e) {
            return redirect()
                ->route('teknisi.keluar')
                ->withInput()
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('teknisi.keluar')
            ->with('ok', "Barang keluar {$pengeluaran->id_pengeluaran} berhasil dicatat dan stok diperbarui.");
    }

    /**
     * Halaman Input & Riwayat Stock Opname (`stock_opname`).
     */
    public function opname(Request $request): View
    {
        $data = $this->layanan->ambilDataStockOpname();

        return view('teknisi.opname', array_merge($data, [
            'title' => 'Input Stock Opname',
            'activeKey' => 'teknisi_opname',
            'selectedBarang' => (string) $request->query('barang', ''),
        ]));
    }

    /**
     * Simpan hasil hitung fisik stock opname dengan status `menunggu_cek_plp`.
     */
    public function simpanOpname(Request $request): RedirectResponse
    {
        $teknisi = $this->teknisiLogin();

        $validated = $request->validate([
            'tanggal_opname' => ['required', 'date'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode_barang'],
            'stok_fisik' => ['required', 'integer', 'min:0', 'max:1000000'],
            'kondisi' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'kode_barang.required' => 'Bahan wajib dipilih.',
            'stok_fisik.required' => 'Stok fisik hasil penghitungan wajib diisi.',
            'stok_fisik.min' => 'Stok fisik minimal 0.',
        ]);

        try {
            $opname = $this->layanan->simpanStockOpname($teknisi, $validated);
        } catch (DomainException $e) {
            return redirect()
                ->route('teknisi.opname')
                ->withInput()
                ->with('bad', $e->getMessage());
        }

        return redirect()
            ->route('teknisi.opname')
            ->with('ok', "Stock opname {$opname->id_opname} berhasil dikirim ke PLP (menunggu verifikasi).");
    }

    /**
     * Halaman Monitoring Stok & Peringatan untuk Teknisi Lab.
     */
    public function stok(Request $request): View
    {
        $data = $this->layanan->ambilDataStokDanPeringatan([
            'cari' => (string) $request->query('cari', ''),
            'kategori' => (string) $request->query('kategori', ''),
            'status_stok' => (string) $request->query('status_stok', ''),
            'area' => (string) $request->query('area', ''),
        ]);

        return view('teknisi.stok', array_merge($data, [
            'title' => 'Monitoring Stok & Peringatan',
            'activeKey' => 'teknisi_stok',
        ]));
    }

    private function teknisiLogin(): Teknisi
    {
        try {
            return $this->layanan->ambilTeknisi(auth()->user());
        } catch (DomainException $e) {
            abort(403, $e->getMessage());
        }
    }
}

