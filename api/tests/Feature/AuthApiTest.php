<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Awa Kpossou',
            'phone' => '+229 01 97 00 00 00',
            'email' => 'awa@exemple.bj',
            'password' => 'WattAlert!2026',
            'password_confirmation' => 'WattAlert!2026',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.phone', '+2290197000000')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone', 'email', 'role', 'status']]);

        $this->assertDatabaseHas('users', ['phone' => '+2290197000000', 'role' => 'user']);
        $this->assertCount(1, User::findOrFail($response->json('user.id'))->tokens);
    }

    public function test_registration_rejects_an_invalid_phone(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test',
            'phone' => 'abc',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('phone');
    }

    public function test_a_user_can_login_with_phone_or_email(): void
    {
        $user = User::factory()->create([
            'phone' => '+2290197000000',
            'email' => 'awa@exemple.bj',
        ]);

        $this->postJson('/api/login', [
            'login' => 'awa@exemple.bj',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->postJson('/api/login', [
            'login' => '+2290197000000',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->assertCount(2, $user->fresh()->tokens);
    }

    public function test_login_rejects_bad_credentials_and_suspended_users(): void
    {
        User::factory()->create([
            'phone' => '+2290197000000',
            'email' => 'awa@exemple.bj',
        ]);

        $this->postJson('/api/login', [
            'login' => 'awa@exemple.bj',
            'password' => 'mauvais',
        ])->assertUnprocessable()->assertJsonValidationErrors('login');

        User::factory()->suspended()->create([
            'phone' => '+2290196000000',
            'email' => 'suspendu@exemple.bj',
        ]);

        $this->postJson('/api/login', [
            'login' => 'suspendu@exemple.bj',
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_profile_routes_require_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_a_user_can_read_update_and_delete_their_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withToken($token)->putJson('/api/me', [
            'name' => 'Nouveau nom',
        ])->assertOk()->assertJsonPath('data.name', 'Nouveau nom');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        auth()->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_admin_role_is_preserved(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue($admin->isAdmin());
    }
}
