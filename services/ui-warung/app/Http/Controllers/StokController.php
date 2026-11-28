<?php

namespace App\Http\Controllers;

use App\Services\WarungApi;
use Illuminate\View\View;

/** Stok gudang untuk pemilik: GET layanan-stok-gudang /api/v1/stok. */
class StokController extends Controller
{
    public function __construct(private WarungApi $api) {}

    public function index(): View
    {
        return view('stok.index', ['stok' => $this->api->get('gudang', '/api/v1/stok')->json('data', [])]);
    }
}
