@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('mahasiswa.permintaan') }}" class="btn head-cta">+ Buat Permintaan</a>
@endsection

@push('styles')
<style>
    .btn-sm { padding: 6px 12px; font-size: 12.5px; border-radius: 8px; }
    .btn-batal { background: #FFFFFF; color: var(--bad); border: 1px solid #FDA29B; }
    .btn-batal:hover { background: var(--bad-bg); }
    .daftar-item { margin: 0; padding-left: 16px; }
    .daftar-item li { margin-bottom: 2px; }
</style>
@endpush

@section('content')
    <p class="sum">
        Pantau status seluruh permintaan bahan praktikum Anda. Permintaan yang masih menunggu masih dapat dibatalkan.
    </p>

    <form method="get" action="{{ route('mahasiswa.riwayat') }}" class="filter">
        <div>
            <label for="filterStatus">Status</label>
            <select id="filterStatus" name="status">
                <option value="">Semua Status</option>
                @foreach ($opsiStatus as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($statusDipilih === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Terapkan</button>
            <a href="{{ route('mahasiswa.riwayat') }}" class="reset">Reset</a>
        </div>
    </form>

    <h2>Riwayat Permintaan ({{ $riwayat->count() }})</h2>

    @if ($riwayat->isEmpty())
        <div class="empty">
            Belum ada permintaan{{ $statusDipilih !== '' ? ' dengan status tersebut' : '' }}.
        </div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>ID &amp; Tanggal</th>
                        <th>Praktikum</th>
                        <th>Jumlah</th>
                        <th>Bahan</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $r)
                        <tr>
                            <td>
                                <strong>{{ $r['id_permintaan'] }}</strong><br>
                                <small class="muted">{{ \Illuminate\Support\Carbon::parse($r['tanggal'])->format('d/m/Y') }}</small>
                            </td>
                            <td>
                                <strong>{{ $r['nama_matkul'] }}</strong><br>
                                <small class="muted">
                                    @if ($r['kelas']) Kelas {{ $r['kelas'] }} @endif
                                    @if ($r['sub_praktikum']) · {{ $r['sub_praktikum'] }} @endif
                                </small>
                            </td>
                            <td><strong>{{ $r['jumlah'] }}</strong></td>
                            <td>
                                @if ($r['item']->isEmpty())
                                    <span class="muted">-</span>
                                @else
                                    <ul class="daftar-item">
                                        @foreach ($r['item'] as $teks)
                                            <li>{{ $teks }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td><span class="chip {{ $r['kelas_chip'] }}">{{ $r['label_status'] }}</span></td>
                            <td>
                                @if ($r['catatan_teknisi'])
                                    <strong>Teknisi:</strong> {{ $r['catatan_teknisi'] }}
                                @endif
                                @if ($r['keperluan'])
                                    <br><small class="muted">Keperluan: {{ $r['keperluan'] }}</small>
                                @endif
                                @if (! $r['catatan_teknisi'] && ! $r['keperluan'])
                                    <span class="muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if ($r['bisa_dibatalkan'])
                                    <form method="post"
                                          action="{{ route('mahasiswa.riwayat.batal', $r['id_permintaan']) }}"
                                          onsubmit="return confirm('Batalkan permintaan {{ $r['id_permintaan'] }}?');"
                                          style="margin:0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-batal">Batalkan</button>
                                    </form>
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