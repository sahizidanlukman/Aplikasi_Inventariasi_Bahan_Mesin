<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Auth & Administrator — Branch: fitur/auth-admin (Orang 1)
|--------------------------------------------------------------------------
| Ganti closure placeholder di bawah dengan AuthController & AdminController.
*/

Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/logout', fn () => redirect()->route('login'))->name('logout');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', fn () => view('placeholder', [
        'title' => 'Dashboard Administrator',
        'activeKey' => 'admin_dashboard',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/auth-admin',
    ]))->name('dashboard');

    Route::get('/users', fn () => view('placeholder', [
        'title' => 'Kelola Pengguna & Mutasi Jabatan',
        'activeKey' => 'admin_users',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/auth-admin',
    ]))->name('users');

    Route::get('/matkul', fn () => view('placeholder', [
        'title' => 'Master Mata Kuliah & Dosen Pengampu',
        'activeKey' => 'admin_matkul',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/auth-admin',
    ]))->name('matkul');

    Route::get('/kategori', fn () => view('placeholder', [
        'title' => 'Master Kategori Barang',
        'activeKey' => 'admin_kategori',
        'roleKey' => 'admin',
        'owner' => 'Orang 1 — fitur/auth-admin',
    ]))->name('kategori');
});
