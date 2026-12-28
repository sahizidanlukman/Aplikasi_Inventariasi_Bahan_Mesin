@extends('layouts.app')

@section('header_cta')
    @if ($statistik['menunggu'] > 0)
        <form method="post" action="{{ route('plp.tinjau.terima_semua') }}" style="margin:0"
              onsubmit="return confirm('Konfirmasi semua ({{ $statistik['menunggu'] }}) pengajuan dosen yang menunggu?');">
            @csrf
            <input type="hidden" name="status" value="{{ $status }}">
            <button type="submit" class="btn head-cta">Konfirmasi Semua ({{ $statistik['menunggu'] }})</button>
        </form>
    @endif
    <a href="{{ route('plp.pengajuan') }}" class="btn sec head-cta">Pengajuan Pengadaan</a>
@endsection

@section('content')
    <p class="sum">
        Tinjau permintaan bahan dari dosen pengampu. Pengajuan yang diterima akan masuk ke perhitungan pengadaan 2 semester.
    </p>

    <div class="cards">
        <div>
            <span>Menunggu Keputusan</span>
            <strong style="color: var(--warn)">{{ $statistik['menunggu'] }}</strong>
        </div>
        <div>
            <span>Diterima</span>
            <strong style="color: var(--ok)">{{ $statistik['disetujui'] }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
        <div>
            <span>Total Pengajuan</span>
            <strong>{{ $statistik['total'] }}</strong>
        </div>
    </div>

    <form method="get" action="{{ route('plp.tinjau') }}" class="filter">
        <div>
            <label for="tinjauStatus">Status</label>
            <select id="tinjauStatus" name="status">
                <option value="menunggu" @selected($status === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($status === 'disetujui')>Diterima</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
                <option value="semua" @selected($status === 'semua')>Semua</option>
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('plp.tinjau') }}" class="reset">Reset</a>
        </div>
    </form>

    @if ($daftarPengajuan->isEmpty())
        <div class="empty">Tidak ada pengajuan dosen untuk status yang dipilih.</div>
    @else
        @foreach ($daftarPengajuan as $p)
            @php
                $kelasChip = match ($p->status) {
                    'disetujui' => 'ok',
                    'ditolak' => 'bad',
                    default => 'warn',
                };
                $labelStatus = match ($p->status) {
                    'disetujui' => 'DITERIMA',
                    'ditolak' => 'DITOLAK',
                    default => 'MENUNGGU',
                };
            @endphp

            <div class="tablewrap" style="margin-bottom:16px;padding:14px">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <div>
                        <strong>{{ $p->id_pengajuan_dosen }}</strong>
                        <span class="chip {{ $kelasChip }}">{{ $labelStatus }}</span><br>
                        <small class="muted">
                            {{ $p->dosen?->user?->nama ?? $p->nip_dosen }}
                            &middot; {{ $p->matkul?->nama ?? $p->kode_matkul }}
                            &middot; {{ $p->tanggal_pengajuan }}
                        </small><br>
                        <small class="muted">
                            {{ $p->jenis_pengajuan }}
                            @if ($p->kelas) &middot; Kelas {{ $p->kelas }} @endif
                            @if ($p->sub_praktikum) &middot; {{ $p->sub_praktikum }} @endif
                            &middot; {{ $p->lab }}
                            @if ($p->jml_mhs) &middot; {{ $p->jml_mhs }} mhs @endif
                        </small>
                    </div>
                </div>

                <form method="post" action="{{ route('plp.tinjau.terima', $p->id_pengajuan_dosen) }}" id="form-terima-{{ $p->id_pengajuan_dosen }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $status }}">

                    <table style="margin-top:10px">
                        <thead>
                            <tr>
                                <th>Bahan</th>
                                <th>Diminta</th>
                                <th>Stok Saat Ini</th>
                                <th>Minimum</th>
                                @if ($p->status === 'menunggu')
                                    <th>Minimum Baru (opsional)</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($p->barangs as $barang)
                                <tr>
                                    <td>
                                        <strong>{{ $barang->nama }}</strong><br>
                                        <small class="muted">{{ $barang->kode_barang }} &middot; {{ $barang->ukuran }}</small>
                                    </td>
                                    <td>
                                        <strong>{{ $barang->pivot->jumlah_diminta }} {{ $barang->satuanPakai() }}</strong>
                                        @if ($p->jml_mhs)
                                            <br>
                                            <small class="muted">
                                                @if ($p->ukuran_per_mhs !== null)
                                                    ({{ $p->jml_mhs }} mhs &times; {{ rtrim(rtrim((string) $p->ukuran_per_mhs, '0'), '.') }} {{ $barang->satuanPakai() }}/mhs)
                                                @else
                                                    (untuk {{ $p->jml_mhs }} mhs)
                                                @endif
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        <span style="color: {{ $barang->isLowStock() ? 'var(--bad)' : 'inherit' }}">
                                            {{ $barang->stok }}
                                        </span> {{ $barang->satuan }}
                                    </td>
                                    <td>{{ $barang->minimum }} {{ $barang->satuan }}</td>
                                    @if ($p->status === 'menunggu')
                                        <td>
                                            <input type="number" min="0" style="width:96px"
                                                   name="minimum[{{ $barang->kode_barang }}]"
                                                   placeholder="{{ $barang->minimum }}">
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if ($p->status === 'menunggu')
                        <div style="margin-top:10px">
                            <label for="catatan-{{ $p->id_pengajuan_dosen }}">Catatan PLP (opsional)</label>
                            <input id="catatan-{{ $p->id_pengajuan_dosen }}" type="text" name="catatan" maxlength="1000"
                                   style="width:100%">
                        </div>
                        @php
                            $adaStokMenipis = $p->barangs->contains(fn ($b) => $b->isLowStock());
                        @endphp
                        <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                            <button type="submit" class="btn">Konfirmasi</button>
                            @if ($adaStokMenipis)
                                <a href="{{ route('plp.peringatan') }}" class="btn sec">Ajukan Beli (Stok Menipis)</a>
                            @endif
                        </div>
                    @endif
                </form>

                @if ($p->status !== 'menunggu')
                    <div style="margin-top:10px">
                        <small class="muted">
                            Diputuskan {{ $p->tanggal_keputusan }} oleh PLP {{ $p->nip_plp }}.
                            @if ($p->alasan_ditolak) <br>Alasan: {{ $p->alasan_ditolak }} @endif
                            @if ($p->catatan) <br>Catatan: {{ $p->catatan }} @endif
                        </small>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
@endsection