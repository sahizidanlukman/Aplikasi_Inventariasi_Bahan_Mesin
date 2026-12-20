<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Dosen;
use App\Models\KategoriBarang;
use App\Models\Mahasiswa;
use App\Models\MasterMatkul;
use App\Models\PengajuanDosen;
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DosenController extends Controller
{
    /**
     * Halaman utama Dosen Pengampu: katalog bahan praktikum, ringkasan perkalian otomatis
     * per mahasiswa (termasuk p x l untuk satuan lembar), informasi dosen & matkul aktif (read-only),
     * serta riwayat pengajuan.
     */
    public function pengajuan(Request $request): View
    {
        $user = $request->user();
        $dosen = $this->resolveDosen($user->id_user);

        $tab = $request->query('tab', 'katalog');
        if (! in_array($tab, ['katalog', 'riwayat', 'matkul'], true)) {
            $tab = 'katalog';
        }

        $dosenMatkuls = $dosen
            ? $dosen->matkuls()->orderBy('kode')->get()
            : collect();

        $kelasList = Mahasiswa::select(
            'kelas',
            DB::raw('COUNT(*) as jumlah_mahasiswa'),
            DB::raw('MIN(prodi) as prodi')
        )
            ->groupBy('kelas')
            ->orderBy('kelas')
            ->get();

        $kategoris = KategoriBarang::orderBy('kode_kategori')->get();

        $barangs = Barang::with('kategori')
            ->select([
                'kode_barang',
                'kode_kategori',
                'nama',
                'ukuran',
                'spesifikasi',
                'satuan',
                'ukuran_pcs',
                'lab',
            ])
            ->orderBy('nama')
            ->get()
            ->map(function (Barang $barang) {
                $sheetSpec = $this->isSheetUnit($barang->satuan)
                    ? $this->parseSheetSpec($barang->ukuran)
                    : null;

                $barang->setAttribute('is_lembar', $sheetSpec !== null);
                $barang->setAttribute('sheet_spec', $sheetSpec);

                return $barang;
            });

        $riwayats = $dosen
            ? PengajuanDosen::with(['matkul', 'barangs', 'plp.user', 'pengajuanPlp'])
                ->where('nip_dosen', $dosen->nip)
                ->orderByDesc('tanggal_pengajuan')
                ->orderByDesc('id_pengajuan_dosen')
                ->get()
            : collect();

        $riwayatStats = [
            'total' => $riwayats->count(),
            'menunggu' => $riwayats->where('status', 'menunggu')->count(),
            'disetujui' => $riwayats->where('status', 'disetujui')->count(),
            'ditolak' => $riwayats->where('status', 'ditolak')->count(),
        ];

        return view('dosen.pengajuan', [
            'title' => 'Permintaan Bahan Praktikum',
            'activeKey' => 'pengajuan_dosen',
            'tab' => $tab,
            'dosen' => $dosen,
            'dosenMatkuls' => $dosenMatkuls,
            'kelasList' => $kelasList,
            'kategoris' => $kategoris,
            'barangs' => $barangs,
            'riwayats' => $riwayats,
            'riwayatStats' => $riwayatStats,
        ]);
    }

    /**
     * Menyimpan permintaan bahan praktikum (otomatis dikalikan jumlah mahasiswa dari data akun Administrator,
     * dengan input panjang x lebar per mahasiswa khusus bahan bersatuan lembar).
     */
    public function storePengajuan(Request $request): RedirectResponse
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        if (! $dosen) {
            return redirect()
                ->route('dosen.pengajuan')
                ->with('bad', 'Profil dosen tidak ditemukan untuk akun ini.');
        }

        $data = $request->validate([
            'kode_matkul' => ['required', 'string', 'exists:master_matkul,kode'],
            'kelas' => ['required', 'string', 'max:20', 'exists:mahasiswa,kelas'],
            'sub_praktikum' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'sheet_items' => ['nullable', 'array'],
            'sheet_items.*.panjang' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'sheet_items.*.lebar' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ], [
            'kode_matkul.required' => 'Mata kuliah pengajuan wajib dipilih.',
            'kode_matkul.exists' => 'Mata kuliah yang dipilih tidak ditemukan.',
            'kelas.required' => 'Kelas praktikum wajib dipilih dari data akun mahasiswa.',
            'kelas.exists' => 'Kelas yang dipilih belum memiliki akun mahasiswa dari Administrator.',
        ]);

        // Pastikan mata kuliah termasuk yang ditetapkan Administrator untuk dosen login
        $isAssignedMatkul = $dosen->matkuls()->where('master_matkul.kode', $data['kode_matkul'])->exists();
        if (! $isAssignedMatkul) {
            return back()
                ->withInput()
                ->with('bad', 'Mata kuliah tersebut belum ditetapkan pada akun Anda. Hubungi Administrator untuk pemetaan mata kuliah pengampu.');
        }

        // Jumlah mahasiswa dihitung otomatis dari tabel `mahasiswa` yang dikelola Administrator
        $jumlahMahasiswa = Mahasiswa::where('kelas', $data['kelas'])->count();
        if ($jumlahMahasiswa <= 0) {
            return back()
                ->withInput()
                ->with('bad', "Belum ada akun mahasiswa terdaftar pada kelas {$data['kelas']}. Hubungi Administrator.");
        }

        // Kumpulkan item non-lembar
        $regularItems = collect($data['items'] ?? [])
            ->map(fn ($qty) => (float) $qty)
            ->filter(fn (float $qty) => $qty > 0);

        // Kumpulkan & validasi item bersatuan lembar (panjang x lebar per mahasiswa)
        $sheetInputs = collect($data['sheet_items'] ?? []);
        $sheetItems = collect();

        $allRequestedCodes = $regularItems->keys()->merge($sheetInputs->keys())->unique()->values();
        $barangMap = Barang::whereIn('kode_barang', $allRequestedCodes->all())
            ->get()
            ->keyBy('kode_barang');

        foreach ($sheetInputs as $kodeBarang => $dim) {
            $panjang = (float) ($dim['panjang'] ?? 0);
            $lebar = (float) ($dim['lebar'] ?? 0);

            if ($panjang <= 0 && $lebar <= 0) {
                continue;
            }

            $barang = $barangMap->get($kodeBarang);
            if (! $barang || ! $this->isSheetUnit($barang->satuan)) {
                return back()
                    ->withInput()
                    ->with('bad', "Barang {$kodeBarang} tidak valid untuk input panjang x lebar.");
            }

            if ($panjang <= 0 || $lebar <= 0) {
                return back()
                    ->withInput()
                    ->with('bad', "Untuk bahan satuan lembar ({$barang->nama}), panjang dan lebar per mahasiswa wajib sama-sama diisi lebih dari 0.");
            }

            $sheetItems->put($kodeBarang, [
                'panjang' => $panjang,
                'lebar' => $lebar,
                'spec' => $this->parseSheetSpec($barang->ukuran),
            ]);
        }

        if ($regularItems->isEmpty() && $sheetItems->isEmpty()) {
            return back()
                ->withInput()
                ->with('bad', 'Masukkan kebutuhan per mahasiswa pada minimal satu bahan di katalog.');
        }

        if ($regularItems->keys()->diff($barangMap->keys())->isNotEmpty()) {
            return back()
                ->withInput()
                ->with('bad', 'Terdapat kode barang yang tidak valid pada pengajuan.');
        }

        $matkul = MasterMatkul::findOrFail($data['kode_matkul']);

        $pengajuanId = DB::transaction(function () use ($dosen, $matkul, $data, $regularItems, $sheetItems, $barangMap, $jumlahMahasiswa) {
            $id = $this->generateNextPengajuanId();
            $attachData = [];
            $sheetNotes = [];

            foreach ($regularItems as $kodeBarang => $perMhs) {
                $totalDiminta = (int) ceil(round($perMhs * $jumlahMahasiswa, 6));
                $attachData[$kodeBarang] = ['jumlah_diminta' => max(1, $totalDiminta)];
            }

            foreach ($sheetItems as $kodeBarang => $sheetData) {
                $barang = $barangMap->get($kodeBarang);
                $panjang = $sheetData['panjang'];
                $lebar = $sheetData['lebar'];
                $spec = $sheetData['spec'];
                $unit = $spec['unit'];

                $luasPerMhs = $panjang * $lebar;
                $totalLuas = $luasPerMhs * $jumlahMahasiswa;
                $luasLembar = $spec['area'];

                $totalLembar = $luasLembar > 0
                    ? (int) ceil(round($totalLuas / $luasLembar, 6))
                    : 1;

                $attachData[$kodeBarang] = ['jumlah_diminta' => max(1, $totalLembar)];

                $pFmt = $this->formatNumber($panjang);
                $lFmt = $this->formatNumber($lebar);
                $sheetNotes[] = "{$barang->nama} ({$kodeBarang}): {$pFmt} × {$lFmt} {$unit}/mhs × {$jumlahMahasiswa} mhs = {$totalLembar} {$barang->satuan}";
            }

            $catatanFinal = filled($data['catatan'] ?? null) ? trim($data['catatan']) : '';
            if (! empty($sheetNotes)) {
                $sheetSummary = '[Rincian Ukuran Lembar]: ' . implode('; ', $sheetNotes);
                $catatanFinal = $catatanFinal !== ''
                    ? $catatanFinal . "\n" . $sheetSummary
                    : $sheetSummary;
            }

            $onlyOneRegular = $regularItems->count() === 1 && $sheetItems->isEmpty();
            $firstKode = $onlyOneRegular
                ? $regularItems->keys()->first()
                : ($sheetItems->count() === 1 && $regularItems->isEmpty() ? $sheetItems->keys()->first() : null);

            $pengajuan = PengajuanDosen::create([
                'id_pengajuan_dosen' => $id,
                'nip_dosen' => $dosen->nip,
                'kode_matkul' => $matkul->kode,
                'nip_plp' => null,
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => 'permintaan_pakai',
                'kelas' => $data['kelas'],
                'sub_praktikum' => filled($data['sub_praktikum'] ?? null) ? trim($data['sub_praktikum']) : null,
                'lab' => $matkul->lab ?: ($dosen->lab ?: UiHelper::DEFAULT_LAB),
                'ukuran_pcs' => $firstKode ? $barangMap->get($firstKode)?->ukuran_pcs : null,
                'ukuran_per_mhs' => $onlyOneRegular ? (float) $regularItems->first() : null,
                'jml_mhs' => $jumlahMahasiswa,
                'status' => 'menunggu',
                'keputusan' => null,
                'alasan_ditolak' => null,
                'tanggal_keputusan' => null,
                'catatan' => $catatanFinal !== '' ? $catatanFinal : null,
            ]);

            $pengajuan->barangs()->attach($attachData);

            return $id;
        });

        return redirect()
            ->route('dosen.pengajuan', ['tab' => 'riwayat'])
            ->with('ok', "Permintaan bahan praktikum ({$pengajuanId}) untuk kelas {$data['kelas']} ({$jumlahMahasiswa} mahasiswa) berhasil dikirim ke PLP.");
    }

    private function resolveDosen(string $idUser): ?Dosen
    {
        return Dosen::with(['user', 'jabatan', 'kalab'])
            ->where('id_user', $idUser)
            ->first();
    }

    private function isSheetUnit(?string $satuan): bool
    {
        return strtolower(trim((string) $satuan)) === 'lembar';
    }

    /**
     * Mengambil dimensi P x L standar per 1 lembar dari kolom `ukuran` (mis. "1200 × 2400 mm").
     *
     * @return array{panjang:float,lebar:float,area:float,unit:string}
     */
    private function parseSheetSpec(?string $ukuran): array
    {
        if ($ukuran && preg_match('/(\d+(?:[.,]\d+)?)\s*[×xX*]\s*(\d+(?:[.,]\d+)?)\s*(mm|cm|m)?/u', $ukuran, $m)) {
            $panjang = (float) str_replace(',', '.', $m[1]);
            $lebar = (float) str_replace(',', '.', $m[2]);
            $unit = isset($m[3]) && $m[3] !== '' ? strtolower($m[3]) : 'mm';

            return [
                'panjang' => $panjang,
                'lebar' => $lebar,
                'area' => $panjang * $lebar,
                'unit' => $unit,
            ];
        }

        return [
            'panjang' => 0.0,
            'lebar' => 0.0,
            'area' => 0.0,
            'unit' => 'mm',
        ];
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Membuat ID pengajuan dosen otomatis berformat PDSN-YYYY-NNN.
     */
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
