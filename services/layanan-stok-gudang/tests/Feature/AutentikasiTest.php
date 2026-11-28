<?php

namespace Tests\Feature;

use App\Models\Stok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TokenUji;
use Tests\TestCase;

/**
 * Checkpoint 2 — layanan stok gudang sebagai resource server.
 */
class AutentikasiTest extends TestCase
{
    use RefreshDatabase, TokenUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->palsukanJwks();
        Stok::create(['sku' => 'BRG-001', 'nama' => 'Beras Ramas 5 kg', 'jumlah' => 50, 'stok_minimum' => 10]);
    }

    private function tokenLayananKasir(): string
    {
        // Token service account kasir-warung (client credentials): tanpa preferred_username.
        return $this->token(['azp' => 'kasir-warung', 'aud' => 'layanan-stok-gudang', 'scope' => 'stok:validasi',
            'sub' => 'id-sa-kasir', 'preferred_username' => null]);
    }

    public function test_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/v1/stok')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('WWW-Authenticate', 'Bearer realm="layanan-stok-gudang"');
    }

    public function test_sku_tidak_ada_tanpa_token_tetap_401(): void
    {
        $this->getJson('/api/v1/stok/XXX-999')->assertStatus(401);
    }

    public function test_token_kunci_lain_ditolak_401(): void
    {
        $this->withToken($this->token([], kunciPenyerang: true))->getJson('/api/v1/stok')->assertStatus(401);
    }

    public function test_pemilik_boleh_melihat_stok_gudang(): void
    {
        $this->withToken($this->tokenPemilik())->getJson('/api/v1/stok')->assertOk()->assertJsonPath('data.0.sku', 'BRG-001');
    }

    public function test_sku_tidak_ada_dijawab_404_problem_details(): void
    {
        $this->withToken($this->tokenPemilik())->getJson('/api/v1/stok/XXX-999')
            ->assertStatus(404)
            ->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_kasir_tidak_boleh_melihat_stok_gudang(): void
    {
        $this->withToken($this->tokenKasir())->getJson('/api/v1/stok')
            ->assertStatus(403)
            ->assertHeader('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="stok:baca"');
    }

    public function test_validasi_stok_hanya_untuk_service_account_kasir_warung(): void
    {
        $isi = ['items' => [['sku' => 'BRG-001', 'jumlah' => 2]]];

        $this->withToken($this->tokenPemilik())->postJson('/api/v1/validasi-stok', $isi)->assertStatus(403);
        $this->withToken($this->tokenLayananKasir())->postJson('/api/v1/validasi-stok', $isi)
            ->assertOk()->assertJsonPath('ok', true);
    }
}
