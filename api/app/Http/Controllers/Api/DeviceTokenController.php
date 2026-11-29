<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceTokenRequest;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()
            ->deviceTokens()
            ->latest('last_seen_at')
            ->get(['id', 'platform', 'last_seen_at', 'fcm_token']);

        return response()->json([
            'data' => $tokens->map(fn (DeviceToken $token) => [
                'id' => $token->id,
                'platform' => $token->platform,
                'last_seen_at' => $token->last_seen_at?->toIso8601String(),
                'token_preview' => substr($token->fcm_token, 0, 8).'…',
            ]),
        ]);
    }

    public function destroyAll(Request $request): JsonResponse
    {
        $request->user()->deviceTokens()->delete();

        return response()->json([
            'message' => 'Tous les appareils ont été déconnectés.',
        ]);
    }

    public function store(StoreDeviceTokenRequest $request): JsonResponse
    {
        $token = DeviceToken::query()->updateOrCreate(
            ['fcm_token' => (string) $request->input('fcm_token')],
            [
                'user_id' => $request->user()->id,
                'platform' => (string) ($request->input('platform') ?? 'android'),
                'last_seen_at' => now(),
            ],
        );

        return response()->json([
            'id' => $token->id,
            'platform' => $token->platform,
        ], $token->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, DeviceToken $deviceToken): JsonResponse
    {
        abort_unless($deviceToken->user_id === $request->user()->id, 404);

        $deviceToken->delete();

        return response()->json(null, 204);
    }
}
