@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.pengajuan') }}" class="btn sec head-cta">Pengajuan Pengadaan</a>
    <a href="{{ route('plp.cek_barang') }}" class="btn sec head-cta">Cek Barang</a>
@endsection

@section('content')
    <p class="sum">
        Catat pembelian dari pengajuan yang sudah disetujui final oleh Ketua Jurusan (Kajur), lalu tandai saat barang diterima.
        Penambahan stok dicatat teknisi lewat pemasukan, bukan di halaman ini.
    </p>

    <div class="cards cards-3">
        <div>
            <span>Siap Dibeli</span>
            <strong style="color: var(--warn)">{{ $statistik['siap_dibeli'] }}</strong>
        </div>
        <div>
            <span>Dipesan (Belum Diterima)</span>
            <strong>{{ $statistik['dipesan'] }}</strong>
        </div>
        <div>
            <span>Selesai Diterima</span>
            <strong style="color: var(--ok)">{{ $statistik['selesai'] }}</strong>
        </div>
    </div>

    <h2 style="margin:18px 0 8px;font-size:16px">Siap Dibeli (Disetujui Final Kajur)</h2>

    @if ($siapDibeli->isEmpty())
        <div class="empty">Tidak ada pengajuan yang sudah disetujui final oleh Kajur dan menunggu pembelian.</div>
    @else
        @foreach ($siapDibeli as $p)
            <div class="tablewrap" style="margin-bottom:16px;padding:14px">
                <strong>{{ $p['id_pengajuan_plp'] }}</strong>
                <span class="chip ok">DISETUJUI</span><br>
                <small class="muted">
                    Disetujui {{ $p['tanggal_persetujuan'] ?? '-' }}
                    &middot; pesan {{ $p['pesan'] }}
                    @if ($p['pesan_tambahan'] > 0)
                        + {{ $p['pesan_tambahan'] }} tambahan Kalab = <strong>{{ $p['jumlah_total'] }}</strong>
                    @endif
                    @if ($p['harga_satuan'] !== null)
                        &middot; Harga: Rp {{ number_format($p['harga_satuan'], 0, ',', '.') }}
                        &middot; Total: <strong>Rp {{ number_format($p['total_harga'], 0, ',', '.') }}</strong>
                    @endif
                </small>
                @if ($p['catatan'])
                    <br><small class="muted">{{ $p['catatan'] }}</small>
                @endif

                <form method="post" action="{{ route('plp.pembelian.simpan') }}"
                      onsubmit="return confirm('Catat pembelian {{ $p['id_pengajuan_plp'] }}?')">
                    @csrf
                    <input type="hidden" name="id_pengajuan_plp" value="{{ $p['id_pengajuan_plp'] }}">

                    <table style="margin-top:10px">
                        <thead>
                            <tr>
                                <th>Bahan</th>
                                <th>Jumlah Dibeli</th>
                                <th>Satuan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($p['barang'] as $b)
                                <tr>
                                    <td>
                                        <strong>{{ $b['nama'] }}</strong><br>
                                        <small class="muted">{{ $b['kode_barang'] }} &middot; {{ $b['ukuran'] }}</small>
                                    </td>
                                    <td>
                                        <input type="number" min="1" style="width:110px" required
                                               name="item[{{ $b['kode_barang'] }}][jumlah_dibeli]"
                                               value="{{ $b['jumlah_awal'] }}">
                                    </td>
                                    <td>
                                        <input type="text" maxlength="30" style="width:110px" required
                                               name="item[{{ $b['kode_barang'] }}][satuan]"
                                               value="{{ $b['satuan'] }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div style="margin-top:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                        <label for="tgl-beli-{{ $p['id_pengajuan_plp'] }}">Tanggal Pembelian</label>
                        <input id="tgl-beli-{{ $p['id_pengajuan_plp'] }}" type="date" name="tanggal_pembelian"
                               value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                        <button type="submit" class="btn">Catat Pembelian</button>
                    </div>
                </form>
            </div>
        @endforeach
    @endif

    <h2 style="margin:22px 0 8px;font-size:16px">Sedang Dipesan</h2>

    @if ($dipesan->isEmpty())
        <div class="empty">Tidak ada pembelian yang menunggu kedatangan barang.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Pembelian</th>
                        <th>Pengajuan</th>
                        <th>Tanggal Pembelian</th>
                        <th>Bahan Dibeli</th>
                        <th>Harga &amp; Total</th>
                        <th>Barang Diterima</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dipesan as $pm)
                        <tr>
                            <td><strong>{{ $pm['id_pembelian'] }}</strong></td>
                            <td>{{ $pm['id_pengajuan_plp'] }}</td>
                            <td>{{ $pm['tanggal_pembelian'] }}</td>
                            <td>
                                @foreach ($pm['detail'] as $d)
                                    <div>{{ $d->nama }}: <strong>{{ $d->jumlah_dibeli }}</strong> {{ $d->satuan }}</div>
                                @endforeach
                            </td>
                            <td>
                                @if ($pm['harga_satuan'] !== null)
                                    Rp {{ number_format($pm['harga_satuan'], 0, ',', '.') }}<br>
                                    <small class="muted">Total: <strong>Rp {{ number_format($pm['total_harga'], 0, ',', '.') }}</strong></small>
                                @else
                                    <span class="muted">-</span>
                                @endif
                            </td>
                            <td>
                                <form method="post" action="{{ route('plp.pembelian.terima', $pm['id_pembelian']) }}"
                                      class="inline"
                                      onsubmit="return confirm('Tandai {{ $pm['id_pembelian'] }} sudah diterima?')">
                                    @csrf
                                    <input type="date" name="tanggal_diterima" value="{{ now()->toDateString() }}"
                                           min="{{ $pm['tanggal_pembelian'] }}" max="{{ now()->toDateString() }}" required>
                                    <button type="submit" class="btn sec" style="padding:7px 12px;font-size:12.5px">Tandai Diterima</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 style="margin:22px 0 8px;font-size:16px">Riwayat Diterima</h2>

    @if ($riwayat->isEmpty())
        <div class="empty">Belum ada pembelian yang selesai diterima.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Pembelian</th>
                        <th>Pengajuan</th>
                        <th>Dibeli</th>
                        <th>Diterima</th>
                        <th>Bahan</th>
                        <th>Harga &amp; Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $pm)
                        <tr>
                            <td><strong>{{ $pm['id_pembelian'] }}</strong></td>
                            <td>{{ $pm['id_pengajuan_plp'] }}</td>
                            <td>{{ $pm['tanggal_pembelian'] }}</td>
                            <td>{{ $pm['tanggal_diterima'] }} <span class="chip ok">SELESAI</span></td>
                            <td>
                                @foreach ($pm['detail'] as $d)
                                    <div>{{ $d->nama }}: {{ $d->jumlah_dibeli }} {{ $d->satuan }}</div>
                                @endforeach
                            </td>
                            <td>
                                @if ($pm['harga_satuan'] !== null)
                                    Rp {{ number_format($pm['harga_satuan'], 0, ',', '.') }}<br>
                                    <small class="muted">Total: <strong>Rp {{ number_format($pm['total_harga'], 0, ',', '.') }}</strong></small>
                                @else
                                    <span class="muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection