<?php

namespace App\Http\Controllers;

use App\Services\WarungApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kelola barang untuk pemilik: GET & POST kasir-warung /api/v1/produk. */
class ProdukController extends Controller
{
    public function __construct(private WarungApi $api) {}

    public function index(): View
    {
        return view('produk.index', ['produk' => $this->api->get('kasir', '/api/v1/produk')->json('data', [])]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $respons = $this->api->post('kasir', '/api/v1/produk', [
            'sku' => strtoupper(trim((string) $request->input('sku'))),
            'nama' => $request->input('nama'),
            'harga' => (int) $request->input('harga'),
            'stok' => (int) $request->input('stok'),
        ]);

        if ($respons->status() === 201) {
            return redirect()->route('produk.index')->with('sukses', "Barang {$respons->json('data.nama')} ({$respons->json('data.sku')}) ditambahkan.");
        }

        return redirect()->route('produk.index')->withInput()->with('masalah', $respons->json());
    }
}
