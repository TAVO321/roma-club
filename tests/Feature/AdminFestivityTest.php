<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Festivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminFestivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_remove_festivity_schedule_images_and_active_selection(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        Setting::set(Festivity::SETTING_THEME, 'dia-nino');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'halloween' => ['start' => '10-25', 'end' => '11-02'],
            'dia-nino' => ['start' => '06-01', 'end' => '06-01'],
        ]));
        Setting::set(Festivity::SETTING_DISABLED, json_encode([]));

        $dir = public_path('images/festivity/dia-nino');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/banner.png', 'test');

        try {
            $this->actingAs($admin)
                ->delete(route('admin.festivity.destroy', 'dia-nino'))
                ->assertRedirect()
                ->assertSessionHas('success', 'Festividad eliminada.');

            $this->assertFalse(Festivity::hasTheme('dia-nino'));
            $this->assertTrue(Festivity::hasTheme('halloween'));
            $this->assertArrayHasKey('dia-nino', Festivity::allThemes());
            $this->assertSame('auto', Festivity::settingTheme());
            $this->assertDirectoryDoesNotExist($dir);

            $schedule = json_decode((string) Setting::get(Festivity::SETTING_SCHEDULE, '[]'), true);
            $this->assertArrayNotHasKey('dia-nino', $schedule);
            $this->assertArrayHasKey('halloween', $schedule);

            $disabled = json_decode((string) Setting::get(Festivity::SETTING_DISABLED, '[]'), true);
            $this->assertContains('dia-nino', $disabled);
        } finally {
            File::deleteDirectory($dir);
            Setting::set(Festivity::SETTING_DISABLED, json_encode([]));
        }
    }

    public function test_admin_can_update_new_year_year_and_invalid_values_are_rejected(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-year@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.festivity.year'), ['year' => 2032])
            ->assertRedirect()
            ->assertSessionHas('success', 'Año de Año Nuevo actualizado.');

        $this->assertSame(2032, Festivity::newYearYear(Carbon::create(2026, 12, 1)));

        $this->actingAs($admin)
            ->patch(route('admin.festivity.year'), ['year' => 1999])
            ->assertSessionHasErrors('year');

        $this->assertSame(2032, Festivity::newYearYear(Carbon::create(2026, 12, 1)));
    }
}
