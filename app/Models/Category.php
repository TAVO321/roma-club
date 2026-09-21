<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use DeletesStoredFiles;
    use HasFactory;

    protected $fillable = ['name', 'icon'];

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

    protected function storedFileAttribute(): string
    {
        return 'icon';
    }

    /**
     * Convierte la URL del icono en la ruta del disco público (iconos/…),
     * o null si el icono no es un archivo del disco.
     */
    protected static function fileDiskPath(?string $icon): ?string
    {
        if ($icon === null || ! str_contains($icon, '/iconos/')) {
            return null;
        }

        $path = (string) parse_url($icon, PHP_URL_PATH);
        $path = str_starts_with($path, '/storage/') ? substr($path, strlen('/storage/')) : ltrim($path, '/');

        return str_starts_with($path, 'iconos/') ? $path : null;
    }
}
