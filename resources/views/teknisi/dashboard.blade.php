@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.masuk') }}" class="btn head-cta">+ Barang Masuk</a>
    <a href="{{ route('teknisi.keluar') }}" class="btn sec head-cta">Catat Barang Keluar</a>
@endsection

@section('content')
    <p class="sum">
        Ringkasan antrean pelayanan mahasiswa, barang pembelian siap masuk rak, kondisi stok kritis, dan status stock opname terbaru.
    </p>

    <div class="cards">
        <div>
            <span>Antrean Permintaan Mhs</span>
            <strong style="color: {{ $kpi['antrean_mhs'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">
                {{ $kpi['antrean_mhs'] }}
            </strong>
        </div>
        <div>
            <span>Bahan Stok &lt; Minimum</span>
            <strong style="color: {{ $kpi['stok_kritis'] > 0 ? 'var(--bad)' : 'var(--ok)' }}">
                {{ $kpi['stok_kritis'] }}
            </strong>
        </div>
        <div>
            <span>Pembelian PLP Siap Masuk</span>
            <strong style="color: {{ $kpi['pembelian_siap_masuk'] > 0 ? 'var(--theme)' : 'var(--ok)' }}">
                {{ $kpi['pembelian_siap_masuk'] }}
            </strong>
        </div>
        <div>
            <span>Opname Menunggu Cek PLP</span>
            <strong style="color: {{ $kpi['opname_menunggu'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">
                {{ $kpi['opname_menunggu'] }}
            </strong>
        </div>
    </div>

    <div class="split-2col">
        <div>
            {{-- ANTREAN PERMINTAAN MAHASISWA --}}
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Antrean Permintaan Mahasiswa</h3>
                    <a href="{{ route('teknisi.tinjau') }}" class="reset" style="padding:0">Tinjau semua &rarr;</a>
                </div>

                @if ($antreanMhs->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Tidak ada permintaan mahasiswa berstatus menunggu saat ini.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID &amp; Tanggal</th>
                                    <th>Mahasiswa</th>
                                    <th>Praktikum</th>
                                    <th>Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($antreanMhs as $mhs)
                                    <tr>
                                        <td>
                                            <strong>{{ $mhs->id_permintaan }}</strong><br>
                                            <small class="muted">{{ $mhs->tanggal_permintaan }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $mhs->mahasiswa?->user?->nama ?? $mhs->nim }}</strong><br>
                                            <small class="muted">{{ $mhs->nim }} &middot; {{ $mhs->kelas ?? '-' }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $mhs->pengajuanDosen?->matkul?->nama ?? '-' }}</strong><br>
                                            <small class="muted">{{ $mhs->sub_praktikum ?? '-' }}</small>
                                        </td>
                                        <td>
                                            <span class="chip warn">{{ rtrim(rtrim(number_format((float) $mhs->jumlah, 2, '.', ''), '0'), '.') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- BAHAN STOK KRITIS --}}
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Bahan Stok Di Bawah Minimum</h3>
                    <a href="{{ route('teknisi.stok', ['status_stok' => 'kritis']) }}" class="reset" style="padding:0">Lihat semua stok &rarr;</a>
                </div>

                @if ($stokKritis->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Semua stok bahan berada di atas batas minimum.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bahan</th>
                                    <th>Kategori</th>
                                    <th>Stok / Min</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stokKritis as $brg)
                                    @php
                                        $habis = (int) $brg->stok <= 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $brg->nama }}</strong><br>
                                            <small class="muted">{{ $brg->kode_barang }} &middot; {{ $brg->ukuran }}</small>
                                        </td>
                                        <td>{{ $brg->kategori?->nama_kategori ?? $brg->kode_kategori }}</td>
                                        <td>
                                            <strong>{{ $brg->stok }}</strong> / {{ $brg->minimum }} {{ $brg->satuan }}
                                        </td>
                                        <td>
                                            <span class="chip {{ $habis ? 'bad' : 'warn' }}">
                                                {{ $habis ? 'Habis' : 'Menipis' }}
                                            </span>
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
            {{-- PEMBELIAN PLP SIAP MASUK RAK --}}
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Pembelian PLP Siap Masuk Rak</h3>
                    <a href="{{ route('teknisi.masuk') }}" class="reset" style="padding:0">Catat masuk &rarr;</a>
                </div>

                @if ($pembelianSiapMasuk->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Belum ada data pembelian baru dari PLP yang menunggu penempatan rak.
                    </div>
                @else
                    @foreach ($pembelianSiapMasuk as $pmb)
                        <div style="padding:10px 12px;border:1px solid var(--theme-border);border-radius:10px;margin-bottom:8px">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
                                <strong>{{ $pmb->id_pembelian }}</strong>
                                <span class="chip {{ $pmb->tanggal_diterima ? 'ok' : 'warn' }}">
                                    {{ $pmb->tanggal_diterima ? 'Diterima PLP' : 'Dalam Pengiriman' }}
                                </span>
                            </div>
                            <div class="muted" style="font-size:12.5px;margin-bottom:6px">
                                Tgl Beli: {{ $pmb->tanggal_pembelian }} &middot; Ref: {{ $pmb->id_pengajuan_plp }}
                            </div>
                            @foreach ($pmb->detail as $d)
                                <div style="font-size:13px">
                                    <strong>{{ $d->nama }}</strong> ({{ $d->kode_barang }}) &mdash; {{ $d->jumlah_dibeli }} {{ $d->satuan }}
                                </div>
                            @endforeach
                            <div style="margin-top:8px">
                                <a href="{{ route('teknisi.masuk', ['pembelian' => $pmb->id_pembelian]) }}" class="btn sec" style="padding:5px 10px;font-size:12px">
                                    Masukkan ke Rak &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- STATUS STOCK OPNAME TERAKHIR --}}
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <h3 style="margin:0">Status Stock Opname Terakhir</h3>
                    <a href="{{ route('teknisi.opname') }}" class="reset" style="padding:0">Input opname &rarr;</a>
                </div>

                @if ($opnameTerakhir->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Belum ada catatan stock opname.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Opname &amp; Bahan</th>
                                    <th>Fisik / Sistem</th>
                                    <th>Status PLP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($opnameTerakhir as $opn)
                                    @php
                                        $opnChip = match ($opn->status) {
                                            'terverifikasi' => 'ok',
                                            'ditolak' => 'bad',
                                            default => 'warn',
                                        };
                                        $opnLabel = match ($opn->status) {
                                            'terverifikasi' => 'Terverifikasi',
                                            'ditolak' => 'Ditolak',
                                            default => 'Menunggu Cek PLP',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $opn->id_opname }}</strong><br>
                                            <small class="muted">{{ $opn->barang?->nama ?? $opn->kode_barang }} &middot; {{ $opn->tanggal_opname }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $opn->stok_fisik }}</strong> / {{ $opn->stok_sistem }}
                                            @if ($opn->selisih != 0)
                                                <br><small class="muted">Selisih: {{ $opn->selisih > 0 ? '+' : '' }}{{ $opn->selisih }}</small>
                                            @endif
                                        </td>
                                        <td><span class="chip {{ $opnChip }}">{{ $opnLabel }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

