<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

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

    public const SETTING_DISABLED = 'festivity_disabled_themes';

    public const SETTING_YEAR = 'festivity_year';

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
     * @return array{theme: string, name: string, message: string, year: int, icons: array<int, string>, images: array<string, string|null>, decor: array<string, mixed>}
     */
    public static function meta(): array
    {
        $active = self::theme();
        $theme = static::themes()[$active] ?? [];

        return [
            'theme' => $active,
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
     * @return array<string, array{name: string, message: string, icons: array<int, string>, decor: array<string, mixed>}>
     */
    public static function allThemes(): array
    {
        return (array) config('festivities.themes', []);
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
