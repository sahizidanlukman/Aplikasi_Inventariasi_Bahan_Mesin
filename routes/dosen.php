<?php

use App\Http\Controllers\DosenController;
use App\Http\Controllers\KalabController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Role Dosen (Biasa, Kalab, Kajur) — Branch: fitur/dosen (Orang 2)
|--------------------------------------------------------------------------
*/

// Menu Dosen Pengampu (tersedia untuk seluruh user ber-role dosen: Biasa, Kalab, dan Kajur)
Route::prefix('dosen')->name('dosen.')->middleware(['auth', 'role:dosen'])->group(function () {
    Route::get('/pengajuan', [DosenController::class, 'pengajuan'])->name('pengajuan');
    Route::post('/pengajuan', [DosenController::class, 'storePengajuan'])->name('pengajuan.store');
    Route::post('/matkul', [DosenController::class, 'syncMatkul'])->name('matkul.sync');
});

// Menu Tambahan Jabatan Kepala Lab (JAB-02)
Route::prefix('kalab')->name('kalab.')->middleware(['auth', 'role:kalab'])->group(function () {
    Route::get('/approval', [KalabController::class, 'approval'])->name('approval');
    Route::post('/approval/{id}', [KalabController::class, 'decide'])->name('approval.decide');
    Route::get('/monitoring', [KalabController::class, 'monitoring'])->name('monitoring');
    Route::get('/peringatan', [KalabController::class, 'peringatan'])->name('peringatan');
});

// Menu Tambahan Jabatan Ketua Jurusan (JAB-03) — Placeholder (dikerjakan bertahap)
Route::prefix('kajur')->name('kajur.')->middleware(['auth', 'role:kajur'])->group(function () {
    Route::get('/dashboard', fn () => view('placeholder', [
        'title' => 'Dashboard Monitoring (Kajur)',
        'activeKey' => 'dashboard_kajur',
        'roleKey' => 'dosen',
        'jabKey' => 'kajur',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('dashboard');

    Route::get('/stok', fn () => view('placeholder', [
        'title' => 'Stok Bahan Laboratorium',
        'activeKey' => 'stok_kajur',
        'roleKey' => 'dosen',
        'jabKey' => 'kajur',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('stok');

    Route::get('/rekap', fn () => view('placeholder', [
        'title' => 'Rekap Permintaan & Pengajuan',
        'activeKey' => 'rekap_kajur',
        'roleKey' => 'dosen',
        'jabKey' => 'kajur',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('rekap');
});
