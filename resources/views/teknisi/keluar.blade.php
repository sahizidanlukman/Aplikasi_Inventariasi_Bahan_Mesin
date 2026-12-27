@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.stok') }}" class="btn sec head-cta">Lihat Stok &amp; Rak</a>
@endsection

@section('content')
    <p class="sum">
        Catat pengeluaran bahan manual untuk kebutuhan praktikum kelas, dosen, atau pemotongan bahan. Sistem memvalidasi agar stok tidak pernah bernilai negatif.
    </p>

    <div class="box form">
        <h3>Form Pencatatan Barang Keluar</h3>
        <form method="post" action="{{ route('teknisi.keluar.simpan') }}">
            @csrf

            <div class="grid3">
                <div>
                    <label for="tanggal_keluar">Tanggal Keluar *</label>
                    <input id="tanggal_keluar" type="date" name="tanggal_keluar" value="{{ old('tanggal_keluar', now()->toDateString()) }}" required>
                </div>
                <div>
                    <label for="keperluan">Keperluan *</label>
                    <input id="keperluan" type="text" name="keperluan" maxlength="100"
                           value="{{ old('keperluan') }}"
                           placeholder="mis. Praktikum Kelas 2B-TM / Pemotongan" required>
                </div>
                <div>
                    <label for="gagal_potong">Gagal Potong (Opsional)</label>
                    <input id="gagal_potong" type="number" name="gagal_potong" min="0" max="1000000"
                           value="{{ old('gagal_potong', 0) }}">
                </div>
            </div>

            <div class="grid3">
                <div>
                    <label for="kode_barang">Pilih Bahan / Barang *</label>
                    <select id="kode_barang" name="kode_barang" required>
                        <option value="">-- Pilih Bahan --</option>
                        @foreach ($daftarBarang as $brg)
                            <option value="{{ $brg->kode_barang }}"
                                    data-stok="{{ $brg->stok }}"
                                    data-satuan="{{ $brg->satuan }}"
                                    @selected(old('kode_barang', $selectedBarang) === $brg->kode_barang)>
                                {{ $brg->kode_barang }} — {{ $brg->nama }} (Stok: {{ $brg->stok }} {{ $brg->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jumlah_keluar">Jumlah Keluar *</label>
                    <input id="jumlah_keluar" type="number" name="jumlah_keluar" min="1" max="1000000"
                           value="{{ old('jumlah_keluar') }}" placeholder="Jumlah keluar" required>
                    <small id="infoStokKeluar" class="muted"></small>
                </div>
                <div>
                    <label for="lokasi_rak">Ambil dari Rak (Opsional / Otomatis)</label>
                    <select id="lokasi_rak" name="lokasi_rak">
                        <option value="">Otomatis dari rak tersedia</option>
                        @foreach ($penempatanPerBarang as $kodeBrg => $raks)
                            @foreach ($raks as $rk)
                                <option value="{{ $rk->id_area }}|{{ $rk->nomor_lemari }}|{{ $rk->nomor_rak }}"
                                        data-barang="{{ $kodeBrg }}"
                                        @selected(old('lokasi_rak') === $rk->id_area . '|' . $rk->nomor_lemari . '|' . $rk->nomor_rak)>
                                    {{ $rk->nama_area }} / {{ $rk->nomor_lemari }} / {{ $rk->nomor_rak }} (di rak: {{ $rk->jumlah_di_rak }})
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>

            <label for="catatan">Catatan Pengeluaran (Opsional)</label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="1000" placeholder="Catatan tambahan mengenai pemakaian atau pemotongan...">{{ old('catatan') }}</textarea>

            <button type="submit" class="btn">Simpan Barang Keluar</button>
        </form>
    </div>

    <div class="box">
        <h3>Riwayat Barang Keluar Terbaru</h3>
        <p class="sum">Catatan barang keluar terbaru beserta status pemeriksaan dari PLP.</p>

        @if ($riwayatKeluar->isEmpty())
            <div class="empty" style="margin-bottom:0">Belum ada catatan barang keluar.</div>
        @else
            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Keperluan</th>
                            <th>Bahan &amp; Jumlah Keluar</th>
                            <th>Teknisi</th>
                            <th>Status Cek PLP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatKeluar as $klr)
                            <tr>
                                <td>
                                    <strong>{{ $klr->id_pengeluaran }}</strong><br>
                                    <small class="muted">{{ $klr->tanggal_keluar }}</small>
                                </td>
                                <td>
                                    <strong>{{ $klr->keperluan }}</strong>
                                    @if ($klr->catatan)
                                        <br><small class="muted">{{ $klr->catatan }}</small>
                                    @endif
                                </td>
                                <td>
                                    @foreach ($klr->barangs as $brg)
                                        <div>
                                            <strong>{{ $brg->nama }}</strong> ({{ $brg->kode_barang }}) &mdash;
                                            <strong>-{{ $brg->pivot->jumlah_keluar }} {{ $brg->satuan }}</strong>
                                            @if ((int) ($brg->pivot->gagal_potong ?? 0) > 0)
                                                <small class="muted">(gagal potong: {{ $brg->pivot->gagal_potong }})</small>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td>{{ $klr->teknisi?->user?->nama ?? $klr->nip_teknisi }}</td>
                                <td>
                                    <span class="chip {{ $klr->dicek_plp ? 'ok' : 'warn' }}">
                                        {{ $klr->dicek_plp ? 'Sudah Dicek PLP' : 'Menunggu Cek PLP' }}
                                    </span>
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
    const rakSelect = document.getElementById('lokasi_rak');
    const infoStok = document.getElementById('infoStokKeluar');
    const jumlahInput = document.getElementById('jumlah_keluar');
    const rakOptions = Array.from(rakSelect.querySelectorAll('option[data-barang]'));

    function syncBarang() {
        const kode = barangSelect.value;
        const opt = barangSelect.selectedOptions[0];
        const stok = opt && opt.dataset.stok !== undefined ? parseInt(opt.dataset.stok, 10) : null;
        const satuan = opt?.dataset.satuan || '';

        if (stok !== null && !Number.isNaN(stok)) {
            infoStok.textContent = 'Stok tersedia: ' + stok + ' ' + satuan;
            jumlahInput.max = Math.max(1, stok);
        } else {
            infoStok.textContent = '';
            jumlahInput.max = 1000000;
        }

        const prevRak = rakSelect.value;
        let stillValid = false;
        rakOptions.forEach((ro) => {
            const match = !kode || ro.dataset.barang === kode;
            ro.hidden = !match;
            ro.disabled = !match;
            if (match && ro.value === prevRak) stillValid = true;
        });
        if (!stillValid) rakSelect.value = '';
    }

    barangSelect?.addEventListener('change', syncBarang);
    syncBarang();
})();
</script>
@endpush

