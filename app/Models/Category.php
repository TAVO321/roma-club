<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'icon'];

    private static array $deletingIconPaths = [];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (Category $category) {
            $path = static::iconDiskPath($category->icon);

            if ($path !== null) {
                self::$deletingIconPaths[$category->id] = $path;
            }
        });

        static::deleted(function (Category $category) {
            $path = self::$deletingIconPaths[$category->id] ?? null;
            unset(self::$deletingIconPaths[$category->id]);

            if ($path !== null && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        });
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
