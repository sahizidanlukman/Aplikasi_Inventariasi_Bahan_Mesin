<?php

use App\Http\Controllers\TeknisiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Role Teknisi Lab — Branch: fitur/rayhan-teknisi
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:teknisi'])
    ->prefix('teknisi')
    ->name('teknisi.')
    ->controller(TeknisiController::class)
    ->group(function () {
        Route::get('/dashboard', 'dashboard')->name('dashboard');

        Route::get('/masuk', 'masuk')->name('masuk');
        Route::post('/masuk', 'simpanMasuk')->name('masuk.simpan');

        Route::get('/tinjau', 'tinjau')->name('tinjau');
        Route::post('/tinjau/{idPermintaan}/setujui', 'setujuiPermintaan')->name('tinjau.setujui');
        Route::post('/tinjau/{idPermintaan}/tolak', 'tolakPermintaan')->name('tinjau.tolak');

        Route::get('/keluar', 'keluar')->name('keluar');
        Route::post('/keluar', 'simpanKeluar')->name('keluar.simpan');

        Route::get('/opname', 'opname')->name('opname');
        Route::post('/opname', 'simpanOpname')->name('opname.simpan');

        Route::get('/stok', 'stok')->name('stok');
    });

