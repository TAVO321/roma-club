<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Resuelve la temática festiva activa: un tema forzado (admin / env
 * FESTIVITY_THEME) tiene prioridad sobre la activación automática por
 * fecha (schedule). 'none' fuerza el tema neutro en cualquier fecha;
 * ''/'auto'/null vuelve a la programación por fechas importantes.
 */
class Festivity
{
    public const NONE = 'none';

    public const SETTING_THEME = 'festivity_theme';

    public const SETTING_SCHEDULE = 'festivity_schedule';

    public const SETTING_EXTRA_SCHEDULE = 'festivity_extra_schedule';

    public const SETTING_DISABLED = 'festivity_disabled_themes';

    public const SETTING_YEAR = 'festivity_year';

    public const SETTING_CUSTOM_THEMES = 'festivity_custom_themes';

    public const SETTING_THEME_NAMES = 'festivity_theme_names';

    public const SETTING_BUILTIN_THEMES = 'festivity_builtin_themes';

    /** Slots de imágenes por festividad que el admin puede subir/reemplazar. */
    public const IMAGE_SLOTS = [
        'carrusel-bg' => 'Banner de fondo del carrusel · panorámico 21:9, centro despejado',
        'card-overlay' => 'Decoración de tarjetas · PNG/WebP transparente, solo esquinas',
    ];

    /**
     * Clave del tema activo ('none' cuando no hay festividad).
     */
    public static function theme(?CarbonInterface $now = null): string
    {
        $forced = static::settingTheme();

        if ($forced === self::NONE) {
            return self::NONE;
        }

        if ($forced !== '' && $forced !== 'auto') {
            if (array_key_exists($forced, static::themes())) {
                return $forced;
            }

            return self::NONE;
        }

        $now ??= Carbon::now();

        // Las fechas cargadas explícitamente en el panel tienen prioridad
        // sobre el calendario base si ambas coinciden en la misma fecha.
        foreach (static::extraSchedule() as $entry) {
            if (self::dateFallsIn($entry['start'], $entry['end'], $now)) {
                return $entry['theme'];
            }
        }

        foreach (static::schedule() as $key => $range) {
            if (self::dateFallsIn((string) $range['start'], (string) $range['end'], $now)) {
                return (string) $key;
            }
        }

        return self::NONE;
    }

    /**
     * Datos del tema activo para el frontend (forma neutra cuando es 'none').
     *
     * @return array{theme: string, key: string, name: string, message: string, year: int, icons: array<int, string>, images: array<string, string|null>, decor: array<string, mixed>}
     */
    public static function meta(): array
    {
        $active = self::theme();
        $theme = static::themes()[$active] ?? [];

        // Las festividades personalizadas usan la decoración de su estilo base,
        // pero conservan su propia clave para las imágenes subidas. Si no
        // tienen estilo base, usan un estilo neutro de la tienda.
        $style = $active;

        if (! empty($theme['custom'])) {
            $base = (string) ($theme['base_theme'] ?? '');
            $style = $base !== '' && array_key_exists($base, static::builtInThemes())
                ? $base
                : 'neutral';
        }

        return [
            'theme' => $style,
            'key' => $active,
            'name' => (string) ($theme['name'] ?? ''),
            'message' => (string) ($theme['message'] ?? ''),
            'year' => self::newYearYear(),
            'icons' => array_values(array_map('strval', (array) ($theme['icons'] ?? []))),
            'images' => self::images($active),
            'decor' => (array) ($theme['decor'] ?? []),
        ];
    }

    /**
     * Año que se muestra en la decoración de Año Nuevo. Se puede fijar
     * desde el admin; si no, en octubre–diciembre apunta al año siguiente.
     */
    public static function newYearYear(?CarbonInterface $now = null): int
    {
        $stored = Setting::get(self::SETTING_YEAR, null);

        if (is_numeric($stored)) {
            $year = (int) $stored;

            if ($year >= 2000 && $year <= 2100) {
                return $year;
            }
        }

        $now ??= Carbon::now();

        return $now->month >= 10 ? $now->year + 1 : $now->year;
    }

    /**
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>}>
     */
    public static function themes(): array
    {
        $disabled = array_flip(static::disabledThemes());

        return array_diff_key(static::allThemes(), $disabled);
    }

