@extends('layouts.app')

@section('header_cta')
    <a class="btn sec head-cta" href="{{ route('kajur.rekap', ['tab' => 'plp']) }}">Rekap Pengajuan PLP</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>Menunggu Keputusan Kajur</span>
            <strong style="{{ $counts['menunggu_kajur'] > 0 ? 'color:var(--warn)' : '' }}">
                {{ str_pad((string) $counts['menunggu_kajur'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
        <div>
            <span>Disetujui Final (Siap Beli)</span>
            <strong>{{ str_pad((string) $counts['disetujui'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong>{{ str_pad((string) $counts['ditolak'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Sudah Dipesan / Selesai</span>
            <strong>{{ str_pad((string) $counts['proses'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Filter Status Approval Final Kajur">
        <a href="{{ route('kajur.approval', ['status' => 'all']) }}" class="{{ $statusFilter === 'all' ? 'on' : '' }}">
            Semua <span class="badge">{{ $counts['all'] }}</span>
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'menunggu_kajur']) }}" class="{{ $statusFilter === 'menunggu_kajur' ? 'on' : '' }}">
            Menunggu Keputusan Kajur <span class="badge">{{ $counts['menunggu_kajur'] }}</span>
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'disetujui']) }}" class="{{ $statusFilter === 'disetujui' ? 'on' : '' }}">
            Disetujui Final <span class="badge">{{ $counts['disetujui'] }}</span>
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'ditolak']) }}" class="{{ $statusFilter === 'ditolak' ? 'on' : '' }}">
            Ditolak <span class="badge">{{ $counts['ditolak'] }}</span>
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'dipesan']) }}" class="{{ $statusFilter === 'dipesan' ? 'on' : '' }}">
            Dipesan
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'selesai']) }}" class="{{ $statusFilter === 'selesai' ? 'on' : '' }}">
            Selesai
        </a>
        <a href="{{ route('kajur.approval', ['status' => 'menunggu']) }}" class="{{ $statusFilter === 'menunggu' ? 'on' : '' }}">
            Di Kalab <span class="badge">{{ $counts['menunggu_kalab'] }}</span>
        </a>
    </div>

    @if($pengajuans->isEmpty())
        <div class="empty">
            Tidak ada pengajuan pengadaan pada filter status ini.
        </div>
    @else
        @foreach($pengajuans as $item)
            @php
                $chipClass = match ($item->status) {
                    'disetujui', 'selesai' => 'ok',
                    'ditolak' => 'bad',
                    default => 'warn',
                };
                $statusLabel = match ($item->status) {
                    'menunggu' => 'MENUNGGU KALAB',
                    'menunggu_kajur' => 'MENUNGGU KEPUTUSAN KAJUR',
                    'disetujui' => 'DISETUJUI FINAL (SIAP BELI)',
                    'ditolak' => 'DITOLAK',
                    'dipesan' => 'SEDANG DIPESAN PLP',
                    'selesai' => 'SELESAI DITERIMA',
                    default => strtoupper(str_replace('_', ' ', (string) $item->status)),
                };
                $isGoodDecision = in_array((string) $item->status_persetujuan, ['disetujui', 'disetujui_kalab', 'disetujui_kajur'], true);
            @endphp
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px">
                    <div>
                        <h3 style="margin:0 0 4px">
                            {{ $item->id_pengajuan_plp }}
                            <span class="chip {{ $chipClass }}" style="margin-left:6px">{{ $statusLabel }}</span>
                        </h3>
                        <div class="muted" style="font-size:13px">
                            Diajukan oleh <strong>{{ $item->plp?->user?->nama ?? $item->nip_plp }}</strong>
                            &middot; Tanggal: {{ $item->tanggal_pengajuan }}
                            &middot; Jenis: <strong>{{ $item->jenis_pengajuan === 'pengadaan_2smt' ? 'Pengadaan 2 Semester' : $item->jenis_pengajuan }}</strong>
                        </div>
                        <div class="muted" style="font-size:12px;margin-top:4px">
                            Alur Persetujuan:
                            <strong>1. Dosen</strong> &rarr;
                            <strong>2. PLP</strong> &rarr;
                            <strong>3. Kalab{{ $item->kalab?->dosen?->user ? ' (' . $item->kalab->dosen->user->nama . ')' : '' }}</strong> &rarr;
                            <strong>4. Kajur (Penentu Akhir)</strong>
                        </div>
                    </div>
                    @if($item->tanggal_persetujuan && $item->status_persetujuan)
                        <div style="text-align:right;font-size:12.5px">
                            <span class="chip {{ $isGoodDecision ? 'ok' : 'bad' }}">
                                Tahap Terakhir: {{ ucwords(str_replace('_', ' ', (string) $item->status_persetujuan)) }}
                            </span>
                            <div class="muted" style="margin-top:4px">{{ $item->tanggal_persetujuan }}</div>
                        </div>
                    @endif
                </div>

                <div class="cards cards-3" style="margin-bottom:14px">
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Stok Saat Pengajuan</span>
                        <strong style="font-size:24px">{{ $item->stok_saat_itu ?? 0 }}</strong>
                    </div>
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Stok Minimum Baru</span>
                        <strong style="font-size:24px">{{ $item->minimum_baru ?? 0 }}</strong>
                    </div>
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Jumlah Usulan Pesan</span>
                        <strong style="font-size:24px">{{ $item->pesan ?? 0 }}</strong>
                    </div>
                </div>

                @if($item->catatan)
                    <div class="calc" style="margin-bottom:14px">
                        <strong>Catatan Pengajuan &amp; Riwayat Keputusan (PLP / Kalab / Kajur):</strong>
                        <div style="margin-top:4px">{!! nl2br(e($item->catatan)) !!}</div>
                    </div>
                @endif

                @if($item->pengajuanDosens->isNotEmpty())
                    <div style="margin-bottom:14px">
                        <strong style="display:block;font-size:13px;margin-bottom:8px">
                            Rujukan Pengajuan Dosen Terkait ({{ $item->pengajuanDosens->count() }} pengajuan)
                        </strong>
                        <div class="tablewrap">
                            <table>
                                <tr>
                                    <th>ID Pengajuan Dosen</th>
                                    <th>Dosen &amp; Matkul</th>
                                    <th>Kelas / Mhs</th>
                                    <th>Bahan Diminta</th>
                                </tr>
                                @foreach($item->pengajuanDosens as $pd)
                                    <tr>
                                        <td><strong>{{ $pd->id_pengajuan_dosen }}</strong><br><small class="muted">{{ $pd->tanggal_pengajuan }}</small></td>
                                        <td>
                                            {{ $pd->dosen?->user?->nama ?? $pd->nip_dosen }}
                                            <br><small class="muted">{{ $pd->kode_matkul }} &mdash; {{ $pd->matkul?->nama ?? '-' }}</small>
                                        </td>
                                        <td>
                                            {{ $pd->kelas ?? '-' }}
                                            @if($pd->jml_mhs)
                                                <br><small class="muted">{{ $pd->jml_mhs }} mhs</small>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach($pd->barangs as $brg)
                                                <div><strong>{{ $brg->nama }}</strong> ({{ $brg->kode_barang }}) &mdash; {{ $brg->pivot->jumlah_diminta }} {{ $brg->satuan }}</div>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    </div>
                @endif

                @if($item->status === 'menunggu_kajur')
                    <form method="post" action="{{ route('kajur.approval.decide', $item->id_pengajuan_plp) }}" class="form"
                          style="padding-top:12px;border-top:1px solid var(--theme-border)">
                        @csrf
                        <label for="catatan_kajur_{{ $item->id_pengajuan_plp }}">
                            Catatan / Keputusan Akhir Ketua Jurusan (wajib diisi jika menolak)
                        </label>
                        <textarea id="catatan_kajur_{{ $item->id_pengajuan_plp }}"
                                  name="catatan"
                                  rows="2"
                                  maxlength="1000"
                                  placeholder="Catatan persetujuan anggaran/pembelian atau alasan penolakan untuk PLP &amp; Kalab..."></textarea>

                        <div style="display:flex;gap:10px;flex-wrap:wrap">
                            <button type="submit" name="keputusan" value="disetujui" class="btn">
                                &#10003; Setujui Pembelian (Keputusan Final)
                            </button>
                            <button type="submit"
                                    name="keputusan"
                                    value="ditolak"
                                    class="btn sec"
                                    style="border-color:var(--bad);color:var(--bad)"
                                    onclick="return confirm('Tolak final pengadaan {{ $item->id_pengajuan_plp }}? Jika ditolak, PLP tidak dapat membeli bahan ini.')">
                                &#10005; Tolak Pengadaan
                            </button>
                        </div>
                    </form>
                @elseif($item->status === 'menunggu')
                    <div class="muted" style="font-size:12.5px;padding-top:8px;border-top:1px solid #EEF2F6">
                        Pengajuan ini masih berada pada tahap verifikasi <strong>Kepala Lab (Kalab)</strong>. Tombol keputusan akhir Kajur akan aktif setelah Kalab menyetujui dan meneruskannya.
                    </div>
                @endif
            </div>
        @endforeach
    @endif
@endsection

