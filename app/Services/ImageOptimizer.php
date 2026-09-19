<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Genera variantes WebP optimizadas junto a cada imagen de producto y
 * resuelve la URL de la variante correspondiente, con fallback al original.
 */
class ImageOptimizer
{
    /** Anchos (px) de las variantes que se generan por imagen. */
    public const WIDTHS = [480, 1200];

    /** Ancho de la variante que usan las tarjetas de producto (`image_webp`). */
    public const CARD_WIDTH = 480;

    /** Las URLs se generan únicas por subida, así que son seguras para cache inmutable. */
    public const CACHE_CONTROL = 'public, max-age=31536000, immutable';

    private const EXIST_CACHE_PREFIX = 'img.opt.v1.';

    /**
     * Base pública configurada para las imágenes (settings `images.public_url`),
     * o null si no se definió. Permite reescribir URLs históricas de otro
     * dominio (por ejemplo, el bucket original de Laravel Cloud) hacia la base
     * nueva (bucket R2) sin tocar los datos de la BD.
     */
    public static function configuredBase(): ?string
    {
        $configured = (string) (Setting::get('images.public_url') ?: config('images.public_url', ''));

        return $configured === '' ? null : rtrim($configured, '/');
    }

    /**
     * Bases públicas candidatas en orden de prioridad: la configurada y la del
     * disco público actual. Se usan para extraer la ruta de una URL.
     *
     * @return array<int, string>
     */
    private static function publicBases(): array
    {
        $bases = [];

        if (($configured = static::configuredBase()) !== null) {
            $bases[] = $configured;
        }

        if (($storage = rtrim((string) Storage::disk('public')->url(''), '/')) !== '') {
            $bases[] = $storage;
        }

        return array_values(array_unique($bases));
    }

    public static function baseUrl(): string
    {
        return static::configuredBase() ?? rtrim((string) Storage::disk('public')->url(''), '/');
    }

    /**
     * Convierte una URL pública a la ruta del disco público (o null si no es una
     * imagen de producto del disco público remoto). Admite URLs del disco local,
     * URLs del bucket remoto y URLs de la base configurada (`images.public_url`)
     * para que `img` se resuelva igual en cualquier entorno.
     */
    public static function diskPathFromUrl(string $url): ?string
    {
        foreach (static::publicBases() as $base) {
            if (str_starts_with($url, $base.'/')) {
                return substr($url, strlen($base) + 1);
            }
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        if (! str_starts_with($path, '/productos/')) {
            return null;
        }

        return ltrim($path, '/');
    }

    /**
     * Reescribe el origen de una URL absoluta hacia la base configurada
     * (`images.public_url`) cuando difiere, sin tocar rutas locales `/storage`.
     * Sirve para que productos, logos e iconos históricos de otro dominio sigan
     * resolviendo contra el bucket nuevo. Devuelve la URL tal cual si no aplica.
     */
    public static function publicUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $configured = static::configuredBase();

        if ($configured === null) {
            return $url;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($path === ''
            || str_starts_with($path, '/storage')
            || (! str_starts_with($path, '/productos/') && ! str_starts_with($path, '/logos/') && ! str_starts_with($path, '/iconos/'))
            || static::urlOrigin($url) === static::urlOrigin($configured)) {
            return $url;
        }

        return $configured.$path;
    }

    /**
     * Ruta en disco de la variante que corresponde a una imagen.
     */
    public static function variantPath(string $path, int $width): string
    {
        $dir = Str::beforeLast($path, '/');
        $name = Str::afterLast($path, '/');
        $stem = pathinfo($name, PATHINFO_FILENAME);

        return ($dir === '' ? '' : $dir.'/').$stem.'-'.(int) $width.'w.webp';
    }

    /**
     * Devuelve la URL pública de una variante si existe; si la URL no es
     * optimizable o la variante de ese ancho no se generó, devuelve la original.
     */
    public static function variantUrl(string $url, int $width): string
    {
        $path = static::diskPathFromUrl($url);

        if ($path === null || ! Str::startsWith($path, 'productos/')) {
            return $url;
        }

        if (! static::variantExists($url, $width)) {
            return $url;
        }

        $base = static::configuredBase() ?? static::urlOrigin($url) ?? static::baseUrl();

        return $base.'/'.static::variantPath($path, $width);
    }

    /**
     * Origen (esquema + host) de una URL, o null si no es absoluta.
     */
    public static function urlOrigin(string $url): ?string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if (! $scheme || ! $host) {
            return null;
        }

        return $scheme.'://'.$host;
    }

