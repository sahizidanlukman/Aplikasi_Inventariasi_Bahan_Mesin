@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.stok') }}" class="btn head-cta">Kelola Stok</a>
    <a href="{{ route('plp.peringatan') }}" class="btn sec head-cta">Peringatan Stok</a>
@endsection

@section('content')
    <p class="sum">
        Ringkasan kondisi stok bahan habis pakai, peringatan stok minimum, dan peta lokasi penyimpanan laboratorium.
    </p>

    <div class="cards">
        <div>
            <span>Total Jenis Bahan</span>
            <strong>{{ $ringkasan['total_jenis_barang'] }}</strong>
        </div>
        <div>
            <span>Stok di Bawah Minimum</span>
            <strong style="color: {{ $ringkasan['total_stok_menipis'] > 0 ? 'var(--bad)' : 'var(--ok)' }}">
                {{ $ringkasan['total_stok_menipis'] }}
            </strong>
        </div>
        <div>
            <span>Pengajuan Dosen Menunggu</span>
            <strong>{{ $ringkasan['pengajuan_dosen_menunggu'] }}</strong>
        </div>
        <div>
            <span>Opname Menunggu Cek</span>
            <strong>{{ $ringkasan['opname_menunggu_cek'] }}</strong>
        </div>
    </div>

    <div class="wf-steps-box">
        <h2 class="wf-steps-title">Alur Kerja PLP Laboratorium</h2>
        <div class="wf-steps">
            @foreach ($alurKerjaPlp as $langkah)
                <div class="wf-step {{ $langkah['selesai'] ? 'done' : '' }}">
                    <span class="wf-step-num">{{ $langkah['nomor'] }}</span>
                    <span class="wf-step-label">{{ $langkah['label'] }}</span>
                    <small class="muted">{{ $langkah['keterangan'] }}</small>
                </div>
            @endforeach
        </div>
        <p class="wf-steps-note">
            Tahap aktif saat ini berfokus pada pemantauan stok bahan, peringatan stok minimum, dan hierarki lokasi penyimpanan.
        </p>
    </div>

    <div class="split-2col">
        <div>
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Bahan Perlu Perhatian (Stok &lt; Minimum)</h3>
                    <a href="{{ route('plp.peringatan') }}" class="reset" style="padding:0">Lihat semua peringatan &rarr;</a>
                </div>

                @if ($daftarStokKritis->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Semua stok bahan laboratorium saat ini berada di atas batas minimum.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kode &amp; Bahan</th>
                                    <th>Stok / Min</th>
                                    <th>Lokasi Rak</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($daftarStokKritis as $barang)
                                    <tr>
                                        <td>
                                            <strong>{{ $barang['nama'] }}</strong><br>
                                            <small class="muted">{{ $barang['kode_barang'] }} &middot; {{ $barang['ukuran'] }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $barang['stok'] }}</strong> / {{ $barang['minimum'] }} {{ $barang['satuan'] }}<br>
                                            <small class="muted">Kurang {{ $barang['kekurangan'] }} {{ $barang['satuan'] }}</small>
                                        </td>
                                        <td>
                                            @if ($barang['lokasi_rak']->isEmpty())
                                                <span class="muted">Belum ditempatkan</span>
                                            @else
                                                @foreach ($barang['lokasi_rak'] as $lokasi)
                                                    <span class="chip ok" style="margin-bottom:4px">
                                                        {{ $lokasi->nomor_rak }} ({{ $lokasi->jumlah_di_rak }})
                                                    </span>
                                                @endforeach
                                            @endif
                                        </td>
                                        <td>
                                            <span class="chip {{ $barang['kelas_chip'] }}">{{ $barang['label_status'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="box">
                <h3>Ringkasan Kategori Bahan</h3>
                @if ($ringkasanKategori->isEmpty())
                    <p class="muted" style="margin:0">Belum ada data kategori barang.</p>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>Jenis</th>
                                    <th>Menipis</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ringkasanKategori as $kategori)
                                    <tr>
                                        <td>
                                            <strong>{{ $kategori['nama_kategori'] }}</strong><br>
                                            <small class="muted">{{ $kategori['kode_kategori'] }}</small>
                                        </td>
                                        <td>{{ $kategori['total_jenis'] }}</td>
                                        <td>
                                            @if ($kategori['total_menipis'] > 0)
                                                <span class="chip warn">{{ $kategori['total_menipis'] }}</span>
                                            @else
                                                <span class="chip ok">0</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Ringkasan Area Penyimpanan</h3>
                    <a href="{{ route('plp.rak') }}" class="reset" style="padding:0">Lihat hierarki &rarr;</a>
                </div>
                <p class="muted" style="margin:0 0 12px;font-size:13px">
                    Total {{ $ringkasan['total_area'] }} area, {{ $ringkasan['total_lemari'] }} lemari, dan {{ $ringkasan['total_rak'] }} rak terdaftar.
                </p>
                @forelse ($ringkasanArea as $area)
                    <div style="padding:10px 12px;border:1px solid var(--theme-border);border-radius:10px;margin-bottom:8px">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <strong>{{ $area['nama_area'] }}</strong>
                            <span class="chip ok">{{ $area['total_unit'] }} unit</span>
                        </div>
                        <small class="muted">
                            {{ $area['id_area'] }} &middot; {{ $area['total_lemari'] }} lemari &middot; {{ $area['total_rak'] }} rak (kapasitas {{ $area['total_kapasitas'] }})
                        </small>
                    </div>
                @empty
                    <p class="muted" style="margin:0">Belum ada data area penyimpanan.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
