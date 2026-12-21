<?php

use App\Http\Controllers\DosenController;
use App\Http\Controllers\KajurController;
use App\Http\Controllers\KalabController;
use App\Http\Controllers\KoorController;
use Illuminate\Support\Facades\Route;

// Menu Dosen Pengampu (tersedia untuk seluruh user ber-role dosen: Biasa, Kalab, dan Kajur)
Route::prefix('dosen')->name('dosen.')->middleware(['auth', 'role:dosen'])->group(function () {
    Route::get('/pengajuan', [DosenController::class, 'pengajuan'])->name('pengajuan');
    Route::post('/pengajuan', [DosenController::class, 'storePengajuan'])->name('pengajuan.store');
});

// Menu Tambahan Jabatan Kepala Lab (JAB-02)
Route::prefix('kalab')->name('kalab.')->middleware(['auth', 'role:kalab'])->group(function () {
    Route::get('/approval', [KalabController::class, 'approval'])->name('approval');
    Route::post('/approval/{id}', [KalabController::class, 'decide'])->name('approval.decide');
    Route::get('/monitoring', [KalabController::class, 'monitoring'])->name('monitoring');
    Route::get('/peringatan', [KalabController::class, 'peringatan'])->name('peringatan');
});

// Menu Tambahan Jabatan Ketua Jurusan (JAB-03)
Route::prefix('kajur')->name('kajur.')->middleware(['auth', 'role:kajur'])->group(function () {
    Route::get('/dashboard', [KajurController::class, 'dashboard'])->name('dashboard');
    Route::get('/approval', [KajurController::class, 'approval'])->name('approval');
    Route::post('/approval/{id}', [KajurController::class, 'decide'])->name('approval.decide');
    Route::get('/stok', [KajurController::class, 'stok'])->name('stok');
    Route::get('/stok/export', [KajurController::class, 'exportStok'])->name('stok.export');
    Route::get('/rekap', [KajurController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/export', [KajurController::class, 'exportRekap'])->name('rekap.export');
});

// Menu Tambahan Jabatan Koordinator Mata Kuliah (JAB-04)
Route::prefix('koor')->name('koor.')->middleware(['auth', 'role:koor'])->group(function () {
    Route::get('/dashboard', [KoorController::class, 'dashboard'])->name('dashboard');
    Route::get('/usulan', [KoorController::class, 'usulan'])->name('usulan');
    Route::post('/usulan', [KoorController::class, 'storeUsulan'])->name('usulan.store');
    Route::patch('/matkul/{kode}/rps', [KoorController::class, 'updateRps'])->name('matkul.rps');
});
