@extends('layouts.app')

@section('header_cta')
    <a class="btn sec head-cta" href="{{ route('kalab.monitoring') }}">Monitoring Pengajuan</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>Menunggu Approval Kalab</span>
            <strong>{{ str_pad((string) $counts['menunggu'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Diteruskan ke Kajur</span>
            <strong>{{ str_pad((string) $counts['menunggu_kajur'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Disetujui Final (Kajur)</span>
            <strong>{{ str_pad((string) $counts['disetujui'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Ditolak / Sudah Dipesan</span>
            <strong>{{ str_pad((string) ($counts['ditolak'] + $counts['proses']), 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Filter Status Approval Pengajuan PLP">
        <a href="{{ route('kalab.approval', ['status' => 'all']) }}" class="{{ $statusFilter === 'all' ? 'on' : '' }}">
            Semua <span class="badge">{{ $counts['all'] }}</span>
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'menunggu']) }}" class="{{ $statusFilter === 'menunggu' ? 'on' : '' }}">
            Menunggu Kalab <span class="badge">{{ $counts['menunggu'] }}</span>
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'menunggu_kajur']) }}" class="{{ $statusFilter === 'menunggu_kajur' ? 'on' : '' }}">
            Menunggu Kajur <span class="badge">{{ $counts['menunggu_kajur'] }}</span>
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'disetujui']) }}" class="{{ $statusFilter === 'disetujui' ? 'on' : '' }}">
            Disetujui Kajur <span class="badge">{{ $counts['disetujui'] }}</span>
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'ditolak']) }}" class="{{ $statusFilter === 'ditolak' ? 'on' : '' }}">
            Ditolak <span class="badge">{{ $counts['ditolak'] }}</span>
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'dipesan']) }}" class="{{ $statusFilter === 'dipesan' ? 'on' : '' }}">
            Dipesan
        </a>
        <a href="{{ route('kalab.approval', ['status' => 'selesai']) }}" class="{{ $statusFilter === 'selesai' ? 'on' : '' }}">
            Selesai
        </a>
    </div>

    @if($pengajuans->isEmpty())
        <div class="empty">
            Tidak ada pengajuan pengadaan PLP pada filter status ini.
        </div>
    @else
        @foreach($pengajuans as $item)
            @php
                $chipClass = match ($item->status) {
                    'disetujui', 'selesai' => 'ok',
                    'ditolak' => 'bad',
                    default => 'warn',
                };
                $barangsTerkait = $item->getAttribute('barangs_terkait') ?? collect();
                $satuanUtama = $barangsTerkait->count() === 1 ? $barangsTerkait->first()->satuan : '';
            @endphp
            <div class="box">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px">
                    <div>
                        <h3 style="margin:0 0 4px">
                            {{ $item->id_pengajuan_plp }}
                            <span class="chip {{ $chipClass }}" style="margin-left:6px">{{ strtoupper(str_replace('_', ' ', $item->status)) }}</span>
                        </h3>
                        <div class="muted" style="font-size:13px">
                            Diajukan oleh <strong>{{ $item->plp?->user?->nama ?? $item->nip_plp }}</strong>
                            &middot; Tanggal: {{ $item->tanggal_pengajuan }}
                            &middot; Jenis: <strong>{{ $item->jenis_pengajuan === 'pengadaan_2smt' ? 'Pengadaan 2 Semester' : $item->jenis_pengajuan }}</strong>
                        </div>
                    </div>
                    @if($item->tanggal_persetujuan)
                        @php
                            $isGoodDecision = in_array((string) $item->status_persetujuan, ['disetujui', 'disetujui_kalab', 'disetujui_kajur'], true);
                        @endphp
                        <div style="text-align:right;font-size:12.5px">
                            <span class="chip {{ $isGoodDecision ? 'ok' : 'bad' }}">
                                Keputusan: {{ ucwords(str_replace('_', ' ', (string) $item->status_persetujuan)) }}
                            </span>
                            <div class="muted" style="margin-top:4px">
                                {{ $item->tanggal_persetujuan }}
                                @if($item->kalab?->dosen?->user)
                                    &middot; {{ $item->kalab->dosen->user->nama }}
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <div class="cards cards-3" style="margin-bottom:14px">
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Stok Saat Pengajuan</span>
                        <strong style="font-size:24px">{{ $item->stok_saat_itu ?? 0 }}{{ $satuanUtama ? ' ' . $satuanUtama : '' }}</strong>
                    </div>
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Stok Minimum Baru</span>
                        <strong style="font-size:24px">{{ $item->minimum_baru ?? 0 }}{{ $satuanUtama ? ' ' . $satuanUtama : '' }}</strong>
                    </div>
                    <div style="padding:12px 16px">
                        <span style="font-size:12.5px">Jumlah Usulan Pesan</span>
                        <strong style="font-size:24px">{{ $item->pesan ?? 0 }}{{ $satuanUtama ? ' ' . $satuanUtama : '' }}</strong>
                    </div>
                </div>

                @if($item->catatan)
                    <div class="calc" style="margin-bottom:14px">
                        <strong>Catatan Pengajuan &amp; Riwayat Keputusan:</strong>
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
                                            @if($pd->jenis_pengajuan === 'penelitian')
                                                <br><small class="muted">Penelitian Pribadi{{ $pd->sub_praktikum ? ' — ' . $pd->sub_praktikum : '' }}</small>
                                            @else
                                                <br><small class="muted">{{ $pd->kode_matkul ?? '-' }} &mdash; {{ $pd->matkul?->nama ?? '-' }}</small>
                                            @endif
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

                @if($item->status === 'menunggu')
                    <form method="post" action="{{ route('kalab.approval.decide', $item->id_pengajuan_plp) }}" class="form"
                          style="padding-top:12px;border-top:1px solid var(--theme-border)">
                        @csrf
                        <label for="catatan_{{ $item->id_pengajuan_plp }}">Catatan Kepala Lab (wajib diisi jika menolak)</label>
                        <textarea id="catatan_{{ $item->id_pengajuan_plp }}"
                                  name="catatan"
                                  rows="2"
                                  maxlength="1000"
                                  placeholder="Catatan persetujuan atau alasan penolakan untuk PLP..."></textarea>

                        <div style="display:flex;gap:10px;flex-wrap:wrap">
                            <button type="submit" name="keputusan" value="disetujui" class="btn">
                                &#10003; Setujui &amp; Teruskan ke Kajur
                            </button>
                            <button type="submit"
                                    name="keputusan"
                                    value="ditolak"
                                    class="btn sec"
                                    style="border-color:var(--bad);color:var(--bad)"
                                    onclick="return confirm('Tolak pengajuan {{ $item->id_pengajuan_plp }}? Pastikan alasan penolakan sudah diisi pada kolom catatan.')">
                                &#10005; Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    @endif
@endsection

