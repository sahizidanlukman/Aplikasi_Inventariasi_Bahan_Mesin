<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Kelola Pengguna & Mutasi Jabatan (+ Import / Export Excel)
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/mutasi', [AdminController::class, 'mutasiJabatan'])->name('users.mutasi');
    Route::get('/users/template-mahasiswa', [AdminController::class, 'templateMahasiswa'])->name('users.template_mahasiswa');
    Route::get('/users/template', [AdminController::class, 'templateUsers'])->name('users.template');
    Route::get('/users/export', [AdminController::class, 'exportUsers'])->name('users.export');
    Route::post('/users/import', [AdminController::class, 'importUsers'])->name('users.import');

    // Master Mata Kuliah & Dosen Pengampu (+ Import / Export Excel)
    Route::get('/matkul', [AdminController::class, 'matkul'])->name('matkul');
    Route::post('/matkul', [AdminController::class, 'storeMatkul'])->name('matkul.store');
    Route::post('/matkul/sync-dosen', [AdminController::class, 'syncDosenMatkul'])->name('matkul.sync');
    Route::get('/matkul/template', [AdminController::class, 'templateMatkul'])->name('matkul.template');
    Route::get('/matkul/export', [AdminController::class, 'exportMatkul'])->name('matkul.export');
    Route::post('/matkul/import', [AdminController::class, 'importMatkul'])->name('matkul.import');
    Route::delete('/matkul/{kode}', [AdminController::class, 'destroyMatkul'])->name('matkul.destroy');

    // Master Kategori Barang (+ Import / Export Excel)
    Route::get('/kategori', [AdminController::class, 'kategori'])->name('kategori');
    Route::post('/kategori', [AdminController::class, 'storeKategori'])->name('kategori.store');
    Route::get('/kategori/template', [AdminController::class, 'templateKategori'])->name('kategori.template');
    Route::get('/kategori/export', [AdminController::class, 'exportKategori'])->name('kategori.export');
    Route::post('/kategori/import', [AdminController::class, 'importKategori'])->name('kategori.import');
    Route::delete('/kategori/{kode}', [AdminController::class, 'destroyKategori'])->name('kategori.destroy');
});