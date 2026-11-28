<?php

use App\Http\Controllers\Api\BukuTransaksiController;
use Illuminate\Support\Facades\Route;

// Checkpoint 2: buku transaksi dibaca pemilik lewat ui-warung, dengan access token scope buku:baca.
Route::prefix('v1')->middleware(['jwt:buku:baca', 'throttle:per-pengguna'])->group(function () {
    Route::get('/transaksi', [BukuTransaksiController::class, 'index']);
    Route::get('/transaksi/{kode}', [BukuTransaksiController::class, 'show']);
});
