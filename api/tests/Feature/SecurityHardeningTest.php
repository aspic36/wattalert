<?php

namespace Tests\Feature;

use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_added(): void
    {
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_failed_login_is_recorded(): void
    {
        User::factory()->create([
            'phone' => '+2290197000000',
            'email' => 'awa@exemple.bj',
        ]);

        $this->postJson('/api/login', [
            'login' => 'awa@exemple.bj',
            'password' => 'mauvais-mot-de-passe',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('security_events', ['type' => 'login_failed']);
        $this->assertSame('login_failed', SecurityEvent::first()->type);
    }

    public function test_admin_access_denial_is_recorded(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/stats')->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'type' => 'admin_access_denied',
            'user_id' => $user->id,
        ]);
    }

    public function test_environment_check_passes(): void
    {
        $this->artisan('wattalert:check-env')->assertSuccessful();
    }
}
