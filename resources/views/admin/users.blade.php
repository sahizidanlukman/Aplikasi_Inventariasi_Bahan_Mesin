@extends('layouts.app')

@section('content')
    {{-- IMPORT & EXPORT EXCEL PENGGUNA (MAHASISWA & SEMUA ROLE) --}}
    <div class="box" style="background:var(--theme-soft);border-color:var(--theme-border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px">
            <div style="max-width:560px">
                <h3 style="margin:0 0 4px">Import &amp; Export Data Pengguna via Excel (.xlsx)</h3>
                <p class="muted" style="font-size:13px;margin:0 0 12px">
                    Unduh template Excel terlebih dahulu, isi data pengguna (termasuk kolom password), lalu unggah kembali untuk menyimpan banyak akun sekaligus ke database.
                </p>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <a class="btn sec" href="{{ route('admin.users.template_mahasiswa') }}">Download Template Mahasiswa (.xlsx)</a>
                    <a class="btn sec" href="{{ route('admin.users.template') }}">Download Template Semua Role (.xlsx)</a>
                    <a class="btn sec" href="{{ route('admin.users.export') }}">Export Data Pengguna (.xlsx)</a>
                </div>
            </div>
            <form method="post" action="{{ route('admin.users.import') }}" enctype="multipart/form-data"
                  style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;background:#FFFFFF;padding:12px 14px;border:1px solid var(--theme-border);border-radius:12px">
                @csrf
                <div>
                    <label for="file_excel_users" style="margin-bottom:4px">Unggah File Excel (.xlsx / .csv) *</label>
                    <input id="file_excel_users" name="file_excel" type="file" accept=".xlsx,.csv" required
                           style="margin:0;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:13px">
                </div>
                <button class="btn" type="submit">Import Excel</button>
            </form>
        </div>
    </div>

    <div class="grid2">
        {{-- FORM 1: MUTASI JABATAN DOSEN --}}
        <div class="box form">
            <h3>Mutasi / Pergantian Jabatan Dosen</h3>
            <p class="muted" style="font-size:12.5px;margin:0 0 12px">
                Ubah jabatan dosen antara <strong>Dosen Biasa</strong>, <strong>Kepala Lab</strong>, dan <strong>Ketua Jurusan</strong>. Pejabat Kalab/Kajur sebelumnya otomatis kembali menjadi Dosen Biasa.
            </p>
            <form method="post" action="{{ route('admin.users.mutasi') }}">
                @csrf
                <label for="m_nip">Pilih Dosen *</label>
                <select id="m_nip" name="nip" required>
                    @foreach($dosens as $dsn)
                        <option value="{{ $dsn->nip }}">
                            {{ $dsn->user?->nama }} ({{ $dsn->nip }}) — Saat ini: {{ $dsn->jabatan?->nama_jabatan }}
                        </option>
                    @endforeach
                </select>

                <label for="m_jabatan">Tetapkan Jabatan Baru *</label>
                <select id="m_jabatan" name="id_jabatan" required>
                    @foreach($jabatans as $jab)
                        <option value="{{ $jab->id_jabatan }}">{{ $jab->id_jabatan }} — {{ $jab->nama_jabatan }}</option>
                    @endforeach
                </select>

                <button class="btn" type="submit">Simpan Mutasi Jabatan</button>
            </form>
        </div>

        {{-- FORM 2: TAMBAH PENGGUNA BARU --}}
        <div class="box form">
            <h3>Tambah Akun Pengguna Baru</h3>
            <form method="post" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="grid2">
                    <div>
                        <label for="u_nama">Nama Lengkap *</label>
                        <input id="u_nama" name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap" required>
                    </div>
                    <div>
                        <label for="u_username">Username *</label>
                        <input id="u_username" name="username" value="{{ old('username') }}" placeholder="mis. budi.santoso" required>
                    </div>
                </div>

                <div class="grid2">
                    <div>
                        <label for="u_email">Email Institusi *</label>
                        <input id="u_email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@polban.ac.id" required>
                    </div>
                    <div>
                        <label for="u_password">Password Awal *</label>
                        <input id="u_password" name="password" value="password" required>
                    </div>
                </div>

                <div class="grid2">
                    <div>
                        <label for="u_role">Role Utama *</label>
                        <select id="u_role" name="role" onchange="syncUserFields(this.value)">
                            <option value="dosen" @selected(old('role') === 'dosen')>Dosen</option>
                            <option value="plp" @selected(old('role') === 'plp')>PLP</option>
                            <option value="teknisi" @selected(old('role') === 'teknisi')>Teknisi</option>
                            <option value="mahasiswa" @selected(old('role') === 'mahasiswa')>Mahasiswa</option>
                            <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                        </select>
                    </div>
                    <div id="wrap_jabatan">
                        <label for="u_jabatan">Jabatan Dosen *</label>
                        <select id="u_jabatan" name="id_jabatan">
                            @foreach($jabatans as $jab)
                                <option value="{{ $jab->id_jabatan }}">{{ $jab->nama_jabatan }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid2">
                    <div id="wrap_nip">
                        <label for="u_nip">NIP (Dosen / PLP / Teknisi) *</label>
                        <input id="u_nip" name="nip" value="{{ old('nip') }}" placeholder="Contoh: 198901012019031005">
                    </div>
                    <div id="wrap_nim" style="display:none">
                        <label for="u_nim">NIM (Mahasiswa) *</label>
                        <input id="u_nim" name="nim" value="{{ old('nim') }}" placeholder="Contoh: 231211099">
                    </div>
                    <div id="wrap_prodi">
                        <label for="u_prodi">Program Studi *</label>
                        <input id="u_prodi" name="prodi" value="{{ old('prodi', 'D3 Teknik Mesin') }}" placeholder="D3 Teknik Mesin">
                    </div>
                </div>

                <div id="wrap_kelas" style="display:none">
                    <label for="u_kelas">Kelas Mahasiswa (maks. 20 karakter) *</label>
                    <input id="u_kelas" name="kelas" value="{{ old('kelas', '2B-TM') }}" maxlength="20" placeholder="Contoh: 2B-TM">
                </div>

                <button class="btn" type="submit">+ Tambah Pengguna</button>
            </form>
        </div>
    </div>

    {{-- TABEL DAFTAR SEMUA USER --}}
    <div class="box">
        <h3>Daftar Seluruh Pengguna Sistem ({{ $users->count() }} Akun)</h3>
        <div class="tablewrap">
            <table>
                <tr>
                    <th>ID &amp; Username</th>
                    <th>Nama &amp; Email</th>
                    <th>Role</th>
                    <th>Jabatan (Dosen)</th>
                    <th>NIP / NIM</th>
                    <th>Prodi / Kelas</th>
                    <th>Lab</th>
                </tr>
                @foreach($users as $u)
                    @php
                        $nipNim = $u->dosen?->nip ?? $u->plp?->nip ?? $u->teknisi?->nip ?? $u->mahasiswa?->nim ?? '-';
                        $lab = $u->dosen?->lab ?? $u->plp?->lab ?? $u->teknisi?->lab ?? 'Lab Fabrikasi';
                        $prodiKelas = $u->mahasiswa
                            ? ($u->mahasiswa->prodi . ' · ' . $u->mahasiswa->kelas)
                            : ($u->dosen?->prodi ?? '-');
                    @endphp
                    <tr>
                        <td><strong>{{ $u->id_user }}</strong><br><small class="muted">{{ '@' . $u->username }}</small></td>
                        <td><strong>{{ $u->nama }}</strong><br><small class="muted">{{ $u->email }}</small></td>
                        <td><span class="chip ok">{{ strtoupper($u->role) }}</span></td>
                        <td>
                            @if($u->dosen)
                                <span class="chip {{ $u->dosen->id_jabatan === 'JAB-02' ? 'warn' : 'ok' }}">
                                    {{ $u->dosen->jabatan?->nama_jabatan ?? $u->dosen->id_jabatan }}
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $nipNim }}</td>
                        <td>{{ $prodiKelas }}</td>
                        <td>{{ $lab }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function syncUserFields(role) {
    document.getElementById('wrap_jabatan').style.display = role === 'dosen' ? 'block' : 'none';
    document.getElementById('wrap_nip').style.display     = ['dosen', 'plp', 'teknisi'].includes(role) ? 'block' : 'none';
    document.getElementById('wrap_nim').style.display     = role === 'mahasiswa' ? 'block' : 'none';
    document.getElementById('wrap_prodi').style.display   = ['dosen', 'mahasiswa'].includes(role) ? 'block' : 'none';
    document.getElementById('wrap_kelas').style.display   = role === 'mahasiswa' ? 'block' : 'none';
}
syncUserFields(document.getElementById('u_role').value);
</script>
@endpush