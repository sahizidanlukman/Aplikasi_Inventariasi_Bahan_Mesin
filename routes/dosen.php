<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Role Dosen (Biasa, Kalab, Kajur) — Branch: fitur/dosen (Orang 2)
|--------------------------------------------------------------------------
| Ganti closure placeholder di bawah dengan DosenController / KalabController / KajurController.
*/

Route::prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/pengajuan', fn () => view('placeholder', [
        'title' => 'Permintaan & Usulan Kebutuhan Bahan (Dosen)',
        'activeKey' => 'pengajuan_dosen',
        'roleKey' => 'dosen',
        'jabKey' => 'biasa',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('pengajuan');
});

Route::prefix('kalab')->name('kalab.')->group(function () {
    Route::get('/approval', fn () => view('placeholder', [
        'title' => 'Approval Pengajuan Pengadaan (Kalab)',
        'activeKey' => 'approval_kalab',
        'roleKey' => 'dosen',
        'jabKey' => 'kalab',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('approval');

    Route::get('/monitoring', fn () => view('placeholder', [
        'title' => 'Monitoring Permintaan & Pengajuan',
        'activeKey' => 'monitoring_kalab',
        'roleKey' => 'dosen',
        'jabKey' => 'kalab',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('monitoring');

    Route::get('/peringatan', fn () => view('placeholder', [
        'title' => 'Peringatan Stok Lab',
        'activeKey' => 'peringatan_kalab',
        'roleKey' => 'dosen',
        'jabKey' => 'kalab',
        'owner' => 'Orang 2 — fitur/dosen',
    ]))->name('peringatan');
});

Route::prefix('kajur')->name('kajur.')->group(function () {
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
