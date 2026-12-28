@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta {{ $tab === 'riwayat' ? 'sec' : '' }}" href="{{ route('dosen.pengajuan', ['tab' => $tab === 'riwayat' ? 'katalog' : 'riwayat']) }}">
        {{ $tab === 'riwayat' ? '+ Buat Permintaan Baru' : 'Lihat Riwayat (' . $riwayatStats['total'] . ')' }}
    </a>
@endsection

@section('content')
    <div class="tabs" role="tablist" aria-label="Menu Dosen Pengampu">
        <a href="{{ route('dosen.pengajuan', ['tab' => 'katalog']) }}" class="{{ $tab === 'katalog' ? 'on' : '' }}">
            Katalog &amp; Permintaan Bahan
        </a>
        <a href="{{ route('dosen.pengajuan', ['tab' => 'riwayat']) }}" class="{{ $tab === 'riwayat' ? 'on' : '' }}">
            Riwayat &amp; Keputusan PLP
            <span class="badge">{{ $riwayatStats['total'] }}</span>
        </a>
        <a href="{{ route('dosen.pengajuan', ['tab' => 'matkul']) }}" class="{{ $tab === 'matkul' ? 'on' : '' }}">
            Informasi Dosen &amp; Matkul Aktif
            <span class="badge">{{ $dosenMatkuls->count() }}</span>
        </a>
    </div>

    @if($tab === 'katalog')
        @if($dosenMatkuls->isEmpty())
            <div class="flash warn" id="warnNoMatkul">
                Anda belum memiliki mata kuliah yang ditetapkan untuk mode <strong>Praktikum</strong>. Anda tetap dapat mengajukan bahan untuk <strong>Penelitian Pribadi</strong> dengan mengubah Tujuan Pengajuan di panel kanan.
            </div>
        @endif

        @if($kelasList->isEmpty())
            <div class="flash warn" id="warnNoKelas">
                Belum ada data akun mahasiswa di sistem untuk mode <strong>Praktikum</strong>. Anda tetap dapat mengajukan bahan untuk <strong>Penelitian Pribadi</strong>.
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
                        <p id="catalogModeHint" class="muted" style="font-size:12px;margin:10px 0 0">
                            Masukkan kebutuhan bahan <strong>untuk 1 mahasiswa</strong> pada kartu di bawah (khusus bahan satuan <strong>lembar</strong> diisi <strong>panjang &times; lebar</strong>). Sistem akan mengalikan otomatis dengan jumlah mahasiswa kelas yang dipilih.
                        </p>
                    </div>

                    <div class="dsn-grid" id="catalogGrid">
                        @forelse($barangs as $barang)
                            @php
                                $isLembar = (bool) $barang->getAttribute('is_lembar');
                                $sheetSpec = $barang->getAttribute('sheet_spec') ?? ['area' => 0, 'unit' => 'mm'];
                                $displayUnit = (string) ($barang->getAttribute('display_unit') ?? $barang->satuan);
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
                                 data-satuan="{{ $barang->satuan }}"
                                 data-display-unit="{{ $displayUnit }}"
                                 data-is-lembar="{{ $isLembar ? '1' : '0' }}"
                                 data-sheet-area="{{ $sheetSpec['area'] ?? 0 }}"
                                 data-sheet-unit="{{ $sheetSpec['unit'] ?? 'mm' }}"
                                 data-kategori="{{ $barang->kode_kategori }}"
                                 data-search="{{ strtolower($barang->kode_barang . ' ' . $barang->nama . ' ' . $barang->ukuran . ' ' . ($barang->spesifikasi ?? '') . ' ' . ($barang->kategori?->nama_kategori ?? '')) }}">
                                <div>
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px">
                                        <span class="chip ok" style="font-size:11px">{{ $barang->kode_barang }}</span>
                                        <small class="muted" style="font-size:11.5px;font-weight:600">{{ $barang->kategori?->nama_kategori ?? $barang->kode_kategori }}</small>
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
                                        <small class="muted dsn-card-input-label" style="display:block;font-weight:600;margin-bottom:6px">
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
                                                   aria-label="Panjang {{ $barang->nama }}"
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
                                                   aria-label="Lebar {{ $barang->nama }}"
                                                   style="width:100%;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;text-align:center;font-weight:700;font-size:13px">
                                        </div>
                                    @else
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                                            <small class="muted dsn-card-input-label" style="font-weight:600">Kebutuhan / Mhs ({{ $displayUnit }})</small>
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
                            <div class="empty" style="grid-column:1 / -1">Belum ada data barang di katalog.</div>
                        @endforelse
                    </div>

                    <div class="empty" id="catalogEmpty" style="display:none">
                        Tidak ada bahan yang cocok dengan pencarian atau kategori yang dipilih.
                    </div>
                </div>

                {{-- KOLOM KANAN: RINGKASAN & FORM PENGAJUAN --}}
                <aside class="dsn-summary-panel form">
                    <h3 style="margin-top:0">Form Permintaan Bahan</h3>

                    <label for="jenis_pengajuan">Tujuan Pengajuan *</label>
                    <select id="jenis_pengajuan" name="jenis_pengajuan" required>
                        <option value="permintaan_pakai" @selected(old('jenis_pengajuan', 'permintaan_pakai') === 'permintaan_pakai')>
                            Permintaan Bahan Praktikum (Mahasiswa)
                        </option>
                        <option value="penelitian" @selected(old('jenis_pengajuan') === 'penelitian')>
                            Penelitian Pribadi Dosen
                        </option>
                    </select>

                    {{-- FIELD KHUSUS PRAKTIKUM --}}
                    <div id="wrapPraktikumFields">
                        <label for="kode_matkul">Mata Kuliah Pengampu *</label>
                        <select id="kode_matkul" name="kode_matkul" required {{ $dosenMatkuls->isEmpty() ? 'disabled' : '' }}>
                            @if($dosenMatkuls->isEmpty())
                                <option value="">-- Belum ada mata kuliah dari Administrator --</option>
                            @else
                                @foreach($dosenMatkuls as $mk)
                                    <option value="{{ $mk->kode }}" @selected(old('kode_matkul') === $mk->kode)>
                                        {{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->prodi }})
                                    </option>
                                @endforeach
                            @endif
                        </select>

                        <label for="kelas">Kelas Praktikum (Data Akun Administrator) *</label>
                        <select id="kelas" name="kelas" required {{ $kelasList->isEmpty() ? 'disabled' : '' }}>
                            @if($kelasList->isEmpty())
                                <option value="">-- Belum ada kelas mahasiswa terdaftar --</option>
                            @else
                                @foreach($kelasList as $kls)
                                    <option value="{{ $kls->kelas }}"
                                            data-jml-mhs="{{ $kls->jumlah_mahasiswa }}"
                                            data-prodi="{{ $kls->prodi }}"
                                            @selected(old('kelas') === $kls->kelas)>
                                        {{ $kls->kelas }} — {{ $kls->prodi }} ({{ $kls->jumlah_mahasiswa }} mahasiswa)
                                    </option>
                                @endforeach
                            @endif
                        </select>

                        <div class="calc" style="margin-bottom:12px;font-size:12.5px">
                            <div>
                                <strong>Jumlah Mahasiswa Otomatis:</strong>
                                <span id="autoJmlMhsText">-</span>
                            </div>
                            <div class="muted" style="margin-top:4px">
                                Data jumlah mahasiswa diambil otomatis dari akun mahasiswa yang dibuat oleh <strong>Administrator</strong> (tidak perlu diinput manual).
                            </div>
                        </div>

                        <label for="sub_praktikum">Sub Praktikum / Jobsheet</label>
                        <input id="sub_praktikum" name="sub_praktikum" value="{{ old('sub_praktikum') }}" maxlength="100" placeholder="mis. Bubut Bertingkat">
                    </div>

                    {{-- FIELD KHUSUS PENELITIAN PRIBADI --}}
                    <div id="wrapPenelitianFields" style="display:none">
                        <div class="calc" style="margin-bottom:12px;font-size:12.5px">
                            <strong>Mode Penelitian Pribadi Dosen:</strong>
                            <div class="muted" style="margin-top:4px">
                                Pengajuan ini untuk kebutuhan penelitian Anda sendiri (bukan praktikum mahasiswa), tanpa mata kuliah/kelas dan tidak dikalikan jumlah mahasiswa.
                            </div>
                        </div>

                        <label for="judul_penelitian">Topik / Judul Penelitian *</label>
                        <input id="judul_penelitian" name="judul_penelitian" value="{{ old('judul_penelitian') }}" maxlength="100" placeholder="mis. Uji Kekerasan Spesimen Baja ST37">
                    </div>

                    <div id="selectedSummaryBox" class="calc" style="margin-bottom:14px">
                        <div style="font-weight:700;margin-bottom:4px">
                            <span id="summaryHeading">Rincian Perkalian Otomatis</span> (<span id="selectedCount">0</span> bahan)
                        </div>
                        <div id="summaryFormula" class="muted" style="font-size:12px;margin-bottom:6px">
                            Rumus: <strong>Total Diminta = Kebutuhan per Mahasiswa &times; Jumlah Mahasiswa Kelas</strong> (untuk satuan <strong>lembar</strong>: <strong>(P &times; L) &times; Jumlah Mahasiswa &divide; Luas 1 Lembar</strong>, dibulatkan ke atas).
                        </div>
                        <div id="selectedList" class="muted" style="font-size:12.5px">
                            Belum ada bahan dipilih. Isi kebutuhan pada kartu katalog di samping.
                        </div>
                    </div>

                    <label for="catatan">Catatan Tambahan untuk PLP</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="1000" placeholder="Keterangan jadwal penggunaan atau detail tambahan...">{{ old('catatan') }}</textarea>

                    <button type="submit" id="btnSubmitPengajuan" class="btn" style="width:100%">
                        Kirim Permintaan ke PLP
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
            <p class="sum">Pantau status permintaan bahan praktikum maupun penelitian Anda serta hasil keputusan peninjauan dari PLP.</p>

            @if($riwayats->isEmpty())
                <div class="empty">
                    Anda belum pernah membuat pengajuan kebutuhan bahan.
                    <br><br>
                    <a class="btn" href="{{ route('dosen.pengajuan', ['tab' => 'katalog']) }}">+ Buat Permintaan Pertama</a>
                </div>
            @else
                <div class="tablewrap">
                    <table>
                        <tr>
                            <th>ID &amp; Tanggal</th>
                            <th>Keperluan / Mata Kuliah</th>
                            <th>Jenis</th>
                            <th>Daftar Bahan &amp; Rincian</th>
                            <th>Status &amp; Keputusan PLP</th>
                        </tr>
                        @foreach($riwayats as $rw)
                            @php
                                $statusChip = match ($rw->status) {
                                    'disetujui' => 'ok',
                                    'ditolak' => 'bad',
                                    default => 'warn',
                                };
                                $isPenelitianRw = $rw->jenis_pengajuan === 'penelitian';
                                $jenisLabel = match ($rw->jenis_pengajuan) {
                                    'penelitian' => 'Penelitian Pribadi',
                                    'usulan_2smt' => 'Usulan 2 Semester',
                                    default => 'Permintaan Praktikum',
                                };
                                $jenisChip = $isPenelitianRw ? 'ok' : ($rw->jenis_pengajuan === 'usulan_2smt' ? 'warn' : 'ok');
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $rw->id_pengajuan_dosen }}</strong>
                                    <br><small class="muted">{{ $rw->tanggal_pengajuan }}</small>
                                    <br><small class="muted">{{ $rw->lab }}</small>
                                </td>
                                <td>
                                    @if($isPenelitianRw)
                                        <strong>Penelitian Pribadi Dosen</strong>
                                        @if($rw->sub_praktikum)
                                            <br><small class="muted">Topik: {{ $rw->sub_praktikum }}</small>
                                        @endif
                                    @else
                                        <strong>{{ $rw->kode_matkul ?? '-' }}</strong> &mdash; {{ $rw->matkul?->nama ?? '-' }}
                                        @if($rw->kelas || $rw->sub_praktikum)
                                            <br><small class="muted">
                                                {{ $rw->kelas ? 'Kelas: ' . $rw->kelas : '' }}
                                                {{ ($rw->kelas && $rw->sub_praktikum) ? ' · ' : '' }}
                                                {{ $rw->sub_praktikum ? 'Sub: ' . $rw->sub_praktikum : '' }}
                                            </small>
                                        @endif
                                        @if($rw->jml_mhs)
                                            <br><small class="muted">Jumlah mahasiswa kelas: <strong>{{ $rw->jml_mhs }} mhs</strong></small>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="chip {{ $jenisChip }}">{{ $jenisLabel }}</span>
                                    @if($rw->id_pengajuan_plp)
                                        <br><small class="muted" style="display:inline-block;margin-top:4px">Tautan PLP: <strong>{{ $rw->id_pengajuan_plp }}</strong></small>
                                    @endif
                                </td>
                                <td>
                                    <ul style="margin:0;padding-left:18px;font-size:13px">
                                        @forelse($rw->barangs as $brg)
                                            @php
                                                $isSheetItem = strtolower(trim((string) $brg->satuan)) === 'lembar';
                                                $unitTampil = $brg->satuanPakai();
                                                $perMhsItem = (!$isPenelitianRw && !$isSheetItem && $rw->jml_mhs && $rw->jml_mhs > 0)
                                                    ? round($brg->pivot->jumlah_diminta / $rw->jml_mhs, 2)
                                                    : null;
                                            @endphp
                                            <li>
                                                <strong>{{ $brg->nama }}</strong>
                                                ({{ $brg->kode_barang }}) &mdash;
                                                <strong>{{ $brg->pivot->jumlah_diminta }} {{ $unitTampil }}</strong>
                                                @if($perMhsItem !== null)
                                                    <br><small class="muted">
                                                        ({{ rtrim(rtrim(number_format($perMhsItem, 2, '.', ''), '0'), '.') }} {{ $unitTampil }}/mhs &times; {{ $rw->jml_mhs }} mhs)
                                                    </small>
                                                @endif
                                            </li>
                                        @empty
                                            <li class="muted">Tidak ada item</li>
                                        @endforelse
                                    </ul>
                                    @if($rw->catatan)
                                        <div class="muted" style="font-size:12px;margin-top:6px">
                                            <em>{!! nl2br(e($rw->catatan)) !!}</em>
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
            <div class="box">
                <h3>Informasi Dosen</h3>
                <p class="sum">
                    Informasi identitas dan jabatan aktif Anda di sistem. Pemetaan mata kuliah pengampu dikelola oleh Administrator Jurusan.
                </p>

                @if($dosen)
                    <div class="calc" style="margin-bottom:12px">
                        <div><strong>Nama:</strong> {{ $dosen->user?->nama }}</div>
                        <div><strong>NIP:</strong> {{ $dosen->nip }}</div>
                        <div><strong>Email:</strong> {{ $dosen->user?->email }}</div>
                        <div><strong>Program Studi:</strong> {{ $dosen->prodi }}</div>
                        <div><strong>Laboratorium:</strong> {{ $dosen->lab ?? 'Lab Fabrikasi' }}</div>
                        <div style="margin-top:6px">
                            <strong>Jabatan Aktif:</strong>
                            <span class="chip ok">{{ $dosen->jabatan?->nama_jabatan ?? 'Dosen Biasa' }}</span>
                        </div>
                    </div>
                @else
                    <div class="empty">Data profil dosen belum tersedia. Hubungi Administrator.</div>
                @endif
            </div>

            <div class="box">
                <h3>Mata Kuliah Aktif yang Diampu ({{ $dosenMatkuls->count() }})</h3>
                <p class="sum">
                    Daftar mata kuliah aktif berikut ditetapkan oleh Administrator dan digunakan pada form permintaan bahan praktikum.
                </p>

                @if($dosenMatkuls->isEmpty())
                    <div class="empty">
                        Belum ada mata kuliah yang ditetapkan oleh Administrator untuk akun Anda.
                    </div>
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
    const hasMatkul = {{ $dosenMatkuls->isNotEmpty() ? 'true' : 'false' }};
    const hasKelas = {{ $kelasList->isNotEmpty() ? 'true' : 'false' }};

    const jenisSelect = document.getElementById('jenis_pengajuan');
    const wrapPraktikum = document.getElementById('wrapPraktikumFields');
    const wrapPenelitian = document.getElementById('wrapPenelitianFields');
    const kodeMatkulSelect = document.getElementById('kode_matkul');
    const kelasSelect = document.getElementById('kelas');
    const judulPenelitianInput = document.getElementById('judul_penelitian');
    const btnSubmit = document.getElementById('btnSubmitPengajuan');
    const catalogModeHint = document.getElementById('catalogModeHint');
    const summaryHeading = document.getElementById('summaryHeading');
    const summaryFormula = document.getElementById('summaryFormula');
    const warnNoMatkul = document.getElementById('warnNoMatkul');
    const warnNoKelas = document.getElementById('warnNoKelas');

    const searchInput = document.getElementById('searchBarang');
    const kategoriSelect = document.getElementById('filterKategori');
    const autoJmlMhsText = document.getElementById('autoJmlMhsText');
    const cards = Array.from(document.querySelectorAll('.dsn-card'));
    const emptyBox = document.getElementById('catalogEmpty');
    const selectedCountEl = document.getElementById('selectedCount');
    const selectedListEl = document.getElementById('selectedList');

    function isPenelitianMode() {
        return jenisSelect?.value === 'penelitian';
    }

    function getSelectedStudentCount() {
        if (isPenelitianMode()) return 1;
        if (!kelasSelect || kelasSelect.disabled || !kelasSelect.selectedOptions.length) {
            return 0;
        }
        return parseInt(kelasSelect.selectedOptions[0].dataset.jmlMhs || '0', 10) || 0;
    }

    function formatNumber(val) {
        return Number.isInteger(val) ? String(val) : String(Math.round(val * 100) / 100);
    }

    function syncModeUI() {
        const penelitian = isPenelitianMode();

        if (wrapPraktikum) wrapPraktikum.style.display = penelitian ? 'none' : 'block';
        if (wrapPenelitian) wrapPenelitian.style.display = penelitian ? 'block' : 'none';
        if (warnNoMatkul) warnNoMatkul.style.display = penelitian ? 'none' : 'block';
        if (warnNoKelas) warnNoKelas.style.display = penelitian ? 'none' : 'block';

        if (kodeMatkulSelect) {
            kodeMatkulSelect.required = !penelitian;
            kodeMatkulSelect.disabled = penelitian || !hasMatkul;
        }
        if (kelasSelect) {
            kelasSelect.required = !penelitian;
            kelasSelect.disabled = penelitian || !hasKelas;
        }
        if (judulPenelitianInput) {
            judulPenelitianInput.required = penelitian;
            judulPenelitianInput.disabled = !penelitian;
        }

        if (btnSubmit) {
            btnSubmit.disabled = !penelitian && (!hasMatkul || !hasKelas);
            btnSubmit.textContent = penelitian
                ? 'Kirim Permintaan Penelitian ke PLP'
                : 'Kirim Permintaan Praktikum ke PLP';
        }

        if (catalogModeHint) {
            catalogModeHint.innerHTML = penelitian
                ? 'Mode <strong>Penelitian Pribadi</strong>: masukkan jumlah kebutuhan bahan Anda sendiri (khusus bahan satuan <strong>lembar</strong> diisi <strong>panjang &times; lebar</strong>). Tidak dikalikan jumlah mahasiswa.'
                : 'Masukkan kebutuhan bahan <strong>untuk 1 mahasiswa</strong> pada kartu di bawah (khusus bahan satuan <strong>lembar</strong> diisi <strong>panjang &times; lebar</strong>). Sistem akan mengalikan otomatis dengan jumlah mahasiswa kelas yang dipilih.';
        }

        if (summaryHeading) {
            summaryHeading.textContent = penelitian
                ? 'Rincian Kebutuhan Penelitian'
                : 'Rincian Perkalian Otomatis';
        }

        if (summaryFormula) {
            summaryFormula.innerHTML = penelitian
                ? 'Jumlah bahan yang Anda isi langsung menjadi total permintaan penelitian pribadi (untuk satuan <strong>lembar</strong>: <strong>(P &times; L) &divide; Luas 1 Lembar</strong>, dibulatkan ke atas).'
                : 'Rumus: <strong>Total Diminta = Kebutuhan per Mahasiswa &times; Jumlah Mahasiswa Kelas</strong> (untuk satuan <strong>lembar</strong>: <strong>(P &times; L) &times; Jumlah Mahasiswa &divide; Luas 1 Lembar</strong>, dibulatkan ke atas).';
        }

        cards.forEach((card) => {
            const labelEl = card.querySelector('.dsn-card-input-label');
            if (!labelEl) return;
            if (card.dataset.isLembar === '1') {
                const unit = card.dataset.sheetUnit || 'mm';
                labelEl.innerHTML = penelitian
                    ? 'Ukuran Diminta (P &times; L, ' + unit + ')'
                    : 'Ukuran / Mhs (P &times; L, ' + unit + ')';
            } else {
                const displayUnit = card.dataset.displayUnit || card.dataset.satuan;
                labelEl.textContent = penelitian
                    ? 'Jumlah Diminta (' + displayUnit + ')'
                    : 'Kebutuhan / Mhs (' + displayUnit + ')';
            }
        });

        updateSummary();
    }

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
        const penelitian = isPenelitianMode();
        const jmlMhs = getSelectedStudentCount();
        const kelasName = kelasSelect?.value || '';
        const chosen = [];

        if (autoJmlMhsText) {
            autoJmlMhsText.textContent = jmlMhs > 0
                ? jmlMhs + ' mahasiswa (Kelas ' + kelasName + ')'
                : 'Belum ada data mahasiswa';
        }

        cards.forEach((card) => {
            const isLembar = card.dataset.isLembar === '1';
            const calcLine = card.querySelector('.dsn-card-calc');
            const displayUnit = card.dataset.displayUnit || card.dataset.satuan;

            if (isLembar) {
                const pInput = card.querySelector('.dsn-sheet-input[data-dim="panjang"]');
                const lInput = card.querySelector('.dsn-sheet-input[data-dim="lebar"]');
                const p = Math.max(0, parseFloat(pInput?.value || '0') || 0);
                const l = Math.max(0, parseFloat(lInput?.value || '0') || 0);
                const sheetArea = parseFloat(card.dataset.sheetArea || '0') || 0;
                const sheetUnit = card.dataset.sheetUnit || 'mm';
                const hasAny = p > 0 || l > 0;
                const validBoth = p > 0 && l > 0;

                card.classList.toggle('selected', validBoth);

                if (validBoth && (penelitian || jmlMhs > 0)) {
                    const totalLuas = p * l * (penelitian ? 1 : jmlMhs);
                    const totalLembar = sheetArea > 0 ? Math.max(1, Math.ceil(Math.round((totalLuas / sheetArea) * 1e6) / 1e6)) : 1;
                    const summaryText = penelitian
                        ? formatNumber(p) + ' × ' + formatNumber(l) + ' ' + sheetUnit + ' = ' + totalLembar + ' ' + card.dataset.satuan
                        : '(' + formatNumber(p) + ' × ' + formatNumber(l) + ' ' + sheetUnit + ')/mhs × ' + jmlMhs + ' mhs = ' + totalLembar + ' ' + card.dataset.satuan;
                    if (calcLine) calcLine.textContent = summaryText;
                    chosen.push({
                        kode: card.dataset.kode,
                        nama: card.dataset.nama,
                        detail: summaryText,
                    });
                } else if (hasAny) {
                    const partialText = validBoth
                        ? formatNumber(p) + ' × ' + formatNumber(l) + ' ' + sheetUnit + (penelitian ? '' : '/mhs')
                        : 'Isi panjang dan lebar (> 0)';
                    if (calcLine) calcLine.textContent = partialText;
                    if (validBoth) {
                        chosen.push({
                            kode: card.dataset.kode,
                            nama: card.dataset.nama,
                            detail: partialText,
                        });
                    }
                } else if (calcLine) {
                    calcLine.textContent = '';
                }
                return;
            }

            const input = card.querySelector('.dsn-qty-input');
            const qtyInput = Math.max(0, parseFloat(input?.value || '0') || 0);
            if (input && input.value === '' && document.activeElement !== input) {
                input.value = '0';
            }

            card.classList.toggle('selected', qtyInput > 0);

            if (qtyInput > 0 && penelitian) {
                const total = Math.max(1, Math.ceil(Math.round(qtyInput * 1e6) / 1e6));
                const summaryText = total + ' ' + displayUnit;
                if (calcLine) calcLine.textContent = summaryText;
                chosen.push({
                    kode: card.dataset.kode,
                    nama: card.dataset.nama,
                    detail: summaryText,
                });
            } else if (qtyInput > 0 && jmlMhs > 0) {
                const total = Math.max(1, Math.ceil(Math.round(qtyInput * jmlMhs * 1e6) / 1e6));
                const summaryText = formatNumber(qtyInput) + ' ' + displayUnit + '/mhs × ' + jmlMhs + ' mhs = ' + total + ' ' + displayUnit;
                if (calcLine) calcLine.textContent = summaryText;
                chosen.push({
                    kode: card.dataset.kode,
                    nama: card.dataset.nama,
                    detail: summaryText,
                });
            } else if (qtyInput > 0) {
                const detailText = formatNumber(qtyInput) + ' ' + displayUnit + '/mhs';
                if (calcLine) calcLine.textContent = detailText;
                chosen.push({
                    kode: card.dataset.kode,
                    nama: card.dataset.nama,
                    detail: detailText,
                });
            } else if (calcLine) {
                calcLine.textContent = '';
            }
        });

        if (selectedCountEl) {
            selectedCountEl.textContent = chosen.length;
        }

        if (selectedListEl) {
            if (chosen.length === 0) {
                selectedListEl.className = 'muted';
                selectedListEl.textContent = 'Belum ada bahan dipilih. Isi kebutuhan pada kartu katalog di samping.';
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
                    li.appendChild(document.createTextNode(' (' + item.kode + '): ' + item.detail));
                    ul.appendChild(li);
                });
                selectedListEl.innerHTML = '';
                selectedListEl.appendChild(ul);
            }
        }
    }

    cards.forEach((card) => {
        const input = card.querySelector('.dsn-qty-input');
        card.querySelectorAll('.dsn-qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const current = Math.max(0, parseFloat(input.value || '0') || 0);
                const next = btn.dataset.action === 'inc' ? current + 1 : Math.max(0, current - 1);
                input.value = formatNumber(next);
                updateSummary();
            });
        });
        input?.addEventListener('input', updateSummary);
        input?.addEventListener('change', updateSummary);
        card.querySelectorAll('.dsn-sheet-input').forEach((sheetInput) => {
            sheetInput.addEventListener('input', updateSummary);
            sheetInput.addEventListener('change', updateSummary);
        });
    });

    jenisSelect?.addEventListener('change', syncModeUI);
    searchInput?.addEventListener('input', filterCards);
    kategoriSelect?.addEventListener('change', filterCards);
    kelasSelect?.addEventListener('change', updateSummary);

    syncModeUI();
})();
</script>
@endif
@endpush
