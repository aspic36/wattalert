<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Services\AlertEngine;
use App\Services\AlertSettingsResolver;
use App\Services\MeterSyncService;
use App\Services\RechargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AlertEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_an_alert_is_sent_once_per_threshold_and_rearmed_on_recharge(): void
    {
        $meter = $this->meterWithHistory(70, 17.5);
        $syncService = app(MeterSyncService::class);

        $result = $syncService->sync($meter);

        $this->assertSame(AlertLevel::Warning, $result->forecast->level);
        $this->assertNotNull($result->notification);
        $this->assertSame(AlertLevel::Warning, $result->notification->threshold);
        $this->assertSame(0, $result->notification->cycle_id);
        $this->assertSame('alert', $result->notification->kind);
        Queue::assertPushed(SendAlertNotification::class, 1);

        $syncService->sync($meter);
        $syncService->sync($meter);

        $this->assertSame(1, AlertNotification::query()->where('meter_id', $meter->id)->count());
        Queue::assertPushed(SendAlertNotification::class, 1);

        $recharge = app(RechargeService::class)->record($meter, 70);
        $meter->readings()->latest('reading_at')->first()->update(['credit_kwh' => 21.9]);

        $newResult = $syncService->sync($meter);

        $this->assertSame($recharge->id, $newResult->notification->cycle_id);
        $this->assertSame(2, AlertNotification::query()->where('meter_id', $meter->id)->count());
        Queue::assertPushed(SendAlertNotification::class, 2);
    }

    public function test_a_daily_reminder_is_sent_once_per_day_when_urgent(): void
    {
        $meter = $this->meterWithHistory(70, 5.6);
        $syncService = app(MeterSyncService::class);
        $alertEngine = app(AlertEngine::class);

        $result = $syncService->sync($meter);

        $this->assertSame(AlertLevel::Urgent, $result->forecast->level);

        $reminder = $alertEngine->sendDailyReminder($meter, $result->forecast, 0);

        $this->assertNotNull($reminder);
        $this->assertSame('reminder', $reminder->kind);
        $this->assertNull($alertEngine->sendDailyReminder($meter, $result->forecast, 0));
        $this->assertSame(2, AlertNotification::query()->where('meter_id', $meter->id)->count());
        Queue::assertPushed(SendAlertNotification::class, 2);
    }

    public function test_comfortable_credit_does_not_create_a_notification(): void
    {
        $meter = $this->meterWithHistory(70, 60);

        $result = app(MeterSyncService::class)->sync($meter);

        $this->assertSame(AlertLevel::Comfortable, $result->forecast->level);
        $this->assertNull($result->notification);
        $this->assertDatabaseCount('notifications', 0);
        Queue::assertNotPushed(SendAlertNotification::class);
    }

    private function meterWithHistory(float $reference, float $lastCredit): Meter
    {
        $meter = Meter::factory()->withSettings()->create([
            'reference_credit_kwh' => $reference,
            'alert_state' => AlertLevel::Comfortable,
        ]);

        for ($i = 7; $i >= 1; $i--) {
            $meter->readings()->create([
                'reading_at' => now()->subDays($i),
                'credit_kwh' => $reference,
                'consumption_kwh' => 5.4,
            ]);
        }

        $meter->readings()->create([
            'reading_at' => now()->subMinutes(15),
            'credit_kwh' => $lastCredit,
            'consumption_kwh' => 5.4,
        ]);

        app(AlertSettingsResolver::class)->forMeter($meter);

        return $meter;
    }
}
