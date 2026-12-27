<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Dipisah per Modul agar 3 Anggota Tim Tidak Merge Conflict
|--------------------------------------------------------------------------
| - routes/admin.php     -> Orang 1 (Fitur Login/Logout + Role Administrator)
| - routes/dosen.php     -> Orang 2 (Role Dosen Biasa + Kalab + Kajur)
| - routes/plp.php       -> Orang 3 (Role PLP)
| - routes/teknisi.php   -> Role Teknisi Lab (Rayhan)
| - routes/mahasiswa.php -> Role Mahasiswa (Irfan)
*/

Route::get('/', fn () => redirect()->route('login'));

require __DIR__ . '/admin.php';
require __DIR__ . '/dosen.php';
require __DIR__ . '/plp.php';
require __DIR__ . '/teknisi.php';
require __DIR__ . '/mahasiswa.php';