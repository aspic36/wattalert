<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Services\Simulation\SimulationCatchUpService;
use Illuminate\Console\Command;

class SimulateCatchup extends Command
{
    protected $signature = 'wattalert:simulate-catchup {--force : Rattraper même si le dernier relevé est récent}';

    protected $description = 'Génère les relevés quotidiens manquants jusqu’à hier';

    public function handle(SimulationCatchUpService $catchUpService): int
    {
        $meters = Meter::query()->where('is_simulated', true)->get();
        $created = 0;

        foreach ($meters as $meter) {
            if (! $this->option('force')
                && $meter->latestReading()?->reading_at?->isToday()) {
                continue;
            }

            $created += $catchUpService->fill($meter);
        }

        $this->info(sprintf('%d relevé(s) généré(s) sur %d compteur(s).', $created, $meters->count()));

        return self::SUCCESS;
    }
}
