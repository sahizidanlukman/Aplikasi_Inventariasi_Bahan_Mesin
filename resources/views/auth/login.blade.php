@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    @if($errors->any())
        <div class="wf-login-alert" role="alert">{{ $errors->first() }}</div>
    @endif
    @if(session('bad'))
        <div class="wf-login-alert" role="alert">{{ session('bad') }}</div>
    @endif

    <div class="login-card">
        <div class="login-brand">
            <img src="{{ asset('images/logo-polban.png') }}" alt="Logo POLBAN" class="brand-logo">
            <span>Jurusan Teknik Mesin POLBAN</span>
        </div>

        <div class="login-grid">
            <div class="login-illus">
                <img src="{{ asset('images/login-workbench.jpg') }}"
                     alt="Ilustrasi Meja Kerja Lab Fabrikasi Teknik Mesin"
                     loading="eager">
            </div>

            <form class="login-form-col" method="post" action="{{ url('/login') }}">
                @csrf

                <div class="login-head">
                    <h1>Inventaris Lab<br>Fabrikasi</h1>
                    <span class="login-badge">Jurusan Teknik Mesin</span>
                </div>
                <p class="login-sub">Sistem Inventarisasi Bahan Habis Pakai</p>

                <label for="login_user">Email / Username / NIM / NIP</label>
                <input id="login_user" name="username" type="text"
                       placeholder="Masukkan email, username, NIM, atau NIP"
                       value="{{ old('username') }}" autocomplete="username" required>

                <label for="login_pw">Password</label>
                <div class="pw">
                    <input id="login_pw" name="password" type="password" placeholder="••••••" autocomplete="current-password" required>
                    <button type="button" class="pw-toggle" data-target="login_pw">Lihat</button>
                </div>

                <input type="hidden" name="laboratorium" value="Lab Fabrikasi">

                <button class="btn login-submit" type="submit">Masuk</button>

                <details class="login-demo">
                    <summary>Daftar Akun Demo (Password: <code>password</code>)</summary>
                    <div class="login-demo-body">
                        <div><strong>Admin:</strong> <code>admin@polban.ac.id</code></div>
                        <div><strong>Dosen Biasa:</strong> <code>dosen@polban.ac.id</code></div>
                        <div><strong>Koor MK:</strong> <code>dosen.koor@polban.ac.id</code></div>
                        <div><strong>Kalab:</strong> <code>dosen.kalab@polban.ac.id</code></div>
                        <div><strong>Kajur:</strong> <code>dosen.kajur@polban.ac.id</code></div>
                        <div><strong>PLP:</strong> <code>plp@polban.ac.id</code> &middot; <strong>Teknisi:</strong> <code>teknisi@polban.ac.id</code></div>
                        <div><strong>Mahasiswa:</strong> <code>mhs@polban.ac.id</code> / <code>mahasiswa@polban.ac.id</code></div>
                    </div>
                </details>
            </form>
        </div>
    </div>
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
