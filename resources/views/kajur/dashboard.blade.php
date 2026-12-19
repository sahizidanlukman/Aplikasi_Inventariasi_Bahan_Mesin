@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta" href="{{ route('kajur.approval') }}">
        Approval Final{{ $kpi['pengajuan_menunggu_kajur'] > 0 ? ' (' . $kpi['pengajuan_menunggu_kajur'] . ')' : '' }}
    </a>
@endsection

@section('content')
    @if($kpi['pengajuan_menunggu_kajur'] > 0)
        <div class="flash warn" role="status">
            Ada <strong>{{ $kpi['pengajuan_menunggu_kajur'] }} pengajuan pengadaan</strong> yang sudah disetujui Kepala Lab dan menunggu keputusan final Anda untuk dibeli atau ditolak.
            <a href="{{ route('kajur.approval', ['status' => 'menunggu_kajur']) }}" style="color:inherit;font-weight:800;text-decoration:underline;margin-left:6px">
                Tinjau &amp; Putuskan Sekarang &rarr;
            </a>
        </div>
    @endif

    {{-- 4 KARTU KPI UTAMA --}}
    <div class="cards">
        <div>
            <span>Total Jenis Bahan Lab</span>
            <strong>{{ str_pad((string) $kpi['total_barang'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Bahan Stok &lt; Minimum</span>
            <strong style="{{ $kpi['stok_kritis'] > 0 ? 'color:var(--bad)' : '' }}">
                {{ str_pad((string) $kpi['stok_kritis'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
        <div>
            <span>Menunggu Keputusan Kajur</span>
            <strong style="{{ $kpi['pengajuan_menunggu_kajur'] > 0 ? 'color:var(--warn)' : '' }}">
                {{ str_pad((string) $kpi['pengajuan_menunggu_kajur'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
        <div>
            <span>Realisasi Pembelian</span>
            <strong>{{ str_pad((string) $kpi['pembelian_total'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    {{-- RINGKASAN AKTIVITAS LINTAS MODUL --}}
    <div class="box" style="margin-bottom:18px">
        <h3>Ringkasan Operasional &amp; Persetujuan Lab Fabrikasi</h3>
        <p class="sum">
            Ketua Jurusan berperan sebagai <strong>penentu akhir (decision maker)</strong> persetujuan pembelian pengadaan (Dosen &rarr; PLP &rarr; Kalab &rarr; Kajur) sekaligus memantau seluruh stok lab.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px">
            <span class="chip {{ $kpi['stok_habis'] > 0 ? 'bad' : 'ok' }}">Stok Habis (0): {{ $kpi['stok_habis'] }} item</span>
            <span class="chip ok">Pengajuan Dosen: {{ $kpi['pengajuan_dosen'] }}</span>
            <span class="chip {{ $kpi['pengajuan_menunggu_kalab'] > 0 ? 'warn' : 'ok' }}">Di Kalab: {{ $kpi['pengajuan_menunggu_kalab'] }}</span>
            <span class="chip {{ $kpi['pengajuan_menunggu_kajur'] > 0 ? 'warn' : 'ok' }}">Menunggu Kajur: {{ $kpi['pengajuan_menunggu_kajur'] }}</span>
            <span class="chip ok">Total Pengajuan PLP: {{ $kpi['pengajuan_plp_total'] }}</span>
            <span class="chip {{ $kpi['opname_menunggu'] > 0 ? 'warn' : 'ok' }}">Opname Menunggu Cek PLP: {{ $kpi['opname_menunggu'] }}</span>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
            <a class="btn" href="{{ route('kajur.approval') }}">Approval Final Pengadaan</a>
            <a class="btn sec" href="{{ route('kajur.stok') }}">Pantau Semua Stok Lab</a>
            <a class="btn sec" href="{{ route('kajur.rekap') }}">Buka Rekap Pengajuan &amp; Beli</a>
            <a class="btn sec" href="{{ route('kajur.rekap.export') }}">Export Laporan Excel (.xlsx)</a>
            <a class="btn sec" href="{{ route('dosen.pengajuan') }}">Menu Dosen Pengampu</a>
        </div>
    </div>

    <div class="grid2">
        {{-- KIRI: BARANG STOK DI BAWAH MINIMUM --}}
        <div class="box">
            <h3>Bahan Perlu Perhatian (Stok &lt; Minimum)</h3>
            <p class="sum">Daftar bahan prioritas yang stoknya berada di bawah batas aman.</p>

            @if($barangKritis->isEmpty())
                <div class="empty">Seluruh stok bahan lab saat ini berada pada batas aman.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>Bahan</th>
                            <th>Stok / Min</th>
                            <th>Status</th>
                        </tr>
                        @foreach($barangKritis as $brg)
                            @php
                                $isHabis = (int) $brg->stok <= 0;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $brg->nama }}</strong>
                                    <br><small class="muted">{{ $brg->kode_barang }} &middot; {{ $brg->kategori?->nama_kategori ?? '-' }}</small>
                                </td>
                                <td>
                                    <strong>{{ $brg->stok }}</strong> / {{ $brg->minimum }} {{ $brg->satuan }}
                                </td>
                                <td>
                                    <span class="chip {{ $isHabis ? 'bad' : 'warn' }}">
                                        {{ $isHabis ? 'Habis' : 'Menipis' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

        {{-- KANAN: PENGAJUAN PENGADAAN PLP TERBARU --}}
        <div class="box">
            <h3>Pengajuan Pengadaan PLP Terbaru</h3>
            <p class="sum">Pantauan usulan pengadaan 2 semester dari PLP serta status persetujuan Kalab.</p>

            @if($pengajuanTerbaru->isEmpty())
                <div class="empty">Belum ada pengajuan pengadaan dari PLP.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Usulan Pesan</th>
                            <th>Status</th>
                        </tr>
                        @foreach($pengajuanTerbaru as $pp)
                            @php
                                $chip = match ($pp->status) {
                                    'disetujui', 'selesai' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $pp->id_pengajuan_plp }}</strong>
                                    <br><small class="muted">{{ $pp->tanggal_pengajuan }} &middot; {{ $pp->plp?->user?->nama ?? '-' }}</small>
                                </td>
                                <td><strong>{{ $pp->pesan ?? 0 }}</strong> unit</td>
                                <td>
                                    <span class="chip {{ $chip }}">{{ strtoupper(str_replace('_', ' ', $pp->status)) }}</span>
                                    @if($pp->status === 'menunggu_kajur')
                                        <br><a href="{{ route('kajur.approval', ['status' => 'menunggu_kajur']) }}" style="font-size:12px;font-weight:700">Putuskan &rarr;</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- STOCK OPNAME TERBARU --}}
    <div class="box" style="margin-top:18px">
        <h3>Aktivitas Stock Opname Terbaru</h3>
        <p class="sum">Catatan pengecekan fisik bahan oleh Teknisi dan status verifikasinya oleh PLP.</p>

        @if($opnameTerbaru->isEmpty())
            <div class="empty">Belum ada catatan stock opname.</div>
        @else
            <div class="tablewrap">
                <table>
                    <tr>
                        <th>ID &amp; Tanggal</th>
                        <th>Barang</th>
                        <th>Sistem vs Fisik</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                    @foreach($opnameTerbaru as $op)
                        @php
                            $opChip = $op->status === 'selesai' ? 'ok' : 'warn';
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $op->id_opname }}</strong>
                                <br><small class="muted">{{ $op->tanggal_opname }}</small>
                            </td>
                            <td>
                                <strong>{{ $op->barang?->nama ?? $op->kode_barang }}</strong>
                                <br><small class="muted">{{ $op->kode_barang }}</small>
                            </td>
                            <td>
                                Sistem: {{ $op->stok_sistem }} &middot; Fisik: <strong>{{ $op->stok_fisik }}</strong>
                                <br><small class="muted">Selisih: {{ $op->selisih }}</small>
                            </td>
                            <td>{{ $op->kondisi ?? '-' }}</td>
                            <td><span class="chip {{ $opChip }}">{{ strtoupper(str_replace('_', ' ', $op->status)) }}</span></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
@endsection