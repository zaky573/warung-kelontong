<?php

use App\Http\Controllers\Api\StokController;
use Illuminate\Support\Facades\Route;

// Checkpoint 2: semua route membawa access token Keycloak (realm warung) dengan scope yang sesuai.
Route::prefix('v1')->middleware('throttle:per-pengguna')->group(function () {
    // Daftar stok gudang: dibaca pemilik lewat ui-warung.
    Route::get('/stok', [StokController::class, 'index'])->middleware('jwt:stok:baca');
    Route::get('/stok/{sku}', [StokController::class, 'show'])->middleware('jwt:stok:baca');

    // TITIK INTEGRASI 1 — dipanggil SINKRON oleh kasir-warung dengan token service account-nya.
    Route::post('/validasi-stok', [StokController::class, 'validasi'])->middleware('jwt:stok:validasi');
});
