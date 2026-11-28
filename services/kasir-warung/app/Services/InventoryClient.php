<?php

namespace App\Services;

use App\Exceptions\StokTidakTerjangkau;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Jembatan REST dari Aplikasi POS ke Inventory Core Service.
 * Pemanggilannya SINKRON (request-reply): jawaban dibutuhkan sebelum pesanan dikonfirmasi.
 *
 * Checkpoint 2: layanan stok gudang kini meminta access token. kasir-warung memintanya
 * sendiri ke Keycloak dengan grant client credentials (klien kasir-warung, scope
 * stok:validasi) dan menyimpannya di cache sampai menjelang kedaluwarsa.
 */
class InventoryClient
{
    /**
     * @param  array<int, array{sku: string, jumlah: int}>  $items
     * @return array{ok: bool, alasan: string, detail: array<int, array<string, mixed>>}
     *
     * @throws StokTidakTerjangkau bila layanan stok tidak terjangkau
     */
    public function validasi(array $items): array
    {
        $permintaan = Http::timeout(config('inventory.timeout'))->acceptJson()->asJson();

        $token = $this->tokenLayanan();
        if ($token !== null) {
            $permintaan = $permintaan->withToken($token);
        }

        try {
            $respons = $permintaan->post(config('inventory.base_url').'/api/v1/validasi-stok', ['items' => $items]);
        } catch (ConnectionException $e) {
            throw new StokTidakTerjangkau(
                'Layanan stok tidak terjangkau (Inventory Service offline). Pesanan ditahan, coba lagi beberapa detik lagi.'
            );
        }

        if ($respons->status() === 401) {
            // Token mungkin dirotasi/kedaluwarsa lebih awal: buang cache agar putaran berikutnya meminta ulang.
            Cache::forget('oidc.token-layanan');
        }

        if ($respons->failed()) {
            throw new StokTidakTerjangkau(
                'Layanan stok memberi balasan gagal (HTTP '.$respons->status().').'
            );
        }

        return $respons->json();
    }

    /**
     * Access token milik layanan kasir-warung sendiri (client credentials).
     * Null bila client_secret tidak diisi (lingkungan test).
     *
     * @throws StokTidakTerjangkau bila Keycloak tidak bisa dihubungi
     */
    private function tokenLayanan(): ?string
    {
        if (blank(config('oidc.client_secret'))) {
            Log::warning('OIDC_CLIENT_SECRET kosong: validasi stok dikirim tanpa access token.');

            return null;
        }

        if ($token = Cache::get('oidc.token-layanan')) {
            return $token;
        }

        try {
            $jawaban = Http::timeout(5)->asForm()->post(config('oidc.token_url'), [
                'grant_type' => 'client_credentials',
                'client_id' => config('oidc.client_id'),
                'client_secret' => config('oidc.client_secret'),
            ])->throw()->json();
        } catch (Throwable $e) {
            throw new StokTidakTerjangkau('Gagal meminta access token layanan ke Keycloak: '.$e->getMessage());
        }

        $token = $jawaban['access_token'];
        // Simpan sedikit lebih pendek dari umurnya agar tidak terpakai saat hampir kedaluwarsa.
        Cache::put('oidc.token-layanan', $token, max(((int) ($jawaban['expires_in'] ?? 60)) - 30, 10));

        return $token;
    }
}
