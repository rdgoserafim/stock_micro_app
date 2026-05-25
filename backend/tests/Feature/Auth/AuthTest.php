<?php

namespace Tests\Feature\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Login
    // -------------------------------------------------------------------------

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha123')]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'senha123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'access_token',
                'user' => ['name', 'email'],
            ]);
    }

    public function test_login_returns_user_data(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha123')]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'senha123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('user.name', $user->name);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'senha-errada',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->postJson('/api/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_requires_valid_email_format(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'nao-e-um-email',
            'password' => 'qualquer',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_sets_refresh_token_cookie(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha123')]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'senha123',
        ]);

        $response->assertOk()
            ->assertCookie('refresh_token');
    }

    public function test_login_creates_refresh_token_in_database(): void
    {
        $user = User::factory()->create(['password' => bcrypt('senha123')]);

        $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'senha123',
        ]);

        $this->assertDatabaseCount('refresh_tokens', 1);
        $this->assertDatabaseHas('refresh_tokens', ['user_id' => $user->id]);
    }

    // -------------------------------------------------------------------------
    // Refresh
    // -------------------------------------------------------------------------

    public function test_user_can_refresh_access_token(): void
    {
        $user  = User::factory()->create();
        $plain = Str::random(64);

        RefreshToken::create([
            'user_id'    => $user->id,
            'token'      => hash('sha256', $plain),
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->withCredentials()
            ->withUnencryptedCookies(['refresh_token' => $plain])
            ->postJson('/api/auth/refresh');

        $response->assertOk()
            ->assertJsonStructure(['access_token']);
    }

    public function test_refresh_fails_without_cookie(): void
    {
        $response = $this->postJson('/api/auth/refresh');

        $response->assertStatus(401)
            ->assertJsonFragment(['message' => 'Refresh token ausente.']);
    }

    public function test_refresh_fails_with_invalid_token(): void
    {
        $response = $this->withCredentials()
            ->withUnencryptedCookies(['refresh_token' => 'token-invalido'])
            ->postJson('/api/auth/refresh');

        $response->assertStatus(401)
            ->assertJsonFragment(['message' => 'Refresh token invalido ou expirado.']);
    }

    public function test_refresh_fails_with_expired_token(): void
    {
        $user  = User::factory()->create();
        $plain = Str::random(64);

        RefreshToken::create([
            'user_id'    => $user->id,
            'token'      => hash('sha256', $plain),
            'expires_at' => now()->subDay(), // expirado
        ]);

        $response = $this->withCredentials()
            ->withUnencryptedCookies(['refresh_token' => $plain])
            ->postJson('/api/auth/refresh');

        $response->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Logout
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('access-token')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/auth/logout');

        $response->assertOk()
            ->assertJson(['message' => 'Sessao encerrada com sucesso.']);
    }

    public function test_logout_revokes_access_token(): void
    {
        $user        = User::factory()->create();
        $tokenResult = $user->createToken('access-token');

        $this->withToken($tokenResult->plainTextToken)
            ->postJson('/api/auth/logout');

        // O token deve ser removido do banco
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenResult->accessToken->id,
        ]);
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->postJson('/api/auth/logout');

        $response->assertStatus(401);
    }
}
