@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.masuk') }}" class="btn head-cta">+ Barang Masuk</a>
    <a href="{{ route('teknisi.opname') }}" class="btn sec head-cta">Input Stock Opname</a>
@endsection

@section('content')
    <p class="sum">
        Pantau stok bahan laboratorium, lokasi penyimpanan pada rak, serta peringatan bahan dengan stok di bawah batas minimum.
    </p>

    <div class="cards">
        <div>
            <span>Total Jenis Bahan</span>
            <strong>{{ $statistik['total'] }}</strong>
        </div>
        <div>
            <span>Stok Aman (&ge; Min)</span>
            <strong style="color: var(--ok)">{{ $statistik['aman'] }}</strong>
        </div>
        <div>
            <span>Stok Menipis (&lt; Min)</span>
            <strong style="color: var(--warn)">{{ $statistik['menipis'] }}</strong>
        </div>
        <div>
            <span>Stok Habis (0)</span>
            <strong style="color: var(--bad)">{{ $statistik['habis'] }}</strong>
        </div>
    </div>

    <form method="get" action="{{ route('teknisi.stok') }}" class="filter">
        <div>
            <label for="stok_cari">Cari Bahan</label>
            <input id="stok_cari" type="text" name="cari" value="{{ $filter['cari'] }}"
                   placeholder="Kode, nama bahan, ukuran, spesifikasi...">
        </div>
        <div>
            <label for="stok_kat">Kategori</label>
            <select id="stok_kat" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach ($daftarKategori as $kat)
                    <option value="{{ $kat->kode_kategori }}" @selected($filter['kategori'] === $kat->kode_kategori)>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="stok_status">Status Stok</label>
            <select id="stok_status" name="status_stok">
                <option value="">Semua Status</option>
                <option value="kritis" @selected($filter['status_stok'] === 'kritis')>Di Bawah Minimum (&lt; Min)</option>
                <option value="habis" @selected($filter['status_stok'] === 'habis')>Stok Habis (0)</option>
                <option value="menipis" @selected($filter['status_stok'] === 'menipis')>Stok Menipis</option>
                <option value="aman" @selected($filter['status_stok'] === 'aman')>Stok Aman</option>
            </select>
        </div>
        <div>
            <label for="stok_area">Area Penyimpanan</label>
            <select id="stok_area" name="area">
                <option value="">Semua Area</option>
                @foreach ($daftarArea as $ar)
                    <option value="{{ $ar->id_area }}" @selected($filter['area'] === $ar->id_area)>
                        {{ $ar->id_area }} — {{ $ar->nama_area }}
                    </option>
                @endforeach
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Terapkan</button>
            <a href="{{ route('teknisi.stok') }}" class="reset">Reset</a>
        </div>
    </form>

    <div class="box">
        <h3>Daftar Stok Bahan &amp; Lokasi Rak ({{ $daftarBarang->count() }})</h3>

        @if ($daftarBarang->isEmpty())
            <div class="empty" style="margin-bottom:0">Tidak ada bahan yang sesuai dengan filter.</div>
        @else
            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode &amp; Bahan</th>
                            <th>Kategori</th>
                            <th>Stok / Minimum</th>
                            <th>Lokasi Rak</th>
                            <th>Status</th>
                            <th>Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarBarang as $brg)
                            <tr style="{{ $brg['is_kritis'] ? 'background:#FFFBF5' : '' }}">
                                <td>
                                    <strong>{{ $brg['nama'] }}</strong><br>
                                    <small class="muted">{{ $brg['kode_barang'] }} &middot; {{ $brg['ukuran'] }}</small>
                                </td>
                                <td>{{ $brg['nama_kategori'] }}</td>
                                <td>
                                    <strong>{{ $brg['stok'] }}</strong> / {{ $brg['minimum'] }} {{ $brg['satuan'] }}
                                    @if ($brg['kekurangan'] > 0)
                                        <br><small style="color:var(--bad);font-weight:600">Kurang {{ $brg['kekurangan'] }} {{ $brg['satuan'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if ($brg['lokasi_rak']->isEmpty())
                                        <span class="muted">Belum ditempatkan</span>
                                    @else
                                        @foreach ($brg['lokasi_rak'] as $lok)
                                            <span class="chip ok" style="margin-bottom:3px">
                                                {{ $lok->id_area }} / {{ $lok->nomor_lemari }} / {{ $lok->nomor_rak }} ({{ $lok->jumlah_di_rak }})
                                            </span>
                                        @endforeach
                                    @endif
                                </td>
                                <td>
                                    <span class="chip {{ $brg['kelas_chip'] }}">{{ $brg['label_status'] }}</span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a href="{{ route('teknisi.keluar', ['barang' => $brg['kode_barang']]) }}" class="btn sec" style="padding:5px 10px;font-size:12px">Keluar</a>
                                        <a href="{{ route('teknisi.opname', ['barang' => $brg['kode_barang']]) }}" class="btn sec" style="padding:5px 10px;font-size:12px">Opname</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