    /**
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>, custom?: bool, base_theme?: string}>
     */
    public static function allThemes(): array
    {
        $builtIns = static::builtInThemes();
        $overrides = static::themeNameOverrides();

        foreach ($builtIns as $key => $theme) {
            if (isset($overrides[$key])) {
                $builtIns[$key]['name'] = $overrides[$key];
            }
        }

        return array_merge($builtIns, static::customThemes());
    }

    /**
     * Definiciones base de las festividades guardadas en la tabla settings.
     * Si por alguna razón la fila no existe, usa config/festivities.php
     * como respaldo para instalaciones nuevas.
     *
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>}>
     */
    public static function builtInThemes(): array
    {
        $stored = static::decodeJsonSetting(self::SETTING_BUILTIN_THEMES);
        $source = $stored !== [] ? $stored : (array) config('festivities.themes', []);
        $themes = [];

        foreach ($source as $key => $theme) {
            $key = (string) $key;

            if ($key === '' || ! is_array($theme)) {
                continue;
            }

            $name = trim((string) ($theme['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $themes[$key] = [
                'name' => $name,
                'message' => (string) ($theme['message'] ?? ''),
                'icons' => array_values(array_map('strval', (array) ($theme['icons'] ?? []))),
                'decor' => (array) ($theme['decor'] ?? []),
            ];
        }

        return $themes;
    }

    /**
     * Festividades personalizadas creadas desde el panel. La clave se
     * guarda en la base de datos y el estilo base solo aporta decoración.
     *
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>, custom: bool, base_theme: string}>
     */
    public static function customThemes(): array
    {
        return static::buildCustomThemes(static::storedCustomThemes());
    }

    /**
     * @return array<string, string> clave => nombre visible
     */
    public static function baseThemes(): array
    {
        $disabled = array_flip(static::disabledThemes());
        $themes = array_diff_key(static::builtInThemes(), $disabled);
        $result = [];

        foreach ($themes as $key => $theme) {
            $result[(string) $key] = (string) ($theme['name'] ?? $key);
        }

        return $result;
    }

    public static function isCustomTheme(string $theme): bool
    {
        return array_key_exists($theme, static::customThemes());
    }

    public static function findThemeByName(string $name): ?string
    {
        $needle = Str::lower(trim($name));

        if ($needle === '') {
            return null;
        }

        $themes = static::themes();

        if (array_key_exists($needle, $themes)) {
            return $needle;
        }

        foreach ($themes as $key => $theme) {
            if (Str::lower(trim((string) ($theme['name'] ?? ''))) === $needle) {
                return (string) $key;
            }
        }

        return null;
    }

    public static function createCustomTheme(string $name, ?string $baseTheme = null): string
    {
        $name = trim($name);
        $stored = static::storedCustomThemes();
        $slug = Str::limit(Str::slug($name) ?: 'festividad', 40, '');
        $prefix = 'custom-'.$slug;
        $key = $prefix;
        $suffix = 2;
        $existing = array_merge(array_keys(static::builtInThemes()), array_keys($stored));

        while (in_array($key, $existing, true)) {
            $key = $prefix.'-'.$suffix++;
        }

        $baseTheme = $baseTheme !== null && array_key_exists($baseTheme, static::builtInThemes())
            ? $baseTheme
            : '';

        $stored[$key] = [
            'name' => $name,
            'base_theme' => $baseTheme,
        ];

        Setting::set(self::SETTING_CUSTOM_THEMES, json_encode($stored));

        return $key;
    }

    public static function renameTheme(string $theme, string $name): void
    {
        $name = trim($name);

        if (static::isCustomTheme($theme)) {
            $stored = static::storedCustomThemes();
            $stored[$theme]['name'] = $name;
            Setting::set(self::SETTING_CUSTOM_THEMES, json_encode($stored));

            return;
        }

        $overrides = static::themeNameOverrides();
        $overrides[$theme] = $name;
        Setting::set(self::SETTING_THEME_NAMES, json_encode($overrides));
    }

    public static function deleteCustomTheme(string $theme): void
    {
        $stored = static::storedCustomThemes();
        unset($stored[$theme]);
        Setting::set(self::SETTING_CUSTOM_THEMES, json_encode($stored));

        $remaining = array_values(array_filter(
            static::extraSchedule(),
            fn (array $entry) => $entry['theme'] !== $theme,
        ));
        Setting::set(self::SETTING_EXTRA_SCHEDULE, json_encode($remaining));

        if (static::settingTheme() === $theme) {
            Setting::set(self::SETTING_THEME, 'auto');
        }
    }

    /**
     * @return array<string, array{name: string, base_theme: string}>
     */
    private static function storedCustomThemes(): array
    {
        $decoded = static::decodeJsonSetting(self::SETTING_CUSTOM_THEMES);
        $stored = [];

        foreach ($decoded as $key => $data) {
            $key = (string) $key;

            if (! is_array($data) || ! preg_match('/^custom-[a-z0-9-]+$/', $key)) {
                continue;
            }

            $name = trim((string) ($data['name'] ?? ''));
            $base = trim((string) ($data['base_theme'] ?? ''));

            if ($name === '') {
                continue;
            }

            if ($base !== '' && ! array_key_exists($base, static::builtInThemes())) {
                continue;
            }

            $stored[$key] = [
                'name' => $name,
                'base_theme' => $base,
            ];
        }

        return $stored;
    }

    /**
     * @param  array<string, array{name: string, base_theme: string}>  $stored
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>, custom: bool, base_theme: string}>
     */
    private static function buildCustomThemes(array $stored): array
    {
        $builtIns = static::builtInThemes();
        $themes = [];

        foreach ($stored as $key => $data) {
            $base = $builtIns[$data['base_theme']] ?? [];

            $themes[$key] = [
                'name' => $data['name'],
                'message' => '',
                'icons' => array_values(array_map('strval', (array) ($base['icons'] ?? []))),
                'decor' => (array) ($base['decor'] ?? []),
                'custom' => true,
                'base_theme' => $data['base_theme'],
            ];
        }

        return $themes;
    }

    /**
     * @return array<string, string>
     */
    private static function themeNameOverrides(): array
    {
        $decoded = static::decodeJsonSetting(self::SETTING_THEME_NAMES);
        $overrides = [];

        foreach ($decoded as $key => $name) {
            $key = (string) $key;
            $name = trim((string) $name);

            if ($key !== '' && $name !== '' && array_key_exists($key, static::builtInThemes())) {
                $overrides[$key] = $name;
            }
        }

        return $overrides;
    }

    /**
     * @return array<string|int, mixed>
     */
    private static function decodeJsonSetting(string $key): array
    {
        $stored = Setting::get($key, []);

        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : [];
        }

        return is_array($stored) ? $stored : [];
    }

    /** @return array<int, string> */
    public static function disabledThemes(): array
    {
        $stored = Setting::get(self::SETTING_DISABLED, []);

        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($stored)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('strval', $stored))));
    }

    /**
     * Tema forzado actual: '' / 'auto' = por fechas, 'none', o clave de tema.
     */
    public static function settingTheme(): string
    {
        $setting = Setting::get(self::SETTING_THEME, null);

        if ($setting === null || $setting === '') {
            $setting = config('festivities.theme');
        }

        return is_string($setting) ? trim($setting) : '';
    }

    /**
     * Programación por fechas importantes (mapa tema => [start,end] en MM-DD).
     *
     * @return array<string, array{start: string, end: string}>
     */
    public static function schedule(): array
    {
        $stored = Setting::get(self::SETTING_SCHEDULE, null);

        if ($stored === null || $stored === '') {
            $source = (array) config('festivities.schedule', []);
        } elseif (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $source = is_array($decoded) ? $decoded : (array) config('festivities.schedule', []);
        } elseif (is_array($stored)) {
            $source = $stored;
        } else {
            $source = (array) config('festivities.schedule', []);
        }

        $schedule = [];
        $themes = static::themes();

        foreach ($source as $key => $range) {
            $key = (string) $key;

            if (! array_key_exists($key, $themes) || ! is_array($range)) {
                continue;
            }

            $start = (string) ($range['start'] ?? '');
            $end = (string) ($range['end'] ?? '');

            if (! self::isValidMmDd($start) || ! self::isValidMmDd($end)) {
                continue;
            }

            $schedule[$key] = ['start' => $start, 'end' => $end];
        }

        return $schedule;
    }

    /**
     * Fechas adicionales cargadas desde el panel. Permiten programar
     * varios rangos (para una misma festividad o para otra) sin tocar
     * la fecha principal de cada festividad.
     *
     * @return array<int, array{id: string, theme: string, start: string, end: string}>
     */
    public static function extraSchedule(): array
    {
        $stored = Setting::get(self::SETTING_EXTRA_SCHEDULE, []);

        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            $stored = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($stored)) {
            return [];
        }

        $themes = static::themes();
        $entries = [];

        foreach ($stored as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $id = (string) ($entry['id'] ?? '');
            $theme = (string) ($entry['theme'] ?? '');
            $start = (string) ($entry['start'] ?? '');
            $end = (string) ($entry['end'] ?? '');

            if ($id === '' || ! array_key_exists($theme, $themes)) {
                continue;
            }

            if (! self::isValidMmDd($start) || ! self::isValidMmDd($end)) {
                continue;
            }

            $entries[] = [
                'id' => $id,
                'theme' => $theme,
                'start' => $start,
                'end' => $end,
            ];
        }

        return $entries;
    }

    public static function isValidMmDd(string $value): bool
    {
        if (! preg_match('/^(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[1], (int) $m[2], 2024);
    }

    /**
     * ¿Now cae dentro del rango anual (MM-DD inclusive, crucea año nuevo)?
     */
    public static function dateFallsIn(string $start, string $end, CarbonInterface $now): bool
    {
        $md = $now->format('m-d');

        if ($start <= $end) {
            return $md >= $start && $md <= $end;
        }

        return $md >= $start || $md <= $end;
    }

    public static function hasTheme(string $theme): bool
    {
        return array_key_exists($theme, static::themes());
    }

    public static function hasImageSlot(string $slot): bool
    {
        return array_key_exists($slot, self::IMAGE_SLOTS);
    }

    /**
     * URLs por slot para un tema; null = sin imagen (queda espacio para subirla).
     *
     * @return array<string, string|null>
     */
    public static function images(string $theme): array
    {
        $images = [];

        foreach (array_keys(self::IMAGE_SLOTS) as $slot) {
            $images[$slot] = self::imageUrl($theme, $slot);
        }

        return $images;
    }

    public static function imageUrl(string $theme, string $slot): ?string
    {
        $path = self::imagePath($theme, $slot);

        if ($path !== null) {
            // Cache-busting para reemplazos con la misma extensión.
            $version = filemtime($path) ?: time();

            $relative = '/images/festivity/'.$theme.'/'.basename($path);

            return $relative.'?v='.$version;
        }

        return self::shippedImageUrl($theme, $slot);
    }

    public static function imagePath(string $theme, string $slot): ?string
    {
        if (! self::hasTheme($theme) || ! self::hasImageSlot($slot)) {
            return null;
        }

        // Imagen subida por el admin: gana sobre cualquier imagen incluida.
        $dir = public_path('images/festivity/'.$theme);
        $matches = is_dir($dir) ? (glob($dir.'/'.$slot.'.*') ?: []) : [];

        foreach ($matches as $match) {
            if (is_file($match)) {
                return $match;
            }
        }

        return null;
    }

    /**
     * Ruta pública de imagen incluida en el repo (fallback sin imagen subida).
     */
    private static function shippedImageUrl(string $theme, string $slot): ?string
    {
        // Imágenes históricas de Halloween ya incluidas en public/images.
        $legacy = match ([$theme, $slot]) {
            ['halloween', 'carrusel-bg'] => '/images/halloween-carrusel-bg.webp',
            ['halloween', 'card-overlay'] => '/images/halloween-card-overlay.webp',
            default => null,
        };

        if ($legacy !== null && File::exists(public_path(ltrim($legacy, '/')))) {
            return $legacy;
        }

        return null;
    }

    /**
     * Ruta absoluta de la imagen actualmente en uso (subida o incluida).
     */
    public static function downloadableImagePath(string $theme, string $slot): ?string
    {
        $uploaded = self::imagePath($theme, $slot);

        if ($uploaded !== null) {
            return $uploaded;
        }

        $url = self::shippedImageUrl($theme, $slot);

        if ($url === null) {
            return null;
        }

        $path = public_path(ltrim($url, '/'));

        return is_file($path) ? $path : null;
    }
}
