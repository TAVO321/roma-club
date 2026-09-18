<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'logo'];

    private static array $deletingLogoPaths = [];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    protected static function booted(): void
    {
        static::deleting(function (Brand $brand) {
            $path = static::logoDiskPath($brand->logo);

            if ($path !== null) {
                self::$deletingLogoPaths[$brand->id] = $path;
            }
        });

        static::deleted(function (Brand $brand) {
            $path = self::$deletingLogoPaths[$brand->id] ?? null;
            unset(self::$deletingLogoPaths[$brand->id]);

            if ($path !== null && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    /**
     * Convierte la URL del logo en la ruta del disco público (logos/…),
     * o null si el logo no es un archivo del disco.
     */
    private static function logoDiskPath(?string $logo): ?string
    {
        if ($logo === null || ! str_contains($logo, '/logos/')) {
            return null;
        }

        $path = (string) parse_url($logo, PHP_URL_PATH);
        $path = str_starts_with($path, '/storage/') ? substr($path, strlen('/storage/')) : ltrim($path, '/');

        return str_starts_with($path, 'logos/') ? $path : null;
    }
}
