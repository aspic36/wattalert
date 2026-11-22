<?php

namespace App\Http\Controllers\Api;

use App\Enums\AlertLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMeterRequest;
use App\Http\Requests\UpdateAlertSettingsRequest;
use App\Http\Requests\UpdateMeterRequest;
use App\Http\Resources\AlertSettingResource;
use App\Http\Resources\ForecastResource;
use App\Http\Resources\MeterResource;
use App\Models\Meter;
use App\Models\SystemSetting;
use App\Services\AlertSettingsResolver;
use App\Services\MeterSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MeterController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $meters = $request->user()->meters()->latest()->get();

        return MeterResource::collection($meters);
    }

    public function store(
        StoreMeterRequest $request,
        MeterSyncService $syncService,
        AlertSettingsResolver $settingsResolver,
    ): JsonResponse {
        $meter = $request->user()->meters()->create([
            'meter_number' => (string) $request->input('meter_number'),
            'label' => (string) $request->input('label'),
            'usage_type' => (string) $request->input('usage_type'),
            'is_simulated' => true,
            'reference_credit_kwh' => (float) SystemSetting::get('demo_reference_credit_kwh', 70),
            'alert_state' => AlertLevel::Comfortable,
        ]);

        $meter->simulationProfile()->create([
            'profile' => (string) SystemSetting::get('simulation_profile', 'medium'),
            'evening_peak' => true,
            'noise_pct' => 10,
            'speed_factor' => 1,
            'is_active' => true,
        ]);

        $settingsResolver->forMeter($meter);

        $meter->readings()->create([
            'reading_at' => now(),
            'credit_kwh' => $meter->reference_credit_kwh,
            'consumption_kwh' => 0,
        ]);

        $syncService->sync($meter);

        return (new MeterResource($meter->fresh()))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Meter $meter): MeterResource
    {
        $this->authorize('view', $meter);

        return new MeterResource($meter);
    }

    public function update(UpdateMeterRequest $request, Meter $meter): MeterResource
    {
        $this->authorize('update', $meter);

        $meter->update($request->validated());

        return new MeterResource($meter->fresh());
    }

    public function destroy(Meter $meter): JsonResponse
    {
        $this->authorize('delete', $meter);

        $meter->delete();

        return response()->json(null, 204);
    }

    public function sync(Meter $meter, MeterSyncService $syncService): JsonResponse
    {
        $this->authorize('update', $meter);

        $result = $syncService->sync($meter);

        return response()->json([
            'meter_id' => $meter->id,
            'credit_kwh' => (float) $result->reading->credit_kwh,
            'percent' => $result->forecast->percent,
            'avg_daily_kwh' => $result->forecast->avgDailyKwh,
            'days_left' => $result->forecast->daysLeft,
            'depletion_date' => $result->forecast->depletionDate?->toDateString(),
            'reliability' => $result->forecast->reliability->value,
            'alert_state' => $result->forecast->level->value,
            'is_simulated' => $meter->is_simulated,
            'synced_at' => $result->syncedAt->toIso8601String(),
        ]);
    }

    public function forecast(Meter $meter, MeterSyncService $syncService): ForecastResource
    {
        $this->authorize('view', $meter);

        return new ForecastResource($syncService->forecastFor($meter));
    }

    public function alertSettings(Meter $meter, AlertSettingsResolver $settingsResolver): AlertSettingResource
    {
        $this->authorize('view', $meter);

        return new AlertSettingResource($settingsResolver->forMeter($meter));
    }

    public function updateAlertSettings(
        UpdateAlertSettingsRequest $request,
        Meter $meter,
        AlertSettingsResolver $settingsResolver,
    ): AlertSettingResource {
        $this->authorize('update', $meter);

        $settings = $settingsResolver->forMeter($meter);
        $settings->update($request->validated());

        return new AlertSettingResource($settings->fresh());
    }
}
