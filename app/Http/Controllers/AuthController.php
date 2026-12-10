<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman form login.
     * Jika user sudah login, langsung arahkan ke dashboard sesuai rolenya.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteFor(Auth::user()));
        }

        return view('auth.login');
    }

    /**
     * Memproses login (username / email / NIM / NIP + password).
     */
    public function login(Request $request): RedirectResponse
    {
        // 1. Validasi input wajib diisi
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Email / Username / NIM / NIP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identitas = trim($validated['username']);

        // 2. Cari user berdasarkan username, email, NIM, atau NIP di tabel PDM
        $user = User::with(['dosen.jabatan', 'dosen.kalab', 'plp', 'teknisi', 'mahasiswa'])
            ->where('username', $identitas)
            ->orWhere('email', $identitas)
            ->orWhereHas('mahasiswa', fn ($q) => $q->where('nim', $identitas))
            ->orWhereHas('dosen', fn ($q) => $q->where('nip', $identitas))
            ->orWhereHas('plp', fn ($q) => $q->where('nip', $identitas))
            ->orWhereHas('teknisi', fn ($q) => $q->where('nip', $identitas))
            ->first();

        // 3. Cek apakah user ada dan password cocok dengan kolom `password_hash`
        if (! $user || ! Hash::check($validated['password'], $user->password_hash)) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username / Email / NIM / NIP atau password salah.']);
        }

        // 4. Cek apakah route tujuan role sudah tersedia (Teknisi & Mahasiswa di Fase 2)
        $targetRoute = $this->homeRouteFor($user);
        if (! Route::has($targetRoute)) {
            return back()
                ->withInput($request->only('username'))
                ->with('bad', "Halaman untuk role '{$user->role}' belum dibuat (masuk Fase 2).");
        }

        // 5. Login user ke session Laravel & kunci lab aktif ke Lab Fabrikasi
        Auth::login($user);
        $request->session()->regenerate();
        session(['active_lab' => UiHelper::DEFAULT_LAB]);

        return redirect()
            ->route($targetRoute)
            ->with('ok', "Selamat datang, {$user->nama}!");
    }

    /**
     * Memproses logout dan membersihkan session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Menentukan route halaman awal berdasarkan role & jabatan dosen.
     */
    public function homeRouteFor(User $user): string
    {
        return match ($user->role) {
            'admin' => 'admin.dashboard',
            'plp' => 'plp.dashboard',
            'dosen' => match ($user->jabatanKey()) {
                'kalab' => 'kalab.approval',
                'kajur' => 'kajur.dashboard',
                default => 'dosen.pengajuan',
            },
            'teknisi' => 'teknisi.dashboard',
            'mahasiswa' => 'mahasiswa.permintaan',
            default => 'login',
        };
    }
}