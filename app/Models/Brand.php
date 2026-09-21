<?php

namespace App\Models;

use App\Models\Concerns\DeletesStoredFiles;
use App\Services\ImageOptimizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use DeletesStoredFiles;
    use HasFactory;

    protected $fillable = ['name', 'logo'];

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

    protected function storedFileAttribute(): string
    {
        return 'logo';
    }

    /**
     * Convierte la URL del logo en la ruta del disco público (logos/…),
     * o null si el logo no es un archivo del disco.
     */
    protected static function fileDiskPath(?string $logo): ?string
    {
        if ($logo === null || ! str_contains($logo, '/logos/')) {
            return null;
        }

        $path = (string) parse_url($logo, PHP_URL_PATH);
        $path = str_starts_with($path, '/storage/') ? substr($path, strlen('/storage/')) : ltrim($path, '/');

        return str_starts_with($path, 'logos/') ? $path : null;
    }
}
