@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.stok') }}" class="btn sec head-cta">Lihat Daftar Stok</a>
@endsection

@push('styles')
<style>
    .area-panel {
        background: #FFFFFF;
        border: 1px solid var(--theme-border);
        border-radius: 16px;
        padding: 20px 22px;
        margin-bottom: 20px;
    }
    .area-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--theme-border);
        margin-bottom: 14px;
    }
    .lemari-blok {
        background: #F9FBFA;
        border: 1px solid var(--theme-border);
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 14px;
    }
    .lemari-blok:last-child {
        margin-bottom: 0;
    }
    .lemari-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .dbl-edit {
        cursor: pointer;
        border-bottom: 1px dashed rgba(15, 92, 92, 0.35);
    }
    .dbl-edit:hover {
        background: var(--theme-soft);
        border-radius: 4px;
    }
    .dbl-form {
        display: inline-flex;
        gap: 4px;
        align-items: center;
        margin: 0;
    }
    .dbl-form input {
        padding: 3px 7px;
        border: 1px solid var(--theme);
        border-radius: 6px;
        font-size: 13px;
    }
</style>
@endpush

@section('content')
    <p class="sum">
        Tampilan hierarki penyimpanan laboratorium dari <strong>Area &rarr; Lemari &rarr; Rak</strong> beserta rincian penempatan bahan pada
        <code>penempatan_rak</code>, <code>penempatan_lemari</code>, dan <code>penempatan_area</code>.
    </p>

    <div class="cards">
        <div>
            <span>Total Area</span>
            <strong>{{ $statistik['total_area'] }}</strong>
        </div>
        <div>
            <span>Total Lemari</span>
            <strong>{{ $statistik['total_lemari'] }}</strong>
        </div>
        <div>
            <span>Total Rak</span>
            <strong>{{ $statistik['total_rak'] }}</strong>
        </div>
        <div>
            <span>Unit Ditempatkan</span>
            <strong>{{ $statistik['total_unit_tertempat'] }}</strong>
        </div>
    </div>

    <div class="tabs">
        <a href="{{ route('plp.rak', array_merge(request()->query(), ['tab' => 'hierarki'])) }}"
           class="{{ $filter['tab'] !== 'rekap' ? 'on' : '' }}">
            Hierarki Area &rarr; Lemari &rarr; Rak
            <span class="badge">{{ $statistik['total_rak'] }}</span>
        </a>
        <a href="{{ route('plp.rak', array_merge(request()->query(), ['tab' => 'rekap'])) }}"
           class="{{ $filter['tab'] === 'rekap' ? 'on' : '' }}">
            Rekap Penempatan Area &amp; Lemari
            <span class="badge">{{ $penempatanAreaSemua->count() + $penempatanLemariSemua->count() }}</span>
        </a>
    </div>

    @if ($filter['tab'] !== 'rekap')
        <form method="get" action="{{ route('plp.rak') }}" class="filter">
            <input type="hidden" name="tab" value="hierarki">
            <div>
                <label for="lokasiArea">Filter Area</label>
                <select id="lokasiArea" name="area">
                    <option value="">Semua Area</option>
                    @foreach ($daftarAreaOpsi as $opsiArea)
                        <option value="{{ $opsiArea->id_area }}" @selected($filter['area'] === $opsiArea->id_area)>
                            {{ $opsiArea->id_area }} &mdash; {{ $opsiArea->nama_area }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lokasiLemari">Filter Lemari</label>
                <select id="lokasiLemari" name="lemari">
                    <option value="">Semua Lemari</option>
                    @foreach ($daftarLemariOpsi as $opsiLemari)
                        <option value="{{ $opsiLemari->nomor_lemari }}" @selected($filter['lemari'] === $opsiLemari->nomor_lemari)>
                            {{ $opsiLemari->nomor_lemari }} &mdash; {{ $opsiLemari->nama_lemari }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="lokasiCari">Cari Lokasi atau Bahan</label>
                <input id="lokasiCari" type="text" name="cari" value="{{ $filter['cari'] }}"
                       placeholder="Nama area, nomor rak, atau kode/nama bahan...">
            </div>
            <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
                <button type="submit" class="btn">Terapkan</button>
                <a href="{{ route('plp.rak') }}" class="reset">Reset</a>
            </div>
        </form>

        <div class="box" style="padding:14px 18px">
            <details>
                <summary style="cursor:pointer;font-size:13.5px;color:var(--theme);font-weight:700">+ Tambah Area Baru</summary>
                <form method="post" action="{{ route('plp.rak.tambah_area') }}" class="inline" style="margin-top:10px">
                    @csrf
                    <input type="text" name="id_area" maxlength="20" placeholder="Kode Area (mis. AR-03)" required style="width:180px">
                    <input type="text" name="nama_area" maxlength="150" placeholder="Nama Area (mis. Area CNC)" required style="width:260px">
                    <button type="submit" class="btn" style="padding:7px 14px;font-size:12.5px">Simpan Area</button>
                </form>
            </details>
        </div>

        @if ($hierarkiArea->isEmpty())
            <div class="empty">
                Tidak ada lokasi atau penempatan barang yang cocok dengan filter pencarian.
            </div>
        @else
            @foreach ($hierarkiArea as $area)
                <section class="area-panel">
                    <div class="area-header">
                        <div>
                            <h2 style="margin:0">
                                <span class="dbl-edit"
                                      title="Klik 2x untuk mengubah nama area"
                                      data-action="{{ route('plp.rak.perbarui_area') }}"
                                      data-field="nama_area"
                                      data-value="{{ $area['nama_area'] }}"
                                      data-extra="{{ json_encode(['id_area' => $area['id_area']]) }}">{{ $area['nama_area'] }}</span>
                            </h2>
                            <small class="muted">
                                Kode Area:
                                <strong class="dbl-edit"
                                        title="Klik 2x untuk mengubah kode area"
                                        data-action="{{ route('plp.rak.perbarui_area') }}"
                                        data-field="id_area_baru"
                                        data-value="{{ $area['id_area'] }}"
                                        data-extra="{{ json_encode(['id_area' => $area['id_area'], 'nama_area' => $area['nama_area']]) }}">{{ $area['id_area'] }}</strong>
                                &middot; {{ $area['jumlah_lemari'] }} lemari &middot; {{ $area['jumlah_rak'] }} rak
                            </small>
                        </div>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                            <span class="chip ok">{{ $area['jumlah_lemari'] }} lemari &middot; {{ $area['jumlah_rak'] }} rak</span>
                            <details>
                                <summary style="cursor:pointer;font-size:12.5px;color:var(--theme);font-weight:700">+ Tambah Lemari</summary>
                                <form method="post" action="{{ route('plp.rak.tambah_lemari') }}" class="inline" style="margin-top:6px">
                                    @csrf
                                    <input type="hidden" name="id_area" value="{{ $area['id_area'] }}">
                                    <input type="text" name="nomor_lemari" maxlength="20" placeholder="Kode (mis. LM-04)" required style="width:140px;padding:5px 8px;font-size:12.5px">
                                    <input type="text" name="nama_lemari" maxlength="100" placeholder="Nama Lemari" required style="width:190px;padding:5px 8px;font-size:12.5px">
                                    <button type="submit" class="btn sec" style="padding:5px 10px;font-size:12px">Simpan</button>
                                </form>
                            </details>
                        </div>
                    </div>

                    @if ($area['daftar_lemari']->isEmpty())
                        <p class="muted" style="margin:0">Belum ada lemari terdaftar di area ini.</p>
                    @else
                        @foreach ($area['daftar_lemari'] as $lemari)
                            <div class="lemari-blok">
                                <div class="lemari-header">
                                    <div>
                                        <strong class="dbl-edit"
                                                style="font-size:15.5px"
                                                title="Klik 2x untuk mengubah nama lemari"
                                                data-action="{{ route('plp.rak.perbarui_lemari') }}"
                                                data-field="nama_lemari"
                                                data-value="{{ $lemari['nama_lemari'] }}"
                                                data-extra="{{ json_encode(['id_area' => $lemari['id_area'], 'nomor_lemari' => $lemari['nomor_lemari']]) }}">{{ $lemari['nama_lemari'] }}</strong>
                                        <br>
                                        <small class="muted">
                                            Kode Lemari:
                                            <strong class="dbl-edit"
                                                    title="Klik 2x untuk mengubah kode lemari"
                                                    data-action="{{ route('plp.rak.perbarui_lemari') }}"
                                                    data-field="nomor_lemari_baru"
                                                    data-value="{{ $lemari['nomor_lemari'] }}"
                                                    data-extra="{{ json_encode(['id_area' => $lemari['id_area'], 'nomor_lemari' => $lemari['nomor_lemari'], 'nama_lemari' => $lemari['nama_lemari']]) }}">{{ $lemari['nomor_lemari'] }}</strong>
                                        </small>
                                    </div>
                                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                                        <span class="chip ok">{{ $lemari['jumlah_rak'] }} rak</span>
                                        <details>
                                            <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:700">+ Tambah Rak</summary>
                                            <form method="post" action="{{ route('plp.rak.tambah_rak') }}" class="inline" style="margin-top:6px">
                                                @csrf
                                                <input type="hidden" name="id_area" value="{{ $lemari['id_area'] }}">
                                                <input type="hidden" name="nomor_lemari" value="{{ $lemari['nomor_lemari'] }}">
                                                <input type="text" name="nomor_rak" maxlength="20" placeholder="Kode (mis. A-04)" required style="width:125px;padding:5px 8px;font-size:12.5px">
                                                <input type="text" name="nama_rak" maxlength="100" placeholder="Nama Rak (opsional)" style="width:165px;padding:5px 8px;font-size:12.5px">
                                                <select name="status_kapasitas" style="padding:5px 8px;border-radius:8px;border:1px solid #CBD5E1;font-size:12.5px">
                                                    <option value="kosong">Kosong</option>
                                                    <option value="terisi">Terisi</option>
                                                    <option value="hampir_penuh">Hampir Penuh</option>
                                                    <option value="penuh">Penuh</option>
                                                </select>
                                                <button type="submit" class="btn sec" style="padding:5px 10px;font-size:12px">Simpan</button>
                                            </form>
                                        </details>
                                    </div>
                                </div>

                                @if ($lemari['penempatan_lemari']->isNotEmpty())
                                    <div style="margin-bottom:10px;font-size:12.5px">
                                        <strong>Rekap Penempatan Lemari:</strong>
                                        @foreach ($lemari['penempatan_lemari'] as $itemLemari)
                                            <span class="chip ok" style="margin-left:4px">
                                                {{ $itemLemari->nama_barang }}: {{ $itemLemari->jumlah_di_lemari }} {{ $itemLemari->satuan }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($lemari['daftar_rak']->isEmpty())
                                    <p class="muted" style="margin:0">Belum ada rak pada lemari ini.</p>
                                @else
                                    @foreach ($lemari['daftar_rak'] as $rak)
                                        <div class="rak">
                                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                                                <div>
                                                    <h2 style="margin:0">
                                                        <span class="dbl-edit"
                                                              title="Klik 2x untuk mengubah nama rak"
                                                              data-action="{{ route('plp.rak.perbarui_status') }}"
                                                              data-field="nama_rak"
                                                              data-value="{{ $rak['nama_rak'] ?? '' }}"
                                                              data-extra="{{ json_encode(['id_area' => $rak['id_area'], 'nomor_lemari' => $rak['nomor_lemari'], 'nomor_rak' => $rak['nomor_rak'], 'status_kapasitas' => $rak['status_kapasitas'], 'keterangan' => $rak['keterangan']]) }}">{{ $rak['nama_rak'] ?: ('Rak ' . $rak['nomor_rak']) }}</span>
                                                    </h2>
                                                    <small class="muted">
                                                        Kode Rak:
                                                        <strong class="dbl-edit"
                                                                title="Klik 2x untuk mengubah kode rak"
                                                                data-action="{{ route('plp.rak.perbarui_status') }}"
                                                                data-field="nomor_rak_baru"
                                                                data-value="{{ $rak['nomor_rak'] }}"
                                                                data-extra="{{ json_encode(['id_area' => $rak['id_area'], 'nomor_lemari' => $rak['nomor_lemari'], 'nomor_rak' => $rak['nomor_rak'], 'nama_rak' => $rak['nama_rak'], 'status_kapasitas' => $rak['status_kapasitas'], 'keterangan' => $rak['keterangan']]) }}">{{ $rak['nomor_rak'] }}</strong>
                                                        &middot; {{ $area['id_area'] }} / {{ $lemari['nomor_lemari'] }}
                                                    </small>
                                                </div>
                                                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                                    <span class="chip {{ $rak['chip_kapasitas'] }}">
                                                        {{ $rak['label_kapasitas'] }}
                                                    </span>
                                                    <form method="post" action="{{ route('plp.rak.perbarui_status') }}" class="inline" style="margin:0">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="id_area" value="{{ $rak['id_area'] }}">
                                                        <input type="hidden" name="nomor_lemari" value="{{ $rak['nomor_lemari'] }}">
                                                        <input type="hidden" name="nomor_rak" value="{{ $rak['nomor_rak'] }}">
                                                        <input type="hidden" name="nama_rak" value="{{ $rak['nama_rak'] ?? '' }}">
                                                        <input type="hidden" name="keterangan" value="{{ $rak['keterangan'] ?? '' }}">
                                                        <select name="status_kapasitas" onchange="this.form.submit()" aria-label="Status kapasitas Rak {{ $rak['nomor_rak'] }}" style="padding:5px 8px;border-radius:8px;border:1px solid #CBD5E1;font-size:12.5px">
                                                            <option value="kosong" @selected($rak['status_kapasitas'] === 'kosong')>Kosong</option>
                                                            <option value="terisi" @selected($rak['status_kapasitas'] === 'terisi')>Terisi</option>
                                                            <option value="hampir_penuh" @selected($rak['status_kapasitas'] === 'hampir_penuh')>Hampir Penuh</option>
                                                            <option value="penuh" @selected($rak['status_kapasitas'] === 'penuh')>Penuh</option>
                                                        </select>
                                                    </form>
                                                </div>
                                            </div>

                                            <div class="bar">
                                                <i style="width: {{ $rak['persen_okupansi'] }}%; background: {{ $rak['chip_kapasitas'] === 'bad' ? 'var(--bad)' : ($rak['chip_kapasitas'] === 'warn' ? 'var(--warn)' : 'var(--theme)') }}"></i>
                                            </div>
                                            <p class="stats">
                                                Status rak: <strong>{{ $rak['label_kapasitas'] }}</strong> &middot;
                                                Jumlah jenis barang: <strong>{{ $rak['daftar_barang']->count() }}</strong>
                                                @if ($rak['keterangan'])
                                                    &middot; Keterangan: <strong>{{ $rak['keterangan'] }}</strong>
                                                @endif
                                            </p>

                                            @if ($rak['daftar_barang']->isEmpty())
                                                <p class="muted" style="margin:4px 0 0;font-size:13px">Rak ini masih kosong.</p>
                                            @else
                                                <div class="tablewrap" style="margin-top:10px;margin-bottom:0">
                                                    <table>
                                                        <thead>
                                                            <tr>
                                                                <th>Kode</th>
                                                                <th>Nama Bahan</th>
                                                                <th>Kategori</th>
                                                                <th>Jumlah di Rak</th>
                                                                <th>Total Stok Sistem</th>
                                                                <th>Status Stok</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($rak['daftar_barang'] as $isi)
                                                                @php
                                                                    $stokKritis = (int) $isi->stok < (int) $isi->minimum;
                                                                @endphp
                                                                <tr>
                                                                    <td><strong>{{ $isi->kode_barang }}</strong></td>
                                                                    <td>
                                                                        <strong>{{ $isi->nama_barang }}</strong><br>
                                                                        <small class="muted">{{ $isi->ukuran }}</small>
                                                                    </td>
                                                                    <td>{{ $isi->nama_kategori ?? '-' }}</td>
                                                                    <td><strong>{{ $isi->jumlah_di_rak }}</strong> {{ $isi->satuan }}</td>
                                                                    <td>{{ $isi->stok }} / min {{ $isi->minimum }} {{ $isi->satuan }}</td>
                                                                    <td>
                                                                        @if ((int) $isi->stok <= 0)
                                                                            <span class="chip bad">Stok Habis</span>
                                                                        @elseif ($stokKritis)
                                                                            <span class="chip warn">Stok Menipis</span>
                                                                        @else
                                                                            <span class="chip ok">Stok Aman</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    @endif
                </section>
            @endforeach
        @endif
    @else
        <div class="split-2col">
            <div class="box">
                <h3>Rekap Penempatan per Area (<code>penempatan_area</code>)</h3>
                @if ($penempatanAreaSemua->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Belum ada data agregasi pada tabel <code>penempatan_area</code>.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Area</th>
                                    <th>Kode &amp; Bahan</th>
                                    <th>Jumlah di Area</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($penempatanAreaSemua as $baris)
                                    <tr>
                                        <td>
                                            <strong>{{ $baris->nama_area }}</strong><br>
                                            <small class="muted">{{ $baris->id_area }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $baris->nama_barang }}</strong><br>
                                            <small class="muted">{{ $baris->kode_barang }} &middot; {{ $baris->ukuran }}</small>
                                        </td>
                                        <td><strong>{{ $baris->jumlah_di_area }}</strong> {{ $baris->satuan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="box">
                <h3>Rekap Penempatan per Lemari (<code>penempatan_lemari</code>)</h3>
                @if ($penempatanLemariSemua->isEmpty())
                    <div class="empty" style="margin-bottom:0">
                        Belum ada data agregasi pada tabel <code>penempatan_lemari</code>.
                    </div>
                @else
                    <div class="tablewrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Area / Lemari</th>
                                    <th>Kode &amp; Bahan</th>
                                    <th>Jumlah di Lemari</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($penempatanLemariSemua as $baris)
                                    <tr>
                                        <td>
                                            <strong>{{ $baris->nama_lemari }}</strong><br>
                                            <small class="muted">{{ $baris->id_area }} / {{ $baris->nomor_lemari }}</small>
                                        </td>
                                        <td>
                                            <strong>{{ $baris->nama_barang }}</strong><br>
                                            <small class="muted">{{ $baris->kode_barang }} &middot; {{ $baris->ukuran }}</small>
                                        </td>
                                        <td><strong>{{ $baris->jumlah_di_lemari }}</strong> {{ $baris->satuan }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="box">
            <h3>Pemeriksaan Keselarasan Stok Sistem vs Penempatan Rak</h3>
            @if ($barangBelumSelaras->isEmpty())
                <p class="muted" style="margin:0">
                    Seluruh stok barang pada tabel <code>barang</code> sudah selaras dengan total jumlah di <code>penempatan_rak</code>.
                </p>
            @else
                <div class="tablewrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Bahan</th>
                                <th>Stok Sistem</th>
                                <th>Total di Rak</th>
                                <th>Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($barangBelumSelaras as $item)
                                <tr>
                                    <td><strong>{{ $item['kode_barang'] }}</strong></td>
                                    <td>{{ $item['nama'] }}</td>
                                    <td>{{ $item['stok_sistem'] }} {{ $item['satuan'] }}</td>
                                    <td>{{ $item['total_di_rak'] }} {{ $item['satuan'] }}</td>
                                    <td>
                                        <span class="chip warn">
                                            {{ $item['selisih'] > 0 ? '+' : '' }}{{ $item['selisih'] }} {{ $item['satuan'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.querySelectorAll('.dbl-edit').forEach(function (el) {
        el.addEventListener('dblclick', function () {
            if (el.dataset.editing === '1') return;
            el.dataset.editing = '1';

            const teksAsli = el.textContent;
            const extra = JSON.parse(el.dataset.extra || '{}');

            const form = document.createElement('form');
            form.method = 'post';
            form.action = el.dataset.action;
            form.className = 'dbl-form';

            const addHidden = (name, val) => {
                if (val === null || val === undefined) return;
                const h = document.createElement('input');
                h.type = 'hidden';
                h.name = name;
                h.value = val;
                form.appendChild(h);
            };

            addHidden('_token', csrf);
            addHidden('_method', 'PATCH');
            Object.entries(extra).forEach(([k, v]) => addHidden(k, v));

            const input = document.createElement('input');
            input.type = 'text';
            input.name = el.dataset.field;
            input.value = el.dataset.value || '';
            input.required = el.dataset.field !== 'nama_rak';

            const btn = document.createElement('button');
            btn.type = 'submit';
            btn.className = 'btn sec';
            btn.style.cssText = 'padding:3px 8px;font-size:11.5px';
            btn.textContent = 'Simpan';

            const batal = () => {
                el.textContent = teksAsli;
                el.dataset.editing = '0';
            };

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') batal();
            });

            form.appendChild(input);
            form.appendChild(btn);
            el.textContent = '';
            el.appendChild(form);
            input.focus();
            input.select();
        });
    });
})();
</script>
@endpush
