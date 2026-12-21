<?php

namespace App\Services;

use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananCekBarangPlp
{
    public const JENIS_VALID = ['pemasukan', 'pengeluaran'];

    /**
     * @return Collection<int, object>
     */
    public function ambilOpnameMenunggu(): Collection
    {
        $daftar = $this->kueriOpname()
            ->where('so.status', 'menunggu_cek_plp')
            ->orderBy('so.tanggal_opname')
            ->orderBy('so.id_opname')
            ->get();

        return $this->lengkapiRincianOpname($daftar);
    }

    /**
     * @return Collection<int, object>
     */
    public function ambilRiwayatOpname(int $batas = 10): Collection
    {
        $daftar = $this->kueriOpname()
            ->whereIn('so.status', ['terverifikasi', 'ditolak'])
            ->orderByDesc('so.tanggal_opname')
            ->orderByDesc('so.id_opname')
            ->limit($batas)
            ->get();

        return $this->lengkapiRincianOpname($daftar);
    }

    /**
     * @param  Collection<int, object>  $daftar
     * @return Collection<int, object>
     */
    private function lengkapiRincianOpname(Collection $daftar): Collection
    {
        return $daftar->map(function (object $opname): object {
            $opnameSebelumnya = DB::table('stock_opname')
                ->where('kode_barang', $opname->kode_barang)
                ->where('status', 'terverifikasi')
                ->where(function (Builder $q) use ($opname): void {
                    $q->where('tanggal_opname', '<', $opname->tanggal_opname)
                        ->orWhere(function (Builder $q2) use ($opname): void {
                            $q2->where('tanggal_opname', '=', $opname->tanggal_opname)
                                ->where('id_opname', '<', $opname->id_opname);
                        });
                })
                ->orderByDesc('tanggal_opname')
                ->orderByDesc('id_opname')
                ->first();

            $tanggalBatasBawah = $opnameSebelumnya?->tanggal_opname;

            $kueriMasuk = DB::table('detail_pemasukan as dm')
                ->join('pemasukan as p', 'p.id_pemasukan', '=', 'dm.id_pemasukan')
                ->where('dm.kode_barang', $opname->kode_barang)
                ->where('p.tanggal_masuk', '<=', $opname->tanggal_opname);

            if ($tanggalBatasBawah !== null) {
                $kueriMasuk->where('p.tanggal_masuk', '>', $tanggalBatasBawah);
            }

            $masuk = (int) $kueriMasuk->sum('dm.jumlah_masuk');

            $kueriKeluar = DB::table('detail_pengeluaran as dk')
                ->join('pengeluaran as p', 'p.id_pengeluaran', '=', 'dk.id_pengeluaran')
                ->where('dk.kode_barang', $opname->kode_barang)
                ->where('p.tanggal_keluar', '<=', $opname->tanggal_opname);

            if ($tanggalBatasBawah !== null) {
                $kueriKeluar->where('p.tanggal_keluar', '>', $tanggalBatasBawah);
            }

            $keluar = (int) (clone $kueriKeluar)->sum('dk.jumlah_keluar');
            $gagalPotong = (int) (clone $kueriKeluar)->sum('dk.gagal_potong');

            $perkiraan = $opnameSebelumnya === null;
            $stokAwal = $perkiraan
                ? ((int) $opname->stok_sistem - $masuk + $keluar)
                : (int) $opnameSebelumnya->stok_fisik;

            $hitungan = $stokAwal + $masuk - $keluar;

            $opname->stok_awal = $stokAwal;
            $opname->stok_awal_perkiraan = $perkiraan;
            $opname->jumlah_masuk = $masuk;
            $opname->jumlah_keluar = $keluar;
            $opname->gagal_potong = $gagalPotong;
            $opname->hitungan = $hitungan;
            $opname->hitungan_berbeda = $hitungan !== (int) $opname->stok_sistem;
            $opname->ringkasan_hitungan = "{$stokAwal} awal + {$masuk} masuk - {$keluar} keluar = {$hitungan}";

            return $opname;
        });
    }

    /**
     * @return Collection<int, object>
     */
    public function ambilPemasukanBelumDicek(): Collection
    {
        $daftar = DB::table('pemasukan as p')
            ->leftJoin('teknisi as t', 't.nip', '=', 'p.nip_teknisi')
            ->leftJoin('user as u', 'u.id_user', '=', 't.id_user')
            ->where(fn ($q) => $q->whereNull('p.dicek_plp')->orWhere('p.dicek_plp', 0))
            ->orderBy('p.tanggal_masuk')
            ->orderBy('p.id_pemasukan')
            ->select('p.*', 'u.nama as nama_teknisi')
            ->get();

        $detail = DB::table('detail_pemasukan as d')
            ->join('barang as b', 'b.kode_barang', '=', 'd.kode_barang')
            ->whereIn('d.id_pemasukan', $daftar->pluck('id_pemasukan'))
            ->select('d.id_pemasukan', 'd.kode_barang', 'd.jumlah_masuk', 'b.nama', 'b.satuan')
            ->get()
            ->groupBy('id_pemasukan');

        return $daftar->map(function (object $baris) use ($detail): object {
            $baris->detail = $detail->get($baris->id_pemasukan, collect());

            return $baris;
        })->values();
    }

    /**
     * @return Collection<int, object>
     */
    public function ambilPengeluaranBelumDicek(): Collection
    {
        $daftar = DB::table('pengeluaran as p')
            ->leftJoin('teknisi as t', 't.nip', '=', 'p.nip_teknisi')
            ->leftJoin('user as u', 'u.id_user', '=', 't.id_user')
            ->where(fn ($q) => $q->whereNull('p.dicek_plp')->orWhere('p.dicek_plp', 0))
            ->orderBy('p.tanggal_keluar')
            ->orderBy('p.id_pengeluaran')
            ->select('p.*', 'u.nama as nama_teknisi')
            ->get();

        $detail = DB::table('detail_pengeluaran as d')
            ->join('barang as b', 'b.kode_barang', '=', 'd.kode_barang')
            ->whereIn('d.id_pengeluaran', $daftar->pluck('id_pengeluaran'))
            ->select('d.id_pengeluaran', 'd.kode_barang', 'd.jumlah_keluar', 'd.gagal_potong', 'b.nama', 'b.satuan')
            ->get()
            ->groupBy('id_pengeluaran');

        return $daftar->map(function (object $baris) use ($detail): object {
            $baris->detail = $detail->get($baris->id_pengeluaran, collect());

            return $baris;
        })->values();
    }

    /**
     * @return array<string, int>
     */
    public function ambilStatistik(): array
    {
        return [
            'opname' => DB::table('stock_opname')->where('status', 'menunggu_cek_plp')->count(),
            'pemasukan' => $this->kueriBelumDicek('pemasukan')->count(),
            'pengeluaran' => $this->kueriBelumDicek('pengeluaran')->count(),
        ];
    }

    public function verifikasiOpname(string $idOpname, string $nipPlp, ?string $catatanPlp, bool $timpaStok): void
    {
        DB::transaction(function () use ($idOpname, $nipPlp, $catatanPlp, $timpaStok) {
            $opname = $this->kunciOpnameMenunggu($idOpname);

            $barang = DB::table('barang')
                ->where('kode_barang', $opname->kode_barang)
                ->lockForUpdate()
                ->first();

            if (! $barang) {
                throw new DomainException("Bahan {$opname->kode_barang} pada opname {$idOpname} tidak ditemukan.");
            }

            if ((int) $barang->stok !== (int) $opname->stok_sistem && ! $timpaStok) {
                throw new DomainException(
                    "Stok {$barang->nama} sekarang {$barang->stok}, berbeda dari stok sistem saat opname ({$opname->stok_sistem}). "
                    . 'Centang "Tetap sesuaikan" jika yakin stok fisik yang benar.'
                );
            }

            DB::table('stock_opname')->where('id_opname', $idOpname)->update([
                'nip_plp' => $nipPlp,
                'status' => 'terverifikasi',
                'catatan_plp' => $catatanPlp,
            ]);

            DB::table('barang')
                ->where('kode_barang', $opname->kode_barang)
                ->update(['stok' => (int) $opname->stok_fisik]);
        });
    }

    public function tolakOpname(string $idOpname, string $nipPlp, string $catatanPlp): void
    {
        DB::transaction(function () use ($idOpname, $nipPlp, $catatanPlp) {
            $this->kunciOpnameMenunggu($idOpname);

            DB::table('stock_opname')->where('id_opname', $idOpname)->update([
                'nip_plp' => $nipPlp,
                'status' => 'ditolak',
                'catatan_plp' => $catatanPlp,
            ]);
        });
    }

    public function konfirmasi(string $jenis, string $id): void
    {
        [$tabel, $kunci] = $this->petaJenis($jenis);

        $terubah = $this->kueriBelumDicek($tabel)->where($kunci, $id)->update(['dicek_plp' => 1]);

        if ($terubah === 0) {
            throw new DomainException("Data {$id} sudah dikonfirmasi atau tidak ditemukan.");
        }
    }

    public function konfirmasiSemua(string $jenis): int
    {
        [$tabel] = $this->petaJenis($jenis);

        return $this->kueriBelumDicek($tabel)->update(['dicek_plp' => 1]);
    }

    /**
     * @return array{0:string,1:string} [tabel, kolom kunci]
     */
    private function petaJenis(string $jenis): array
    {
        return match ($jenis) {
            'pemasukan' => ['pemasukan', 'id_pemasukan'],
            'pengeluaran' => ['pengeluaran', 'id_pengeluaran'],
            default => throw new DomainException('Jenis data tidak dikenal.'),
        };
    }

    private function kueriBelumDicek(string $tabel): Builder
    {
        return DB::table($tabel)->where(fn ($q) => $q->whereNull('dicek_plp')->orWhere('dicek_plp', 0));
    }

    private function kueriOpname(): Builder
    {
        return DB::table('stock_opname as so')
            ->join('barang as b', 'b.kode_barang', '=', 'so.kode_barang')
            ->leftJoin('teknisi as t', 't.nip', '=', 'so.nip_teknisi')
            ->leftJoin('user as u', 'u.id_user', '=', 't.id_user')
            ->select(
                'so.*',
                'b.nama as nama_barang',
                'b.ukuran',
                'b.satuan',
                'b.stok as stok_sekarang',
                'u.nama as nama_teknisi'
            );
    }

    private function kunciOpnameMenunggu(string $idOpname): object
    {
        $opname = DB::table('stock_opname')->where('id_opname', $idOpname)->lockForUpdate()->first();

        if (! $opname) {
            throw new DomainException("Opname {$idOpname} tidak ditemukan.");
        }

        if ($opname->status !== 'menunggu_cek_plp') {
            throw new DomainException("Opname {$idOpname} sudah diproses sebelumnya (status: {$opname->status}).");
        }

        return $opname;
    }
}