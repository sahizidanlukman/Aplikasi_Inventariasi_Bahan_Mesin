<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\PengajuanPlp;
use App\Support\UiHelper;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananPengajuanPengadaan
{
    public const JENIS_USULAN_DOSEN = 'usulan_2smt';
    public const JENIS_PENGAJUAN_PLP = 'pengadaan_2smt';
    public const TOLERANSI_AWAL = 10;

    /**
     * Barang yang punya usulan dosen disetujui dan belum diajukan ke Kalab,
     * dikelompokkan per kode_barang.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilKandidat(): Collection
    {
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
                (float) self::TOLERANSI_AWAL,
                $infoBerjalan['stok_efektif'],
                (int) $pertama->minimum,
                'persen'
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
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilRiwayat(): Collection
    {
        $daftarPengajuan = PengajuanPlp::where('jenis_pengajuan', self::JENIS_PENGAJUAN_PLP)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp')
            ->limit(25)
            ->get();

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
        ];
    }

    /**
     * Rumus: ceil((total_beli - stok) + minimum + total_beli * toleransi%).
     *
     * @return array{0:int,1:int,2:int,3:int}
     */
    public function hitung(float $totalPermintaanBeli, float $toleransiPersen, int $stok, int $minimum): array
    {
        return UiHelper::kebutuhan(1, $totalPermintaanBeli, $toleransiPersen, $stok, $minimum);
    }

    public function ajukan(
        string $kodeBarang,
        float $toleransiNilai,
        int $minimumBaru,
        float $hargaSatuan,
        string $nipPlp,
        ?string $catatan = null,
        string $tipeToleransi = 'persen'
    ): PengajuanPlp {
        return DB::transaction(function () use ($kodeBarang, $toleransiNilai, $minimumBaru, $hargaSatuan, $nipPlp, $catatan, $tipeToleransi): PengajuanPlp {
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
            $faktorKonversi = $this->hitungFaktorKonversi($barang);
            $totalBeli = $totalPakai / $faktorKonversi;
            $infoBerjalan = $this->hitungStokEfektif($kodeBarang, (int) $barang->stok, $faktorKonversi);

            $jumlahPesan = $this->hitungKebutuhanDenganStokEfektif(
                $totalBeli,
                $toleransiNilai,
                $infoBerjalan['stok_efektif'],
                $minimumBaru,
                $tipeToleransi
            );

            $labelToleransi = $tipeToleransi === 'satuan'
                ? rtrim(rtrim(number_format($toleransiNilai, 2, '.', ''), '0'), '.') . ' ' . $barang->satuan
                : rtrim(rtrim(number_format($toleransiNilai, 2, '.', ''), '0'), '.') . '%';

            if ($jumlahPesan <= 0) {
                throw new DomainException("Stok {$barang->nama} sudah mencukupi kebutuhan, tidak perlu diajukan.");
            }

            $hariIni = now()->toDateString();

            $barang->update([
                'minimum' => $minimumBaru,
                'harga_satuan' => $hargaSatuan,
                'harga_diperbarui' => $hariIni,
            ]);

            $ringkasanHitungan = sprintf(
                '%s: %d %s (%.2f %s), tol %s, stok %d, min %d -> pesan %d %s',
                $barang->nama,
                $totalPakai,
                $barang->satuanPakai(),
                $totalBeli,
                $barang->satuan,
                $labelToleransi,
                (int) $barang->stok,
                $minimumBaru,
                $jumlahPesan,
                $barang->satuan
            );

            $catatanFinal = $catatan ? "{$ringkasanHitungan}. {$catatan}" : $ringkasanHitungan;

            $pengajuanPlp = PengajuanPlp::create([
                'id_pengajuan_plp' => $this->buatIdBaru(),
                'nip_plp' => $nipPlp,
                'nip_kalab' => null,
                'tanggal_pengajuan' => $hariIni,
                'jenis_pengajuan' => self::JENIS_PENGAJUAN_PLP,
                'minimum_baru' => $minimumBaru,
                'stok_saat_itu' => (int) $barang->stok,
                'pesan' => $jumlahPesan,
                'harga_satuan' => $hargaSatuan,
                'pesan_tambahan' => 0,
                'status' => 'menunggu',
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => $catatanFinal,
            ]);

            DB::table('detail_pengajuan_dosen')
                ->whereIn('id_pengajuan_dosen', $barisUsulan->pluck('id_pengajuan_dosen'))
                ->where('kode_barang', $kodeBarang)
                ->whereNull('id_pengajuan_plp')
                ->update(['id_pengajuan_plp' => $pengajuanPlp->id_pengajuan_plp]);

            return $pengajuanPlp;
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

    private function ambilKodeBarangDenganPengajuanAktif(): Collection
    {
        return DB::table('detail_pengajuan_dosen as dpd')
            ->join('pengajuan_plp as pp', 'pp.id_pengajuan_plp', '=', 'dpd.id_pengajuan_plp')
            ->whereNotIn('pp.status', ['selesai', 'ditolak', 'ditolak_kalab', 'mencukupi'])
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
     * @return array{pesan_berjalan: int, id_pengajuan_berjalan: array<int, string>, permintaan_tertampung: float, stok_efektif: float}
     */
    private function hitungStokEfektif(string $kodeBarang, int $stokFisik, float $faktorKonversi): array
    {
        $pengajuanBerjalan = DB::table('pengajuan_plp as pp')
            ->whereIn('pp.status', ['menunggu', 'menunggu_kajur', 'disetujui', 'dipesan'])
            ->whereExists(function (Builder $q) use ($kodeBarang): void {
                $q->selectRaw('1')
                    ->from('detail_pengajuan_dosen as dpd')
                    ->whereColumn('dpd.id_pengajuan_plp', 'pp.id_pengajuan_plp')
                    ->where('dpd.kode_barang', $kodeBarang);
            })
            ->select(['pp.id_pengajuan_plp', 'pp.pesan', 'pp.pesan_tambahan'])
            ->get();

        $pesanBerjalan = (int) $pengajuanBerjalan->sum(
            fn (object $pp): int => (int) ($pp->pesan ?? 0) + (int) ($pp->pesan_tambahan ?? 0)
        );
        $idBerjalan = $pengajuanBerjalan->pluck('id_pengajuan_plp')->values()->all();

        $permintaanTertampung = 0.0;
        if ($idBerjalan !== []) {
            $totalPakaiTertampung = (int) DB::table('detail_pengajuan_dosen')
                ->whereIn('id_pengajuan_plp', $idBerjalan)
                ->where('kode_barang', $kodeBarang)
                ->sum('jumlah_diminta');
            $permintaanTertampung = $totalPakaiTertampung / $faktorKonversi;
        }

        return [
            'pesan_berjalan' => $pesanBerjalan,
            'id_pengajuan_berjalan' => $idBerjalan,
            'permintaan_tertampung' => $permintaanTertampung,
            'stok_efektif' => (float) $stokFisik + $pesanBerjalan - $permintaanTertampung,
        ];
    }

    private function hitungKebutuhanDenganStokEfektif(
        float $totalBeli,
        float $toleransiNilai,
        float $stokEfektif,
        int $minimum,
        string $tipeToleransi
    ): int {
        $gagalPotong = $tipeToleransi === 'satuan'
            ? $toleransiNilai
            : $totalBeli * ($toleransiNilai / 100);

        return max(0, (int) ceil(round(($totalBeli - $stokEfektif) + $minimum + $gagalPotong, 6)));
    }
}
