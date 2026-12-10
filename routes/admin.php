<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Kelola Pengguna & Mutasi Jabatan
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/mutasi', [AdminController::class, 'mutasiJabatan'])->name('users.mutasi');

    // Master Mata Kuliah & Dosen Pengampu
    Route::get('/matkul', [AdminController::class, 'matkul'])->name('matkul');
    Route::post('/matkul', [AdminController::class, 'storeMatkul'])->name('matkul.store');
    Route::post('/matkul/sync-dosen', [AdminController::class, 'syncDosenMatkul'])->name('matkul.sync');
    Route::delete('/matkul/{kode}', [AdminController::class, 'destroyMatkul'])->name('matkul.destroy');

    // Master Kategori Barang
    Route::get('/kategori', [AdminController::class, 'kategori'])->name('kategori');
    Route::post('/kategori', [AdminController::class, 'storeKategori'])->name('kategori.store');
    Route::delete('/kategori/{kode}', [AdminController::class, 'destroyKategori'])->name('kategori.destroy');
});