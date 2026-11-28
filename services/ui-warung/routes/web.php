<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\StokController;
use App\Support\Pengguna;
use Illuminate\Support\Facades\Route;

// --- Login & logout (Keycloak, Authorization Code + PKCE) --------------------
Route::get('/login', [AuthController::class, 'halamanLogin'])->name('login');
Route::post('/login', [AuthController::class, 'mulai'])->name('login.mulai');
Route::get('/auth/callback', [AuthController::class, 'callback'])->name('login.callback');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- Halaman aplikasi: wajib login ------------------------------------------
// Halaman TIDAK memeriksa peran sendiri: menu disembunyikan sesuai peran,
// tetapi bila halaman dibuka langsung lewat URL, API layanan yang menolak (403).
Route::middleware('masuk')->group(function () {
    Route::get('/', fn () => redirect(Pengguna::beranda()))->name('beranda');

    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::post('/pos', [PosController::class, 'simpan'])->name('pos.simpan');

    Route::get('/buku', [BukuController::class, 'index'])->name('buku.index');
    Route::get('/buku/{kode}', [BukuController::class, 'show'])->name('buku.show');

    Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
    Route::post('/produk', [ProdukController::class, 'simpan'])->name('produk.simpan');

    Route::get('/stok-gudang', [StokController::class, 'index'])->name('stok.index');

    Route::get('/akun', AkunController::class)->name('akun');
});
