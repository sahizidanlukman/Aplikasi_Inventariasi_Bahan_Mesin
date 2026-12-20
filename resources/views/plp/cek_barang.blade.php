@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.stok') }}" class="btn sec head-cta">Stok Bahan Lab</a>
    <a href="{{ route('plp.pembelian') }}" class="btn sec head-cta">Pembelian</a>
@endsection

@push('styles')
<style>
    .tabel-opname th {
        white-space: nowrap;
    }
    .tabel-opname td {
        vertical-align: top;
    }
    .tabel-opname .col-id {
        white-space: nowrap;
        min-width: 135px;
    }
    .tabel-opname .col-bahan {
        min-width: 220px;
    }
    .tabel-opname .col-angka {
        white-space: nowrap;
        text-align: center;
    }
    .tabel-opname .rumus-opname {
        display: inline-block;
        margin-top: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        background: var(--theme-soft);
        color: var(--theme);
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    <p class="sum">
        Periksa ulang hasil kerja teknisi. Verifikasi opname menyesuaikan stok ke stok fisik, sedangkan konfirmasi
        pemasukan dan pengeluaran hanya menandai data sudah dicek (stok sudah berubah saat teknisi mencatat).
    </p>

    <div class="cards cards-3">
        <div>
            <span>Opname Menunggu</span>
            <strong style="color: {{ $statistik['opname'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">{{ $statistik['opname'] }}</strong>
        </div>
        <div>
            <span>Pemasukan Belum Dicek</span>
            <strong style="color: {{ $statistik['pemasukan'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">{{ $statistik['pemasukan'] }}</strong>
        </div>
        <div>
            <span>Pengeluaran Belum Dicek</span>
            <strong style="color: {{ $statistik['pengeluaran'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">{{ $statistik['pengeluaran'] }}</strong>
        </div>
    </div>

    <div style="display:flex;gap:8px;margin:14px 0;flex-wrap:wrap">
        <a href="{{ route('plp.cek_barang', ['tab' => 'opname']) }}" class="btn {{ $tab === 'opname' ? '' : 'sec' }}">
            Stock Opname ({{ $statistik['opname'] }})
        </a>
        <a href="{{ route('plp.cek_barang', ['tab' => 'pemasukan']) }}" class="btn {{ $tab === 'pemasukan' ? '' : 'sec' }}">
            Pemasukan ({{ $statistik['pemasukan'] }})
        </a>
        <a href="{{ route('plp.cek_barang', ['tab' => 'pengeluaran']) }}" class="btn {{ $tab === 'pengeluaran' ? '' : 'sec' }}">
            Pengeluaran ({{ $statistik['pengeluaran'] }})
        </a>
    </div>

    {{-- ===================== TAB OPNAME ===================== --}}
    @if ($tab === 'opname')
        @if ($daftarOpname->isEmpty())
            <div class="empty">Tidak ada stock opname yang menunggu verifikasi.</div>
        @else
            <div class="tablewrap">
                <table class="tabel-opname">
                    <thead>
                        <tr>
                            <th>Opname</th>
                            <th>Bahan</th>
                            <th style="text-align:center">Stok Awal</th>
                            <th style="text-align:center">Masuk</th>
                            <th style="text-align:center">Keluar</th>
                            <th style="text-align:center">Hitungan</th>
                            <th style="text-align:center">Stok Sistem</th>
                            <th style="text-align:center">Stok Fisik</th>
                            <th style="text-align:center">Selisih</th>
                            <th>Kondisi &amp; Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarOpname as $o)
                            @php
                                $warnaSelisih = $o->selisih < 0 ? 'var(--bad)' : ($o->selisih > 0 ? 'var(--warn)' : 'var(--ok)');
                                $stokBerubah = (int) $o->stok_sekarang !== (int) $o->stok_sistem;
                            @endphp
                            <tr>
                                <td class="col-id">
                                    <strong>{{ $o->id_opname }}</strong><br>
                                    <small class="muted">{{ $o->tanggal_opname }}</small><br>
                                    <small class="muted">{{ $o->nama_teknisi ?? $o->nip_teknisi }}</small>
                                </td>
                                <td class="col-bahan">
                                    <strong>{{ $o->nama_barang }}</strong><br>
                                    <small class="muted">{{ $o->kode_barang }} &middot; {{ $o->ukuran }}</small>
                                </td>
                                <td class="col-angka">
                                    {{ $o->stok_awal }} {{ $o->satuan }}
                                    @if ($o->stok_awal_perkiraan)
                                        <br><small class="muted">(perkiraan)</small>
                                    @endif
                                </td>
                                <td class="col-angka">+{{ $o->jumlah_masuk }}</td>
                                <td class="col-angka">
                                    -{{ $o->jumlah_keluar }}
                                    @if ($o->gagal_potong > 0)
                                        <br><small class="muted">gagal potong: {{ $o->gagal_potong }}</small>
                                    @endif
                                </td>
                                <td class="col-angka">
                                    <strong>{{ $o->hitungan }}</strong> {{ $o->satuan }}
                                    @if ($o->hitungan_berbeda)
                                        <br><span class="chip warn">Beda dari sistem</span>
                                    @endif
                                </td>
                                <td class="col-angka">{{ $o->stok_sistem }} {{ $o->satuan }}</td>
                                <td class="col-angka">{{ $o->stok_fisik }} {{ $o->satuan }}</td>
                                <td class="col-angka">
                                    <strong style="color: {{ $warnaSelisih }}">{{ $o->selisih > 0 ? '+' : '' }}{{ $o->selisih }}</strong>
                                </td>
                                <td>
                                    {{ $o->kondisi ?? '-' }}
                                    @if ($o->catatan)
                                        <details style="margin-top:4px">
                                            <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">Lihat detail</summary>
                                            <small class="muted">{{ $o->catatan }}</small>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                            <tr style="background:#F9FBFA">
                                <td colspan="10" style="padding:12px 14px">
                                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px">
                                        <span class="rumus-opname" style="margin-top:0">Ringkasan: {{ $o->ringkasan_hitungan }}</span>
                                        @if ($stokBerubah)
                                            <div>
                                                <span class="chip warn">Stok sekarang {{ $o->stok_sekarang }}</span>
                                                <small class="muted">berbeda dari stok sistem saat opname</small>
                                            </div>
                                        @endif
                                    </div>
                                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:12px;align-items:start">
                                        <form method="post" action="{{ route('plp.cek_barang.opname.verifikasi', $o->id_opname) }}"
                                              style="margin:0;display:flex;gap:8px;flex-wrap:wrap;align-items:center"
                                              onsubmit="return confirm('Verifikasi {{ $o->id_opname }} dan ubah stok {{ $o->nama_barang }} menjadi {{ $o->stok_fisik }}?')">
                                            @csrf
                                            <input type="text" name="catatan_plp" maxlength="1000" placeholder="Catatan PLP (opsional)" style="flex:1;min-width:160px;padding:7px 10px">
                                            @if ($stokBerubah)
                                                <label style="margin:0;font-size:12px;display:inline-flex;align-items:center;gap:4px">
                                                    <input type="checkbox" name="timpa_stok" value="1"> Tetap sesuaikan ke stok fisik
                                                </label>
                                            @endif
                                            <button type="submit" class="btn" style="padding:7px 14px;font-size:12.5px">Verifikasi</button>
                                        </form>

                                        <form method="post" action="{{ route('plp.cek_barang.opname.tolak', $o->id_opname) }}"
                                              style="margin:0;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                                            @csrf
                                            <input type="text" name="catatan_plp" minlength="5" maxlength="1000"
                                                   placeholder="Alasan penolakan (wajib)" style="flex:1;min-width:160px;padding:7px 10px" required>
                                            <button type="submit" class="btn sec" style="padding:7px 14px;font-size:12.5px">Tolak</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h2 style="margin:22px 0 8px;font-size:16px">Riwayat Keputusan Opname</h2>
        @if ($riwayatOpname->isEmpty())
            <div class="empty">Belum ada opname yang diverifikasi atau ditolak.</div>
        @else
            <div class="tablewrap">
                <table class="tabel-opname">
                    <thead>
                        <tr>
                            <th>Opname</th>
                            <th>Bahan</th>
                            <th style="text-align:center">Stok Awal</th>
                            <th style="text-align:center">Masuk</th>
                            <th style="text-align:center">Keluar</th>
                            <th style="text-align:center">Hitungan</th>
                            <th style="text-align:center">Stok Sistem</th>
                            <th style="text-align:center">Stok Fisik</th>
                            <th style="text-align:center">Selisih</th>
                            <th>Status</th>
                            <th>Catatan PLP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatOpname as $o)
                            <tr>
                                <td class="col-id"><strong>{{ $o->id_opname }}</strong><br><small class="muted">{{ $o->tanggal_opname }}</small></td>
                                <td class="col-bahan">
                                    <strong>{{ $o->nama_barang }}</strong>
                                </td>
                                <td class="col-angka">
                                    {{ $o->stok_awal }}
                                    @if ($o->stok_awal_perkiraan)
                                        <br><small class="muted">(perkiraan)</small>
                                    @endif
                                </td>
                                <td class="col-angka">+{{ $o->jumlah_masuk }}</td>
                                <td class="col-angka">
                                    -{{ $o->jumlah_keluar }}
                                    @if ($o->gagal_potong > 0)
                                        <br><small class="muted">gagal potong: {{ $o->gagal_potong }}</small>
                                    @endif
                                </td>
                                <td class="col-angka">
                                    <strong>{{ $o->hitungan }}</strong>
                                    @if ($o->hitungan_berbeda)
                                        <br><span class="chip warn">Beda</span>
                                    @endif
                                </td>
                                <td class="col-angka">{{ $o->stok_sistem }} {{ $o->satuan }}</td>
                                <td class="col-angka">{{ $o->stok_fisik }} {{ $o->satuan }}</td>
                                <td class="col-angka">{{ $o->selisih > 0 ? '+' : '' }}{{ $o->selisih }}</td>
                                <td>
                                    <span class="chip {{ $o->status === 'terverifikasi' ? 'ok' : 'bad' }}">
                                        {{ $o->status === 'terverifikasi' ? 'TERVERIFIKASI' : 'DITOLAK' }}
                                    </span>
                                </td>
                                <td>{{ $o->catatan_plp ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    {{-- ===================== TAB PEMASUKAN ===================== --}}
    @if ($tab === 'pemasukan')
        @if ($daftarPemasukan->isEmpty())
            <div class="empty">Semua pemasukan sudah dikonfirmasi.</div>
        @else
            <form method="post" action="{{ route('plp.cek_barang.konfirmasi_semua', 'pemasukan') }}"
                  style="margin-bottom:10px"
                  onsubmit="return confirm('Konfirmasi semua pemasukan yang belum dicek?')">
                @csrf
                <button type="submit" class="btn">Konfirmasi Semua ({{ $daftarPemasukan->count() }})</button>
            </form>

            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pemasukan</th>
                            <th>Sumber</th>
                            <th>Bahan Masuk</th>
                            <th>Catatan Teknisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarPemasukan as $p)
                            <tr>
                                <td>
                                    <strong>{{ $p->id_pemasukan }}</strong><br>
                                    <small class="muted">{{ $p->tanggal_masuk }} &middot; {{ $p->nama_teknisi ?? $p->nip_teknisi }}</small>
                                </td>
                                <td>{{ $p->sumber_masuk }}</td>
                                <td>
                                    @foreach ($p->detail as $d)
                                        <div>{{ $d->nama }}: <strong>+{{ $d->jumlah_masuk }}</strong> {{ $d->satuan }}</div>
                                    @endforeach
                                </td>
                                <td>{{ $p->catatan ?? '-' }}</td>
                                <td>
                                    <form method="post" action="{{ route('plp.cek_barang.pemasukan.konfirmasi', $p->id_pemasukan) }}">
                                        @csrf
                                        <button type="submit" class="btn sec" style="padding:7px 12px;font-size:12.5px">Konfirmasi</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif

    {{-- ===================== TAB PENGELUARAN ===================== --}}
    @if ($tab === 'pengeluaran')
        @if ($daftarPengeluaran->isEmpty())
            <div class="empty">Semua pengeluaran sudah dikonfirmasi.</div>
        @else
            <form method="post" action="{{ route('plp.cek_barang.konfirmasi_semua', 'pengeluaran') }}"
                  style="margin-bottom:10px"
                  onsubmit="return confirm('Konfirmasi semua pengeluaran yang belum dicek?')">
                @csrf
                <button type="submit" class="btn">Konfirmasi Semua ({{ $daftarPengeluaran->count() }})</button>
            </form>

            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pengeluaran</th>
                            <th>Keperluan</th>
                            <th>Bahan Keluar</th>
                            <th>Catatan Teknisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarPengeluaran as $p)
                            <tr>
                                <td>
                                    <strong>{{ $p->id_pengeluaran }}</strong><br>
                                    <small class="muted">{{ $p->tanggal_keluar }} &middot; {{ $p->nama_teknisi ?? $p->nip_teknisi }}</small>
                                </td>
                                <td>{{ $p->keperluan }}</td>
                                <td>
                                    @foreach ($p->detail as $d)
                                        <div>
                                            {{ $d->nama }}: <strong>-{{ $d->jumlah_keluar }}</strong> {{ $d->satuan }}
                                            @if ($d->gagal_potong)
                                                <small class="muted">(gagal potong {{ $d->gagal_potong }})</small>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td>{{ $p->catatan ?? '-' }}</td>
                                <td>
                                    <form method="post" action="{{ route('plp.cek_barang.pengeluaran.konfirmasi', $p->id_pengeluaran) }}">
                                        @csrf
                                        <button type="submit" class="btn sec" style="padding:7px 12px;font-size:12.5px">Konfirmasi</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
@endsection