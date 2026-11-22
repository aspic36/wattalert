<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceTokenRequest;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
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
