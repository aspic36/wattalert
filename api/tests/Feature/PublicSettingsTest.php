<?php

namespace Tests\Feature;

use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exposes_only_public_display_settings(): void
    {
        $this->seed(SystemSettingSeeder::class);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('forecast_window_days', '7')
            ->assertJsonPath('sync_frequency_minutes', '15')
            ->assertJsonMissingPath('firebase_project_id')
            ->assertJsonMissingPath('info_pct');
    }
}
