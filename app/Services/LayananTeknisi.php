<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Barang;
use App\Models\FormPengambilan;
use App\Models\KategoriBarang;
use App\Models\Lemari;
use App\Models\Pemasukan;
use App\Models\Pengeluaran;
use App\Models\PermintaanMhs;
use App\Models\Rak;
use App\Models\StockOpname;
use App\Models\Teknisi;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananTeknisi
{
    public function ambilTeknisi(?User $user): Teknisi
    {
        $teknisi = $user?->teknisi;

        if (! $teknisi) {
            throw new DomainException('Data profil teknisi untuk akun ini tidak ditemukan.');
        }

        return $teknisi;
    }

    /**
     * Data ringkasan dan antrean untuk Dashboard Teknisi.
     *
     * @return array<string, mixed>
     */
    public function ambilDataDashboard(): array
    {
        $antreanMhs = PermintaanMhs::with(['mahasiswa.user', 'pengajuanDosen.matkul', 'pengajuanDosen.barangs'])
            ->where('status', 'menunggu')
            ->orderBy('tanggal_permintaan')
            ->orderBy('id_permintaan')
            ->get();

        $stokKritis = Barang::with('kategori')
            ->whereColumn('stok', '<', 'minimum')
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 ELSE 1 END')
            ->orderByRaw('(minimum - stok) DESC')
            ->orderBy('nama')
            ->get();

        $pembelianSiapMasuk = $this->ambilPembelianSiapMasuk();

        $opnameTerakhir = StockOpname::with(['barang', 'plp.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname')
            ->limit(6)
            ->get();

        $opnameTerbaru = $opnameTerakhir->first();

        return [
            'kpi' => [
                'antrean_mhs' => $antreanMhs->count(),
                'stok_kritis' => $stokKritis->count(),
                'pembelian_siap_masuk' => $pembelianSiapMasuk->count(),
                'opname_menunggu' => StockOpname::where('status', 'menunggu_cek_plp')->count(),
                'status_opname_terakhir' => $opnameTerbaru?->status ?? '-',
                'id_opname_terakhir' => $opnameTerbaru?->id_opname,
            ],
            'antreanMhs' => $antreanMhs->take(5),
            'stokKritis' => $stokKritis->take(6),
            'pembelianSiapMasuk' => $pembelianSiapMasuk->take(5),
            'opnameTerakhir' => $opnameTerakhir,
        ];
    }

    /**
     * Data untuk halaman Barang Masuk & Penempatan Rak.
     *
     * @return array<string, mixed>
     */
    public function ambilDataBarangMasuk(): array
    {
        $daftarBarang = Barang::with('kategori')->orderBy('nama')->get();
        $daftarArea = Area::orderBy('id_area')->get();
        $daftarLemari = Lemari::orderBy('id_area')->orderBy('nomor_lemari')->get();
        $daftarRak = Rak::orderBy('id_area')->orderBy('nomor_lemari')->orderBy('nomor_rak')->get();

        $riwayatMasuk = Pemasukan::with(['teknisi.user', 'barangs'])
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_pemasukan')
            ->limit(15)
            ->get();

        return [
            'daftarBarang' => $daftarBarang,
            'daftarArea' => $daftarArea,
            'daftarLemari' => $daftarLemari,
            'daftarRak' => $daftarRak,
            'pembelianSiapMasuk' => $this->ambilPembelianSiapMasuk(),
            'riwayatMasuk' => $riwayatMasuk,
        ];
    }

    /**
     * Catat barang masuk ke `pemasukan` + `detail_pemasukan`, tambah `barang.stok`,
     * serta perbarui penempatan `penempatan_rak`, `penempatan_lemari`, dan `penempatan_area` secara atomik.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanBarangMasuk(Teknisi $teknisi, array $data): Pemasukan
    {
        return DB::transaction(function () use ($teknisi, $data): Pemasukan {
            $kodeBarang = (string) $data['kode_barang'];
            $jumlahMasuk = (int) $data['jumlah_masuk'];
            $idArea = (string) $data['id_area'];
            $nomorLemari = (string) $data['nomor_lemari'];
            $nomorRak = (string) $data['nomor_rak'];

            if ($jumlahMasuk <= 0) {
                throw new DomainException('Jumlah barang masuk harus lebih dari 0.');
            }

            $barang = Barang::where('kode_barang', $kodeBarang)->lockForUpdate()->firstOrFail();

            $rak = DB::table('rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->lockForUpdate()
                ->first();

            if (! $rak) {
                throw new DomainException("Lokasi rak {$idArea} / {$nomorLemari} / {$nomorRak} tidak ditemukan.");
            }

            $sumberMasuk = trim((string) ($data['sumber_jenis'] ?? 'langsung')) === 'pembelian_plp'
                ? 'Pembelian PLP: ' . trim((string) $data['id_pembelian'])
                : trim((string) ($data['sumber_langsung'] ?? 'Masuk Langsung Lab'));

            if (trim((string) ($data['sumber_jenis'] ?? 'langsung')) === 'pembelian_plp') {
                $idPembelian = trim((string) ($data['id_pembelian'] ?? ''));
                if ($idPembelian === '' || ! DB::table('pembelian')->where('id_pembelian', $idPembelian)->exists()) {
                    throw new DomainException('Data pembelian PLP yang dipilih tidak ditemukan.');
                }
            }

            $idPemasukan = $this->buatIdBaru('pemasukan', 'id_pemasukan', 'MSK-');

            $pemasukan = Pemasukan::create([
                'id_pemasukan' => $idPemasukan,
                'nip_teknisi' => $teknisi->nip,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'sumber_masuk' => mb_substr($sumberMasuk, 0, 100),
                'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
                'dicek_plp' => null,
            ]);

            $pemasukan->barangs()->attach([
                $kodeBarang => ['jumlah_masuk' => $jumlahMasuk],
            ]);

            $barang->increment('stok', $jumlahMasuk);

            $this->tambahPenempatanRak($idArea, $nomorLemari, $nomorRak, $kodeBarang, $jumlahMasuk);

            if (($rak->status_kapasitas ?? 'kosong') === 'kosong') {
                DB::table('rak')
                    ->where('id_area', $idArea)
                    ->where('nomor_lemari', $nomorLemari)
                    ->where('nomor_rak', $nomorRak)
                    ->update(['status_kapasitas' => 'terisi']);
            }

            return $pemasukan;
        });
    }

    /**
     * Daftar permintaan mahasiswa untuk ditinjau Teknisi.
     *
     * @return array<string, mixed>
     */
    public function ambilDataTinjauPermintaan(string $status = 'menunggu'): array
    {
        $validStatuses = ['menunggu', 'selesai', 'ditolak', 'dibatalkan', 'semua'];
        if (! in_array($status, $validStatuses, true)) {
            $status = 'menunggu';
        }

        $query = PermintaanMhs::with([
            'mahasiswa.user',
            'pengajuanDosen.matkul',
            'pengajuanDosen.barangs',
            'formPengambilan.barangs',
        ])
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_permintaan')
            ->orderByDesc('id_permintaan');

        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        $daftar = $query->get();

        $penempatanPerBarang = $this->ambilPenempatanRakDenganNama();

        return [
            'status' => $status,
            'daftar' => $daftar,
            'statistik' => [
                'menunggu' => PermintaanMhs::where('status', 'menunggu')->count(),
                'selesai' => PermintaanMhs::where('status', 'selesai')->count(),
                'ditolak' => PermintaanMhs::where('status', 'ditolak')->count(),
                'total' => PermintaanMhs::count(),
            ],
            'semuaBarang' => Barang::orderBy('nama')->get(),
            'penempatanPerBarang' => $penempatanPerBarang,
        ];
    }

    /**
     * Menyetujui & menyerahkan bahan untuk permintaan mahasiswa:
     * - Update status permintaan_mhs -> 'selesai'
     * - Buat form_pengambilan + detail_pengambilan
     * - Buat pengeluaran + detail_pengeluaran (dicek_plp = null)
     * - Kurangi barang.stok & penempatan_rak secara atomik
     *
     * @param  array<string, mixed>  $data
     */
    public function setujuiPermintaanMahasiswa(Teknisi $teknisi, string $idPermintaan, array $data): FormPengambilan
    {
        return DB::transaction(function () use ($teknisi, $idPermintaan, $data): FormPengambilan {
            $permintaan = PermintaanMhs::with(['pengajuanDosen.barangs', 'mahasiswa'])
                ->where('id_permintaan', $idPermintaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($permintaan->status !== 'menunggu') {
                throw new DomainException("Permintaan {$idPermintaan} sudah berstatus '{$permintaan->status}' dan tidak dapat diproses ulang.");
            }

            if (FormPengambilan::where('id_permintaan', $idPermintaan)->exists()) {
                throw new DomainException("Form pengambilan untuk {$idPermintaan} sudah pernah dibuat.");
            }

            $kodeBarang = (string) $data['kode_barang'];
            $jumlahDiambil = (int) $data['jumlah_diambil'];
            $lokasiRak = filled($data['lokasi_rak'] ?? null) ? trim((string) $data['lokasi_rak']) : null;

            if ($jumlahDiambil <= 0) {
                throw new DomainException('Jumlah bahan yang diserahkan harus lebih dari 0.');
            }

            $barang = Barang::where('kode_barang', $kodeBarang)->lockForUpdate()->firstOrFail();
            if ((int) $barang->stok < $jumlahDiambil) {
                throw new DomainException("Stok {$barang->nama} tidak mencukupi (tersedia: {$barang->stok} {$barang->satuan}, diminta: {$jumlahDiambil} {$barang->satuan}).");
            }

            $this->kurangiPenempatanBarang($kodeBarang, $jumlahDiambil, $lokasiRak);
            $barang->decrement('stok', $jumlahDiambil);

            $tanggalHariIni = now()->toDateString();
            $idForm = $this->buatIdBaru('form_pengambilan', 'id_form', 'FRM-');
            $nomorForm = $this->buatIdBaru('form_pengambilan', 'nomor_form', 'BA-');
            $catatan = filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null;

            $form = FormPengambilan::create([
                'id_form' => $idForm,
                'id_permintaan' => $permintaan->id_permintaan,
                'nip_dosen' => $permintaan->pengajuanDosen?->nip_dosen,
                'nip_teknisi' => $teknisi->nip,
                'nomor_form' => $nomorForm,
                'tanggal_ambil' => $tanggalHariIni,
                'status_serah_terima' => 'selesai',
                'catatan' => $catatan,
            ]);

            $form->barangs()->attach([
                $kodeBarang => [
                    'jumlah_diambil' => $jumlahDiambil,
                    'kondisi_barang' => filled($data['kondisi_barang'] ?? null) ? trim((string) $data['kondisi_barang']) : 'Baik',
                ],
            ]);

            $idPengeluaran = $this->buatIdBaru('pengeluaran', 'id_pengeluaran', 'KLR-');
            $keperluan = mb_substr("Permintaan Mhs {$permintaan->id_permintaan} ({$permintaan->nim})", 0, 100);

            $pengeluaran = Pengeluaran::create([
                'id_pengeluaran' => $idPengeluaran,
                'nip_teknisi' => $teknisi->nip,
                'tanggal_keluar' => $tanggalHariIni,
                'keperluan' => $keperluan,
                'catatan' => $catatan ?? "Serah terima form {$nomorForm}",
                'dicek_plp' => null,
            ]);

            $pengeluaran->barangs()->attach([
                $kodeBarang => [
                    'jumlah_keluar' => $jumlahDiambil,
                    'gagal_potong' => 0,
                ],
            ]);

            $permintaan->update([
                'status' => 'selesai',
            ]);

            return $form;
        });
    }

    /**
     * Menolak permintaan mahasiswa dengan alasan wajib.
     */
    public function tolakPermintaanMahasiswa(string $idPermintaan, string $alasan): PermintaanMhs
    {
        return DB::transaction(function () use ($idPermintaan, $alasan): PermintaanMhs {
            $permintaan = PermintaanMhs::where('id_permintaan', $idPermintaan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($permintaan->status !== 'menunggu') {
                throw new DomainException("Permintaan {$idPermintaan} sudah berstatus '{$permintaan->status}' dan tidak dapat ditolak.");
            }

            $permintaan->update([
                'status' => 'ditolak',
                'catatan' => trim($alasan),
            ]);

            return $permintaan;
        });
    }

    /**
     * Data untuk halaman Pencatatan Barang Keluar Manual.
     *
     * @return array<string, mixed>
     */
    public function ambilDataBarangKeluar(): array
    {
        $daftarBarang = Barang::with('kategori')->orderBy('nama')->get();
        $penempatanPerBarang = $this->ambilPenempatanRakDenganNama();

        $riwayatKeluar = Pengeluaran::with(['teknisi.user', 'barangs'])
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id_pengeluaran')
            ->limit(15)
            ->get();

        return [
            'daftarBarang' => $daftarBarang,
            'penempatanPerBarang' => $penempatanPerBarang,
            'riwayatKeluar' => $riwayatKeluar,
        ];
    }

    /**
     * Mencatat barang keluar manual (`pengeluaran` + `detail_pengeluaran`),
     * memvalidasi stok >= jumlah keluar, serta mengurangi `barang.stok` dan `penempatan_rak`.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanBarangKeluar(Teknisi $teknisi, array $data): Pengeluaran
    {
        return DB::transaction(function () use ($teknisi, $data): Pengeluaran {
            $kodeBarang = (string) $data['kode_barang'];
            $jumlahKeluar = (int) $data['jumlah_keluar'];
            $gagalPotong = max(0, (int) ($data['gagal_potong'] ?? 0));
            $lokasiRak = filled($data['lokasi_rak'] ?? null) ? trim((string) $data['lokasi_rak']) : null;

            if ($jumlahKeluar <= 0) {
                throw new DomainException('Jumlah barang keluar harus lebih dari 0.');
            }

            if ($gagalPotong > $jumlahKeluar) {
                throw new DomainException('Jumlah gagal potong tidak boleh melebihi jumlah barang keluar.');
            }

            $barang = Barang::where('kode_barang', $kodeBarang)->lockForUpdate()->firstOrFail();

            if ((int) $barang->stok < $jumlahKeluar) {
                throw new DomainException("Stok {$barang->nama} tidak mencukupi (tersedia: {$barang->stok} {$barang->satuan}, diminta keluar: {$jumlahKeluar} {$barang->satuan}).");
            }

            $this->kurangiPenempatanBarang($kodeBarang, $jumlahKeluar, $lokasiRak);
            $barang->decrement('stok', $jumlahKeluar);

            $idPengeluaran = $this->buatIdBaru('pengeluaran', 'id_pengeluaran', 'KLR-');

            $pengeluaran = Pengeluaran::create([
                'id_pengeluaran' => $idPengeluaran,
                'nip_teknisi' => $teknisi->nip,
                'tanggal_keluar' => $data['tanggal_keluar'],
                'keperluan' => mb_substr(trim((string) $data['keperluan']), 0, 100),
                'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
                'dicek_plp' => null,
            ]);

            $pengeluaran->barangs()->attach([
                $kodeBarang => [
                    'jumlah_keluar' => $jumlahKeluar,
                    'gagal_potong' => $gagalPotong,
                ],
            ]);

            return $pengeluaran;
        });
    }

    /**
     * Data untuk halaman Input & Riwayat Stock Opname Teknisi.
     *
     * @return array<string, mixed>
     */
    public function ambilDataStockOpname(): array
    {
        $daftarBarang = Barang::with('kategori')->orderBy('nama')->get();

        $riwayatOpname = StockOpname::with(['barang', 'teknisi.user', 'plp.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname')
            ->limit(25)
            ->get();

        $statistik = [
            'menunggu' => StockOpname::where('status', 'menunggu_cek_plp')->count(),
            'terverifikasi' => StockOpname::where('status', 'terverifikasi')->count(),
            'ditolak' => StockOpname::where('status', 'ditolak')->count(),
            'total' => StockOpname::count(),
        ];

        return [
            'daftarBarang' => $daftarBarang,
            'riwayatOpname' => $riwayatOpname,
            'statistik' => $statistik,
        ];
    }

    /**
     * Menyimpan hasil hitung fisik bahan ke `stock_opname` dengan status `menunggu_cek_plp`.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpanStockOpname(Teknisi $teknisi, array $data): StockOpname
    {
        return DB::transaction(function () use ($teknisi, $data): StockOpname {
            $kodeBarang = (string) $data['kode_barang'];
            $stokFisik = (int) $data['stok_fisik'];

            if ($stokFisik < 0) {
                throw new DomainException('Stok fisik tidak boleh bernilai negatif.');
            }

            $barang = Barang::where('kode_barang', $kodeBarang)->lockForUpdate()->firstOrFail();
            $stokSistem = (int) $barang->stok;
            $selisih = $stokFisik - $stokSistem;

            $idOpname = $this->buatIdBaru('stock_opname', 'id_opname', 'OPN-');

            return StockOpname::create([
                'id_opname' => $idOpname,
                'kode_barang' => $kodeBarang,
                'nip_teknisi' => $teknisi->nip,
                'nip_plp' => null,
                'tanggal_opname' => $data['tanggal_opname'],
                'stok_sistem' => $stokSistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'kondisi' => filled($data['kondisi'] ?? null) ? trim((string) $data['kondisi']) : 'Sesuai / Baik',
                'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
                'status' => 'menunggu_cek_plp',
                'catatan_plp' => null,
            ]);
        });
    }

    /**
     * Data Monitoring Stok & Peringatan untuk Teknisi.
     *
     * @param  array{cari?: string, kategori?: string, status_stok?: string, area?: string}  $filter
     * @return array<string, mixed>
     */
    public function ambilDataStokDanPeringatan(array $filter): array
    {
        $cari = trim((string) ($filter['cari'] ?? ''));
        $kategori = trim((string) ($filter['kategori'] ?? ''));
        $statusStok = trim((string) ($filter['status_stok'] ?? ''));
        $area = trim((string) ($filter['area'] ?? ''));

        $semuaBarang = Barang::select(['kode_barang', 'stok', 'minimum'])->get();
        $habis = $semuaBarang->filter(fn (Barang $b): bool => (int) $b->stok <= 0)->count();
        $menipis = $semuaBarang->filter(fn (Barang $b): bool => (int) $b->stok > 0 && $b->isLowStock())->count();

        $statistik = [
            'total' => $semuaBarang->count(),
            'aman' => $semuaBarang->count() - $habis - $menipis,
            'menipis' => $menipis,
            'habis' => $habis,
            'kritis' => $habis + $menipis,
        ];

        $query = Barang::with('kategori')
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok < minimum THEN 1 ELSE 2 END')
            ->orderBy('nama');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari): void {
                $sub->where('kode_barang', 'like', "%{$cari}%")
                    ->orWhere('nama', 'like', "%{$cari}%")
                    ->orWhere('ukuran', 'like', "%{$cari}%")
                    ->orWhere('spesifikasi', 'like', "%{$cari}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kode_kategori', $kategori);
        }

        if ($statusStok === 'habis') {
            $query->where('stok', '<=', 0);
        } elseif ($statusStok === 'menipis') {
            $query->where('stok', '>', 0)->whereColumn('stok', '<', 'minimum');
        } elseif ($statusStok === 'kritis') {
            $query->whereColumn('stok', '<', 'minimum');
        } elseif ($statusStok === 'aman') {
            $query->whereColumn('stok', '>=', 'minimum');
        }

        if ($area !== '') {
            $kodeDiArea = DB::table('penempatan_rak')
                ->where('id_area', $area)
                ->pluck('kode_barang')
                ->unique()
                ->all();
            $query->whereIn('kode_barang', $kodeDiArea === [] ? ['__NONE__'] : $kodeDiArea);
        }

        $penempatanPerBarang = $this->ambilPenempatanRakDenganNama();

        $daftarBarang = $query->get()->map(function (Barang $barang) use ($penempatanPerBarang): array {
            $stok = (int) $barang->stok;
            $minimum = (int) $barang->minimum;
            $isHabis = $stok <= 0;
            $isKritis = $stok < $minimum;

            return [
                'kode_barang' => $barang->kode_barang,
                'nama' => $barang->nama,
                'ukuran' => $barang->ukuran,
                'spesifikasi' => $barang->spesifikasi,
                'satuan' => $barang->satuan,
                'stok' => $stok,
                'minimum' => $minimum,
                'kekurangan' => max(0, $minimum - $stok),
                'nama_kategori' => $barang->kategori?->nama_kategori ?? $barang->kode_kategori,
                'lab' => $barang->lab,
                'is_kritis' => $isKritis,
                'kelas_chip' => $isHabis ? 'bad' : ($isKritis ? 'warn' : 'ok'),
                'label_status' => $isHabis ? 'Habis' : ($isKritis ? 'Stok Menipis' : 'Aman'),
                'lokasi_rak' => $penempatanPerBarang->get($barang->kode_barang, collect()),
            ];
        });

        return [
            'statistik' => $statistik,
            'daftarBarang' => $daftarBarang,
            'daftarKategori' => KategoriBarang::orderBy('nama_kategori')->get(),
            'daftarArea' => Area::orderBy('id_area')->get(),
            'filter' => [
                'cari' => $cari,
                'kategori' => $kategori,
                'status_stok' => $statusStok,
                'area' => $area,
            ],
        ];
    }

    /**
     * Daftar pembelian PLP yang belum memiliki catatan `pemasukan` rujukan di gudang.
     *
     * @return Collection<int, object>
     */
    private function ambilPembelianSiapMasuk(): Collection
    {
        $sudahMasukIds = DB::table('pemasukan')
            ->where('sumber_masuk', 'like', 'Pembelian PLP:%')
            ->pluck('sumber_masuk')
            ->map(fn (string $s): string => trim(str_replace('Pembelian PLP:', '', $s)))
            ->filter()
            ->all();

        $pembelians = DB::table('pembelian as pm')
            ->join('pengajuan_plp as pp', 'pp.id_pengajuan_plp', '=', 'pm.id_pengajuan_plp')
            ->when($sudahMasukIds !== [], fn ($q) => $q->whereNotIn('pm.id_pembelian', $sudahMasukIds))
            ->orderByDesc('pm.tanggal_pembelian')
            ->orderByDesc('pm.id_pembelian')
            ->select('pm.*', 'pp.status as status_pengajuan')
            ->get();

        if ($pembelians->isEmpty()) {
            return collect();
        }

        $details = DB::table('detail_pembelian as dp')
            ->join('barang as b', 'b.kode_barang', '=', 'dp.kode_barang')
            ->whereIn('dp.id_pembelian', $pembelians->pluck('id_pembelian'))
            ->select('dp.id_pembelian', 'dp.kode_barang', 'dp.jumlah_dibeli', 'dp.satuan', 'b.nama')
            ->get()
            ->groupBy('id_pembelian');

        return $pembelians->map(function (object $pm) use ($details): object {
            $pm->detail = $details->get($pm->id_pembelian, collect());

            return $pm;
        });
    }

    /**
     * @return Collection<string, Collection<int, object>>
     */
    private function ambilPenempatanRakDenganNama(): Collection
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

    private function tambahPenempatanRak(
        string $idArea,
        string $nomorLemari,
        string $nomorRak,
        string $kodeBarang,
        int $jumlah
    ): void {
        $rakRow = DB::table('penempatan_rak')
            ->where('id_area', $idArea)
            ->where('nomor_lemari', $nomorLemari)
            ->where('nomor_rak', $nomorRak)
            ->where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->first();

        if ($rakRow) {
            DB::table('penempatan_rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->where('kode_barang', $kodeBarang)
                ->update(['jumlah_di_rak' => (int) $rakRow->jumlah_di_rak + $jumlah]);
        } else {
            DB::table('penempatan_rak')->insert([
                'id_area' => $idArea,
                'nomor_lemari' => $nomorLemari,
                'nomor_rak' => $nomorRak,
                'kode_barang' => $kodeBarang,
                'jumlah_di_rak' => $jumlah,
            ]);
        }

        $lemariRow = DB::table('penempatan_lemari')
            ->where('id_area', $idArea)
            ->where('nomor_lemari', $nomorLemari)
            ->where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->first();

        if ($lemariRow) {
            DB::table('penempatan_lemari')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('kode_barang', $kodeBarang)
                ->update(['jumlah_di_lemari' => (int) $lemariRow->jumlah_di_lemari + $jumlah]);
        } else {
            DB::table('penempatan_lemari')->insert([
                'id_area' => $idArea,
                'nomor_lemari' => $nomorLemari,
                'kode_barang' => $kodeBarang,
                'jumlah_di_lemari' => $jumlah,
            ]);
        }

        $areaRow = DB::table('penempatan_area')
            ->where('id_area', $idArea)
            ->where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->first();

        if ($areaRow) {
            DB::table('penempatan_area')
                ->where('id_area', $idArea)
                ->where('kode_barang', $kodeBarang)
                ->update(['jumlah_di_area' => (int) $areaRow->jumlah_di_area + $jumlah]);
        } else {
            DB::table('penempatan_area')->insert([
                'id_area' => $idArea,
                'kode_barang' => $kodeBarang,
                'jumlah_di_area' => $jumlah,
            ]);
        }
    }

    private function kurangiPenempatanBarang(string $kodeBarang, int $jumlah, ?string $lokasiRak = null): void
    {
        if ($lokasiRak !== null) {
            $bagian = explode('|', $lokasiRak);
            if (count($bagian) !== 3) {
                throw new DomainException('Format lokasi rak tidak valid.');
            }
            [$idArea, $nomorLemari, $nomorRak] = $bagian;

            $barisRak = DB::table('penempatan_rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->where('kode_barang', $kodeBarang)
                ->lockForUpdate()
                ->first();

            if (! $barisRak || (int) $barisRak->jumlah_di_rak < $jumlah) {
                $tersediaDiRak = (int) ($barisRak->jumlah_di_rak ?? 0);
                throw new DomainException("Stok di rak {$nomorRak} tidak mencukupi (tersedia di rak: {$tersediaDiRak}, diminta: {$jumlah}).");
            }

            $this->kurangiSatuRak($idArea, $nomorLemari, $nomorRak, $kodeBarang, (int) $barisRak->jumlah_di_rak, $jumlah);

            return;
        }

        // Pengurangan berurutan dari rak-rak yang tersedia untuk barang ini
        $sisa = $jumlah;
        $barisRaks = DB::table('penempatan_rak')
            ->where('kode_barang', $kodeBarang)
            ->where('jumlah_di_rak', '>', 0)
            ->orderByDesc('jumlah_di_rak')
            ->lockForUpdate()
            ->get();

        foreach ($barisRaks as $baris) {
            if ($sisa <= 0) {
                break;
            }
            $ambil = min($sisa, (int) $baris->jumlah_di_rak);
            $this->kurangiSatuRak(
                $baris->id_area,
                $baris->nomor_lemari,
                $baris->nomor_rak,
                $kodeBarang,
                (int) $baris->jumlah_di_rak,
                $ambil
            );
            $sisa -= $ambil;
        }
    }

    private function kurangiSatuRak(
        string $idArea,
        string $nomorLemari,
        string $nomorRak,
        string $kodeBarang,
        int $stokRakSekarang,
        int $kurang
    ): void {
        $sisaRak = $stokRakSekarang - $kurang;

        if ($sisaRak <= 0) {
            DB::table('penempatan_rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->where('kode_barang', $kodeBarang)
                ->delete();
        } else {
            DB::table('penempatan_rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->where('kode_barang', $kodeBarang)
                ->update(['jumlah_di_rak' => $sisaRak]);
        }

        $masihAdaDiRak = DB::table('penempatan_rak')
            ->where('id_area', $idArea)
            ->where('nomor_lemari', $nomorLemari)
            ->where('nomor_rak', $nomorRak)
            ->where('jumlah_di_rak', '>', 0)
            ->exists();

        if (! $masihAdaDiRak) {
            DB::table('rak')
                ->where('id_area', $idArea)
                ->where('nomor_lemari', $nomorLemari)
                ->where('nomor_rak', $nomorRak)
                ->update(['status_kapasitas' => 'kosong']);
        }

        $lemariRow = DB::table('penempatan_lemari')
            ->where('id_area', $idArea)
            ->where('nomor_lemari', $nomorLemari)
            ->where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->first();

        if ($lemariRow) {
            $sisaLemari = (int) $lemariRow->jumlah_di_lemari - $kurang;
            if ($sisaLemari <= 0) {
                DB::table('penempatan_lemari')
                    ->where('id_area', $idArea)
                    ->where('nomor_lemari', $nomorLemari)
                    ->where('kode_barang', $kodeBarang)
                    ->delete();
            } else {
                DB::table('penempatan_lemari')
                    ->where('id_area', $idArea)
                    ->where('nomor_lemari', $nomorLemari)
                    ->where('kode_barang', $kodeBarang)
                    ->update(['jumlah_di_lemari' => $sisaLemari]);
            }
        }

        $areaRow = DB::table('penempatan_area')
            ->where('id_area', $idArea)
            ->where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->first();

        if ($areaRow) {
            $sisaArea = (int) $areaRow->jumlah_di_area - $kurang;
            if ($sisaArea <= 0) {
                DB::table('penempatan_area')
                    ->where('id_area', $idArea)
                    ->where('kode_barang', $kodeBarang)
                    ->delete();
            } else {
                DB::table('penempatan_area')
                    ->where('id_area', $idArea)
                    ->where('kode_barang', $kodeBarang)
                    ->update(['jumlah_di_area' => $sisaArea]);
            }
        }
    }

    private function buatIdBaru(string $table, string $column, string $prefixBase): string
    {
        $prefix = $prefixBase . now()->format('Y') . '-';
        $max = 0;

        $ids = DB::table($table)
            ->where($column, 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck($column);

        foreach ($ids as $id) {
            if (preg_match('/(\d+)$/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}

