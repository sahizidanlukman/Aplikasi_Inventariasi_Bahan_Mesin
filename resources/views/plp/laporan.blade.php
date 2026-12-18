@extends('layouts.app')

@section('header_cta')
    <button type="button" class="btn head-cta" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="{{ route('plp.rekap') }}" class="btn sec head-cta">Rekap Pengajuan</a>
@endsection

@push('styles')
<style>
    @media print {
        .sidebar, .sb-toggle, .filter, .head-cta, .btn, .reset, .sb-overlay {
            display: none !important;
        }
        .shell {
            display: block !important;
        }
        main {
            padding: 0 !important;
            max-width: 100% !important;
        }
    }
</style>
@endpush

@section('content')
    <p class="sum">
        Laporan pengadaan bahan habis pakai laboratorium beserta rincian harga dan daftar bahan yang stoknya masih mencukupi.
    </p>

    <form method="get" action="{{ route('plp.laporan') }}" class="filter">
        <div>
            <label for="laporanDari">Dari Tanggal</label>
            <input id="laporanDari" type="date" name="dari" value="{{ $filter['dari'] }}">
        </div>
        <div>
            <label for="laporanSampai">Sampai Tanggal</label>
            <input id="laporanSampai" type="date" name="sampai" value="{{ $filter['sampai'] }}">
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Terapkan</button>
            <a href="{{ route('plp.laporan') }}" class="reset">Reset</a>
        </div>
    </form>

    <h2>Daftar Pengajuan Pengadaan ({{ $daftarPengajuan->count() }})</h2>

    @if ($daftarPengajuan->isEmpty())
        <div class="empty">Belum ada data pengajuan pengadaan pada rentang tanggal yang dipilih.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Satuan</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Dibutuhkan</th>
                        <th>Rencana Beli</th>
                        <th>Harga Satuan</th>
                        <th>Total Harga</th>
                        <th>Tahap</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarPengajuan as $baris)
                        @php
                            $chip = match ($baris['status']) {
                                'disetujui', 'selesai', 'mencukupi' => 'ok',
                                'ditolak', 'ditolak_kalab' => 'bad',
                                default => 'warn',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $baris['nama_barang'] }}</strong><br>
                                <small class="muted">{{ $baris['kode_barang'] }} &middot; {{ $baris['id_pengajuan_plp'] }}</small>
                            </td>
                            <td>{{ $baris['satuan'] }}</td>
                            <td>{{ $baris['stok'] }}</td>
                            <td>{{ $baris['minimum'] }}</td>
                            <td>{{ rtrim(rtrim(number_format($baris['dibutuhkan_beli'], 2, '.', ''), '0'), '.') }}</td>
                            <td><strong>{{ $baris['rencana_beli'] }}</strong></td>
                            <td>
                                {{ $baris['harga_satuan'] !== null ? 'Rp ' . number_format($baris['harga_satuan'], 0, ',', '.') : '-' }}
                            </td>
                            <td>
                                {{ $baris['total_harga'] !== null ? 'Rp ' . number_format($baris['total_harga'], 0, ',', '.') : '-' }}
                            </td>
                            <td><span class="chip {{ $chip }}">{{ strtoupper($baris['status']) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="7" style="text-align:right">Total Keseluruhan</th>
                        <th colspan="2">Rp {{ number_format($totalKeseluruhan, 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    <h2>Bahan Mencukupi (Informasi)</h2>

    @if ($daftarMencukupi->isEmpty())
        <div class="empty">Tidak ada usulan terbuka yang stoknya sudah mencukupi.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan</th>
                        <th>Satuan</th>
                        <th>Stok Saat Ini</th>
                        <th>Minimum</th>
                        <th>Dibutuhkan</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarMencukupi as $m)
                        <tr>
                            <td><strong>{{ $m['kode_barang'] }}</strong></td>
                            <td>{{ $m['nama'] }}</td>
                            <td>{{ $m['satuan'] }}</td>
                            <td>{{ $m['stok'] }}</td>
                            <td>{{ $m['minimum'] }}</td>
                            <td>{{ rtrim(rtrim(number_format($m['dibutuhkan_beli'], 2, '.', ''), '0'), '.') }}</td>
                            <td><span class="chip ok">Mencukupi, tidak perlu beli</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
