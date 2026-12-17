<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Festivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomFestivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_EXTRA_SCHEDULE, json_encode([]));
        Setting::set(Festivity::SETTING_DISABLED, json_encode([]));
        Setting::set(Festivity::SETTING_CUSTOM_THEMES, json_encode([]));
        Setting::set(Festivity::SETTING_THEME_NAMES, json_encode([]));
    }

    public function test_admin_can_create_custom_festivity_with_own_name_and_schedule_it(): void
    {
        $admin = $this->makeAdmin('custom-create@roma.club');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'Día del Amigo',
                'base_theme' => 'san-valentin',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Festividad personalizada creada.');

        $themes = Festivity::themes();
        $this->assertArrayHasKey('custom-dia-del-amigo', $themes);
        $this->assertSame('Día del Amigo', $themes['custom-dia-del-amigo']['name']);
        $this->assertTrue($themes['custom-dia-del-amigo']['custom']);
        $this->assertSame('san-valentin', $themes['custom-dia-del-amigo']['base_theme']);

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Día del Amigo',
                'start' => '07-20',
                'end' => '07-22',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Fecha agregada.');

        $this->assertSame('custom-dia-del-amigo', Festivity::theme(Carbon::create(2027, 7, 21)));

        Setting::set(Festivity::SETTING_THEME, 'custom-dia-del-amigo');
        $meta = Festivity::meta();
        $this->assertSame('Día del Amigo', $meta['name']);
        $this->assertSame('custom-dia-del-amigo', $meta['key']);
        $this->assertSame('san-valentin', $meta['theme']);

        $this->actingAs($admin)
            ->patch(route('admin.festivity.name.update', 'custom-dia-del-amigo'), [
                'name' => 'Día de la Amistad',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Nombre actualizado.');

        $this->assertSame('Día de la Amistad', Festivity::themes()['custom-dia-del-amigo']['name']);
        $this->assertSame('Día de la Amistad', Festivity::meta()['name']);
    }

    public function test_custom_festivity_validation_rejects_invalid_or_duplicate_names(): void
    {
        $admin = $this->makeAdmin('custom-validation@roma.club');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => '',
                'base_theme' => 'navidad',
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'Fecha inventada',
                'base_theme' => 'no-existe',
            ])
            ->assertSessionHasErrors('base_theme');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'Navidad',
                'base_theme' => 'navidad',
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'Día del Amigo',
                'base_theme' => 'san-valentin',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'día del amigo',
                'base_theme' => 'san-valentin',
            ])
            ->assertSessionHasErrors('name');

        $this->assertCount(1, Festivity::customThemes());
    }

    public function test_admin_can_rename_builtin_festivity(): void
    {
        $admin = $this->makeAdmin('custom-rename@roma.club');

        $this->actingAs($admin)
            ->patch(route('admin.festivity.name.update', 'navidad'), [
                'name' => "Navidad en ROM'A CLUB",
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Nombre actualizado.');

        $this->assertSame("Navidad en ROM'A CLUB", Festivity::themes()['navidad']['name']);
        $this->assertSame('Navidad en ROM\'A CLUB', Festivity::allThemes()['navidad']['name']);

        Setting::set(Festivity::SETTING_THEME, 'navidad');
        $this->assertSame("Navidad en ROM'A CLUB", Festivity::meta()['name']);
    }

    public function test_deleting_custom_festivity_removes_it_and_its_extra_dates(): void
    {
        $admin = $this->makeAdmin('custom-delete@roma.club');

        $this->actingAs($admin)
            ->post(route('admin.festivity.custom.store'), [
                'name' => 'Día del Amigo',
                'base_theme' => 'san-valentin',
            ]);

        $key = array_key_first(Festivity::customThemes());
        $this->assertSame('custom-dia-del-amigo', $key);

        $this->actingAs($admin)
            ->post(route('admin.festivity.schedule.extra.store'), [
                'name' => 'Día del Amigo',
                'start' => '07-20',
                'end' => '07-22',
            ]);

        Setting::set(Festivity::SETTING_THEME, $key);

        $this->actingAs($admin)
            ->delete(route('admin.festivity.destroy', $key))
            ->assertRedirect()
            ->assertSessionHas('success', 'Festividad eliminada.');

        $this->assertArrayNotHasKey($key, Festivity::themes());
        $this->assertArrayNotHasKey($key, Festivity::customThemes());
        $this->assertSame([], Festivity::extraSchedule());
        $this->assertSame('auto', Festivity::settingTheme());
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2027, 7, 21)));
    }

    private function makeAdmin(string $email): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
    }
}
