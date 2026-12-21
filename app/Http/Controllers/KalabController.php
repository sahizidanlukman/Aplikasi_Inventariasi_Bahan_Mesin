<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Dosen;
use App\Models\Kalab;
use App\Models\KategoriBarang;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KalabController extends Controller
{
    /**
     * Halaman Approval Pengajuan Pengadaan PLP oleh Kepala Lab (`pengajuan_plp`).
     */
    public function approval(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $validStatuses = ['all', 'menunggu', 'menunggu_kajur', 'disetujui', 'ditolak', 'dipesan', 'selesai'];
        if (! in_array($statusFilter, $validStatuses, true)) {
            $statusFilter = 'all';
        }

        $allQuery = PengajuanPlp::with([
            'plp.user',
            'kalab.dosen.user',
            'pengajuanDosens.dosen.user',
            'pengajuanDosens.matkul',
            'pengajuanDosens.barangs',
        ])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp');

        if ($statusFilter !== 'all') {
            $allQuery->where('status', $statusFilter);
        }

        $allBarangs = Barang::orderByRaw('LENGTH(nama) DESC')->get();

        $pengajuans = $allQuery->get()->map(function (PengajuanPlp $item) use ($allBarangs) {
            $barangs = $item->pengajuanDosens
                ->flatMap(fn ($pd) => $pd->barangs)
                ->unique('kode_barang')
                ->values();

            // Fallback dari catatan PLP jika belum ada tautan `pengajuan_dosen`
            if ($barangs->isEmpty() && filled($item->catatan)) {
                $catatanLower = mb_strtolower($item->catatan);
                $matched = $allBarangs->first(function (Barang $barang) use ($catatanLower) {
                    return str_contains($catatanLower, mb_strtolower($barang->nama))
                        || str_contains($catatanLower, mb_strtolower($barang->kode_barang));
                });
                if ($matched) {
                    $barangs = collect([$matched]);
                }
            }

            $item->setAttribute('barangs_terkait', $barangs);

            return $item;
        });

        $counts = [
            'all' => PengajuanPlp::count(),
            'menunggu' => PengajuanPlp::where('status', 'menunggu')->count(),
            'menunggu_kajur' => PengajuanPlp::where('status', 'menunggu_kajur')->count(),
            'disetujui' => PengajuanPlp::where('status', 'disetujui')->count(),
            'ditolak' => PengajuanPlp::where('status', 'ditolak')->count(),
            'proses' => PengajuanPlp::whereIn('status', ['dipesan', 'selesai'])->count(),
        ];

        return view('kalab.approval', [
            'title' => 'Approval Pengajuan Pengadaan (Kalab)',
            'activeKey' => 'approval_kalab',
            'statusFilter' => $statusFilter,
            'pengajuans' => $pengajuans,
            'counts' => $counts,
        ]);
    }

    /**
     * Memproses keputusan Kalab (setujui / tolak) terhadap satu `pengajuan_plp`.
     */
    public function decide(Request $request, string $id): RedirectResponse
    {
        $dosen = Dosen::where('id_user', $request->user()->id_user)->first();
        if (! $dosen) {
            return redirect()
                ->route('kalab.approval')
                ->with('bad', 'Data dosen untuk akun Kepala Lab tidak ditemukan.');
        }

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => [
                Rule::requiredIf($request->input('keputusan') === 'ditolak'),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'keputusan.required' => 'Keputusan approval wajib dipilih.',
            'keputusan.in' => 'Keputusan hanya boleh disetujui atau ditolak.',
            'catatan.required' => 'Catatan / alasan wajib diisi saat menolak pengajuan PLP.',
        ]);

        $pengajuan = PengajuanPlp::findOrFail($id);

        if ($pengajuan->status !== 'menunggu') {
            return redirect()
                ->route('kalab.approval')
                ->with('bad', "Pengajuan {$pengajuan->id_pengajuan_plp} sudah berstatus '{$pengajuan->status}' dan tidak dapat diubah lagi.");
        }

        DB::transaction(function () use ($dosen, $pengajuan, $data) {
            // Pastikan NIP Kalab terdaftar di tabel `kalab` agar FK `FK_PPLP_KLB` terpenuhi
            Kalab::firstOrCreate(['nip' => $dosen->nip]);

            $isApproved = $data['keputusan'] === 'disetujui';
            $catatanKalab = filled($data['catatan'] ?? null) ? trim($data['catatan']) : '';
            $catatanFinal = $pengajuan->catatan;

            if ($catatanKalab !== '') {
                $prefixLabel = $isApproved ? 'Rekomendasi Kalab' : 'Alasan Ditolak Kalab';
                $entry = "[{$prefixLabel}]: {$catatanKalab}";
                $catatanFinal = filled($catatanFinal)
                    ? $catatanFinal . "\n" . $entry
                    : $entry;
            }

            // Jika disetujui Kalab, diteruskan ke Ketua Jurusan (Kajur) sebagai penentu akhir pembelian
            $pengajuan->update([
                'nip_kalab' => $dosen->nip,
                'status' => $isApproved ? 'menunggu_kajur' : 'ditolak',
                'status_persetujuan' => $isApproved ? 'disetujui_kalab' : 'ditolak_kalab',
                'tanggal_persetujuan' => now()->toDateString(),
                'catatan' => $catatanFinal,
            ]);
        });

        $pesan = $data['keputusan'] === 'disetujui'
            ? "Pengajuan PLP {$pengajuan->id_pengajuan_plp} disetujui Kalab dan diteruskan ke Ketua Jurusan (Kajur) untuk keputusan final pembelian."
            : "Pengajuan PLP {$pengajuan->id_pengajuan_plp} ditolak oleh Kepala Lab.";

        return redirect()
            ->route('kalab.approval')
            ->with('ok', $pesan);
    }

    /**
     * Halaman Monitoring Pengajuan Dosen, Pengajuan PLP, dan ringkasan stok kritis.
     */
    public function monitoring(Request $request): View
    {
        $tab = $request->query('tab', 'dosen');
        if (! in_array($tab, ['dosen', 'plp'], true)) {
            $tab = 'dosen';
        }

        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $dosenQuery = PengajuanDosen::with(['dosen.user', 'matkul', 'barangs', 'plp.user', 'pengajuanPlp'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_dosen');

        if ($status !== '' && $tab === 'dosen') {
            $dosenQuery->where('status', $status);
        }
        if ($q !== '' && $tab === 'dosen') {
            $dosenQuery->where(function ($sub) use ($q) {
                $sub->where('id_pengajuan_dosen', 'like', "%{$q}%")
                    ->orWhere('kode_matkul', 'like', "%{$q}%")
                    ->orWhere('sub_praktikum', 'like', "%{$q}%")
                    ->orWhereHas('dosen.user', fn ($u) => $u->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('matkul', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
            });
        }

        $plpQuery = PengajuanPlp::with(['plp.user', 'kalab.dosen.user', 'pengajuanDosens.barangs'])
            ->withCount('pembelians')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp');

        if ($status !== '' && $tab === 'plp') {
            $plpQuery->where('status', $status);
        }
        if ($q !== '' && $tab === 'plp') {
            $plpQuery->where(function ($sub) use ($q) {
                $sub->where('id_pengajuan_plp', 'like', "%{$q}%")
                    ->orWhere('catatan', 'like', "%{$q}%")
                    ->orWhereHas('plp.user', fn ($u) => $u->where('nama', 'like', "%{$q}%"));
            });
        }

        $pengajuanDosens = $dosenQuery->get();
        $pengajuanPlps = $plpQuery->get();

        $summary = [
            'dosen_total' => PengajuanDosen::count(),
            'dosen_menunggu' => PengajuanDosen::where('status', 'menunggu')->count(),
            'plp_total' => PengajuanPlp::count(),
            'plp_menunggu' => PengajuanPlp::where('status', 'menunggu')->count(),
            'low_stock' => Barang::whereColumn('stok', '<', 'minimum')->count(),
        ];

        return view('kalab.monitoring', [
            'title' => 'Monitoring Pengajuan & Permintaan',
            'activeKey' => 'monitoring_kalab',
            'tab' => $tab,
            'q' => $q,
            'status' => $status,
            'pengajuanDosens' => $pengajuanDosens,
            'pengajuanPlps' => $pengajuanPlps,
            'summary' => $summary,
        ]);
    }

    /**
     * Halaman Peringatan Stok Lab: daftar barang dengan `stok < minimum` serta pemantauan stok keseluruhan.
     */
    public function peringatan(Request $request): View
    {
        $mode = $request->query('mode', 'kritis');
        if (! in_array($mode, ['kritis', 'semua'], true)) {
            $mode = 'kritis';
        }

        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $query = Barang::with('kategori')
            ->orderByRaw('CASE WHEN stok < minimum THEN 0 ELSE 1 END')
            ->orderByRaw('(minimum - stok) DESC')
            ->orderBy('nama');

        if ($mode === 'kritis') {
            $query->whereColumn('stok', '<', 'minimum');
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

        $stats = [
            'kritis' => Barang::whereColumn('stok', '<', 'minimum')->count(),
            'habis' => Barang::where('stok', '<=', 0)->count(),
            'aman' => Barang::whereColumn('stok', '>=', 'minimum')->count(),
            'total' => Barang::count(),
        ];

        return view('kalab.peringatan', [
            'title' => 'Peringatan Stok Lab',
            'activeKey' => 'peringatan_kalab',
            'mode' => $mode,
            'q' => $q,
            'kategori' => $kategori,
            'barangs' => $barangs,
            'kategoris' => $kategoris,
            'stats' => $stats,
        ]);
    }
}

