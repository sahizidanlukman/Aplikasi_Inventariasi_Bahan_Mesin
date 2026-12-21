<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Dosen;
use App\Models\KategoriBarang;
use App\Models\MasterMatkul;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class KoorController extends Controller
{
    /**
     * Dashboard Pemenuhan Kebutuhan Bahan per Mata Kuliah untuk Koordinator MK (JAB-04).
     * Fokus: memastikan kebutuhan praktikum tiap MK yang dikoordinasi sudah terpenuhi
     * serta memperbarui catatan RPS / jobsheet bila ada perubahan kurikulum.
     */
    public function dashboard(Request $request): View
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        $matkuls = $dosen
            ? MasterMatkul::with('dosens.user')
                ->where('nip_koordinator', $dosen->nip)
                ->orderBy('kode')
                ->get()
            : collect();

        $kodeMatkuls = $matkuls->pluck('kode')->all();

        $pengajuans = ! empty($kodeMatkuls)
            ? PengajuanDosen::with(['dosen.user', 'matkul', 'barangs', 'plp.user', 'pengajuanPlp'])
                ->whereIn('kode_matkul', $kodeMatkuls)
                ->orderByDesc('tanggal_pengajuan')
                ->orderByDesc('id_pengajuan_dosen')
                ->get()
            : collect();

        $plpByDetail = $this->loadDetailPlpMap($pengajuans->pluck('id_pengajuan_dosen')->all());

        // Susun status pemenuhan per Mata Kuliah
        $rekapMatkul = $matkuls->map(function (MasterMatkul $mk) use ($pengajuans, $plpByDetail): array {
            $list = $pengajuans->where('kode_matkul', $mk->kode)->values();
            $usulan2Smt = $list->where('jenis_pengajuan', 'usulan_2smt')->values();

            $bahanRingkasan = [];
            $adaProses = false;
            $adaDitolak = false;
            $adaStokKurang = false;
            $adaTerpenuhi = false;

            foreach ($list as $pd) {
                foreach ($pd->barangs as $brg) {
                    $plp = $plpByDetail[$pd->id_pengajuan_dosen][$brg->kode_barang] ?? $pd->pengajuanPlp;
                    $tahap = $this->resolveTahapPemenuhan($pd, $plp, $brg);

                    if ($tahap['group'] === 'terpenuhi') {
                        $adaTerpenuhi = true;
                    } elseif ($tahap['group'] === 'proses') {
                        $adaProses = true;
                    } elseif ($tahap['group'] === 'ditolak') {
                        $adaDitolak = true;
                    }

                    if ((int) $brg->stok < (int) $brg->pivot->jumlah_diminta && $tahap['group'] !== 'terpenuhi') {
                        $adaStokKurang = true;
                    }

                    $bahanRingkasan[] = [
                        'id_pengajuan' => $pd->id_pengajuan_dosen,
                        'tanggal' => $pd->tanggal_pengajuan,
                        'jenis' => $pd->jenis_pengajuan,
                        'pengaju' => $pd->dosen?->user?->nama ?? $pd->nip_dosen,
                        'kode_barang' => $brg->kode_barang,
                        'nama_barang' => $brg->nama,
                        'satuan' => $brg->satuan,
                        'jumlah_diminta' => (int) $brg->pivot->jumlah_diminta,
                        'stok_lab' => (int) $brg->stok,
                        'minimum_lab' => (int) $brg->minimum,
                        'tahap_label' => $tahap['label'],
                        'tahap_chip' => $tahap['chip'],
                        'id_pengajuan_plp' => $plp?->id_pengajuan_plp,
                    ];
                }
            }

            if ($list->isEmpty()) {
                $statusMk = ['label' => 'Belum Ada Usulan', 'chip' => 'warn', 'key' => 'belum'];
            } elseif ($adaDitolak) {
                $statusMk = ['label' => 'Perlu Tindak Lanjut (Ditolak)', 'chip' => 'bad', 'key' => 'perhatian'];
            } elseif ($adaProses) {
                $statusMk = ['label' => 'Dalam Proses Pengadaan', 'chip' => 'warn', 'key' => 'proses'];
            } elseif ($adaStokKurang) {
                $statusMk = ['label' => 'Stok Belum Mencukupi', 'chip' => 'bad', 'key' => 'perhatian'];
            } elseif ($adaTerpenuhi) {
                $statusMk = ['label' => 'Terpenuhi / Siap Praktikum', 'chip' => 'ok', 'key' => 'terpenuhi'];
            } else {
                $statusMk = ['label' => 'Dalam Pemantauan', 'chip' => 'warn', 'key' => 'proses'];
            }

            return [
                'matkul' => $mk,
                'total_pengajuan' => $list->count(),
                'total_usulan_2smt' => $usulan2Smt->count(),
                'status' => $statusMk,
                'bahan' => collect($bahanRingkasan),
            ];
        });

        $kpi = [
            'total_mk' => $rekapMatkul->count(),
            'mk_terpenuhi' => $rekapMatkul->where('status.key', 'terpenuhi')->count(),
            'mk_proses' => $rekapMatkul->where('status.key', 'proses')->count(),
            'mk_perhatian' => $rekapMatkul->whereIn('status.key', ['belum', 'perhatian'])->count(),
        ];

        return view('koor.dashboard', [
            'title' => 'Dashboard Koordinator Mata Kuliah',
            'activeKey' => 'dashboard_koor',
            'dosen' => $dosen,
            'rekapMatkul' => $rekapMatkul,
            'kpi' => $kpi,
        ]);
    }

    /**
     * Halaman Usulan Kebutuhan Bahan 2 Semester berbasis RPS & Riwayat Progres Pemenuhan MK.
     */
    public function usulan(Request $request): View
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        $matkuls = $dosen
            ? MasterMatkul::where('nip_koordinator', $dosen->nip)->orderBy('kode')->get()
            : collect();

        $tab = (string) $request->query('tab', 'form');
        if (! in_array($tab, ['form', 'riwayat'], true)) {
            $tab = 'form';
        }

        $selectedMk = (string) $request->query('matkul', '');
        $kategoris = KategoriBarang::orderBy('kode_kategori')->get();
        $barangs = Barang::with('kategori')->orderBy('nama')->get();

        $kodeMatkuls = $matkuls->pluck('kode')->all();
        $riwayats = ! empty($kodeMatkuls)
            ? PengajuanDosen::with(['dosen.user', 'matkul', 'barangs', 'plp.user', 'pengajuanPlp'])
                ->whereIn('kode_matkul', $kodeMatkuls)
                ->orderByDesc('tanggal_pengajuan')
                ->orderByDesc('id_pengajuan_dosen')
                ->get()
            : collect();

        $plpByDetail = $this->loadDetailPlpMap($riwayats->pluck('id_pengajuan_dosen')->all());

        return view('koor.usulan', [
            'title' => 'Usulan Kebutuhan Bahan RPS (2 Semester)',
            'activeKey' => 'usulan_koor',
            'tab' => $tab,
            'selectedMk' => $selectedMk,
            'dosen' => $dosen,
            'matkuls' => $matkuls,
            'kategoris' => $kategoris,
            'barangs' => $barangs,
            'riwayats' => $riwayats,
            'plpByDetail' => $plpByDetail,
        ]);
    }

    /**
     * Menyimpan usulan kebutuhan bahan 2 semester (berbasis RPS) dari Koordinator MK ke PLP.
     */
    public function storeUsulan(Request $request): RedirectResponse
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        if (! $dosen) {
            return redirect()
                ->route('koor.dashboard')
                ->with('bad', 'Profil dosen tidak ditemukan untuk akun ini.');
        }

        $data = $request->validate([
            'kode_matkul' => ['required', 'string', 'exists:master_matkul,kode'],
            'kelas' => ['nullable', 'string', 'max:20'],
            'sub_praktikum' => ['nullable', 'string', 'max:100'],
            'jml_mhs' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ukuran_per_mhs' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'ukuran_pcs' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'kode_matkul.required' => 'Mata kuliah wajib dipilih.',
            'items.required' => 'Pilih minimal satu bahan praktikum sesuai RPS.',
        ]);

        $isAssigned = MasterMatkul::where('kode', $data['kode_matkul'])
            ->where('nip_koordinator', $dosen->nip)
            ->exists();
        if (! $isAssigned) {
            return back()
                ->withInput()
                ->with('bad', 'Anda bukan Koordinator MK untuk mata kuliah tersebut.');
        }

        $selectedItems = collect($data['items'])
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn ($qty) => $qty > 0);

        if ($selectedItems->isEmpty()) {
            return back()
                ->withInput()
                ->with('bad', 'Masukkan jumlah kebutuhan minimal 1 pada salah satu bahan.');
        }

        $validCount = Barang::whereIn('kode_barang', $selectedItems->keys()->all())->count();
        if ($validCount !== $selectedItems->count()) {
            return back()
                ->withInput()
                ->with('bad', 'Terdapat kode barang yang tidak valid.');
        }

        $matkul = MasterMatkul::findOrFail($data['kode_matkul']);

        $pengajuanId = DB::transaction(function () use ($dosen, $matkul, $data, $selectedItems): string {
            $id = $this->generateNextPengajuanId();
            $catatanText = filled($data['catatan'] ?? null) ? trim($data['catatan']) : '';
            $catatanFinal = $catatanText !== ''
                ? "[Usulan RPS Koordinator MK]: {$catatanText}"
                : '[Usulan RPS Koordinator MK]';

            $pengajuan = PengajuanDosen::create([
                'id_pengajuan_dosen' => $id,
                'nip_dosen' => $dosen->nip,
                'kode_matkul' => $matkul->kode,
                'nip_plp' => null,
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => 'usulan_2smt',
                'kelas' => filled($data['kelas'] ?? null) ? trim($data['kelas']) : 'Semua Kelas',
                'sub_praktikum' => filled($data['sub_praktikum'] ?? null)
                    ? trim($data['sub_praktikum'])
                    : ($matkul->jobsheet ?: $matkul->nama),
                'lab' => $matkul->lab ?: ($dosen->lab ?: UiHelper::DEFAULT_LAB),
                'ukuran_pcs' => isset($data['ukuran_pcs']) && $data['ukuran_pcs'] !== '' ? (float) $data['ukuran_pcs'] : null,
                'ukuran_per_mhs' => isset($data['ukuran_per_mhs']) && $data['ukuran_per_mhs'] !== '' ? (float) $data['ukuran_per_mhs'] : null,
                'jml_mhs' => isset($data['jml_mhs']) && $data['jml_mhs'] !== '' ? (int) $data['jml_mhs'] : null,
                'status' => 'menunggu',
                'keputusan' => null,
                'alasan_ditolak' => null,
                'tanggal_keputusan' => null,
                'catatan' => $catatanFinal,
            ]);

            $attachData = [];
            foreach ($selectedItems as $kodeBarang => $jumlah) {
                $attachData[$kodeBarang] = ['jumlah_diminta' => $jumlah];
            }
            $pengajuan->barangs()->attach($attachData);

            return $id;
        });

        return redirect()
            ->route('koor.usulan', ['tab' => 'riwayat'])
            ->with('ok', "Usulan kebutuhan RPS ({$pengajuanId}) untuk {$matkul->kode} berhasil dikirim ke PLP.");
    }

    /**
     * Memperbarui catatan RPS / jobsheet mata kuliah ketika RPS direvisi oleh Koordinator MK.
     */
    public function updateRps(Request $request, string $kode): RedirectResponse
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        $isKoorMk = $dosen && MasterMatkul::where('kode', $kode)
            ->where('nip_koordinator', $dosen->nip)
            ->exists();

        if (! $isKoorMk) {
            return redirect()
                ->route('koor.dashboard')
                ->with('bad', 'Anda bukan Koordinator MK untuk mata kuliah tersebut.');
        }

        $data = $request->validate([
            'jobsheet' => ['required', 'string', 'max:255'],
        ], [
            'jobsheet.required' => 'Deskripsi RPS / Jobsheet praktikum tidak boleh kosong.',
        ]);

        $matkul = MasterMatkul::findOrFail($kode);
        $matkul->update(['jobsheet' => trim($data['jobsheet'])]);

        return redirect()
            ->route('koor.dashboard')
            ->with('ok', "RPS / Jobsheet untuk {$matkul->kode} ({$matkul->nama}) berhasil diperbarui.");
    }

    private function resolveDosen(string $idUser): ?Dosen
    {
        return Dosen::with(['user', 'jabatan'])
            ->where('id_user', $idUser)
            ->first();
    }

    /**
     * Memetakan `detail_pengajuan_dosen.id_pengajuan_plp` (jika kolom tersedia) ke objek PengajuanPlp.
     *
     * @param  array<int, string>  $pengajuanIds
     * @return array<string, array<string, PengajuanPlp>>
     */
    private function loadDetailPlpMap(array $pengajuanIds): array
    {
        if (empty($pengajuanIds) || ! Schema::hasColumn('detail_pengajuan_dosen', 'id_pengajuan_plp')) {
            return [];
        }

        $rows = DB::table('detail_pengajuan_dosen')
            ->whereIn('id_pengajuan_dosen', $pengajuanIds)
            ->whereNotNull('id_pengajuan_plp')
            ->get(['id_pengajuan_dosen', 'kode_barang', 'id_pengajuan_plp']);

        if ($rows->isEmpty()) {
            return [];
        }

        $plps = PengajuanPlp::whereIn('id_pengajuan_plp', $rows->pluck('id_pengajuan_plp')->unique()->all())
            ->get()
            ->keyBy('id_pengajuan_plp');

        $map = [];
        foreach ($rows as $row) {
            if (isset($plps[$row->id_pengajuan_plp])) {
                $map[$row->id_pengajuan_dosen][$row->kode_barang] = $plps[$row->id_pengajuan_plp];
            }
        }

        return $map;
    }

    /**
     * Menentukan label & status pemenuhan bahan end-to-end dari Pengajuan Dosen -> PLP -> Kalab -> Kajur -> Pembelian.
     *
     * @return array{label: string, chip: string, group: string}
     */
    private function resolveTahapPemenuhan(PengajuanDosen $pd, ?PengajuanPlp $plp, Barang $brg): array
    {
        if ($pd->status === 'menunggu') {
            return ['label' => 'Menunggu Tinjauan PLP', 'chip' => 'warn', 'group' => 'proses'];
        }

        if ($pd->status === 'ditolak') {
            return ['label' => 'Ditolak PLP', 'chip' => 'bad', 'group' => 'ditolak'];
        }

        // Jika sudah diteruskan ke pengajuan pengadaan PLP -> Kalab -> Kajur
        if ($plp) {
            return match ($plp->status) {
                'selesai', 'mencukupi' => ['label' => 'Terpenuhi (Siap Praktikum)', 'chip' => 'ok', 'group' => 'terpenuhi'],
                'dipesan' => ['label' => 'Sedang Dibeli / Dipesan', 'chip' => 'warn', 'group' => 'proses'],
                'disetujui' => ['label' => 'Disetujui Kajur (Siap Dibeli)', 'chip' => 'ok', 'group' => 'proses'],
                'menunggu_kajur' => ['label' => 'Menunggu Keputusan Kajur', 'chip' => 'warn', 'group' => 'proses'],
                'menunggu' => ['label' => 'Menunggu Verifikasi Kalab', 'chip' => 'warn', 'group' => 'proses'],
                'ditolak_kalab' => ['label' => 'Ditolak Kalab', 'chip' => 'bad', 'group' => 'ditolak'],
                'ditolak' => ['label' => 'Ditolak Kajur', 'chip' => 'bad', 'group' => 'ditolak'],
                default => ['label' => strtoupper(str_replace('_', ' ', (string) $plp->status)), 'chip' => 'warn', 'group' => 'proses'],
            };
        }

        // Disetujui PLP tanpa perlu pengadaan baru -> cek apakah stok lab cukup
        if ((int) $brg->stok >= (int) $brg->pivot->jumlah_diminta) {
            return ['label' => 'Terpenuhi (Stok Lab Cukup)', 'chip' => 'ok', 'group' => 'terpenuhi'];
        }

        return ['label' => 'Disetujui PLP (Menunggu Pengadaan)', 'chip' => 'warn', 'group' => 'proses'];
    }

    private function generateNextPengajuanId(): string
    {
        $year = now()->format('Y');
        $prefix = "PDSN-{$year}-";
        $max = 0;

        foreach (PengajuanDosen::where('id_pengajuan_dosen', 'like', "{$prefix}%")->pluck('id_pengajuan_dosen') as $id) {
            if (preg_match('/(\d+)$/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
