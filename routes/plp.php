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
        Route::post('/rak/area', [PlpController::class, 'tambahArea'])->name('rak.tambah_area');
        Route::patch('/rak/area', [PlpController::class, 'perbaruiArea'])->name('rak.perbarui_area');
        Route::post('/rak/lemari', [PlpController::class, 'tambahLemari'])->name('rak.tambah_lemari');
        Route::patch('/rak/lemari', [PlpController::class, 'perbaruiLemari'])->name('rak.perbarui_lemari');
        Route::post('/rak/rak', [PlpController::class, 'tambahRak'])->name('rak.tambah_rak');
        Route::patch('/rak/status', [PlpController::class, 'perbaruiStatusRak'])->name('rak.perbarui_status');

        Route::get('/peringatan', [PlpController::class, 'peringatanStok'])->name('peringatan');
        Route::patch('/peringatan/{kodeBarang}/minimum', [PlpController::class, 'perbaruiMinimumStok'])
            ->name('peringatan.perbarui_minimum');
        Route::post('/peringatan/{kodeBarang}/ajukan', [PlpController::class, 'ajukanPengadaanMendadak'])
            ->name('peringatan.ajukan');

        // Tugas 2: Tinjau Pengajuan Dosen
        Route::get('/tinjau', [PlpController::class, 'tinjau'])->name('tinjau');
        Route::post('/tinjau/terima-semua', [PlpController::class, 'terimaSemuaPengajuan'])->name('tinjau.terima_semua');
        Route::post('/tinjau/{idPengajuan}/terima', [PlpController::class, 'terimaPengajuan'])->name('tinjau.terima');

        // Tugas 3: Pengajuan Pengadaan 2 Semester ke Kalab
        Route::get('/pengajuan', [PlpController::class, 'pengajuan'])->name('pengajuan');
        Route::post('/pengajuan', [PlpController::class, 'ajukanPengadaan'])->name('pengajuan.simpan');
        Route::post('/pengajuan/mencukupi', [PlpController::class, 'tandaiMencukupi'])->name('pengajuan.mencukupi');
        Route::patch('/pengajuan/{idPengajuan}/batal', [PlpController::class, 'batalkanPengadaan'])->name('pengajuan.batal');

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

        // Tugas 6: Rekap Pengajuan & Pembelian
        Route::get('/rekap', [PlpController::class, 'rekap'])->name('rekap');
        Route::get('/laporan', [PlpController::class, 'laporan'])->name('laporan');
    });