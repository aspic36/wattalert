<?php

namespace Tests\Feature;

use App\Contracts\NotificationSender;
use App\Models\AlertNotification;
use App\Models\DeviceToken;
use App\Services\Notifications\FcmNotificationSender;
use App\Services\Notifications\LogNotificationSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmNotificationSenderTest extends TestCase
{
    use RefreshDatabase;

    private string $serviceAccountPath;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($key, $privateKey);

        $this->serviceAccountPath = tempnam(sys_get_temp_dir(), 'wattalert-fcm-').'.json';
        file_put_contents($this->serviceAccountPath, json_encode([
            'client_email' => 'firebase-adminsdk@wattalert-pfe.iam.gserviceaccount.com',
            'private_key' => $privateKey,
        ]));

        config([
            'services.fcm.project_id' => 'wattalert-pfe',
            'services.fcm.service_account' => $this->serviceAccountPath,
        ]);
        Cache::forget('fcm_access_token');
    }

    protected function tearDown(): void
    {
        @unlink($this->serviceAccountPath);
        parent::tearDown();
    }

    public function test_configured_sender_posts_to_fcm_v1_with_each_device_token(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-token']),
            'https://fcm.googleapis.com/*' => Http::response(['name' => 'messages/1']),
        ]);

        $notification = AlertNotification::factory()->create();
        $deviceToken = DeviceToken::factory()->create(['user_id' => $notification->user_id]);

        $this->assertInstanceOf(FcmNotificationSender::class, app(NotificationSender::class));
        $this->assertTrue(app(FcmNotificationSender::class)->send($notification));

        Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
            && substr_count((string) $request['assertion'], '.') === 2);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1/projects/wattalert-pfe/messages:send')
            && $request['message']['token'] === $deviceToken->fcm_token
            && $request['message']['notification']['body'] === $notification->body
            && $request->hasHeader('Authorization', 'Bearer access-token'));
    }

    public function test_it_returns_false_when_fcm_is_not_configured(): void
    {
        config(['services.fcm.service_account' => null]);

        $this->assertInstanceOf(LogNotificationSender::class, app(NotificationSender::class));
        $this->assertFalse(app(FcmNotificationSender::class)->send(AlertNotification::factory()->create()));
    }

    public function test_it_returns_true_without_devices_but_does_not_call_fcm(): void
    {
        Http::fake();

        $notification = AlertNotification::factory()->create();

        $this->assertTrue(app(FcmNotificationSender::class)->send($notification));
        Http::assertNothingSent();
    }
}
