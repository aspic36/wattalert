<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    public function index(): JsonResponse
    {
        $keys = [
            'forecast_window_days',
            'sync_frequency_minutes',
            'daily_reminder_time',
            'notifications_enabled',
            'show_simulation_badge',
        ];

        return response()->json(
            SystemSetting::query()->whereIn('key', $keys)->pluck('value', 'key')
        );
    }
}
