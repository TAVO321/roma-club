<?php

namespace App\Models;

use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'logo'];

    private static array $pendingDiskPaths = [];

    /**
     * Reescribe el origen del logo hacia la base configurada (`images.public_url`).
     */
    protected function getLogoAttribute(): ?string
    {
        return ImageOptimizer::publicUrl($this->attributes['logo'] ?? null);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'brand_id');
    }

    protected static function booted(): void
    {
        static::updating(function (Brand $brand) {
            if ($brand->isDirty('logo')) {
                $oldPath = static::logoDiskPath($brand->getOriginal('logo'));

                if ($oldPath !== null) {
                    self::$pendingDiskPaths[$brand->id] = $oldPath;
                }
            }
        });

        static::updated(function (Brand $brand) {
            $path = self::$pendingDiskPaths[$brand->id] ?? null;
            unset(self::$pendingDiskPaths[$brand->id]);

            static::deleteStoredFile($path);
        });

        static::deleted(function (Brand $brand) {
            static::deleteStoredFile(static::logoDiskPath($brand->logo));
        });
    }

    private static function deleteStoredFile(?string $path): void
    {
        if ($path !== null && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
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
