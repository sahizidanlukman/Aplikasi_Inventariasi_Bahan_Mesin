<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananRekapPlp
{
    public const PER_HALAMAN = 15;

    public const STATUS_DOSEN = ['menunggu', 'disetujui', 'ditolak'];
    public const STATUS_PLP = ['menunggu', 'menunggu_kajur', 'disetujui', 'ditolak', 'dipesan', 'selesai'];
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

        // Bahan dikaitkan lewat pengajuan dosen yang direkap pengajuan PLP ini.
        $barang = DB::table('pengajuan_dosen as pd')
            ->join('detail_pengajuan_dosen as dpd', 'dpd.id_pengajuan_dosen', '=', 'pd.id_pengajuan_dosen')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->whereIn('pd.id_pengajuan_plp', $hasil['data']->pluck('id_pengajuan_plp'))
            ->select('pd.id_pengajuan_plp', 'b.nama', 'b.satuan')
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
}