@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.stok') }}" class="btn sec head-cta">Lihat Stok Sistem</a>
@endsection

@section('content')
    <p class="sum">
        Catat hasil penghitungan fisik bahan di laboratorium. Data yang dikirim berstatus <strong>menunggu cek PLP</strong> hingga diverifikasi oleh PLP.
    </p>

    <div class="cards">
        <div>
            <span>Menunggu Verifikasi PLP</span>
            <strong style="color: {{ $statistik['menunggu'] > 0 ? 'var(--warn)' : 'var(--ok)' }}">
                {{ $statistik['menunggu'] }}
            </strong>
        </div>
        <div>
            <span>Terverifikasi</span>
            <strong style="color: var(--ok)">{{ $statistik['terverifikasi'] }}</strong>
        </div>
        <div>
            <span>Ditolak PLP</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
        <div>
            <span>Total Opname</span>
            <strong>{{ $statistik['total'] }}</strong>
        </div>
    </div>

    <div class="box form">
        <h3>Form Input Stock Opname</h3>
        <form method="post" action="{{ route('teknisi.opname.simpan') }}">
            @csrf

            <div class="grid3">
                <div>
                    <label for="tanggal_opname">Tanggal Opname *</label>
                    <input id="tanggal_opname" type="date" name="tanggal_opname" value="{{ old('tanggal_opname', now()->toDateString()) }}" required>
                </div>
                <div>
                    <label for="kode_barang">Pilih Bahan / Barang *</label>
                    <select id="kode_barang" name="kode_barang" required>
                        <option value="">-- Pilih Bahan --</option>
                        @foreach ($daftarBarang as $brg)
                            <option value="{{ $brg->kode_barang }}"
                                    data-stok="{{ $brg->stok }}"
                                    data-satuan="{{ $brg->satuan }}"
                                    @selected(old('kode_barang', $selectedBarang) === $brg->kode_barang)>
                                {{ $brg->kode_barang }} — {{ $brg->nama }} (Stok Sistem: {{ $brg->stok }} {{ $brg->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stok_fisik">Stok Fisik Hasil Hitung *</label>
                    <input id="stok_fisik" type="number" name="stok_fisik" min="0" max="1000000"
                           value="{{ old('stok_fisik') }}" placeholder="Jumlah fisik di rak" required>
                </div>
            </div>

            <div id="infoSelisih" class="calc" style="display:none;margin-bottom:12px"></div>

            <div class="grid2">
                <div>
                    <label for="kondisi">Kondisi Bahan</label>
                    <input id="kondisi" type="text" name="kondisi" maxlength="100"
                           value="{{ old('kondisi', 'Sesuai / Baik') }}"
                           placeholder="mis. Sesuai / Baik, Rusak Ringan, Berkurang">
                </div>
                <div>
                    <label for="catatan">Catatan Pemeriksaan Fisik (Opsional)</label>
                    <input id="catatan" type="text" name="catatan" maxlength="1000"
                           value="{{ old('catatan') }}"
                           placeholder="mis. Pengecekan rutin Rak A-02">
                </div>
            </div>

            <button type="submit" class="btn">Kirim Stock Opname ke PLP</button>
        </form>
    </div>

    <div class="box">
        <h3>Riwayat Stock Opname &amp; Verifikasi PLP</h3>
        <p class="sum">Daftar hasil opname yang sudah diinput beserta keputusan verifikasi dari PLP.</p>

        @if ($riwayatOpname->isEmpty())
            <div class="empty" style="margin-bottom:0">Belum ada riwayat stock opname.</div>
        @else
            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Bahan</th>
                            <th>Stok Sistem</th>
                            <th>Stok Fisik</th>
                            <th>Selisih</th>
                            <th>Kondisi &amp; Catatan</th>
                            <th>Status &amp; Verifikasi PLP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatOpname as $opn)
                            @php
                                $chip = match ($opn->status) {
                                    'terverifikasi' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                                $label = match ($opn->status) {
                                    'terverifikasi' => 'Terverifikasi',
                                    'ditolak' => 'Ditolak',
                                    default => 'Menunggu Cek PLP',
                                };
                                $warnaSelisih = $opn->selisih < 0 ? 'var(--bad)' : ($opn->selisih > 0 ? 'var(--warn)' : 'var(--ok)');
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $opn->id_opname }}</strong><br>
                                    <small class="muted">{{ $opn->tanggal_opname }}</small>
                                </td>
                                <td>
                                    <strong>{{ $opn->barang?->nama ?? $opn->kode_barang }}</strong><br>
                                    <small class="muted">{{ $opn->kode_barang }}</small>
                                </td>
                                <td>{{ $opn->stok_sistem }} {{ $opn->barang?->satuan }}</td>
                                <td><strong>{{ $opn->stok_fisik }}</strong> {{ $opn->barang?->satuan }}</td>
                                <td>
                                    <strong style="color: {{ $warnaSelisih }}">
                                        {{ $opn->selisih > 0 ? '+' : '' }}{{ $opn->selisih }}
                                    </strong>
                                </td>
                                <td>
                                    {{ $opn->kondisi ?? '-' }}
                                    @if ($opn->catatan)
                                        <br><small class="muted">{{ $opn->catatan }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="chip {{ $chip }}">{{ $label }}</span>
                                    @if ($opn->plp?->user)
                                        <br><small class="muted">PLP: {{ $opn->plp->user->nama }}</small>
                                    @endif
                                    @if ($opn->catatan_plp)
                                        <br><small class="muted">Catatan PLP: {{ $opn->catatan_plp }}</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const barangSelect = document.getElementById('kode_barang');
    const fisikInput = document.getElementById('stok_fisik');
    const infoSelisih = document.getElementById('infoSelisih');

    function updateSelisih() {
        const opt = barangSelect?.selectedOptions[0];
        const sistem = opt && opt.dataset.stok !== undefined ? parseInt(opt.dataset.stok, 10) : null;
        const satuan = opt?.dataset.satuan || '';
        const fisikRaw = fisikInput?.value;

        if (sistem === null || Number.isNaN(sistem) || fisikRaw === '') {
            infoSelisih.style.display = 'none';
            return;
        }

        const fisik = parseInt(fisikRaw, 10) || 0;
        const selisih = fisik - sistem;
        const tanda = selisih > 0 ? '+' : '';
        infoSelisih.style.display = 'block';
        infoSelisih.innerHTML = '<strong>Perbandingan Otomatis:</strong> Stok Sistem = <strong>' + sistem + ' ' + satuan
            + '</strong> &middot; Stok Fisik = <strong>' + fisik + ' ' + satuan
            + '</strong> &middot; Selisih = <strong>' + tanda + selisih + ' ' + satuan + '</strong>';
    }

    barangSelect?.addEventListener('change', updateSelisih);
    fisikInput?.addEventListener('input', updateSelisih);
    updateSelisih();
})();
</script>
@endpush

