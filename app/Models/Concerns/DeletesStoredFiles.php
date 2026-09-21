<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait DeletesStoredFiles
{
    /** Paths pendientes de borrar tras una actualización exitosa. */
    private static array $pendingDiskPaths = [];

    /**
     * Nombre del atributo que almacena la URL pública del archivo.
     * Ejemplo: 'logo', 'icon'.
     */
    abstract protected function storedFileAttribute(): string;

    /**
     * Convierte una URL pública en la ruta relativa del disco público.
     * Ejemplo: logos/nombre.webp, iconos/nombre.webp.
     */
    abstract protected static function fileDiskPath(?string $url): ?string;

    private static function deleteStoredFile(?string $path): void
    {
        if ($path !== null && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected static function bootDeletesStoredFiles(): void
    {
        static::updating(function ($model) {
            $attribute = $model->storedFileAttribute();

            if ($model->isDirty($attribute)) {
                $oldPath = static::fileDiskPath($model->getOriginal($attribute));

                if ($oldPath !== null) {
                    static::$pendingDiskPaths[$model->id] = $oldPath;
                }
            }
        });

        static::updated(function ($model) {
            $path = static::$pendingDiskPaths[$model->id] ?? null;
            unset(static::$pendingDiskPaths[$model->id]);

            static::deleteStoredFile($path);
        });

        static::deleted(function ($model) {
            $attribute = $model->storedFileAttribute();
            static::deleteStoredFile(static::fileDiskPath($model->{$attribute}));
        });
    }
}
