<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    // Memeriksa apakah user yang login memiliki role atau jabatan yang diizinkan//
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Jika belum login, arahkan ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // 2. Kumpulkan daftar hak akses yang dimiliki user saat ini
        $userAccess = [$user->role];

        // Khusus role dosen, tambahkan jabatannya ('biasa' / 'kalab' / 'kajur' / 'koor')
        if ($user->role === 'dosen') {
            $jabatan = $user->jabatanKey();
            if ($jabatan !== '') {
                $userAccess[] = $jabatan;
            }
        }

        // 3. Cek apakah ada irisan antara hak akses user dengan role yang diminta route
        if (! empty(array_intersect($userAccess, $roles))) {
            return $next($request);
        }

        // 4. Jika tidak punya akses, kembalikan ke dashboard asalnya dengan pesan merah
        $homeRoute = app(AuthController::class)->homeRouteFor($user);
        if (Route::has($homeRoute)) {
            return redirect()
                ->route($homeRoute)
                ->with('bad', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        }

        abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
    }
}