@extends('layouts.app')

@section('header_cta')
    <a class="btn sec head-cta" href="{{ route('koor.dashboard') }}">Dashboard MK</a>
@endsection

@section('content')
    <div class="tabs" role="tablist" aria-label="Menu Koordinator MK">
        <a href="{{ route('koor.usulan', ['tab' => 'form', 'matkul' => $selectedMk]) }}" class="{{ $tab === 'form' ? 'on' : '' }}">
            Form Usulan RPS
        </a>
        <a href="{{ route('koor.usulan', ['tab' => 'riwayat']) }}" class="{{ $tab === 'riwayat' ? 'on' : '' }}">
            Riwayat <span class="badge">{{ $riwayats->count() }}</span>
        </a>
    </div>

    @if($tab === 'form')
        @if($matkuls->isEmpty())
            <div class="flash warn">Belum ada mata kuliah yang Anda koordinasi.</div>
        @endif

        <form method="post" action="{{ route('koor.usulan.store') }}" id="formUsulanKoor">
            @csrf
            <div class="dsn-catalog-layout">
                {{-- KOLOM KIRI: KATALOG BAHAN --}}
                <div>
                    <div class="box" style="margin-bottom:16px;padding:16px 18px">
                        <div class="grid2" style="gap:12px">
                            <div>
                                <label for="koorSearchBarang">Cari Bahan (Nama / Kode / Spesifikasi)</label>
                                <input id="koorSearchBarang" type="text" class="dsn-search-input" style="margin-bottom:0"
                                       placeholder="Ketik mis. Baja ST37, MPK-0018, Plat...">
                            </div>
                            <div>
                                <label for="koorFilterKat">Filter Kategori</label>
                                <select id="koorFilterKat" class="dsn-search-input" style="margin-bottom:0">
                                    <option value="">Semua Kategori ({{ $kategoris->count() }})</option>
                                    @foreach($kategoris as $kat)
                                        <option value="{{ $kat->kode_kategori }}">{{ $kat->nama_kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <p class="muted" style="font-size:12px;margin:10px 0 0">
                            Isi kebutuhan bahan <strong>per 1 mahasiswa</strong> (satuan <strong>lembar</strong> diisi <strong>panjang &times; lebar</strong>). Sistem otomatis mengalikan dengan jumlah mahasiswa.
                        </p>
                    </div>

                    <div class="dsn-grid" id="koorCatalogGrid">
                        @forelse($barangs as $barang)
                            @php
                                $isLembar = (bool) $barang->getAttribute('is_lembar');
                                $sheetSpec = $barang->getAttribute('sheet_spec') ?? ['area' => 0, 'unit' => 'mm'];
                                $satuanPakai = $barang->satuanPakai();
                                $oldQty = old('items.' . $barang->kode_barang, 0);
                                $oldPanjang = old('sheet_items.' . $barang->kode_barang . '.panjang', '');
                                $oldLebar = old('sheet_items.' . $barang->kode_barang . '.lebar', '');
                                $isSelected = $isLembar
                                    ? ((float) $oldPanjang > 0 && (float) $oldLebar > 0)
                                    : ((float) $oldQty > 0);
                            @endphp
                            <div class="dsn-card {{ $isSelected ? 'selected' : '' }}"
                                 data-kode="{{ $barang->kode_barang }}"
                                 data-nama="{{ $barang->nama }}"
                                 data-satuan="{{ $satuanPakai }}"
                                 data-satuan-beli="{{ $barang->satuan }}"
                                 data-is-lembar="{{ $isLembar ? '1' : '0' }}"
                                 data-sheet-area="{{ $sheetSpec['area'] ?? 0 }}"
                                 data-sheet-unit="{{ $sheetSpec['unit'] ?? 'mm' }}"
                                 data-kategori="{{ $barang->kode_kategori }}"
                                 data-search="{{ strtolower($barang->kode_barang . ' ' . $barang->nama . ' ' . $barang->ukuran . ' ' . ($barang->spesifikasi ?? '') . ' ' . ($barang->kategori?->nama_kategori ?? '')) }}">
                                <div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px">
                                        <span class="chip ok" style="font-size:11px">{{ $barang->kode_barang }}</span>
                                        <span class="chip {{ $barang->isLowStock() ? 'warn' : 'ok' }}" style="font-size:11px">
                                            Stok: {{ $barang->stok }} {{ $barang->satuan }}
                                        </span>
                                    </div>
                                    <h4>{{ $barang->nama }}</h4>
                                    <p class="dsn-card-spec" style="margin-bottom:0">
                                        {{ $barang->ukuran }}
                                        @if($barang->spesifikasi)
                                            <br>{{ $barang->spesifikasi }}
                                        @endif
                                    </p>
                                </div>

                                <div style="padding-top:10px;border-top:1px solid #EEF2F6">
                                    @if($isLembar)
                                        <small class="muted" style="display:block;font-weight:600;margin-bottom:6px">
                                            Ukuran / Mhs (P &times; L, {{ $sheetSpec['unit'] ?? 'mm' }})
                                        </small>
                                        <div style="display:grid;grid-template-columns:1fr auto 1fr;gap:6px;align-items:center">
                                            <input type="number"
                                                   class="dsn-sheet-input"
                                                   data-dim="panjang"
                                                   name="sheet_items[{{ $barang->kode_barang }}][panjang]"
                                                   value="{{ $oldPanjang }}"
                                                   min="0"
                                                   max="100000"
                                                   step="any"
                                                   placeholder="P"
                                                   aria-label="Panjang per mahasiswa {{ $barang->nama }}"
                                                   style="width:100%;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;text-align:center;font-weight:700;font-size:13px">
                                            <span class="muted" style="font-weight:700">&times;</span>
                                            <input type="number"
                                                   class="dsn-sheet-input"
                                                   data-dim="lebar"
                                                   name="sheet_items[{{ $barang->kode_barang }}][lebar]"
                                                   value="{{ $oldLebar }}"
                                                   min="0"
                                                   max="100000"
                                                   step="any"
                                                   placeholder="L"
                                                   aria-label="Lebar per mahasiswa {{ $barang->nama }}"
                                                   style="width:100%;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;text-align:center;font-weight:700;font-size:13px">
                                        </div>
                                    @else
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <small class="muted" style="font-weight:600">Kebutuhan / Mhs ({{ $satuanPakai }})</small>
                                            <div class="dsn-qty-ctrl">
                                                <button type="button" class="dsn-qty-btn" data-action="dec" aria-label="Kurangi {{ $barang->nama }}">&minus;</button>
                                                <input type="number"
                                                       class="dsn-qty-input"
                                                       name="items[{{ $barang->kode_barang }}]"
                                                       value="{{ $oldQty }}"
                                                       min="0"
                                                       max="10000"
                                                       step="any">
                                                <button type="button" class="dsn-qty-btn" data-action="inc" aria-label="Tambah {{ $barang->nama }}">+</button>
                                            </div>
                                        </div>
                                    @endif
                                    <div class="dsn-card-calc muted" style="font-size:11.5px;margin-top:6px;text-align:right;min-height:16px"></div>
                                </div>
                            </div>
                        @empty
                            <div class="empty" style="grid-column:1 / -1">Belum ada data barang.</div>
                        @endforelse
                    </div>

                    <div class="empty" id="koorCatalogEmpty" style="display:none">
                        Tidak ada bahan yang cocok dengan pencarian atau kategori yang dipilih.
                    </div>
                </div>

                {{-- KOLOM KANAN: RINGKASAN & FORM USULAN RPS --}}
                <aside class="dsn-summary-panel form">
                    <h3 style="margin-top:0">Usulan Bahan RPS (2 Semester)</h3>

                    <div style="margin-bottom:12px">
                        <span class="chip warn">Jenis: Usulan Pengadaan 2 Semester</span>
                    </div>

                    <label for="koor_kode_matkul">Mata Kuliah Koordinator *</label>
                    <select id="koor_kode_matkul" name="kode_matkul" required {{ $matkuls->isEmpty() ? 'disabled' : '' }}>
                        @forelse($matkuls as $mk)
                            <option value="{{ $mk->kode }}"
                                    data-jobsheet="{{ $mk->jobsheet ?? '' }}"
                                    data-prodi="{{ $mk->prodi ?? '' }}"
                                    @selected(old('kode_matkul', $selectedMk) === $mk->kode)>
                                {{ $mk->kode }} &mdash; {{ $mk->nama }} ({{ $mk->prodi }})
                            </option>
                        @empty
                            <option value="">-- Belum ada MK --</option>
                        @endforelse
                    </select>

                    <label for="koor_kelas">Kelas Praktikum *</label>
                    <select id="koor_kelas" name="kelas">
                        <option value="Semua Kelas"
                                data-jml-mhs="{{ $totalMahasiswa }}"
                                @selected(old('kelas', 'Semua Kelas') === 'Semua Kelas')>
                            Semua Kelas{{ $totalMahasiswa > 0 ? ' (' . $totalMahasiswa . ' mhs)' : '' }}
                        </option>
                        @foreach($kelasList as $kls)
                            <option value="{{ $kls->kelas }}"
                                    data-prodi="{{ $kls->prodi }}"
                                    data-jml-mhs="{{ $kls->jumlah_mahasiswa }}"
                                    @selected(old('kelas') === $kls->kelas)>
                                {{ $kls->kelas }} &mdash; {{ $kls->prodi }} ({{ $kls->jumlah_mahasiswa }} mhs)
                            </option>
                        @endforeach
                    </select>

                    <label for="koor_jml_mhs">Jumlah Mahasiswa (otomatis, bisa diubah) *</label>
                    <input id="koor_jml_mhs" name="jml_mhs" type="number" min="1" max="500"
                           value="{{ old('jml_mhs') }}" placeholder="Otomatis dari kelas" required>

                    <div class="calc" style="margin-bottom:14px">
                        <div style="font-weight:700;margin-bottom:4px">
                            Rincian Perkalian Otomatis (<span id="koorSelectedCount">0</span> bahan)
                        </div>
                        <div class="muted" style="font-size:12px;margin-bottom:6px">
                            Total = <strong>Kebutuhan/Mhs &times; Jml Mhs</strong> (lembar: <strong>(P &times; L) &times; Jml Mhs &divide; Luas 1 Lembar</strong>).
                        </div>
                        <div id="koorSelectedList" class="muted" style="font-size:12.5px">
                            Belum ada bahan dipilih. Isi kebutuhan per mahasiswa di kartu katalog.
                        </div>
                    </div>

                    <label for="koor_sub_praktikum">Sub Praktikum / Jobsheet RPS</label>
                    <input id="koor_sub_praktikum" name="sub_praktikum" value="{{ old('sub_praktikum') }}" maxlength="100" placeholder="Acuan RPS">

                    <label for="koor_catatan">Catatan untuk PLP</label>
                    <textarea id="koor_catatan" name="catatan" rows="2" maxlength="1000" placeholder="Opsional...">{{ old('catatan') }}</textarea>

                    <button type="submit" class="btn" style="width:100%" {{ $matkuls->isEmpty() ? 'disabled' : '' }}>
                        Kirim Usulan RPS ke PLP
                    </button>
                </aside>
            </div>
        </form>
    @else
        <div class="box">
            <h3>Riwayat Usulan MK</h3>
            @if($riwayats->isEmpty())
                <div class="empty">Belum ada usulan bahan.</div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Mata Kuliah &amp; Kelas</th>
                            <th>Daftar Bahan &amp; Perhitungan</th>
                            <th>Status</th>
                        </tr>
                        @foreach($riwayats as $rw)
                            @php
                                $statusChip = match ($rw->status) {
                                    'disetujui' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $rw->id_pengajuan_dosen }}</strong><br><small class="muted">{{ $rw->tanggal_pengajuan }}</small></td>
                                <td>
                                    <strong>{{ $rw->kode_matkul }}</strong> &mdash; {{ $rw->matkul?->nama ?? '-' }}
                                    @if($rw->kelas || $rw->jml_mhs)
                                        <br><small class="muted">
                                            {{ $rw->kelas ?? 'Semua Kelas' }}
                                            @if($rw->jml_mhs) &middot; <strong>{{ $rw->jml_mhs }} mhs</strong> @endif
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    @foreach($rw->barangs as $brg)
                                        @php
                                            $plpItem = $plpByDetail[$rw->id_pengajuan_dosen][$brg->kode_barang] ?? $rw->pengajuanPlp;
                                            $isSheetItem = strtolower(trim((string) $brg->satuan)) === 'lembar';
                                            $satuanItem = $isSheetItem ? $brg->satuan : $brg->satuanPakai();
                                            $perMhsItem = (!$isSheetItem && $rw->jml_mhs && $rw->jml_mhs > 0)
                                                ? round($brg->pivot->jumlah_diminta / $rw->jml_mhs, 2)
                                                : null;
                                        @endphp
                                        <div>
                                            <strong>{{ $brg->nama }}</strong>: <strong>{{ $brg->pivot->jumlah_diminta }} {{ $satuanItem }}</strong>
                                            @if($perMhsItem !== null)
                                                <small class="muted">({{ rtrim(rtrim(number_format($perMhsItem, 2, '.', ''), '0'), '.') }} {{ $satuanItem }}/mhs &times; {{ $rw->jml_mhs }} mhs)</small>
                                            @endif
                                            @if($plpItem)
                                                <small class="muted">&middot; {{ strtoupper(str_replace('_', ' ', (string) $plpItem->status)) }}</small>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td><span class="chip {{ $statusChip }}">{{ strtoupper($rw->status) }}</span></td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
@if($tab === 'form')
<script>
(function () {
    const searchInput = document.getElementById('koorSearchBarang');
    const kategoriSelect = document.getElementById('koorFilterKat');
    const cards = Array.from(document.querySelectorAll('#koorCatalogGrid .dsn-card'));
    const emptyBox = document.getElementById('koorCatalogEmpty');
    const countEl = document.getElementById('koorSelectedCount');
    const listEl = document.getElementById('koorSelectedList');
    const mkSelect = document.getElementById('koor_kode_matkul');
    const subInput = document.getElementById('koor_sub_praktikum');
    const kelasSelect = document.getElementById('koor_kelas');
    const jmlMhsInput = document.getElementById('koor_jml_mhs');

    function formatNumber(val) {
        return Number.isInteger(val) ? String(val) : String(Math.round(val * 100) / 100);
    }

    function getStudentCount() {
        return Math.max(0, parseInt(jmlMhsInput?.value || '0', 10) || 0);
    }

    function syncJobsheet() {
        if (!mkSelect || !subInput) return;
        const opt = mkSelect.options[mkSelect.selectedIndex];
        if (opt && !subInput.dataset.touched) subInput.value = opt.dataset.jobsheet || '';
    }

    function computeSemuaKelasCount() {
        if (!kelasSelect) return 0;
        const mkProdi = (mkSelect?.options[mkSelect.selectedIndex]?.dataset.prodi || '').trim();
        let prodiSum = 0;
        let allSum = 0;
        Array.from(kelasSelect.options).forEach((opt) => {
            if (opt.value === 'Semua Kelas') return;
            const cnt = parseInt(opt.dataset.jmlMhs || '0', 10) || 0;
            allSum += cnt;
            if (mkProdi && (opt.dataset.prodi || '').trim() === mkProdi) {
                prodiSum += cnt;
            }
        });
        return prodiSum > 0 ? prodiSum : allSum;
    }

    function syncKelasJmlMhs(forceUpdate) {
        if (!kelasSelect || !jmlMhsInput) return;
        const semuaOpt = kelasSelect.options[0];
        const semuaCount = computeSemuaKelasCount();
        if (semuaOpt && semuaOpt.value === 'Semua Kelas') {
            semuaOpt.dataset.jmlMhs = String(semuaCount);
            semuaOpt.textContent = semuaCount > 0
                ? 'Semua Kelas (' + semuaCount + ' mhs)'
                : 'Semua Kelas';
        }
        if (!forceUpdate && jmlMhsInput.value !== '') return;
        const opt = kelasSelect.options[kelasSelect.selectedIndex];
        const autoCount = parseInt(opt?.dataset.jmlMhs || '0', 10) || 0;
        jmlMhsInput.value = autoCount > 0 ? String(autoCount) : '';
    }

    function filterCards() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const kat = kategoriSelect?.value || '';
        let visible = 0;

        cards.forEach((c) => {
            const show = (!q || c.dataset.search.includes(q)) && (!kat || c.dataset.kategori === kat);
            c.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });

        if (emptyBox) {
            emptyBox.style.display = visible === 0 && cards.length > 0 ? 'block' : 'none';
        }
    }

    function updateSummary() {
        const jmlMhs = getStudentCount();
        const chosen = [];

        cards.forEach((c) => {
            const isLembar = c.dataset.isLembar === '1';
            const calcLine = c.querySelector('.dsn-card-calc');

            if (isLembar) {
                const pInput = c.querySelector('.dsn-sheet-input[data-dim="panjang"]');
                const lInput = c.querySelector('.dsn-sheet-input[data-dim="lebar"]');
                const p = Math.max(0, parseFloat(pInput?.value || '0') || 0);
                const l = Math.max(0, parseFloat(lInput?.value || '0') || 0);
                const sheetArea = parseFloat(c.dataset.sheetArea || '0') || 0;
                const sheetUnit = c.dataset.sheetUnit || 'mm';
                const hasAny = p > 0 || l > 0;
                const validBoth = p > 0 && l > 0;

                c.classList.toggle('selected', validBoth);

                if (validBoth && jmlMhs > 0) {
                    const totalLuas = p * l * jmlMhs;
                    const totalLembar = sheetArea > 0 ? Math.max(1, Math.ceil(Math.round((totalLuas / sheetArea) * 1e6) / 1e6)) : 1;
                    const summaryText = '(' + formatNumber(p) + ' × ' + formatNumber(l) + ' ' + sheetUnit + ')/mhs × ' + jmlMhs + ' mhs = ' + totalLembar + ' ' + c.dataset.satuanBeli;
                    if (calcLine) calcLine.textContent = summaryText;
                    chosen.push({ kode: c.dataset.kode, nama: c.dataset.nama, detail: summaryText });
                } else if (hasAny) {
                    const partialText = validBoth
                        ? formatNumber(p) + ' × ' + formatNumber(l) + ' ' + sheetUnit + '/mhs'
                        : 'Isi panjang dan lebar (> 0)';
                    if (calcLine) calcLine.textContent = partialText;
                    if (validBoth) chosen.push({ kode: c.dataset.kode, nama: c.dataset.nama, detail: partialText });
                } else if (calcLine) {
                    calcLine.textContent = '';
                }
                return;
            }

            const input = c.querySelector('.dsn-qty-input');
            const perMhs = Math.max(0, parseFloat(input?.value || '0') || 0);
            if (input && input.value === '' && document.activeElement !== input) {
                input.value = '0';
            }

            c.classList.toggle('selected', perMhs > 0);

            if (perMhs > 0 && jmlMhs > 0) {
                const total = Math.max(1, Math.ceil(Math.round(perMhs * jmlMhs * 1e6) / 1e6));
                const summaryText = formatNumber(perMhs) + ' ' + c.dataset.satuan + '/mhs × ' + jmlMhs + ' mhs = ' + total + ' ' + c.dataset.satuan;
                if (calcLine) calcLine.textContent = summaryText;
                chosen.push({ kode: c.dataset.kode, nama: c.dataset.nama, detail: summaryText });
            } else if (perMhs > 0) {
                const detailText = formatNumber(perMhs) + ' ' + c.dataset.satuan + '/mhs';
                if (calcLine) calcLine.textContent = detailText;
                chosen.push({ kode: c.dataset.kode, nama: c.dataset.nama, detail: detailText });
            } else if (calcLine) {
                calcLine.textContent = '';
            }
        });

        if (countEl) countEl.textContent = chosen.length;
        if (listEl) {
            if (!chosen.length) {
                listEl.className = 'muted';
                listEl.textContent = 'Belum ada bahan dipilih. Isi kebutuhan per mahasiswa di kartu katalog.';
            } else {
                listEl.className = '';
                const ul = document.createElement('ul');
                ul.style.margin = '4px 0 0';
                ul.style.paddingLeft = '16px';
                ul.style.fontSize = '12.5px';
                chosen.forEach((it) => {
                    const li = document.createElement('li');
                    const strong = document.createElement('strong');
                    strong.textContent = it.nama;
                    li.appendChild(strong);
                    li.appendChild(document.createTextNode(' (' + it.kode + '): ' + it.detail));
                    ul.appendChild(li);
                });
                listEl.innerHTML = '';
                listEl.appendChild(ul);
            }
        }
    }

    cards.forEach((c) => {
        const input = c.querySelector('.dsn-qty-input');
        c.querySelectorAll('.dsn-qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const cur = Math.max(0, parseFloat(input.value || '0') || 0);
                const next = btn.dataset.action === 'inc' ? cur + 1 : Math.max(0, cur - 1);
                input.value = formatNumber(next);
                updateSummary();
            });
        });
        input?.addEventListener('input', updateSummary);
        input?.addEventListener('change', updateSummary);
        c.querySelectorAll('.dsn-sheet-input').forEach((sheetInput) => {
            sheetInput.addEventListener('input', updateSummary);
            sheetInput.addEventListener('change', updateSummary);
        });
    });

    searchInput?.addEventListener('input', filterCards);
    kategoriSelect?.addEventListener('change', filterCards);
    mkSelect?.addEventListener('change', () => {
        syncJobsheet();
        if (kelasSelect?.value === 'Semua Kelas' && !jmlMhsInput?.dataset.touched) {
            syncKelasJmlMhs(true);
        } else {
            syncKelasJmlMhs(false);
        }
        updateSummary();
    });
    kelasSelect?.addEventListener('change', () => {
        if (jmlMhsInput) delete jmlMhsInput.dataset.touched;
        syncKelasJmlMhs(true);
        updateSummary();
    });
    subInput?.addEventListener('input', () => { subInput.dataset.touched = '1'; });
    jmlMhsInput?.addEventListener('input', () => {
        jmlMhsInput.dataset.touched = '1';
        updateSummary();
    });

    syncJobsheet();
    syncKelasJmlMhs(false);
    updateSummary();
})();
</script>
@endif
@endpush
