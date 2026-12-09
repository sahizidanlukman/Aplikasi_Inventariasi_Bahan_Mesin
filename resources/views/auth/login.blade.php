@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    @if($errors->any())
        <div class="wf-login-alert" role="alert">{{ $errors->first() }}</div>
    @endif
    @if(session('bad'))
        <div class="wf-login-alert" role="alert">{{ session('bad') }}</div>
    @endif

    <form class="wf-login-single" method="post" action="{{ url('/login') }}">
        @csrf
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
            <h2 style="margin:0;color:#165B33;font-size:26px;font-weight:800">Inventaris Lab</h2>
            <span class="wf-pill wf-pill-staf" style="margin:0">Jurusan Teknik Mesin</span>
        </div>
        <p class="wf-login-sub" style="margin:2px 0 18px">Sistem Inventarisasi Bahan Habis Pakai (5 Role Utama)</p>

        <label for="login_user">Email / Username / NIM / NIP</label>
        <input id="login_user" name="username" type="text"
               placeholder="Masukkan email, username, NIM, atau NIP"
               value="{{ old('username') }}" autocomplete="username" required>

        <label for="login_pw">Password</label>
        <div class="pw">
            <input id="login_pw" name="password" type="password" placeholder="••••••" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" data-target="login_pw">Lihat</button>
        </div>

        <label for="laboratorium">Laboratorium / Lokasi Masuk &amp; Bertugas</label>
        <input id="laboratorium" name="laboratorium" type="text" value="Lab Fabrikasi" readonly
               style="background:#f8fafc;color:#101828;font-weight:600;cursor:default">

        <button class="btn wf-btn-staf" type="submit" style="width:100%;padding:11px 20px !important;font-size:14px">Masuk</button>

        <div class="wf-login-demo-box">
            <div style="font-weight:700;color:#101828;margin-bottom:6px;font-size:12.5px">Daftar Akun Demo Seeder (Password semua akun: <code>password</code>):</div>
            <div class="wf-demo-grid">
                <div><strong>1. Role Dosen (3 Jabatan Berbeda Menu):</strong></div>
                <div>&bull; Dosen Biasa: <code>dosen@polban.ac.id</code> (<code>dosen</code>)</div>
                <div>&bull; Dosen Jabatan Kalab: <code>dosen.kalab@polban.ac.id</code> (<code>dosen.kalab</code>)</div>
                <div>&bull; Dosen Jabatan Kajur: <code>dosen.kajur@polban.ac.id</code> (<code>dosen.kajur</code>)</div>
                <div style="margin-top:4px"><strong>2. Role Lainnya:</strong></div>
                <div>&bull; Administrator: <code>admin@polban.ac.id</code> (<code>admin</code>)</div>
                <div>&bull; PLP: <code>plp@polban.ac.id</code> &middot; Teknisi: <code>teknisi@polban.ac.id</code></div>
                <div>&bull; Mahasiswa: <code>231211001</code> (<code>mhs@polban.ac.id</code>) / <code>231211002</code></div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.pw-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Sembunyikan' : 'Lihat';
    });
});
</script>
@endpush
