<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Festivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_admin_can_add_and_remove_extra_schedule_dates(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-extra-dates@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_EXTRA_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_CUSTOM_THEMES, json_encode([]));
        Setting::set(Festivity::SETTING_THEME_NAMES, json_encode([]));

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Día de la Madre',
                'start' => '05-10',
                'end' => '05-12',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Fecha agregada.');

        $entries = Festivity::extraSchedule();
        $this->assertCount(1, $entries);
        $this->assertSame('dia-madre', $entries[0]['theme']);
        $this->assertSame('05-10', $entries[0]['start']);
        $this->assertSame('05-12', $entries[0]['end']);
        $this->assertSame('dia-madre', Festivity::theme(Carbon::create(2027, 5, 11)));
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2027, 5, 13)));

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Día de la Madre',
                'start' => '13-40',
                'end' => '13-45',
            ])
            ->assertSessionHasErrors('start');

        $this->assertCount(1, Festivity::extraSchedule());

        $this->actingAs($admin)
            ->delete(route('admin.festivity.schedule.extra.destroy', $entries[0]['id']))
            ->assertRedirect()
            ->assertSessionHas('success', 'Fecha eliminada.');

        $this->assertSame([], Festivity::extraSchedule());
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2027, 5, 11)));
    }

    public function test_admin_can_create_festivity_from_extra_date_name(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-extra-new@roma.club',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_EXTRA_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_CUSTOM_THEMES, json_encode([]));
        Setting::set(Festivity::SETTING_THEME_NAMES, json_encode([]));

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Día del Amigo',
                'start' => '07-20',
                'end' => '07-22',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Festividad y fecha agregadas.');

        $themes = Festivity::themes();
        $this->assertArrayHasKey('custom-dia-del-amigo', $themes);
        $this->assertSame('Día del Amigo', $themes['custom-dia-del-amigo']['name']);
        $this->assertSame('', $themes['custom-dia-del-amigo']['base_theme']);

        $entries = Festivity::extraSchedule();
        $this->assertCount(1, $entries);
        $this->assertSame('custom-dia-del-amigo', $entries[0]['theme']);
        $this->assertSame('custom-dia-del-amigo', Festivity::theme(Carbon::create(2027, 7, 21)));

        Setting::set(Festivity::SETTING_THEME, 'custom-dia-del-amigo');
        $meta = Festivity::meta();
        $this->assertSame('Día del Amigo', $meta['name']);
        $this->assertSame('custom-dia-del-amigo', $meta['key']);
        $this->assertSame('neutral', $meta['theme']);

        $this->actingAs($admin)
            ->get(route('admin.festivity'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Festivity')
                ->where('active_theme', 'custom-dia-del-amigo')
                ->where('mode', 'custom-dia-del-amigo')
                ->where('themes.custom-dia-del-amigo.name', 'Día del Amigo')
                ->has('schedule.custom-dia-del-amigo')
                ->where('extra_schedule.0.theme', 'custom-dia-del-amigo'));

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'día del amigo',
                'start' => '07-23',
                'end' => '07-24',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Fecha agregada.');

        $this->assertCount(1, Festivity::customThemes());
        $this->assertCount(2, Festivity::extraSchedule());

        // Las fechas adicionales explícitas tienen prioridad sobre el calendario base.
        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'navidad' => ['start' => '12-10', 'end' => '12-26'],
        ]));
        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Nochebuena',
                'start' => '12-24',
                'end' => '12-24',
            ])
            ->assertRedirect();
        $this->assertSame('custom-nochebuena', Festivity::theme(Carbon::create(2027, 12, 24)));

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => '',
                'start' => '07-20',
                'end' => '07-22',
            ])
            ->assertSessionHasErrors('name');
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
