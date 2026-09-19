<?php

namespace App\Models;

use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon'];

    private static array $pendingDiskPaths = [];

    /**
     * Reescribe el origen del icono hacia la base configurada (`images.public_url`).
     */
    protected function getIconAttribute(): ?string
    {
        return ImageOptimizer::publicUrl($this->attributes['icon'] ?? null);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected static function booted(): void
    {
        static::updating(function (Category $category) {
            if ($category->isDirty('icon')) {
                $oldPath = static::iconDiskPath($category->getOriginal('icon'));

                if ($oldPath !== null) {
                    self::$pendingDiskPaths[$category->id] = $oldPath;
                }
            }
        });

        static::updated(function (Category $category) {
            $path = self::$pendingDiskPaths[$category->id] ?? null;
            unset(self::$pendingDiskPaths[$category->id]);

            static::deleteStoredFile($path);
        });

        static::deleted(function (Category $category) {
            static::deleteStoredFile(static::iconDiskPath($category->icon));
        });
    }

    private static function deleteStoredFile(?string $path): void
    {
        if ($path !== null && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Convierte la URL del icono en la ruta del disco público (iconos/…),
     * o null si el icono no es un archivo del disco.
     */
    private static function iconDiskPath(?string $icon): ?string
    {
        if ($icon === null || ! str_contains($icon, '/iconos/')) {
            return null;
        }

        $path = (string) parse_url($icon, PHP_URL_PATH);
        $path = str_starts_with($path, '/storage/') ? substr($path, strlen('/storage/')) : ltrim($path, '/');

        return str_starts_with($path, 'iconos/') ? $path : null;
    }
}
