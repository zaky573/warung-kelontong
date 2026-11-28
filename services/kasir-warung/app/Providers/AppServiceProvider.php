<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Checkpoint 2: batas dihitung per PENGGUNA (sub) bila token milik orang yang login,
        // per klien (azp) bila token milik service account, dan per IP sebagai cadangan.
        // Dengan begitu dua kasir yang memakai ui-warung tidak saling menghabiskan jatah.
        RateLimiter::for('per-pengguna', function (Request $request) {
            $sub = $request->attributes->get('pengguna')['sub'] ?? null;
            $klien = $request->attributes->get('klien');

            $kunci = match (true) {
                $sub !== null => "pengguna:{$sub}",
                $klien !== null => "klien:{$klien}",
                default => 'ip:'.$request->ip(),
            };

            return Limit::perMinute(config('oidc.batas_per_menit'))->by($kunci);
        });
    }
}
