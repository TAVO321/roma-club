<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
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

    private const EXIST_CACHE_PREFIX = 'img.opt.v1.';

    public static function baseUrl(): string
    {
        return rtrim((string) Storage::disk('public')->url(''), '/');
    }

    /**
     * Convierte una URL pública a la ruta del disco público (o null si no es local).
     */
    public static function diskPathFromUrl(string $url): ?string
    {
        $base = static::baseUrl();

        if (! str_starts_with($url, $base.'/')) {
            return null;
        }

        return substr($url, strlen($base) + 1);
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
     * optimizable o la variante no se generó, devuelve la original.
     */
    public static function variantUrl(string $url, int $width): string
    {
        $path = static::diskPathFromUrl($url);

        if ($path === null || ! Str::startsWith($path, 'productos/')) {
            return $url;
        }

        if (! static::hasAnyVariant($path)) {
            return $url;
        }

        return static::baseUrl().'/'.static::variantPath($path, $width);
    }

    public static function hasAnyVariant(string $path): bool
    {
        return (bool) Cache::rememberForever(static::EXIST_CACHE_PREFIX.Str::lower($path), function () use ($path) {
            return Storage::disk('public')->exists(static::variantPath($path, self::WIDTHS[0]));
        });
    }

    /**
     * Genera las variantes WebP para una ruta de imagen del disco público.
     * Si falla (formato sin soporte, comando ausente) no rompe nada.
     */
    public static function optimize(string $path): void
    {
        Cache::forget(static::EXIST_CACHE_PREFIX.Str::lower($path));

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return;
        }

        if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['webp', 'gif', 'svg'], true)) {
            return;
        }

        $source = tempnam(sys_get_temp_dir(), 'roma-img');
        file_put_contents($source, $disk->get($path));

        $written = 0;
        foreach (self::WIDTHS as $width) {
            $output = tempnam(sys_get_temp_dir(), 'roma-webp').'.webp';
            $command = vsprintf(
                'magick %s -auto-orient -resize %s -strip -quality 82 -define webp:method=6 %s',
                [escapeshellarg($source), (int) $width, escapeshellarg($output)],
            );

            $exit = 1;
            exec($command.' 2>/dev/null', $outLines, $exit);

            if ($exit === 0 && is_file($output) && filesize($output) > 0) {
                $disk->put(static::variantPath($path, $width), file_get_contents($output));
                $written++;
            }

            @unlink($output);
        }

        @unlink($source);

        if ($written > 0) {
            Cache::forever(static::EXIST_CACHE_PREFIX.Str::lower($path), true);
        }
    }
}
