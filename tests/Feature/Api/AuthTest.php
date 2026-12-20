<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_a_user_with_categories_and_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mo',
            'email' => 'mo@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'timezone' => 'Africa/Cairo',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'mo@example.test')
            ->assertJsonPath('user.timezone', 'Africa/Cairo')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseCount('categories', 4);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_register_rejects_an_invalid_timezone(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Mo',
            'email' => 'mo@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'timezone' => 'Mars/Olympus',
        ])->assertStatus(422)->assertJsonValidationErrors('timezone');
    }

    public function test_login_returns_a_token_and_me_requires_one(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->getJson('/api/v1/me')->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);
    }

    public function test_login_fails_with_the_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_a_suspended_user_cannot_use_the_api(): void
    {
        $user = User::factory()->create(['password' => 'secret123', 'status' => 'suspended']);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertForbidden();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
