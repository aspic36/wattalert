<?php

namespace Tests\Feature;

use App\Models\Meter;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_password' => 'DemoPass!2026']);
        $this->withoutVite();
        $this->seed([SystemSettingSeeder::class, DemoSeeder::class]);
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }

    public function test_login_page_is_displayed(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Connexion');
    }

    public function test_admin_can_log_in_and_see_the_dashboard(): void
    {
        $this->post('/admin/login', [
            'email' => 'admin@wattalert.bj',
            'password' => 'DemoPass!2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Tableau de bord')
            ->assertSee('Utilisateurs')
            ->assertSee('Répartition des compteurs');
    }

    public function test_a_regular_user_cannot_access_the_back_office(): void
    {
        $user = User::query()->where('role', 'user')->first();

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'DemoPass!2026',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_admin_can_force_a_meter_credit_and_update_settings(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $meter = Meter::query()->where('meter_number', '012345678901')->first();

        $this->actingAs($admin)
            ->post(route('admin.simulator.action', $meter), [
                'action' => 'force',
                'percent' => 25,
            ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(17.5, (float) $meter->latestReading()->credit_kwh);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'forecast_window_days' => 14,
                'daily_reminder_time' => '07:30',
                'notifications_enabled' => '1',
                'show_simulation_badge' => '1',
            ])->assertRedirect();

        $this->assertSame('14', SystemSetting::get('forecast_window_days'));
    }

    public function test_back_office_pages_render(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $meter = Meter::query()->where('meter_number', '012345678901')->first();

        foreach ([
            route('admin.users'),
            route('admin.meters'),
            route('admin.meters.show', $meter),
            route('admin.simulator', $meter),
            route('admin.notifications'),
            route('admin.settings'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
