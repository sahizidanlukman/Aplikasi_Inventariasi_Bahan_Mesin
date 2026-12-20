@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta" href="{{ route('kajur.rekap.export') }}">Export Laporan (.xlsx)</a>
@endsection

@section('content')
    {{-- 4 KARTU RINGKASAN REKAP --}}
    <div class="cards">
        <div>
            <span>Total Pengajuan Dosen</span>
            <strong>{{ str_pad((string) $summary['dosen'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Total Pengajuan PLP</span>
            <strong>{{ str_pad((string) $summary['plp'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Realisasi Pembelian</span>
            <strong>{{ str_pad((string) $summary['pembelian'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Catatan Stock Opname</span>
            <strong>{{ str_pad((string) $summary['opname'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    {{-- TAB NAVIGASI REKAP --}}
    <div class="tabs" role="tablist" aria-label="Tab Rekap Ketua Jurusan">
        <a href="{{ route('kajur.rekap', ['tab' => 'dosen']) }}" class="{{ $tab === 'dosen' ? 'on' : '' }}">
            Pengajuan Dosen <span class="badge">{{ $summary['dosen'] }}</span>
        </a>
        <a href="{{ route('kajur.rekap', ['tab' => 'plp']) }}" class="{{ $tab === 'plp' ? 'on' : '' }}">
            Pengajuan Pengadaan PLP <span class="badge">{{ $summary['plp'] }}</span>
        </a>
        <a href="{{ route('kajur.rekap', ['tab' => 'pembelian']) }}" class="{{ $tab === 'pembelian' ? 'on' : '' }}">
            Realisasi Pembelian <span class="badge">{{ $summary['pembelian'] }}</span>
        </a>
        <a href="{{ route('kajur.rekap', ['tab' => 'opname']) }}" class="{{ $tab === 'opname' ? 'on' : '' }}">
            Stock Opname <span class="badge">{{ $summary['opname'] }}</span>
        </a>
    </div>

    {{-- FORM PENCARIAN & FILTER STATUS --}}
    <form method="get" action="{{ route('kajur.rekap') }}" class="filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label for="rekap_q">Cari ID / Nama / Barang / Catatan</label>
            <input id="rekap_q" name="q" value="{{ $q }}" placeholder="Ketik kata kunci...">
        </div>
        <div>
            <label for="rekap_status">Filter Status</label>
            <select id="rekap_status" name="status">
                <option value="">Semua Status</option>
                @if($tab === 'dosen')
                    @foreach(['menunggu', 'disetujui', 'ditolak'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                @elseif($tab === 'plp')
                    @foreach(['menunggu', 'menunggu_kajur', 'disetujui', 'ditolak', 'dipesan', 'selesai'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                @elseif($tab === 'pembelian')
                    <option value="proses" @selected($status === 'proses')>Dalam Proses (Belum Diterima)</option>
                    <option value="diterima" @selected($status === 'diterima')>Sudah Diterima</option>
                @else
                    <option value="menunggu_cek_plp" @selected($status === 'menunggu_cek_plp')>Menunggu Cek PLP</option>
                    <option value="selesai" @selected($status === 'selesai')>Selesai Diverifikasi</option>
                @endif
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;align-items:center;gap:6px">
            <button type="submit" class="btn">Terapkan Filter</button>
            @if($q !== '' || $status !== '')
                <a class="reset" href="{{ route('kajur.rekap', ['tab' => $tab]) }}">Reset</a>
            @endif
        </div>
    </form>

    {{-- TAB 1: REKAP PENGAJUAN DOSEN --}}
    @if($tab === 'dosen')
        <div class="box">
            <h3>Rekap Pengajuan Kebutuhan Bahan oleh Dosen</h3>
            <p class="sum">Riwayat seluruh permintaan pemakaian dan usulan pengadaan 2 semester dari dosen pengampu.</p>

            @if($pengajuanDosens->isEmpty())
                <div class="empty">Tidak ada data pengajuan dosen yang sesuai filter.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Dosen Pengaju</th>
                            <th>Mata Kuliah &amp; Kelas</th>
                            <th>Jenis</th>
                            <th>Daftar Bahan</th>
                            <th>Status &amp; Tindak Lanjut</th>
                        </tr>
                        @foreach($pengajuanDosens as $pd)
                            @php
                                $chip = match ($pd->status) {
                                    'disetujui' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $pd->id_pengajuan_dosen }}</strong>
                                    <br><small class="muted">{{ $pd->tanggal_pengajuan }}</small>
                                </td>
                                <td>
                                    <strong>{{ $pd->dosen?->user?->nama ?? $pd->nip_dosen }}</strong>
                                    <br><small class="muted">NIP: {{ $pd->nip_dosen }}</small>
                                </td>
                                <td>
                                    <strong>{{ $pd->kode_matkul }}</strong> &mdash; {{ $pd->matkul?->nama ?? '-' }}
                                    <br><small class="muted">{{ $pd->kelas ? 'Kelas ' . $pd->kelas : '-' }}{{ $pd->sub_praktikum ? ' · ' . $pd->sub_praktikum : '' }}</small>
                                </td>
                                <td>
                                    <span class="chip {{ $pd->jenis_pengajuan === 'usulan_2smt' ? 'warn' : 'ok' }}">
                                        {{ $pd->jenis_pengajuan === 'usulan_2smt' ? 'Usulan 2 Smt' : 'Permintaan Pakai' }}
                                    </span>
                                    @if($pd->id_pengajuan_plp)
                                        <br><small class="muted">PLP: {{ $pd->id_pengajuan_plp }}</small>
                                    @endif
                                </td>
                                <td>
                                    <ul style="margin:0;padding-left:18px;font-size:12.5px">
                                        @forelse($pd->barangs as $brg)
                                            <li>{{ $brg->nama }} &mdash; <strong>{{ $brg->pivot->jumlah_diminta }} {{ $brg->satuan }}</strong></li>
                                        @empty
                                            <li class="muted">-</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td>
                                    <span class="chip {{ $chip }}">{{ strtoupper($pd->status) }}</span>
                                    @if($pd->keputusan)
                                        <div style="font-size:12px;margin-top:4px">
                                            {{ ucfirst($pd->keputusan) }} ({{ $pd->tanggal_keputusan ?? '-' }})
                                            @if($pd->plp?->user)
                                                <br><span class="muted">PLP: {{ $pd->plp->user->nama }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

    {{-- TAB 2: REKAP PENGAJUAN PENGADAAN PLP --}}
    @elseif($tab === 'plp')
        <div class="box">
            <h3>Rekap Pengajuan Pengadaan 2 Semester (PLP &rarr; Kalab &rarr; Kajur)</h3>
            <p class="sum">Memantau usulan pengadaan dari PLP, verifikasi Kepala Lab, keputusan akhir Ketua Jurusan, hingga realisasi pembelian.</p>

            @if($pengajuanPlps->isEmpty())
                <div class="empty">Tidak ada data pengajuan PLP yang sesuai filter.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>PLP Pengaju</th>
                            <th>Rincian Jumlah</th>
                            <th>Status &amp; Approval Kalab / Kajur</th>
                            <th>Catatan</th>
                        </tr>
                        @foreach($pengajuanPlps as $pp)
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
                                    <br><small class="muted">{{ $pp->tanggal_pengajuan }}</small>
                                </td>
                                <td>
                                    <strong>{{ $pp->plp?->user?->nama ?? $pp->nip_plp }}</strong>
                                    <br><small class="muted">{{ $pp->jenis_pengajuan }}</small>
                                </td>
                                <td>
                                    Stok saat itu: <strong>{{ $pp->stok_saat_itu ?? 0 }}</strong><br>
                                    Minimum baru: <strong>{{ $pp->minimum_baru ?? 0 }}</strong><br>
                                    Usulan pesan: <strong>{{ $pp->pesan ?? 0 }}</strong>
                                </td>
                                <td>
                                    <span class="chip {{ $chip }}">{{ strtoupper(str_replace('_', ' ', $pp->status)) }}</span>
                                    @if($pp->status_persetujuan)
                                        <div style="font-size:12px;margin-top:4px">
                                            Tahap: <strong>{{ ucwords(str_replace('_', ' ', (string) $pp->status_persetujuan)) }}</strong> ({{ $pp->tanggal_persetujuan ?? '-' }})
                                            @if($pp->kalab?->dosen?->user)
                                                <br><span class="muted">Kalab: {{ $pp->kalab->dosen->user->nama }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if($pp->status === 'menunggu_kajur')
                                        <div style="margin-top:6px">
                                            <a class="btn" style="padding:4px 10px;font-size:12px" href="{{ route('kajur.approval', ['status' => 'menunggu_kajur']) }}">
                                                Putuskan Sekarang
                                            </a>
                                        </div>
                                    @endif
                                    <div class="muted" style="font-size:12px;margin-top:4px">
                                        Pembelian tercatat: {{ $pp->pembelians_count }}
                                    </div>
                                </td>
                                <td style="max-width:280px;font-size:12.5px">
                                    {!! $pp->catatan ? nl2br(e($pp->catatan)) : '<span class="muted">-</span>' !!}
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

    {{-- TAB 3: REKAP REALISASI PEMBELIAN --}}
    @elseif($tab === 'pembelian')
        <div class="box">
            <h3>Rekap Realisasi Pembelian Pengadaan</h3>
            <p class="sum">Daftar transaksi pembelian bahan habis pakai yang dicatat PLP beserta tanggal penerimaannya di lab.</p>

            @if($pembelians->isEmpty())
                <div class="empty">Belum ada data realisasi pembelian yang tercatat.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID Pembelian</th>
                            <th>Rujukan Pengajuan PLP</th>
                            <th>PLP Pencatat</th>
                            <th>Daftar Barang Dibeli</th>
                            <th>Tanggal &amp; Status Terima</th>
                        </tr>
                        @foreach($pembelians as $pb)
                            <tr>
                                <td><strong>{{ $pb->id_pembelian }}</strong></td>
                                <td>{{ $pb->id_pengajuan_plp ?? '-' }}</td>
                                <td>{{ $pb->plp?->user?->nama ?? $pb->nip_plp }}</td>
                                <td>
                                    <ul style="margin:0;padding-left:18px;font-size:12.5px">
                                        @forelse($pb->barangs as $brg)
                                            <li>{{ $brg->nama }} &mdash; <strong>{{ $brg->pivot->jumlah_dibeli }} {{ $brg->pivot->satuan ?? $brg->satuan }}</strong></li>
                                        @empty
                                            <li class="muted">-</li>
                                        @endforelse
                                    </ul>
                                </td>
                                <td>
                                    <div style="font-size:12.5px">Beli: <strong>{{ $pb->tanggal_pembelian ?? '-' }}</strong></div>
                                    @if($pb->tanggal_diterima)
                                        <span class="chip ok" style="margin-top:4px">DITERIMA ({{ $pb->tanggal_diterima }})</span>
                                    @else
                                        <span class="chip warn" style="margin-top:4px">DALAM PROSES</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

    {{-- TAB 4: REKAP STOCK OPNAME --}}
    @else
        <div class="box">
            <h3>Rekap Stock Opname &amp; Cek Fisik Laboratorium</h3>
            <p class="sum">Riwayat pemeriksaan kesesuaian stok fisik di rak (Teknisi) dan hasil verifikasinya oleh PLP.</p>

            @if($opnames->isEmpty())
                <div class="empty">Tidak ada data stock opname yang sesuai filter.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Barang</th>
                            <th>Sistem vs Fisik</th>
                            <th>Petugas</th>
                            <th>Kondisi &amp; Status</th>
                        </tr>
                        @foreach($opnames as $op)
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
                                    Sistem: {{ $op->stok_sistem }}<br>
                                    Fisik: <strong>{{ $op->stok_fisik }}</strong><br>
                                    <small class="muted">Selisih: {{ $op->selisih }}</small>
                                </td>
                                <td>
                                    <div style="font-size:12.5px">Teknisi: {{ $op->teknisi?->user?->nama ?? ($op->nip_teknisi ?? '-') }}</div>
                                    <div style="font-size:12.5px" class="muted">PLP: {{ $op->plp?->user?->nama ?? 'Belum diverifikasi' }}</div>
                                </td>
                                <td>
                                    <span class="chip {{ $opChip }}">{{ strtoupper(str_replace('_', ' ', $op->status)) }}</span>
                                    <div style="font-size:12px;margin-top:4px">{{ $op->kondisi ?? '-' }}</div>
                                    @if($op->catatan_plp)
                                        <div style="font-size:12px" class="muted">Catatan PLP: {{ $op->catatan_plp }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
