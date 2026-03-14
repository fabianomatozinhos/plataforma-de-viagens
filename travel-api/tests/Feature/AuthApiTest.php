<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    private const DEFAULT_EMAIL = 'fabiano@example.com';

    public function test_user_can_register_and_receive_jwt_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Fabiano',
            'email' => self::DEFAULT_EMAIL,
            'password' => 'secret123',
        ]);

        $response
            ->assertCreated()
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email', 'is_admin'],
            ]);
    }

    public function test_register_validates_required_fields(): void
    {
        $response = $this->postJson('/api/auth/register', []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Fabiano',
            'email' => self::DEFAULT_EMAIL,
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => self::DEFAULT_EMAIL,
            'password' => 'secret123',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email', 'is_admin'],
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => self::DEFAULT_EMAIL,
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => self::DEFAULT_EMAIL,
            'password' => 'senha-invalida',
        ]);

        $response
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Credenciais invalidas.',
            ]);
    }

    public function test_authenticated_user_can_fetch_own_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->getJson('/api/auth/me');

        $response
            ->assertOk()
            ->assertJsonFragment([
                'id' => $user->id,
                'email' => $user->email,
            ]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->withToken(JWTAuth::fromUser($user))
            ->postJson('/api/auth/logout');

        $response
            ->assertOk()
            ->assertJson([
                'message' => 'Logout realizado com sucesso.',
            ]);
    }

    public function test_admin_can_promote_user_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(['is_admin' => false]);

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->patchJson('/api/auth/users/'.$target->id.'/promote-admin');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'is_admin'],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'is_admin' => true,
        ]);
    }

    public function test_non_admin_cannot_promote_user_to_admin(): void
    {
        $actor = User::factory()->create(['is_admin' => false]);
        $target = User::factory()->create(['is_admin' => false]);

        $response = $this->withToken(JWTAuth::fromUser($actor))
            ->patchJson('/api/auth/users/'.$target->id.'/promote-admin');

        $response->assertForbidden();
    }

    public function test_admin_gets_not_found_when_promoting_unknown_user(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->patchJson('/api/auth/users/00000000-0000-0000-0000-000000000000/promote-admin');

        $response
            ->assertNotFound()
            ->assertJson([
                'message' => 'Usuario nao encontrado.',
            ]);
    }

    public function test_promoting_existing_admin_returns_success(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin()->create();

        $response = $this->withToken(JWTAuth::fromUser($admin))
            ->patchJson('/api/auth/users/'.$target->id.'/promote-admin');

        $response
            ->assertOk()
            ->assertJsonPath('user.is_admin', true);
    }
}
