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

        // Tugas 3: Pengajuan Pengadaan 2 Semester ke Kalab
        Route::get('/pengajuan', [PlpController::class, 'pengajuan'])->name('pengajuan');
        Route::post('/pengajuan', [PlpController::class, 'ajukanPengadaan'])->name('pengajuan.simpan');

        // Tugas 4: Pembelian / Distribusi Pengadaan
        Route::get('/pembelian', [PlpController::class, 'pembelian'])->name('pembelian');
        Route::post('/pembelian', [PlpController::class, 'simpanPembelian'])->name('pembelian.simpan');
        Route::post('/pembelian/{idPembelian}/terima', [PlpController::class, 'terimaPembelian'])->name('pembelian.terima');

        // Tugas 5: Cek Barang & Verifikasi Opname
        Route::get('/cek-barang', [PlpController::class, 'cekBarang'])->name('cek_barang');
        Route::post('/cek-barang/opname/{idOpname}/verifikasi', [PlpController::class, 'verifikasiOpname'])
            ->name('cek_barang.opname.verifikasi');
        Route::post('/cek-barang/opname/{idOpname}/tolak', [PlpController::class, 'tolakOpname'])
            ->name('cek_barang.opname.tolak');
        Route::post('/cek-barang/pemasukan/{idPemasukan}/konfirmasi', [PlpController::class, 'konfirmasiPemasukan'])
            ->name('cek_barang.pemasukan.konfirmasi');
        Route::post('/cek-barang/pengeluaran/{idPengeluaran}/konfirmasi', [PlpController::class, 'konfirmasiPengeluaran'])
            ->name('cek_barang.pengeluaran.konfirmasi');
        Route::post('/cek-barang/{jenis}/konfirmasi-semua', [PlpController::class, 'konfirmasiSemua'])
            ->whereIn('jenis', ['pemasukan', 'pengeluaran'])
            ->name('cek_barang.konfirmasi_semua');

        Route::get('/rekap', fn () => view('placeholder', [
            'title' => 'Rekap Pengajuan & Pembelian',
            'activeKey' => 'plp_rekap',
            'roleKey' => 'plp',
            'owner' => 'Orang 3 — fitur/plp',
        ]))->name('rekap');
    });