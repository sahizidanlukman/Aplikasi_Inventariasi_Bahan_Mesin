@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.tinjau') }}" class="btn sec head-cta">Tinjau Pengajuan</a>
    <a href="{{ route('plp.pembelian') }}" class="btn sec head-cta">Pembelian</a>
@endsection

@section('content')
    @php
        $s = $statistik;
        $parameter = array_filter(array_merge($filter, ['tab' => $tab]), fn ($v) => $v !== null && $v !== '');
        $labelStatus = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui / Diterima',
            'ditolak' => 'Ditolak',
            'dipesan' => 'Dipesan',
            'selesai' => 'Selesai',
        ];
        $kelasChip = fn (string $st) => match ($st) {
            'disetujui', 'dipesan', 'selesai' => 'ok',
            'ditolak' => 'bad',
            default => 'warn',
        };
    @endphp

    <p class="sum">
        Rekap seluruh pengajuan dosen, pengajuan pengadaan PLP, dan pembelian. Halaman ini hanya untuk melihat data.
    </p>

    <div class="cards">
        <div>
            <span>Pengajuan Dosen</span>
            <strong>{{ $s['dosen']['total'] }}</strong>
            <small class="muted">{{ $s['dosen']['menunggu'] }} menunggu &middot; {{ $s['dosen']['ditolak'] }} ditolak</small>
        </div>
        <div>
            <span>Pengajuan PLP ke Kalab</span>
            <strong>{{ $s['plp']['total'] }}</strong>
            <small class="muted">{{ $s['plp']['menunggu'] }} menunggu &middot; {{ $s['plp']['ditolak'] }} ditolak</small>
        </div>
        <div>
            <span>Pembelian</span>
            <strong>{{ $s['pembelian']['total'] }}</strong>
            <small class="muted">{{ $s['pembelian']['dipesan'] }} dipesan &middot; {{ $s['pembelian']['selesai'] }} diterima</small>
        </div>
    </div>

    <div style="display:flex;gap:8px;margin:14px 0;flex-wrap:wrap">
        <a href="{{ route('plp.rekap', ['tab' => 'dosen']) }}" class="btn {{ $tab === 'dosen' ? '' : 'sec' }}">Pengajuan Dosen</a>
        <a href="{{ route('plp.rekap', ['tab' => 'plp']) }}" class="btn {{ $tab === 'plp' ? '' : 'sec' }}">Pengajuan PLP</a>
        <a href="{{ route('plp.rekap', ['tab' => 'pembelian']) }}" class="btn {{ $tab === 'pembelian' ? '' : 'sec' }}">Pembelian</a>
    </div>

    <form method="get" action="{{ route('plp.rekap') }}" class="filter">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label for="rekapDari">Dari Tanggal</label>
            <input id="rekapDari" type="date" name="dari" value="{{ $filter['dari'] }}">
        </div>
        <div>
            <label for="rekapSampai">Sampai Tanggal</label>
            <input id="rekapSampai" type="date" name="sampai" value="{{ $filter['sampai'] }}">
        </div>
        <div>
            <label for="rekapStatus">Status</label>
            <select id="rekapStatus" name="status">
                <option value="">Semua Status</option>
                @foreach ($opsiStatus as $st)
                    <option value="{{ $st }}" @selected($filter['status'] === $st)>{{ $labelStatus[$st] ?? $st }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rekapCari">Cari</label>
            <input id="rekapCari" type="text" name="cari" value="{{ $filter['cari'] }}" maxlength="100"
                   placeholder="{{ $tab === 'dosen' ? 'ID, dosen, atau mata kuliah...' : ($tab === 'plp' ? 'ID atau catatan...' : 'ID pembelian, pengajuan, atau bahan...') }}">
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('plp.rekap', ['tab' => $tab]) }}" class="reset">Reset</a>
        </div>
    </form>

    @if ($hasil['data']->isEmpty())
        <div class="empty">Tidak ada data yang sesuai dengan filter yang dipilih.</div>
    @else
        <p class="muted" style="margin:6px 0">
            {{ $hasil['total'] }} data &middot; halaman {{ $hasil['halaman'] }} dari {{ $hasil['jumlah_halaman'] }}
        </p>

        <div class="tablewrap">
            {{-- ===================== PENGAJUAN DOSEN ===================== --}}
            @if ($tab === 'dosen')
                <table>
                    <thead>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Dosen &amp; Mata Kuliah</th>
                            <th>Jenis</th>
                            <th>Bahan Diminta</th>
                            <th>Status</th>
                            <th>Keputusan PLP</th>
                            <th>Pengajuan PLP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['data'] as $r)
                            <tr>
                                <td>
                                    <strong>{{ $r->id_pengajuan_dosen }}</strong><br>
                                    <small class="muted">{{ $r->tanggal_pengajuan }}</small>
                                </td>
                                <td>
                                    {{ $r->nama_dosen ?? $r->nip_dosen }}<br>
                                    <small class="muted">
                                        {{ $r->nama_matkul ?? $r->kode_matkul }}
                                        @if ($r->kelas) &middot; {{ $r->kelas }} @endif
                                        @if ($r->jml_mhs) &middot; {{ $r->jml_mhs }} mhs @endif
                                    </small>
                                </td>
                                <td>{{ $r->jenis_pengajuan }}</td>
                                <td>
                                    @foreach ($r->detail as $d)
                                        <div>{{ $d->nama }}: <strong>{{ $d->jumlah_diminta }}</strong> {{ $d->satuan }}</div>
                                    @endforeach
                                </td>
                                <td><span class="chip {{ $kelasChip($r->status) }}">{{ strtoupper($r->status) }}</span></td>
                                <td>
                                    @if ($r->tanggal_keputusan)
                                        {{ $r->tanggal_keputusan }}
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                    @if ($r->alasan_ditolak)
                                        <br><small class="muted">Alasan: {{ $r->alasan_ditolak }}</small>
                                    @endif
                                </td>
                                <td>{{ $r->id_pengajuan_plp ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- ===================== PENGAJUAN PLP ===================== --}}
            @if ($tab === 'plp')
                <table>
                    <thead>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Bahan</th>
                            <th>Stok Saat Itu</th>
                            <th>Minimum Baru</th>
                            <th>Jumlah Pesan</th>
                            <th>Tambahan Kalab</th>
                            <th>Harga &amp; Total</th>
                            <th>Tahap</th>
                            <th>Persetujuan Kalab &amp; Kajur</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['data'] as $r)
                            <tr>
                                <td>
                                    <strong>{{ $r->id_pengajuan_plp }}</strong><br>
                                    <small class="muted">{{ $r->tanggal_pengajuan }}</small>
                                </td>
                                <td>
                                    @forelse ($r->barang as $b)
                                        <div>{{ $b->nama }}</div>
                                    @empty
                                        <span class="muted">-</span>
                                    @endforelse
                                </td>
                                <td>{{ $r->stok_saat_itu ?? '-' }}</td>
                                <td>{{ $r->minimum_baru ?? '-' }}</td>
                                <td><strong>{{ $r->pesan ?? '-' }}</strong></td>
                                <td>{{ ($r->pesan_tambahan ?? 0) > 0 ? '+' . $r->pesan_tambahan : '0' }}</td>
                                <td>
                                    @if ($r->harga_satuan !== null)
                                        Rp {{ number_format((float) $r->harga_satuan, 0, ',', '.') }}<br>
                                        <small class="muted">
                                            Total: Rp {{ number_format((((int) ($r->pesan ?? 0)) + ((int) ($r->pesan_tambahan ?? 0))) * (float) $r->harga_satuan, 0, ',', '.') }}
                                        </small>
                                    @else
                                        <span class="muted">-</span>
                                    @endif
                                </td>
                                <td><span class="chip {{ $kelasChip($r->status) }}">{{ strtoupper($r->status) }}</span></td>
                                <td>
                                    @if ($r->tanggal_persetujuan)
                                        Kalab: {{ $r->tanggal_persetujuan }}
                                        @if ($r->status_persetujuan)
                                            <small class="muted">({{ $r->status_persetujuan }})</small>
                                        @endif
                                    @else
                                        <span class="muted">Belum diputuskan Kalab</span>
                                    @endif
                                    @if ($r->keputusan_kajur)
                                        <br>Kajur: <strong>{{ strtoupper($r->keputusan_kajur) }}</strong>
                                    @endif
                                    @if ($r->catatan)
                                        <details style="margin-top:4px">
                                            <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">Lihat detail</summary>
                                            <small class="muted">{{ $r->catatan }}</small>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- ===================== PEMBELIAN ===================== --}}
            @if ($tab === 'pembelian')
                <table>
                    <thead>
                        <tr>
                            <th>ID Pembelian</th>
                            <th>Pengajuan PLP</th>
                            <th>Tanggal Pembelian</th>
                            <th>Bahan Dibeli</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['data'] as $r)
                            <tr>
                                <td><strong>{{ $r->id_pembelian }}</strong></td>
                                <td>{{ $r->id_pengajuan_plp }}</td>
                                <td>{{ $r->tanggal_pembelian }}</td>
                                <td>
                                    @foreach ($r->detail as $d)
                                        <div>{{ $d->nama }}: <strong>{{ $d->jumlah_dibeli }}</strong> {{ $d->satuan }}</div>
                                    @endforeach
                                </td>
                                <td>
                                    @if ($r->tanggal_diterima)
                                        <span class="chip ok">DITERIMA</span><br>
                                        <small class="muted">{{ $r->tanggal_diterima }}</small>
                                    @else
                                        <span class="chip warn">DIPESAN</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if ($hasil['jumlah_halaman'] > 1)
            <div style="display:flex;gap:8px;align-items:center;margin-top:12px">
                @if ($hasil['halaman'] > 1)
                    <a class="btn sec" href="{{ route('plp.rekap', array_merge($parameter, ['halaman' => $hasil['halaman'] - 1])) }}">&larr; Sebelumnya</a>
                @endif
                <span class="muted">Halaman {{ $hasil['halaman'] }} / {{ $hasil['jumlah_halaman'] }}</span>
                @if ($hasil['halaman'] < $hasil['jumlah_halaman'])
                    <a class="btn sec" href="{{ route('plp.rekap', array_merge($parameter, ['halaman' => $hasil['halaman'] + 1])) }}">Berikutnya &rarr;</a>
                @endif
            </div>
        @endif
    @endif
@endsection