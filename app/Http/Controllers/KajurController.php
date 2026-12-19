<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\PermintaanMhs;
use App\Models\StockOpname;
use App\Models\KategoriBarang;
use App\Services\KajurExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;


class KajurController extends Controller
{
    public function dashboard(): View
    {
        $kpi = [
            'total_barang' => Barang::count(),
            'stok_kritis' => Barang::whereColumn('stok', '<', 'minimum')->count(),
            'stok_habis' => Barang::where('stok', '<=', 0)->count(),
            'pengajuan_dosen' => PengajuanDosen::count(),
            'pengajuan_plp_total' => PengajuanPlp::count(),
            'pengajuan_menunggu_kalab' => PengajuanPlp::where('status', 'menunggu')->count(),
            'pengajuan_menunggu_kajur' => PengajuanPlp::where('status', 'menunggu_kajur')->count(),
            'pembelian_total' => Pembelian::count(),
            'permintaan_mhs' => PermintaanMhs::count(),
            'opname_menunggu' => StockOpname::where('status', 'menunggu_cek_plp')->count(),
        ];

        // 5 bahan paling kritis (selisih minimum - stok paling besar)
        $barangKritis = Barang::with('kategori')
            ->whereColumn('stok', '<', 'minimum')
            ->orderByRaw('(minimum - stok) DESC')
            ->limit(5)
            ->get();

        // 5 pengajuan pengadaan PLP terbaru (prioritaskan yang menunggu keputusan Kajur)
        $pengajuanTerbaru = PengajuanPlp::with(['plp.user', 'kalab.dosen.user'])
            ->orderByRaw("CASE WHEN status = 'menunggu_kajur' THEN 0 WHEN status = 'menunggu' THEN 1 ELSE 2 END")
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp')
            ->limit(5)
            ->get();

        // 5 catatan stock opname terbaru
        $opnameTerbaru = StockOpname::with(['barang', 'teknisi.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname')
            ->limit(5)
            ->get();

        return view('kajur.dashboard', [
            'title' => 'Dashboard Monitoring (Kajur)',
            'activeKey' => 'dashboard_kajur',
            'kpi' => $kpi,
            'barangKritis' => $barangKritis,
            'pengajuanTerbaru' => $pengajuanTerbaru,
            'opnameTerbaru' => $opnameTerbaru,
        ]);
    }

    /**
     * Halaman Keputusan Final (Decision Maker) Ketua Jurusan terhadap pengajuan pengadaan
     * yang sudah lolos verifikasi Kepala Lab (`status = menunggu_kajur`).
     */
    public function approval(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        $validStatuses = ['all', 'menunggu_kajur', 'disetujui', 'ditolak', 'dipesan', 'selesai', 'menunggu'];
        if (! in_array($statusFilter, $validStatuses, true)) {
            $statusFilter = 'all';
        }

        $query = PengajuanPlp::with([
            'plp.user',
            'kalab.dosen.user',
            'pengajuanDosens.dosen.user',
            'pengajuanDosens.matkul',
            'pengajuanDosens.barangs',
        ])
            ->orderByRaw("CASE WHEN status = 'menunggu_kajur' THEN 0 WHEN status = 'menunggu' THEN 1 ELSE 2 END")
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp');

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $pengajuans = $query->get();

        $counts = [
            'all' => PengajuanPlp::count(),
            'menunggu_kajur' => PengajuanPlp::where('status', 'menunggu_kajur')->count(),
            'menunggu_kalab' => PengajuanPlp::where('status', 'menunggu')->count(),
            'disetujui' => PengajuanPlp::where('status', 'disetujui')->count(),
            'ditolak' => PengajuanPlp::where('status', 'ditolak')->count(),
            'proses' => PengajuanPlp::whereIn('status', ['dipesan', 'selesai'])->count(),
        ];

        return view('kajur.approval', [
            'title' => 'Approval Final Pengadaan (Kajur)',
            'activeKey' => 'approval_kajur',
            'statusFilter' => $statusFilter,
            'pengajuans' => $pengajuans,
            'counts' => $counts,
        ]);
    }

    /**
     * Memproses keputusan akhir Ketua Jurusan (setujui pembelian / tolak) terhadap satu `pengajuan_plp`.
     */
    public function decide(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => [
                Rule::requiredIf($request->input('keputusan') === 'ditolak'),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'keputusan.required' => 'Keputusan final Ketua Jurusan wajib dipilih.',
            'keputusan.in' => 'Keputusan hanya boleh disetujui atau ditolak.',
            'catatan.required' => 'Alasan penolakan wajib diisi saat menolak pengadaan.',
        ]);

        $pengajuan = PengajuanPlp::findOrFail($id);

        if ($pengajuan->status !== 'menunggu_kajur') {
            return redirect()
                ->route('kajur.approval')
                ->with('bad', "Pengajuan {$pengajuan->id_pengajuan_plp} tidak sedang menunggu keputusan Kajur (status saat ini: {$pengajuan->status}).");
        }

        $isApproved = $data['keputusan'] === 'disetujui';
        $namaKajur = $request->user()?->nama ?? 'Ketua Jurusan';

        DB::transaction(function () use ($pengajuan, $data, $isApproved, $namaKajur) {
            $catatanKajur = filled($data['catatan'] ?? null) ? trim($data['catatan']) : '';
            $catatanFinal = $pengajuan->catatan;

            $prefix = $isApproved
                ? "[Keputusan Final Kajur - Disetujui oleh {$namaKajur}]"
                : "[Alasan Ditolak Kajur oleh {$namaKajur}]";

            $entry = $catatanKajur !== '' ? "{$prefix}: {$catatanKajur}" : $prefix;
            $catatanFinal = filled($catatanFinal)
                ? $catatanFinal . "\n" . $entry
                : $entry;

            $pengajuan->update([
                'status' => $isApproved ? 'disetujui' : 'ditolak',
                'status_persetujuan' => $isApproved ? 'disetujui_kajur' : 'ditolak_kajur',
                'tanggal_persetujuan' => now()->toDateString(),
                'catatan' => $catatanFinal,
            ]);
        });

        $pesan = $isApproved
            ? "Pengajuan {$pengajuan->id_pengajuan_plp} DISETUJUI FINAL oleh Ketua Jurusan. PLP kini dapat memproses pembelian."
            : "Pengajuan {$pengajuan->id_pengajuan_plp} DITOLAK oleh Ketua Jurusan. Pembelian tidak dilanjutkan.";

        return redirect()
            ->route('kajur.approval')
            ->with('ok', $pesan);
    }

