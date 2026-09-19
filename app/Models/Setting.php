<?php

namespace App\Models;

use App\Services\StoreConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public $timestamps = true;

    protected $fillable = ['key', 'value'];

    private const WA_MIGRATED_KEY = 'settings.wa.migrated';

    private static array $resolved = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, static::$resolved)) {
            static::$resolved[$key] = Cache::rememberForever("settings.{$key}", function () use ($key, $default) {
                return static::query()->where('key', $key)->value('value') ?? $default;
            });
        }

        return static::$resolved[$key];
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) static::get($key, $default);
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::$resolved[$key] = $value;
        Cache::forget("settings.{$key}");
        Cache::forget(self::WA_MIGRATED_KEY);
        StoreConfig::flush();
    }

    /**
     * Número completo de WhatsApp (solo dígitos, sin +) tal como se usa en wa.me.
     * Migra en caliente el valor antiguo combinado (+59163951262) a código + número.
     */
    public static function whatsappNumber(): string
    {
        static::migrateLegacyWhatsApp();

        $code = preg_replace('/\D+/', '', (string) static::get('whatsapp_code', config('services.whatsapp.code', '+591')));

        $rawNumber = preg_replace('/\D+/', '', (string) static::get('whatsapp_number', config('services.whatsapp.number', '63951262')));

        return $code.static::normalizeNumber($rawNumber, $code);
    }

    /**
     * Deja el número sin el código de país si lo lleva adelante (ej: 59163951262 -> 63951262).
     */
    public static function normalizeNumber(string $number, string $code): string
    {
        $digits = preg_replace('/\D+/', '', $number);
        $codeDigits = preg_replace('/\D+/', '', $code);

        if (str_starts_with($digits, $codeDigits) && strlen($digits) >= strlen($codeDigits) + 6) {
            return substr($digits, strlen($codeDigits));
        }

        return $digits;
    }

    private static function migrateLegacyWhatsApp(): void
    {
        if (Cache::get(self::WA_MIGRATED_KEY, false)) {
            return;
        }

        $legacy = (string) (static::query()->where('key', 'whatsapp_number')->value('value') ?? '');

        if ($legacy !== '') {
            $digits = preg_replace('/\D+/', '', $legacy);
            $codeDigits = preg_replace('/\D+/', '', (string) config('services.whatsapp.code', '+591'));
            $number = str_starts_with($digits, $codeDigits) ? substr($digits, strlen($codeDigits)) : $digits;

            static::set('whatsapp_code', config('services.whatsapp.code', '+591'));
            static::set('whatsapp_number', $number);
        }

        // Marca el chequeo como hecho: si el código no existe (BD fresca) no hay nada
        // que migrar, y la lectura siguiente usa el cache normal de Setting::get().
        Cache::forever(self::WA_MIGRATED_KEY, true);
    }
}
