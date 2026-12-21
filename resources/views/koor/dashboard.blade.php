@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta" href="{{ route('koor.usulan') }}">+ Usulan RPS</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>MK Dikoordinasi</span>
            <strong>{{ str_pad((string) $kpi['total_mk'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Siap Praktikum</span>
            <strong style="color:var(--ok)">{{ str_pad((string) $kpi['mk_terpenuhi'], 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Dalam Proses</span>
            <strong style="{{ $kpi['mk_proses'] > 0 ? 'color:var(--warn)' : '' }}">
                {{ str_pad((string) $kpi['mk_proses'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
        <div>
            <span>Belum / Perlu Cek</span>
            <strong style="{{ $kpi['mk_perhatian'] > 0 ? 'color:var(--bad)' : '' }}">
                {{ str_pad((string) $kpi['mk_perhatian'], 2, '0', STR_PAD_LEFT) }}
            </strong>
        </div>
    </div>

    @if($rekapMatkul->isEmpty())
        <div class="box">
            <div class="empty">
                Belum ada mata kuliah yang menetapkan Anda sebagai Koordinator MK. Atur di menu <strong>Admin &rarr; Master Matkul</strong>.
            </div>
        </div>
    @else
        @foreach($rekapMatkul as $item)
            @php
                $mk = $item['matkul'];
                $st = $item['status'];
            @endphp
            <div class="box" style="margin-bottom:16px">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px">
                    <div>
                        <h3 style="margin:0 0 2px">
                            {{ $mk->kode }} &mdash; {{ $mk->nama }}
                            <span class="chip {{ $st['chip'] }}" style="margin-left:6px">{{ $st['label'] }}</span>
                        </h3>
                        <small class="muted">
                            {{ $mk->prodi }} &middot; Smt {{ $mk->semester }} &middot;
                            Pengampu: {{ $mk->dosens->map(fn ($d) => $d->user?->nama ?? $d->nip)->implode(', ') ?: '-' }}
                        </small>
                    </div>
                    <a class="btn" style="padding:7px 12px;font-size:12.5px" href="{{ route('koor.usulan', ['matkul' => $mk->kode]) }}">
                        + Usulkan Bahan
                    </a>
                </div>

                {{-- RPS / JOBSHEET RINGKAS --}}
                <form method="post" action="{{ route('koor.matkul.rps', $mk->kode) }}"
                      style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
                    @csrf
                    @method('PATCH')
                    <strong style="font-size:12.5px">RPS / Jobsheet:</strong>
                    <input type="text"
                           name="jobsheet"
                           value="{{ $mk->jobsheet ?? '' }}"
                           maxlength="255"
                           placeholder="Isi standar jobsheet RPS..."
                           style="flex:1 1 240px;margin:0;padding:7px 10px">
                    <button type="submit" class="btn sec" style="padding:7px 12px;font-size:12.5px">Simpan RPS</button>
                </form>

                {{-- TABEL PEMENUHAN BAHAN --}}
                @if($item['bahan']->isEmpty())
                    <div class="empty">Belum ada usulan bahan untuk {{ $mk->kode }}.</div>
                @else
                    <div class="tablewrap">
                        <table>
                            <tr>
                                <th>Bahan</th>
                                <th>Jenis</th>
                                <th>Kebutuhan</th>
                                <th>Stok Lab</th>
                                <th>Status</th>
                            </tr>
                            @foreach($item['bahan'] as $b)
                                <tr>
                                    <td>
                                        <strong>{{ $b['nama_barang'] }}</strong>
                                        <small class="muted">({{ $b['kode_barang'] }})</small>
                                    </td>
                                    <td>
                                        <span class="chip {{ $b['jenis'] === 'usulan_2smt' ? 'warn' : 'ok' }}">
                                            {{ $b['jenis'] === 'usulan_2smt' ? '2 Smt' : 'Pakai' }}
                                        </span>
                                    </td>
                                    <td><strong>{{ $b['jumlah_diminta'] }}</strong> {{ $b['satuan'] }}</td>
                                    <td>
                                        <strong style="{{ $b['stok_lab'] < $b['jumlah_diminta'] ? 'color:var(--bad)' : 'color:var(--ok)' }}">
                                            {{ $b['stok_lab'] }}
                                        </strong> {{ $b['satuan'] }}
                                    </td>
                                    <td><span class="chip {{ $b['tahap_chip'] }}">{{ $b['tahap_label'] }}</span></td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
@endsection
