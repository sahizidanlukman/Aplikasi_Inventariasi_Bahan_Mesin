<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\Lemari;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\Rak;
use App\Models\StockOpname;
use App\Support\UiHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananInventarisPlp
{
    /**
     * Mengambil data ringkasan untuk halaman Dashboard PLP.
     *
     * @return array{
     *     ringkasan: array<string, int>,
     *     daftar_stok_kritis: Collection<int, array<string, mixed>>,
     *     ringkasan_kategori: Collection<int, array<string, mixed>>,
     *     ringkasan_area: Collection<int, array<string, mixed>>,
     *     alur_kerja_plp: array<int, array{nomor: int, label: string, selesai: bool, keterangan: string}>
     * }
     */
    public function ambilRingkasanDashboard(): array
    {
        $semuaBarang = Barang::with('kategori')
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok < minimum THEN 1 ELSE 2 END')
            ->orderBy('nama')
            ->get();

        $petaLokasiBarang = $this->ambilPetaLokasiBarang();

        $totalJenisBarang = $semuaBarang->count();
        $barangHabis = $semuaBarang->filter(fn (Barang $barang): bool => (int) $barang->stok <= 0);
        $barangMenipis = $semuaBarang->filter(fn (Barang $barang): bool => $barang->isLowStock());
        $totalStokAman = $totalJenisBarang - $barangMenipis->count();

        $pengajuanDosenMenunggu = PengajuanDosen::where('status', 'menunggu')->count();
        $pengajuanPlpMenunggu = PengajuanPlp::where('status', 'menunggu')->count();
        $pembelianSiap = PengajuanPlp::where('status', 'disetujui')->where('pesan', '>', 0)->count();
        $opnameMenungguCek = StockOpname::where('status', 'menunggu_cek_plp')->count();

        $daftarStokKritis = $barangMenipis
            ->take(8)
            ->values()
            ->map(function (Barang $barang) use ($petaLokasiBarang): array {
                return $this->formatDataBarang($barang, $petaLokasiBarang->get($barang->kode_barang, collect()));
            });

        $ringkasanKategori = KategoriBarang::with('barangs')
            ->orderBy('nama_kategori')
            ->get()
            ->map(function (KategoriBarang $kategori): array {
                $daftarBarangKategori = $kategori->barangs;
                $jumlahMenipis = $daftarBarangKategori->filter(
                    fn (Barang $barang): bool => $barang->isLowStock()
                )->count();

                return [
                    'kode_kategori' => $kategori->kode_kategori,
                    'nama_kategori' => $kategori->nama_kategori,
                    'total_jenis' => $daftarBarangKategori->count(),
                    'total_menipis' => $jumlahMenipis,
                ];
            });

        $ringkasanArea = $this->ambilRingkasanAreaSingkat();

        $alurKerjaPlp = [
            [
                'nomor' => 1,
                'label' => 'Pantau Stok & Peringatan',
                'selesai' => $barangMenipis->isEmpty(),
                'keterangan' => $barangMenipis->count().' bahan di bawah minimum',
            ],
            [
                'nomor' => 2,
                'label' => 'Tinjau Pengajuan Dosen',
                'selesai' => $pengajuanDosenMenunggu === 0,
                'keterangan' => $pengajuanDosenMenunggu.' pengajuan menunggu',
            ],
            [
                'nomor' => 3,
                'label' => 'Pengadaan 2 Semester',
                'selesai' => $pengajuanPlpMenunggu === 0 && $pembelianSiap === 0,
                'keterangan' => $pengajuanPlpMenunggu.' menunggu Kalab, '.$pembelianSiap.' siap beli',
            ],
            [
                'nomor' => 4,
                'label' => 'Verifikasi Opname & Lokasi',
                'selesai' => $opnameMenungguCek === 0,
                'keterangan' => $opnameMenungguCek.' opname menunggu cek',
            ],
        ];

        return [
            'ringkasan' => [
                'total_jenis_barang' => $totalJenisBarang,
                'total_stok_menipis' => $barangMenipis->count(),
                'total_stok_habis' => $barangHabis->count(),
                'total_stok_aman' => $totalStokAman,
                'pengajuan_dosen_menunggu' => $pengajuanDosenMenunggu,
                'pengajuan_plp_menunggu' => $pengajuanPlpMenunggu,
                'pembelian_siap' => $pembelianSiap,
                'opname_menunggu_cek' => $opnameMenungguCek,
                'total_area' => Area::count(),
                'total_lemari' => Lemari::count(),
                'total_rak' => Rak::count(),
            ],
            'daftar_stok_kritis' => $daftarStokKritis,
            'ringkasan_kategori' => $ringkasanKategori,
            'ringkasan_area' => $ringkasanArea,
            'alur_kerja_plp' => $alurKerjaPlp,
        ];
    }

    /**
     * Mengambil daftar barang terfilter beserta lokasi rak dan status stoknya.
     *
     * @param  array{cari?: string, kategori?: string, status_stok?: string, lab?: string}  $filter
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilDaftarBarang(array $filter = []): Collection
    {
        $kataKunci = trim((string) ($filter['cari'] ?? ''));
        $kodeKategori = trim((string) ($filter['kategori'] ?? ''));
        $statusStok = trim((string) ($filter['status_stok'] ?? ''));
        $namaLab = trim((string) ($filter['lab'] ?? ''));

        $kueri = Barang::with('kategori')->orderBy('nama');

        if ($kataKunci !== '') {
            $pola = '%'.mb_strtolower($kataKunci).'%';
            $kueri->where(function ($subKueri) use ($pola): void {
                $subKueri->whereRaw('LOWER(kode_barang) LIKE ?', [$pola])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$pola])
                    ->orWhereRaw('LOWER(ukuran) LIKE ?', [$pola])
                    ->orWhereRaw('LOWER(COALESCE(spesifikasi, \'\')) LIKE ?', [$pola]);
            });
        }

        if ($kodeKategori !== '') {
            $kueri->where('kode_kategori', $kodeKategori);
        }

        if ($namaLab !== '') {
            $kueri->where('lab', $namaLab);
        }

        if ($statusStok === 'habis') {
            $kueri->where('stok', '<=', 0);
        } elseif ($statusStok === 'menipis') {
            $kueri->where('stok', '>', 0)->whereColumn('stok', '<', 'minimum');
        } elseif ($statusStok === 'perhatian') {
            $kueri->whereColumn('stok', '<', 'minimum');
        } elseif ($statusStok === 'aman') {
            $kueri->whereColumn('stok', '>=', 'minimum');
        }

        $daftarBarang = $kueri->get();
        $petaLokasiBarang = $this->ambilPetaLokasiBarang();

        return $daftarBarang->map(function (Barang $barang) use ($petaLokasiBarang): array {
            return $this->formatDataBarang($barang, $petaLokasiBarang->get($barang->kode_barang, collect()));
        })->values();
    }

    /**
     * Mengambil statistik ringkas stok seluruh barang (tanpa filter) untuk KPI halaman stok.
     *
     * @return array{total: int, aman: int, menipis: int, habis: int}
     */
    public function ambilStatistikStok(): array
    {
        $semuaBarang = Barang::select(['kode_barang', 'stok', 'minimum'])->get();

        $habis = $semuaBarang->filter(fn (Barang $barang): bool => (int) $barang->stok <= 0)->count();
        $menipis = $semuaBarang->filter(
            fn (Barang $barang): bool => (int) $barang->stok > 0 && $barang->isLowStock()
        )->count();
        $aman = $semuaBarang->count() - $habis - $menipis;

        return [
            'total' => $semuaBarang->count(),
            'aman' => $aman,
            'menipis' => $menipis,
            'habis' => $habis,
        ];
    }

    /**
     * Mengambil seluruh kategori barang terurut berdasarkan nama.
     *
     * @return Collection<int, KategoriBarang>
     */
    public function ambilDaftarKategori(): Collection
    {
        return KategoriBarang::orderBy('nama_kategori')->get();
    }

    /**
     * Mengambil daftar nama laboratorium yang tersedia di master barang.
     *
     * @return Collection<int, string>
     */
    public function ambilDaftarLab(): Collection
    {
        $daftarLab = Barang::query()
            ->select('lab')
            ->distinct()
            ->orderBy('lab')
            ->pluck('lab')
            ->filter(fn (?string $lab): bool => $lab !== null && $lab !== '');

        if (! $daftarLab->contains(UiHelper::DEFAULT_LAB)) {
            $daftarLab->prepend(UiHelper::DEFAULT_LAB);
        }

        return $daftarLab->values();
    }

    /**
     * Menyimpan bahan laboratorium baru ke tabel barang.
     *
     * @param  array<string, mixed>  $dataTervalidasi
     */
    public function simpanBarangBaru(array $dataTervalidasi): Barang
    {
        return Barang::create([
            'kode_barang' => strtoupper(trim((string) $dataTervalidasi['kode_barang'])),
            'kode_kategori' => $dataTervalidasi['kode_kategori'],
            'nama' => trim((string) $dataTervalidasi['nama']),
            'ukuran' => trim((string) $dataTervalidasi['ukuran']),
            'spesifikasi' => isset($dataTervalidasi['spesifikasi']) && trim((string) $dataTervalidasi['spesifikasi']) !== ''
                ? trim((string) $dataTervalidasi['spesifikasi'])
                : null,
            'satuan' => trim((string) $dataTervalidasi['satuan']),
            'ukuran_pcs' => $dataTervalidasi['ukuran_pcs'] ?? null,
            'minimum' => (int) $dataTervalidasi['minimum'],
            'stok' => (int) $dataTervalidasi['stok'],
            'lab' => trim((string) ($dataTervalidasi['lab'] ?? UiHelper::DEFAULT_LAB)),
            'foto' => null,
        ]);
    }

    /**
     * Memperbarui data barang yang sudah ada (kode_barang tetap untuk menjaga integritas FK).
     *
     * @param  array<string, mixed>  $dataTervalidasi
     */
    public function perbaruiDataBarang(Barang $barang, array $dataTervalidasi): Barang
    {
        $barang->update([
            'kode_kategori' => $dataTervalidasi['kode_kategori'],
            'nama' => trim((string) $dataTervalidasi['nama']),
            'ukuran' => trim((string) $dataTervalidasi['ukuran']),
            'spesifikasi' => isset($dataTervalidasi['spesifikasi']) && trim((string) $dataTervalidasi['spesifikasi']) !== ''
                ? trim((string) $dataTervalidasi['spesifikasi'])
                : null,
            'satuan' => trim((string) $dataTervalidasi['satuan']),
            'ukuran_pcs' => array_key_exists('ukuran_pcs', $dataTervalidasi) ? $dataTervalidasi['ukuran_pcs'] : $barang->ukuran_pcs,
            'minimum' => (int) $dataTervalidasi['minimum'],
            'stok' => (int) $dataTervalidasi['stok'],
            'lab' => trim((string) ($dataTervalidasi['lab'] ?? UiHelper::DEFAULT_LAB)),
        ]);

        return $barang->fresh('kategori') ?? $barang;
    }

    /**
     * Menghapus barang hanya jika belum memiliki catatan penempatan atau transaksi terkait.
     *
     * @return array{berhasil: bool, pesan: string}
     */
    public function hapusBarangJikaAman(Barang $barang): array
    {
        $referensiAktif = $this->cekReferensiBarang($barang->kode_barang);

        if ($referensiAktif !== []) {
            $daftarSumber = implode(', ', $referensiAktif);

            return [
                'berhasil' => false,
                'pesan' => "Barang {$barang->kode_barang} ({$barang->nama}) tidak dapat dihapus karena masih tercatat pada: {$daftarSumber}.",
            ];
        }

        $namaBarang = $barang->nama;
        $kodeBarang = $barang->kode_barang;
        $barang->delete();

        return [
            'berhasil' => true,
            'pesan' => "Barang {$kodeBarang} ({$namaBarang}) berhasil dihapus dari daftar stok.",
        ];
    }

    /**
     * Mengambil data untuk halaman Peringatan Stok Minimum (stok < minimum).
     *
     * @param  array{cari?: string, kategori?: string, tingkat?: string}  $filter
     * @return array{
     *     daftar_peringatan: Collection<int, array<string, mixed>>,
     *     statistik: array{total_peringatan: int, stok_habis: int, stok_menipis: int, total_kekurangan: int}
     * }
     */
    public function ambilDaftarPeringatanStok(array $filter = []): array
    {
        $semuaPeringatan = Barang::with('kategori')
            ->whereColumn('stok', '<', 'minimum')
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 ELSE 1 END')
            ->orderByRaw('(minimum - stok) DESC')
            ->orderBy('nama')
            ->get();

        $statistik = [
            'total_peringatan' => $semuaPeringatan->count(),
            'stok_habis' => $semuaPeringatan->filter(fn (Barang $barang): bool => (int) $barang->stok <= 0)->count(),
            'stok_menipis' => $semuaPeringatan->filter(fn (Barang $barang): bool => (int) $barang->stok > 0)->count(),
            'total_kekurangan' => $semuaPeringatan->sum(
                fn (Barang $barang): int => max(0, (int) $barang->minimum - (int) $barang->stok)
            ),
        ];

        $kataKunci = trim((string) ($filter['cari'] ?? ''));
        $kodeKategori = trim((string) ($filter['kategori'] ?? ''));
        $tingkat = trim((string) ($filter['tingkat'] ?? ''));

        $barangTerfilter = $semuaPeringatan->filter(function (Barang $barang) use ($kataKunci, $kodeKategori, $tingkat): bool {
            if ($kodeKategori !== '' && $barang->kode_kategori !== $kodeKategori) {
                return false;
            }

            if ($tingkat === 'habis' && (int) $barang->stok > 0) {
                return false;
            }

            if ($tingkat === 'menipis' && (int) $barang->stok <= 0) {
                return false;
            }

            if ($kataKunci !== '') {
                $kunci = mb_strtolower($kataKunci);
                $cocok = str_contains(mb_strtolower($barang->kode_barang), $kunci)
                    || str_contains(mb_strtolower($barang->nama), $kunci)
                    || str_contains(mb_strtolower($barang->ukuran), $kunci);

                if (! $cocok) {
                    return false;
                }
            }

            return true;
        })->values();

        $petaLokasiBarang = $this->ambilPetaLokasiBarang();
        $petaPengadaanAktif = $this->ambilPetaPengadaanAktifPerBarang();

        $daftarPeringatan = $barangTerfilter->map(function (Barang $barang) use ($petaLokasiBarang, $petaPengadaanAktif): array {
            $dataBarang = $this->formatDataBarang($barang, $petaLokasiBarang->get($barang->kode_barang, collect()));
            $dataBarang['pengadaan_aktif'] = $petaPengadaanAktif->get($barang->kode_barang);

            return $dataBarang;
        });

        return [
            'daftar_peringatan' => $daftarPeringatan,
            'statistik' => $statistik,
        ];
    }

    /**
     * Memperbarui batas minimum stok sebuah barang.
     */
    public function perbaruiBatasMinimum(Barang $barang, int $minimumBaru): void
    {
        $barang->update([
            'minimum' => $minimumBaru,
        ]);
    }

    public function tambahArea(string $idArea, string $namaArea): void
    {
        $kode = strtoupper(trim($idArea));

        if (DB::table('area')->where('id_area', $kode)->exists()) {
            throw new \DomainException("Kode Area {$kode} sudah terdaftar.");
        }

        DB::table('area')->insert([
            'id_area' => $kode,
            'nama_area' => trim($namaArea),
        ]);
    }

    public function tambahLemari(string $idArea, string $nomorLemari, string $namaLemari): void
    {
        $nomor = strtoupper(trim($nomorLemari));

        if (DB::table('lemari')->where('id_area', $idArea)->where('nomor_lemari', $nomor)->exists()) {
            throw new \DomainException("Kode Lemari {$nomor} sudah terdaftar di area {$idArea}.");
        }

        DB::table('lemari')->insert([
            'id_area' => $idArea,
            'nomor_lemari' => $nomor,
            'nama_lemari' => trim($namaLemari),
        ]);
    }

    public function tambahRak(
        string $idArea,
        string $nomorLemari,
        string $nomorRak,
        ?string $namaRak = null,
        string $statusKapasitas = 'kosong',
        ?string $keterangan = null
    ): void {
        $nomor = strtoupper(trim($nomorRak));

        if (DB::table('rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemari)->where('nomor_rak', $nomor)->exists()) {
            throw new \DomainException("Kode Rak {$nomor} sudah terdaftar di lemari {$nomorLemari}.");
        }

        DB::table('rak')->insert([
            'id_area' => $idArea,
            'nomor_lemari' => $nomorLemari,
            'nomor_rak' => $nomor,
            'nama_rak' => $namaRak !== null && trim($namaRak) !== '' ? trim($namaRak) : null,
            'kapasitas' => 0,
            'status_kapasitas' => $statusKapasitas,
            'keterangan' => $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);
    }

    public function perbaruiNamaArea(string $idAreaLama, string $namaArea, ?string $idAreaBaru = null): void
    {
        $idBaru = strtoupper(trim((string) ($idAreaBaru ?: $idAreaLama)));
        $nama = trim($namaArea);

        DB::transaction(function () use ($idAreaLama, $idBaru, $nama): void {
            if ($idBaru === $idAreaLama) {
                DB::table('area')->where('id_area', $idAreaLama)->update(['nama_area' => $nama]);

                return;
            }

            if (DB::table('area')->where('id_area', $idBaru)->exists()) {
                throw new \DomainException("Kode Area {$idBaru} sudah digunakan.");
            }

            DB::table('area')->insert(['id_area' => $idBaru, 'nama_area' => $nama]);

            foreach (DB::table('lemari')->where('id_area', $idAreaLama)->get() as $l) {
                DB::table('lemari')->insert([
                    'id_area' => $idBaru,
                    'nomor_lemari' => $l->nomor_lemari,
                    'nama_lemari' => $l->nama_lemari,
                ]);
            }

            foreach (DB::table('rak')->where('id_area', $idAreaLama)->get() as $r) {
                DB::table('rak')->insert([
                    'id_area' => $idBaru,
                    'nomor_lemari' => $r->nomor_lemari,
                    'nomor_rak' => $r->nomor_rak,
                    'nama_rak' => $r->nama_rak ?? null,
                    'kapasitas' => $r->kapasitas,
                    'status_kapasitas' => $r->status_kapasitas ?? null,
                    'keterangan' => $r->keterangan ?? null,
                ]);
            }

            foreach (DB::table('penempatan_rak')->where('id_area', $idAreaLama)->get() as $pr) {
                DB::table('penempatan_rak')->insert([
                    'id_area' => $idBaru,
                    'nomor_lemari' => $pr->nomor_lemari,
                    'nomor_rak' => $pr->nomor_rak,
                    'kode_barang' => $pr->kode_barang,
                    'jumlah_di_rak' => $pr->jumlah_di_rak,
                ]);
            }

            foreach (DB::table('penempatan_lemari')->where('id_area', $idAreaLama)->get() as $pl) {
                DB::table('penempatan_lemari')->insert([
                    'id_area' => $idBaru,
                    'nomor_lemari' => $pl->nomor_lemari,
                    'kode_barang' => $pl->kode_barang,
                    'jumlah_di_lemari' => $pl->jumlah_di_lemari,
                ]);
            }

            foreach (DB::table('penempatan_area')->where('id_area', $idAreaLama)->get() as $pa) {
                DB::table('penempatan_area')->insert([
                    'id_area' => $idBaru,
                    'kode_barang' => $pa->kode_barang,
                    'jumlah_di_area' => $pa->jumlah_di_area,
                ]);
            }

            DB::table('penempatan_rak')->where('id_area', $idAreaLama)->delete();
            DB::table('penempatan_lemari')->where('id_area', $idAreaLama)->delete();
            DB::table('penempatan_area')->where('id_area', $idAreaLama)->delete();
            DB::table('rak')->where('id_area', $idAreaLama)->delete();
            DB::table('lemari')->where('id_area', $idAreaLama)->delete();
            DB::table('area')->where('id_area', $idAreaLama)->delete();
        });
    }

    public function perbaruiNamaLemari(string $idArea, string $nomorLemariLama, string $namaLemari, ?string $nomorLemariBaru = null): void
    {
        $nomorBaru = strtoupper(trim((string) ($nomorLemariBaru ?: $nomorLemariLama)));
        $nama = trim($namaLemari);

        DB::transaction(function () use ($idArea, $nomorLemariLama, $nomorBaru, $nama): void {
            if ($nomorBaru === $nomorLemariLama) {
                DB::table('lemari')
                    ->where('id_area', $idArea)
                    ->where('nomor_lemari', $nomorLemariLama)
                    ->update(['nama_lemari' => $nama]);

                return;
            }

            if (DB::table('lemari')->where('id_area', $idArea)->where('nomor_lemari', $nomorBaru)->exists()) {
                throw new \DomainException("Kode Lemari {$nomorBaru} sudah digunakan di area {$idArea}.");
            }

            DB::table('lemari')->insert([
                'id_area' => $idArea,
                'nomor_lemari' => $nomorBaru,
                'nama_lemari' => $nama,
            ]);

            foreach (DB::table('rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->get() as $r) {
                DB::table('rak')->insert([
                    'id_area' => $idArea,
                    'nomor_lemari' => $nomorBaru,
                    'nomor_rak' => $r->nomor_rak,
                    'nama_rak' => $r->nama_rak ?? null,
                    'kapasitas' => $r->kapasitas,
                    'status_kapasitas' => $r->status_kapasitas ?? null,
                    'keterangan' => $r->keterangan ?? null,
                ]);
            }

            foreach (DB::table('penempatan_rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->get() as $pr) {
                DB::table('penempatan_rak')->insert([
                    'id_area' => $idArea,
                    'nomor_lemari' => $nomorBaru,
                    'nomor_rak' => $pr->nomor_rak,
                    'kode_barang' => $pr->kode_barang,
                    'jumlah_di_rak' => $pr->jumlah_di_rak,
                ]);
            }

            foreach (DB::table('penempatan_lemari')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->get() as $pl) {
                DB::table('penempatan_lemari')->insert([
                    'id_area' => $idArea,
                    'nomor_lemari' => $nomorBaru,
                    'kode_barang' => $pl->kode_barang,
                    'jumlah_di_lemari' => $pl->jumlah_di_lemari,
                ]);
            }

            DB::table('penempatan_rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->delete();
            DB::table('penempatan_lemari')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->delete();
            DB::table('rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->delete();
            DB::table('lemari')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemariLama)->delete();
        });
    }

    /**
     * Memperbarui nomor rak, nama rak, status kapasitas, dan keterangan rak.
     */
    public function perbaruiStatusKapasitasRak(
        string $idArea,
        string $nomorLemari,
        string $nomorRakLama,
        string $statusKapasitas,
        ?string $keterangan = null,
        ?string $namaRak = null,
        ?string $nomorRakBaru = null
    ): void {
        $nomorBaru = strtoupper(trim((string) ($nomorRakBaru ?: $nomorRakLama)));
        $nama = $namaRak !== null && trim($namaRak) !== '' ? trim($namaRak) : null;
        $ket = $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null;

        DB::transaction(function () use ($idArea, $nomorLemari, $nomorRakLama, $nomorBaru, $statusKapasitas, $nama, $ket): void {
            if ($nomorBaru === $nomorRakLama) {
                DB::table('rak')
                    ->where('id_area', $idArea)
                    ->where('nomor_lemari', $nomorLemari)
                    ->where('nomor_rak', $nomorRakLama)
                    ->update([
                        'nama_rak' => $nama,
                        'status_kapasitas' => $statusKapasitas,
                        'keterangan' => $ket,
                    ]);

                return;
            }

            if (DB::table('rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemari)->where('nomor_rak', $nomorBaru)->exists()) {
                throw new \DomainException("Kode Rak {$nomorBaru} sudah digunakan di lemari {$nomorLemari}.");
            }

            $rakLama = DB::table('rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRakLama)
                ->first();

            DB::table('rak')->insert([
                'id_area' => $idArea,
                'nomor_lemari' => $nomorLemari,
                'nomor_rak' => $nomorBaru,
                'nama_rak' => $nama,
                'kapasitas' => $rakLama->kapasitas ?? 0,
                'status_kapasitas' => $statusKapasitas,
                'keterangan' => $ket,
            ]);

            foreach (DB::table('penempatan_rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemari)->where('nomor_rak', $nomorRakLama)->get() as $pr) {
                DB::table('penempatan_rak')->insert([
                    'id_area' => $idArea,
                    'nomor_lemari' => $nomorLemari,
                    'nomor_rak' => $nomorBaru,
                    'kode_barang' => $pr->kode_barang,
                    'jumlah_di_rak' => $pr->jumlah_di_rak,
                ]);
            }

            DB::table('penempatan_rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemari)->where('nomor_rak', $nomorRakLama)->delete();
            DB::table('rak')->where('id_area', $idArea)->where('nomor_lemari', $nomorLemari)->where('nomor_rak', $nomorRakLama)->delete();
        });
    }

    /**
     * Mengambil hierarki lengkap Area -> Lemari -> Rak beserta data penempatan
     * dari tabel penempatan_area, penempatan_lemari, dan penempatan_rak.
     *
     * @param  array{area?: string, lemari?: string, cari?: string}  $filter
     * @return array<string, mixed>
     */
    public function ambilHierarkiLokasiDanPenempatan(array $filter = []): array
    {
        $filterArea = trim((string) ($filter['area'] ?? ''));
        $filterLemari = trim((string) ($filter['lemari'] ?? ''));
        $kataKunci = trim((string) ($filter['cari'] ?? ''));
        $kataKunciKecil = mb_strtolower($kataKunci);

        $semuaArea = Area::orderBy('id_area')->get();
        $semuaLemari = Lemari::orderBy('id_area')->orderBy('nomor_lemari')->get();
        $semuaRak = Rak::orderBy('id_area')->orderBy('nomor_lemari')->orderBy('nomor_rak')->get();

        $penempatanRak = $this->ambilPenempatanRakDenganBarang();
        $penempatanLemari = $this->ambilPenempatanLemariDenganBarang();
        $penempatanArea = $this->ambilPenempatanAreaDenganBarang();

        $rakPerLemari = $semuaRak->groupBy(fn (Rak $rak): string => $rak->id_area.'|'.$rak->nomor_lemari);
        $lemariPerArea = $semuaLemari->groupBy('id_area');

        $penempatanPerRak = $penempatanRak->groupBy(
            fn (object $item): string => $item->id_area.'|'.$item->nomor_lemari.'|'.$item->nomor_rak
        );
        $penempatanPerLemari = $penempatanLemari->groupBy(
            fn (object $item): string => $item->id_area.'|'.$item->nomor_lemari
        );
        $penempatanPerArea = $penempatanArea->groupBy('id_area');

        $hierarkiArea = $semuaArea
            ->filter(fn (Area $area): bool => $filterArea === '' || $area->id_area === $filterArea)
            ->map(function (Area $area) use (
                $lemariPerArea,
                $rakPerLemari,
                $penempatanPerRak,
                $penempatanPerLemari,
                $penempatanPerArea,
                $filterLemari,
                $kataKunciKecil
            ): ?array {
                $daftarLemari = $lemariPerArea->get($area->id_area, collect())
                    ->filter(fn (Lemari $lemari): bool => $filterLemari === '' || $lemari->nomor_lemari === $filterLemari)
                    ->map(function (Lemari $lemari) use (
                        $area,
                        $rakPerLemari,
                        $penempatanPerRak,
                        $penempatanPerLemari,
                        $kataKunciKecil
                    ): ?array {
                        $kunciLemari = $lemari->id_area.'|'.$lemari->nomor_lemari;

                        $daftarRak = $rakPerLemari->get($kunciLemari, collect())
                            ->map(function (Rak $rak) use ($area, $lemari, $penempatanPerRak, $kataKunciKecil): ?array {
                                $kunciRak = $rak->id_area.'|'.$rak->nomor_lemari.'|'.$rak->nomor_rak;
                                $isiRak = $penempatanPerRak->get($kunciRak, collect());

                                if ($kataKunciKecil !== '') {
                                    $cocokLokasi = str_contains(mb_strtolower($area->nama_area), $kataKunciKecil)
                                        || str_contains(mb_strtolower($area->id_area), $kataKunciKecil)
                                        || str_contains(mb_strtolower($lemari->nama_lemari), $kataKunciKecil)
                                        || str_contains(mb_strtolower($lemari->nomor_lemari), $kataKunciKecil)
                                        || str_contains(mb_strtolower($rak->nomor_rak), $kataKunciKecil);

                                    $isiCocok = $isiRak->filter(function (object $item) use ($kataKunciKecil): bool {
                                        return str_contains(mb_strtolower($item->kode_barang), $kataKunciKecil)
                                            || str_contains(mb_strtolower($item->nama_barang), $kataKunciKecil);
                                    });

                                    if (! $cocokLokasi && $isiCocok->isEmpty()) {
                                        return null;
                                    }

                                    if (! $cocokLokasi) {
                                        $isiRak = $isiCocok->values();
                                    }
                                }

                                $totalTerisi = (int) $isiRak->sum('jumlah_di_rak');
                                $statusKapasitas = $rak->status_kapasitas ?: ($totalTerisi > 0 ? 'terisi' : 'kosong');
                                [$labelKapasitas, $chipKapasitas, $persenVisual] = match ($statusKapasitas) {
                                    'kosong' => ['Kosong', 'ok', 0],
                                    'hampir_penuh' => ['Hampir Penuh', 'warn', 85],
                                    'penuh' => ['Penuh', 'bad', 100],
                                    default => ['Terisi', 'ok', 50],
                                };

                                return [
                                    'id_area' => $rak->id_area,
                                    'nomor_lemari' => $rak->nomor_lemari,
                                    'nomor_rak' => $rak->nomor_rak,
                                    'nama_rak' => $rak->nama_rak,
                                    'kapasitas' => max(0, (int) $rak->kapasitas),
                                    'total_terisi' => $totalTerisi,
                                    'status_kapasitas' => $statusKapasitas,
                                    'label_kapasitas' => $labelKapasitas,
                                    'chip_kapasitas' => $chipKapasitas,
                                    'keterangan' => $rak->keterangan,
                                    'persen_okupansi' => $persenVisual,
                                    'daftar_barang' => $isiRak->values(),
                                ];
                            })
                            ->filter()
                            ->values();

                        if ($kataKunciKecil !== '' && $daftarRak->isEmpty()) {
                            return null;
                        }

                        $rekapPenempatanLemari = $penempatanPerLemari->get($kunciLemari, collect());
                        $totalUnitDariRak = (int) $daftarRak->sum('total_terisi');

                        return [
                            'id_area' => $lemari->id_area,
                            'nomor_lemari' => $lemari->nomor_lemari,
                            'nama_lemari' => $lemari->nama_lemari,
                            'jumlah_rak' => $daftarRak->count(),
                            'total_kapasitas' => (int) $daftarRak->sum('kapasitas'),
                            'total_unit_rak' => $totalUnitDariRak,
                            'penempatan_lemari' => $rekapPenempatanLemari,
                            'daftar_rak' => $daftarRak,
                        ];
                    })
                    ->filter()
                    ->values();

                if (($filterLemari !== '' || $kataKunciKecil !== '') && $daftarLemari->isEmpty()) {
                    return null;
                }

                $rekapPenempatanArea = $penempatanPerArea->get($area->id_area, collect());

                return [
                    'id_area' => $area->id_area,
                    'nama_area' => $area->nama_area,
                    'jumlah_lemari' => $daftarLemari->count(),
                    'jumlah_rak' => (int) $daftarLemari->sum('jumlah_rak'),
                    'total_unit_rak' => (int) $daftarLemari->sum('total_unit_rak'),
                    'penempatan_area' => $rekapPenempatanArea,
                    'daftar_lemari' => $daftarLemari,
                ];
            })
            ->filter()
            ->values();

        $totalKapasitasSemuaRak = (int) $semuaRak->sum('kapasitas');
        $totalTerisiSemuaRak = (int) $penempatanRak->sum('jumlah_di_rak');
        $okupansiRataRata = $totalKapasitasSemuaRak > 0
            ? min(100, (int) round(($totalTerisiSemuaRak / $totalKapasitasSemuaRak) * 100))
            : 0;

        $barangBelumDitempatkan = $this->ambilBarangBelumSelarasPenempatan($penempatanRak);

        return [
            'hierarki_area' => $hierarkiArea,
            'daftar_area_opsi' => $semuaArea,
            'daftar_lemari_opsi' => $semuaLemari,
            'penempatan_area_semua' => $penempatanArea,
            'penempatan_lemari_semua' => $penempatanLemari,
            'barang_belum_selaras' => $barangBelumDitempatkan,
            'statistik' => [
                'total_area' => $semuaArea->count(),
                'total_lemari' => $semuaLemari->count(),
                'total_rak' => $semuaRak->count(),
                'total_unit_tertempat' => $totalTerisiSemuaRak,
                'okupansi_rata_rata' => $okupansiRataRata,
            ],
        ];
    }

    /**
     * Memformat satu model Barang menjadi array siap-tampil untuk view.
     *
     * @param  Collection<int, object>  $daftarLokasi
     * @return array<string, mixed>
     */
    private function formatDataBarang(Barang $barang, Collection $daftarLokasi): array
    {
        $stok = (int) $barang->stok;
        $minimum = (int) $barang->minimum;
        $kekurangan = max(0, $minimum - $stok);

        if ($stok <= 0) {
            $labelStatus = 'Stok Habis';
            $kelasChip = 'bad';
        } elseif ($stok < $minimum) {
            $labelStatus = 'Stok Menipis';
            $kelasChip = 'warn';
        } else {
            $labelStatus = 'Stok Aman';
            $kelasChip = 'ok';
        }

        $persenTerhadapMinimum = $minimum > 0
            ? min(100, (int) round(($stok / $minimum) * 100))
            : 100;

        return [
            'kode_barang' => $barang->kode_barang,
            'kode_kategori' => $barang->kode_kategori,
            'nama_kategori' => $barang->kategori?->nama_kategori ?? '-',
            'nama' => $barang->nama,
            'ukuran' => $barang->ukuran,
            'spesifikasi' => $barang->spesifikasi,
            'satuan' => $barang->satuan,
            'ukuran_pcs' => $barang->ukuran_pcs,
            'minimum' => $minimum,
            'stok' => $stok,
            'kekurangan' => $kekurangan,
            'persen_minimum' => $persenTerhadapMinimum,
            'lab' => $barang->lab,
            'label_status' => $labelStatus,
            'kelas_chip' => $kelasChip,
            'lokasi_rak' => $daftarLokasi,
        ];
    }

    /**
     * Mengambil peta penempatan rak per kode_barang dalam satu kueri agar bebas N+1.
     *
     * @return Collection<string, Collection<int, object>>
     */
    private function ambilPetaLokasiBarang(): Collection
    {
        return DB::table('penempatan_rak as pr')
            ->join('area as a', 'a.id_area', '=', 'pr.id_area')
            ->join('lemari as l', function ($join): void {
                $join->on('l.id_area', '=', 'pr.id_area')
                    ->on('l.nomor_lemari', '=', 'pr.nomor_lemari');
            })
            ->select([
                'pr.kode_barang',
                'pr.id_area',
                'a.nama_area',
                'pr.nomor_lemari',
                'l.nama_lemari',
                'pr.nomor_rak',
                'pr.jumlah_di_rak',
            ])
            ->orderBy('pr.id_area')
            ->orderBy('pr.nomor_lemari')
            ->orderBy('pr.nomor_rak')
            ->get()
            ->groupBy('kode_barang');
    }

    /**
     * Mengambil ringkasan area beserta jumlah lemari, rak, dan unit penempatan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function ambilRingkasanAreaSingkat(): Collection
    {
        $jumlahLemariPerArea = Lemari::query()
            ->selectRaw('id_area, COUNT(*) as total_lemari')
            ->groupBy('id_area')
            ->pluck('total_lemari', 'id_area');

        $jumlahRakPerArea = Rak::query()
            ->selectRaw('id_area, COUNT(*) as total_rak, COALESCE(SUM(kapasitas), 0) as total_kapasitas')
            ->groupBy('id_area')
            ->get()
            ->keyBy('id_area');

        $unitRakPerArea = DB::table('penempatan_rak')
            ->selectRaw('id_area, COALESCE(SUM(jumlah_di_rak), 0) as total_unit')
            ->groupBy('id_area')
            ->pluck('total_unit', 'id_area');

        $unitTabelArea = DB::table('penempatan_area')
            ->selectRaw('id_area, COALESCE(SUM(jumlah_di_area), 0) as total_unit')
            ->groupBy('id_area')
            ->pluck('total_unit', 'id_area');

        return Area::orderBy('id_area')->get()->map(function (Area $area) use (
            $jumlahLemariPerArea,
            $jumlahRakPerArea,
            $unitRakPerArea,
            $unitTabelArea
        ): array {
            $infoRak = $jumlahRakPerArea->get($area->id_area);
            $unitDariTabelArea = (int) ($unitTabelArea->get($area->id_area) ?? 0);
            $unitDariRak = (int) ($unitRakPerArea->get($area->id_area) ?? 0);

            return [
                'id_area' => $area->id_area,
                'nama_area' => $area->nama_area,
                'total_lemari' => (int) ($jumlahLemariPerArea->get($area->id_area) ?? 0),
                'total_rak' => (int) ($infoRak->total_rak ?? 0),
                'total_kapasitas' => (int) ($infoRak->total_kapasitas ?? 0),
                'total_unit' => $unitDariTabelArea > 0 ? $unitDariTabelArea : $unitDariRak,
            ];
        });
    }

    /**
     * Mengambil isi penempatan_rak beserta detail barang dan kategorinya.
     *
     * @return Collection<int, object>
     */
    private function ambilPenempatanRakDenganBarang(): Collection
    {
        return DB::table('penempatan_rak as pr')
            ->join('barang as b', 'b.kode_barang', '=', 'pr.kode_barang')
            ->leftJoin('kategori_barang as kb', 'kb.kode_kategori', '=', 'b.kode_kategori')
            ->select([
                'pr.id_area',
                'pr.nomor_lemari',
                'pr.nomor_rak',
                'pr.kode_barang',
                'pr.jumlah_di_rak',
                'b.nama as nama_barang',
                'b.ukuran',
                'b.satuan',
                'b.stok',
                'b.minimum',
                'kb.nama_kategori',
            ])
            ->orderBy('b.nama')
            ->get();
    }

    /**
     * Mengambil data penempatan_lemari beserta nama lemari, area, dan detail barang.
     *
     * @return Collection<int, object>
     */
    private function ambilPenempatanLemariDenganBarang(): Collection
    {
        return DB::table('penempatan_lemari as pl')
            ->join('lemari as l', function ($join): void {
                $join->on('l.id_area', '=', 'pl.id_area')
                    ->on('l.nomor_lemari', '=', 'pl.nomor_lemari');
            })
            ->join('area as a', 'a.id_area', '=', 'pl.id_area')
            ->join('barang as b', 'b.kode_barang', '=', 'pl.kode_barang')
            ->select([
                'pl.id_area',
                'a.nama_area',
                'pl.nomor_lemari',
                'l.nama_lemari',
                'pl.kode_barang',
                'pl.jumlah_di_lemari',
                'b.nama as nama_barang',
                'b.ukuran',
                'b.satuan',
            ])
            ->orderBy('pl.id_area')
            ->orderBy('pl.nomor_lemari')
            ->orderBy('b.nama')
            ->get();
    }

    /**
     * Mengambil data penempatan_area beserta nama area dan detail barang.
     *
     * @return Collection<int, object>
     */
    private function ambilPenempatanAreaDenganBarang(): Collection
    {
        return DB::table('penempatan_area as pa')
            ->join('area as a', 'a.id_area', '=', 'pa.id_area')
            ->join('barang as b', 'b.kode_barang', '=', 'pa.kode_barang')
            ->select([
                'pa.id_area',
                'a.nama_area',
                'pa.kode_barang',
                'pa.jumlah_di_area',
                'b.nama as nama_barang',
                'b.ukuran',
                'b.satuan',
            ])
            ->orderBy('pa.id_area')
            ->orderBy('b.nama')
            ->get();
    }

    /**
     * Mengidentifikasi barang yang stok sistemnya belum cocok atau belum tercatat di penempatan_rak.
     *
     * @param  Collection<int, object>  $penempatanRak
     * @return Collection<int, array<string, mixed>>
     */
    private function ambilBarangBelumSelarasPenempatan(Collection $penempatanRak): Collection
    {
        $totalDiRakPerBarang = $penempatanRak
            ->groupBy('kode_barang')
            ->map(fn (Collection $grup): int => (int) $grup->sum('jumlah_di_rak'));

        return Barang::orderBy('nama')
            ->get()
            ->map(function (Barang $barang) use ($totalDiRakPerBarang): ?array {
                $totalRak = (int) ($totalDiRakPerBarang->get($barang->kode_barang) ?? 0);
                $stokSistem = (int) $barang->stok;

                if ($totalRak === $stokSistem) {
                    return null;
                }

                return [
                    'kode_barang' => $barang->kode_barang,
                    'nama' => $barang->nama,
                    'satuan' => $barang->satuan,
                    'stok_sistem' => $stokSistem,
                    'total_di_rak' => $totalRak,
                    'selisih' => $stokSistem - $totalRak,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Mengambil status pengajuan pengadaan aktif di pengajuan_plp untuk setiap barang.
     *
     * @return Collection<string, object>
     */
    private function ambilPetaPengadaanAktifPerBarang(): Collection
    {
        return DB::table('detail_pengajuan_dosen as dpd')
            ->join('pengajuan_plp as pplp', 'pplp.id_pengajuan_plp', '=', 'dpd.id_pengajuan_plp')
            ->whereIn('pplp.status', ['menunggu', 'menunggu_kajur', 'disetujui', 'dipesan'])
            ->select([
                'dpd.kode_barang',
                'pplp.id_pengajuan_plp',
                'pplp.status',
                'pplp.pesan',
                'pplp.tanggal_pengajuan',
            ])
            ->orderByDesc('pplp.tanggal_pengajuan')
            ->get()
            ->unique('kode_barang')
            ->keyBy('kode_barang');
    }

    /**
     * Mengecek tabel anak yang masih mereferensi kode_barang sebelum penghapusan.
     *
     * @return array<int, string>
     */
    private function cekReferensiBarang(string $kodeBarang): array
    {
        $tabelReferensi = [
            'penempatan_rak' => 'Penempatan Rak',
            'penempatan_lemari' => 'Penempatan Lemari',
            'penempatan_area' => 'Penempatan Area',
            'detail_pengajuan_dosen' => 'Pengajuan Dosen',
            'detail_pembelian' => 'Pembelian Pengadaan',
            'detail_pemasukan' => 'Transaksi Pemasukan',
            'detail_pengeluaran' => 'Transaksi Pengeluaran',
            'detail_pengambilan' => 'Form Pengambilan',
            'stock_opname' => 'Stock Opname',
        ];

        $referensiDitemukan = [];

        foreach ($tabelReferensi as $namaTabel => $label) {
            if (DB::table($namaTabel)->where('kode_barang', $kodeBarang)->exists()) {
                $referensiDitemukan[] = $label;
            }
        }

        return $referensiDitemukan;
    }
}
