<?php

use App\Http\Controllers\Api\PesananController;
use App\Http\Controllers\Api\ProdukController;
use App\Http\Controllers\Api\ProfilSayaController;
use Illuminate\Support\Facades\Route;

// Semua endpoint memakai versi: /api/v1/...
// Checkpoint 2: setiap route wajib membawa access token Keycloak (realm warung)
// dengan scope yang sesuai, lalu dibatasi jumlah permintaannya per pengguna.
// Peta peran → scope ada di keycloak/realm-warung.json (scopeMappings).
Route::prefix('v1')->middleware('throttle:per-pengguna')->group(function () {
    // Siapa saya menurut token ini? Cukup token yang sah.
    Route::get('/saya', ProfilSayaController::class)->middleware('jwt');

    // Katalog: dibaca kasir & pemilik, dikelola pemilik.
    Route::get('/produk', [ProdukController::class, 'index'])->middleware('jwt:produk:baca');
    Route::post('/produk', [ProdukController::class, 'store'])->middleware('jwt:produk:kelola');

    // Riwayat pesanan di sisi kasir: hanya pemilik.
    Route::get('/pesanan', [PesananController::class, 'index'])->middleware('jwt:buku:baca');

    // Titik Integrasi 1: WhatsApp -> POS (REST / RPC), dipanggil service account whatsapp-gateway.
    Route::post('/pesanan-whatsapp', [PesananController::class, 'whatsapp'])->middleware('jwt:pesanan:whatsapp');

    // Titik Integrasi 2: POS -> Inventory (asynchronous messaging), dipanggil kasir lewat ui-warung.
    Route::post('/penjualan', [PesananController::class, 'kasir'])->middleware('jwt:penjualan:tulis');
});
