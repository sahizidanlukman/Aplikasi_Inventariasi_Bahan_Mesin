@extends('layouts.app')

@section('header_cta')
    <a class="btn sec head-cta" href="{{ route('kajur.dashboard') }}">Kembali ke Dashboard</a>
@endsection

@section('content')
    {{-- 4 KARTU RINGKASAN STOK --}}
    <div class="cards">
        <div>
            <span>Total Jenis Bahan</span>
            <strong>{{ str_pad((string) $stats['total'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Stok Aman (&ge; Minimum)</span>
            <strong>{{ str_pad((string) $stats['aman'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Stok Menipis (&lt; Minimum)</span>
            <strong style="{{ $stats['menipis'] > 0 ? 'color:var(--warn)' : '' }}">
                {{ str_pad((string) $stats['menipis'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
        <div>
            <span>Stok Habis (0)</span>
            <strong style="{{ $stats['habis'] > 0 ? 'color:var(--bad)' : '' }}">
                {{ str_pad((string) $stats['habis'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
    </div>

    {{-- TAB FILTER STATUS STOK --}}
    <div class="tabs" role="tablist" aria-label="Filter Status Stok">
        <a href="{{ route('kajur.stok', ['status' => 'semua', 'q' => $q, 'kategori' => $kategori]) }}" class="{{ $status === 'semua' ? 'on' : '' }}">
            Semua Bahan <span class="badge">{{ $stats['total'] }}</span>
        </a>
        <a href="{{ route('kajur.stok', ['status' => 'aman', 'q' => $q, 'kategori' => $kategori]) }}" class="{{ $status === 'aman' ? 'on' : '' }}">
            Stok Aman <span class="badge">{{ $stats['aman'] }}</span>
        </a>
        <a href="{{ route('kajur.stok', ['status' => 'menipis', 'q' => $q, 'kategori' => $kategori]) }}" class="{{ $status === 'menipis' ? 'on' : '' }}">
            Menipis <span class="badge">{{ $stats['menipis'] }}</span>
        </a>
        <a href="{{ route('kajur.stok', ['status' => 'habis', 'q' => $q, 'kategori' => $kategori]) }}" class="{{ $status === 'habis' ? 'on' : '' }}">
            Habis <span class="badge">{{ $stats['habis'] }}</span>
        </a>
    </div>

    {{-- FORM PENCARIAN & FILTER KATEGORI --}}
    <form method="get" action="{{ route('kajur.stok') }}" class="filter">
        <input type="hidden" name="status" value="{{ $status }}">
        <div>
            <label for="kajur_stok_q">Cari Kode / Nama / Spesifikasi Bahan</label>
            <input id="kajur_stok_q" name="q" value="{{ $q }}" placeholder="mis. Baja ST37, MPK-0012, Plat...">
        </div>
        <div>
            <label for="kajur_stok_kat">Filter Kategori</label>
            <select id="kajur_stok_kat" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $kat)
                    <option value="{{ $kat->kode_kategori }}" @selected($kategori === $kat->kode_kategori)>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;align-items:center;gap:6px">
            <button type="submit" class="btn">Terapkan Filter</button>
            @if($q !== '' || $kategori !== '' || $status !== 'semua')
                <a class="reset" href="{{ route('kajur.stok') }}">Reset</a>
            @endif
        </div>
    </form>

    {{-- TABEL STOK BAHAN & LOKASI PENYIMPANAN --}}
    <div class="box">
        <h3>Daftar Stok Bahan Habis Pakai &mdash; Lab Fabrikasi</h3>
        <p class="sum">
            Data stok ditampilkan secara <em>read-only</em> untuk pemantauan Ketua Jurusan, lengkap dengan lokasi Area, Lemari, dan Rak.
        </p>

        @if($barangs->isEmpty())
            <div class="empty">Tidak ada data bahan yang cocok dengan filter saat ini.</div>
        @else
            <div class="tablewrap">
                <table>
                    <tr>
                        <th>Kode</th>
                        <th>Nama &amp; Spesifikasi</th>
                        <th>Kategori</th>
                        <th>Lokasi (Area / Lemari / Rak)</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Status</th>
                    </tr>
                    @foreach($barangs as $brg)
                        @php
                            $isHabis = (int) $brg->stok <= 0;
                            $isLow = $brg->isLowStock();
                            $chipClass = $isHabis ? 'bad' : ($isLow ? 'warn' : 'ok');
                            $statusText = $isHabis ? 'Habis' : ($isLow ? 'Menipis' : 'Aman');
                            $lokasis = $penempatans->get($brg->kode_barang, collect());
                        @endphp
                        <tr>
                            <td><strong>{{ $brg->kode_barang }}</strong></td>
                            <td>
                                <strong>{{ $brg->nama }}</strong>
                                <br><small class="muted">{{ $brg->ukuran }}{{ $brg->spesifikasi ? ' · ' . $brg->spesifikasi : '' }}</small>
                            </td>
                            <td>{{ $brg->kategori?->nama_kategori ?? $brg->kode_kategori }}</td>
                            <td>
                                @if($lokasis->isEmpty())
                                    <span class="muted">Belum ditempatkan</span>
                                @else
                                    @foreach($lokasis as $lok)
                                        <div style="font-size:12.5px;margin-bottom:2px">
                                            <strong>Rak {{ $lok->nomor_rak }}</strong>
                                            <span class="muted">({{ $lok->jumlah_di_rak }} {{ $brg->satuan }})</span>
                                            <br><small class="muted">{{ $lok->nama_area ?? $lok->id_area }} &rarr; {{ $lok->nama_lemari ?? $lok->nomor_lemari }}</small>
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td><strong>{{ $brg->stok }}</strong> {{ $brg->satuan }}</td>
                            <td>{{ $brg->minimum }} {{ $brg->satuan }}</td>
                            <td><span class="chip {{ $chipClass }}">{{ $statusText }}</span></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
@endsection