<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::post('/users/mutasi', [AdminController::class, 'mutasiJabatan'])->name('users.mutasi');

    Route::get('/matkul', fn () => view('placeholder', [
        'title' => 'Master Mata Kuliah & Dosen Pengampu',
        'activeKey' => 'admin_matkul',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/zidan-admin',
    ]))->name('matkul');

    Route::get('/kategori', fn () => view('placeholder', [
        'title' => 'Master Kategori Barang',
        'activeKey' => 'admin_kategori',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/zidan-admin',
    ]))->name('kategori');
});