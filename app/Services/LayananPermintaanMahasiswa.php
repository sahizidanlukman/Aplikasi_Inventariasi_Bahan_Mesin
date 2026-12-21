<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Mahasiswa;
use App\Models\MasterMatkul;
use App\Models\PengajuanDosen;
use App\Models\PermintaanMhs;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis role Mahasiswa: katalog bahan, permintaan pengambilan
 * praktikum individu, dan riwayat permintaan.
 *
 * Catatan skema: permintaan_mhs menempel pada pengajuan_dosen (matkul, kelas,
 * sub praktikum) dan hanya punya satu kolom `jumlah`. Daftar bahan yang
 * diserahkan baru dicatat Teknisi di form_pengambilan + detail_pengambilan.
 */
class LayananPermintaanMahasiswa
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const OPSI_STATUS = [
        self::STATUS_MENUNGGU => 'Menunggu',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_SELESAI => 'Selesai / Diambil',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    /** Nilai pengajuan_dosen.status yang membuka pengambilan oleh mahasiswa. */
    private const STATUS_PENGAJUAN_DIBUKA = 'disetujui';

    /** Nilai permintaan_mhs.tipe_ambil untuk pengambilan individu. */
    private const TIPE_AMBIL_INDIVIDU = 'individu';

    /** Permintaan berstatus ini tidak lagi memakai jatah mahasiswa. */
    private const STATUS_LEPAS_JATAH = [self::STATUS_DITOLAK, self::STATUS_DIBATALKAN];

    public function ambilMahasiswa(?User $user): Mahasiswa
    {
        $mahasiswa = $user?->mahasiswa;

        if (! $mahasiswa) {
            throw new DomainException('Data mahasiswa untuk akun ini tidak ditemukan.');
        }

        return $mahasiswa;
    }

    // ---------------------------------------------------------------- Katalog

    /**
     * @param  array{cari?: string, kategori?: string, ketersediaan?: string}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilKatalog(array $filter): Collection
    {
        $query = Barang::query()->with('kategori')->orderBy('nama');

        if (($filter['cari'] ?? '') !== '') {
            $kata = '%'.$filter['cari'].'%';
            $query->where(function ($w) use ($kata) {
                $w->where('kode_barang', 'like', $kata)
                    ->orWhere('nama', 'like', $kata)
                    ->orWhere('ukuran', 'like', $kata)
                    ->orWhere('spesifikasi', 'like', $kata);
            });
        }

        if (($filter['kategori'] ?? '') !== '') {
            $query->where('kode_kategori', $filter['kategori']);
        }

        match ($filter['ketersediaan'] ?? '') {
            'habis' => $query->where('stok', '<=', 0),
            'menipis' => $query->where('stok', '>', 0)->whereColumn('stok', '<', 'minimum'),
            'tersedia' => $query->where('stok', '>', 0)->whereColumn('stok', '>=', 'minimum'),
            default => null,
        };

        return $query->get()->map(function (Barang $barang) {
            [$label, $kelasChip] = $this->statusKetersediaan((int) $barang->stok, (int) $barang->minimum);

            return [
                'kode_barang' => $barang->kode_barang,
                'nama' => $barang->nama,
                'ukuran' => $barang->ukuran,
                'spesifikasi' => $barang->spesifikasi,
                'satuan' => $barang->satuan,
                'stok' => (int) $barang->stok,
                'nama_kategori' => $barang->kategori?->nama_kategori ?? '-',
                'label_status' => $label,
                'kelas_chip' => $kelasChip,
            ];
        });
    }

    /** @return array{total: int, tersedia: int, menipis: int, habis: int} */
    public function ambilStatistikKatalog(): array
    {
        $total = Barang::count();
        $habis = Barang::where('stok', '<=', 0)->count();
        $menipis = Barang::where('stok', '>', 0)->whereColumn('stok', '<', 'minimum')->count();

        return [
            'total' => $total,
            'tersedia' => $total - $habis - $menipis,
            'menipis' => $menipis,
            'habis' => $habis,
        ];
    }

    public function ambilDaftarKategori(): Collection
    {
        return \App\Models\KategoriBarang::orderBy('nama_kategori')->get();
    }

    // ------------------------------------------------------------- Permintaan

    /**
     * Pengajuan dosen yang sudah disetujui dan boleh diambil bahannya oleh
     * mahasiswa ini (prodi sesuai, kelas sesuai atau tidak dibatasi kelas).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilPengajuanTersedia(Mahasiswa $mahasiswa): Collection
    {
        $matkul = MasterMatkul::where('prodi', $mahasiswa->prodi)->get()->keyBy('kode');

        if ($matkul->isEmpty()) {
            return collect();
        }

        $daftar = PengajuanDosen::query()
            ->where('status', self::STATUS_PENGAJUAN_DIBUKA)
            ->whereIn('kode_matkul', $matkul->keys())
            ->where(function ($w) use ($mahasiswa) {
                $w->whereNull('kelas')->orWhere('kelas', $mahasiswa->kelas);
            })
            ->orderBy('tanggal_pengajuan')
            ->orderBy('id_pengajuan_dosen')
            ->get();

        $bahan = $this->ambilBahanPengajuan($daftar->pluck('id_pengajuan_dosen')->all());
        $terpakai = $this->hitungJatahTerpakai($mahasiswa->nim, $daftar->pluck('id_pengajuan_dosen')->all());

        $jobsheetPerMatkul = $daftar->groupBy('kode_matkul')->map(function (Collection $grup, string $kode) use ($matkul): array {
            $list = [];
            foreach ($grup as $item) {
                $sub = trim((string) ($item->sub_praktikum ?? ''));
                if ($sub !== '' && ! in_array($sub, $list, true)) {
                    $list[] = $sub;
                }
            }

            $rawMaster = trim((string) ($matkul[$kode]->jobsheet ?? ''));
            if ($rawMaster !== '') {
                foreach (preg_split('/[\r\n,;]+/', $rawMaster) ?: [] as $bagian) {
                    $bersih = trim($bagian);
                    if ($bersih !== '' && ! in_array($bersih, $list, true)) {
                        $list[] = $bersih;
                    }
                }
            }

            return $list;
        });

        return $daftar->map(function (PengajuanDosen $p) use ($matkul, $bahan, $terpakai, $jobsheetPerMatkul) {
            $jatah = $p->ukuran_per_mhs !== null ? (float) $p->ukuran_per_mhs : null;
            $sudahDipakai = (float) ($terpakai[$p->id_pengajuan_dosen] ?? 0);

            return [
                'id_pengajuan_dosen' => $p->id_pengajuan_dosen,
                'kode_matkul' => $p->kode_matkul,
                'nama_matkul' => $matkul[$p->kode_matkul]->nama ?? $p->kode_matkul,
                'kelas' => $p->kelas,
                'sub_praktikum' => $p->sub_praktikum,
                'daftar_jobsheet' => $jobsheetPerMatkul->get($p->kode_matkul, []),
                'jatah' => $jatah,
                'sisa' => $jatah === null ? null : max(0, $jatah - $sudahDipakai),
                'bahan' => $bahan[$p->id_pengajuan_dosen] ?? collect(),
            ];
        })->values();
    }

    /**
     * Simpan permintaan baru (status menunggu) secara atomik.
     *
     * @param  array{id_pengajuan_dosen: string, jumlah: numeric, sub_praktikum?: ?string, keperluan: string}  $data
     */
    public function simpanPermintaan(Mahasiswa $mahasiswa, array $data): PermintaanMhs
    {
        return DB::transaction(function () use ($mahasiswa, $data) {
            $pengajuan = $this->ambilPengajuanTersedia($mahasiswa)
                ->firstWhere('id_pengajuan_dosen', $data['id_pengajuan_dosen']);

            if (! $pengajuan) {
                throw new DomainException('Pengajuan praktikum tidak tersedia untuk kelas atau prodi Anda.');
            }

            $jumlah = round((float) $data['jumlah'], 2);

            if ($jumlah <= 0) {
                throw new DomainException('Jumlah permintaan harus lebih dari 0.');
            }

            // Kunci permintaan milik mahasiswa ini agar hitungan jatah tidak balapan.
            PermintaanMhs::where('nim', $mahasiswa->nim)
                ->where('id_pengajuan_dosen', $pengajuan['id_pengajuan_dosen'])
                ->lockForUpdate()
                ->get();

            $sudahDipakai = $this->hitungJatahTerpakai($mahasiswa->nim, [$pengajuan['id_pengajuan_dosen']]);
            $sisa = $pengajuan['jatah'] === null
                ? null
                : max(0, $pengajuan['jatah'] - (float) ($sudahDipakai[$pengajuan['id_pengajuan_dosen']] ?? 0));

            if ($sisa !== null && $jumlah > $sisa) {
                throw new DomainException(
                    'Jumlah melebihi sisa jatah Anda ('.$this->rapikanAngka($sisa).') untuk praktikum ini.'
                );
            }

            $idBahan = $pengajuan['bahan']->pluck('kode_barang')->all();
            $adaStok = $idBahan !== [] && Barang::whereIn('kode_barang', $idBahan)->where('stok', '>', 0)->exists();

            if (! $adaStok) {
                throw new DomainException('Stok bahan untuk praktikum ini sedang habis. Hubungi Teknisi Lab.');
            }

            return PermintaanMhs::create([
                'id_permintaan' => $this->buatIdPermintaan(),
                'nim' => $mahasiswa->nim,
                'id_pengajuan_dosen' => $pengajuan['id_pengajuan_dosen'],
                'tanggal_permintaan' => now()->toDateString(),
                'tipe_ambil' => self::TIPE_AMBIL_INDIVIDU,
                'total_jatah' => $pengajuan['jatah'],
                'jumlah' => $jumlah,
                'sisa_ambil' => $sisa === null ? null : $sisa - $jumlah,
                'kelas' => $mahasiswa->kelas,
                'sub_praktikum' => $data['sub_praktikum'] ?: $pengajuan['sub_praktikum'],
                'status' => self::STATUS_MENUNGGU,
                'catatan' => $data['keperluan'],
            ]);
        });
    }

    // ----------------------------------------------------------------- Riwayat

    /** @return Collection<int, array<string, mixed>> */
    public function ambilRiwayat(Mahasiswa $mahasiswa, string $status = ''): Collection
    {
        $query = PermintaanMhs::query()
            ->with(['pengajuanDosen', 'formPengambilan.barangs'])
            ->where('nim', $mahasiswa->nim)
            ->orderByDesc('tanggal_permintaan')
            ->orderByDesc('id_permintaan');

        if ($status !== '' && array_key_exists($status, self::OPSI_STATUS)) {
            $query->where('status', $status);
        }

        $permintaan = $query->get();

        $kodeMatkul = $permintaan->pluck('pengajuanDosen.kode_matkul')->filter()->unique();
        $matkul = MasterMatkul::whereIn('kode', $kodeMatkul)->get()->keyBy('kode');
        $bahanPengajuan = $this->ambilBahanPengajuan($permintaan->pluck('id_pengajuan_dosen')->unique()->all());

        return $permintaan->map(function (PermintaanMhs $p) use ($matkul, $bahanPengajuan) {
            $form = $p->formPengambilan;
            $kode = $p->pengajuanDosen?->kode_matkul;

            // Bahan yang benar-benar diserahkan (jika sudah ada form), selain itu bahan rencana pengajuan.
            $item = $form && $form->barangs->isNotEmpty()
                ? $form->barangs->map(fn ($b) => $b->nama.' — '.$b->pivot->jumlah_diambil.' '.$b->satuan)
                : ($bahanPengajuan[$p->id_pengajuan_dosen] ?? collect())->map(fn ($b) => $b['nama'].' ('.$b['satuan'].')');

            $catatanTeknisi = $form?->catatan
                ?: ($p->status === self::STATUS_DITOLAK ? $p->catatan : null);

            return [
                'id_permintaan' => $p->id_permintaan,
                'tanggal' => $p->tanggal_permintaan,
                'nama_matkul' => $kode ? ($matkul[$kode]->nama ?? $kode) : '-',
                'kelas' => $p->kelas,
                'sub_praktikum' => $p->sub_praktikum,
                'jumlah' => $this->rapikanAngka((float) $p->jumlah),
                'status' => $p->status,
                'label_status' => self::OPSI_STATUS[$p->status] ?? ucfirst((string) $p->status),
                'kelas_chip' => $this->kelasChipStatus((string) $p->status),
                'item' => $item->values(),
                'keperluan' => $p->status === self::STATUS_DITOLAK ? null : $p->catatan,
                'catatan_teknisi' => $catatanTeknisi,
                'bisa_dibatalkan' => $p->status === self::STATUS_MENUNGGU,
            ];
        });
    }

    public function batalkanPermintaan(Mahasiswa $mahasiswa, string $idPermintaan): PermintaanMhs
    {
        return DB::transaction(function () use ($mahasiswa, $idPermintaan) {
            $permintaan = PermintaanMhs::where('nim', $mahasiswa->nim)
                ->where('id_permintaan', $idPermintaan)
                ->lockForUpdate()
                ->first();

            if (! $permintaan) {
                throw new DomainException('Permintaan tidak ditemukan.');
            }

            if ($permintaan->status !== self::STATUS_MENUNGGU) {
                throw new DomainException('Hanya permintaan berstatus menunggu yang dapat dibatalkan.');
            }

            $permintaan->update(['status' => self::STATUS_DIBATALKAN]);

            return $permintaan;
        });
    }

    // ----------------------------------------------------------------- Helper

    /** @return array{0: string, 1: string} [label, kelas chip] */
    private function statusKetersediaan(int $stok, int $minimum): array
    {
        if ($stok <= 0) {
            return ['Habis', 'bad'];
        }

        return $stok < $minimum ? ['Menipis', 'warn'] : ['Tersedia', 'ok'];
    }

    private function kelasChipStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_MENUNGGU => 'warn',
            self::STATUS_DISETUJUI, self::STATUS_SELESAI => 'ok',
            self::STATUS_DITOLAK => 'bad',
            default => '',
        };
    }

    /**
     * @param  array<int, string>  $idPengajuan
     * @return array<string, Collection<int, array<string, string>>>
     */
    private function ambilBahanPengajuan(array $idPengajuan): array
    {
        if ($idPengajuan === []) {
            return [];
        }

        return DB::table('detail_pengajuan_dosen as d')
            ->join('barang as b', 'b.kode_barang', '=', 'd.kode_barang')
            ->whereIn('d.id_pengajuan_dosen', $idPengajuan)
            ->orderBy('b.nama')
            ->get(['d.id_pengajuan_dosen', 'b.kode_barang', 'b.nama', 'b.satuan'])
            ->groupBy('id_pengajuan_dosen')
            ->map(fn ($baris) => $baris->map(fn ($r) => [
                'kode_barang' => $r->kode_barang,
                'nama' => $r->nama,
                'satuan' => $r->satuan,
            ]))
            ->all();
    }

    /**
     * @param  array<int, string>  $idPengajuan
     * @return array<string, float>  total jumlah yang masih memakai jatah per pengajuan
     */
    private function hitungJatahTerpakai(string $nim, array $idPengajuan): array
    {
        if ($idPengajuan === []) {
            return [];
        }

        return PermintaanMhs::query()
            ->where('nim', $nim)
            ->whereIn('id_pengajuan_dosen', $idPengajuan)
            ->whereNotIn('status', self::STATUS_LEPAS_JATAH)
            ->selectRaw('id_pengajuan_dosen, SUM(jumlah) as total')
            ->groupBy('id_pengajuan_dosen')
            ->pluck('total', 'id_pengajuan_dosen')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /** Format: PMH + tanggal + urutan 3 digit, mis. PMH20261218001. */
    private function buatIdPermintaan(): string
    {
        $prefix = 'PMH'.now()->format('Ymd');

        $terakhir = PermintaanMhs::where('id_permintaan', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id_permintaan')
            ->value('id_permintaan');

        $urutan = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $prefix.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }

    private function rapikanAngka(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 2, '.', ''), '0'), '.');
    }
}