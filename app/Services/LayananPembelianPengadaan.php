<?php

namespace App\Services;

use App\Models\PengajuanPlp;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananPembelianPengadaan
{
    /**
     * Pengajuan PLP yang sudah disetujui final oleh Ketua Jurusan (Kajur) dan belum dibuat pembeliannya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilSiapDibeli(): Collection
    {
        return PengajuanPlp::where('status', 'disetujui')
            ->whereRaw('(COALESCE(pesan, 0) + COALESCE(pesan_tambahan, 0)) > 0')
            ->whereDoesntHave('pembelians')
            ->orderBy('tanggal_persetujuan')
            ->orderBy('id_pengajuan_plp')
            ->get()
            ->map(function (PengajuanPlp $pengajuan): array {
                $barangs = $this->kumpulkanBarang($pengajuan);
                $pesan = (int) ($pengajuan->pesan ?? 0);
                $tambahan = (int) ($pengajuan->pesan_tambahan ?? 0);
                $jumlahTotal = $pesan + $tambahan;
                $hargaSatuan = $pengajuan->harga_satuan !== null ? (float) $pengajuan->harga_satuan : null;

                return [
                    'id_pengajuan_plp' => $pengajuan->id_pengajuan_plp,
                    'tanggal_persetujuan' => $pengajuan->tanggal_persetujuan,
                    'pesan' => $pesan,
                    'pesan_tambahan' => $tambahan,
                    'jumlah_total' => $jumlahTotal,
                    'harga_satuan' => $hargaSatuan,
                    'total_harga' => $hargaSatuan !== null ? $jumlahTotal * $hargaSatuan : null,
                    'catatan' => $pengajuan->catatan,
                    'barang' => $barangs->map(fn (array $b): array => [
                        'kode_barang' => $b['kode_barang'],
                        'nama' => $b['nama'],
                        'ukuran' => $b['ukuran'],
                        'satuan' => $b['satuan'],
                        'jumlah_awal' => $barangs->count() === 1 ? $jumlahTotal : $b['total_diminta'],
                    ])->values()->all(),
                ];
            })
            ->values();
    }

    /**
     * Pembelian yang sudah dipesan tapi barangnya belum diterima.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilSedangDipesan(): Collection
    {
        return $this->ambilPembelian(belumDiterima: true);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilRiwayat(): Collection
    {
        return $this->ambilPembelian(belumDiterima: false, batas: 15);
    }

    /**
     * @return array<string, int>
     */
    public function ambilStatistik(int $jumlahSiapDibeli, int $jumlahDipesan): array
    {
        return [
            'siap_dibeli' => $jumlahSiapDibeli,
            'dipesan' => $jumlahDipesan,
            'selesai' => DB::table('pembelian')->whereNotNull('tanggal_diterima')->count(),
        ];
    }

    /**
     * @param  array<string, array{jumlah_dibeli: int|string, satuan: string}>  $item  [kode_barang => data]
     */
    public function buatPembelian(string $idPengajuanPlp, string $nipPlp, string $tanggalPembelian, array $item): string
    {
        return DB::transaction(function () use ($idPengajuanPlp, $nipPlp, $tanggalPembelian, $item) {
            $pengajuan = PengajuanPlp::with('pengajuanDosens.barangs')
                ->where('id_pengajuan_plp', $idPengajuanPlp)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pengajuan->status !== 'disetujui') {
                throw new DomainException("Pengajuan {$idPengajuanPlp} belum disetujui final oleh Ketua Jurusan (Kajur) atau sudah diproses (status: {$pengajuan->status}).");
            }

            if (DB::table('pembelian')->where('id_pengajuan_plp', $idPengajuanPlp)->exists()) {
                throw new DomainException("Pengajuan {$idPengajuanPlp} sudah memiliki data pembelian.");
            }

            $kodeValid = $this->kumpulkanBarang($pengajuan)->pluck('kode_barang')->all();
            if ($kodeValid === []) {
                throw new DomainException("Pengajuan {$idPengajuanPlp} tidak terhubung ke bahan apa pun.");
            }

            foreach ($kodeValid as $kode) {
                if (! isset($item[$kode]) || (int) $item[$kode]['jumlah_dibeli'] <= 0) {
                    throw new DomainException("Jumlah dibeli untuk bahan {$kode} wajib diisi.");
                }
            }

            $idPembelian = $this->buatIdBaru();

            DB::table('pembelian')->insert([
                'id_pembelian' => $idPembelian,
                'id_pengajuan_plp' => $idPengajuanPlp,
                'nip_plp' => $nipPlp,
                'tanggal_pembelian' => $tanggalPembelian,
                'tanggal_diterima' => null,
            ]);

            // Hanya bahan yang memang bagian dari pengajuan ini yang disimpan.
            foreach ($kodeValid as $kode) {
                DB::table('detail_pembelian')->insert([
                    'id_pembelian' => $idPembelian,
                    'kode_barang' => $kode,
                    'jumlah_dibeli' => (int) $item[$kode]['jumlah_dibeli'],
                    'satuan' => $item[$kode]['satuan'],
                ]);
            }

            $pengajuan->update(['status' => 'dipesan']);

            return $idPembelian;
        });
    }

    public function tandaiDiterima(string $idPembelian, string $tanggalDiterima): void
    {
        DB::transaction(function () use ($idPembelian, $tanggalDiterima) {
            $pembelian = DB::table('pembelian')
                ->where('id_pembelian', $idPembelian)
                ->lockForUpdate()
                ->first();

            if (! $pembelian) {
                throw new DomainException("Pembelian {$idPembelian} tidak ditemukan.");
            }

            if ($pembelian->tanggal_diterima !== null) {
                throw new DomainException("Pembelian {$idPembelian} sudah ditandai diterima.");
            }

            if ($tanggalDiterima < $pembelian->tanggal_pembelian) {
                throw new DomainException('Tanggal diterima tidak boleh lebih awal dari tanggal pembelian.');
            }

            DB::table('pembelian')
                ->where('id_pembelian', $idPembelian)
                ->update(['tanggal_diterima' => $tanggalDiterima]);

            $detailPembelian = DB::table('detail_pembelian')
                ->where('id_pembelian', $idPembelian)
                ->get();

            foreach ($detailPembelian as $item) {
                DB::table('barang')
                    ->where('kode_barang', $item->kode_barang)
                    ->increment('stok', (int) $item->jumlah_dibeli);
            }

            PengajuanPlp::where('id_pengajuan_plp', $pembelian->id_pengajuan_plp)
                ->update(['status' => 'selesai']);
        });
    }

    /**
     * Bahan unik dari semua pengajuan dosen yang direkap oleh satu pengajuan PLP.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function kumpulkanBarang(PengajuanPlp $pengajuan): Collection
    {
        $hasil = DB::table('detail_pengajuan_dosen as dpd')
            ->join('barang as b', 'b.kode_barang', '=', 'dpd.kode_barang')
            ->where('dpd.id_pengajuan_plp', $pengajuan->id_pengajuan_plp)
            ->select([
                'b.kode_barang',
                'b.nama',
                'b.ukuran',
                'b.satuan',
                'dpd.jumlah_diminta',
            ])
            ->get()
            ->groupBy('kode_barang')
            ->map(fn (Collection $kelompok): array => [
                'kode_barang' => $kelompok->first()->kode_barang,
                'nama' => $kelompok->first()->nama,
                'ukuran' => $kelompok->first()->ukuran,
                'satuan' => $kelompok->first()->satuan,
                'total_diminta' => (int) $kelompok->sum('jumlah_diminta'),
            ])
            ->values();

        if ($hasil->isEmpty() && preg_match('/\(([A-Z0-9\-]+)\)/', (string) ($pengajuan->catatan ?? ''), $m)) {
            $b = DB::table('barang')->where('kode_barang', $m[1])->first();
            if ($b) {
                return collect([[
                    'kode_barang' => $b->kode_barang,
                    'nama' => $b->nama,
                    'ukuran' => $b->ukuran,
                    'satuan' => $b->satuan,
                    'total_diminta' => (int) ($pengajuan->pesan ?? 0) + (int) ($pengajuan->pesan_tambahan ?? 0),
                ]]);
            }
        }

        return $hasil;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function ambilPembelian(bool $belumDiterima, ?int $batas = null): Collection
    {
        $kueri = DB::table('pembelian as pm')
            ->join('pengajuan_plp as pp', 'pp.id_pengajuan_plp', '=', 'pm.id_pengajuan_plp')
            ->select('pm.*', 'pp.pesan', 'pp.status as status_pengajuan', 'pp.harga_satuan')
            ->orderByDesc('pm.tanggal_pembelian')
            ->orderByDesc('pm.id_pembelian');

        $belumDiterima
            ? $kueri->whereNull('pm.tanggal_diterima')
            : $kueri->whereNotNull('pm.tanggal_diterima');

        if ($batas !== null) {
            $kueri->limit($batas);
        }

        $daftar = $kueri->get();

        $detail = DB::table('detail_pembelian as dp')
            ->join('barang as b', 'b.kode_barang', '=', 'dp.kode_barang')
            ->whereIn('dp.id_pembelian', $daftar->pluck('id_pembelian'))
            ->select('dp.id_pembelian', 'dp.kode_barang', 'dp.jumlah_dibeli', 'dp.satuan', 'b.nama')
            ->get()
            ->groupBy('id_pembelian');

        return $daftar->map(function (object $pm) use ($detail): array {
            $detailBaris = $detail->get($pm->id_pembelian, collect());
            $hargaSatuan = $pm->harga_satuan !== null ? (float) $pm->harga_satuan : null;
            $totalUnit = (int) $detailBaris->sum('jumlah_dibeli');

            return [
                'id_pembelian' => $pm->id_pembelian,
                'id_pengajuan_plp' => $pm->id_pengajuan_plp,
                'tanggal_pembelian' => $pm->tanggal_pembelian,
                'tanggal_diterima' => $pm->tanggal_diterima,
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $hargaSatuan !== null ? $totalUnit * $hargaSatuan : null,
                'detail' => $detailBaris,
            ];
        })->values();
    }

    private function buatIdBaru(): string
    {
        $awalan = 'PMB-' . now()->format('Y') . '-';

        $terakhir = DB::table('pembelian')
            ->where('id_pembelian', 'like', $awalan . '%')
            ->lockForUpdate()
            ->max('id_pembelian');

        $urutan = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }
}