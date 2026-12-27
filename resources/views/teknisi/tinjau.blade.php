@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.keluar') }}" class="btn sec head-cta">Catat Barang Keluar</a>
@endsection

@section('content')
    <p class="sum">
        Tinjau permintaan pengambilan bahan praktikum mahasiswa. Menyetujui permintaan akan membuat Berita Acara pengambilan, mencatat barang keluar, dan memotong stok secara otomatis.
    </p>

    <div class="cards">
        <div>
            <span>Menunggu Tinjauan</span>
            <strong style="color: {{ $statistik['menunggu'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">
                {{ $statistik['menunggu'] }}
            </strong>
        </div>
        <div>
            <span>Selesai / Diserahkan</span>
            <strong style="color: var(--ok)">{{ $statistik['selesai'] }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
        <div>
            <span>Total Permintaan</span>
            <strong>{{ $statistik['total'] }}</strong>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Filter Status Permintaan Mahasiswa">
        <a href="{{ route('teknisi.tinjau', ['status' => 'menunggu']) }}" class="{{ $status === 'menunggu' ? 'on' : '' }}">
            Menunggu <span class="badge">{{ $statistik['menunggu'] }}</span>
        </a>
        <a href="{{ route('teknisi.tinjau', ['status' => 'selesai']) }}" class="{{ $status === 'selesai' ? 'on' : '' }}">
            Selesai <span class="badge">{{ $statistik['selesai'] }}</span>
        </a>
        <a href="{{ route('teknisi.tinjau', ['status' => 'ditolak']) }}" class="{{ $status === 'ditolak' ? 'on' : '' }}">
            Ditolak <span class="badge">{{ $statistik['ditolak'] }}</span>
        </a>
        <a href="{{ route('teknisi.tinjau', ['status' => 'semua']) }}" class="{{ $status === 'semua' ? 'on' : '' }}">
            Semua <span class="badge">{{ $statistik['total'] }}</span>
        </a>
    </div>

    @if ($daftar->isEmpty())
        <div class="empty">
            Tidak ada permintaan mahasiswa pada status yang dipilih.
        </div>
    @else
        @foreach ($daftar as $pm)
            @php
                $chipClass = match ($pm->status) {
                    'selesai', 'disetujui' => 'ok',
                    'ditolak' => 'bad',
                    'menunggu' => 'warn',
                    default => '',
                };
                $barangsPengajuan = $pm->pengajuanDosen?->barangs ?? collect();
                $opsiBarang = $barangsPengajuan->isNotEmpty() ? $barangsPengajuan : $semuaBarang;
                $defaultBarang = $opsiBarang->first();
                $defaultJumlah = max(1, (int) ceil((float) $pm->jumlah));
                $raksTersedia = $defaultBarang
                    ? $penempatanPerBarang->get($defaultBarang->kode_barang, collect())
                    : collect();
            @endphp

            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px">
                    <div>
                        <h3 style="margin:0 0 4px">
                            {{ $pm->mahasiswa?->user?->nama ?? $pm->nim }}
                            <span class="chip {{ $chipClass }}" style="margin-left:6px">{{ strtoupper($pm->status) }}</span>
                        </h3>
                        <div class="muted" style="font-size:13px">
                            <strong>{{ $pm->id_permintaan }}</strong>
                            &middot; NIM: {{ $pm->nim }}
                            &middot; {{ $pm->mahasiswa?->prodi ?? '-' }} ({{ $pm->kelas ?? '-' }})
                            &middot; Tanggal: {{ $pm->tanggal_permintaan }}
                        </div>
                    </div>
                    <div style="text-align:right;font-size:13px">
                        <span class="chip ok">{{ ucfirst($pm->tipe_ambil) }}</span>
                        <div class="muted" style="margin-top:4px">
                            Jumlah Diminta: <strong>{{ rtrim(rtrim(number_format((float) $pm->jumlah, 2, '.', ''), '0'), '.') }}</strong>
                        </div>
                    </div>
                </div>

                <div class="calc" style="margin-bottom:12px;font-size:13px">
                    <div>
                        <strong>Rujukan Praktikum:</strong>
                        {{ $pm->pengajuanDosen?->kode_matkul ?? '-' }} &mdash; {{ $pm->pengajuanDosen?->matkul?->nama ?? '-' }}
                        @if ($pm->sub_praktikum)
                            &middot; Sub: {{ $pm->sub_praktikum }}
                        @endif
                    </div>
                    @if ($barangsPengajuan->isNotEmpty())
                        <div style="margin-top:4px">
                            <strong>Bahan Pengajuan:</strong>
                            @foreach ($barangsPengajuan as $bp)
                                <span>{{ $bp->nama }} ({{ $bp->kode_barang }}, stok tersedia: <strong>{{ $bp->stok }} {{ $bp->satuan }}</strong>)</span>{{ !$loop->last ? '; ' : '' }}
                            @endforeach
                        </div>
                    @endif
                    @if ($pm->catatan)
                        <div style="margin-top:4px">
                            <strong>{{ $pm->status === 'ditolak' ? 'Alasan Ditolak:' : 'Keperluan / Catatan:' }}</strong>
                            {{ $pm->catatan }}
                        </div>
                    @endif
                </div>

                @if ($pm->formPengambilan)
                    <div style="padding:10px 14px;border:1px solid #BBF7D0;background:var(--ok-bg);border-radius:10px;font-size:13px">
                        <strong>Berita Acara Pengambilan:</strong> {{ $pm->formPengambilan->nomor_form }}
                        ({{ $pm->formPengambilan->tanggal_ambil }})
                        &mdash;
                        @foreach ($pm->formPengambilan->barangs as $fb)
                            <span><strong>{{ $fb->nama }}</strong> ({{ $fb->pivot->jumlah_diambil }} {{ $fb->satuan }}, kondisi: {{ $fb->pivot->kondisi_barang ?? 'Baik' }})</span>
                        @endforeach
                        @if ($pm->formPengambilan->catatan)
                            <div class="muted" style="margin-top:4px">Catatan Teknisi: {{ $pm->formPengambilan->catatan }}</div>
                        @endif
                    </div>
                @endif

                @if ($pm->status === 'menunggu')
                    <div class="grid2" style="padding-top:12px;border-top:1px solid var(--theme-border);margin-top:8px">
                        {{-- FORM SETUJUI & SERAHKAN --}}
                        <form method="post" action="{{ route('teknisi.tinjau.setujui', $pm->id_permintaan) }}" class="form">
                            @csrf
                            <h4 style="margin:0 0 10px;font-size:14.5px;color:var(--ok)">Setujui &amp; Serahkan Bahan</h4>

                            <label for="brg_{{ $pm->id_permintaan }}">Bahan yang Diserahkan *</label>
                            <select id="brg_{{ $pm->id_permintaan }}" name="kode_barang" required>
                                @foreach ($opsiBarang as $b)
                                    <option value="{{ $b->kode_barang }}" @selected($defaultBarang?->kode_barang === $b->kode_barang)>
                                        {{ $b->nama }} ({{ $b->kode_barang }} · Stok: {{ $b->stok }} {{ $b->satuan }})
                                    </option>
                                @endforeach
                            </select>

                            <div class="grid2" style="gap:10px">
                                <div>
                                    <label for="jml_{{ $pm->id_permintaan }}">Jumlah Diserahkan *</label>
                                    <input id="jml_{{ $pm->id_permintaan }}" type="number" name="jumlah_diambil"
                                           min="1" max="1000000" value="{{ $defaultJumlah }}" required>
                                </div>
                                <div>
                                    <label for="knd_{{ $pm->id_permintaan }}">Kondisi Bahan</label>
                                    <input id="knd_{{ $pm->id_permintaan }}" type="text" name="kondisi_barang"
                                           value="Baik" maxlength="100">
                                </div>
                            </div>

                            <label for="rak_{{ $pm->id_permintaan }}">Ambil dari Rak (Opsional / Otomatis)</label>
                            <select id="rak_{{ $pm->id_permintaan }}" name="lokasi_rak">
                                <option value="">Otomatis dari rak tersedia</option>
                                @foreach ($raksTersedia as $rk)
                                    <option value="{{ $rk->id_area }}|{{ $rk->nomor_lemari }}|{{ $rk->nomor_rak }}">
                                        {{ $rk->nama_area }} / {{ $rk->nomor_lemari }} / {{ $rk->nomor_rak }} (di rak: {{ $rk->jumlah_di_rak }})
                                    </option>
                                @endforeach
                            </select>

                            <label for="cat_ok_{{ $pm->id_permintaan }}">Catatan Serah Terima (Opsional)</label>
                            <input id="cat_ok_{{ $pm->id_permintaan }}" type="text" name="catatan" maxlength="1000" placeholder="mis. Bahan sudah dipotong sesuai jobsheet">

                            <button type="submit" class="btn">&#10003; Setujui &amp; Serahkan Bahan</button>
                        </form>

                        {{-- FORM TOLAK --}}
                        <form method="post" action="{{ route('teknisi.tinjau.tolak', $pm->id_permintaan) }}" class="form">
                            @csrf
                            <h4 style="margin:0 0 10px;font-size:14.5px;color:var(--bad)">Tolak Permintaan</h4>

                            <label for="alasan_{{ $pm->id_permintaan }}">Alasan Penolakan *</label>
                            <textarea id="alasan_{{ $pm->id_permintaan }}" name="alasan" rows="4" maxlength="1000"
                                      placeholder="Jelaskan alasan penolakan (mis. stok kosong atau belum jadwal praktikum)..." required></textarea>

                            <button type="submit" class="btn sec" style="border-color:var(--bad);color:var(--bad)"
                                    onclick="return confirm('Tolak permintaan {{ $pm->id_permintaan }}?')">
                                &#10005; Tolak Permintaan
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
@endsection

