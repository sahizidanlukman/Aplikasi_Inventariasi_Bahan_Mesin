@extends('layouts.app')

@section('content')
    {{-- IMPORT & EXPORT EXCEL MASTER MATA KULIAH --}}
    <div class="box" style="background:var(--theme-soft);border-color:var(--theme-border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px">
            <div style="max-width:540px">
                <h3 style="margin:0 0 4px">Import &amp; Export Master Mata Kuliah via Excel (.xlsx)</h3>
                <p class="muted" style="font-size:13px;margin:0 0 12px">
                    Tambahkan banyak data mata kuliah praktikum sekaligus menggunakan file Excel, atau ekspor daftar mata kuliah yang sudah ada.
                </p>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <a class="btn sec" href="{{ route('admin.matkul.template') }}">Download Template Matkul (.xlsx)</a>
                    <a class="btn sec" href="{{ route('admin.matkul.export') }}">Export Data Matkul (.xlsx)</a>
                </div>
            </div>
            <form method="post" action="{{ route('admin.matkul.import') }}" enctype="multipart/form-data"
                  style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;background:#FFFFFF;padding:12px 14px;border:1px solid var(--theme-border);border-radius:12px">
                @csrf
                <div>
                    <label for="file_excel_matkul" style="margin-bottom:4px">Unggah File Excel (.xlsx / .csv) *</label>
                    <input id="file_excel_matkul" name="file_excel" type="file" accept=".xlsx,.csv" required
                           style="margin:0;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:13px">
                </div>
                <button class="btn" type="submit">Import Excel</button>
            </form>
        </div>
    </div>

    <div class="grid2">
        {{-- FORM 1: TAMBAH MATA KULIAH BARU --}}
        <div class="box form">
            <h3>Tambah Master Mata Kuliah</h3>
            <form method="post" action="{{ route('admin.matkul.store') }}">
                @csrf
                <div class="grid2">
                    <div>
                        <label for="mk_kode">Kode Mata Kuliah *</label>
                        <input id="mk_kode" name="kode" value="{{ old('kode') }}" maxlength="20" placeholder="mis. MK-04" required>
                    </div>
                    <div>
                        <label for="mk_smt">Semester *</label>
                        <input id="mk_smt" name="semester" type="number" min="1" max="8" value="{{ old('semester', 3) }}" required>
                    </div>
                </div>

                <label for="mk_nama">Nama Mata Kuliah *</label>
                <input id="mk_nama" name="nama" value="{{ old('nama') }}" placeholder="mis. Praktik CNC Dasar" required>

                <div class="grid2">
                    <div>
                        <label for="mk_prodi">Program Studi *</label>
                        <input id="mk_prodi" name="prodi" value="{{ old('prodi', 'D3 Teknik Mesin') }}" required>
                    </div>
                    <div>
                        <label for="mk_jobsheet">Jobsheet / Modul Praktikum</label>
                        <input id="mk_jobsheet" name="jobsheet" value="{{ old('jobsheet') }}" placeholder="mis. Pemrograman G-Code">
                    </div>
                </div>

                <label for="mk_koor">Koordinator Mata Kuliah (1 Dosen per MK)</label>
                <select id="mk_koor" name="nip_koordinator">
                    <option value="">-- Belum ditentukan --</option>
                    @foreach($dosens as $dsn)
                        <option value="{{ $dsn->nip }}" @selected(old('nip_koordinator') === $dsn->nip)>
                            {{ $dsn->user?->nama }} ({{ $dsn->nip }})
                        </option>
                    @endforeach
                </select>

                <label>Dosen Pengampu (Opsional, bisa lebih dari 1)</label>
                <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;background:#F8FAFC">
                    @foreach($dosens as $dsn)
                        <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;color:var(--ink)">
                            <input type="checkbox" name="dosen_nips[]" value="{{ $dsn->nip }}" style="width:16px;height:16px;margin:0">
                            <span>{{ $dsn->user?->nama }} <small class="muted">({{ $dsn->nip }})</small></span>
                        </label>
                    @endforeach
                </div>

                <button class="btn" type="submit">+ Tambah Mata Kuliah</button>
            </form>
        </div>

        {{-- FORM 2: ATUR KOORDINATOR MK & DOSEN PENGAMPU --}}
        <div class="box form">
            <h3>Atur Koordinator MK &amp; Dosen Pengampu</h3>
            <p class="muted" style="font-size:12.5px;margin:0 0 12px">
                Tetapkan 1 Koordinator MK dan daftar dosen pengampu untuk tiap mata kuliah.
            </p>
            <form method="post" action="{{ route('admin.matkul.sync') }}" id="formSyncMatkul">
                @csrf
                <label for="sync_mk">Pilih Mata Kuliah *</label>
                <select id="sync_mk" name="kode_matkul" required>
                    @foreach($matkuls as $mk)
                        <option value="{{ $mk->kode }}"
                                data-koor="{{ $mk->nip_koordinator ?? '' }}"
                                data-pengampu="{{ $mk->dosens->pluck('nip')->implode(',') }}">
                            {{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->prodi }})
                        </option>
                    @endforeach
                </select>

                <label for="sync_koor">Koordinator Mata Kuliah</label>
                <select id="sync_koor" name="nip_koordinator">
                    <option value="">-- Belum ditentukan --</option>
                    @foreach($dosens as $dsn)
                        <option value="{{ $dsn->nip }}">
                            {{ $dsn->user?->nama }} — {{ $dsn->jabatan?->nama_jabatan }}
                        </option>
                    @endforeach
                </select>

                <label>Centang Dosen Pengampu</label>
                <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px;padding:10px 12px;border:1px solid #CBD5E1;border-radius:10px;background:#F8FAFC">
                    @foreach($dosens as $dsn)
                        <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;color:var(--ink)">
                            <input type="checkbox" class="sync-pengampu-cb" name="dosen_nips[]" value="{{ $dsn->nip }}" style="width:16px;height:16px;margin:0">
                            <span>{{ $dsn->user?->nama }} — <small class="muted">{{ $dsn->jabatan?->nama_jabatan }}</small></span>
                        </label>
                    @endforeach
                </div>

                <button class="btn" type="submit">Simpan Koordinator &amp; Pengampu</button>
            </form>
        </div>
    </div>

    {{-- TABEL DAFTAR MATA KULIAH --}}
    <div class="box">
        <h3>Daftar Master Mata Kuliah ({{ $matkuls->count() }} Matkul)</h3>
        <div class="tablewrap">
            <table>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah &amp; Jobsheet</th>
                    <th>Prodi &amp; Semester</th>
                    <th>Koordinator MK</th>
                    <th>Dosen Pengampu</th>
                    <th>Aksi</th>
                </tr>
                @forelse($matkuls as $mk)
                    <tr>
                        <td><strong>{{ $mk->kode }}</strong></td>
                        <td>
                            <strong>{{ $mk->nama }}</strong>
                            @if($mk->jobsheet)
                                <br><small class="muted">RPS: {{ $mk->jobsheet }}</small>
                            @endif
                        </td>
                        <td>{{ $mk->prodi }}<br><small class="muted">Semester {{ $mk->semester }} &middot; {{ $mk->lab }}</small></td>
                        <td>
                            @if($mk->koordinator)
                                <span class="chip warn">{{ $mk->koordinator->user?->nama ?? $mk->nip_koordinator }}</span>
                            @else
                                <span class="muted">Belum diatur</span>
                            @endif
                        </td>
                        <td>
                            @forelse($mk->dosens as $dsn)
                                <span class="chip ok" style="margin:2px 2px 2px 0">{{ $dsn->user?->nama ?? $dsn->nip }}</span>
                            @empty
                                <span class="muted">Belum diatur</span>
                            @endforelse
                        </td>
                        <td>
                            <form method="post" action="{{ route('admin.matkul.destroy', $mk->kode) }}"
                                  onsubmit="return confirm('Hapus mata kuliah {{ $mk->nama }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn sec" type="submit" style="padding:6px 12px;font-size:12px">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada data mata kuliah.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const mkSelect = document.getElementById('sync_mk');
    const koorSelect = document.getElementById('sync_koor');
    const cbs = Array.from(document.querySelectorAll('.sync-pengampu-cb'));

    function syncForm() {
        const opt = mkSelect?.options[mkSelect.selectedIndex];
        if (!opt) return;
        if (koorSelect) koorSelect.value = opt.dataset.koor || '';
        const list = (opt.dataset.pengampu || '').split(',').filter(Boolean);
        cbs.forEach((cb) => { cb.checked = list.includes(cb.value); });
    }

    mkSelect?.addEventListener('change', syncForm);
    syncForm();
})();
</script>
@endpush