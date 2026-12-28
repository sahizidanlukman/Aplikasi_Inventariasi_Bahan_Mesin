@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.stok') }}" class="btn sec head-cta">Kelola Stok Bahan</a>
    <a href="{{ route('plp.rak') }}" class="btn sec head-cta">Cek Lokasi Rak</a>
@endsection

@section('content')
    <p class="sum">
        Daftar bahan dengan stok di bawah minimum beserta penyesuaian batas minimum.
    </p>

    <div class="cards">
        <div>
            <span>Total Peringatan Aktif</span>
            <strong style="color: {{ $statistik['total_peringatan'] > 0 ? 'var(--bad)' : 'var(--ok)' }}">
                {{ $statistik['total_peringatan'] }}
            </strong>
        </div>
        <div>
            <span>Stok Habis (0)</span>
            <strong style="color: var(--bad)">{{ $statistik['stok_habis'] }}</strong>
        </div>
        <div>
            <span>Stok Menipis</span>
            <strong style="color: var(--warn)">{{ $statistik['stok_menipis'] }}</strong>
        </div>
        <div>
            <span>Total Kekurangan Unit</span>
            <strong>{{ $statistik['total_kekurangan'] }}</strong>
        </div>
    </div>

    <form method="get" action="{{ route('plp.peringatan') }}" class="filter">
        <div>
            <label for="peringatanCari">Cari Bahan</label>
            <input id="peringatanCari" type="text" name="cari" value="{{ $filter['cari'] }}"
                   placeholder="Kode, nama bahan, atau ukuran...">
        </div>
        <div>
            <label for="peringatanKategori">Kategori</label>
            <select id="peringatanKategori" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach ($daftarKategori as $kategori)
                    <option value="{{ $kategori->kode_kategori }}" @selected($filter['kategori'] === $kategori->kode_kategori)>
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="peringatanTingkat">Tingkat Peringatan</label>
            <select id="peringatanTingkat" name="tingkat">
                <option value="">Semua Peringatan</option>
                <option value="habis" @selected($filter['tingkat'] === 'habis')>Kritis — Stok Habis (0)</option>
                <option value="menipis" @selected($filter['tingkat'] === 'menipis')>Waspada — Stok Menipis</option>
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('plp.peringatan') }}" class="reset">Reset</a>
        </div>
    </form>

    @if ($daftarPeringatan->isEmpty())
        <div class="empty">
            @if ($statistik['total_peringatan'] === 0)
                Tidak ada peringatan stok minimum. Seluruh bahan lab masih mencukupi batas minimum.
            @else
                Tidak ada bahan peringatan yang sesuai dengan filter yang dipilih.
            @endif
        </div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Bahan</th>
                        <th>Kategori</th>
                        <th>Stok vs Minimum</th>
                        <th>Kekurangan</th>
                        <th>Lokasi Penempatan</th>
                        <th>Status Pengadaan</th>
                        <th>Ubah Minimum</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarPeringatan as $barang)
                        <tr>
                            <td>
                                <strong>{{ $barang['nama'] }}</strong><br>
                                <small class="muted">{{ $barang['kode_barang'] }} &middot; {{ $barang['ukuran'] }}</small>
                            </td>
                            <td>{{ $barang['nama_kategori'] }}</td>
                            <td style="min-width:170px">
                                <strong>{{ $barang['stok'] }}</strong> / {{ $barang['minimum'] }} {{ $barang['satuan'] }}
                                <div class="bar" style="margin:6px 0 4px">
                                    <i style="width: {{ $barang['persen_minimum'] }}%; background: {{ $barang['stok'] <= 0 ? 'var(--bad)' : 'var(--warn)' }}"></i>
                                </div>
                                <span class="chip {{ $barang['kelas_chip'] }}">{{ $barang['label_status'] }}</span>
                            </td>
                            <td>
                                <strong style="color: var(--bad)">-{{ $barang['kekurangan'] }}</strong> {{ $barang['satuan'] }}
                            </td>
                            <td>
                                @if ($barang['lokasi_rak']->isEmpty())
                                    <span class="muted">Belum ditempatkan</span>
                                @else
                                    @foreach ($barang['lokasi_rak'] as $lokasi)
                                        <div style="margin-bottom:3px">
                                            <span class="chip ok">{{ $lokasi->nomor_rak }}</span>
                                            <small class="muted">{{ $lokasi->nama_area }} ({{ $lokasi->jumlah_di_rak }})</small>
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                @if ($barang['pengadaan_aktif'])
                                    <span class="chip ok">{{ strtoupper($barang['pengadaan_aktif']->status) }}</span><br>
                                    <small class="muted">
                                        {{ $barang['pengadaan_aktif']->id_pengajuan_plp }}
                                        @if ($barang['pengadaan_aktif']->pesan)
                                            &middot; pesan {{ $barang['pengadaan_aktif']->pesan }}
                                        @endif
                                    </small>
                                @else
                                    <span class="chip warn">Belum diajukan</span>
                                    <details style="margin-top:6px">
                                        <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:700">+ Ajukan Beli</summary>
                                        <form method="post" action="{{ route('plp.peringatan.ajukan', $barang['kode_barang']) }}" class="inline" style="margin-top:6px">
                                            @csrf
                                            <input type="number" name="pesan" min="1" value="{{ max(1, $barang['kekurangan']) }}" placeholder="Jumlah ({{ $barang['satuan'] }})" style="width:85px;padding:5px 8px;font-size:12px" required>
                                            <input type="number" name="harga_satuan" min="0" step="100" placeholder="Harga/{{ $barang['satuan'] }}" style="width:110px;padding:5px 8px;font-size:12px" required>
                                            <button type="submit" class="btn" style="padding:5px 10px;font-size:12px">Ajukan</button>
                                        </form>
                                    </details>
                                @endif
                            </td>
                            <td>
                                <form method="post"
                                      action="{{ route('plp.peringatan.perbarui_minimum', $barang['kode_barang']) }}"
                                      class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="cari" value="{{ $filter['cari'] }}">
                                    <input type="hidden" name="kategori" value="{{ $filter['kategori'] }}">
                                    <input type="hidden" name="tingkat" value="{{ $filter['tingkat'] }}">
                                    <input type="number"
                                           name="minimum"
                                           min="0"
                                           value="{{ $barang['minimum'] }}"
                                           aria-label="Minimum baru untuk {{ $barang['nama'] }}"
                                           style="width:88px"
                                           required>
                                    <button type="submit" class="btn sec" style="padding:7px 12px;font-size:12.5px">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