    /**
     * Indica si la variante de un ancho concreto existe. Verifica primero el
     * disco público (local en desarrollo, S3 en producción).
     *
     * En producción con bucket remoto se asume que la variante existe si el
     * archivo original existe, porque uploadImage() genera las variantes al
     * subir. Esto evita bloquear el request con HEAD requests HTTP.
     */
    public static function variantExists(string $url, int $width): bool
    {
        $path = static::diskPathFromUrl($url);

        if ($path === null) {
            return false;
        }

        return (bool) Cache::rememberForever(static::existsCacheKey($path, $width), function () use ($url, $path, $width) {
            $variant = static::variantPath($path, $width);

            if (Storage::disk('public')->exists($variant)) {
                return true;
            }

            $origin = static::configuredBase() ?? static::urlOrigin($url);
            $localBase = rtrim((string) Storage::disk('public')->url(''), '/');
            $isRemote = $origin !== null && $origin !== static::urlOrigin($localBase);

            if (! $isRemote) {
                return false;
            }

            // Si la imagen vive en un origen remoto y la configuración lo
            // permite, asumimos que la variante existe si el archivo original
            // existe. Esto evita HEAD requests síncronos en cada carga de
            // página. En tests o hasta migrar datos históricos se deja en
            // false para seguir verificando con HEAD.
            if (static::shouldAssumeVariantsExist()) {
                return Storage::disk('public')->exists($path);
            }

            try {
                $response = Http::timeout(2)->head($origin.'/'.$variant);

                return $response->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    /**
     * Indica si se debe asumir que las variantes WebP remotas existen sin
     * verificar con HEAD. En producción con bucket esto elimina cientos de
     * milisegundos (o segundos) del TTFB. En tests/development se deja en
     * false para mantener el comportamiento verificable.
     */
    public static function shouldAssumeVariantsExist(): bool
    {
        return filter_var(
            config('images.assume_variants_exist', env('IMAGES_ASSUME_VARIANTS_EXIST', false)),
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    /**
     * Comprueba en paralelo (un único Http::pool) cuáles de los anchos pedidos
     * existen para la imagen, y vuelca el resultado en la caché de existencia.
     * Así `show()`/`related` resuelven image_webp + image_large en un solo
     * round-trip HTTP en vez de un HEAD en serie por ancho. Si la imagen es
     * local o ya está cacheada, no dispara red.
     */
    public static function primeVariants(?string $url, array $widths): void
    {
        static::primeVariantsBatch([$url], $widths);
    }

    /**
     * Como primeVariants pero para varias imágenes a la vez: junta todas las
     * variantes faltantes en un único Http::pool. Pensado para listados
     * (favoritos, recientes) y evitar un HEAD en serie por producto.
     *
     * Cuando IMAGES_ASSUME_VARIANTS_EXIST=true, no dispara HEAD requests:
     * asume que la variante existe si el archivo original existe.
     *
     * @param  iterable<string|null>  $urls
     * @param  array<int, int>  $widths
     */
    public static function primeVariantsBatch(iterable $urls, array $widths): void
    {
        $pending = [];
        $assumeExists = static::shouldAssumeVariantsExist();
        $localBase = static::urlOrigin(rtrim((string) Storage::disk('public')->url(''), '/'));

        foreach ($urls as $url) {
            if (! is_string($url) || $url === '') {
                continue;
            }

            $path = static::diskPathFromUrl($url);

            if ($path === null || ! Str::startsWith($path, 'productos/')) {
                continue;
            }

            $origin = static::configuredBase() ?? static::urlOrigin($url);

            if ($origin === null || $origin === $localBase) {
                continue;
            }

            foreach ($widths as $width) {
                $width = (int) $width;
                $cacheKey = static::existsCacheKey($path, $width);

                if ($width < 1 || Cache::has($cacheKey)) {
                    continue;
                }

                if ($assumeExists) {
                    Cache::forever($cacheKey, Storage::disk('public')->exists($path));

                    continue;
                }

                $pending[$path.'.'.$width] = [
                    'path' => $path,
                    'width' => $width,
                    'url' => $origin.'/'.static::variantPath($path, $width),
                ];
            }
        }

        if ($pending === []) {
            return;
        }

        $responses = Http::timeout(2)->pool(fn (Pool $pool) => array_map(
            fn (array $item) => $pool->head($item['url']),
            array_values($pending),
        ));

        $i = 0;
        foreach ($pending as $item) {
            $response = $responses[$i] ?? null;

            Cache::forever(
                static::existsCacheKey($item['path'], $item['width']),
                $response instanceof Response ? $response->successful() : false,
            );

            $i++;
        }
    }

    /**
     * Invalida la caché de existencia de variantes de una imagen.
     */
    public static function forgetCache(string $path): void
    {
        Cache::forget(static::EXIST_CACHE_PREFIX.Str::lower($path));

        foreach (self::WIDTHS as $width) {
            Cache::forget(static::existsCacheKey($path, $width));
        }
    }

    private static function existsCacheKey(string $path, int $width): string
    {
        return static::EXIST_CACHE_PREFIX.Str::lower($path).'.'.$width;
    }

    /**
     * Genera las variantes WebP para una ruta de imagen del disco público.
     * Si viene `$source` (ruta local del archivo recién subido) se usa directo
     * para no re-descargar del disco remoto. Si el tamaño del original es
     * menor al ancho de la variante, esa variante se omite (no se escala hacia
     * arriba). Si falla (formato sin soporte, comando ausente) no rompe nada.
     */
    public static function optimize(string $path, ?string $source = null): void
    {
        static::forgetCache($path);

        $disk = Storage::disk('public');

        if ($source === null) {
            if (! $disk->exists($path)) {
                return;
            }

            $source = tempnam(sys_get_temp_dir(), 'roma-img');
            file_put_contents($source, $disk->get($path));
        }

        if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['webp', 'gif', 'svg'], true)) {
            return;
        }

        $sourceWidth = static::imageWidth($source);

        foreach (self::WIDTHS as $width) {
            if ($sourceWidth !== null && $sourceWidth <= $width) {
                Cache::forever(static::existsCacheKey($path, $width), false);

                continue;
            }

            $output = tempnam(sys_get_temp_dir(), 'roma-webp').'.webp';
            $command = vsprintf(
                'magick %s -auto-orient -resize %s -strip -quality 82 -define webp:method=6 %s',
                [escapeshellarg($source), (int) $width, escapeshellarg($output)],
            );

            $exit = 1;
            exec($command.' 2>/dev/null', $outLines, $exit);

            $exists = $exit === 0 && is_file($output) && filesize($output) > 0;
            if ($exists) {
                $disk->put(
                    static::variantPath($path, $width),
                    file_get_contents($output),
                    ['CacheControl' => self::CACHE_CONTROL],
                );
            }

            @unlink($output);

            Cache::forever(static::existsCacheKey($path, $width), $disk->exists(static::variantPath($path, $width)));
        }

        @unlink($source);
    }

    private static function imageWidth(string $source): ?int
    {
        $command = 'magick '.escapeshellarg($source).' -format "%w" info: 2>/dev/null';
        exec($command, $out, $exit);

        $width = isset($out[0]) ? filter_var($out[0], FILTER_VALIDATE_INT) : false;

        return $exit === 0 && $width !== false ? $width : null;
    }
}
