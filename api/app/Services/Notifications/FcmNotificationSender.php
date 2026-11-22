<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationSender;
use App\Models\AlertNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmNotificationSender implements NotificationSender
{
    public function send(AlertNotification $notification): bool
    {
        $projectId = (string) config('services.fcm.project_id');
        $serviceAccountPath = (string) config('services.fcm.service_account');

        if ($projectId === '' || $serviceAccountPath === '' || ! is_file($serviceAccountPath)) {
            Log::warning('FCM non configuré : notification non envoyée.', [
                'notification_id' => $notification->id,
            ]);

            return false;
        }

        $deviceTokens = $notification->user->deviceTokens()->pluck('fcm_token');

        if ($deviceTokens->isEmpty()) {
            Log::info('FCM : aucun appareil enregistré pour cet utilisateur.', [
                'user_id' => $notification->user_id,
            ]);

            return true;
        }

        $account = json_decode((string) file_get_contents($serviceAccountPath), true, flags: JSON_THROW_ON_ERROR);
        $accessToken = $this->accessToken($account);
        $sent = false;

        foreach ($deviceTokens as $deviceToken) {
            $response = Http::withToken($accessToken)->post(
                "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send",
                [
                    'message' => [
                        'token' => $deviceToken,
                        'notification' => [
                            'title' => $notification->title,
                            'body' => $notification->body,
                        ],
                        'data' => [
                            'notification_id' => (string) $notification->id,
                            'meter_id' => (string) $notification->meter_id,
                            'threshold' => $notification->threshold->value,
                            'kind' => $notification->kind,
                        ],
                    ],
                ],
            );

            if ($response->successful()) {
                $sent = true;

                continue;
            }

            Log::warning('FCM : échec de l’envoi.', [
                'notification_id' => $notification->id,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);
        }

        return $sent;
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function accessToken(array $account): string
    {
        return Cache::remember('fcm_access_token', now()->addMinutes(50), function () use ($account) {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $this->jwt($account),
            ]);

            $response->throw();

            return (string) $response->json('access_token');
        });
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function jwt(array $account): string
    {
        $now = time();

        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        $payload = $this->base64UrlEncode((string) json_encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $unsigned = "{$header}.{$payload}";
        openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256);

        return "{$unsigned}.".$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
