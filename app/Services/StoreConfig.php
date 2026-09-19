<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Datos de configuración de la tienda que viven en BD (currencies,
 * countries, order_statuses, catalog_icons) con fallback a los valores
 * que históricamente estaban hardcodeados. Todas las lecturas se cachean
 * para siempre y se invalidan al guardar settings.
 */
class StoreConfig
{
    private const PREFIX = 'storeconfig.';

    public static function currency(): array
    {
        return Cache::rememberForever(self::PREFIX.'currency', function (): array {
            $currencyId = Setting::int('store.currency_id', 1);
            $row = DB::table('currencies')->where('id', $currencyId)->first()
                ?? DB::table('currencies')->where('is_active', true)->orderBy('id')->first();

            if ($row) {
                return [
                    'code' => $row->code,
                    'symbol' => $row->symbol,
                    'locale' => $row->locale,
                    'decimal_places' => (int) $row->decimal_places,
                ];
            }

            return [
                'code' => 'BOB',
                'symbol' => 'Bs',
                'locale' => 'es-BO',
                'decimal_places' => 2,
            ];
        });
    }

    public static function statuses(): array
    {
        return Cache::rememberForever(self::PREFIX.'statuses', function (): array {
            $rows = DB::table('order_statuses')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['code', 'label', 'badge_class']);

            if ($rows->isNotEmpty()) {
                return $rows->map(fn ($row) => [
                    'code' => $row->code,
                    'label' => $row->label,
                    'badge_class' => $row->badge_class,
                ])->values()->all();
            }

            $defaults = [
                ['apartado', 'Apartado', 'bg-amber-100 text-amber-700'],
                ['confirmado', 'Confirmado', 'bg-blue-100 text-blue-700'],
                ['enviado', 'Enviado', 'bg-violet-100 text-violet-700'],
                ['entregado', 'Entregado', 'bg-green-100 text-green-700'],
                ['cancelado', 'Cancelado', 'bg-verde/10 text-verde-dark'],
                ['expirado', 'Expirado', 'bg-stone-100 text-stone-500'],
            ];

            return array_map(fn (array $s) => ['code' => $s[0], 'label' => $s[1], 'badge_class' => $s[2]], $defaults);
        });
    }

    /**
     * Etiqueta de un estado (HTML ya traducido) con fallback al código.
     */
    public static function statusLabel(string $code): string
    {
        foreach (static::statuses() as $status) {
            if ($status['code'] === $code) {
                return $status['label'];
            }
        }

        return $code;
    }

    public static function catalogIcons(): array
    {
        return Cache::rememberForever(self::PREFIX.'catalog_icons', function (): array {
            $icons = DB::table('catalog_icons')
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('name')
                ->all();

            return $icons ?: ['mountain', 'trail', 'run', 'sneaker', 'boot', 'street'];
        });
    }

    public static function countries(): array
    {
        return Cache::rememberForever(self::PREFIX.'countries', function (): array {
            return DB::table('countries')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['name', 'phone_code'])
                ->map(fn ($row) => ['name' => $row->name, 'code' => $row->phone_code])
                ->values()
                ->all();
        });
    }

    public static function flush(): void
    {
        foreach (['currency', 'statuses', 'catalog_icons', 'countries'] as $key) {
            Cache::forget(self::PREFIX.$key);
        }
    }
}
