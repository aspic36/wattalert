<?php

namespace Tests\Feature;

use App\Enums\FcmStatus;
use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationRetryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_admin_can_retry_a_failed_notification(): void
    {
        $admin = User::factory()->admin()->create();
        $adminToken = $admin->createToken('admin')->plainTextToken;
        $notification = AlertNotification::factory()->create(['fcm_status' => FcmStatus::Failed]);

        $this->withToken($adminToken)
            ->postJson("/api/admin/notifications/{$notification->id}/retry")
            ->assertOk()
            ->assertJsonPath('fcm_status', 'pending');

        Queue::assertPushed(SendAlertNotification::class, 1);

        $this->withToken($adminToken)
            ->postJson("/api/admin/notifications/{$notification->id}/retry")
            ->assertUnprocessable();

        Queue::assertPushed(SendAlertNotification::class, 1);
    }

    public function test_scheduled_command_retries_failed_notifications(): void
    {
        AlertNotification::factory()->create([
            'fcm_status' => FcmStatus::Failed,
            'created_at' => now()->subHour(),
        ]);
        AlertNotification::factory()->create([
            'fcm_status' => FcmStatus::Sent,
            'created_at' => now()->subHour(),
        ]);

        $this->artisan('wattalert:retry-notifications')->assertSuccessful();

        Queue::assertPushed(SendAlertNotification::class, 1);
    }
}
