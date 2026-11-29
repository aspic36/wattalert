<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckEnvironment extends Command
{
    protected $signature = 'wattalert:check-env';

    protected $description = 'Vérifie les variables d’environnement requises';

    public function handle(): int
    {
        $issues = [];

        $key = (string) config('app.key');

        if ($key === '' || str_starts_with($key, 'base64:') === false && strlen($key) < 32) {
            $issues[] = 'APP_KEY absent ou invalide (php artisan key:generate).';
        }

        if (config('database.default') === null) {
            $issues[] = 'DB_CONNECTION absent.';
        }

        if (app()->environment('production') && config('app.debug')) {
            $issues[] = 'APP_DEBUG doit être false en production.';
        }

        if (app()->environment('production') && ! config('session.secure')) {
            $issues[] = 'SESSION_SECURE_COOKIE doit être true en production.';
        }

        if (app()->environment('production') && config('app.url') !== '' && ! str_starts_with((string) config('app.url'), 'https://')) {
            $issues[] = 'APP_URL doit utiliser HTTPS en production.';
        }

        if ($issues === []) {
            $this->info('Environnement conforme.');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->error($issue);
        }

        return self::FAILURE;
    }
}
