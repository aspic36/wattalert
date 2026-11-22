<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Models\SystemSetting;
use App\Services\MeterSyncService;
use Illuminate\Console\Command;

class SyncMeters extends Command
{
    protected $signature = 'wattalert:sync {--force : Synchroniser même si la fréquence n’est pas atteinte}';

    protected $description = 'Synchronise les relevés des compteurs simulés et déclenche les alertes';

    public function handle(MeterSyncService $syncService): int
    {
        $frequency = max(1, (int) SystemSetting::get('sync_frequency_minutes', 15));
        $meters = Meter::query()->where('is_simulated', true)->get();

        $synced = 0;
        $notifications = 0;

        foreach ($meters as $meter) {
            if (! $this->option('force')
                && $meter->last_synced_at !== null
                && $meter->last_synced_at->diffInMinutes(now()) < $frequency) {
                continue;
            }

            $result = $syncService->sync($meter);
            $synced++;

            if ($result->notification !== null) {
                $notifications++;
            }
        }

        $this->info(sprintf(
            '%d compteur(s) synchronisé(s), %d alerte(s) déclenchée(s).',
            $synced,
            $notifications,
        ));

        return self::SUCCESS;
    }
}
