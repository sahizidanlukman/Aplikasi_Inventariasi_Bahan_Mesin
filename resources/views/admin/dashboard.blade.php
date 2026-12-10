@extends('layouts.app')

@section('header_cta')
    <a class="btn head-cta" href="{{ route('admin.users') }}">Kelola Pengguna &amp; Mutasi</a>
@endsection

@section('content')
    <div class="cards">
        <div>
            <span>Total Pengguna (5 Role)</span>
            <strong>{{ str_pad((string) $totalUser, 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Entitas Dosen (Biasa/Kalab/Kajur)</span>
            <strong>{{ str_pad((string) $totalDosen, 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Master Mata Kuliah</span>
            <strong>{{ str_pad((string) $totalMatkul, 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
        <div>
            <span>Master Barang ({{ $totalKategori }} Kategori)</span>
            <strong>{{ str_pad((string) $totalBarang, 2, '0', STR_PAD_LEFT) }}</strong>
        </div>
    </div>

    <div class="box">
        <h3>Daftar Dosen &amp; Pejabat Struktural Aktif</h3>
        <p class="muted" style="font-size:13px;margin:0 0 12px">
            Kepala Lab (Kalab) dan Ketua Jurusan (Kajur) tergabung dalam role <strong>Dosen</strong> dengan hak akses menu dinamis mengikuti atribut <code>id_jabatan</code>.
        </p>
        <div class="tablewrap">
            <table>
                <tr>
                    <th>NIP</th>
                    <th>Nama Dosen</th>
                    <th>Email</th>
                    <th>Program Studi</th>
                    <th>Jabatan Aktif</th>
                    <th>Lab</th>
                </tr>
                @forelse($dosens as $dsn)
                    @php
                        $chipClass = $dsn->id_jabatan === 'JAB-02' ? 'warn' : ($dsn->id_jabatan === 'JAB-03' ? 'ok' : '');
                    @endphp
                    <tr>
                        <td><strong>{{ $dsn->nip }}</strong></td>
                        <td>{{ $dsn->user?->nama ?? '-' }}</td>
                        <td>{{ $dsn->user?->email ?? '-' }}</td>
                        <td>{{ $dsn->prodi }}</td>
                        <td>
                            <span class="chip {{ $chipClass }}">{{ $dsn->jabatan?->nama_jabatan ?? $dsn->id_jabatan }}</span>
                        </td>
                        <td>{{ $dsn->lab ?? 'Lab Fabrikasi' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada data dosen.</td></tr>
                @endforelse
            </table>
        </div>
        <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn" href="{{ route('admin.users') }}">Kelola Pengguna &amp; Mutasi Jabatan</a>
            <a class="btn sec" href="{{ route('admin.matkul') }}">Kelola Master Matkul</a>
            <a class="btn sec" href="{{ route('admin.kategori') }}">Kelola Kategori Barang</a>
        </div>
    </div>
@endsection