<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Role PLP — Branch: fitur/plp (Orang 3)
|--------------------------------------------------------------------------
| Ganti closure placeholder di bawah dengan PlpController.
*/

Route::prefix('plp')->name('plp.')->group(function () {
    Route::get('/dashboard', fn () => view('placeholder', [
        'title' => 'Dashboard PLP',
        'activeKey' => 'plp_dashboard',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('dashboard');

    Route::get('/tinjau', fn () => view('placeholder', [
        'title' => 'Tinjau Pengajuan Dosen',
        'activeKey' => 'plp_tinjau',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('tinjau');

    Route::get('/pengajuan', fn () => view('placeholder', [
        'title' => 'Pengajuan Pengadaan 2 Semester (ke Kalab)',
        'activeKey' => 'plp_pengajuan',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('pengajuan');

    Route::get('/pembelian', fn () => view('placeholder', [
        'title' => 'Pembelian & Distribusi Pengadaan',
        'activeKey' => 'plp_pembelian',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('pembelian');

    Route::get('/cek-barang', fn () => view('placeholder', [
        'title' => 'Cek Barang Real-Time & Stock Opname',
        'activeKey' => 'plp_cek_barang',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('cek_barang');

    Route::get('/stok', fn () => view('placeholder', [
        'title' => 'Stok Bahan Lab',
        'activeKey' => 'plp_stok',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('stok');

    Route::get('/rak', fn () => view('placeholder', [
        'title' => 'Hierarki Area, Lemari & Rak',
        'activeKey' => 'plp_rak',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('rak');

    Route::get('/peringatan', fn () => view('placeholder', [
        'title' => 'Peringatan Stok Minimum',
        'activeKey' => 'plp_peringatan',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('peringatan');

    Route::get('/rekap', fn () => view('placeholder', [
        'title' => 'Rekap Pengajuan & Pembelian',
        'activeKey' => 'plp_rekap',
        'roleKey' => 'plp',
        'owner' => 'Orang 3 — fitur/plp',
    ]))->name('rekap');
});
