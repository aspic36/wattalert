<?php

namespace Database\Seeders;

use App\Enums\AlertLevel;
use App\Enums\FcmStatus;
use App\Enums\RechargeSource;
use App\Enums\SimulationLevel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\User;
use App\Services\MeterSyncService;
use App\Services\Simulation\SimulatedMeterDataSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) (config('app.demo_password') ?: Str::password(20));

        $this->createAdmin($password);

        $users = $this->createUsers($password);
        $meters = $this->createMeters($users);

        $this->createNotificationHistory($meters);
    }

    private function createAdmin(string $password): void
    {
        User::query()->updateOrCreate(
            ['phone' => '+2290197000001'],
            [
                'name' => 'Admin WattAlert',
                'email' => 'admin@wattalert.bj',
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
            ],
        );
    }

    /**
     * @return array<string, User>
     */
    private function createUsers(string $password): array
    {
        $definitions = [
            'awa' => ['Awa Kpossou', '+2290197000000', 'awa@exemple.bj', UserStatus::Active],
            'koffi' => ['Koffi Adjovi', '+2290196112233', 'koffi@exemple.bj', UserStatus::Active],
            'senami' => ['Sènami Dossou', '+2290195445566', 'senami@exemple.bj', UserStatus::Active],
            'fabrice' => ['Fabrice Hounkpatin', '+2290194778899', 'fabrice@exemple.bj', UserStatus::Suspended],
            'ginette' => ['Ginette Agbo', '+2290191123456', 'ginette@exemple.bj', UserStatus::Active],
            'rodrigue' => ['Rodrigue Tossou', '+2290190654321', 'rodrigue@exemple.bj', UserStatus::Active],
        ];

        $users = [];

        foreach ($definitions as $key => [$name, $phone, $email, $status]) {
            $users[$key] = User::query()->updateOrCreate(
                ['phone' => $phone],
                [
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => UserRole::User,
                    'status' => $status,
                ],
            );
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, Meter>
     */
    private function createMeters(array $users): array
    {
        $definitions = [
            'awa_home' => [
                'user' => 'awa',
                'number' => '012345678901',
                'label' => 'Maison',
                'usage' => 'domicile',
                'reference' => 70.0,
                'daily' => 5.4,
                'days_since_recharge' => 4,
            ],
            'awa_shop' => [
                'user' => 'awa',
                'number' => '045678901234',
                'label' => 'Boutique',
                'usage' => 'boutique',
                'reference' => 50.0,
                'daily' => 5.6,
                'days_since_recharge' => 7,
            ],
            'koffi' => [
                'user' => 'koffi',
                'number' => '078901234567',
                'label' => 'Boutique Koffi',
                'usage' => 'boutique',
                'reference' => 100.0,
                'daily' => 5.5,
                'days_since_recharge' => 8,
            ],
            'senami' => [
                'user' => 'senami',
                'number' => '032165409876',
                'label' => 'Maison Sènami',
                'usage' => 'domicile',
                'reference' => 60.0,
                'daily' => 6.0,
                'days_since_recharge' => 9,
            ],
            'fabrice' => [
                'user' => 'fabrice',
                'number' => '065432109870',
                'label' => 'Maison Fabrice',
                'usage' => 'domicile',
                'reference' => 40.0,
                'daily' => 4.9,
                'days_since_recharge' => 8,
            ],
            'ginette' => [
                'user' => 'ginette',
                'number' => '098765432109',
                'label' => 'Restaurant Ginette',
                'usage' => 'restaurant',
                'reference' => 70.0,
                'daily' => 5.2,
                'days_since_recharge' => 8,
            ],
            'rodrigue' => [
                'user' => 'rodrigue',
                'number' => '014725836901',
                'label' => 'Atelier Rodrigue',
                'usage' => 'atelier',
                'reference' => 60.0,
                'daily' => 4.5,
                'days_since_recharge' => 2,
            ],
        ];

        $meters = [];

        foreach ($definitions as $key => $definition) {
            $meter = Meter::query()->updateOrCreate(
                ['meter_number' => $definition['number']],
                [
                    'user_id' => $users[$definition['user']]->id,
                    'label' => $definition['label'],
                    'usage_type' => $definition['usage'],
                    'is_simulated' => true,
                    'reference_credit_kwh' => $definition['reference'],
                    'alert_state' => AlertLevel::Comfortable,
                    'last_synced_at' => now(),
                ],
            );

            if ($meter->wasRecentlyCreated) {
                $this->seedHistory($meter, $definition);
            }

            $meters[$key] = $meter->fresh();
        }

        return $meters;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function seedHistory(Meter $meter, array $definition): void
    {
        $meter->alertSetting()->create([]);
        $meter->simulationProfile()->create([
            'profile' => SimulationLevel::Medium,
            'evening_peak' => true,
            'noise_pct' => 10,
            'speed_factor' => 1,
            'is_active' => true,
        ]);

        $reference = (float) $definition['reference'];
        $daysSinceRecharge = (int) $definition['days_since_recharge'];
        $dataSource = app(SimulatedMeterDataSource::class);
        $today = now()->startOfDay();

        $meter->recharges()->create([
            'recharged_at' => $today->copy()->subDays(14)->setTime(8, 0),
            'amount_kwh' => 70,
            'credit_after_kwh' => 70,
            'source' => RechargeSource::Simulation,
        ]);

        $previousCredit = 70.0;
        $currentCredit = $reference;

        for ($i = 14; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i)->setTime(9, 0);

            if ($date->isAfter(now())) {
                $date = now();
            }

            $consumption = $dataSource->dailyConsumption($meter, $date);

            if ($i === $daysSinceRecharge) {
                $currentCredit = $reference;
            } elseif ($i > $daysSinceRecharge) {
                $previousCredit = max(0.02, round($previousCredit - $consumption, 2));
            } else {
                $currentCredit = max(0.02, round($currentCredit - $consumption, 2));
            }

            $meter->readings()->create([
                'reading_at' => $date,
                'credit_kwh' => $i > $daysSinceRecharge ? $previousCredit : $currentCredit,
                'consumption_kwh' => $consumption,
            ]);
        }

        $meter->recharges()->create([
            'recharged_at' => $today->copy()->subDays($daysSinceRecharge)->setTime(8, 0),
            'amount_kwh' => $reference,
            'credit_after_kwh' => $reference,
            'source' => RechargeSource::Simulation,
        ]);

        $meter->forceFill([
            'reference_credit_kwh' => $reference,
            'last_synced_at' => now(),
        ])->save();

        $forecast = app(MeterSyncService::class)->forecastFor($meter);

        $meter->forceFill(['alert_state' => $forecast->level])->save();
    }

    /**
     * @param  array<string, Meter>  $meters
     */
    private function createNotificationHistory(array $meters): void
    {
        $history = [
            ['meter' => 'awa_shop', 'level' => AlertLevel::Warning, 'days_ago' => 1, 'hour' => 9, 'status' => FcmStatus::Sent, 'read' => true],
            ['meter' => 'senami', 'level' => AlertLevel::Urgent, 'days_ago' => 0, 'hour' => 7, 'status' => FcmStatus::Sent, 'read' => false],
            ['meter' => 'fabrice', 'level' => AlertLevel::Critical, 'days_ago' => 0, 'hour' => 6, 'status' => FcmStatus::Sent, 'read' => false],
            ['meter' => 'ginette', 'level' => AlertLevel::Info, 'days_ago' => 2, 'hour' => 8, 'status' => FcmStatus::Sent, 'read' => true],
            ['meter' => 'koffi', 'level' => AlertLevel::Info, 'days_ago' => 1, 'hour' => 18, 'status' => FcmStatus::Failed, 'read' => false],
            ['meter' => 'awa_home', 'level' => AlertLevel::Info, 'days_ago' => 3, 'hour' => 8, 'status' => FcmStatus::Sent, 'read' => true],
        ];

        foreach ($history as $entry) {
            $meter = $meters[$entry['meter']];
            $cycleId = (int) ($meter->latestRecharge()?->id ?? 0);

            AlertNotification::query()->firstOrCreate(
                [
                    'meter_id' => $meter->id,
                    'cycle_id' => $cycleId,
                    'threshold' => $entry['level'],
                    'kind' => 'alert',
                ],
                [
                    'user_id' => $meter->user_id,
                    'title' => 'WattAlert',
                    'body' => sprintf(
                        '%s : alerte %s.',
                        $meter->label,
                        mb_strtolower($entry['level']->label()),
                    ),
                    'sent_at' => now()->subDays($entry['days_ago'])->setTime($entry['hour'], 0),
                    'fcm_status' => $entry['status'],
                    'read_at' => $entry['read'] ? now()->subDays($entry['days_ago'])->setTime($entry['hour'], 5) : null,
                ],
            );
        }
    }
}
