<?php

namespace App\Http\Controllers;

use App\Services\WarungApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * POS untuk kasir: pilih barang, lihat total, simpan transaksi.
 * Katalog dibaca dari GET kasir-warung /api/v1/produk; transaksi disimpan lewat
 * POST /api/v1/penjualan. Dari sana event TransaksiTercatat → RabbitMQ → buku transaksi.
 */
class PosController extends Controller
{
    public function __construct(private WarungApi $api) {}

    public function index(): View
    {
        $produk = $this->api->get('kasir', '/api/v1/produk')->json('data', []);

        return view('pos.index', ['produk' => $produk]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        // Pemeriksaan ringan di UI agar pesan cepat; aturan sebenarnya tetap di API.
        $in = $request->validate([
            'metode_bayar' => ['required', 'in:tunai,utang'],
            'pelanggan' => ['nullable', 'required_if:metode_bayar,utang', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Keranjang masih kosong. Pilih barang terlebih dahulu.',
            'pelanggan.required_if' => 'Nama pelanggan wajib diisi untuk transaksi utang (kasbon).',
        ]);

        $respons = $this->api->post('kasir', '/api/v1/penjualan', [
            'metode_bayar' => $in['metode_bayar'],
            'pelanggan' => $in['pelanggan'] ?? null,
            'items' => array_values(array_map(fn ($i) => ['sku' => $i['sku'], 'jumlah' => (int) $i['jumlah']], $in['items'])),
        ]);

        if ($respons->status() === 201) {
            return redirect()->route('pos')->with('struk', $respons->json());
        }

        // 409 stok rak kurang, 422 validasi, dst: tampilkan Problem Details dari API apa adanya.
        return redirect()->route('pos')->withInput()->with('masalah', $respons->json());
    }
}
