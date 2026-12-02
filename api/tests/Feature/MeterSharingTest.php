<?php

namespace Tests\Feature;

use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_shared_user_can_view_but_not_edit(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $meter = Meter::factory()->withSettings()->create(['user_id' => $owner->id]);
        $meter->sharedUsers()->attach($viewer->id, ['role' => 'viewer']);

        $token = $viewer->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/meters')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson("/api/meters/{$meter->id}")->assertOk();
        $this->withToken($token)->putJson("/api/meters/{$meter->id}", ['label' => 'Modifié'])->assertForbidden();
    }

    public function test_an_editor_can_update_and_sync(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $meter = Meter::factory()->withSettings()->create(['user_id' => $owner->id]);
        $meter->sharedUsers()->attach($editor->id, ['role' => 'editor']);
        $token = $editor->createToken('mobile')->plainTextToken;

        $this->withToken($token)->putJson("/api/meters/{$meter->id}", ['label' => 'Modifié'])
            ->assertOk()
            ->assertJsonPath('data.label', 'Modifié');
    }

    public function test_owner_can_share_and_unshare(): void
    {
        $owner = User::factory()->create(['phone' => '+2290197000001']);
        $other = User::factory()->create(['phone' => '+2290197000000']);
        $meter = Meter::factory()->create(['user_id' => $owner->id]);
        $token = $owner->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson("/api/meters/{$meter->id}/shares", [
            'phone' => $other->phone,
            'role' => 'editor',
        ])->assertCreated();

        $this->withToken($token)->getJson("/api/meters/{$meter->id}/shares")
            ->assertOk()
            ->assertJsonPath('data.0.role', 'editor');

        $this->withToken($token)->deleteJson("/api/meters/{$meter->id}/shares/{$other->id}")
            ->assertNoContent();

        $this->assertDatabaseCount('meter_user', 0);
    }

    public function test_meter_notifications_are_available(): void
    {
        $owner = User::factory()->create();
        $meter = Meter::factory()->create(['user_id' => $owner->id]);
        AlertNotification::factory()->create([
            'user_id' => $owner->id,
            'meter_id' => $meter->id,
        ]);
        $token = $owner->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson("/api/meters/{$meter->id}/notifications")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
