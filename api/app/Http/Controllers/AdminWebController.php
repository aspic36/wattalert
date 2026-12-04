<?php

namespace App\Http\Controllers;

use App\Enums\AlertLevel;
use App\Enums\UserStatus;
use App\Http\Requests\AdminSimulatorActionRequest;
use App\Http\Requests\AdminUserRequest;
use App\Http\Requests\UpdateSystemSettingsRequest;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AdminStatsService;
use App\Services\AlertEngine;
use App\Services\MeterSyncService;
use App\Services\SimulatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminWebController extends Controller
{
    public function dashboard(AdminStatsService $stats): View
    {
        $data = $stats->get();

        $criticalMeters = Meter::query()
            ->with('user')
            ->whereIn('alert_state', [AlertLevel::Urgent->value, AlertLevel::Critical->value])
            ->latest()
            ->limit(6)
            ->get();

        $recentAlerts = AlertNotification::query()
            ->with(['user', 'meter'])
            ->latest('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'stats' => $data,
            'criticalMeters' => $criticalMeters,
            'recentAlerts' => $recentAlerts,
        ]);
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $users = User::query()
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%"))
            ->withCount('meters')
            ->latest()
            ->get();

        return view('admin.users', ['users' => $users, 'search' => $search]);
    }

    public function storeUser(AdminUserRequest $request): RedirectResponse
    {
        User::create([
            'name' => (string) $request->input('name'),
            'phone' => (string) $request->input('phone'),
            'email' => $request->input('email'),
            'password' => (string) $request->input('password'),
            'role' => (string) $request->input('role'),
            'status' => (string) $request->input('status'),
        ]);

        return back()->with('success', 'Utilisateur créé.');
    }

    public function toggleUserStatus(User $user): RedirectResponse
    {
        $user->forceFill([
            'status' => $user->status === UserStatus::Active ? UserStatus::Suspended : UserStatus::Active,
        ])->save();

        $user->tokens()->delete();

        return back()->with('success', 'Statut mis à jour.');
    }

    public function resetUserPassword(User $user): RedirectResponse
    {
        $temporaryPassword = Str::password(20);

        $user->update(['password' => Hash::make($temporaryPassword)]);
        $user->tokens()->delete();

        return back()
            ->with('success', 'Mot de passe réinitialisé.')
            ->with('temporary_password', $temporaryPassword);
    }

    public function meters(MeterSyncService $syncService): View
    {
        $meters = Meter::query()->with('user')->latest()->get()
            ->map(function (Meter $meter) use ($syncService) {
                $meter->setRelation('currentForecast', $syncService->forecastFor($meter));

                return $meter;
            });

        return view('admin.meters', ['meters' => $meters]);
    }

    public function meterDetails(Meter $meter, MeterSyncService $syncService): View
    {
        return view('admin.meter-details', [
            'meter' => $meter->load('user'),
            'forecast' => $syncService->forecastFor($meter),
            'readings' => $meter->readings()
                ->where('reading_at', '>=', now()->subDays(30))
                ->orderBy('reading_at')
                ->get(),
            'recharges' => $meter->recharges()->latest('recharged_at')->get(),
            'alerts' => $meter->alertNotifications()->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function simulator(Meter $meter): View
    {
        $readings = $meter->readings()->latest('reading_at')->limit(14)->get()->reverse();

        return view('admin.simulator', [
            'meter' => $meter,
            'profile' => $meter->simulationProfile,
            'readings' => $readings,
        ]);
    }

    public function simulatorAction(
        AdminSimulatorActionRequest $request,
        Meter $meter,
        SimulatorService $simulator,
    ): RedirectResponse {
        match ((string) $request->input('action')) {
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

        return back()->with('success', 'Simulation mise à jour.');
    }

    public function notifications(): View
    {
        $notifications = AlertNotification::query()
            ->with(['user', 'meter'])
            ->latest('created_at')
            ->limit(100)
            ->get();

        return view('admin.notifications', ['notifications' => $notifications]);
    }

    public function retryNotification(AlertNotification $notification, AlertEngine $alertEngine): RedirectResponse
    {
        $alertEngine->retry($notification);

        return back()->with('success', 'Notification relancée.');
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'settings' => SystemSetting::query()->pluck('value', 'key'),
        ]);
    }

    public function updateSettings(UpdateSystemSettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            SystemSetting::set($key, is_bool($value) ? (int) $value : $value);
        }

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