     /**
  * Monitoring Stok Bahan Laboratorium (read-only) beserta lokasi Area -> Lemari -> Rak.
  */
 public function stok(Request $request): View
 {
     $q = trim((string) $request->query('q', ''));
     $kategori = trim((string) $request->query('kategori', ''));
     $status = trim((string) $request->query('status', 'semua'));

     if (! in_array($status, ['semua', 'aman', 'menipis', 'habis'], true)) {
         $status = 'semua';
     }

     $query = Barang::with('kategori')
         ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok < minimum THEN 1 ELSE 2 END')
         ->orderBy('nama');

     if ($status === 'habis') {
         $query->where('stok', '<=', 0);
     } elseif ($status === 'menipis') {
         $query->where('stok', '>', 0)->whereColumn('stok', '<', 'minimum');
     } elseif ($status === 'aman') {
         $query->whereColumn('stok', '>=', 'minimum');
     }

     if ($kategori !== '') {
         $query->where('kode_kategori', $kategori);
     }

     if ($q !== '') {
         $query->where(function ($sub) use ($q) {
             $sub->where('kode_barang', 'like', "%{$q}%")
                 ->orWhere('nama', 'like', "%{$q}%")
                 ->orWhere('ukuran', 'like', "%{$q}%")
                 ->orWhere('spesifikasi', 'like', "%{$q}%");
         });
     }

     $barangs = $query->get();
     $kategoris = KategoriBarang::orderBy('kode_kategori')->get();

     // Ambil lokasi Area -> Lemari -> Rak dari tabel penempatan_rak sesuai PDM
     $penempatans = DB::table('penempatan_rak as pr')
         ->leftJoin('area as a', 'a.id_area', '=', 'pr.id_area')
         ->leftJoin('lemari as l', function ($join) {
             $join->on('l.id_area', '=', 'pr.id_area')
                 ->on('l.nomor_lemari', '=', 'pr.nomor_lemari');
         })
         ->select(
             'pr.kode_barang',
             'pr.id_area',
             'a.nama_area',
             'pr.nomor_lemari',
             'l.nama_lemari',
             'pr.nomor_rak',
             'pr.jumlah_di_rak'
         )
         ->orderBy('pr.id_area')
         ->orderBy('pr.nomor_lemari')
         ->orderBy('pr.nomor_rak')
         ->get()
         ->groupBy('kode_barang');

     $stats = [
         'total' => Barang::count(),
         'aman' => Barang::whereColumn('stok', '>=', 'minimum')->count(),
         'menipis' => Barang::where('stok', '>', 0)->whereColumn('stok', '<', 'minimum')->count(),
         'habis' => Barang::where('stok', '<=', 0)->count(),
     ];

     return view('kajur.stok', [
         'title' => 'Stok Bahan Laboratorium',
         'activeKey' => 'stok_kajur',
         'q' => $q,
         'kategori' => $kategori,
         'status' => $status,
         'barangs' => $barangs,
         'kategoris' => $kategoris,
         'penempatans' => $penempatans,
         'stats' => $stats,
     ]);
 }

