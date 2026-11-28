<?php

namespace App\Http\Controllers;

use App\Services\WarungApi;
use Illuminate\View\View;

/** "Akun saya": identitas menurut API (GET kasir-warung /api/v1/saya), berguna saat demo. */
class AkunController extends Controller
{
    public function __invoke(WarungApi $api): View
    {
        return view('akun', ['saya' => $api->get('kasir', '/api/v1/saya')->json('data', [])]);
    }
}
