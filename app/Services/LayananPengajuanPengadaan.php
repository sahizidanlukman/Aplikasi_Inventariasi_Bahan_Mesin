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
     * Barang yang punya usulan dosen disetujui dan belum diajukan ke Kalab.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilKandidat(): Collection
    {
        $baris = $this->kueriUsulanBelumDiajukan()
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->select([
                'b.kode_barang', 'b.nama', 'b.ukuran', 'b.satuan', 'b.stok', 'b.minimum',
                'pd.id_pengajuan_dosen', 'dpd.jumlah_diminta',
            ])
            ->orderBy('b.nama')
            ->get();

        return $baris->groupBy('kode_barang')->map(function (Collection $kelompok): array {
            $pertama = $kelompok->first();
            $totalPermintaan = (int) $kelompok->sum('jumlah_diminta');

            [, $pengajuan] = $this->hitung(
                $totalPermintaan,
                self::TOLERANSI_AWAL,
                (int) $pertama->stok,
                (int) $pertama->minimum
            );

            return [
                'kode_barang' => $pertama->kode_barang,
                'nama' => $pertama->nama,
                'ukuran' => $pertama->ukuran,
                'satuan' => $pertama->satuan,
                'stok' => (int) $pertama->stok,
                'minimum' => (int) $pertama->minimum,
                'total_permintaan' => $totalPermintaan,
                'jumlah_pengajuan_dosen' => $kelompok->pluck('id_pengajuan_dosen')->unique()->count(),
                'pesan_awal' => $pengajuan,
            ];
        })->values();
    }

    /**
     * @return Collection<int, PengajuanPlp>
     */
    public function ambilRiwayat(): Collection
    {
        return PengajuanPlp::with('pengajuanDosens.barangs')
            ->where('jenis_pengajuan', self::JENIS_PENGAJUAN_PLP)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp')
            ->limit(20)
            ->get();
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
            'ditolak' => (clone $dasar)->where('status', 'ditolak')->count(),
        ];
    }

    /**
     * Rumus: ceil((Total Permintaan - Sisa Stok) + Stok Minimum + Toleransi Gagal Potong).
     *
     * @return array{0:int,1:int,2:int,3:int} [kebutuhanKotor, pengajuan, totalPermintaan, gagalPotong]
     */
    public function hitung(int $totalPermintaan, float $toleransiPersen, int $stok, int $minimum): array
    {
        return UiHelper::kebutuhan($totalPermintaan, 1.0, $toleransiPersen, $stok, $minimum);
    }

    public function ajukan(
        string $kodeBarang,
        float $toleransiPersen,
        int $minimumBaru,
        ?string $catatanPlp,
        string $nipPlp
    ): PengajuanPlp {
        return DB::transaction(function () use ($kodeBarang, $toleransiPersen, $minimumBaru, $catatanPlp, $nipPlp) {
            $usulan = $this->kueriUsulanBelumDiajukan()
                ->where('dpd.kode_barang', $kodeBarang)
                ->lockForUpdate()
                ->get(['pd.id_pengajuan_dosen', 'dpd.jumlah_diminta']);

            if ($usulan->isEmpty()) {
                throw new DomainException('Tidak ada usulan dosen yang menunggu pengadaan untuk bahan ini (mungkin sudah diajukan).');
            }

            $barang = Barang::where('kode_barang', $kodeBarang)->lockForUpdate()->firstOrFail();
            $totalPermintaan = (int) $usulan->sum('jumlah_diminta');
            $stokSaatIni = (int) $barang->stok;

            [, $jumlahPesan] = $this->hitung($totalPermintaan, $toleransiPersen, $stokSaatIni, $minimumBaru);

            if ($jumlahPesan <= 0) {
                throw new DomainException("Stok {$barang->nama} sudah mencukupi, tidak perlu pengadaan.");
            }

            $catatan = "Pengadaan 2 semester {$barang->nama} ({$totalPermintaan} total permintaan"
                . " + toleransi gagal potong {$toleransiPersen}% + stok min {$minimumBaru} - sisa {$stokSaatIni})";
            if ($catatanPlp) {
                $catatan .= '. ' . $catatanPlp;
            }

            $pengajuanPlp = PengajuanPlp::create([
                'id_pengajuan_plp' => $this->buatIdBaru(),
                'nip_plp' => $nipPlp,
                'nip_kalab' => null,
                'tanggal_pengajuan' => now()->toDateString(),
                'jenis_pengajuan' => self::JENIS_PENGAJUAN_PLP,
                'minimum_baru' => $minimumBaru,
                'stok_saat_itu' => $stokSaatIni,
                'pesan' => $jumlahPesan,
                'status' => 'menunggu',
                'status_persetujuan' => null,
                'tanggal_persetujuan' => null,
                'catatan' => $catatan,
            ]);

            DB::table('pengajuan_dosen')
                ->whereIn('id_pengajuan_dosen', $usulan->pluck('id_pengajuan_dosen')->unique())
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
            ->whereNull('pd.id_pengajuan_plp');
    }

    private function buatIdBaru(): string
    {
        $awalan = 'PPLP-' . now()->format('Y') . '-';

        $terakhir = DB::table('pengajuan_plp')
            ->where('id_pengajuan_plp', 'like', $awalan . '%')
            ->lockForUpdate()
            ->max('id_pengajuan_plp');

        $urutan = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }
}