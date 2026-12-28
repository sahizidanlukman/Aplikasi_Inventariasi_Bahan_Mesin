<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananRekapPlp
{
    public const PER_HALAMAN = 15;

    public const STATUS_DOSEN = ['menunggu', 'disetujui', 'ditolak'];
    public const STATUS_PLP = [
        'menunggu',
        'menunggu_kajur',
        'ditolak_kalab',
        'disetujui',
        'ditolak',
        'mencukupi',
        'dipesan',
        'selesai',
        'dibatalkan',
    ];
    public const STATUS_PEMBELIAN = ['dipesan', 'selesai'];

    /**
     * @return array<string, array<string, int>>
     */
    public function ambilStatistik(): array
    {
        return [
            'dosen' => [
                'total' => DB::table('pengajuan_dosen')->count(),
                'menunggu' => DB::table('pengajuan_dosen')->where('status', 'menunggu')->count(),
                'disetujui' => DB::table('pengajuan_dosen')->where('status', 'disetujui')->count(),
                'ditolak' => DB::table('pengajuan_dosen')->where('status', 'ditolak')->count(),
            ],
            'plp' => [
                'total' => DB::table('pengajuan_plp')->count(),
                'menunggu' => DB::table('pengajuan_plp')->whereIn('status', ['menunggu', 'menunggu_kajur'])->count(),
                'disetujui' => DB::table('pengajuan_plp')->whereIn('status', ['disetujui', 'dipesan', 'selesai'])->count(),
                'ditolak' => DB::table('pengajuan_plp')->where('status', 'ditolak')->count(),
            ],
            'pembelian' => [
                'total' => DB::table('pembelian')->count(),
                'dipesan' => DB::table('pembelian')->whereNull('tanggal_diterima')->count(),
                'selesai' => DB::table('pembelian')->whereNotNull('tanggal_diterima')->count(),
            ],
        ];
    }

    /**
     * @param  array<string, string|null>  $filter
     * @return array{data: Collection<int, object>, total: int, halaman: int, jumlah_halaman: int}
     */
    public function rekapDosen(array $filter, int $halaman): array
    {
        $kueri = DB::table('pengajuan_dosen as pd')
            ->leftJoin('dosen as d', 'd.nip', '=', 'pd.nip_dosen')
            ->leftJoin('user as u', 'u.id_user', '=', 'd.id_user')
            ->leftJoin('master_matkul as mk', 'mk.kode', '=', 'pd.kode_matkul');

        $this->terapkanTanggal($kueri, 'pd.tanggal_pengajuan', $filter);
        $this->terapkanStatus($kueri, 'pd.status', $filter['status'] ?? null, self::STATUS_DOSEN);

        if ($cari = $filter['cari'] ?? null) {
            $kueri->where(function (Builder $q) use ($cari) {
                $q->where('pd.id_pengajuan_dosen', 'like', "%{$cari}%")
                    ->orWhere('u.nama', 'like', "%{$cari}%")
                    ->orWhere('mk.nama', 'like', "%{$cari}%");
            });
        }

        $hasil = $this->halamani(
            $kueri,
            $halaman,
            ['pd.*', 'u.nama as nama_dosen', 'mk.nama as nama_matkul'],
            'pd.tanggal_pengajuan',
            'pd.id_pengajuan_dosen'
        );

        $detail = DB::table('detail_pengajuan_dosen as dpd')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->whereIn('dpd.id_pengajuan_dosen', $hasil['data']->pluck('id_pengajuan_dosen'))
            ->select('dpd.id_pengajuan_dosen', 'dpd.jumlah_diminta', 'b.nama', 'b.satuan')
            ->get()
            ->groupBy('id_pengajuan_dosen');

        $hasil['data'] = $hasil['data']->map(function (object $baris) use ($detail): object {
            $baris->detail = $detail->get($baris->id_pengajuan_dosen, collect());

            return $baris;
        });

        return $hasil;
    }

    /**
     * @param  array<string, string|null>  $filter
     * @return array{data: Collection<int, object>, total: int, halaman: int, jumlah_halaman: int}
     */
    public function rekapPlp(array $filter, int $halaman): array
    {
        $kueri = DB::table('pengajuan_plp as pp');

        $this->terapkanTanggal($kueri, 'pp.tanggal_pengajuan', $filter);
        $this->terapkanStatus($kueri, 'pp.status', $filter['status'] ?? null, self::STATUS_PLP);

        if ($cari = $filter['cari'] ?? null) {
            $kueri->where(function (Builder $q) use ($cari) {
                $q->where('pp.id_pengajuan_plp', 'like', "%{$cari}%")
                    ->orWhere('pp.catatan', 'like', "%{$cari}%");
            });
        }

        $hasil = $this->halamani($kueri, $halaman, ['pp.*'], 'pp.tanggal_pengajuan', 'pp.id_pengajuan_plp');

        // Bahan dikaitkan lewat detail_pengajuan_dosen.id_pengajuan_plp.
        $barang = DB::table('detail_pengajuan_dosen as dpd')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->whereIn('dpd.id_pengajuan_plp', $hasil['data']->pluck('id_pengajuan_plp'))
            ->select('dpd.id_pengajuan_plp', 'b.nama', 'b.satuan')
            ->distinct()
            ->get()
            ->groupBy('id_pengajuan_plp');

        $hasil['data'] = $hasil['data']->map(function (object $baris) use ($barang): object {
            $baris->barang = $barang->get($baris->id_pengajuan_plp, collect());

            return $baris;
        });

        return $hasil;
    }

    /**
     * @param  array<string, string|null>  $filter
     * @return array{data: Collection<int, object>, total: int, halaman: int, jumlah_halaman: int}
     */
    public function rekapPembelian(array $filter, int $halaman): array
    {
        $kueri = DB::table('pembelian as pm')
            ->join('pengajuan_plp as pp', 'pp.id_pengajuan_plp', '=', 'pm.id_pengajuan_plp');

        $this->terapkanTanggal($kueri, 'pm.tanggal_pembelian', $filter);

        $status = $filter['status'] ?? null;
        if (in_array($status, self::STATUS_PEMBELIAN, true)) {
            $status === 'selesai'
                ? $kueri->whereNotNull('pm.tanggal_diterima')
                : $kueri->whereNull('pm.tanggal_diterima');
        }

        if ($cari = $filter['cari'] ?? null) {
            $kueri->where(function (Builder $q) use ($cari) {
                $q->where('pm.id_pembelian', 'like', "%{$cari}%")
                    ->orWhere('pm.id_pengajuan_plp', 'like', "%{$cari}%")
                    ->orWhereExists(function (Builder $sub) use ($cari) {
                        $sub->selectRaw('1')
                            ->from('detail_pembelian as dp')
                            ->join('barang as b', 'b.kode_barang', '=', 'dp.kode_barang')
                            ->whereColumn('dp.id_pembelian', 'pm.id_pembelian')
                            ->where('b.nama', 'like', "%{$cari}%");
                    });
            });
        }

        $hasil = $this->halamani($kueri, $halaman, ['pm.*', 'pp.pesan'], 'pm.tanggal_pembelian', 'pm.id_pembelian');

        $detail = DB::table('detail_pembelian as dp')
            ->join('barang as b', 'b.kode_barang', '=', 'dp.kode_barang')
            ->whereIn('dp.id_pembelian', $hasil['data']->pluck('id_pembelian'))
            ->select('dp.id_pembelian', 'dp.jumlah_dibeli', 'dp.satuan', 'b.nama')
            ->get()
            ->groupBy('id_pembelian');

        $hasil['data'] = $hasil['data']->map(function (object $baris) use ($detail): object {
            $baris->detail = $detail->get($baris->id_pembelian, collect());

            return $baris;
        });

        return $hasil;
    }

    /**
     * @param  array<string, string|null>  $filter
     */
    private function terapkanTanggal(Builder $kueri, string $kolom, array $filter): void
    {
        if (! empty($filter['dari'])) {
            $kueri->whereDate($kolom, '>=', $filter['dari']);
        }
        if (! empty($filter['sampai'])) {
            $kueri->whereDate($kolom, '<=', $filter['sampai']);
        }
    }

    /**
     * @param  array<int, string>  $statusValid
     */
    private function terapkanStatus(Builder $kueri, string $kolom, ?string $status, array $statusValid): void
    {
        if ($status !== null && in_array($status, $statusValid, true)) {
            $kueri->where($kolom, $status);
        }
    }

    /**
     * @param  array<int, string>  $kolomPilih
     * @return array{data: Collection<int, object>, total: int, halaman: int, jumlah_halaman: int}
     */
    private function halamani(Builder $kueri, int $halaman, array $kolomPilih, string $urutTanggal, string $urutId): array
    {
        $total = (clone $kueri)->count();
        $jumlahHalaman = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, $halaman), $jumlahHalaman);

        $data = $kueri
            ->select($kolomPilih)
            ->orderByDesc($urutTanggal)
            ->orderByDesc($urutId)
            ->offset(($halaman - 1) * self::PER_HALAMAN)
            ->limit(self::PER_HALAMAN)
            ->get();

        return [
            'data' => $data,
            'total' => $total,
            'halaman' => $halaman,
            'jumlah_halaman' => $jumlahHalaman,
        ];
    }

    /**
     * Data untuk halaman Laporan Pengadaan (/plp/laporan).
     *
     * @param  array<string, string|null>  $filter
     * @return array{daftar_pengajuan: Collection<int, array<string, mixed>>, total_keseluruhan: float, daftar_mencukupi: Collection<int, array<string, mixed>>}
     */
    public function laporanPengadaan(array $filter): array
    {
        $statusMenunggu = ['menunggu', 'menunggu_kajur'];
        $statusDisetujui = ['disetujui', 'dipesan', 'selesai'];
        $statusDitolak = ['ditolak', 'ditolak_kalab'];

        $filterStatus = (string) ($filter['status'] ?? 'aktif');

        $kueri = DB::table('pengajuan_plp as pp')
            ->where('pp.jenis_pengajuan', 'pengadaan_2smt')
            ->orderByDesc('pp.tanggal_pengajuan')
            ->orderByDesc('pp.id_pengajuan_plp');

        $this->terapkanTanggal($kueri, 'pp.tanggal_pengajuan', $filter);

        if ($filterStatus === 'menunggu') {
            $kueri->whereIn('pp.status', $statusMenunggu);
        } elseif ($filterStatus === 'disetujui') {
            $kueri->whereIn('pp.status', $statusDisetujui);
        } elseif ($filterStatus === 'ditolak') {
            $kueri->whereIn('pp.status', $statusDitolak);
        } elseif ($filterStatus !== 'semua') {
            $kueri->whereIn('pp.status', array_merge($statusMenunggu, $statusDisetujui));
        }

        $pengajuans = $kueri->get();

        $detail = DB::table('detail_pengajuan_dosen as dpd')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->whereIn('dpd.id_pengajuan_plp', $pengajuans->pluck('id_pengajuan_plp'))
            ->select([
                'dpd.id_pengajuan_plp',
                'b.kode_barang',
                'b.nama',
                'b.satuan',
                'b.satuan_pakai',
                'b.ukuran_pcs',
                'b.stok',
                'b.minimum',
                'dpd.jumlah_diminta',
            ])
            ->get()
            ->groupBy('id_pengajuan_plp');

        $subtotalMenunggu = 0.0;
        $subtotalDisetujui = 0.0;
        $totalDitolak = 0.0;
        $jumlahTanpaHarga = 0;

        $daftarPengajuan = $pengajuans->map(function (object $pp) use (
            $detail,
            $statusMenunggu,
            $statusDisetujui,
            $statusDitolak,
            &$subtotalMenunggu,
            &$subtotalDisetujui,
            &$totalDitolak,
            &$jumlahTanpaHarga
        ): array {
            $barisDetail = $detail->get($pp->id_pengajuan_plp, collect());
            $pertama = $barisDetail->first();
            if (! $pertama && preg_match('/\(([A-Z0-9\-]+)\)/', (string) ($pp->catatan ?? ''), $m)) {
                $pertama = DB::table('barang')
                    ->where('kode_barang', $m[1])
                    ->select(['kode_barang', 'nama', 'satuan', 'satuan_pakai', 'ukuran_pcs', 'stok', 'minimum'])
                    ->first();
            }
            $totalPakai = (int) $barisDetail->sum('jumlah_diminta');
            $faktor = ($pertama && ! empty($pertama->satuan_pakai) && $pertama->satuan_pakai !== $pertama->satuan && (float) ($pertama->ukuran_pcs ?? 0) > 0)
                ? (float) $pertama->ukuran_pcs
                : 1.0;
            $dibutuhkanBeli = $totalPakai / $faktor;

            $pesan = (int) ($pp->pesan ?? 0);
            $tambahan = (int) ($pp->pesan_tambahan ?? 0);
            $rencanaBeli = $pesan + $tambahan;
            $hargaSatuan = $pp->harga_satuan !== null ? (float) $pp->harga_satuan : null;
            $totalHarga = $hargaSatuan !== null ? $rencanaBeli * $hargaSatuan : null;

            if ($hargaSatuan === null) {
                $jumlahTanpaHarga++;
            }

            if ($totalHarga !== null) {
                if (in_array($pp->status, $statusMenunggu, true)) {
                    $subtotalMenunggu += $totalHarga;
                } elseif (in_array($pp->status, $statusDisetujui, true)) {
                    $subtotalDisetujui += $totalHarga;
                } elseif (in_array($pp->status, $statusDitolak, true)) {
                    $totalDitolak += $totalHarga;
                }
            }

            return [
                'id_pengajuan_plp' => $pp->id_pengajuan_plp,
                'tanggal_pengajuan' => $pp->tanggal_pengajuan,
                'nama_barang' => $pertama->nama ?? '-',
                'kode_barang' => $pertama->kode_barang ?? '-',
                'satuan' => $pertama->satuan ?? 'unit',
                'stok' => (int) ($pertama->stok ?? 0),
                'minimum' => (int) ($pertama->minimum ?? 0),
                'dibutuhkan_beli' => $dibutuhkanBeli,
                'rencana_beli' => $rencanaBeli,
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $totalHarga,
                'status' => $pp->status,
            ];
        });

        $totalKeseluruhan = $subtotalMenunggu + $subtotalDisetujui;

        $usulanTerbuka = DB::table('detail_pengajuan_dosen as dpd')
            ->join('pengajuan_dosen as pd', 'pd.id_pengajuan_dosen', '=', 'dpd.id_pengajuan_dosen')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->where('pd.status', 'disetujui')
            ->where('pd.jenis_pengajuan', 'usulan_2smt')
            ->whereNull('dpd.id_pengajuan_plp')
            ->select([
                'b.kode_barang',
                'b.nama',
                'b.satuan',
                'b.satuan_pakai',
                'b.ukuran_pcs',
                'b.stok',
                'b.minimum',
                'dpd.jumlah_diminta',
            ])
            ->get()
            ->groupBy('kode_barang');

        $daftarMencukupi = $usulanTerbuka->map(function (Collection $kelompok): ?array {
            $pertama = $kelompok->first();
            $totalPakai = (int) $kelompok->sum('jumlah_diminta');
            $faktor = (! empty($pertama->satuan_pakai) && $pertama->satuan_pakai !== $pertama->satuan && (float) ($pertama->ukuran_pcs ?? 0) > 0)
                ? (float) $pertama->ukuran_pcs
                : 1.0;
            $totalBeli = $totalPakai / $faktor;
            [, $kebutuhan] = \App\Support\UiHelper::kebutuhan(1, $totalBeli, 10, (int) $pertama->stok, (int) $pertama->minimum);

            if ($kebutuhan > 0) {
                return null;
            }

            return [
                'kode_barang' => $pertama->kode_barang,
                'nama' => $pertama->nama,
                'satuan' => $pertama->satuan,
                'stok' => (int) $pertama->stok,
                'minimum' => (int) $pertama->minimum,
                'dibutuhkan_beli' => $totalBeli,
            ];
        })->filter()->values();

        return [
            'daftar_pengajuan' => $daftarPengajuan,
            'subtotal_menunggu' => $subtotalMenunggu,
            'subtotal_disetujui' => $subtotalDisetujui,
            'total_ditolak' => $totalDitolak,
            'total_keseluruhan' => $totalKeseluruhan,
            'jumlah_tanpa_harga' => $jumlahTanpaHarga,
            'daftar_mencukupi' => $daftarMencukupi,
        ];
    }
}