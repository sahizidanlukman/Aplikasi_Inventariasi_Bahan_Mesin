@extends('layouts.app')

@section('header_cta')
    <a class="btn sec head-cta" href="{{ route('kalab.approval') }}">Approval Pengajuan PLP</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>Barang Stok &lt; Minimum</span>
            <strong>{{ str_pad((string) $stats['kritis'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Stok Habis (0)</span>
            <strong>{{ str_pad((string) $stats['habis'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Stok Aman (&ge; Minimum)</span>
            <strong>{{ str_pad((string) $stats['aman'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Total Item Barang Lab</span>
            <strong>{{ str_pad((string) $stats['total'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Filter Tampilan Peringatan Stok">
        <a href="{{ route('kalab.peringatan', ['mode' => 'kritis']) }}" class="{{ $mode === 'kritis' ? 'on' : '' }}">
            Perlu Perhatian (Stok &lt; Minimum) <span class="badge">{{ $stats['kritis'] }}</span>
        </a>
        <a href="{{ route('kalab.peringatan', ['mode' => 'semua']) }}" class="{{ $mode === 'semua' ? 'on' : '' }}">
            Semua Barang Lab <span class="badge">{{ $stats['total'] }}</span>
        </a>
    </div>

    <form method="get" action="{{ route('kalab.peringatan') }}" class="filter">
        <input type="hidden" name="mode" value="{{ $mode }}">
        <div>
            <label for="stok_q">Cari Kode / Nama / Spesifikasi Barang</label>
            <input id="stok_q" name="q" value="{{ $q }}" placeholder="mis. Baja ST37, MPK-0012...">
        </div>
        <div>
            <label for="stok_kat">Filter Kategori</label>
            <select id="stok_kat" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $kat)
                    <option value="{{ $kat->kode_kategori }}" @selected($kategori === $kat->kode_kategori)>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;align-items:center;gap:6px">
            <button type="submit" class="btn">Filter</button>
            @if($q !== '' || $kategori !== '')
                <a class="reset" href="{{ route('kalab.peringatan', ['mode' => $mode]) }}">Reset</a>
            @endif
        </div>
    </form>

    <div class="box">
        <h3>
            {{ $mode === 'kritis' ? 'Daftar Barang dengan Stok Di Bawah Minimum' : 'Daftar Seluruh Stok Bahan Laboratorium' }}
        </h3>
        <p class="sum">
            Barang dengan nilai <code>stok &lt; minimum</code> ditandai sebagai peringatan agar segera ditindaklanjuti melalui pengadaan PLP.
        </p>

        @if($barangs->isEmpty())
            <div class="empty">
                {{ $mode === 'kritis'
                    ? 'Tidak ada barang dengan stok di bawah batas minimum saat ini.'
                    : 'Tidak ada data barang yang sesuai dengan filter.' }}
            </div>
        @else
            <div class="tablewrap">
                <table>
                    <tr>
                        <th>Kode</th>
                        <th>Nama &amp; Spesifikasi</th>
                        <th>Kategori</th>
                        <th>Stok Saat Ini</th>
                        <th>Minimum</th>
                        <th>Kekurangan</th>
                        <th>Lab</th>
                        <th>Status</th>
                    </tr>
                    @foreach($barangs as $brg)
                        @php
                            $isHabis = (int) $brg->stok <= 0;
                            $isLow = $brg->isLowStock();
                            $kurang = max(0, (int) $brg->minimum - (int) $brg->stok);
                            $chipClass = $isHabis ? 'bad' : ($isLow ? 'warn' : 'ok');
                            $statusText = $isHabis ? 'Habis' : ($isLow ? 'Stok Menipis' : 'Aman');
                        @endphp
                        <tr>
                            <td><strong>{{ $brg->kode_barang }}</strong></td>
                            <td>
                                <strong>{{ $brg->nama }}</strong>
                                <br><small class="muted">{{ $brg->ukuran }}{{ $brg->spesifikasi ? ' · ' . $brg->spesifikasi : '' }}</small>
                            </td>
                            <td>{{ $brg->kategori?->nama_kategori ?? $brg->kode_kategori }}</td>
                            <td><strong>{{ $brg->stok }}</strong> {{ $brg->satuan }}</td>
                            <td>{{ $brg->minimum }} {{ $brg->satuan }}</td>
                            <td>
                                @if($kurang > 0)
                                    <span style="color:var(--bad);font-weight:700">-{{ $kurang }} {{ $brg->satuan }}</span>
                                @else
                                    <span class="muted">0</span>
                                @endif
                            </td>
                            <td>{{ $brg->lab }}</td>
                            <td><span class="chip {{ $chipClass }}">{{ $statusText }}</span></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
@endsection

