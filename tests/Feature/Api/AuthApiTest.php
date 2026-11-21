<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_mengembalikan_token_bearer(): void
    {
        $user = User::factory()->penyewa()->create(['email' => 'budi@contoh.test']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@contoh.test',
            'password' => 'password',
            'nama_perangkat' => 'Android Budi',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipe_token', 'Bearer')
            ->assertJsonPath('data.pengguna.peran', 'penyewa')
            ->assertJsonStructure(['success', 'message', 'data' => ['token', 'kedaluwarsa_pada', 'pengguna' => ['id', 'nama', 'email']]]);

        $this->assertSame(1, $user->tokens()->count());
        $this->assertSame('Android Budi', $user->tokens()->first()->name);
    }

    public function test_login_gagal_dengan_format_error_konsisten(): void
    {
        User::factory()->create(['email' => 'budi@contoh.test']);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertExactJson([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
                'errors' => ['email' => ['Email atau kata sandi salah.']],
            ]);
    }

    public function test_login_dibatasi_lima_kali_per_menit(): void
    {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/v1/auth/login', ['email' => 'x@contoh.test', 'password' => 'salah']);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'x@contoh.test', 'password' => 'salah'])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_endpoint_terlindungi_tanpa_token_mengembalikan_401_json(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Token tidak ada atau sudah kedaluwarsa. Silakan masuk kembali.');
    }

    public function test_me_dan_logout_mencabut_token(): void
    {
        $user = User::factory()->penyewa()->create();
        $token = $user->createToken('tes')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_alamat_yang_tidak_ada_mengembalikan_404_json(): void
    {
        $this->getJson('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }
}