    /**
     * Halaman Rekap Pengajuan Dosen, Pengajuan PLP, Pembelian, dan Stock Opname (read-only).
     */
    public function rekap(Request $request): View
    {
        $tab = (string) $request->query('tab', 'dosen');
        if (! in_array($tab, ['dosen', 'plp', 'pembelian', 'opname'], true)) {
            $tab = 'dosen';
        }

        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        // 1. Rekap Pengajuan Dosen
        $dosenQuery = PengajuanDosen::with(['dosen.user', 'matkul', 'barangs', 'plp.user'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_dosen');

        if ($tab === 'dosen') {
            if ($status !== '') {
                $dosenQuery->where('status', $status);
            }
            if ($q !== '') {
                $dosenQuery->where(function ($sub) use ($q) {
                    $sub->where('id_pengajuan_dosen', 'like', "%{$q}%")
                        ->orWhere('kode_matkul', 'like', "%{$q}%")
                        ->orWhere('sub_praktikum', 'like', "%{$q}%")
                        ->orWhereHas('dosen.user', fn ($u) => $u->where('nama', 'like', "%{$q}%"))
                        ->orWhereHas('matkul', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
                });
            }
        }

        // 2. Rekap Pengajuan Pengadaan PLP
        $plpQuery = PengajuanPlp::with(['plp.user', 'kalab.dosen.user'])
            ->withCount('pembelians')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp');

        if ($tab === 'plp') {
            if ($status !== '') {
                $plpQuery->where('status', $status);
            }
            if ($q !== '') {
                $plpQuery->where(function ($sub) use ($q) {
                    $sub->where('id_pengajuan_plp', 'like', "%{$q}%")
                        ->orWhere('catatan', 'like', "%{$q}%")
                        ->orWhereHas('plp.user', fn ($u) => $u->where('nama', 'like', "%{$q}%"));
                });
            }
        }

        // 3. Rekap Realisasi Pembelian
        $pembelianQuery = Pembelian::with(['plp.user', 'pengajuanPlp', 'barangs'])
            ->orderByDesc('tanggal_pembelian')
            ->orderByDesc('id_pembelian');

        if ($tab === 'pembelian') {
            if ($status === 'diterima') {
                $pembelianQuery->whereNotNull('tanggal_diterima');
            } elseif ($status === 'proses') {
                $pembelianQuery->whereNull('tanggal_diterima');
            }
            if ($q !== '') {
                $pembelianQuery->where(function ($sub) use ($q) {
                    $sub->where('id_pembelian', 'like', "%{$q}%")
                        ->orWhere('id_pengajuan_plp', 'like', "%{$q}%")
                        ->orWhereHas('plp.user', fn ($u) => $u->where('nama', 'like', "%{$q}%"))
                        ->orWhereHas('barangs', fn ($b) => $b->where('nama', 'like', "%{$q}%"));
                });
            }
        }

        // 4. Rekap Stock Opname
        $opnameQuery = StockOpname::with(['barang', 'teknisi.user', 'plp.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname');

        if ($tab === 'opname') {
            if ($status !== '') {
                $opnameQuery->where('status', $status);
            }
            if ($q !== '') {
                $opnameQuery->where(function ($sub) use ($q) {
                    $sub->where('id_opname', 'like', "%{$q}%")
                        ->orWhere('kode_barang', 'like', "%{$q}%")
                        ->orWhere('kondisi', 'like', "%{$q}%")
                        ->orWhereHas('barang', fn ($b) => $b->where('nama', 'like', "%{$q}%"));
                });
            }
        }

        $summary = [
            'dosen' => PengajuanDosen::count(),
            'plp' => PengajuanPlp::count(),
            'pembelian' => Pembelian::count(),
            'opname' => StockOpname::count(),
        ];

        return view('kajur.rekap', [
            'title' => 'Rekap Pengajuan & Pembelian',
            'activeKey' => 'rekap_kajur',
            'tab' => $tab,
            'q' => $q,
            'status' => $status,
            'summary' => $summary,
            'pengajuanDosens' => $tab === 'dosen' ? $dosenQuery->get() : collect(),
            'pengajuanPlps' => $tab === 'plp' ? $plpQuery->get() : collect(),
            'pembelians' => $tab === 'pembelian' ? $pembelianQuery->get() : collect(),
            'opnames' => $tab === 'opname' ? $opnameQuery->get() : collect(),
        ]);
    }

    /**
     * Mengunduh laporan Stok Bahan Laboratorium (.xlsx) untuk Ketua Jurusan.
     */
    public function exportStok(KajurExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildExportStok();

        return response()
            ->download($path, 'laporan_stok_lab_' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    /**
     * Mengunduh laporan lengkap Ketua Jurusan (5 sheet: Stok, Pengajuan Dosen, PLP, Pembelian, Opname).
     */
    public function exportRekap(KajurExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildExportLaporanLengkap();

        return response()
            ->download($path, 'laporan_lengkap_kajur_' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }
}