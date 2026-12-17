<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Festivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FestivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_none_disables_all_festivity_even_when_schedule_matches(): void
    {
        Setting::set(Festivity::SETTING_THEME, Festivity::NONE);
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'navidad' => ['start' => '12-10', 'end' => '12-26'],
        ]));

        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2026, 12, 20)));
    }

    public function test_automatic_schedule_is_inclusive_and_supports_new_year_crossing(): void
    {
        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'halloween' => ['start' => '10-25', 'end' => '11-02'],
        ]));

        $this->assertSame('halloween', Festivity::theme(Carbon::create(2026, 10, 25)));
        $this->assertSame('halloween', Festivity::theme(Carbon::create(2026, 11, 2)));
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2026, 11, 3)));

        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'blackfriday' => ['start' => '12-30', 'end' => '01-02'],
        ]));

        $this->assertSame('blackfriday', Festivity::theme(Carbon::create(2026, 12, 31)));
        $this->assertSame('blackfriday', Festivity::theme(Carbon::create(2027, 1, 1)));
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2027, 1, 3)));
    }

    public function test_additional_recognized_festivities_are_available_and_schedulable(): void
    {
        $additional = [
            'anio-nuevo',
            'san-valentin',
            'dia-madre',
            'dia-padre',
            'dia-nino',
            'vuelta-colegio',
            'halloween',
            'blackfriday',
            'navidad',
        ];

        foreach ($additional as $key) {
            $this->assertTrue(Festivity::hasTheme($key));
        }

        Setting::set(Festivity::SETTING_THEME, 'auto');
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'anio-nuevo' => ['start' => '12-31', 'end' => '01-02'],
            'san-valentin' => ['start' => '02-12', 'end' => '02-14'],
            'dia-madre' => ['start' => '05-10', 'end' => '05-10'],
            'dia-padre' => ['start' => '06-21', 'end' => '06-21'],
            'dia-nino' => ['start' => '11-20', 'end' => '11-20'],
            'vuelta-colegio' => ['start' => '02-20', 'end' => '02-22'],
        ]));

        $this->assertSame('anio-nuevo', Festivity::theme(Carbon::create(2027, 1, 1)));
        $this->assertSame('san-valentin', Festivity::theme(Carbon::create(2027, 2, 13)));
        $this->assertSame('dia-madre', Festivity::theme(Carbon::create(2027, 5, 10)));
        $this->assertSame('dia-padre', Festivity::theme(Carbon::create(2027, 6, 21)));
        $this->assertSame('dia-nino', Festivity::theme(Carbon::create(2027, 11, 20)));
        $this->assertSame('vuelta-colegio', Festivity::theme(Carbon::create(2027, 2, 21)));
    }

    public function test_builtin_festivity_names_and_initial_schedule_live_in_database(): void
    {
        $originalBuiltins = (string) DB::table('settings')->where('key', Festivity::SETTING_BUILTIN_THEMES)->value('value');
        $builtins = json_decode($originalBuiltins, true);
        $schedule = json_decode((string) DB::table('settings')->where('key', Festivity::SETTING_SCHEDULE)->value('value'), true);

        $this->assertIsArray($builtins);
        $this->assertArrayHasKey('navidad', $builtins);
        $this->assertSame('Navidad', Festivity::themes()['navidad']['name']);

        $this->assertIsArray($schedule);
        $this->assertSame(['start' => '12-10', 'end' => '12-26'], $schedule['navidad']);

        $builtins['navidad']['name'] = 'Navidad desde la base de datos';

        try {
            Setting::set(Festivity::SETTING_BUILTIN_THEMES, json_encode($builtins, JSON_UNESCAPED_UNICODE));

            $this->assertSame('Navidad desde la base de datos', Festivity::themes()['navidad']['name']);

            Setting::set(Festivity::SETTING_THEME, 'navidad');

            $this->assertSame('Navidad desde la base de datos', Festivity::meta()['name']);
        } finally {
            Setting::set(Festivity::SETTING_BUILTIN_THEMES, $originalBuiltins);
            Setting::set(Festivity::SETTING_THEME, '');
        }
    }

    public function test_forced_theme_wins_and_invalid_values_fall_back_safely(): void
    {
        Setting::set(Festivity::SETTING_SCHEDULE, json_encode([
            'halloween' => ['start' => '01-01', 'end' => '12-31'],
        ]));

        Setting::set(Festivity::SETTING_THEME, 'navidad');
        $this->assertSame('navidad', Festivity::theme(Carbon::create(2026, 6, 1)));

        Setting::set(Festivity::SETTING_THEME, 'not-a-theme');
        $this->assertSame(Festivity::NONE, Festivity::theme(Carbon::create(2026, 6, 1)));
    }

    public function test_new_year_year_defaults_to_upcoming_year_and_can_be_overridden(): void
    {
        Setting::set(Festivity::SETTING_YEAR, '');

        $this->assertSame(2027, Festivity::newYearYear(Carbon::create(2026, 10, 1)));
        $this->assertSame(2027, Festivity::newYearYear(Carbon::create(2027, 1, 1)));
        $this->assertSame(2026, Festivity::newYearYear(Carbon::create(2026, 2, 1)));

        Setting::set(Festivity::SETTING_YEAR, '2031');

        $this->assertSame(2031, Festivity::newYearYear(Carbon::create(2026, 10, 1)));
        $this->assertSame(2031, Festivity::meta()['year']);
    }

    public function test_only_carousel_background_and_card_overlay_slots_are_available(): void
    {
        $this->assertSame(['carrusel-bg', 'card-overlay'], array_keys(Festivity::IMAGE_SLOTS));
        $this->assertFalse(Festivity::hasImageSlot('banner'));
    }

    public function test_optional_uploaded_image_takes_precedence_and_can_be_removed(): void
    {
        $dir = public_path('images/festivity/halloween');
        $alreadyExists = is_dir($dir);
        $existing = is_dir($dir) ? (glob($dir.'/card-overlay.*') ?: []) : [];

        // No tocamos una imagen real existente en una instalación.
        if ($existing !== []) {
            $this->markTestSkipped('Ya existe una decoración de tarjeta cargada.');
        }

        File::ensureDirectoryExists($dir);
        File::put($dir.'/card-overlay.png', 'test image');

        try {
            $url = Festivity::imageUrl('halloween', 'card-overlay');
            $this->assertNotNull($url);
            $this->assertStringContainsString('/images/festivity/halloween/card-overlay.png?v=', $url);
        } finally {
            File::delete($dir.'/card-overlay.png');

            if (! $alreadyExists && is_dir($dir)) {
                File::deleteDirectory($dir);
            }
        }

        $this->assertSame('/images/halloween-card-overlay.webp', Festivity::imageUrl('halloween', 'card-overlay'));
        $this->assertSame('/images/halloween-carrusel-bg.webp', Festivity::imageUrl('halloween', 'carrusel-bg'));
    }
}
