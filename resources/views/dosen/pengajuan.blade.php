@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta {{ $tab === 'riwayat' ? 'sec' : '' }}" href="{{ route('dosen.pengajuan', ['tab' => $tab === 'riwayat' ? 'katalog' : 'riwayat']) }}">
        {{ $tab === 'riwayat' ? '+ Buat Pengajuan Baru' : 'Lihat Riwayat (' . $riwayatStats['total'] . ')' }}
    </a>
@endsection

@section('content')
    <div class="tabs" role="tablist" aria-label="Menu Dosen Pengampu">
        <a href="{{ route('dosen.pengajuan', ['tab' => 'katalog']) }}" class="{{ $tab === 'katalog' ? 'on' : '' }}">
            Katalog &amp; Ajukan Bahan
        </a>
        <a href="{{ route('dosen.pengajuan', ['tab' => 'riwayat']) }}" class="{{ $tab === 'riwayat' ? 'on' : '' }}">
            Riwayat &amp; Keputusan PLP
            <span class="badge">{{ $riwayatStats['total'] }}</span>
        </a>
        <a href="{{ route('dosen.pengajuan', ['tab' => 'matkul']) }}" class="{{ $tab === 'matkul' ? 'on' : '' }}">
            Mata Kuliah Diampu
            <span class="badge">{{ $dosenMatkuls->count() }}</span>
        </a>
    </div>

    @if($tab === 'katalog')
        @if($dosenMatkuls->isEmpty())
            <div class="flash warn">
                Anda belum memilih mata kuliah yang diampu. Silakan pilih mata kuliah di tab
                <a href="{{ route('dosen.pengajuan', ['tab' => 'matkul']) }}" style="color:inherit;font-weight:800;text-decoration:underline">Mata Kuliah Diampu</a>
                terlebih dahulu sebelum mengirim pengajuan bahan.
            </div>
        @endif

        <form method="post" action="{{ route('dosen.pengajuan.store') }}" id="formPengajuanDosen">
            @csrf
            <div class="dsn-catalog-layout">
                {{-- KOLOM KIRI: KATALOG BAHAN --}}
                <div>
                    <div class="box" style="margin-bottom:16px;padding:16px 18px">
                        <div class="grid2" style="gap:12px">
                            <div>
                                <label for="searchBarang">Cari Bahan (Nama / Kode / Spesifikasi)</label>
                                <input id="searchBarang" type="text" class="dsn-search-input" style="margin-bottom:0"
                                       placeholder="Ketik mis. Baja ST37, MPK-0018, Plat...">
                            </div>
                            <div>
                                <label for="filterKategori">Filter Kategori</label>
                                <select id="filterKategori" class="dsn-search-input" style="margin-bottom:0">
                                    <option value="">Semua Kategori ({{ $kategoris->count() }})</option>
                                    @foreach($kategoris as $kat)
                                        <option value="{{ $kat->kode_kategori }}">{{ $kat->nama_kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        @if($hideStock)
                            <p class="muted" style="font-size:12px;margin:10px 0 0">
                                Informasi angka stok gudang disembunyikan untuk peran Dosen Pengampu. Pilih bahan dan jumlah kebutuhan sesuai jobsheet praktikum.
                            </p>
                        @endif
                    </div>

                    <div class="dsn-grid" id="catalogGrid">
                        @forelse($barangs as $barang)
                            @php
                                $oldQty = (int) old('items.' . $barang->kode_barang, 0);
                            @endphp
                            <div class="dsn-card {{ $oldQty > 0 ? 'selected' : '' }}"
                                 data-kode="{{ $barang->kode_barang }}"
                                 data-nama="{{ $barang->nama }}"
                                 data-satuan="{{ $barang->satuan }}"
                                 data-kategori="{{ $barang->kode_kategori }}"
                                 data-search="{{ strtolower($barang->kode_barang . ' ' . $barang->nama . ' ' . $barang->ukuran . ' ' . ($barang->spesifikasi ?? '') . ' ' . ($barang->kategori?->nama_kategori ?? '')) }}">
                                <div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px">
                                        <span class="chip ok" style="font-size:11px">{{ $barang->kode_barang }}</span>
                                        <small class="muted" style="font-size:11.5px;font-weight:600">{{ $barang->kategori?->nama_kategori ?? $barang->kode_kategori }}</small>
                                    </div>
                                    <h4>{{ $barang->nama }}</h4>
                                    <p class="dsn-card-spec">
                                        {{ $barang->ukuran }}
                                        @if($barang->spesifikasi)
                                            <br>{{ $barang->spesifikasi }}
                                        @endif
                                    </p>
                                    <div style="font-size:12px;color:#475467;display:flex;flex-wrap:wrap;gap:6px">
                                        <span>Satuan: <strong>{{ $barang->satuan }}</strong></span>
                                        @if($barang->ukuran_pcs)
                                            <span>&middot; 1 pcs = {{ rtrim(rtrim(number_format((float) $barang->ukuran_pcs, 2, '.', ''), '0'), '.') }} {{ $barang->satuan }}</span>
                                        @endif
                                        @if(! $hideStock && isset($barang->stok))
                                            <span>&middot; Stok: <strong>{{ $barang->stok }}</strong></span>
                                        @endif
                                    </div>
                                </div>

                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-top:8px;border-top:1px solid #EEF2F6">
                                    <small class="muted" style="font-weight:600">Jumlah ({{ $barang->satuan }})</small>
                                    <div class="dsn-qty-ctrl">
                                        <button type="button" class="dsn-qty-btn" data-action="dec" aria-label="Kurangi {{ $barang->nama }}">&minus;</button>
                                        <input type="number"
                                               class="dsn-qty-input"
                                               name="items[{{ $barang->kode_barang }}]"
                                               value="{{ $oldQty }}"
                                               min="0"
                                               max="100000">
                                        <button type="button" class="dsn-qty-btn" data-action="inc" aria-label="Tambah {{ $barang->nama }}">+</button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty" style="grid-column:1 / -1">Belum ada data barang di katalog.</div>
                        @endforelse
                    </div>

                    <div class="empty" id="catalogEmpty" style="display:none">
                        Tidak ada bahan yang cocok dengan pencarian atau kategori yang dipilih.
                    </div>
                </div>

                {{-- KOLOM KANAN: RINGKASAN & FORM PENGAJUAN --}}
                <aside class="dsn-summary-panel form">
                    <h3 style="margin-top:0">Ringkasan Pengajuan Bahan</h3>

                    <div id="selectedSummaryBox" class="calc" style="margin-bottom:14px">
                        <div style="font-weight:700;margin-bottom:4px">Bahan Dipilih (<span id="selectedCount">0</span> item)</div>
                        <div id="selectedList" class="muted" style="font-size:12.5px">
                            Belum ada bahan dipilih. Tambahkan jumlah pada kartu katalog di samping.
                        </div>
                    </div>

                    <label for="kode_matkul">Mata Kuliah Pengampu *</label>
                    <select id="kode_matkul" name="kode_matkul" required {{ $dosenMatkuls->isEmpty() ? 'disabled' : '' }}>
                        @if($dosenMatkuls->isEmpty())
                            <option value="">-- Pilih matkul di tab Mata Kuliah Diampu --</option>
                        @else
                            @foreach($dosenMatkuls as $mk)
                                <option value="{{ $mk->kode }}" @selected(old('kode_matkul') === $mk->kode)>
                                    {{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->prodi }})
                                </option>
                            @endforeach
                        @endif
                    </select>

                    <label for="jenis_pengajuan">Jenis Pengajuan *</label>
                    <select id="jenis_pengajuan" name="jenis_pengajuan" required>
                        <option value="permintaan_pakai" @selected(old('jenis_pengajuan') === 'permintaan_pakai')>
                            Permintaan Pemakaian Bahan Praktikum
                        </option>
                        <option value="usulan_2smt" @selected(old('jenis_pengajuan') === 'usulan_2smt')>
                            Usulan Pengadaan 2 Semester
                        </option>
                    </select>

                    <div class="grid2" style="gap:10px">
                        <div>
                            <label for="kelas">Kelas</label>
                            <input id="kelas" name="kelas" value="{{ old('kelas') }}" maxlength="20" placeholder="mis. 2B-TM">
                        </div>
                        <div>
                            <label for="jml_mhs">Jumlah Mahasiswa</label>
                            <input id="jml_mhs" name="jml_mhs" type="number" min="1" max="500" value="{{ old('jml_mhs') }}" placeholder="mis. 24">
                        </div>
                    </div>

                    <label for="sub_praktikum">Sub Praktikum / Jobsheet</label>
                    <input id="sub_praktikum" name="sub_praktikum" value="{{ old('sub_praktikum') }}" maxlength="100" placeholder="mis. Bubut Bertingkat">

                    <div class="grid2" style="gap:10px">
                        <div>
                            <label for="ukuran_per_mhs">Ukuran / Mahasiswa</label>
                            <input id="ukuran_per_mhs" name="ukuran_per_mhs" type="number" step="0.01" min="0.01" value="{{ old('ukuran_per_mhs') }}" placeholder="mis. 20">
                        </div>
                        <div>
                            <label for="ukuran_pcs">Ukuran per Pcs</label>
                            <input id="ukuran_pcs" name="ukuran_pcs" type="number" step="0.01" min="0.01" value="{{ old('ukuran_pcs') }}" placeholder="mis. 100">
                        </div>
                    </div>

                    <div id="estimasiInfo" class="calc" style="display:none;font-size:12.5px"></div>

                    <label for="catatan">Catatan Tambahan untuk PLP</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="1000" placeholder="Keterangan kebutuhan, jadwal praktikum, atau detail tambahan...">{{ old('catatan') }}</textarea>

                    <button type="submit" class="btn" style="width:100%" {{ $dosenMatkuls->isEmpty() ? 'disabled' : '' }}>
                        Kirim Pengajuan ke PLP
                    </button>
                </aside>
            </div>
        </form>

    @elseif($tab === 'riwayat')
        <div class="cards">
            <div>
                <span>Total Pengajuan Saya</span>
                <strong>{{ str_pad((string) $riwayatStats['total'], 2, '0', STR_PAD_LEFT) }}</strong>
            </div>
            <div>
                <span>Menunggu Tinjauan PLP</span>
                <strong>{{ str_pad((string) $riwayatStats['menunggu'], 2, '0', STR_PAD_LEFT) }}</strong>
            </div>
            <div>
                <span>Disetujui PLP</span>
                <strong>{{ str_pad((string) $riwayatStats['disetujui'], 2, '0', STR_PAD_LEFT) }}</strong>
            </div>
            <div>
                <span>Ditolak PLP</span>
                <strong>{{ str_pad((string) $riwayatStats['ditolak'], 2, '0', STR_PAD_LEFT) }}</strong>
            </div>
        </div>

        <div class="box">
            <h3>Riwayat Pengajuan &amp; Keputusan PLP</h3>
            <p class="sum">Pantau status pengajuan bahan Anda serta hasil keputusan peninjauan dari PLP.</p>

            @if($riwayats->isEmpty())
                <div class="empty">
                    Anda belum pernah membuat pengajuan kebutuhan bahan.
                    <br><br>
                    <a class="btn" href="{{ route('dosen.pengajuan', ['tab' => 'katalog']) }}">+ Buat Pengajuan Pertama</a>
                </div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Mata Kuliah &amp; Praktikum</th>
                            <th>Jenis</th>
                            <th>Daftar Bahan Diminta</th>
                            <th>Status &amp; Keputusan PLP</th>
                        </tr>
                        @foreach($riwayats as $rw)
                            @php
                                $statusChip = match ($rw->status) {
                                    'disetujui' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                                $jenisLabel = $rw->jenis_pengajuan === 'usulan_2smt'
                                    ? 'Usulan 2 Semester'
                                    : 'Permintaan Pakai';
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $rw->id_pengajuan_dosen }}</strong>
                                    <br><small class="muted">{{ $rw->tanggal_pengajuan }}</small>
                                    <br><small class="muted">{{ $rw->lab }}</small>
                                </td>
                                <td>
                                    <strong>{{ $rw->kode_matkul }}</strong> &mdash; {{ $rw->matkul?->nama ?? '-' }}
                                    @if($rw->kelas || $rw->sub_praktikum)
                                        <br><small class="muted">
                                            {{ $rw->kelas ? 'Kelas: ' . $rw->kelas : '' }}
                                            {{ ($rw->kelas && $rw->sub_praktikum) ? ' · ' : '' }}
                                            {{ $rw->sub_praktikum ? 'Sub: ' . $rw->sub_praktikum : '' }}
                                        </small>
                                    @endif
                                    @if($rw->jml_mhs)
                                        <br><small class="muted">{{ $rw->jml_mhs }} mhs
                                            @if($rw->ukuran_per_mhs)
                                                &middot; {{ rtrim(rtrim(number_format((float) $rw->ukuran_per_mhs, 2, '.', ''), '0'), '.') }}/mhs
                                            @endif
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <span class="chip {{ $rw->jenis_pengajuan === 'usulan_2smt' ? 'warn' : 'ok' }}">{{ $jenisLabel }}</span>
                                    @if($rw->id_pengajuan_plp)
                                        <br><small class="muted" style="display:inline-block;margin-top:4px">Tautan PLP: <strong>{{ $rw->id_pengajuan_plp }}</strong></small>
                                    @endif
                                </td>
                                <td>
                                    <ul style="margin:0;padding-left:18px;font-size:13px">
                                        @forelse($rw->barangs as $brg)
                                            <li>
                                                <strong>{{ $brg->nama }}</strong>
                                                ({{ $brg->kode_barang }}) &mdash;
                                                <strong>{{ $brg->pivot->jumlah_diminta }} {{ $brg->satuan }}</strong>
                                            </li>
                                        @empty
                                            <li class="muted">Tidak ada item</li>
                                        @endforelse
                                    </ul>
                                    @if($rw->catatan)
                                        <div class="muted" style="font-size:12px;margin-top:6px">
                                            <em>Catatan: {{ $rw->catatan }}</em>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="chip {{ $statusChip }}">{{ strtoupper($rw->status) }}</span>
                                    @if($rw->keputusan)
                                        <div style="font-size:12.5px;margin-top:6px">
                                            <strong>Keputusan:</strong> {{ ucfirst($rw->keputusan) }}
                                            @if($rw->tanggal_keputusan)
                                                <br><span class="muted">Tanggal: {{ $rw->tanggal_keputusan }}</span>
                                            @endif
                                            @if($rw->plp?->user)
                                                <br><span class="muted">Peninjau: {{ $rw->plp->user->nama }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="muted" style="font-size:12px;margin-top:6px">Belum ditinjau PLP</div>
                                    @endif

                                    @if($rw->status === 'ditolak' && $rw->alasan_ditolak)
                                        <div style="margin-top:8px;padding:8px 10px;border-radius:8px;background:var(--bad-bg);color:var(--bad);font-size:12px;font-weight:600">
                                            Alasan Ditolak: {{ $rw->alasan_ditolak }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

    @elseif($tab === 'matkul')
        <div class="grid2">
            <div class="box form">
                <h3>Pilih Mata Kuliah yang Diampu</h3>
                <p class="sum">
                    Centang mata kuliah yang Anda ampu pada semester ini. Daftar ini akan muncul pada form pengajuan kebutuhan bahan.
                </p>
                <form method="post" action="{{ route('dosen.matkul.sync') }}">
                    @csrf
                    @php
                        $assignedCodes = $dosenMatkuls->pluck('kode')->all();
                    @endphp
                    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;padding:12px 14px;border:1px solid #CBD5E1;border-radius:12px;background:#F8FAFC">
                        @forelse($allMatkuls as $mk)
                            <label style="display:flex;align-items:flex-start;gap:10px;margin:0;cursor:pointer;color:var(--ink)">
                                <input type="checkbox"
                                       name="kode_matkuls[]"
                                       value="{{ $mk->kode }}"
                                       @checked(in_array($mk->kode, $assignedCodes, true))
                                       style="width:17px;height:17px;margin:2px 0 0;flex-shrink:0">
                                <span>
                                    <strong>{{ $mk->kode }} &mdash; {{ $mk->nama }}</strong>
                                    <br><small class="muted">{{ $mk->prodi }} &middot; Semester {{ $mk->semester }} &middot; {{ $mk->lab }}</small>
                                    @if($mk->jobsheet)
                                        <br><small class="muted">Jobsheet: {{ $mk->jobsheet }}</small>
                                    @endif
                                </span>
                            </label>
                        @empty
                            <span class="muted">Belum ada data master mata kuliah dari Administrator.</span>
                        @endforelse
                    </div>

                    <button type="submit" class="btn">Simpan Mata Kuliah Diampu</button>
                </form>
            </div>

            <div class="box">
                <h3>Informasi Dosen &amp; Matkul Aktif</h3>
                @if($dosen)
                    <div class="calc" style="margin-bottom:14px">
                        <div><strong>Nama:</strong> {{ $dosen->user?->nama }}</div>
                        <div><strong>NIP:</strong> {{ $dosen->nip }}</div>
                        <div><strong>Prodi / Lab:</strong> {{ $dosen->prodi }} &middot; {{ $dosen->lab ?? 'Lab Fabrikasi' }}</div>
                        <div><strong>Jabatan:</strong> {{ $dosen->jabatan?->nama_jabatan ?? 'Dosen Biasa' }}</div>
                    </div>
                @endif

                <h4 style="margin:0 0 10px;font-size:15px">Mata Kuliah yang Sedang Anda Ampu ({{ $dosenMatkuls->count() }})</h4>
                @if($dosenMatkuls->isEmpty())
                    <div class="empty">Belum ada mata kuliah yang dipilih.</div>
                @else
                    <div class="tablewrap">
                        <table>
                            <tr>
                                <th>Kode</th>
                                <th>Mata Kuliah</th>
                                <th>Prodi / Smt</th>
                            </tr>
                            @foreach($dosenMatkuls as $mk)
                                <tr>
                                    <td><strong>{{ $mk->kode }}</strong></td>
                                    <td>
                                        {{ $mk->nama }}
                                        @if($mk->jobsheet)
                                            <br><small class="muted">{{ $mk->jobsheet }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $mk->prodi }}<br><small class="muted">Smt {{ $mk->semester }}</small></td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection

@push('scripts')
@if($tab === 'katalog')
<script>
(function () {
    const searchInput = document.getElementById('searchBarang');
    const kategoriSelect = document.getElementById('filterKategori');
    const cards = Array.from(document.querySelectorAll('.dsn-card'));
    const emptyBox = document.getElementById('catalogEmpty');
    const selectedCountEl = document.getElementById('selectedCount');
    const selectedListEl = document.getElementById('selectedList');
    const jmlMhsInput = document.getElementById('jml_mhs');
    const ukuranMhsInput = document.getElementById('ukuran_per_mhs');
    const estimasiInfo = document.getElementById('estimasiInfo');

    function filterCards() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        const kat = kategoriSelect?.value || '';
        let visible = 0;

        cards.forEach((card) => {
            const matchText = !q || card.dataset.search.includes(q);
            const matchKat = !kat || card.dataset.kategori === kat;
            const show = matchText && matchKat;
            card.style.display = show ? 'flex' : 'none';
            if (show) visible++;
        });

        if (emptyBox) {
            emptyBox.style.display = visible === 0 && cards.length > 0 ? 'block' : 'none';
        }
    }

    function updateSummary() {
        const chosen = [];

        cards.forEach((card) => {
            const input = card.querySelector('.dsn-qty-input');
            const qty = Math.max(0, parseInt(input?.value || '0', 10) || 0);
            if (input && String(qty) !== input.value && document.activeElement !== input) {
                input.value = qty;
            }
            card.classList.toggle('selected', qty > 0);
            if (qty > 0) {
                chosen.push({
                    kode: card.dataset.kode,
                    nama: card.dataset.nama,
                    satuan: card.dataset.satuan,
                    qty: qty,
                });
            }
        });

        if (selectedCountEl) {
            selectedCountEl.textContent = chosen.length;
        }

        if (selectedListEl) {
            if (chosen.length === 0) {
                selectedListEl.className = 'muted';
                selectedListEl.innerHTML = 'Belum ada bahan dipilih. Tambahkan jumlah pada kartu katalog di samping.';
            } else {
                selectedListEl.className = '';
                const ul = document.createElement('ul');
                ul.style.margin = '6px 0 0';
                ul.style.paddingLeft = '18px';
                ul.style.fontSize = '12.5px';
                chosen.forEach((item) => {
                    const li = document.createElement('li');
                    const strong = document.createElement('strong');
                    strong.textContent = item.nama;
                    li.appendChild(strong);
                    li.appendChild(document.createTextNode(' (' + item.kode + ') — ' + item.qty + ' ' + item.satuan));
                    ul.appendChild(li);
                });
                selectedListEl.innerHTML = '';
                selectedListEl.appendChild(ul);
            }
        }
    }

    function updateEstimasi() {
        const mhs = parseFloat(jmlMhsInput?.value || '0');
        const perMhs = parseFloat(ukuranMhsInput?.value || '0');
        if (!estimasiInfo) return;
        if (mhs > 0 && perMhs > 0) {
            const total = Math.round(mhs * perMhs * 100) / 100;
            estimasiInfo.style.display = 'block';
            estimasiInfo.innerHTML = '<strong>Estimasi Kebutuhan Kotor:</strong> ' + mhs + ' mhs &times; ' + perMhs + ' = <strong>' + total + '</strong>';
        } else {
            estimasiInfo.style.display = 'none';
        }
    }

    cards.forEach((card) => {
        const input = card.querySelector('.dsn-qty-input');
        card.querySelectorAll('.dsn-qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const current = Math.max(0, parseInt(input.value || '0', 10) || 0);
                const next = btn.dataset.action === 'inc' ? current + 1 : Math.max(0, current - 1);
                input.value = next;
                updateSummary();
            });
        });
        input?.addEventListener('input', updateSummary);
        input?.addEventListener('change', updateSummary);
    });

    searchInput?.addEventListener('input', filterCards);
    kategoriSelect?.addEventListener('change', filterCards);
    jmlMhsInput?.addEventListener('input', updateEstimasi);
    ukuranMhsInput?.addEventListener('input', updateEstimasi);

    updateSummary();
    updateEstimasi();
})();
</script>
@endif
@endpush

