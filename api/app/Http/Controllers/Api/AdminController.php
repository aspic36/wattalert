<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSimulatorActionRequest;
use App\Http\Requests\AdminUserRequest;
use App\Http\Requests\UpdateSystemSettingsRequest;
use App\Http\Resources\AlertNotificationResource;
use App\Http\Resources\MeterResource;
use App\Http\Resources\UserResource;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdminStatsService;
use App\Services\AlertEngine;
use App\Services\SimulatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminController extends Controller
{
    public function stats(AdminStatsService $stats): JsonResponse
    {
        return response()->json($stats->get());
    }

    public function users(Request $request): AnonymousResourceCollection
    {
        $users = User::query()
            ->when($request->string('search')->isNotEmpty(), fn ($query) => $query
                ->where('name', 'like', '%'.$request->string('search').'%')
                ->orWhere('phone', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->get();

        return UserResource::collection($users);
    }

    public function storeUser(AdminUserRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => (string) $request->input('name'),
            'phone' => (string) $request->input('phone'),
            'email' => $request->input('email'),
            'password' => (string) $request->input('password'),
            'role' => (string) $request->input('role'),
            'status' => (string) $request->input('status'),
        ]);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function updateUser(AdminUserRequest $request, User $user): UserResource
    {
        $data = $request->validated();
        unset($data['password']);

        $user->update($data);

        if ($request->filled('password')) {
            $user->update(['password' => (string) $request->input('password')]);
        }

        $user->tokens()->delete();

        return new UserResource($user->fresh());
    }

    public function destroyUser(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(null, 204);
    }

    public function meters(): AnonymousResourceCollection
    {
        return MeterResource::collection(Meter::query()->with('user')->latest()->get());
    }

    public function simulator(
        AdminSimulatorActionRequest $request,
        Meter $meter,
        SimulatorService $simulator,
    ): JsonResponse {
        $action = (string) $request->input('action');

        match ($action) {
            'recharge' => $simulator->simulateRecharge(
                $meter,
                $request->filled('amount_kwh') ? (float) $request->input('amount_kwh') : null,
            ),
            'advance-day' => $simulator->advanceDay($meter),
            'force' => $simulator->forceCredit($meter, (float) $request->input('percent')),
            'reset' => $simulator->reset($meter),
            'profile' => $simulator->updateProfile($meter, $request->safe()->only([
                'profile', 'evening_peak', 'noise_pct', 'speed_factor', 'is_active',
            ])),
        };

        return response()->json([
            'message' => 'Action de simulation effectuée.',
            'meter' => new MeterResource($meter->fresh()),
        ]);
    }

    public function notifications(): AnonymousResourceCollection
    {
        return AlertNotificationResource::collection(
            AlertNotification::query()->with(['user', 'meter'])->latest('created_at')->limit(200)->get()
        );
    }

    public function retryNotification(AlertNotification $notification, AlertEngine $alertEngine): JsonResponse
    {
        if (! $alertEngine->retry($notification)) {
            return response()->json([
                'message' => 'Seules les notifications en échec peuvent être relancées.',
            ], 422);
        }

        return response()->json([
            'message' => 'Notification relancée.',
            'fcm_status' => $notification->fresh()->fcm_status->value,
        ]);
    }

    public function settings(): JsonResponse
    {
        return response()->json(
            SystemSetting::query()->pluck('value', 'key')
        );
    }

    public function updateSettings(UpdateSystemSettingsRequest $request): JsonResponse
    {
        foreach ($request->validated() as $key => $value) {
            SystemSetting::set($key, is_bool($value) ? (int) $value : $value);
        }

        return $this->settings();
    }
}
