<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Services\MeterSyncService;
use Illuminate\Console\Command;

class SyncMeters extends Command
{
    protected $signature = 'wattalert:sync';

    protected $description = 'Synchronise les relevés des compteurs simulés et déclenche les alertes';

    public function handle(MeterSyncService $syncService): int
    {
        $meters = Meter::query()->where('is_simulated', true)->get();
        $notifications = 0;

        foreach ($meters as $meter) {
            $result = $syncService->sync($meter);

            if ($result->notification !== null) {
                $notifications++;
            }
        }

        $this->info(sprintf(
            '%d compteur(s) synchronisé(s), %d alerte(s) déclenchée(s).',
            $meters->count(),
            $notifications,
        ));

        return self::SUCCESS;
    }
}
