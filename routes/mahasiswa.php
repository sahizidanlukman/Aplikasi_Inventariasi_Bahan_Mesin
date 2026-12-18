<?php

use App\Http\Controllers\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->controller(MahasiswaController::class)
    ->group(function () {
        Route::get('/permintaan', 'permintaan')->name('permintaan');
        Route::post('/permintaan', 'simpanPermintaan')->name('permintaan.simpan');

        Route::get('/riwayat', 'riwayat')->name('riwayat');
        Route::patch('/riwayat/{idPermintaan}/batal', 'batalkan')->name('riwayat.batal');
    });