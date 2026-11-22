<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Services\AlertEngine;
use App\Services\AlertSettingsResolver;
use App\Services\MeterSyncService;
use Illuminate\Console\Command;

class SendDailyReminders extends Command
{
    protected $signature = 'wattalert:reminders';

    protected $description = 'Envoie le rappel quotidien des compteurs en état urgent ou critique';

    public function handle(
        MeterSyncService $syncService,
        AlertEngine $alertEngine,
        AlertSettingsResolver $settingsResolver,
    ): int {
        $reminders = 0;

        $meters = Meter::query()
            ->with('alertSetting')
            ->where('is_simulated', true)
            ->get();

        foreach ($meters as $meter) {
            $settings = $settingsResolver->forMeter($meter);
            $reminderTime = substr((string) $settings->daily_reminder_time, 0, 5);

            if (now()->format('H:i') < $reminderTime) {
                continue;
            }

            $forecast = $syncService->forecastFor($meter);
            $cycleId = (int) ($meter->latestRecharge()?->id ?? 0);

            if ($alertEngine->sendDailyReminder($meter, $forecast, $cycleId) !== null) {
                $reminders++;
            }
        }

        $this->info(sprintf('%d rappel(s) envoyé(s).', $reminders));

        return self::SUCCESS;
    }
}
