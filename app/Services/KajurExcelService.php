<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\StockOpname;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class KajurExcelService
{
    /**
     * Membuat file .xlsx sementara di storage/app/temp_excel dengan header tema Kajur (#2D3A4A).
     *
     * @param  array<int, array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sheets
     */
    private function createXlsxFile(array $sheets, string $prefix = 'laporan_kajur'): string
    {
        $tempDir = storage_path('app/temp_excel');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }

        $filePath = $tempDir . DIRECTORY_SEPARATOR . $prefix . '_' . uniqid('', true) . '.xlsx';

        $writer = new XlsxWriter();
        $writer->openToFile($filePath);

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: 'FFFFFF',
            backgroundColor: '2D3A4A',
        );

        foreach ($sheets as $index => $sheetDef) {
            if ($index > 0) {
                $writer->addNewSheetAndMakeItCurrent();
            }

            $writer->getCurrentSheet()->setName($sheetDef['name']);
            $writer->addRow(Row::fromValuesWithStyle($sheetDef['headers'], $headerStyle));

            foreach ($sheetDef['rows'] as $rowValues) {
                $writer->addRow(Row::fromValues($rowValues));
            }
        }

        $writer->close();

        return $filePath;
    }

    /**
     * Export khusus data Stok Bahan Laboratorium beserta lokasi Area -> Lemari -> Rak.
     */
    public function buildExportStok(): string
    {
        return $this->createXlsxFile([
            $this->sheetStokBahan(),
        ], 'laporan_stok_kajur');
    }

    /**
     * Export Laporan Lengkap Ketua Jurusan (5 Sheet: Stok, Pengajuan Dosen, Pengajuan PLP, Pembelian, Stock Opname).
     */
    public function buildExportLaporanLengkap(): string
    {
        return $this->createXlsxFile([
            $this->sheetStokBahan(),
            $this->sheetPengajuanDosen(),
            $this->sheetPengajuanPlp(),
            $this->sheetPembelian(),
            $this->sheetStockOpname(),
        ], 'laporan_lengkap_kajur');
    }

    /**
     * @return array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function sheetStokBahan(): array
    {
        $barangs = Barang::with('kategori')
            ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok < minimum THEN 1 ELSE 2 END')
            ->orderBy('nama')
            ->get();

        $penempatans = DB::table('penempatan_rak as pr')
            ->leftJoin('area as a', 'a.id_area', '=', 'pr.id_area')
            ->leftJoin('lemari as l', function ($join) {
                $join->on('l.id_area', '=', 'pr.id_area')
                    ->on('l.nomor_lemari', '=', 'pr.nomor_lemari');
            })
            ->select(
                'pr.kode_barang',
                'pr.id_area',
                'a.nama_area',
                'pr.nomor_lemari',
                'l.nama_lemari',
                'pr.nomor_rak',
                'pr.jumlah_di_rak'
            )
            ->orderBy('pr.id_area')
            ->orderBy('pr.nomor_lemari')
            ->orderBy('pr.nomor_rak')
            ->get()
            ->groupBy('kode_barang');

        $rows = [];
        foreach ($barangs as $brg) {
            $status = (int) $brg->stok <= 0
                ? 'Habis'
                : ($brg->isLowStock() ? 'Menipis' : 'Aman');

            $lokasis = $penempatans->get($brg->kode_barang, collect());
            $lokasiText = $lokasis->isEmpty()
                ? 'Belum ditempatkan'
                : $lokasis->map(function ($l) use ($brg) {
                    $area = $l->nama_area ?? $l->id_area;
                    $lemari = $l->nama_lemari ?? $l->nomor_lemari;

                    return "{$area} > {$lemari} > Rak {$l->nomor_rak} ({$l->jumlah_di_rak} {$brg->satuan})";
                })->implode('; ');

            $rows[] = [
                $brg->kode_barang,
                $brg->nama,
                $brg->kategori?->nama_kategori ?? $brg->kode_kategori,
                $brg->ukuran ?? '',
                $brg->spesifikasi ?? '',
                $brg->satuan,
                (int) $brg->stok,
                (int) $brg->minimum,
                $status,
                $lokasiText,
                $brg->lab,
            ];
        }

        return [
            'name' => 'Stok_Bahan',
            'headers' => ['Kode Barang', 'Nama Bahan', 'Kategori', 'Ukuran', 'Spesifikasi', 'Satuan', 'Stok', 'Minimum', 'Status', 'Lokasi Area/Lemari/Rak', 'Lab'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function sheetPengajuanDosen(): array
    {
        $items = PengajuanDosen::with(['dosen.user', 'matkul', 'barangs', 'plp.user'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_dosen')
            ->get();

        $rows = [];
        foreach ($items as $pd) {
            $daftarBahan = $pd->barangs
                ->map(fn ($b) => "{$b->nama} ({$b->pivot->jumlah_diminta} {$b->satuan})")
                ->implode('; ');

            $rows[] = [
                $pd->id_pengajuan_dosen,
                (string) $pd->tanggal_pengajuan,
                $pd->dosen?->user?->nama ?? $pd->nip_dosen,
                $pd->kode_matkul,
                $pd->matkul?->nama ?? '',
                $pd->kelas ?? '',
                $pd->sub_praktikum ?? '',
                $pd->jenis_pengajuan === 'usulan_2smt' ? 'Usulan 2 Semester' : 'Permintaan Pakai',
                $daftarBahan,
                strtoupper((string) $pd->status),
                $pd->keputusan ?? '',
                $pd->plp?->user?->nama ?? '',
                $pd->id_pengajuan_plp ?? '',
            ];
        }

        return [
            'name' => 'Pengajuan_Dosen',
            'headers' => ['ID Pengajuan', 'Tanggal', 'Dosen Pengaju', 'Kode Matkul', 'Mata Kuliah', 'Kelas', 'Sub Praktikum', 'Jenis', 'Daftar Bahan', 'Status', 'Keputusan PLP', 'PLP Peninjau', 'ID Pengajuan PLP'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function sheetPengajuanPlp(): array
    {
        $items = PengajuanPlp::with(['plp.user', 'kalab.dosen.user'])
            ->withCount('pembelians')
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp')
            ->get();

        $rows = [];
        foreach ($items as $pp) {
            $rows[] = [
                $pp->id_pengajuan_plp,
                (string) $pp->tanggal_pengajuan,
                $pp->plp?->user?->nama ?? $pp->nip_plp,
                $pp->jenis_pengajuan ?? '',
                (int) ($pp->stok_saat_itu ?? 0),
                (int) ($pp->minimum_baru ?? 0),
                (int) ($pp->pesan ?? 0),
                strtoupper(str_replace('_', ' ', (string) $pp->status)),
                ucwords(str_replace('_', ' ', (string) ($pp->status_persetujuan ?? ''))),
                (string) ($pp->tanggal_persetujuan ?? ''),
                $pp->kalab?->dosen?->user?->nama ?? '',
                (int) $pp->pembelians_count,
                $pp->catatan ?? '',
            ];
        }

        return [
            'name' => 'Pengajuan_PLP',
            'headers' => ['ID Pengajuan PLP', 'Tanggal', 'PLP Pengaju', 'Jenis', 'Stok Saat Itu', 'Minimum Baru', 'Usulan Pesan', 'Status', 'Keputusan Kalab', 'Tgl Persetujuan', 'Kalab', 'Jml Pembelian', 'Catatan'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function sheetPembelian(): array
    {
        $items = Pembelian::with(['plp.user', 'barangs'])
            ->orderByDesc('tanggal_pembelian')
            ->orderByDesc('id_pembelian')
            ->get();

        $rows = [];
        foreach ($items as $pb) {
            $daftarBarang = $pb->barangs
                ->map(fn ($b) => "{$b->nama} ({$b->pivot->jumlah_dibeli} " . ($b->pivot->satuan ?? $b->satuan) . ')')
                ->implode('; ');

            $rows[] = [
                $pb->id_pembelian,
                $pb->id_pengajuan_plp ?? '',
                $pb->plp?->user?->nama ?? $pb->nip_plp,
                (string) ($pb->tanggal_pembelian ?? ''),
                (string) ($pb->tanggal_diterima ?? ''),
                $pb->tanggal_diterima ? 'DITERIMA' : 'DALAM PROSES',
                $daftarBarang,
            ];
        }

        return [
            'name' => 'Pembelian',
            'headers' => ['ID Pembelian', 'ID Pengajuan PLP', 'PLP Pencatat', 'Tgl Pembelian', 'Tgl Diterima', 'Status Terima', 'Daftar Barang Dibeli'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    private function sheetStockOpname(): array
    {
        $items = StockOpname::with(['barang', 'teknisi.user', 'plp.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname')
            ->get();

        $rows = [];
        foreach ($items as $op) {
            $rows[] = [
                $op->id_opname,
                (string) $op->tanggal_opname,
                $op->kode_barang,
                $op->barang?->nama ?? '',
                (int) $op->stok_sistem,
                (int) $op->stok_fisik,
                (int) $op->selisih,
                $op->kondisi ?? '',
                $op->teknisi?->user?->nama ?? ($op->nip_teknisi ?? ''),
                $op->plp?->user?->nama ?? '',
                strtoupper(str_replace('_', ' ', (string) $op->status)),
                $op->catatan ?? '',
                $op->catatan_plp ?? '',
            ];
        }

        return [
            'name' => 'Stock_Opname',
            'headers' => ['ID Opname', 'Tanggal', 'Kode Barang', 'Nama Barang', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Kondisi', 'Teknisi', 'PLP Verifikator', 'Status', 'Catatan Teknisi', 'Catatan PLP'],
            'rows' => $rows,
        ];
    }
}
