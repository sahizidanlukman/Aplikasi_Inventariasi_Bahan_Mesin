<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Dosen;
use App\Models\KategoriBarang;
use App\Models\MasterMatkul;
use App\Models\PengajuanDosen;
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DosenController extends Controller
{
    /**
     * Halaman utama Dosen Pengampu: katalog bahan, form pengajuan multi-barang,
     * pemilihan mata kuliah yang diampu, dan riwayat pengajuan beserta keputusan PLP.
     */
    public function pengajuan(Request $request): View
    {
        $user = $request->user();
        $dosen = $this->resolveDosen($user->id_user);
        $jabKey = $user->jabatanKey();
        $hideStock = $jabKey === 'biasa';

        $tab = $request->query('tab', 'katalog');
        if (! in_array($tab, ['katalog', 'riwayat', 'matkul'], true)) {
            $tab = 'katalog';
        }

        $dosenMatkuls = $dosen
            ? $dosen->matkuls()->orderBy('kode')->get()
            : collect();

        $allMatkuls = MasterMatkul::orderBy('kode')->get();
        $kategoris = KategoriBarang::orderBy('kode_kategori')->get();

        // Khusus Dosen Biasa, angka stok dan minimum disembunyikan dari katalog bahan
        $catalogColumns = [
            'kode_barang',
            'kode_kategori',
            'nama',
            'ukuran',
            'spesifikasi',
            'satuan',
            'ukuran_pcs',
            'lab',
        ];
        if (! $hideStock) {
            $catalogColumns[] = 'stok';
            $catalogColumns[] = 'minimum';
        }

        $barangs = Barang::with('kategori')
            ->select($catalogColumns)
            ->orderBy('nama')
            ->get();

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
            'title' => 'Permintaan & Usulan Kebutuhan Bahan',
            'activeKey' => 'pengajuan_dosen',
            'tab' => $tab,
            'dosen' => $dosen,
            'hideStock' => $hideStock,
            'dosenMatkuls' => $dosenMatkuls,
            'allMatkuls' => $allMatkuls,
            'kategoris' => $kategoris,
            'barangs' => $barangs,
            'riwayats' => $riwayats,
            'riwayatStats' => $riwayatStats,
        ]);
    }

    /**
     * Memperbarui daftar mata kuliah yang diampu oleh dosen login (`dosen_matkul`).
     */
    public function syncMatkul(Request $request): RedirectResponse
    {
        $dosen = $this->resolveDosen($request->user()->id_user);
        if (! $dosen) {
            return redirect()
                ->route('dosen.pengajuan', ['tab' => 'matkul'])
                ->with('bad', 'Profil dosen tidak ditemukan untuk akun ini.');
        }

        $data = $request->validate([
            'kode_matkuls' => ['nullable', 'array'],
            'kode_matkuls.*' => ['string', 'exists:master_matkul,kode'],
        ], [
            'kode_matkuls.*.exists' => 'Mata kuliah yang dipilih tidak valid.',
        ]);

        $selected = $data['kode_matkuls'] ?? [];
        $dosen->matkuls()->sync($selected);

        return redirect()
            ->route('dosen.pengajuan', ['tab' => 'matkul'])
            ->with('ok', 'Daftar mata kuliah yang Anda ampu berhasil diperbarui (' . count($selected) . ' mata kuliah).');
    }

    /**
     * Menyimpan pengajuan kebutuhan bahan multi-barang ke `pengajuan_dosen` dan `detail_pengajuan_dosen`.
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
            'jenis_pengajuan' => ['required', Rule::in(['permintaan_pakai', 'usulan_2smt'])],
            'kelas' => ['nullable', 'string', 'max:20'],
            'sub_praktikum' => ['nullable', 'string', 'max:100'],
            'jml_mhs' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ukuran_per_mhs' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'ukuran_pcs' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'kode_matkul.required' => 'Mata kuliah pengajuan wajib dipilih.',
            'kode_matkul.exists' => 'Mata kuliah yang dipilih tidak ditemukan.',
            'jenis_pengajuan.required' => 'Jenis pengajuan wajib dipilih.',
            'items.required' => 'Pilih minimal satu bahan dari katalog.',
        ]);

        // Pastikan mata kuliah termasuk yang diampu dosen login
        $isAssignedMatkul = $dosen->matkuls()->where('master_matkul.kode', $data['kode_matkul'])->exists();
        if (! $isAssignedMatkul) {
            return back()
                ->withInput()
                ->with('bad', 'Mata kuliah tersebut belum ada di daftar mata kuliah yang Anda ampu. Silakan pilih di tab Mata Kuliah Diampu terlebih dahulu.');
        }

        // Ambil hanya barang yang jumlah dimintanya > 0
        $selectedItems = collect($data['items'])
            ->map(fn ($qty) => (int) $qty)
            ->filter(fn (int $qty) => $qty > 0);

        if ($selectedItems->isEmpty()) {
            return back()
                ->withInput()
                ->with('bad', 'Masukkan jumlah minimal 1 pada salah satu bahan di katalog.');
        }

        $validBarangs = Barang::whereIn('kode_barang', $selectedItems->keys()->all())
            ->pluck('kode_barang')
            ->all();

        if (count($validBarangs) !== $selectedItems->count()) {
            return back()
                ->withInput()
                ->with('bad', 'Terdapat kode barang yang tidak valid pada pengajuan.');
        }

        $matkul = MasterMatkul::findOrFail($data['kode_matkul']);

        $pengajuanId = DB::transaction(function () use ($dosen, $matkul, $data, $selectedItems) {
            $id = $this->generateNextPengajuanId();

            $pengajuan = PengajuanDosen::create([
                'id_pengajuan_dosen' => $id,
                'nip_dosen' => $dosen->nip,
                'kode_matkul' => $matkul->kode,
                'nip_plp' => null,
                'id_pengajuan_plp' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => $data['jenis_pengajuan'],
                'kelas' => filled($data['kelas'] ?? null) ? trim($data['kelas']) : null,
                'sub_praktikum' => filled($data['sub_praktikum'] ?? null) ? trim($data['sub_praktikum']) : null,
                'lab' => $matkul->lab ?: ($dosen->lab ?: UiHelper::DEFAULT_LAB),
                'ukuran_pcs' => isset($data['ukuran_pcs']) && $data['ukuran_pcs'] !== '' ? (float) $data['ukuran_pcs'] : null,
                'ukuran_per_mhs' => isset($data['ukuran_per_mhs']) && $data['ukuran_per_mhs'] !== '' ? (float) $data['ukuran_per_mhs'] : null,
                'jml_mhs' => isset($data['jml_mhs']) && $data['jml_mhs'] !== '' ? (int) $data['jml_mhs'] : null,
                'status' => 'menunggu',
                'keputusan' => null,
                'alasan_ditolak' => null,
                'tanggal_keputusan' => null,
                'catatan' => filled($data['catatan'] ?? null) ? trim($data['catatan']) : null,
            ]);

            $attachData = [];
            foreach ($selectedItems as $kodeBarang => $jumlah) {
                $attachData[$kodeBarang] = ['jumlah_diminta' => $jumlah];
            }
            $pengajuan->barangs()->attach($attachData);

            return $id;
        });

        return redirect()
            ->route('dosen.pengajuan', ['tab' => 'riwayat'])
            ->with('ok', "Pengajuan kebutuhan bahan ({$pengajuanId}) berhasil dikirim ke PLP dengan status menunggu.");
    }

    private function resolveDosen(string $idUser): ?Dosen
    {
        return Dosen::with(['user', 'jabatan', 'kalab'])
            ->where('id_user', $idUser)
            ->first();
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

