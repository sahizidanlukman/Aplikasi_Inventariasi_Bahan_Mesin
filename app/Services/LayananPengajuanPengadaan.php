<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\PengajuanPlp;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananPengajuanPengadaan
{
    public const JENIS_USULAN_DOSEN = 'usulan_2smt';
    public const JENIS_PENGAJUAN_PLP = 'pengadaan_2smt';
    public const STATUS_MENCUKUPI = 'mencukupi';
    public const TOLERANSI_AWAL = 0;

    /** Status pengajuan yang pesanannya masih berjalan (barang belum diterima). */
    public const STATUS_PESANAN_BERJALAN = ['menunggu', 'menunggu_kajur', 'disetujui', 'dipesan'];

    /**
     * Barang yang punya usulan dosen disetujui dan belum diajukan ke Kalab,
     * dikelompokkan per kode_barang.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilKandidat(array $filter = []): Collection
    {
        $kataKunci = mb_strtolower(trim((string) ($filter['cari'] ?? '')));
        $statusKandidat = trim((string) ($filter['status_kandidat'] ?? ''));

        $baris = $this->kueriUsulanBelumDiajukan()
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->join('dosen as d', 'd.nip', '=', 'pd.nip_dosen')
            ->join('user as u', 'u.id_user', '=', 'd.id_user')
            ->leftJoin('master_matkul as mk', 'mk.kode', '=', 'pd.kode_matkul')
            ->select([
                'b.kode_barang',
                'b.nama',
                'b.ukuran',
                'b.satuan',
                'b.satuan_pakai',
                'b.ukuran_pcs',
                'b.stok',
                'b.minimum',
                'b.harga_satuan',
                'pd.id_pengajuan_dosen',
                'pd.kelas',
                'pd.jml_mhs',
                'dpd.jumlah_diminta',
                'u.nama as nama_dosen',
                'mk.nama as nama_matkul',
                'pd.kode_matkul',
            ])
            ->orderBy('b.nama')
            ->orderBy('pd.id_pengajuan_dosen')
            ->get();

        $kodeBarangTambahan = $this->ambilKodeBarangDenganPengajuanAktif();

        return $baris->groupBy('kode_barang')->map(function (Collection $kelompok) use ($kodeBarangTambahan): array {
            $pertama = $kelompok->first();
            $totalPermintaanPakai = (int) $kelompok->sum('jumlah_diminta');
            $faktorKonversi = $this->hitungFaktorKonversi($pertama);
            $totalPermintaanBeli = $totalPermintaanPakai / $faktorKonversi;

            $infoBerjalan = $this->hitungStokEfektif($pertama->kode_barang, (int) $pertama->stok, $faktorKonversi);
            $pesanAwal = $this->hitungKebutuhanDenganStokEfektif(
                $totalPermintaanBeli,
                self::TOLERANSI_AWAL,
                $infoBerjalan['stok_efektif'],
                (int) $pertama->minimum
            );

            $hargaSatuan = $pertama->harga_satuan !== null ? (float) $pertama->harga_satuan : null;
            $satuanPakai = $pertama->satuan_pakai ?: $pertama->satuan;

            return [
                'kode_barang' => $pertama->kode_barang,
                'nama' => $pertama->nama,
                'ukuran' => $pertama->ukuran,
                'satuan' => $pertama->satuan,
                'satuan_pakai' => $satuanPakai,
                'faktor_konversi' => $faktorKonversi,
                'stok' => (int) $pertama->stok,
                'pesan_berjalan' => $infoBerjalan['pesan_berjalan'],
                'id_pengajuan_berjalan' => $infoBerjalan['id_pengajuan_berjalan'],
                'permintaan_tertampung' => $infoBerjalan['permintaan_tertampung'],
                'stok_efektif' => $infoBerjalan['stok_efektif'],
                'minimum' => (int) $pertama->minimum,
                'harga_satuan' => $hargaSatuan,
                'total_permintaan_pakai' => $totalPermintaanPakai,
                'total_permintaan_beli' => $totalPermintaanBeli,
                'pesan_awal' => $pesanAwal,
                'mencukupi' => $pesanAwal === 0,
                'total_harga_awal' => $hargaSatuan !== null ? $pesanAwal * $hargaSatuan : null,
                'is_tambahan' => $kodeBarangTambahan->contains($pertama->kode_barang),
                'rincian_dosen' => $kelompok->map(fn (object $item): array => [
                    'id_pengajuan_dosen' => $item->id_pengajuan_dosen,
                    'nama_dosen' => $item->nama_dosen,
                    'matkul' => $item->nama_matkul ?? $item->kode_matkul,
                    'kelas' => $item->kelas ?? '-',
                    'jml_mhs' => (int) ($item->jml_mhs ?? 0),
                    'jumlah_diminta' => (int) $item->jumlah_diminta,
                    'satuan_pakai' => $satuanPakai,
                ])->values(),
            ];
        })->filter(function (array $item) use ($kataKunci, $statusKandidat): bool {
            if ($kataKunci !== '') {
                $cocok = str_contains(mb_strtolower($item['kode_barang']), $kataKunci)
                    || str_contains(mb_strtolower($item['nama']), $kataKunci);
                if (! $cocok) {
                    return false;
                }
            }

            if ($statusKandidat === 'perlu_ajukan' && $item['mencukupi']) {
                return false;
            }

            if ($statusKandidat === 'mencukupi' && ! $item['mencukupi']) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilRiwayat(array $filter = []): Collection
    {
        $kataKunci = mb_strtolower(trim((string) ($filter['cari'] ?? '')));
        $statusRiwayat = trim((string) ($filter['status_riwayat'] ?? ''));

        $kueri = PengajuanPlp::where('jenis_pengajuan', self::JENIS_PENGAJUAN_PLP)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp');

        if ($statusRiwayat === 'menunggu') {
            $kueri->whereIn('status', ['menunggu', 'menunggu_kajur']);
        } elseif ($statusRiwayat === 'disetujui') {
            $kueri->whereIn('status', ['disetujui', 'dipesan', 'selesai']);
        } elseif ($statusRiwayat === 'ditolak') {
            $kueri->whereIn('status', ['ditolak', 'ditolak_kalab']);
        } elseif ($statusRiwayat !== '') {
            $kueri->where('status', $statusRiwayat);
        }

        $daftarPengajuan = $kueri->limit(25)->get();

        if ($daftarPengajuan->isEmpty()) {
            return collect();
        }

        $detailTertaut = DB::table('detail_pengajuan_dosen as dpd')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->join('pengajuan_dosen as pd', 'pd.id_pengajuan_dosen', '=', 'dpd.id_pengajuan_dosen')
            ->join('dosen as d', 'd.nip', '=', 'pd.nip_dosen')
            ->join('user as u', 'u.id_user', '=', 'd.id_user')
            ->leftJoin('master_matkul as mk', 'mk.kode', '=', 'pd.kode_matkul')
            ->whereIn('dpd.id_pengajuan_plp', $daftarPengajuan->pluck('id_pengajuan_plp'))
            ->select([
                'dpd.id_pengajuan_plp',
                'b.kode_barang',
                'b.nama as nama_barang',
                'b.satuan',
                'b.satuan_pakai',
                'pd.id_pengajuan_dosen',
                'pd.kelas',
                'pd.jml_mhs',
                'dpd.jumlah_diminta',
                'u.nama as nama_dosen',
                'mk.nama as nama_matkul',
                'pd.kode_matkul',
            ])
            ->get()
            ->groupBy('id_pengajuan_plp');

        return $daftarPengajuan->map(function (PengajuanPlp $pp) use ($detailTertaut): array {
            $detail = $detailTertaut->get($pp->id_pengajuan_plp, collect());
            $pertama = $detail->first();
            if (! $pertama && preg_match('/\(([A-Z0-9\-]+)\)/', (string) ($pp->catatan ?? ''), $m)) {
                $b = DB::table('barang')->where('kode_barang', $m[1])->first();
                if ($b) {
                    $pertama = (object) [
                        'kode_barang' => $b->kode_barang,
                        'nama_barang' => $b->nama,
                        'satuan' => $b->satuan,
                    ];
                }
            }
            $pesan = (int) ($pp->pesan ?? 0);
            $tambahan = (int) ($pp->pesan_tambahan ?? 0);
            $hargaSatuan = $pp->harga_satuan !== null ? (float) $pp->harga_satuan : null;
            $totalHarga = $hargaSatuan !== null ? ($pesan + $tambahan) * $hargaSatuan : null;

            return [
                'id_pengajuan_plp' => $pp->id_pengajuan_plp,
                'tanggal_pengajuan' => $pp->tanggal_pengajuan,
                'kode_barang' => $pertama->kode_barang ?? '-',
                'nama_barang' => $pertama->nama_barang ?? '-',
                'satuan' => $pertama->satuan ?? 'unit',
                'stok_saat_itu' => (int) ($pp->stok_saat_itu ?? 0),
                'minimum_baru' => (int) ($pp->minimum_baru ?? 0),
                'pesan' => $pesan,
                'pesan_tambahan' => $tambahan,
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $totalHarga,
                'status' => $pp->status,
                'keputusan_kajur' => $pp->keputusan_kajur,
                'catatan' => $pp->catatan,
                'catatan_kalab' => $pp->catatan_kalab,
                'catatan_kajur' => $pp->catatan_kajur,
                'rincian_dosen' => $detail->map(fn (object $item): array => [
                    'id_pengajuan_dosen' => $item->id_pengajuan_dosen,
                    'nama_dosen' => $item->nama_dosen,
                    'matkul' => $item->nama_matkul ?? $item->kode_matkul,
                    'kelas' => $item->kelas ?? '-',
                    'jml_mhs' => (int) ($item->jml_mhs ?? 0),
                    'jumlah_diminta' => (int) $item->jumlah_diminta,
                    'satuan_pakai' => $item->satuan_pakai ?: $item->satuan,
                ])->values(),
            ];
        });
    }

    /**
     * @return array<string, int>
     */
    public function ambilStatistik(int $jumlahKandidat): array
    {
        $dasar = PengajuanPlp::where('jenis_pengajuan', self::JENIS_PENGAJUAN_PLP);

        return [
            'kandidat' => $jumlahKandidat,
            'menunggu' => (clone $dasar)->whereIn('status', ['menunggu', 'menunggu_kajur'])->count(),
            'disetujui' => (clone $dasar)->whereIn('status', ['disetujui', 'dipesan', 'selesai'])->count(),
            'ditolak' => (clone $dasar)->whereIn('status', ['ditolak_kalab', 'ditolak'])->count(),
            'mencukupi' => (clone $dasar)->where('status', self::STATUS_MENCUKUPI)->count(),
        ];
    }

    /**
     * Rumus: ceil((total_beli - stok) + minimum + toleransi), semuanya satuan beli.
     * Toleransi = tambahan jumlah (bukan persen).
     *
     * @return array{0:int,1:int,2:int,3:int} [kebutuhanKotor, pengajuan, totalPermintaan, gagalPotong]
     */
    public function hitung(float $totalPermintaanBeli, float $toleransi, int $stok, int $minimum): array
    {
        $pengajuan = max(0, (int) ceil(round(($totalPermintaanBeli - $stok) + $minimum + $toleransi, 6)));

        return [
            (int) ceil(round($totalPermintaanBeli + $toleransi, 6)),
            $pengajuan,
            (int) $totalPermintaanBeli,
            (int) ceil($toleransi),
        ];
    }

    public function ajukan(
        string $kodeBarang,
        int $toleransi,
        int $minimumBaru,
        float $hargaSatuan,
        string $nipPlp,
        ?string $catatan = null
    ): PengajuanPlp {
        return DB::transaction(function () use ($kodeBarang, $toleransi, $minimumBaru, $hargaSatuan, $nipPlp, $catatan): PengajuanPlp {
            $h = $this->siapkanPerhitungan($kodeBarang, $toleransi, $minimumBaru);
            /** @var Barang $barang */
            $barang = $h['barang'];

            if ($h['jumlah_pesan'] <= 0) {
                throw new DomainException(
                    "Stok {$barang->nama} sudah mencukupi kebutuhan, tidak perlu diajukan. Gunakan tombol Mencukupi."
                );
            }

            $hariIni = now()->toDateString();

            $barang->update([
                'minimum' => $minimumBaru,
                'harga_satuan' => $hargaSatuan,
                'harga_diperbarui' => $hariIni,
            ]);

            $ringkasan = $this->buatRingkasan($barang, $h, $toleransi, $minimumBaru);
            $catatanFinal = $catatan ? "{$ringkasan}. {$catatan}" : $ringkasan;

            $pengajuanPlp = PengajuanPlp::create([
                'id_pengajuan_plp' => $this->buatIdBaru(),
                'nip_plp' => $nipPlp,
                'nip_kalab' => null,
                'tanggal_pengajuan' => $hariIni,
                'jenis_pengajuan' => self::JENIS_PENGAJUAN_PLP,
                'minimum_baru' => $minimumBaru,
                'stok_saat_itu' => (int) $barang->stok,
                'pesan' => $h['jumlah_pesan'],
                'harga_satuan' => $hargaSatuan,
                'pesan_tambahan' => 0,
                'status' => 'menunggu',
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => $catatanFinal,
            ]);

            $this->tautkanUsulan($h['baris'], $kodeBarang, $pengajuanPlp->id_pengajuan_plp);

            return $pengajuanPlp;
        });
    }

    /**
     * PLP menyatakan bahan sudah mencukupi: dicatat sebagai pengajuan berstatus `mencukupi`
     * (pesan 0, tidak diteruskan ke Kalab). Status pengajuan dosen tidak diubah.
     * Jika hasil hitungan masih menunjukkan perlu beli, catatan alasan wajib diisi.
     */
    public function tandaiMencukupi(
        string $kodeBarang,
        int $toleransi,
        int $minimumBaru,
        string $nipPlp,
        ?string $catatan = null
    ): PengajuanPlp {
        return DB::transaction(function () use ($kodeBarang, $toleransi, $minimumBaru, $nipPlp, $catatan): PengajuanPlp {
            $h = $this->siapkanPerhitungan($kodeBarang, $toleransi, $minimumBaru);
            /** @var Barang $barang */
            $barang = $h['barang'];
            $catatan = trim((string) $catatan);

            if ($h['jumlah_pesan'] > 0 && $catatan === '') {
                throw new DomainException(
                    "Hasil hitungan menunjukkan {$barang->nama} masih perlu dibeli {$h['jumlah_pesan']} {$barang->satuan}. "
                    . 'Isi catatan alasan jika tetap dinyatakan mencukupi.'
                );
            }

            $hariIni = now()->toDateString();
            $barang->update(['minimum' => $minimumBaru]);

            $catatanFinal = 'Dinyatakan mencukupi oleh PLP. ' . $this->buatRingkasan($barang, $h, $toleransi, $minimumBaru)
                . ($catatan !== '' ? ". {$catatan}" : '');

            $pengajuanPlp = PengajuanPlp::create([
                'id_pengajuan_plp' => $this->buatIdBaru(),
                'nip_plp' => $nipPlp,
                'nip_kalab' => null,
                'tanggal_pengajuan' => $hariIni,
                'jenis_pengajuan' => self::JENIS_PENGAJUAN_PLP,
                'minimum_baru' => $minimumBaru,
                'stok_saat_itu' => (int) $barang->stok,
                'pesan' => 0,
                'harga_satuan' => null,
                'pesan_tambahan' => 0,
                'status' => self::STATUS_MENCUKUPI,
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => $catatanFinal,
            ]);

            $this->tautkanUsulan($h['baris'], $kodeBarang, $pengajuanPlp->id_pengajuan_plp);

            return $pengajuanPlp;
        });
    }

    /**
     * @return array{barang: Barang, baris: Collection, total_pakai: int, total_beli: float, faktor: float, jumlah_pesan: int}
     */
    private function siapkanPerhitungan(string $kodeBarang, int $toleransi, int $minimumBaru): array
    {
        $barang = Barang::where('kode_barang', $kodeBarang)
            ->lockForUpdate()
            ->firstOrFail();

        $barisUsulan = $this->kueriUsulanBelumDiajukan()
            ->where('dpd.kode_barang', $kodeBarang)
            ->select(['dpd.id_pengajuan_dosen', 'dpd.jumlah_diminta'])
            ->lockForUpdate()
            ->get();

        if ($barisUsulan->isEmpty()) {
            throw new DomainException("Tidak ada usulan dosen yang menunggu untuk {$barang->nama}.");
        }

        $totalPakai = (int) $barisUsulan->sum('jumlah_diminta');
        $faktor = $this->hitungFaktorKonversi($barang);
        $totalBeli = $totalPakai / $faktor;
        $info = $this->hitungStokEfektif($kodeBarang, (int) $barang->stok, $faktor);

        return [
            'barang' => $barang,
            'baris' => $barisUsulan,
            'total_pakai' => $totalPakai,
            'total_beli' => $totalBeli,
            'faktor' => $faktor,
            'jumlah_pesan' => $this->hitungKebutuhanDenganStokEfektif($totalBeli, $toleransi, $info['stok_efektif'], $minimumBaru),
        ];
    }

    /**
     * @param  array<string, mixed>  $h
     */
    private function buatRingkasan(Barang $barang, array $h, int $toleransi, int $minimumBaru): string
    {
        return sprintf(
            '%s: %d %s (%.2f %s), toleransi +%d %s, stok %d, min %d -> pesan %d %s',
            $barang->nama,
            $h['total_pakai'],
            $barang->satuanPakai(),
            $h['total_beli'],
            $barang->satuan,
            $toleransi,
            $barang->satuan,
            (int) $barang->stok,
            $minimumBaru,
            $h['jumlah_pesan'],
            $barang->satuan
        );
    }

    private function tautkanUsulan(Collection $barisUsulan, string $kodeBarang, string $idPengajuanPlp): void
    {
        DB::table('detail_pengajuan_dosen')
            ->whereIn('id_pengajuan_dosen', $barisUsulan->pluck('id_pengajuan_dosen'))
            ->where('kode_barang', $kodeBarang)
            ->whereNull('id_pengajuan_plp')
            ->update(['id_pengajuan_plp' => $idPengajuanPlp]);
    }

    /**
     * Mengajukan pengadaan mendadak langsung dari Peringatan Stok (stok menipis) tanpa menunggu usulan 2 semester.
     */
    public function ajukanMendadak(
        string $kodeBarang,
        int $jumlahPesan,
        float $hargaSatuan,
        string $nipPlp,
        ?string $catatan = null
    ): PengajuanPlp {
        return DB::transaction(function () use ($kodeBarang, $jumlahPesan, $hargaSatuan, $nipPlp, $catatan): PengajuanPlp {
            $barang = Barang::where('kode_barang', $kodeBarang)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jumlahPesan <= 0) {
                throw new DomainException('Jumlah pesan harus lebih dari 0.');
            }

            $hariIni = now()->toDateString();

            $barang->update([
                'harga_satuan' => $hargaSatuan,
                'harga_diperbarui' => $hariIni,
            ]);

            $ringkasan = "Pengadaan mendadak {$barang->nama} ({$barang->kode_barang}): stok {$barang->stok} {$barang->satuan}, min {$barang->minimum} -> pesan {$jumlahPesan} {$barang->satuan}";
            $catatanFinal = $catatan ? "{$ringkasan}. {$catatan}" : $ringkasan;

            return PengajuanPlp::create([
                'id_pengajuan_plp' => $this->buatIdBaru(),
                'nip_plp' => $nipPlp,
                'nip_kalab' => null,
                'tanggal_pengajuan' => $hariIni,
                'jenis_pengajuan' => self::JENIS_PENGAJUAN_PLP,
                'minimum_baru' => (int) $barang->minimum,
                'stok_saat_itu' => (int) $barang->stok,
                'pesan' => $jumlahPesan,
                'harga_satuan' => $hargaSatuan,
                'pesan_tambahan' => 0,
                'status' => 'menunggu',
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => $catatanFinal,
            ]);
        });
    }

    public function batalkan(string $idPengajuanPlp, string $alasan): PengajuanPlp
    {
        return DB::transaction(function () use ($idPengajuanPlp, $alasan): PengajuanPlp {
            $pengajuan = PengajuanPlp::where('id_pengajuan_plp', $idPengajuanPlp)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($pengajuan->status, ['menunggu', 'disetujui'], true)) {
                throw new DomainException("Pengajuan {$idPengajuanPlp} tidak dapat dibatalkan (status saat ini: {$pengajuan->status}).");
            }

            if (DB::table('pembelian')->where('id_pengajuan_plp', $idPengajuanPlp)->exists()) {
                throw new DomainException("Pengajuan {$idPengajuanPlp} sudah memiliki catatan pembelian sehingga tidak dapat dibatalkan.");
            }

            $catatanBaru = trim((string) ($pengajuan->catatan ?? ''));
            $catatanBaru = $catatanBaru !== ''
                ? "{$catatanBaru} [Dibatalkan PLP: {$alasan}]"
                : "[Dibatalkan PLP: {$alasan}]";

            $pengajuan->update([
                'status' => 'dibatalkan',
                'catatan' => $catatanBaru,
            ]);

            DB::table('detail_pengajuan_dosen')
                ->where('id_pengajuan_plp', $idPengajuanPlp)
                ->update(['id_pengajuan_plp' => null]);

            return $pengajuan;
        });
    }

    private function kueriUsulanBelumDiajukan(): Builder
    {
        return DB::table('detail_pengajuan_dosen as dpd')
            ->join('pengajuan_dosen as pd', 'pd.id_pengajuan_dosen', '=', 'dpd.id_pengajuan_dosen')
            ->where('pd.status', 'disetujui')
            ->where('pd.jenis_pengajuan', self::JENIS_USULAN_DOSEN)
            ->whereNull('dpd.id_pengajuan_plp');
    }

    private function hitungFaktorKonversi(object $barang): float
    {
        if (
            ! empty($barang->satuan_pakai)
            && $barang->satuan_pakai !== $barang->satuan
            && (float) ($barang->ukuran_pcs ?? 0) > 0
        ) {
            return (float) $barang->ukuran_pcs;
        }

        return 1.0;
    }

    /**
     * Barang yang sudah punya pengajuan aktif (penanda "Tambahan" untuk usulan susulan).
     */
    private function ambilKodeBarangDenganPengajuanAktif(): Collection
    {
        return DB::table('detail_pengajuan_dosen as dpd')
            ->join('pengajuan_plp as pp', 'pp.id_pengajuan_plp', '=', 'dpd.id_pengajuan_plp')
            ->whereNotIn('pp.status', ['selesai', 'ditolak', 'ditolak_kalab'])
            ->distinct()
            ->pluck('dpd.kode_barang');
    }

    private function buatIdBaru(): string
    {
        $awalan = 'PPLP-' . now()->format('Y') . '-';
        $terakhir = PengajuanPlp::where('id_pengajuan_plp', 'like', $awalan . '%')
            ->lockForUpdate()
            ->max('id_pengajuan_plp');

        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    /**
     * stok_efektif = stok + pesanan berjalan - permintaan yang sudah tertampung.
     * Pengajuan berstatus `mencukupi` ikut mencadangkan permintaannya (pesan 0).
     *
     * @return array{pesan_berjalan: int, id_pengajuan_berjalan: array<int, string>, permintaan_tertampung: float, stok_efektif: float}
     */
    private function hitungStokEfektif(string $kodeBarang, int $stokFisik, float $faktorKonversi): array
    {
        $pengajuanTertaut = DB::table('pengajuan_plp as pp')
            ->whereIn('pp.status', [...self::STATUS_PESANAN_BERJALAN, self::STATUS_MENCUKUPI])
            ->whereExists(function (Builder $q) use ($kodeBarang): void {
                $q->selectRaw('1')
                    ->from('detail_pengajuan_dosen as dpd')
                    ->whereColumn('dpd.id_pengajuan_plp', 'pp.id_pengajuan_plp')
                    ->where('dpd.kode_barang', $kodeBarang);
            })
            ->select(['pp.id_pengajuan_plp', 'pp.pesan', 'pp.pesan_tambahan'])
            ->get();

        $jumlahPesan = fn (object $pp): int => (int) ($pp->pesan ?? 0) + (int) ($pp->pesan_tambahan ?? 0);

        $pesanBerjalan = (int) $pengajuanTertaut->sum($jumlahPesan);
        $idDipesan = $pengajuanTertaut
            ->filter(fn (object $pp): bool => $jumlahPesan($pp) > 0)
            ->pluck('id_pengajuan_plp')
            ->values()
            ->all();
        $idTertaut = $pengajuanTertaut->pluck('id_pengajuan_plp')->values()->all();

        $permintaanTertampung = 0.0;
        if ($idTertaut !== []) {
            $totalPakaiTertampung = (int) DB::table('detail_pengajuan_dosen')
                ->whereIn('id_pengajuan_plp', $idTertaut)
                ->where('kode_barang', $kodeBarang)
                ->sum('jumlah_diminta');
            $permintaanTertampung = $totalPakaiTertampung / $faktorKonversi;
        }

        return [
            'pesan_berjalan' => $pesanBerjalan,
            'id_pengajuan_berjalan' => $idDipesan,
            'permintaan_tertampung' => $permintaanTertampung,
            'stok_efektif' => (float) $stokFisik + $pesanBerjalan - $permintaanTertampung,
        ];
    }

    private function hitungKebutuhanDenganStokEfektif(
        float $totalBeli,
        int|float $toleransi,
        float $stokEfektif,
        int $minimum
    ): int {
        return max(0, (int) ceil(round(($totalBeli - $stokEfektif) + $minimum + $toleransi, 6)));
    }
}