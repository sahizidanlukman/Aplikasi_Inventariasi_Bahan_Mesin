@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta" href="{{ route('kalab.approval') }}">Ke Halaman Approval</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>Pengajuan Dosen (Total)</span>
            <strong>{{ str_pad((string) $summary['dosen_total'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Dosen Menunggu PLP</span>
            <strong>{{ str_pad((string) $summary['dosen_menunggu'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Pengajuan PLP Menunggu Kalab</span>
            <strong>{{ str_pad((string) $summary['plp_menunggu'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Barang Stok &lt; Minimum</span>
            <strong>{{ str_pad((string) $summary['low_stock'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Tab Monitoring Pengajuan">
        <a href="{{ route('kalab.monitoring', ['tab' => 'dosen']) }}" class="{{ $tab === 'dosen' ? 'on' : '' }}">
            Pengajuan Dosen <span class="badge">{{ $summary['dosen_total'] }}</span>
        </a>
        <a href="{{ route('kalab.monitoring', ['tab' => 'plp']) }}" class="{{ $tab === 'plp' ? 'on' : '' }}">
            Pengajuan Pengadaan PLP <span class="badge">{{ $summary['plp_total'] }}</span>
        </a>
        <a href="{{ route('kalab.peringatan') }}">
            Lihat Peringatan Stok &lt; Minimum <span class="badge">{{ $summary['low_stock'] }}</span>
        </a>
    </div>

    <form method="get" action="{{ route('kalab.monitoring') }}" class="filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label for="mon_q">Cari ID / Nama / Mata Kuliah / Catatan</label>
            <input id="mon_q" name="q" value="{{ $q }}" placeholder="Ketik kata kunci...">
        </div>
        <div>
            <label for="mon_status">Filter Status</label>
            <select id="mon_status" name="status">
                <option value="">Semua Status</option>
                @if($tab === 'dosen')
                    @foreach(['menunggu', 'disetujui', 'ditolak'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                @else
                    @foreach(['menunggu', 'menunggu_kajur', 'disetujui', 'ditolak', 'dipesan', 'selesai'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                @endif
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;align-items:center;gap:6px">
            <button type="submit" class="btn">Terapkan Filter</button>
            @if($q !== '' || $status !== '')
                <a class="reset" href="{{ route('kalab.monitoring', ['tab' => $tab]) }}">Reset</a>
            @endif
        </div>
    </form>

    @if($tab === 'dosen')
        <div class="box">
            <h3>Daftar Pengajuan Kebutuhan Bahan oleh Dosen</h3>
            <p class="sum">Memantau seluruh permintaan pemakaian dan usulan 2 semester dari dosen pengampu serta tindak lanjutnya oleh PLP.</p>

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
                            <th>Daftar Barang</th>
                            <th>Status &amp; Keputusan</th>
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
                                    @if($pd->jenis_pengajuan === 'penelitian')
                                        <strong>Penelitian Pribadi Dosen</strong>
                                        @if($pd->sub_praktikum)
                                            <br><small class="muted">Topik: {{ $pd->sub_praktikum }}</small>
                                        @endif
                                    @else
                                        <strong>{{ $pd->kode_matkul ?? '-' }}</strong> &mdash; {{ $pd->matkul?->nama ?? '-' }}
                                        <br><small class="muted">
                                            {{ $pd->kelas ? 'Kelas ' . $pd->kelas : '-' }}
                                            {{ $pd->sub_praktikum ? ' · ' . $pd->sub_praktikum : '' }}
                                        </small>
                                        @if($pd->jml_mhs)
                                            <br><small class="muted">Jumlah mahasiswa: <strong>{{ $pd->jml_mhs }} mhs</strong></small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $jenisLabelMon = match ($pd->jenis_pengajuan) {
                                            'penelitian' => 'Penelitian Pribadi',
                                            'usulan_2smt' => 'Usulan 2 Smt',
                                            default => 'Permintaan Praktikum',
                                        };
                                    @endphp
                                    <span class="chip {{ $pd->jenis_pengajuan === 'usulan_2smt' ? 'warn' : 'ok' }}">
                                        {{ $jenisLabelMon }}
                                    </span>
                                    @if($pd->id_pengajuan_plp)
                                        <br><small class="muted">PLP: {{ $pd->id_pengajuan_plp }}</small>
                                    @endif
                                </td>
                                <td>
                                    <ul style="margin:0;padding-left:18px;font-size:12.5px">
                                        @foreach($pd->barangs as $brg)
                                            @php
                                                $unitTampil = $brg->satuanPakai();
                                                $perMhsItem = ($pd->jenis_pengajuan !== 'penelitian' && $pd->jml_mhs && $pd->jml_mhs > 0)
                                                    ? round($brg->pivot->jumlah_diminta / $pd->jml_mhs, 2)
                                                    : null;
                                            @endphp
                                            <li>
                                                {{ $brg->nama }} &mdash; <strong>{{ $brg->pivot->jumlah_diminta }} {{ $unitTampil }}</strong>
                                                @if($perMhsItem !== null)
                                                    <br><small class="muted">({{ rtrim(rtrim(number_format($perMhsItem, 2, '.', ''), '0'), '.') }} {{ $unitTampil }}/mhs &times; {{ $pd->jml_mhs }} mhs)</small>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>
                                    <span class="chip {{ $chip }}">{{ strtoupper($pd->status) }}</span>
                                    @if($pd->keputusan)
                                        <div style="font-size:12px;margin-top:4px">
                                            {{ ucfirst($pd->keputusan) }} ({{ $pd->tanggal_keputusan ?? '-' }})
                                            @if($pd->plp?->user)
                                                <br><span class="muted">oleh {{ $pd->plp->user->nama }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if($pd->alasan_ditolak)
                                        <div style="font-size:12px;color:var(--bad);margin-top:4px">Alasan: {{ $pd->alasan_ditolak }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @else
        <div class="box">
            <h3>Daftar Pengajuan Pengadaan 2 Semester oleh PLP</h3>
            <p class="sum">Memantau status pengajuan pengadaan PLP mulai dari pengajuan, approval Kalab, hingga realisasi pembelian.</p>

            @if($pengajuanPlps->isEmpty())
                <div class="empty">Tidak ada data pengajuan PLP yang sesuai filter.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>PLP Pengaju</th>
                            <th>Stok / Minimum / Pesan</th>
                            <th>Status &amp; Persetujuan</th>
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
                                            Tahap: <strong>{{ ucwords(str_replace('_', ' ', (string) $pp->status_persetujuan)) }}</strong>
                                            ({{ $pp->tanggal_persetujuan ?? '-' }})
                                        </div>
                                    @endif
                                    <div class="muted" style="font-size:12px;margin-top:4px">
                                        Pembelian tercatat: {{ $pp->pembelians_count }}
                                    </div>
                                </td>
                                <td style="max-width:300px;font-size:12.5px">
                                    {!! $pp->catatan ? nl2br(e($pp->catatan)) : '<span class="muted">-</span>' !!}
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection

