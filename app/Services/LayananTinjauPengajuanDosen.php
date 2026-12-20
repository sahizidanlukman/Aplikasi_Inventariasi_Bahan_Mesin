<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\PengajuanDosen;
use DomainException;
use Illuminate\Support\Facades\DB;

class LayananTinjauPengajuanDosen
{
    public const STATUS_VALID = ['menunggu', 'disetujui', 'ditolak'];

    /**
     * @return array{daftar: \Illuminate\Database\Eloquent\Collection, statistik: array<string,int>}
     */
    public function ambilDaftar(string $status): array
    {
        $query = PengajuanDosen::with(['dosen.user', 'matkul', 'barangs']);

        if (in_array($status, self::STATUS_VALID, true)) {
            $query->where('status', $status);
        }

        // Yang menunggu: terlama dulu (FIFO). Lainnya: terbaru dulu.
        $query->orderBy('tanggal_pengajuan', $status === 'menunggu' ? 'asc' : 'desc');

        return [
            'daftar' => $query->get(),
            'statistik' => [
                'menunggu' => PengajuanDosen::where('status', 'menunggu')->count(),
                'disetujui' => PengajuanDosen::where('status', 'disetujui')->count(),
                'ditolak' => PengajuanDosen::where('status', 'ditolak')->count(),
                'total' => PengajuanDosen::count(),
            ],
        ];
    }

    /**
     * @param  array<string, int|string|null>  $minimumBaru  [kode_barang => minimum baru]
     */
    public function terima(string $idPengajuan, string $nipPlp, ?string $catatan, array $minimumBaru = []): PengajuanDosen
    {
        return DB::transaction(function () use ($idPengajuan, $nipPlp, $catatan, $minimumBaru) {
            $pengajuan = $this->kunciPengajuanMenunggu($idPengajuan);

            $pengajuan->update([
                'nip_plp' => $nipPlp,
                'status' => 'disetujui',
                'keputusan' => 'diterima',
                'alasan_ditolak' => null,
                'tanggal_keputusan' => now()->toDateString(),
                'catatan' => $catatan,
            ]);

            // Hanya barang yang memang ada di pengajuan ini yang boleh diubah minimumnya.
            $kodeValid = $pengajuan->barangs->pluck('kode_barang')->all();
            foreach ($minimumBaru as $kodeBarang => $nilai) {
                if ($nilai === null || $nilai === '' || ! in_array($kodeBarang, $kodeValid, true)) {
                    continue;
                }
                Barang::where('kode_barang', $kodeBarang)->update(['minimum' => (int) $nilai]);
            }

            return $pengajuan;
        });
    }

    public function terimaSemua(string $nipPlp): int
    {
        return DB::transaction(function () use ($nipPlp): int {
            $daftarMenunggu = PengajuanDosen::where('status', 'menunggu')
                ->lockForUpdate()
                ->get();

            if ($daftarMenunggu->isEmpty()) {
                return 0;
            }

            $tanggal = now()->toDateString();

            PengajuanDosen::whereIn('id_pengajuan_dosen', $daftarMenunggu->pluck('id_pengajuan_dosen'))
                ->update([
                    'nip_plp' => $nipPlp,
                    'status' => 'disetujui',
                    'keputusan' => 'diterima',
                    'alasan_ditolak' => null,
                    'tanggal_keputusan' => $tanggal,
                ]);

            return $daftarMenunggu->count();
        });
    }

    private function kunciPengajuanMenunggu(string $idPengajuan): PengajuanDosen
    {
        $pengajuan = PengajuanDosen::with('barangs')
            ->where('id_pengajuan_dosen', $idPengajuan)
            ->lockForUpdate()
            ->firstOrFail();

        if ($pengajuan->status !== 'menunggu') {
            throw new DomainException("Pengajuan {$idPengajuan} sudah diputuskan sebelumnya (status: {$pengajuan->status}).");
        }

        return $pengajuan;
    }
}