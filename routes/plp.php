<?php

use App\Http\Controllers\PlpController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:plp'])
    ->prefix('plp')
    ->name('plp.')
    ->group(function () {
        // Tugas 1: Dashboard PLP, Stok, Peringatan Stok & Lokasi
        Route::get('/dashboard', [PlpController::class, 'dashboard'])->name('dashboard');

        Route::get('/stok', [PlpController::class, 'stok'])->name('stok');
        Route::post('/stok', [PlpController::class, 'simpanBarang'])->name('stok.simpan');
        Route::put('/stok/{kodeBarang}', [PlpController::class, 'perbaruiBarang'])->name('stok.perbarui');
        Route::delete('/stok/{kodeBarang}', [PlpController::class, 'hapusBarang'])->name('stok.hapus');

        Route::get('/rak', [PlpController::class, 'lokasi'])->name('rak');

        Route::get('/peringatan', [PlpController::class, 'peringatanStok'])->name('peringatan');
        Route::patch('/peringatan/{kodeBarang}/minimum', [PlpController::class, 'perbaruiMinimumStok'])
            ->name('peringatan.perbarui_minimum');

        // Tugas 2: Tinjau Pengajuan Dosen
        Route::get('/tinjau', [PlpController::class, 'tinjau'])->name('tinjau');
        Route::post('/tinjau/{idPengajuan}/terima', [PlpController::class, 'terimaPengajuan'])->name('tinjau.terima');
        Route::post('/tinjau/{idPengajuan}/tolak', [PlpController::class, 'tolakPengajuan'])->name('tinjau.tolak');

        // Tugas lanjutan PLP (masih placeholder sampai tahap berikutnya)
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

        Route::get('/rekap', fn () => view('placeholder', [
            'title' => 'Rekap Pengajuan & Pembelian',
            'activeKey' => 'plp_rekap',
            'roleKey' => 'plp',
            'owner' => 'Orang 3 — fitur/plp',
        ]))->name('rekap');
    });