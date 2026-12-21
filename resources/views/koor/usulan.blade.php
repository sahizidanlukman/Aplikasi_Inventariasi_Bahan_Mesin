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
                {{-- KATALOG BAHAN --}}
                <div>
                    <div class="box" style="margin-bottom:14px;padding:14px 16px">
                        <div class="grid2" style="gap:10px">
                            <input id="koorSearchBarang" type="text" class="dsn-search-input" style="margin-bottom:0" placeholder="Cari bahan...">
                            <select id="koorFilterKat" class="dsn-search-input" style="margin-bottom:0">
                                <option value="">Semua Kategori</option>
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat->kode_kategori }}">{{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="dsn-grid" id="koorCatalogGrid">
                        @forelse($barangs as $barang)
                            @php
                                $oldQty = (int) old('items.' . $barang->kode_barang, 0);
                            @endphp
                            <div class="dsn-card {{ $oldQty > 0 ? 'selected' : '' }}"
                                 data-kode="{{ $barang->kode_barang }}"
                                 data-nama="{{ $barang->nama }}"
                                 data-satuan="{{ $barang->satuan }}"
                                 data-kategori="{{ $barang->kode_kategori }}"
                                 data-search="{{ strtolower($barang->kode_barang . ' ' . $barang->nama . ' ' . $barang->ukuran) }}">
                                <div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px">
                                        <span class="chip ok" style="font-size:11px">{{ $barang->kode_barang }}</span>
                                        <span class="chip {{ $barang->isLowStock() ? 'warn' : 'ok' }}" style="font-size:11px">
                                            Stok: {{ $barang->stok }} {{ $barang->satuan }}
                                        </span>
                                    </div>
                                    <h4>{{ $barang->nama }}</h4>
                                    <p class="dsn-card-spec">{{ $barang->ukuran }}</p>
                                </div>

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid #EEF2F6">
                                    <small class="muted">Jumlah ({{ $barang->satuan }})</small>
                                    <div class="dsn-qty-ctrl">
                                        <button type="button" class="dsn-qty-btn" data-action="dec">&minus;</button>
                                        <input type="number" class="dsn-qty-input" name="items[{{ $barang->kode_barang }}]" value="{{ $oldQty }}" min="0" max="100000">
                                        <button type="button" class="dsn-qty-btn" data-action="inc">+</button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty" style="grid-column:1 / -1">Belum ada data barang.</div>
                        @endforelse
                    </div>
                </div>

                {{-- FORM RINGKAS --}}
                <aside class="dsn-summary-panel form">
                    <h3 style="margin-top:0">Usulan 2 Semester</h3>

                    <div class="calc" style="margin-bottom:12px">
                        <strong>Dipilih (<span id="koorSelectedCount">0</span>)</strong>
                        <div id="koorSelectedList" class="muted" style="font-size:12.5px">Belum ada bahan dipilih.</div>
                    </div>

                    <label for="koor_kode_matkul">Mata Kuliah *</label>
                    <select id="koor_kode_matkul" name="kode_matkul" required {{ $matkuls->isEmpty() ? 'disabled' : '' }}>
                        @forelse($matkuls as $mk)
                            <option value="{{ $mk->kode }}"
                                    data-jobsheet="{{ $mk->jobsheet ?? '' }}"
                                    @selected(old('kode_matkul', $selectedMk) === $mk->kode)>
                                {{ $mk->kode }} &mdash; {{ $mk->nama }}
                            </option>
                        @empty
                            <option value="">-- Belum ada MK --</option>
                        @endforelse
                    </select>

                    <label for="koor_sub_praktikum">Jobsheet / RPS</label>
                    <input id="koor_sub_praktikum" name="sub_praktikum" value="{{ old('sub_praktikum') }}" maxlength="100" placeholder="Acuan RPS">

                    <div class="grid2" style="gap:10px">
                        <div>
                            <label for="koor_kelas">Kelas</label>
                            <input id="koor_kelas" name="kelas" value="{{ old('kelas', 'Semua Kelas') }}" maxlength="20">
                        </div>
                        <div>
                            <label for="koor_jml_mhs">Jml Mhs</label>
                            <input id="koor_jml_mhs" name="jml_mhs" type="number" min="1" max="500" value="{{ old('jml_mhs') }}" placeholder="mis. 60">
                        </div>
                    </div>

                    <label for="koor_catatan">Catatan</label>
                    <textarea id="koor_catatan" name="catatan" rows="2" maxlength="1000" placeholder="Opsional...">{{ old('catatan') }}</textarea>

                    <button type="submit" class="btn" style="width:100%" {{ $matkuls->isEmpty() ? 'disabled' : '' }}>
                        Kirim Usulan ke PLP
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
                            <th>Mata Kuliah</th>
                            <th>Bahan</th>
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
                                <td><strong>{{ $rw->kode_matkul }}</strong> &mdash; {{ $rw->matkul?->nama ?? '-' }}</td>
                                <td>
                                    @foreach($rw->barangs as $brg)
                                        @php
                                            $plpItem = $plpByDetail[$rw->id_pengajuan_dosen][$brg->kode_barang] ?? $rw->pengajuanPlp;
                                        @endphp
                                        <div>
                                            {{ $brg->nama }}: <strong>{{ $brg->pivot->jumlah_diminta }} {{ $brg->satuan }}</strong>
                                            @if($plpItem)
                                                <small class="muted">({{ strtoupper(str_replace('_', ' ', (string) $plpItem->status)) }})</small>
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
    const countEl = document.getElementById('koorSelectedCount');
    const listEl = document.getElementById('koorSelectedList');
    const mkSelect = document.getElementById('koor_kode_matkul');
    const subInput = document.getElementById('koor_sub_praktikum');

    function syncJobsheet() {
        if (!mkSelect || !subInput) return;
        const opt = mkSelect.options[mkSelect.selectedIndex];
        if (opt && !subInput.dataset.touched) subInput.value = opt.dataset.jobsheet || '';
    }

    function filterCards() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const kat = kategoriSelect?.value || '';
        cards.forEach((c) => {
            c.style.display = (!q || c.dataset.search.includes(q)) && (!kat || c.dataset.kategori === kat) ? 'flex' : 'none';
        });
    }

    function updateSummary() {
        const chosen = [];
        cards.forEach((c) => {
            const input = c.querySelector('.dsn-qty-input');
            const qty = Math.max(0, parseInt(input?.value || '0', 10) || 0);
            c.classList.toggle('selected', qty > 0);
            if (qty > 0) chosen.push({ kode: c.dataset.kode, nama: c.dataset.nama, satuan: c.dataset.satuan, qty });
        });
        if (countEl) countEl.textContent = chosen.length;
        if (listEl) {
            if (!chosen.length) {
                listEl.className = 'muted';
                listEl.textContent = 'Belum ada bahan dipilih.';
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
                    li.appendChild(document.createTextNode(' — ' + it.qty + ' ' + it.satuan));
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
                const cur = Math.max(0, parseInt(input.value || '0', 10) || 0);
                input.value = btn.dataset.action === 'inc' ? cur + 1 : Math.max(0, cur - 1);
                updateSummary();
            });
        });
        input?.addEventListener('input', updateSummary);
        input?.addEventListener('change', updateSummary);
    });

    searchInput?.addEventListener('input', filterCards);
    kategoriSelect?.addEventListener('change', filterCards);
    mkSelect?.addEventListener('change', syncJobsheet);
    subInput?.addEventListener('input', () => { subInput.dataset.touched = '1'; });

    syncJobsheet();
    updateSummary();
})();
</script>
@endif
@endpush
