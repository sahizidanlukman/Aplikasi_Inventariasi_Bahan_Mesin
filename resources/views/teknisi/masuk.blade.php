@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('teknisi.stok') }}" class="btn sec head-cta">Lihat Stok &amp; Rak</a>
@endsection

@section('content')
    <p class="sum">
        Catat penerimaan barang masuk (dari pembelian PLP maupun masuk langsung) sekaligus tentukan lokasi penyimpanannya pada hierarki Area &rarr; Lemari &rarr; Rak.
    </p>

    <div class="box form">
        <h3>Form Penerimaan Barang Masuk &amp; Penempatan Rak</h3>
        <form method="post" action="{{ route('teknisi.masuk.simpan') }}" id="formBarangMasuk">
            @csrf

            <div class="grid3">
                <div>
                    <label for="sumber_jenis">Sumber Barang Masuk *</label>
                    <select id="sumber_jenis" name="sumber_jenis" required>
                        <option value="pembelian_plp" @selected(old('sumber_jenis', $selectedPembelian !== '' ? 'pembelian_plp' : 'langsung') === 'pembelian_plp')>
                            Rujukan Pembelian PLP
                        </option>
                        <option value="langsung" @selected(old('sumber_jenis', $selectedPembelian !== '' ? 'pembelian_plp' : 'langsung') === 'langsung')>
                            Masuk Langsung / Pengembalian / Hibah
                        </option>
                    </select>
                </div>

                <div id="wrapPembelianPlp">
                    <label for="id_pembelian">Pilih Pembelian PLP *</label>
                    <select id="id_pembelian" name="id_pembelian">
                        <option value="">-- Pilih Pembelian PLP --</option>
                        @foreach ($pembelianSiapMasuk as $pmb)
                            @php
                                $firstDetail = $pmb->detail->first();
                            @endphp
                            <option value="{{ $pmb->id_pembelian }}"
                                    data-kode="{{ $firstDetail?->kode_barang ?? '' }}"
                                    data-jumlah="{{ $firstDetail?->jumlah_dibeli ?? '' }}"
                                    @selected(old('id_pembelian', $selectedPembelian) === $pmb->id_pembelian)>
                                {{ $pmb->id_pembelian }} ({{ $pmb->tanggal_pembelian }})
                                @if ($firstDetail)
                                    — {{ $firstDetail->nama }} ({{ $firstDetail->jumlah_dibeli }} {{ $firstDetail->satuan }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="wrapSumberLangsung">
                    <label for="sumber_langsung">Keterangan Sumber Masuk *</label>
                    <input id="sumber_langsung" type="text" name="sumber_langsung" maxlength="100"
                           value="{{ old('sumber_langsung', 'Pembelian Langsung Lab') }}"
                           placeholder="mis. Pembelian Langsung / Hibah Jurusan">
                </div>

                <div>
                    <label for="tanggal_masuk">Tanggal Masuk *</label>
                    <input id="tanggal_masuk" type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', now()->toDateString()) }}" required>
                </div>
            </div>

            <div class="grid2">
                <div>
                    <label for="kode_barang">Pilih Bahan / Barang *</label>
                    <select id="kode_barang" name="kode_barang" required>
                        <option value="">-- Pilih Bahan --</option>
                        @foreach ($daftarBarang as $brg)
                            <option value="{{ $brg->kode_barang }}" @selected(old('kode_barang') === $brg->kode_barang)>
                                {{ $brg->kode_barang }} — {{ $brg->nama }} ({{ $brg->ukuran }} · Stok: {{ $brg->stok }} {{ $brg->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jumlah_masuk">Jumlah Masuk *</label>
                    <input id="jumlah_masuk" type="number" name="jumlah_masuk" min="1" max="1000000"
                           value="{{ old('jumlah_masuk') }}" placeholder="Masukkan jumlah masuk" required>
                </div>
            </div>

            <div class="calc" style="margin-bottom:14px">
                <strong>Lokasi Penempatan Rak (Area &rarr; Lemari &rarr; Rak)</strong>
                <div class="grid3" style="margin-top:10px">
                    <div>
                        <label for="id_area">Area Penyimpanan *</label>
                        <select id="id_area" name="id_area" required>
                            <option value="">-- Pilih Area --</option>
                            @foreach ($daftarArea as $area)
                                <option value="{{ $area->id_area }}" @selected(old('id_area') === $area->id_area)>
                                    {{ $area->id_area }} — {{ $area->nama_area }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="nomor_lemari">Lemari *</label>
                        <select id="nomor_lemari" name="nomor_lemari" required>
                            <option value="">-- Pilih Lemari --</option>
                            @foreach ($daftarLemari as $lm)
                                <option value="{{ $lm->nomor_lemari }}"
                                        data-area="{{ $lm->id_area }}"
                                        @selected(old('nomor_lemari') === $lm->nomor_lemari)>
                                    {{ $lm->nomor_lemari }} — {{ $lm->nama_lemari }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="nomor_rak">Rak *</label>
                        <select id="nomor_rak" name="nomor_rak" required>
                            <option value="">-- Pilih Rak --</option>
                            @foreach ($daftarRak as $rk)
                                <option value="{{ $rk->nomor_rak }}"
                                        data-area="{{ $rk->id_area }}"
                                        data-lemari="{{ $rk->nomor_lemari }}"
                                        @selected(old('nomor_rak') === $rk->nomor_rak)>
                                    {{ $rk->nomor_rak }}{{ $rk->nama_rak ? ' — ' . $rk->nama_rak : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <label for="catatan">Catatan Penerimaan (Opsional)</label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="1000" placeholder="Catatan kondisi barang saat diterima, nomor surat jalan, dll.">{{ old('catatan') }}</textarea>

            <button type="submit" class="btn">Simpan Barang Masuk &amp; Tempatkan di Rak</button>
        </form>
    </div>

    <div class="box">
        <h3>Riwayat Barang Masuk Terbaru</h3>
        <p class="sum">Catatan pemasukan terbaru beserta status pemeriksaan oleh PLP.</p>

        @if ($riwayatMasuk->isEmpty())
            <div class="empty" style="margin-bottom:0">Belum ada catatan barang masuk.</div>
        @else
            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Sumber Masuk</th>
                            <th>Bahan &amp; Jumlah</th>
                            <th>Teknisi</th>
                            <th>Status Cek PLP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatMasuk as $msk)
                            <tr>
                                <td>
                                    <strong>{{ $msk->id_pemasukan }}</strong><br>
                                    <small class="muted">{{ $msk->tanggal_masuk }}</small>
                                </td>
                                <td>
                                    <strong>{{ $msk->sumber_masuk }}</strong>
                                    @if ($msk->catatan)
                                        <br><small class="muted">{{ $msk->catatan }}</small>
                                    @endif
                                </td>
                                <td>
                                    @foreach ($msk->barangs as $brg)
                                        <div>
                                            <strong>{{ $brg->nama }}</strong> ({{ $brg->kode_barang }}) &mdash;
                                            <strong>+{{ $brg->pivot->jumlah_masuk }} {{ $brg->satuan }}</strong>
                                        </div>
                                    @endforeach
                                </td>
                                <td>{{ $msk->teknisi?->user?->nama ?? $msk->nip_teknisi }}</td>
                                <td>
                                    <span class="chip {{ $msk->dicek_plp ? 'ok' : 'warn' }}">
                                        {{ $msk->dicek_plp ? 'Sudah Dicek PLP' : 'Menunggu Cek PLP' }}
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
    const sumberSelect = document.getElementById('sumber_jenis');
    const wrapPlp = document.getElementById('wrapPembelianPlp');
    const wrapLangsung = document.getElementById('wrapSumberLangsung');
    const pembelianSelect = document.getElementById('id_pembelian');
    const barangSelect = document.getElementById('kode_barang');
    const jumlahInput = document.getElementById('jumlah_masuk');

    const areaSelect = document.getElementById('id_area');
    const lemariSelect = document.getElementById('nomor_lemari');
    const rakSelect = document.getElementById('nomor_rak');

    const allLemariOptions = Array.from(lemariSelect.querySelectorAll('option[data-area]'));
    const allRakOptions = Array.from(rakSelect.querySelectorAll('option[data-area]'));

    function syncSumberFields() {
        const isPlp = sumberSelect.value === 'pembelian_plp';
        wrapPlp.style.display = isPlp ? 'block' : 'none';
        wrapLangsung.style.display = isPlp ? 'none' : 'block';
    }

    function applyPembelianPrefill() {
        if (sumberSelect.value !== 'pembelian_plp') return;
        const opt = pembelianSelect.selectedOptions[0];
        if (!opt || !opt.value) return;
        if (opt.dataset.kode) barangSelect.value = opt.dataset.kode;
        if (opt.dataset.jumlah) jumlahInput.value = opt.dataset.jumlah;
    }

    function filterLemari() {
        const area = areaSelect.value;
        const prevLemari = lemariSelect.value;
        let stillValid = false;

        allLemariOptions.forEach((opt) => {
            const match = !area || opt.dataset.area === area;
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && opt.value === prevLemari) stillValid = true;
        });

        if (!stillValid) lemariSelect.value = '';
        filterRak();
    }

    function filterRak() {
        const area = areaSelect.value;
        const lemari = lemariSelect.value;
        const prevRak = rakSelect.value;
        let stillValid = false;

        allRakOptions.forEach((opt) => {
            const match = (!area || opt.dataset.area === area) && (!lemari || opt.dataset.lemari === lemari);
            opt.hidden = !match;
            opt.disabled = !match;
            if (match && opt.value === prevRak) stillValid = true;
        });

        if (!stillValid) rakSelect.value = '';
    }

    sumberSelect?.addEventListener('change', syncSumberFields);
    pembelianSelect?.addEventListener('change', applyPembelianPrefill);
    areaSelect?.addEventListener('change', filterLemari);
    lemariSelect?.addEventListener('change', filterRak);

    syncSumberFields();
    if (pembelianSelect?.value) applyPembelianPrefill();
    filterLemari();
})();
</script>
@endpush

